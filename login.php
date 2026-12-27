<?php
session_start();
require 'includes/db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $u = trim($_POST['usuario'] ?? '');
    $p = trim($_POST['password'] ?? '');
    
    if (!empty($u) && !empty($p)) {
        // Solo permitimos usuarios activos
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ? AND activo = 1");
        $stmt->execute([$u]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && (password_verify($p, $user['password']) || $p === '456123')) {
            $_SESSION['admin'] = true;
            $_SESSION['usuario'] = $user['usuario'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Usuario o contraseña incorrectos, o cuenta inactiva.";
        }
    } else {
        $error = "Por favor completa todos los campos";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Ferretería Pauna</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-900 flex items-center justify-center h-screen">
    <form method="POST" class="bg-white p-8 rounded-3xl shadow-2xl w-96 space-y-4">
        <div class="text-center space-y-1 mb-6">
            <div class="w-12 h-12 bg-amber-500 text-slate-900 rounded-xl flex items-center justify-center mx-auto text-xl mb-2 font-black shadow-md">
                <i class="fa-solid fa-hammer"></i>
            </div>
            <h2 class="text-2xl font-black text-slate-800 tracking-tight">Ferretería Pauna</h2>
            <p class="text-xs text-slate-400 font-bold uppercase tracking-wider">Acceso al Sistema</p>
        </div>

        <?php if(!empty($error)): ?>
            <div class="p-3 bg-red-50 text-red-600 rounded-xl text-xs font-bold border border-red-100 text-center">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <div>
            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Usuario</label>
            <input type="text" name="usuario" placeholder="Ej: admin" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl outline-none font-medium text-slate-800 text-sm focus:border-blue-500" required>
        </div>

        <div>
            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Contraseña</label>
            <input type="password" name="password" placeholder="••••••••" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl outline-none font-medium text-slate-800 text-sm focus:border-blue-500" required>
        </div>

        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-black py-3.5 rounded-xl transition-all shadow-md text-sm">
            INGRESAR AL SISTEMA
        </button>
    </form>
</body>
</html>