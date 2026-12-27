<?php
// api/gestionar_envios.php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$accion = $_GET['accion'] ?? 'leer';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($accion == 'leer') {
        $estado = $_GET['estado'] ?? 'TODOS';
        $ini = !empty($_GET['ini']) ? $_GET['ini'] : '2000-01-01';
        $fin = !empty($_GET['fin']) ? $_GET['fin'] : date('Y-m-d', strtotime('+1 year'));

        $where = "WHERE fecha_programada BETWEEN ? AND ?";
        $params = [$ini, $fin];

        if ($estado !== 'TODOS') {
            $where .= " AND estado = ?";
            $params[] = $estado;
        }

        $sql = "SELECT * FROM envios $where ORDER BY fecha_programada ASC, id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $envios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'ok', 'envios' => $envios]);
        exit;
    }

    elseif ($accion == 'check_pendientes') {
        // Envíos pendientes para el día de hoy
        $hoy = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT * FROM envios WHERE fecha_programada = ? AND estado IN ('PENDIENTE', 'EN_RUTA')");
        $stmt->execute([$hoy]);
        $pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'ok', 'pendientes' => $pendientes]);
        exit;
    }

    elseif ($accion == 'crear') {
        $ventaId = !empty($input['venta_id']) ? (int)$input['venta_id'] : null;
        $cliente = trim($input['cliente_nombre'] ?? '');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $direccion = trim($input['direccion_entrega'] ?? '');
        $fecha = $input['fecha_programada'] ?? date('Y-m-d');
        $detalles = trim($input['detalles_envio'] ?? '');
        $observaciones = trim($input['observaciones'] ?? '');

        if (empty($cliente) || empty($whatsapp) || empty($direccion) || empty($detalles)) {
            echo json_encode(['status' => 'error', 'msg' => 'Por favor completa todos los campos requeridos.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO envios (venta_id, cliente_nombre, whatsapp, direccion_entrega, fecha_programada, detalles_envio, observaciones, estado) VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDIENTE')");
        $stmt->execute([$ventaId, $cliente, $whatsapp, $direccion, $fecha, $detalles, $observaciones]);

        echo json_encode(['status' => 'ok', 'id' => $pdo->lastInsertId()]);
        exit;
    }

    elseif ($accion == 'editar') {
        $id = (int)($input['id'] ?? 0);
        $cliente = trim($input['cliente_nombre'] ?? '');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $direccion = trim($input['direccion_entrega'] ?? '');
        $fecha = $input['fecha_programada'] ?? date('Y-m-d');
        $detalles = trim($input['detalles_envio'] ?? '');
        $observaciones = trim($input['observaciones'] ?? '');

        if ($id <= 0 || empty($cliente) || empty($whatsapp) || empty($direccion) || empty($detalles)) {
            echo json_encode(['status' => 'error', 'msg' => 'Datos incompletos para actualizar.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE envios SET cliente_nombre = ?, whatsapp = ?, direccion_entrega = ?, fecha_programada = ?, detalles_envio = ?, observaciones = ? WHERE id = ?");
        $stmt->execute([$cliente, $whatsapp, $direccion, $fecha, $detalles, $observaciones, $id]);

        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'cambiar_estado') {
        $id = (int)($input['id'] ?? 0);
        $nuevoEstado = trim($input['estado'] ?? '');

        // Agregamos 'ALISTANDO' a la lista de estados admitidos
        $estadosPermitidos = ['PENDIENTE', 'ALISTANDO', 'EN_RUTA', 'ENTREGADO', 'CANCELADO'];
        if ($id <= 0 || !in_array($nuevoEstado, $estadosPermitidos)) {
            echo json_encode(['status' => 'error', 'msg' => 'Acción o estado inválido.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE envios SET estado = ? WHERE id = ?");
        $stmt->execute([$nuevoEstado, $id]);

        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'eliminar') {
        $id = (int)($input['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM envios WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(['status' => 'ok']);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    exit;
}