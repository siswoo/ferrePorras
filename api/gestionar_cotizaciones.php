<?php
// api/gestionar_cotizaciones.php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$accion = $_GET['accion'] ?? 'leer';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($accion == 'leer') {
        $stmt = $pdo->query("SELECT * FROM cotizaciones ORDER BY id DESC");
        echo json_encode(['status' => 'ok', 'cotizaciones' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    elseif ($accion == 'obtener') {
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM cotizaciones WHERE id = ?");
        // AQUÍ ESTABA EL ERROR: debiste poner $id y tenías id
        $stmt->execute([$id]); 
        $cotizacion = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cotizacion) {
            echo json_encode(['status' => 'error', 'msg' => 'Cotización no encontrada']);
            exit;
        }

        $stmtDet = $pdo->prepare("SELECT nombre_producto, cantidad, precio_unitario FROM cotizacion_detalles WHERE cotizacion_id = ?");
        $stmtDet->execute([$id]); // <-- Asegúrate de que aquí también diga $id
        $cotizacion['detalles'] = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'ok', 'cotizacion' => $cotizacion]);
        exit;
    }

    elseif ($accion == 'crear') {
        $cliente = trim($input['cliente_nombre'] ?? 'Anónimo');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $total = (float)($input['total'] ?? 0);
        $items = $input['items'] ?? [];

        if (empty($items)) {
            echo json_encode(['status' => 'error', 'msg' => 'No hay productos para cotizar']);
            exit;
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO cotizaciones (cliente_nombre, cliente_whatsapp, total) VALUES (?, ?, ?)");
        $stmt->execute([$cliente, $whatsapp, $total]);
        $cotizacionId = $pdo->lastInsertId();

        $stmtDet = $pdo->prepare("INSERT INTO cotizacion_detalles (cotizacion_id, nombre_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
        foreach ($items as $item) {
            $stmtDet->execute([
                $cotizacionId,
                $item['nombre'],
                $item['cantidad'],
                $item['precioFinal']
            ]);
        }

        $pdo->commit();
        echo json_encode(['status' => 'ok', 'id' => $cotizacionId]);
        exit;
    }

    elseif ($accion == 'eliminar') {
        $id = (int)($input['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM cotizaciones WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'ok']);
        exit;
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    exit;
}