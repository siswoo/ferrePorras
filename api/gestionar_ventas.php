<?php
// api/gestionar_ventas.php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$accion = $_GET['accion'] ?? 'leer';
$input = json_decode(file_get_contents('php://input'), true);

try {
        if ($accion == 'leer') {
        $ini = !empty($_GET['ini']) ? $_GET['ini'] : '2000-01-01';
        $fin = !empty($_GET['fin']) ? $_GET['fin'] : date('Y-m-d');

        // Agregamos v.cliente_nombre y v.cliente_whatsapp al SELECT y al GROUP BY
        $sql = "SELECT v.id, v.fecha, v.responsable, v.metodo_pago, v.comprobante, v.total, v.cliente_nombre, v.cliente_whatsapp,
                COUNT(d.id) AS num_productos, COALESCE(SUM(d.cantidad), 0) AS total_unidades
                FROM ventas v
                LEFT JOIN venta_detalles d ON v.id = d.venta_id
                WHERE DATE(v.fecha) BETWEEN ? AND ?
                GROUP BY v.id, v.fecha, v.responsable, v.metodo_pago, v.comprobante, v.total, v.cliente_nombre, v.cliente_whatsapp
                ORDER BY v.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$ini, $fin]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    } 
    elseif ($accion == 'detallado') {
        $ini = !empty($_GET['ini']) ? $_GET['ini'] : '2000-01-01';
        $fin = !empty($_GET['fin']) ? $_GET['fin'] : date('Y-m-d');
        
        $sql = "SELECT v.id AS venta_id, v.fecha, v.responsable, v.metodo_pago,
                d.nombre_producto, d.precio_base, d.precio_unitario AS precio_cobrado,
                d.cantidad, (d.cantidad * d.precio_unitario) AS subtotal 
                FROM ventas v 
                INNER JOIN venta_detalles d ON v.id = d.venta_id 
                WHERE DATE(v.fecha) BETWEEN ? AND ? 
                ORDER BY v.id DESC, d.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$ini, $fin]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }
    elseif ($accion == 'obtener_venta_completa') {
        $ventaId = (int)($_GET['id'] ?? 0);
        
        $stmtV = $pdo->prepare("SELECT * FROM ventas WHERE id = ?");
        $stmtV->execute([$ventaId]);
        $venta = $stmtV->fetch(PDO::FETCH_ASSOC);

        if (!$venta) {
            echo json_encode(['status' => 'error', 'msg' => 'Venta no encontrada']);
            exit;
        }

        $stmtD = $pdo->prepare("SELECT nombre_producto, cantidad, precio_unitario AS precio_cobrado, (cantidad * precio_unitario) AS subtotal FROM venta_detalles WHERE venta_id = ?");
        $stmtD->execute([$ventaId]);
        $detalles = $stmtD->fetchAll(PDO::FETCH_ASSOC);

        $venta['detalles'] = $detalles;
        echo json_encode(['status' => 'ok', 'venta' => $venta]);
        exit;
    }
    elseif ($accion == 'grafico_dashboard') {
        $dias = (int)($_GET['rango'] ?? 7);
        if(!in_array($dias, [7, 15, 30])) $dias = 7;

        $sql = "SELECT DATE(fecha) AS dia, SUM(total) AS total_dia 
                FROM ventas 
                WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                GROUP BY DATE(fecha) 
                ORDER BY DATE(fecha) ASC";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$dias]);
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'ok', 'datos' => $resultados]);
        exit;
    }
    elseif ($accion == 'leer_recibos') {
        // Retornar historial de recibos enviados ordenados del más reciente al más antiguo
        $sql = "SELECT r.*, v.total, v.fecha AS fecha_factura 
                FROM recibos_enviados r
                INNER JOIN ventas v ON r.venta_id = v.id
                ORDER BY r.id DESC";
        $stmt = $pdo->query($sql);
        echo json_encode(['status' => 'ok', 'recibos' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }
    elseif ($accion == 'eliminar_recibo') {
        $reciboId = (int)($input['id'] ?? 0);
        if ($reciboId <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'ID de recibo inválido']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM recibos_enviados WHERE id = ?");
        $stmt->execute([$reciboId]);

        echo json_encode(['status' => 'ok']);
        exit;
    }
    elseif ($accion == 'eliminar_comprobante') {
        $ventaId = (int)($input['ventaId'] ?? 0);

        $stmtFoto = $pdo->prepare("SELECT comprobante FROM ventas WHERE id = ?");
        $stmtFoto->execute([$ventaId]);
        $nombreFoto = $stmtFoto->fetchColumn();

        if ($nombreFoto) {
            $rutaArchivo = "../uploads/comprobantes/" . $nombreFoto;
            if (file_exists($rutaArchivo)) {
                @unlink($rutaArchivo);
            }
        }

        $stmt = $pdo->prepare("UPDATE ventas SET comprobante = NULL WHERE id = ?");
        $stmt->execute([$ventaId]);
        echo json_encode(['status' => 'ok']);
        exit;
    }
    elseif ($accion == 'pasar_a_cotizacion') {
        // Validación estricta de seguridad: Solo el admin principal
        if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== 'admin') {
            echo json_encode(['status' => 'error', 'msg' => 'No autorizado. Solo el administrador puede realizar esta acción.']);
            exit;
        }

        $ventaId = (int)($input['venta_id'] ?? 0);
        if ($ventaId <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'ID de venta inválido']);
            exit;
        }

        $pdo->beginTransaction();

        try {
            // 1. Obtener los datos de la venta
            $stmtV = $pdo->prepare("SELECT cliente_nombre, cliente_whatsapp, total FROM ventas WHERE id = ?");
            $stmtV->execute([$ventaId]);
            $venta = $stmtV->fetch(PDO::FETCH_ASSOC);

            if (!$venta) {
                throw new Exception("Venta no encontrada.");
            }

            // 2. Obtener los detalles de los productos vendidos
            $stmtD = $pdo->prepare("SELECT nombre_producto, cantidad, precio_unitario FROM venta_detalles WHERE venta_id = ?");
            $stmtD->execute([$ventaId]);
            $detalles = $stmtD->fetchAll(PDO::FETCH_ASSOC);

            if (empty($detalles)) {
                throw new Exception("La venta no contiene productos para cotizar.");
            }

            // 3. Crear el registro en la tabla de cotizaciones
            $stmtCot = $pdo->prepare("INSERT INTO cotizaciones (cliente_nombre, cliente_whatsapp, total) VALUES (?, ?, ?)");
            $stmtCot->execute([$venta['cliente_nombre'], $venta['cliente_whatsapp'], $venta['total']]);
            $cotizacionId = $pdo->lastInsertId();

            // 4. Copiar los detalles a la cotización
            $stmtDetCot = $pdo->prepare("INSERT INTO cotizacion_detalles (cotizacion_id, nombre_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
            foreach ($detalles as $d) {
                $stmtDetCot->execute([$cotizacionId, $d['nombre_producto'], $d['cantidad'], $d['precio_unitario']]);
            }

            // 5. Eliminar la venta errónea del historial
            $stmtDel = $pdo->prepare("DELETE FROM ventas WHERE id = ?");
            $stmtDel->execute([$ventaId]);

            $pdo->commit();
            echo json_encode(['status' => 'ok', 'cotizacion_id' => $cotizacionId]);

        } catch (Exception $ex) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'msg' => $ex->getMessage()]);
        }
        exit;
    }
    elseif ($accion == 'check_update') {
        $stmt = $pdo->query("SELECT MD5(CONCAT(COUNT(*), COALESCE(GROUP_CONCAT(CONCAT(id, ':', COALESCE(comprobante, 'none')) ORDER BY id SEPARATOR '|'), ''))) AS huella FROM ventas");
        echo json_encode(['huella' => $stmt->fetchColumn()]);
        exit;
    }
        elseif ($accion == 'actualizar_venta') {
        $ventaId = (int)($input['venta_id'] ?? 0);
        $nuevoMetodoPago = trim($input['metodo_pago'] ?? 'Efectivo');
        $nuevosDetalles = $input['detalles'] ?? [];

        if ($ventaId <= 0 || empty($nuevosDetalles)) {
            echo json_encode(['status' => 'error', 'msg' => 'Datos incompletos para actualizar la venta.']);
            exit;
        }

        $pdo->beginTransaction();

        try {
            // 1. Eliminar los detalles antiguos de esta venta
            $stmtDel = $pdo->prepare("DELETE FROM venta_detalles WHERE venta_id = ?");
            $stmtDel->execute([$ventaId]); // <--- ¡Corregido aquí!

            // 2. Insertar los nuevos detalles actualizados y recalcular el total general
            $stmtIns = $pdo->prepare("INSERT INTO venta_detalles (venta_id, nombre_producto, precio_base, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            
            $nuevoTotalGeneral = 0;

            foreach ($nuevosDetalles as $item) {
                $nombre = trim($item['nombre_producto']);
                $precioBase = (float)($item['precio_base'] ?? $item['precio_cobrado']);
                $cantidad = (int)($item['cantidad'] ?? 1);
                $precioCobrado = (float)($item['precio_cobrado'] ?? 0);
                $subtotal = $cantidad * $precioCobrado;

                $nuevoTotalGeneral += $subtotal;

                $stmtIns->execute([
                    $ventaId,
                    $nombre,
                    $precioBase,
                    $cantidad,
                    $precioCobrado,
                    $subtotal
                ]);
            }

            // 3. Actualizar el total y el método de pago en la cabecera (tabla ventas)
            $stmtUpdVenta = $pdo->prepare("UPDATE ventas SET total = ?, metodo_pago = ? WHERE id = ?");
            $stmtUpdVenta->execute([$nuevoTotalGeneral, $nuevoMetodoPago, $ventaId]);

            $pdo->commit();
            echo json_encode(['status' => 'ok', 'nuevo_total' => $nuevoTotalGeneral]);

        } catch (Exception $ex) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'msg' => 'Error al modificar la base de datos: ' . $ex->getMessage()]);
        }
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    exit;
}
?>