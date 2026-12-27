<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$accion = $_GET['accion'] ?? 'leer';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($accion == 'leer') {
        $estado = $_GET['estado'] ?? 'TODOS';
        $pagina = (int)($_GET['pagina'] ?? 1);
        $limite = 10;
        $inicio = ($pagina - 1) * $limite;

        $where = "";
        $params = [];
        if ($estado == 'PENDIENTE' || $estado == 'PAGADO') {
            $where = "WHERE estado = ?";
            $params[] = $estado;
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM fiadores $where");
        $stmtCount->execute($params);
        $totalRegistros = $stmtCount->fetchColumn();
        $totalPaginas = ceil($totalRegistros / $limite);

        $sql = "SELECT * FROM fiadores $where ORDER BY estado ASC, fecha_registro DESC LIMIT $inicio, $limite";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $fiadores = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'status' => 'ok',
            'fiadores' => $fiadores,
            'totalPaginas' => $totalPaginas,
            'paginaActual' => $pagina
        ]);
        exit;
    }
    
    elseif ($accion == 'detalles') {
        $id = $_GET['id'] ?? 0;
        
        $stmtF = $pdo->prepare("SELECT * FROM fiadores WHERE id = ?");
        $stmtF->execute([$id]);
        $fiador = $stmtF->fetch(PDO::FETCH_ASSOC);
        
        if (!$fiador) {
            echo json_encode(['status' => 'error', 'error' => 'No se encontró el fiador']);
            exit;
        }
        
        $stmtC = $pdo->prepare("SELECT * FROM fiador_comentarios WHERE fiador_id = ? ORDER BY fecha DESC");
        $stmtC->execute([$id]);
        $comentarios = $stmtC->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['status' => 'ok', 'fiador' => $fiador, 'comentarios' => $comentarios]);
        exit;
    }
    
    elseif ($accion == 'crear') {
        $nombre = trim($input['nombre'] ?? '');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $monto = (float)($input['monto'] ?? 0);
        $nota = trim($input['nota'] ?? '');

        if (empty($nombre) || $monto <= 0) {
            echo json_encode(['status' => 'error', 'error' => 'Nombre y monto inicial son obligatorios.']);
            exit;
        }

        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO fiadores (nombre, whatsapp, monto, estado) VALUES (?, ?, ?, 'PENDIENTE')");
        $stmt->execute([$nombre, $whatsapp, $monto]);
        $fiador_id = $pdo->lastInsertId();
        
        $comentarioInicial = "Apertura de cuenta. Deuda inicial: $" . number_format($monto, 0, ',', '.') . ". Detalle: " . $nota;
        $stmtC = $pdo->prepare("INSERT INTO fiador_comentarios (fiador_id, comentario, metodo_pago, abono) VALUES (?, ?, 'Ninguno', 0.00)");
        $stmtC->execute([$fiador_id, $comentarioInicial]);
        
        $pdo->commit();
        echo json_encode(['status' => 'ok', 'id' => $fiador_id]);
        exit;
    }
    
    elseif ($accion == 'agregar_comentario') {
        $fiador_id = (int)($input['fiador_id'] ?? 0);
        $comentario = trim($input['comentario'] ?? '');
        $metodo_pago = trim($input['metodo_pago'] ?? 'Ninguno');
        $abono = (float)($input['abono'] ?? 0.00);

        if ($fiador_id <= 0 || empty($comentario)) {
            echo json_encode(['status' => 'error', 'error' => 'El comentario no puede estar vacío.']);
            exit;
        }

        $pdo->beginTransaction();

        // 1. Obtener saldo actual
        $stmtSaldo = $pdo->prepare("SELECT monto FROM fiadores WHERE id = ?");
        $stmtSaldo->execute([$fiador_id]);
        $saldoActual = (float)$stmtSaldo->fetchColumn();

        // Si el abono es mayor que lo que debe, lo limitamos estrictamente al saldo actual para evitar negativos
        if ($abono > $saldoActual) {
            $abono = $saldoActual;
            $comentario .= " (Ajustado automáticamente al saldo total restante)";
        }

        // 2. Registrar movimiento
        $stmt = $pdo->prepare("INSERT INTO fiador_comentarios (fiador_id, comentario, metodo_pago, abono) VALUES (?, ?, ?, ?)");
        $stmt->execute([$fiador_id, $comentario, $metodo_pago, $abono]);

        // 3. Actualizar saldo y estado
        if ($abono > 0) {
            $nuevoSaldo = $saldoActual - $abono;
            $nuevoEstado = ($nuevoSaldo <= 0) ? 'PAGADO' : 'PENDIENTE';

            $stmtUpd = $pdo->prepare("UPDATE fiadores SET monto = ?, estado = ? WHERE id = ?");
            $stmtUpd->execute([$nuevoSaldo, $nuevoEstado, $fiador_id]);
        }

        $pdo->commit();
        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'editar_comentario') {
        $comentario_id = (int)($input['id'] ?? 0);
        $nuevo_abono = (float)($input['abono'] ?? 0.00);
        $comentario = trim($input['comentario'] ?? '');
        $metodo_pago = trim($input['metodo_pago'] ?? 'Ninguno');

        $pdo->beginTransaction();

        // Obtener datos anteriores
        $stmtOld = $pdo->prepare("SELECT fiador_id, abono FROM fiador_comentarios WHERE id = ?");
        $stmtOld->execute([$comentario_id]);
        $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC);

        if ($oldData) {
            $fiador_id = $oldData['fiador_id'];
            $old_abono = (float)$oldData['abono'];

            // Obtener saldo actual de la cuenta
            $stmtSaldo = $pdo->prepare("SELECT monto FROM fiadores WHERE id = ?");
            $stmtSaldo->execute([$fiador_id]);
            $saldoActual = (float)$stmtSaldo->fetchColumn();

            // Saldo real antes de este abono histórico
            $saldoRealSinEsteAbono = $saldoActual + $old_abono;

            // Evitar que el nuevo abono supere el límite posible de la deuda
            if ($nuevo_abono > $saldoRealSinEsteAbono) {
                $nuevo_abono = $saldoRealSinEsteAbono;
            }

            $diferencia = $nuevo_abono - $old_abono;

            // Actualizar nota
            $stmtUpd = $pdo->prepare("UPDATE fiador_comentarios SET comentario = ?, metodo_pago = ?, abono = ? WHERE id = ?");
            $stmtUpd->execute([$comentario, $metodo_pago, $nuevo_abono, $comentario_id]);

            if ($diferencia != 0) {
                $nuevoSaldo = $saldoActual - $diferencia;
                if ($nuevoSaldo < 0) $nuevoSaldo = 0;
                $nuevoEstado = ($nuevoSaldo <= 0) ? 'PAGADO' : 'PENDIENTE';

                $stmtFiador = $pdo->prepare("UPDATE fiadores SET monto = ?, estado = ? WHERE id = ?");
                $stmtFiador->execute([$nuevoSaldo, $nuevoEstado, $fiador_id]);
            }
        }

        $pdo->commit();
        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'eliminar_comentario') {
        $comentario_id = (int)($input['id'] ?? 0);

        $pdo->beginTransaction();

        $stmtOld = $pdo->prepare("SELECT fiador_id, abono FROM fiador_comentarios WHERE id = ?");
        $stmtOld->execute([$comentario_id]);
        $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC);

        if ($oldData) {
            $fiador_id = $oldData['fiador_id'];
            $old_abono = (float)$oldData['abono'];

            $stmtDel = $pdo->prepare("DELETE FROM fiador_comentarios WHERE id = ?");
            $stmtDel->execute([$comentario_id]);

            if ($old_abono > 0) {
                // Devolver el abono al saldo actual de forma controlada
                $stmtSaldo = $pdo->prepare("SELECT monto FROM fiadores WHERE id = ?");
                $stmtSaldo->execute([$fiador_id]);
                $nuevoSaldo = (float)$stmtSaldo->fetchColumn() + $old_abono;

                $stmtFiador = $pdo->prepare("UPDATE fiadores SET monto = ?, estado = 'PENDIENTE' WHERE id = ?");
                $stmtFiador->execute([$nuevoSaldo, $fiador_id]);
            }
        }

        $pdo->commit();
        echo json_encode(['status' => 'ok']);
        exit;
    }
    
    elseif ($accion == 'pagar') {
        $id = (int)($input['id'] ?? 0);
        $metodo_pago = trim($input['metodo_pago'] ?? 'Efectivo');

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'error' => 'ID inválido']);
            exit;
        }

        $pdo->beginTransaction();

        $stmtS = $pdo->prepare("SELECT monto FROM fiadores WHERE id = ?");
        $stmtS->execute([$id]);
        $saldoPendiente = (float)$stmtS->fetchColumn();

        if ($saldoPendiente <= 0) {
            echo json_encode(['status' => 'error', 'error' => 'Esta cuenta ya está saldada.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE fiadores SET estado = 'PAGADO', monto = 0.00 WHERE id = ?");
        $stmt->execute([$id]);
        
        $comentarioPago = "PAGO TOTAL REGISTRADO. Se saldó la cuenta por $" . number_format($saldoPendiente, 0, ',', '.');
        $stmtC = $pdo->prepare("INSERT INTO fiador_comentarios (fiador_id, comentario, metodo_pago, abono) VALUES (?, ?, ?, ?)");
        $stmtC->execute([$id, $comentarioPago, $metodo_pago, $saldoPendiente]);
        
        $pdo->commit();
        echo json_encode(['status' => 'ok']);
        exit;
    }
    
    elseif ($accion == 'exportar') {
        $ini = !empty($_GET['ini']) ? $_GET['ini'] : '2000-01-01';
        $fin = !empty($_GET['fin']) ? $_GET['fin'] : date('Y-m-d');

        $stmt = $pdo->prepare("SELECT 
                                f.id AS id_fiador, 
                                f.nombre, 
                                f.whatsapp, 
                                f.monto AS saldo_actual, 
                                f.estado, 
                                f.fecha_registro,
                                c.comentario AS movimiento,
                                c.metodo_pago,
                                c.abono,
                                c.fecha AS fecha_movimiento
                             FROM fiadores f
                             LEFT JOIN fiador_comentarios c ON f.id = c.fiador_id
                             WHERE DATE(f.fecha_registro) BETWEEN ? AND ?
                             ORDER BY f.id DESC, c.fecha DESC");
        $stmt->execute([$ini, $fin]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    elseif ($accion == 'eliminar') {
        $id = (int)($input['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM fiadores WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'ok']);
        exit;
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()]);
    exit;
}