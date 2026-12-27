<?php
// dashboard.php
require 'includes/auth.php';
require 'includes/db.php';

$hoy = date('Y-m-d');

$stmtVentas = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE DATE(fecha) = ?");
$stmtVentas->execute([$hoy]);
$totalVentasHoy = $stmtVentas->fetchColumn();

$stmtFiadores = $pdo->query("SELECT COALESCE(SUM(monto), 0) FROM fiadores WHERE estado = 'PENDIENTE'");
$totalFiadoresPorCobrar = $stmtFiadores->fetchColumn();

$stmtAlquileres = $pdo->query("SELECT COUNT(*) FROM alquileres WHERE estado = 'ACTIVO'");
$alquileresActivos = $stmtAlquileres->fetchColumn();

$stmtEnvios = $pdo->prepare("SELECT COUNT(*) FROM envios WHERE fecha_programada = ? AND estado IN ('PENDIENTE', 'EN_RUTA')");
$stmtEnvios->execute([$hoy]);
$enviosPendientesHoy = $stmtEnvios->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Ferretería Pauna</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-7xl mx-auto p-6 space-y-6">
        
        <!-- KPI METRICS GRID -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <!-- Tarjetas de Métricas -->
            <div class="bg-white p-5 rounded-2xl border flex items-center justify-between shadow-sm">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Ventas de Hoy</p>
                    <p class="text-xl font-black text-emerald-600 mt-1">$ <?= number_format($totalVentasHoy, 0, ',', '.') ?></p>
                </div>
                <div class="bg-emerald-50 text-emerald-600 p-3 rounded-xl text-lg"><i class="fa-solid fa-money-bill-trend-up"></i></div>
            </div>
            <div class="bg-white p-5 rounded-2xl border flex items-center justify-between shadow-sm">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Cuentas Fiadas</p>
                    <p class="text-xl font-black text-amber-500 mt-1">$ <?= number_format($totalFiadoresPorCobrar, 0, ',', '.') ?></p>
                </div>
                <div class="bg-amber-50 text-amber-500 p-3 rounded-xl text-lg"><i class="fa-solid fa-people-carry-box"></i></div>
            </div>
            <div class="bg-white p-5 rounded-2xl border flex items-center justify-between shadow-sm">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Alquileres Activos</p>
                    <p class="text-xl font-black text-blue-600 mt-1"><?= $alquileresActivos ?> Alquilados</p>
                </div>
                <div class="bg-blue-50 text-blue-600 p-3 rounded-xl text-lg"><i class="fa-solid fa-truck-ramp-box"></i></div>
            </div>
            <div class="bg-white p-5 rounded-2xl border flex items-center justify-between shadow-sm">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Despachos de Hoy</p>
                    <p class="text-xl font-black text-rose-500 mt-1"><?= $enviosPendientesHoy ?> Envíos</p>
                </div>
                <div class="bg-rose-50 text-rose-500 p-3 rounded-xl text-lg"><i class="fa-solid fa-truck-fast"></i></div>
            </div>
        </div>

        <!-- SECCIÓN DE GRÁFICO CON SELECTOR -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm lg:col-span-2 space-y-4">
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-slate-700 text-sm uppercase tracking-wider"><i class="fa-solid fa-chart-line text-blue-500 mr-2"></i> Rendimiento Financiero</h3>
                    
                    <!-- SELECTOR DE RANGOS DINÁMICOS -->
                    <div class="flex bg-slate-100 p-1 rounded-xl">
                        <button onclick="actualizarGrafico(7, this)" class="btn-rango bg-white px-3 py-1 rounded-lg text-xs font-bold text-slate-700 shadow-sm transition-all">7 Días</button>
                        <button onclick="actualizarGrafico(15, this)" class="btn-rango px-3 py-1 rounded-lg text-xs font-bold text-slate-500 transition-all">15 Días</button>
                        <button onclick="actualizarGrafico(30, this)" class="btn-rango px-3 py-1 rounded-lg text-xs font-bold text-slate-500 transition-all">Mensual</button>
                    </div>
                </div>
                <canvas id="graficoVentasReal" class="max-h-[280px]"></canvas>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                <h3 class="font-bold text-slate-700 text-sm uppercase tracking-wider border-b pb-2"><i class="fa-solid fa-bell text-amber-500 mr-2 animate-bounce"></i> Alertas de Hoy</h3>
                <div id="listaAlertas" class="space-y-3 overflow-y-auto max-h-[280px]">
                    <div class="text-center text-slate-400 text-xs py-10">Buscando alertas de cobro o entrega...</div>
                </div>
            </div>
        </div>
    </main>

    <script>
        let miGrafico = null;

        async function actualizarGrafico(rango, botonActivo) {
            // Estética de botones activos
            document.querySelectorAll('.btn-rango').forEach(b => {
                b.classList.remove('bg-white', 'text-slate-700', 'shadow-sm');
                b.classList.add('text-slate-500');
            });
            botonActivo.classList.add('bg-white', 'text-slate-700', 'shadow-sm');
            botonActivo.classList.remove('text-slate-500');

            // Consultar API PHP
            try {
                const res = await fetch(`api/gestionar_ventas.php?accion=grafico_dashboard&rango=${rango}`);
                const data = await res.json();

                if (data.status === 'ok') {
                    const etiquetas = data.datos.map(d => d.dia);
                    const valores = data.datos.map(d => parseFloat(d.total_dia));

                    if (miGrafico) {
                        miGrafico.destroy();
                    }

                    const ctx = document.getElementById('graficoVentasReal').getContext('2d');
                    miGrafico = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: etiquetas,
                            datasets: [{
                                label: 'Venta Consolidada ($)',
                                data: valores,
                                borderColor: '#2563eb',
                                backgroundColor: 'rgba(37, 99, 235, 0.08)',
                                borderWidth: 3,
                                fill: true,
                                tension: 0.3,
                                pointBackgroundColor: '#2563eb'
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                y: { beginAtZero: true, ticks: { callback: v => '$' + parseInt(v).toLocaleString('es-CO') } }
                            }
                        }
                    });
                }
            } catch (err) {
                console.error("Error al actualizar el gráfico:", err);
            }
        }

        async function checkAlertasDiarias() {
            const cont = document.getElementById('listaAlertas');
            let AlertasHtml = "";
            let contadorAlertas = 0;

            try {
                const resEnvios = await fetch('api/gestionar_envios.php?accion=check_pendientes');
                const dataEnv = await resEnvios.json();
                if (dataEnv.status === 'ok' && dataEnv.pendientes.length > 0) {
                    dataEnv.pendientes.forEach(e => {
                        contadorAlertas++;
                        AlertasHtml += `
                            <div class="p-3 bg-blue-50 border border-blue-100 rounded-2xl flex items-start gap-3">
                                <span class="text-blue-600 text-lg mt-0.5"><i class="fa-solid fa-truck-fast"></i></span>
                                <div class="text-xs">
                                    <p class="font-bold text-blue-900 uppercase">Entrega de Pedido</p>
                                    <p class="text-slate-600 mt-0.5">Cliente: <b>${e.cliente_nombre}</b></p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">📦 ${e.detalles_envio}</p>
                                </div>
                            </div>`;
                    });
                }

                const resAlq = await fetch('api/gestionar_alquileres.php?accion=check_pendientes');
                const dataAlq = await resAlq.json();
                if (dataAlq.status === 'ok' && dataAlq.pendientes.length > 0) {
                    dataAlq.pendientes.forEach(a => {
                        contadorAlertas++;
                        AlertasHtml += `
                            <div class="p-3 bg-amber-50 border border-amber-100 rounded-2xl flex items-start gap-3">
                                <span class="text-amber-600 text-lg mt-0.5"><i class="fa-solid fa-calendar-check"></i></span>
                                <div class="text-xs">
                                    <p class="font-bold text-amber-900 uppercase">${a.tipo}</p>
                                    <p class="text-slate-600 mt-0.5">Cliente: <b>${a.cliente}</b></p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Herramienta: ${a.herramienta}</p>
                                </div>
                            </div>`;
                    });
                }

                if(contadorAlertas === 0) {
                    cont.innerHTML = `<div class="text-center text-slate-400 text-xs py-12 font-bold"><i class="fa-solid fa-circle-check text-green-500 text-xl block mb-2"></i>No hay tareas para hoy.</div>`;
                } else {
                    cont.innerHTML = AlertasHtml;
                }
            } catch (err) {
                cont.innerHTML = `<div class="text-center text-rose-500 text-xs py-10">Error al buscar alertas.</div>`;
            }
        }

        window.onload = () => {
            actualizarGrafico(7, document.querySelector('.btn-rango'));
            checkAlertasDiarias();
        };
    </script>
</body>
</html>