<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$accion = $_GET['accion'] ?? 'leer';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($accion == 'leer') {
        $estado = $_GET['estado'] ?? 'ACTIVO';
        $ini = !empty($_GET['ini']) ? $_GET['ini'] : '2000-01-01';
        $fin = !empty($_GET['fin']) ? $_GET['fin'] : date('Y-m-d');
        
        $where = "WHERE fecha_inicio BETWEEN ? AND ?";
        $params = [$ini, $fin];

        if ($estado !== 'TODOS') {
            $where .= " AND estado = ?";
            $params[] = $estado;
        }

        $sql = "SELECT *, 
                DATEDIFF(COALESCE(fecha_devolucion, CURDATE()), fecha_inicio) AS dias_transcurridos
                FROM alquileres $where ORDER BY estado ASC, fecha_inicio DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $alquileres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($alquileres as &$alq) {
            $dias = max(0, (int)$alq['dias_transcurridos']);
            $alq['dias_transcurridos'] = $dias;

            $costoMensual = (float)$alq['costo_mensual'];
            $abonos = (float)$alq['total_abonos'];

            $mesesCobrados = ($dias <= 30) ? 1 : ceil($dias / 30);
            $totalGenerado = $mesesCobrados * $costoMensual;
            $saldoPendiente = max(0, $totalGenerado - $abonos);

            $alq['meses_cobrados'] = $mesesCobrados;
            $alq['total_generado'] = $totalGenerado;
            $alq['saldo_pendiente'] = $saldoPendiente;
        }

        echo json_encode(['status' => 'ok', 'alquileres' => $alquileres]);
        exit;
    }

    elseif ($accion == 'check_pendientes') {
        $sql = "SELECT *, 
                DATEDIFF(CURDATE(), fecha_inicio) AS dias_totales
                FROM alquileres WHERE estado = 'ACTIVO'";
        $stmt = $pdo->query($sql);
        $alquileres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $pendientesHoy = [];

        foreach ($alquileres as $alq) {
            $dias = max(0, (int)$alq['dias_totales']);
            
            if ($dias === 0 || ($dias > 0 && $dias % 30 === 0)) {
                $pendientesHoy[] = [
                    'cliente' => $alq['cliente_nombre'],
                    'herramienta' => $alq['herramienta'],
                    'direccion' => $alq['direccion_obra'],
                    'tipo' => ($dias === 0) ? 'ENTREGA HOY' : 'CORTE / COBRO MENSUAL',
                    'whatsapp' => $alq['whatsapp']
                ];
            }
        }

        echo json_encode(['status' => 'ok', 'pendientes' => $pendientesHoy]);
        exit;
    }

    elseif ($accion == 'crear') {
        $cliente = trim($input['cliente_nombre'] ?? '');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $direccion = trim($input['direccion_obra'] ?? '');
        $herramienta = trim($input['herramienta'] ?? '');
        $costo = (float)($input['costo_mensual'] ?? 0);
        $fechaInicio = $input['fecha_inicio'] ?? date('Y-m-d');
        $abonoInicial = (float)($input['abono_inicial'] ?? 0);
        $observaciones = trim($input['observaciones'] ?? '');

        if (empty($cliente) || empty($herramienta) || $costo <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Datos obligatorios incompletos']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO alquileres (cliente_nombre, whatsapp, direccion_obra, herramienta, costo_mensual, fecha_inicio, total_abonos, estado, observaciones) VALUES (?, ?, ?, ?, ?, ?, ?, 'ACTIVO', ?)");
        $stmt->execute([$cliente, $whatsapp, $direccion, $herramienta, $costo, $fechaInicio, $abonoInicial, $observaciones]);

        echo json_encode(['status' => 'ok', 'id' => $pdo->lastInsertId()]);
        exit;
    }

    elseif ($accion == 'editar') {
        $id = (int)($input['id'] ?? 0);
        $cliente = trim($input['cliente_nombre'] ?? '');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $direccion = trim($input['direccion_obra'] ?? '');
        $herramienta = trim($input['herramienta'] ?? '');
        $costo = (float)($input['costo_mensual'] ?? 0);
        $fechaInicio = $input['fecha_inicio'] ?? date('Y-m-d');
        $observaciones = trim($input['observaciones'] ?? '');

        if ($id <= 0 || empty($cliente) || empty($herramienta) || $costo <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Datos incompletos para actualizar']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE alquileres SET cliente_nombre = ?, whatsapp = ?, direccion_obra = ?, herramienta = ?, costo_mensual = ?, fecha_inicio = ?, observaciones = ? WHERE id = ?");
        $stmt->execute([$cliente, $whatsapp, $direccion, $herramienta, $costo, $fechaInicio, $observaciones, $id]);

        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'abonar') {
        $id = (int)($input['id'] ?? 0);
        $abono = (float)($input['abono'] ?? 0);

        if ($id <= 0 || $abono <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Monto de abono no válido']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE alquileres SET total_abonos = total_abonos + ? WHERE id = ?");
        $stmt->execute([$abono, $id]);

        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'devolver') {
        $id = (int)($input['id'] ?? 0);
        $fechaDev = $input['fecha_devolucion'] ?? date('Y-m-d');

        $stmt = $pdo->prepare("UPDATE alquileres SET estado = 'DEVUELTO', fecha_devolucion = ? WHERE id = ?");
        $stmt->execute([$fechaDev, $id]);

        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'eliminar') {
        $id = (int)($input['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM alquileres WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['status' => 'ok']);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    exit;
}