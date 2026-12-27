<?php
require '../includes/db.php';
require '../includes/auth.php';

header('Content-Type: application/json');

// Solo el admin principal puede gestionar usuarios
if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== 'admin') {
    echo json_encode(['status' => 'error', 'msg' => 'No autorizado.']);
    exit;
}

$accion = $_GET['accion'] ?? 'leer';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($accion == 'leer') {
        // Leemos todos incluyendo su estado activo/inactivo
        $stmt = $pdo->query("SELECT id, usuario, activo, creado_en FROM usuarios ORDER BY id ASC");
        echo json_encode(['status' => 'ok', 'usuarios' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }
    elseif ($accion == 'crear') {
        $usuario = trim($input['usuario'] ?? '');
        $password = trim($input['password'] ?? '');

        if (empty($usuario) || empty($password)) {
            echo json_encode(['status' => 'error', 'msg' => 'Completa usuario y contraseña']);
            exit;
        }

        $stmtCheck = $pdo->prepare("SELECT id, activo FROM usuarios WHERE usuario = ?");
        $stmtCheck->execute([$usuario]);
        $existente = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($existente) {
            // Si existía pero estaba desactivado, lo reactivamos con la nueva contraseña
            if ($existente['activo'] == 0) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmtUpd = $pdo->prepare("UPDATE usuarios SET password = ?, activo = 1 WHERE id = ?");
                $stmtUpd->execute([$passwordHash, $existente['id']]);
                echo json_encode(['status' => 'ok', 'reactivado' => true]);
                exit;
            } else {
                echo json_encode(['status' => 'error', 'msg' => 'Este usuario ya existe y está activo']);
                exit;
            }
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, activo) VALUES (?, ?, 1)");
        $stmt->execute([$usuario, $passwordHash]);

        echo json_encode(['status' => 'ok', 'id' => $pdo->lastInsertId()]);
        exit;
    }
    elseif ($accion == 'cambiar_estado') {
        $id = (int)($input['id'] ?? 0);
        $nuevoEstado = (int)($input['activo'] ?? 0);

        // Proteger al admin principal
        $stmtGet = $pdo->prepare("SELECT usuario FROM usuarios WHERE id = ?");
        $stmtGet->execute([$id]);
        $userTarget = $stmtGet->fetchColumn();

        if ($userTarget === 'admin') {
            echo json_encode(['status' => 'error', 'msg' => 'No se puede desactivar al administrador principal']);
            exit;
        }

        // Soft Delete: actualizamos la columna activo en vez de hacer DELETE
        $stmt = $pdo->prepare("UPDATE usuarios SET activo = ? WHERE id = ?");
        $stmt->execute([$nuevoEstado, $id]);

        echo json_encode(['status' => 'ok']);
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    exit;
}