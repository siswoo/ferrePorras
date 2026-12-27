<?php 
require 'includes/auth.php'; 
require 'includes/db.php';

$mensaje_exito = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $url_bot = trim($_POST['url_bot'] ?? '');
    $numero_whatsapp = trim($_POST['numero_whatsapp'] ?? '');
    
    if (empty($url_bot)) {
        $url_bot = 'http://localhost:3000';
    }
    
    // Guardar URL del Bot
    $stmt1 = $pdo->prepare("INSERT INTO configuracion (clave, valor) VALUES ('url_bot', ?) ON DUPLICATE KEY UPDATE valor = ?");
    $stmt1->execute([$url_bot, $url_bot]);

    // Guardar Número Oficial de WhatsApp
    $stmt2 = $pdo->prepare("INSERT INTO configuracion (clave, valor) VALUES ('numero_whatsapp', ?) ON DUPLICATE KEY UPDATE valor = ?");
    $stmt2->execute([$numero_whatsapp, $numero_whatsapp]);

    $mensaje_exito = "¡Configuración guardada correctamente!";
}

// Cargar valores actuales
$stmtGet1 = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'url_bot'");
$stmtGet1->execute();
$url_actual = $stmtGet1->fetchColumn() ?: 'http://localhost:3000';

$stmtGet2 = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'numero_whatsapp'");
$stmtGet2->execute();
$numero_actual = $stmtGet2->fetchColumn() ?: '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Conexión WhatsApp - Ferretería Pauna</title>
    <link rel="stylesheet" href="assets/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/tailwind.js"></script>
    <script src="assets/sweetalert2.js"></script>
    <script src="assets/qrcode.min.js"></script>
    <script src="assets/xlsx.full.min.js"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-4xl mx-auto p-6 space-y-6">
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-200 text-center space-y-6">
            <div class="space-y-2">
                <span class="bg-emerald-100 text-emerald-800 text-xs font-black px-3 py-1 rounded-full uppercase tracking-wider">Módulo de Enlace</span>
                <h2 class="text-3xl font-black text-slate-800">Conexión de WhatsApp</h2>
                <p class="text-slate-500 text-sm">Configura la URL del bot y el número oficial para recibir comprobantes Nequi.</p>
            </div>

            <?php if (!empty($mensaje_exito)): ?>
                <div class="p-4 bg-emerald-50 text-emerald-700 rounded-2xl font-bold text-sm border border-emerald-100">
                    <?= $mensaje_exito ?>
                </div>
            <?php endif; ?>

            <!-- FORMULARIO DE CONFIGURACIÓN -->
            <form method="POST" class="bg-slate-50 p-6 rounded-3xl border border-slate-200 text-left space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">URL del Túnel del Bot</label>
                        <input type="text" name="url_bot" value="<?= htmlspecialchars($url_actual) ?>" 
                            class="w-full p-3 bg-white border border-slate-300 rounded-xl outline-none font-medium text-slate-800 text-sm focus:border-emerald-500 transition-all" 
                            placeholder="http://localhost:3000">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Número WhatsApp Oficial (Sin +57)</label>
                        <input type="text" name="numero_whatsapp" value="<?= htmlspecialchars($numero_actual) ?>" required
                            class="w-full p-3 bg-white border border-slate-300 rounded-xl outline-none font-bold text-emerald-600 text-sm focus:border-emerald-500 transition-all" 
                            placeholder="Ej: 3124567890">
                    </div>
                </div>
                
                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3.5 rounded-xl transition-all text-sm shadow-sm">
                    Guardar Configuración
                </button>
            </form>

            <!-- TARJETA DE ESTADO Y QR -->
            <div id="contenedorEstado" class="p-8 bg-slate-50 rounded-3xl border-2 border-dashed border-slate-200 flex flex-col items-center justify-center min-h-[350px]">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mb-4"></div>
                <p class="text-slate-500 font-bold">Conectando con el servidor de mensajería...</p>
            </div>
        </div>
    </main>

    <script>
        const urlBotConfigurada = "<?= $url_actual ?>";

        async function consultarEstadoBot() {
            try {
                const res = await fetch(`${urlBotConfigurada}/estado-whatsapp`);
                const data = await res.json();
                
                const contenedor = document.getElementById('contenedorEstado');

                if (data.estado === 'CONECTADO') {
                    contenedor.innerHTML = `
                        <div class="space-y-4">
                            <div class="w-20 h-20 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto text-4xl shadow-sm">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <h3 class="text-xl font-black text-slate-800">¡WhatsApp Conectado con Éxito!</h3>
                            <p class="text-sm text-slate-500">Servidor activo en: <b class="text-slate-700">${urlBotConfigurada}</b></p>
                            <span class="inline-block bg-green-500 text-white font-bold text-xs px-4 py-1.5 rounded-full shadow-sm">🟢 En Línea</span>
                        </div>
                    `;
                } else if (data.estado === 'ESPERANDO_ESCANEO' && data.qr) {
                    contenedor.innerHTML = `
                        <div class="space-y-4">
                            <h3 class="text-lg font-bold text-slate-700">Escanea este código con tu celular:</h3>
                            <div class="bg-white p-4 rounded-2xl shadow-md inline-block border">
                                <img src="${data.qr}" alt="Código QR WhatsApp" class="w-64 h-64 mx-auto">
                            </div>
                            <p class="text-xs text-amber-600 font-bold animate-pulse">Esperando lectura de QR...</p>
                        </div>
                    `;
                } else {
                    contenedor.innerHTML = `
                        <div class="space-y-3">
                            <div class="text-amber-500 text-4xl mb-2"><i class="fa-solid fa-triangle-exclamation"></i></div>
                            <h3 class="font-bold text-slate-700 text-lg">Iniciando servicio...</h3>
                            <p class="text-xs text-slate-400">Verifica que el bot de Node.js esté encendido en la PC.</p>
                        </div>
                    `;
                }
            } catch (err) {
                document.getElementById('contenedorEstado').innerHTML = `
                    <div class="space-y-3 text-red-500">
                        <i class="fa-solid fa-circle-xmark text-4xl mb-2"></i>
                        <h3 class="font-bold text-lg">No se pudo conectar al Bot</h3>
                        <p class="text-xs text-slate-500 font-medium">Intentando conectar a: <b>${urlBotConfigurada}</b></p>
                    </div>
                `;
            }
        }

        setInterval(consultarEstadoBot, 3000);
        window.onload = consultarEstadoBot;
    </script>
</body>
</html>