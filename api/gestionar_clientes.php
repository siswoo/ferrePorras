<?php
// api/gestionar_clientes.php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

$accion = $_GET['accion'] ?? 'leer';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($accion == 'leer') {
        $q = trim($_GET['q'] ?? '');
        $where = "";
        $params = [];
        if (!empty($q)) {
            $where = "WHERE nombre LIKE ? OR whatsapp LIKE ? OR documento LIKE ?";
            $params = ["%$q%", "%$q%", "%$q%"];
        }
        $sql = "SELECT * FROM clientes $where ORDER BY ultima_compra DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['status' => 'ok', 'clientes' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }
    
    elseif ($accion == 'guardar_manual') {
        $nombre = trim($input['nombre'] ?? '');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $documento = trim($input['documento'] ?? '');
        $tipo = trim($input['tipo'] ?? 'NATURAL');
        $direccion = trim($input['direccion'] ?? '');

        if (empty($nombre) || empty($whatsapp)) {
            echo json_encode(['status' => 'error', 'msg' => 'Nombre y WhatsApp son obligatorios']);
            exit;
        }

        // Usamos ON DUPLICATE KEY UPDATE para prevenir colisiones con la restricción UNIQUE de la columna whatsapp
        $stmt = $pdo->prepare("INSERT INTO clientes (nombre, whatsapp, documento, tipo, direccion) 
                               VALUES (?, ?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE 
                               nombre = VALUES(nombre), 
                               documento = VALUES(documento), 
                               tipo = VALUES(tipo), 
                               direccion = VALUES(direccion)");
        $stmt->execute([$nombre, $whatsapp, $documento, $tipo, $direccion]);

        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'editar') {
        $id = (int)($input['id'] ?? 0);
        $nombre = trim($input['nombre'] ?? '');
        $whatsapp = trim($input['whatsapp'] ?? '');
        $documento = trim($input['documento'] ?? '');
        $tipo = trim($input['tipo'] ?? 'NATURAL');
        $direccion = trim($input['direccion'] ?? '');

        if ($id <= 0 || empty($nombre) || empty($whatsapp)) {
            echo json_encode(['status' => 'error', 'msg' => 'Datos incompletos']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE clientes SET nombre = ?, whatsapp = ?, documento = ?, tipo = ?, direccion = ? WHERE id = ?");
        $stmt->execute([$nombre, $whatsapp, $documento, $tipo, $direccion, $id]);
        echo json_encode(['status' => 'ok']);
        exit;
    }

    elseif ($accion == 'eliminar') {
        $id = (int)($input['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'ok']);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    exit;
}