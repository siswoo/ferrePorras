<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$accion = $_GET['accion'] ?? '';

try {
    if ($accion == 'leer') {
        $stmt = $pdo->query("SELECT * FROM productos ORDER BY id DESC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    } 
    elseif ($accion == 'buscar') {
        $q = trim($_GET['q'] ?? '');
        // Búsqueda flexible por nombre o por cualquiera de los tags individuales
        $stmt = $pdo->prepare("SELECT * FROM productos WHERE nombre LIKE ? OR categoria LIKE ? LIMIT 6");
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
        $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'ok']);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    exit;
}