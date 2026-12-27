<?php
// includes/navbar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<nav class="bg-slate-900 text-white shadow-xl mb-6 sticky top-0 z-40 border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 flex justify-between items-center h-14">
        
        <!-- Identidad Visual -->
        <div class="flex items-center gap-3">
            <div class="bg-amber-500 p-1.5 rounded-lg text-slate-900 flex items-center justify-center">
                <i class="fa-solid fa-hammer text-md"></i>
            </div>
            <div>
                <h1 class="font-black uppercase tracking-tighter text-sm leading-none">Ferretería Pauna</h1>
                <p class="text-[9px] text-slate-400 font-bold uppercase mt-0.5 leading-none">Cajero: <span class="text-amber-400"><?= htmlspecialchars($_SESSION['usuario'] ?? 'Admin') ?></span></p>
            </div>
        </div>
        
        <!-- Enlaces Compactos en una sola fila -->
        <div class="flex items-center gap-1">
            <a href="dashboard.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-chart-pie"></i> <span class="hidden xl:inline">Inicio</span>
            </a>
            <a href="index.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-cash-register"></i> Ventas <span class="hidden xl:inline">(POS)</span>
            </a>
            <a href="ventas.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'ventas.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-file-invoice-dollar"></i> <span class="hidden xl:inline">Historial</span><span class="xl:hidden">Facturas</span>
            </a>
            <a href="fiadores.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'fiadores.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-people-carry-box"></i> <span class="hidden xl:inline">Fiadores</span><span class="xl:hidden">Fiados</span>
            </a>
            <a href="productos.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'productos.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-boxes-stacked"></i> <span class="hidden xl:inline">Inventario</span><span class="xl:hidden">Stock</span>
            </a>
            <a href="alquileres.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'alquileres.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-truck-ramp-box"></i> <span class="hidden xl:inline">Alquileres</span><span class="xl:hidden">Renta</span>
            </a>
            <a href="envios.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'envios.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-truck-fast"></i> <span class="hidden xl:inline">Envíos</span><span class="xl:hidden">Envíos</span>
            </a>
            <a href="whatsapp.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'whatsapp.php' ? 'bg-green-600 text-white hover:bg-green-600' : '' ?>">
                <i class="fa-brands fa-whatsapp"></i> <span class="hidden xl:inline">WhatsApp</span>
            </a>

            <?php if (isset($_SESSION['usuario']) && $_SESSION['usuario'] === 'admin'): ?>
                <a href="usuarios.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                    <i class="fa-solid fa-users-gear"></i> <span class="hidden xl:inline">Usuarios</span>
                </a>
            <?php endif; ?>

            <a href="clientes.php" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-address-book"></i> <span class="hidden xl:inline">Clientes</span>
            </a>

            <a href="index.php?cotizaciones=1" class="px-2.5 py-1.5 rounded-lg hover:bg-slate-800 text-slate-300 transition-all flex items-center gap-1.5 text-xs font-bold <?= isset($_GET['cotizaciones']) ? 'bg-blue-600 text-white hover:bg-blue-600' : '' ?>">
                <i class="fa-solid fa-file-invoice"></i> Cotizaciones
            </a>
            
            <div class="h-6 w-[1px] bg-slate-800 mx-1"></div>

            <a href="logout.php" class="px-2.5 py-1.5 rounded-lg hover:bg-red-950 transition-all flex items-center gap-1 text-xs font-bold text-red-400">
                <i class="fa-solid fa-right-from-bracket"></i> <span class="hidden lg:inline">Salir</span>
            </a>
        </div>
    </div>
</nav>