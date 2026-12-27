<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['bolsa'])) {
    echo json_encode(['status' => 'error', 'msg' => 'La bolsa de productos está vacía']);
    exit;
}

$total = (float)$input['total'];
$descuento = (float)($input['descuento'] ?? 0); // Capturar descuento
$bolsa = $input['bolsa'];
$metodo_pago = trim($input['metodo_pago'] ?? 'Efectivo');
$responsable = $_SESSION['usuario'] ?? 'Admin';

try {
    $pdo->beginTransaction();

    $cliente = $input['cliente_nombre'] ?? 'Anónimo';
    $whatsapp = $input['cliente_whatsapp'] ?? null;

    // 1. Insertar Cabecera de la Venta incluyendo el Descuento
    $stmtVenta = $pdo->prepare("INSERT INTO ventas (total, descuento, responsable, metodo_pago, cliente_nombre, cliente_whatsapp) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtVenta->execute([$total, $descuento, $responsable, $metodo_pago, $cliente, $whatsapp]);
    $venta_id = $pdo->lastInsertId();

    // 2. Insertar cada producto en venta_detalles
    $stmtDet = $pdo->prepare("INSERT INTO venta_detalles (venta_id, nombre_producto, precio_base, cantidad, precio_unitario) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($bolsa as $item) {
        $nombre = $item['nombre'];
        $precioBase = (float)$item['precio'];
        $cantidad = (int)$item['cantidad'];
        $precioUnitario = (float)$item['precioFinal'];
        
        $stmtDet->execute([$venta_id, $nombre, $precioBase, $cantidad, $precioUnitario]);
    }

    // 3. Auto-alimentar tabla de clientes
    if ($cliente !== 'Anónimo' && !empty($cliente)) {
        $identificadorWa = !empty($whatsapp) ? $whatsapp : "SIN_WSP_" . $venta_id;
        $stmtCli = $pdo->prepare("INSERT INTO clientes (nombre, whatsapp, documento) VALUES (?, ?, 'S/D') 
                                  ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), ultima_compra = CURRENT_TIMESTAMP");
        $stmtCli->execute([$cliente, $identificadorWa]); 
    }

    $pdo->commit();
    echo json_encode(['status' => 'ok', 'venta_id' => $venta_id]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['status' => 'error', 'msg' => 'Error en el servidor: ' . $e->getMessage()]);
}