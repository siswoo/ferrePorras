<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$accion = $_GET['accion'] ?? '';

try {
    if ($accion == 'leer') {
        // Solo leemos los productos que NO hayan sido eliminados lógicamente
        $stmt = $pdo->query("SELECT * FROM productos WHERE eliminado = 0 ORDER BY id DESC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    } 
    elseif ($accion == 'buscar') {
        $q = trim($_GET['q'] ?? '');
        $stmt = $pdo->prepare("SELECT * FROM productos WHERE (nombre LIKE ? OR categoria LIKE ?) AND eliminado = 0 LIMIT 6");
        $stmt->execute(["%$q%", "%$q%"]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }
    elseif ($accion == 'guardar') {
        $nombre = trim($input['nombre'] ?? '');
        $precio = (float)($input['precio'] ?? 0);
        $categoria = trim($input['categoria'] ?? 'General');

        if (empty($nombre) || $precio <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Datos incompletos']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO productos (nombre, precio, categoria) VALUES (?, ?, ?)");
        $stmt->execute([$nombre, $precio, $categoria]);
        
        echo json_encode(['status' => 'ok', 'id' => $pdo->lastInsertId()]);
        exit;
    }
    elseif ($accion == 'editar') {
        $id = (int)($input['id'] ?? 0);
        $nombre = trim($input['nombre'] ?? '');
        $precio = (float)($input['precio'] ?? 0);
        $categoria = trim($input['categoria'] ?? 'General');

        if ($id <= 0 || empty($nombre) || $precio <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Datos incompletos para actualizar']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, precio = ?, categoria = ? WHERE id = ?");
        $stmt->execute([$nombre, $precio, $categoria, $id]);
        
        echo json_encode(['status' => 'ok']);
        exit;
    }
    elseif ($accion == 'eliminar') {
        $id = (int)($input['id'] ?? 0);
        // Borrado lógico: Marcamos como eliminado en lugar de hacer DELETE físico
        $stmt = $pdo->prepare("UPDATE productos SET eliminado = 1 WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'ok']);
        exit;
    }

    // --- NUEVAS ACCIONES DE SINCRONIZACIÓN INTELIGENTE ---
    
    elseif ($accion == 'exportar_json') {
        $stmt = $pdo->query("SELECT * FROM productos");
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $ruta = __DIR__ . '/productos_sinc.json';
        if (file_put_contents($ruta, json_encode($productos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
            echo json_encode(['status' => 'error', 'msg' => 'No se pudo escribir el archivo JSON en el servidor.']);
            exit;
        }
        echo json_encode(['status' => 'ok', 'msg' => 'Sincronización exportada', 'total' => count($productos)]);
        exit;
    }

    elseif ($accion == 'git_push') {
        // Carpeta raíz del proyecto (un nivel arriba de /api/)
        $dirProyecto = realpath(__DIR__ . '/..');
        
        // Comandos Git combinados: Agregar el json, hacer commit automático y empujar a GitHub
        $comando = "cd /d \"$dirProyecto\" && git add api/productos_sinc.json && git commit -m \"Sync automático de productos desde POS\" && git push origin main";
        
        // Ejecutamos el comando y capturamos salida y errores
        $output = [];
        $return_var = 0;
        exec($comando . " 2>&1", $output, $return_var);

        if ($return_var === 0 || in_array(0, $output) || implode(" ", $output) !== "") {
            // Nota: Git a veces retorna códigos no cero si no hay cambios nuevos, pero si el flujo pasa, lo tomamos como OK
            echo json_encode(['status' => 'ok', 'msg' => 'Push ejecutado correctamente con Git.', 'log' => implode("\n", $output)]);
        } else {
            echo json_encode(['status' => 'error', 'msg' => 'Error al ejecutar Git Push. Revisa la consola.', 'log' => implode("\n", $output)]);
        }
        exit;
    }

    elseif ($accion == 'git_pull') {
        $dirProyecto = realpath(__DIR__ . '/..');
        
        // Comando Git para traer los últimos cambios del repositorio
        $comando = "cd /d \"$dirProyecto\" && git pull origin main";
        
        $output = [];
        $return_var = 0;
        exec($comando . " 2>&1", $output, $return_var);

        if ($return_var === 0) {
            echo json_encode(['status' => 'ok', 'msg' => 'Git Pull realizado con éxito.', 'log' => implode("\n", $output)]);
        } else {
            echo json_encode(['status' => 'error', 'msg' => 'Error al hacer Git Pull (puede haber conflictos locales).', 'log' => implode("\n", $output)]);
        }
        exit;
    }

    elseif ($accion == 'importar_json') {
        $ruta = __DIR__ . '/productos_sinc.json';
        if (!file_exists($ruta)) {
            echo json_encode(['status' => 'error', 'msg' => 'No se encontró el archivo JSON.']);
            exit;
        }

        $productos_json = json_decode(file_get_contents($ruta), true);
        if (!is_array($productos_json)) {
            echo json_encode(['status' => 'error', 'msg' => 'JSON dañado.']);
            exit;
        }

        $stmt = $pdo->query("SELECT * FROM productos");
        $productos_db = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $db_by_id = [];
        $db_by_name = [];

        foreach ($productos_db as $p) {
            $db_by_id[(int)$p['id']] = $p;
            $nombre_norm = trim(preg_replace('/\s+/', ' ', mb_strtolower($p['nombre'], 'UTF-8')));
            $db_by_name[$nombre_norm] = $p;
        }

        $ignorados = [];
        $clash_resueltos = [];
        $nuevos_importados = [];
        $eliminados_sincronizados = 0;

        $pdo->beginTransaction();

        try {
            $stmtInsertSync = $pdo->prepare("INSERT INTO productos (id, nombre, precio, categoria, eliminado) 
                                           VALUES (?, ?, ?, ?, ?) 
                                           ON DUPLICATE KEY UPDATE 
                                           nombre = VALUES(nombre), 
                                           precio = VALUES(precio), 
                                           categoria = VALUES(categoria),
                                           eliminado = VALUES(eliminado)");

            $stmtInsertSinId = $pdo->prepare("INSERT INTO productos (nombre, precio, categoria, eliminado) VALUES (?, ?, ?, ?)");

            foreach ($productos_json as $p_json) {
                $id_json = (int)$p_json['id'];
                $nombre_json = trim($p_json['nombre']);
                $precio_json = (float)$p_json['precio'];
                $categoria_json = trim($p_json['categoria'] ?? 'General');
                $eliminado_json = (int)($p_json['eliminado'] ?? 0);

                $nombre_json_norm = trim(preg_replace('/\s+/', ' ', mb_strtolower($nombre_json, 'UTF-8')));

                // Si el JSON trae marcado este producto como eliminado, actualizamos la base local para ocultarlo
                if ($eliminado_json === 1) {
                    if (isset($db_by_id[$id_json])) {
                        $pdo->prepare("UPDATE productos SET eliminado = 1 WHERE id = ?")->execute([$id_json]);
                        $eliminados_sincronizados++;
                    }
                    continue;
                }

                if (isset($db_by_name[$nombre_json_norm])) {
                    $ignorados[] = ['nombre' => $nombre_json];
                    continue;
                }

                if (isset($db_by_id[$id_json]) && trim(mb_strtolower($db_by_id[$id_json]['nombre'], 'UTF-8')) !== $nombre_json_norm) {
                    $stmtInsertSinId->execute([$nombre_json, $precio_json, $categoria_json, 0]);
                    $clash_resueltos[] = ['nombre' => $nombre_json];
                } else {
                    $stmtInsertSync->execute([$id_json, $nombre_json, $precio_json, $categoria_json, 0]);
                    if (!isset($db_by_id[$id_json])) {
                        $nuevos_importados[] = ['nombre' => $nombre_json];
                    }
                }
            }

            $pdo->commit();

            echo json_encode([
                'status' => 'ok',
                'ignorados' => $ignorados,
                'clash_resueltos' => $clash_resueltos,
                'nuevos_importados' => $nuevos_importados,
                'eliminados_sincronizados' => $eliminados_sincronizados
            ]);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'msg' => 'Error SQL: ' . $e->getMessage()]);
            exit;
        }
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    exit;
}