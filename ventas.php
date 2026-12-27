<?php 
require 'includes/auth.php';
require 'includes/db.php';

$stmtUrl = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'url_bot'");
$stmtUrl->execute();
$url_bot_dinamica = $stmtUrl->fetchColumn() ?: 'http://localhost:3000';

$stmtNum = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'numero_whatsapp'");
$stmtNum->execute();
$numero_whatsapp_oficial = $stmtNum->fetchColumn() ?: '3000000000';

$esAdmin = (isset($_SESSION['usuario']) && $_SESSION['usuario'] === 'admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Ventas - Ferretería Pauna</title>
    <link rel="stylesheet" href="assets/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/tailwind.js"></script>
    <script src="assets/sweetalert2.js"></script>
    <script src="assets/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-7xl mx-auto p-6 space-y-6">
        
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest flex items-center gap-2">
                    <i class="fa-solid fa-sliders text-blue-500"></i> Filtros de Auditoría
                </h3>
                
                <button onclick="abrirModalHistorialRecibos()" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-4 py-2 rounded-xl transition-all shadow-sm flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-amber-500"></i> Ver Recibos Enviados
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Desde</label>
                    <input type="date" id="fechaIni" onchange="paginaActual=1; cargarVentas()" class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm font-medium w-full">
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Hasta</label>
                    <input type="date" id="fechaFin" onchange="paginaActual=1; cargarVentas()" class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm font-medium w-full">
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Método de Pago</label>
                    <select id="filtroPago" onchange="paginaActual=1; renderizarTabla()" class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm font-bold w-full">
                        <option value="TODOS">Todos los métodos</option>
                        <option value="Efectivo">Efectivo</option>
                        <option value="Nequi">Nequi</option>
                        <option value="Daviplata">Daviplata</option>
                        <option value="Transferencia">Transferencia</option>
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Atendido Por</label>
                    <input type="text" id="filtroResponsable" onkeyup="paginaActual=1; renderizarTabla()" placeholder="Nombre del cajero..." class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm font-medium w-full">
                </div>
                <div class="flex gap-2">
                    <button onclick="exportarExcel(false)" class="bg-emerald-600 text-white px-4 py-2.5 rounded-xl font-bold text-xs hover:bg-emerald-700 transition-all flex-1 text-center"><i class="fa-solid fa-file-excel mr-1"></i> Resumen</button>
                    <button onclick="exportarExcel(true)" class="bg-blue-600 text-white px-4 py-2.5 rounded-xl font-bold text-xs hover:bg-blue-700 transition-all flex-1 text-center"><i class="fa-solid fa-boxes-packing mr-1"></i> Detalle</button>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-sm border overflow-hidden flex flex-col">
            <div class="p-5 border-b bg-slate-50 flex justify-between items-center">
                <h2 class="font-black text-slate-700 uppercase text-sm">Registro de Facturación</h2>
                <span id="contador-ventas" class="text-xs font-bold bg-slate-200 px-3 py-1 rounded-full text-slate-700">0 ventas filtradas</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-400 font-bold border-b">
                        <tr>
                            <th class="p-4">ID</th>
                            <th class="p-4">Fecha</th>
                            <th class="p-4">Pago</th>
                            <th class="p-4">Atendido</th>
                            <th class="p-4 text-center">Unid</th>
                            <th class="p-4 text-center">Soporte</th>
                            <th class="p-4 text-center">Acciones y Logística</th>
                            <th class="p-4 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody id="bodyVentas" class="divide-y"></tbody>
                </table>
            </div>

            <div class="p-5 bg-slate-50 border-t flex flex-wrap justify-between items-center gap-4">
                <span id="infoPaginacion" class="text-xs font-bold text-slate-500">Mostrando 0-0 de 0 ventas</span>
                <div id="controlesPaginacion" class="flex gap-1"></div>
            </div>
        </div>
    </main>

    <!-- MODAL EDITAR VENTA (CON BUSCADOR PARA AGREGAR PRODUCTOS) -->
    <div id="modalEditarVenta" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-2xl p-6 rounded-3xl shadow-2xl space-y-4 max-h-[90vh] flex flex-col">
            <div class="flex justify-between items-center border-b pb-3 shrink-0">
                <h3 id="tituloModalEditar" class="font-black text-lg text-slate-800">Modificar Venta</h3>
                <button onclick="cerrarModalEditarVenta()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <input type="hidden" id="editVentaId">

            <!-- BUSCADOR PARA AGREGAR MÁS PRODUCTOS -->
            <div class="bg-slate-50 p-3 rounded-2xl border space-y-2 shrink-0 relative">
                <label class="text-[10px] font-bold text-slate-400 uppercase block">Agregar Producto Adicional</label>
                <div class="relative">
                    <input type="text" id="buscadorEdicion" onkeyup="buscarProductoEdicion()" placeholder="Buscar producto en inventario..." class="w-full bg-white border p-2.5 rounded-xl outline-none text-xs font-medium">
                    <div id="resultadosEdicion" class="absolute left-0 right-0 top-full mt-1 bg-white border rounded-xl shadow-lg max-h-48 overflow-y-auto z-30 hidden divide-y"></div>
                </div>
            </div>

            <div class="flex justify-between items-center bg-slate-50 p-4 rounded-2xl shrink-0">
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Método de Pago</label>
                    <select id="editMetodoPago" class="p-2 border rounded-xl text-xs font-bold outline-none bg-white">
                        <option value="Efectivo">Efectivo</option>
                        <option value="Nequi">Nequi</option>
                        <option value="Daviplata">Daviplata</option>
                        <option value="Transferencia">Transferencia</option>
                    </select>
                </div>
                <div class="text-right">
                    <span class="text-[10px] font-bold text-slate-400 uppercase block">Nuevo Total</span>
                    <span id="editTotalCalculado" class="text-2xl font-black text-emerald-600">$ 0</span>
                </div>
            </div>

            <div class="overflow-y-auto flex-1 space-y-3 pr-1" id="listaDetallesEdicion">
                <!-- Se cargan los productos de la venta aquí -->
            </div>

            <div class="flex gap-2 pt-2 shrink-0">
                <button onclick="cerrarModalEditarVenta()" class="w-1/2 bg-slate-200 py-3 rounded-xl font-bold text-xs">Cancelar</button>
                <button onclick="guardarCambiosVenta()" class="w-1/2 bg-blue-600 text-white py-3 rounded-xl font-bold text-xs shadow-md">Actualizar Venta</button>
            </div>
        </div>
    </div>

    <!-- MODAL RECIBO PDF -->
    <div id="modalReciboPDF" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-md p-6 rounded-3xl shadow-2xl space-y-4">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="font-black text-lg text-slate-800">Enviar Recibo PDF Personalizado</h3>
                <button onclick="cerrarModalRecibo()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <input type="hidden" id="reciboVentaId">
            <div>
                <label class="text-xs font-bold text-slate-400 uppercase block mb-1">Tipo de Cliente</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="btnTipoNatural" onclick="seleccionarTipoCliente('NATURAL')" class="p-3 border-2 rounded-xl font-bold text-sm bg-blue-50 border-blue-600 text-blue-700">Persona Natural</button>
                    <button type="button" id="btnTipoEmpresa" onclick="seleccionarTipoCliente('EMPRESA')" class="p-3 border-2 rounded-xl font-bold text-sm bg-slate-50 border-slate-200 text-slate-600">Empresa / NIT</button>
                </div>
            </div>
            <div class="space-y-3">
                <div>
                    <label id="lblNombre" class="text-xs font-bold text-slate-400 uppercase block mb-1">Nombre Completo del Cliente</label>
                    <input type="text" id="reciboNombre" placeholder="Ej: Juan Pérez" class="w-full p-3 bg-slate-50 border rounded-xl outline-none font-medium text-sm">
                </div>
                <div>
                    <label id="lblDocumento" class="text-xs font-bold text-slate-400 uppercase block mb-1">Cédula / Documento</label>
                    <input type="text" id="reciboDocumento" placeholder="Ej: 1012345678" class="w-full p-3 bg-slate-50 border rounded-xl outline-none font-medium text-sm">
                </div>
                <div id="campoDireccion" class="hidden">
                    <label class="text-xs font-bold text-slate-400 uppercase block mb-1">Dirección (Opcional)</label>
                    <input type="text" id="reciboDireccion" placeholder="Ej: Carrera 15 # 45-20" class="w-full p-3 bg-slate-50 border rounded-xl outline-none font-medium text-sm">
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-400 uppercase block mb-1">WhatsApp Destino (Sin +57)</label>
                    <input type="text" id="reciboWhatsapp" placeholder="Ej: 3124567890" class="w-full p-3 bg-slate-50 border rounded-xl outline-none font-bold text-emerald-600 text-sm">
                </div>
            </div>
            <button onclick="procesarEnvioPDF()" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3.5 rounded-xl transition-all shadow-md flex items-center justify-center gap-2">
                <i class="fa-brands fa-whatsapp text-lg"></i> GENERAR Y ENVIAR RECIBO
            </button>
        </div>
    </div>

    <!-- MODAL HISTORIAL DE RECIBOS ENVIADOS -->
    <div id="modalHistorialRecibos" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-2xl p-6 rounded-3xl shadow-2xl space-y-4 max-h-[85vh] flex flex-col">
            <div class="flex justify-between items-center border-b pb-3 shrink-0">
                <h3 class="font-black text-lg text-slate-800"><i class="fa-solid fa-clock-rotate-left mr-2 text-blue-500"></i> Auditoría de Recibos Enviados</h3>
                <button onclick="cerrarModalHistorialRecibos()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <div class="overflow-y-auto flex-1 pr-1 space-y-3" id="listaHistorialRecibos">
                <p class="text-center text-slate-400 text-xs py-10">Cargando bitácora de envíos...</p>
            </div>
            <button onclick="cerrarModalHistorialRecibos()" class="w-full bg-slate-100 text-slate-500 font-bold py-3 rounded-xl text-xs shrink-0">Cerrar Historial</button>
        </div>
    </div>

    <script>
        const URL_BOT = "<?= $url_bot_dinamica ?>";
        const NUMERO_OFICIAL = "<?= $numero_whatsapp_oficial ?>";
        let todasLasVentas = [];
        let ventasFiltradas = [];
        let detallesVentaEnEdicion = [];
        let huellaActual = "";
        let tipoClienteSeleccionado = 'NATURAL';
        
        let paginaActual = 1;
        const limiteVentasPorPagina = 10;

        function formatear(v) { return '$ ' + parseInt(v).toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); }

        async function cargarVentas() {
            const ini = document.getElementById('fechaIni').value;
            const fin = document.getElementById('fechaFin').value;
            
            const res = await fetch(`api/gestionar_ventas.php?accion=leer&ini=${ini}&fin=${fin}`);
            todasLasVentas = await res.json();
            renderizarTabla();
        }

        function renderizarTabla() {
            const metodoSel = document.getElementById('filtroPago').value;
            const respFiltro = document.getElementById('filtroResponsable').value.toLowerCase();

            ventasFiltradas = todasLasVentas.filter(v => {
                const coincideMetodo = (metodoSel === 'TODOS' || (v.metodo_pago && v.metodo_pago.toLowerCase().includes(metodoSel.toLowerCase())));
                const coincideResponsable = (v.responsable && v.responsable.toLowerCase().includes(respFiltro));
                return coincideMetodo && coincideResponsable;
            });

            document.getElementById('contador-ventas').innerText = `${ventasFiltradas.length} ventas filtradas`;

            const tbody = document.getElementById('bodyVentas');
            if (ventasFiltradas.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" class="p-8 text-center text-slate-400 font-medium">No se encontraron ventas.</td></tr>`;
                document.getElementById('infoPaginacion').innerText = "Mostrando 0 de 0 ventas";
                document.getElementById('controlesPaginacion').innerHTML = "";
                return;
            }

            const totalPaginas = Math.ceil(ventasFiltradas.length / limiteVentasPorPagina);
            if (paginaActual > totalPaginas) paginaActual = totalPaginas || 1;

            const inicioIndice = (paginaActual - 1) * limiteVentasPorPagina;
            const finIndice = Math.min(inicioIndice + limiteVentasPorPagina, ventasFiltradas.length);
            const ventasAMostrar = ventasFiltradas.slice(inicioIndice, finIndice);

                        tbody.innerHTML = ventasAMostrar.map(v => {
                // Escapamos comillas simples para evitar errores de sintaxis en el HTML de los parámetros
                const cNombre = v.cliente_nombre ? v.cliente_nombre.replace(/'/g, "\\'") : 'Anónimo';
                const cWsp = v.cliente_whatsapp ? v.cliente_whatsapp.replace(/'/g, "\\'") : '';

                return `
                <tr class="hover:bg-slate-50 transition-all">
                    <td class="p-4 font-black text-slate-700">#${v.id}</td>
                    <td class="p-4">
                        <!-- El nombre ahora es un botón interactivo que abre el recibo ya completado -->
                        <button onclick="abrirModalRecibo(${v.id}, '${cNombre}', '${cWsp}')" class="text-xs font-bold text-slate-800 hover:text-blue-600 hover:underline text-left block transition-all">
                            ${v.cliente_nombre || 'Anónimo'}
                        </button>
                        <div class="text-[9px] text-slate-400">${v.fecha}</div>
                    </td>
                    <td class="p-4 text-slate-500 text-sm">${v.fecha}</td>
                    <td class="p-4"><span class="bg-slate-100 text-slate-700 text-xs px-2.5 py-1 rounded-md font-bold">${v.metodo_pago || 'Efectivo'}</span></td>
                    <td class="p-4 text-slate-600 text-xs font-bold">${v.responsable}</td>
                    <td class="p-4 text-center text-xs font-bold">${v.total_unidades} u.</td>
                    <td class="p-4 text-center">
                        ${v.comprobante 
                            ? `<div class="flex justify-center gap-1">
                                <button onclick="verComprobante('${v.comprobante}')" class="text-blue-600 px-2 hover:text-blue-800" title="Ver comprobante"><i class="fa fa-eye text-sm"></i></button>
                                <button onclick="generarQR(${v.id}, ${v.total}, true)" class="text-amber-500 px-2 hover:text-amber-700" title="Reemplazar/Reenviar QR"><i class="fa fa-qrcode text-sm"></i></button>
                                <button onclick="eliminarComprobante(${v.id})" class="text-red-500 px-2 hover:text-red-700" title="Quitar comprobante"><i class="fa fa-trash text-sm"></i></button>
                               </div>` 
                            : `<button onclick="generarQR(${v.id}, ${v.total}, false)" class="bg-amber-100 text-amber-700 px-3 py-1 rounded-xl text-[10px] font-bold hover:bg-amber-200 transition-all"><i class="fa-solid fa-qrcode mr-1"></i> QR</button>`}
                    </td>
                    <td class="p-4 text-center">
                        <div class="flex justify-center gap-1.5">
                            <button onclick="abrirModalEditarVenta(${v.id})" class="bg-slate-100 text-slate-700 hover:bg-slate-200 px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all" title="Modificar Venta">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <!-- Actualizado para pre-cargar datos también desde el botón "Recibo" -->
                            <button onclick="abrirModalRecibo(${v.id}, '${cNombre}', '${cWsp}')" class="bg-blue-50 text-blue-600 hover:bg-blue-100 px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all flex items-center gap-1">
                                <i class="fa-solid fa-file-pdf"></i> Recibo
                            </button>
                            <a href="envios.php?venta_id=${v.id}" class="bg-amber-100 text-amber-800 hover:bg-amber-200 px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all flex items-center gap-1">
                                <i class="fa-solid fa-truck-fast"></i> Despachar
                            </a>
                            <?php if ($esAdmin): ?>
                            <button onclick="pasarVentaACotizacion(${v.id})" class="bg-purple-100 text-purple-700 hover:bg-purple-200 px-2.5 py-1 rounded-xl text-[11px] font-bold transition-all flex items-center gap-1" title="Pasar Venta a Cotización">
                                <i class="fa-solid fa-file-arrow-down"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="p-4 text-right font-black text-emerald-600">${formatear(v.total)}</td>
                </tr>
                `;
            }).join('');

            document.getElementById('infoPaginacion').innerText = `Mostrando ${inicioIndice + 1}-${finIndice} de ${ventasFiltradas.length} ventas`;
            renderizarControlesPaginacion(totalPaginas);
        }

        function renderizarControlesPaginacion(totalPaginas) {
            const contenedor = document.getElementById('controlesPaginacion');
            contenedor.innerHTML = "";
            if (totalPaginas <= 1) return;

            const btnPrev = document.createElement('button');
            btnPrev.className = `px-3 py-1.5 rounded-lg font-bold text-xs ${paginaActual === 1 ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-slate-200 text-slate-700 hover:bg-slate-300'}`;
            btnPrev.innerHTML = '<i class="fa-solid fa-chevron-left"></i>';
            if (paginaActual !== 1) btnPrev.onclick = () => { paginaActual--; renderizarTabla(); };
            contenedor.appendChild(btnPrev);

            for (let i = 1; i <= totalPaginas; i++) {
                const btnPag = document.createElement('button');
                btnPag.className = `px-3 py-1.5 rounded-lg font-bold text-xs transition-all ${paginaActual === i ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-200 text-slate-700 hover:bg-slate-300'}`;
                btnPag.innerText = i;
                btnPag.onclick = () => { paginaActual = i; renderizarTabla(); };
                contenedor.appendChild(btnPag);
            }

            const btnNext = document.createElement('button');
            btnNext.className = `px-3 py-1.5 rounded-lg font-bold text-xs ${paginaActual === totalPaginas ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-slate-200 text-slate-700 hover:bg-slate-300'}`;
            btnNext.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
            if (paginaActual !== totalPaginas) btnNext.onclick = () => { paginaActual++; renderizarTabla(); };
            contenedor.appendChild(btnNext);
        }

        // --- LÓGICA DE MODIFICAR Y AGREGAR PRODUCTOS A VENTA ---
        async function abrirModalEditarVenta(ventaId) {
            Swal.fire({ title: 'Cargando venta...', didOpen: () => Swal.showLoading(), timer: 600 });
            try {
                const res = await fetch(`api/gestionar_ventas.php?accion=obtener_venta_completa&id=${ventaId}`);
                const data = await res.json();

                if (data.status === 'ok') {
                    document.getElementById('editVentaId').value = data.venta.id;
                    document.getElementById('tituloModalEditar').innerText = `Modificar Venta #${data.venta.id}`;
                    
                    // --- CORRECCIÓN AQUÍ ---
                    // Asignamos el valor al select. Si el valor no existe en las opciones, 
                    // creamos una opción temporal para que el usuario vea qué hay actualmente
                    const select = document.getElementById('editMetodoPago');
                    const metodoActual = data.venta.metodo_pago || 'Efectivo';
                    
                    let existe = false;
                    for (let option of select.options) {
                        if (option.value === metodoActual) {
                            option.selected = true;
                            existe = true;
                            break;
                        }
                    }

                    if (!existe) {
                        // Si es un pago mixto (ej: "Efectivo: $2.000 | Nequi: $4.000"), 
                        // agregamos una opción dinámica temporal para que no se vea vacío
                        let nuevaOp = new Option(metodoActual, metodoActual);
                        select.add(nuevaOp);
                        nuevaOp.selected = true;
                    }
                    // -----------------------
                    
                    detallesVentaEnEdicion = data.venta.detalles.map(d => ({
                        nombre_producto: d.nombre_producto,
                        cantidad: parseInt(d.cantidad),
                        precio_cobrado: parseFloat(d.precio_cobrado),
                        precio_base: parseFloat(d.precio_base || d.precio_cobrado)
                    }));

                    renderizarDetallesEdicion();
                    document.getElementById('modalEditarVenta').classList.remove('hidden');
                } else {
                    Swal.fire('Error', 'No se pudo cargar la venta', 'error');
                }
            } catch (e) {
                Swal.fire('Error', 'Error de conexión', 'error');
            }
        }

        async function buscarProductoEdicion() {
            const q = document.getElementById('buscadorEdicion').value.trim();
            const resCont = document.getElementById('resultadosEdicion');

            if (q.length < 2) {
                resCont.innerHTML = '';
                resCont.classList.add('hidden');
                return;
            }

            try {
                const res = await fetch(`api/gestionar_productos.php?accion=buscar&q=${q}`);
                const data = await res.json();

                if (data.length > 0) {
                    resCont.classList.remove('hidden');
                    resCont.innerHTML = data.map(p => `
                        <div onclick="agregarProductoEdicion('${p.nombre.replace(/'/g, "\\'")}', ${p.precio})" class="p-2.5 hover:bg-slate-50 cursor-pointer flex justify-between items-center text-xs">
                            <span class="font-bold text-slate-700">${p.nombre}</span>
                            <span class="text-blue-600 font-black">${formatear(p.precio)} <i class="fa-solid fa-plus ml-1"></i></span>
                        </div>
                    `).join('');
                } else {
                    resCont.innerHTML = `<div class="p-3 text-xs text-slate-400 text-center">No se encontraron productos</div>`;
                    resCont.classList.remove('hidden');
                }
            } catch (e) {}
        }

        function agregarProductoEdicion(nombre, precio) {
            detallesVentaEnEdicion.push({
                nombre_producto: nombre,
                cantidad: 1,
                precio_cobrado: parseFloat(precio),
                precio_base: parseFloat(precio)
            });

            document.getElementById('buscadorEdicion').value = '';
            document.getElementById('resultadosEdicion').innerHTML = '';
            document.getElementById('resultadosEdicion').classList.add('hidden');
            renderizarDetallesEdicion();
        }

        function renderizarDetallesEdicion() {
            const cont = document.getElementById('listaDetallesEdicion');
            let totalGeneral = 0;

            if (detallesVentaEnEdicion.length === 0) {
                cont.innerHTML = `<p class="text-center text-slate-400 py-6 text-xs">La venta no tiene productos.</p>`;
                document.getElementById('editTotalCalculado').innerText = formatear(0);
                return;
            }

            cont.innerHTML = detallesVentaEnEdicion.map((d, index) => {
                const subtotal = d.cantidad * d.precio_cobrado;
                totalGeneral += subtotal;

                return `
                    <div class="bg-slate-50 border p-3 rounded-2xl flex items-center gap-3">
                        <div class="flex-1">
                            <input type="text" value="${d.nombre_producto}" onchange="detallesVentaEnEdicion[${index}].nombre_producto = this.value" class="w-full bg-white border p-2 rounded-xl text-xs font-bold text-slate-800 outline-none">
                        </div>
                        <div class="w-20 text-center">
                            <label class="text-[9px] text-slate-400 font-bold uppercase block">Cant</label>
                            <input type="number" value="${d.cantidad}" onchange="detallesVentaEnEdicion[${index}].cantidad = parseInt(this.value)||1; renderizarDetallesEdicion()" class="w-full bg-white border p-2 rounded-xl text-xs font-bold text-center outline-none">
                        </div>
                        <div class="w-28 text-center">
                            <label class="text-[9px] text-slate-400 font-bold uppercase block">P. Unitario</label>
                            <input type="number" value="${d.precio_cobrado}" onchange="detallesVentaEnEdicion[${index}].precio_cobrado = parseFloat(this.value)||0; renderizarDetallesEdicion()" class="w-full bg-white border p-2 rounded-xl text-xs font-bold text-center text-blue-600 outline-none">
                        </div>
                        <div class="w-24 text-right">
                            <label class="text-[9px] text-slate-400 font-bold uppercase block">Subtotal</label>
                            <span class="text-xs font-black text-slate-700">${formatear(subtotal)}</span>
                        </div>
                        <button onclick="detallesVentaEnEdicion.splice(${index}, 1); renderizarDetallesEdicion()" class="text-rose-400 hover:text-rose-600 p-2"><i class="fa-solid fa-trash"></i></button>
                    </div>
                `;
            }).join('');

            document.getElementById('editTotalCalculado').innerText = formatear(totalGeneral);
        }

        async function guardarCambiosVenta() {
            const ventaId = document.getElementById('editVentaId').value;
            const metodoPago = document.getElementById('editMetodoPago').value;

            if (detallesVentaEnEdicion.length === 0) {
                Swal.fire('Atención', 'La venta debe tener al menos un producto', 'warning');
                return;
            }

            Swal.fire({ title: 'Actualizando venta...', didOpen: () => Swal.showLoading() });

            try {
                const res = await fetch('api/gestionar_ventas.php?accion=actualizar_venta', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        venta_id: ventaId,
                        metodo_pago: metodoPago,
                        detalles: detallesVentaEnEdicion
                    })
                });

                const data = await res.json();
                if (data.status === 'ok') {
                    cerrarModalEditarVenta();
                    Swal.fire({ icon: 'success', title: '¡Venta Actualizada!', text: `Nuevo total: ${formatear(data.nuevo_total)}`, timer: 2000, showConfirmButton: false });
                    cargarVentas();
                } else {
                    Swal.fire('Error', data.msg, 'error');
                }
            } catch (e) {
                Swal.fire('Error', 'Falla de conexión con el servidor', 'error');
            }
        }

        function cerrarModalEditarVenta() {
            document.getElementById('modalEditarVenta').classList.add('hidden');
        }

                async function abrirModalRecibo(ventaId, clienteNombre = '', clienteWhatsapp = '') {
            document.getElementById('reciboVentaId').value = ventaId;
            document.getElementById('reciboNombre').value = (clienteNombre && clienteNombre !== 'Anónimo') ? clienteNombre : '';
            document.getElementById('reciboDocumento').value = '';
            document.getElementById('reciboDireccion').value = '';
            document.getElementById('reciboWhatsapp').value = clienteWhatsapp || '';
            seleccionarTipoCliente('NATURAL');

            // Si el cliente no es anónimo y tiene WhatsApp, buscamos sus datos en la BD para auto-completar dirección y cédula
            if (clienteWhatsapp && clienteWhatsapp !== '') {
                try {
                    const res = await fetch(`api/gestionar_clientes.php?accion=leer&q=${encodeURIComponent(clienteWhatsapp)}`);
                    const data = await res.json();
                    if (data.status === 'ok' && data.clientes.length > 0) {
                        const clienteBD = data.clientes[0];
                        document.getElementById('reciboNombre').value = clienteBD.nombre;
                        document.getElementById('reciboDocumento').value = clienteBD.documento;
                        document.getElementById('reciboDireccion').value = clienteBD.direccion || '';
                        seleccionarTipoCliente(clienteBD.tipo || 'NATURAL');
                    }
                } catch (err) {
                    console.error("Error al auto-completar datos desde el directorio:", err);
                }
            }

            document.getElementById('modalReciboPDF').classList.remove('hidden');
        }

        function cerrarModalRecibo() {
            document.getElementById('modalReciboPDF').classList.add('hidden');
        }

        function seleccionarTipoCliente(tipo) {
            tipoClienteSeleccionado = tipo;
            const btnNat = document.getElementById('btnTipoNatural');
            const btnEmp = document.getElementById('btnTipoEmpresa');
            const lblNom = document.getElementById('lblNombre');
            const lblDoc = document.getElementById('lblDocumento');
            const divDir = document.getElementById('campoDireccion');

            if (tipo === 'NATURAL') {
                btnNat.className = "p-3 border-2 rounded-xl font-bold text-sm bg-blue-50 border-blue-600 text-blue-700";
                btnEmp.className = "p-3 border-2 rounded-xl font-bold text-sm bg-slate-50 border-slate-200 text-slate-600";
                lblNom.innerText = "Nombre Completo del Cliente";
                lblDoc.innerText = "Cédula / Documento";
                divDir.classList.add('hidden');
            } else {
                btnEmp.className = "p-3 border-2 rounded-xl font-bold text-sm bg-blue-50 border-blue-600 text-blue-700";
                btnNat.className = "p-3 border-2 rounded-xl font-bold text-sm bg-slate-50 border-slate-200 text-slate-600";
                lblNom.innerText = "Razón Social / Nombre Empresa";
                lblDoc.innerText = "NIT de la Empresa";
                divDir.classList.remove('hidden');
            }
        }

        async function procesarEnvioPDF() {
            const ventaId = document.getElementById('reciboVentaId').value;
            const nombre = document.getElementById('reciboNombre').value.trim();
            const documento = document.getElementById('reciboDocumento').value.trim();
            const direccion = document.getElementById('reciboDireccion').value.trim();
            const whatsapp = document.getElementById('reciboWhatsapp').value.trim();

            if (!nombre || !documento || !whatsapp) {
                Swal.fire('Atención', 'Ingresa el Nombre, Documento/NIT y el número de WhatsApp', 'warning');
                return;
            }

            Swal.fire({ title: 'Generando PDF y Enviando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            try {
                const resVenta = await fetch(`api/gestionar_ventas.php?accion=obtener_venta_completa&id=${ventaId}`);
                const dataVenta = await resVenta.json();

                if (dataVenta.status !== 'ok') {
                    Swal.fire('Error', 'No se pudieron consultar los datos de la venta', 'error');
                    return;
                }

                const resBot = await fetch(`${URL_BOT}/enviar-recibo-pdf`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        numero: whatsapp,
                        cliente: {
                            tipo: tipoClienteSeleccionado,
                            nombre: nombre,
                            documento: documento,
                            direccion: direccion
                        },
                        venta: dataVenta.venta
                    })
                });

                const dataBot = await resBot.json();

                if (dataBot.status === 'ok') {
                    cerrarModalRecibo();
                    Swal.fire('¡Recibo Enviado!', 'El cliente ha recibido el documento PDF en su WhatsApp.', 'success');
                } else {
                    Swal.fire('Error del Bot', dataBot.msg, 'error');
                }

            } catch (err) {
                console.error(err);
                Swal.fire('Error de Conexión', 'No se pudo comunicar con el bot de WhatsApp', 'error');
            }
        }

        async function abrirModalHistorialRecibos() {
            const cont = document.getElementById('listaHistorialRecibos');
            cont.innerHTML = `<div class="text-center py-10 font-bold text-slate-400 animate-pulse">Cargando bitácora de envíos...</div>`;
            document.getElementById('modalHistorialRecibos').classList.remove('hidden');

            try {
                const res = await fetch('api/gestionar_ventas.php?accion=leer_recibos');
                const data = await res.json();

                if (data.status === 'ok') {
                    if (data.recibos.length === 0) {
                        cont.innerHTML = `<p class="text-center text-slate-400 text-xs py-10">No se registran envíos de recibos aún.</p>`;
                        return;
                    }

                    cont.innerHTML = data.recibos.map(r => `
                        <div class="bg-slate-50 border p-4 rounded-2xl flex justify-between items-center hover:bg-slate-100/50 transition-colors">
                            <div class="text-xs space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-[9px] font-black bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full uppercase">VENTA #${r.venta_id}</span>
                                    <span class="text-[10px] text-slate-400 font-bold">${r.fecha_envio}</span>
                                </div>
                                <p class="font-bold text-slate-800 text-sm">${r.cliente_nombre}</p>
                                <p class="text-slate-500 font-medium">${r.tipo_cliente === 'EMPRESA' ? 'NIT' : 'CC'}: ${r.documento} | WhatsApp: <b class="text-emerald-600">${r.whatsapp}</b></p>
                            </div>
                            <div class="flex flex-col items-end gap-2 text-right">
                                <div>
                                    <p class="font-bold text-slate-400 text-xs">Total: <b class="text-emerald-600">${formatear(r.total)}</b></p>
                                </div>
                                <div class="flex gap-1">
                                    <button onclick='guardarClienteManual(${JSON.stringify(r.cliente_nombre)}, ${JSON.stringify(r.whatsapp)}, ${JSON.stringify(r.documento)}, ${JSON.stringify(r.tipo_cliente)})' 
                                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] px-3 py-1.5 rounded-xl shadow-sm transition-all flex items-center gap-1" title="Guardar en Clientes">
                                        <i class="fa-solid fa-user-plus"></i>
                                    </button>
                                    <button onclick="eliminarReciboHistorial(${r.id})" 
                                        class="bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-[10px] px-3 py-1.5 rounded-xl shadow-sm transition-all flex items-center gap-1" title="Eliminar registro">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `).join('');
                } else {
                    cont.innerHTML = `<p class="text-center text-rose-500 text-xs py-10">Error de comunicación.</p>`;
                }
            } catch (err) {
                cont.innerHTML = `<p class="text-center text-rose-500 text-xs py-10">Falla de conexión al cargar el servidor.</p>`;
            }
        }

        async function guardarClienteManual(nombre, whatsapp, documento, tipo) {
            try {
                const res = await fetch('api/gestionar_clientes.php?accion=guardar_manual', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ nombre, whatsapp, documento, tipo })
                });
                const data = await res.json();
                if (data.status === 'ok') {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: `Cliente ${nombre} guardado`, showConfirmButton: false, timer: 2000 });
                } else {
                    Swal.fire('Error', data.msg, 'error');
                }
            } catch (e) {
                Swal.fire('Error', 'No se pudo conectar con el servidor', 'error');
            }
        }

        async function eliminarReciboHistorial(id) {
            const confirmacion = await Swal.fire({ title: '¿Eliminar registro?', text: "Se borrará este recibo de la bitácora de auditoría.", icon: 'warning', showCancelButton: true });
            if (confirmacion.isConfirmed) {
                try {
                    const res = await fetch('api/gestionar_ventas.php?accion=eliminar_recibo', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id })
                    });
                    const data = await res.json();
                    if (data.status === 'ok') {
                        abrirModalHistorialRecibos();
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Registro eliminado', showConfirmButton: false, timer: 1500 });
                    } else {
                        Swal.fire('Error', data.msg, 'error');
                    }
                } catch (e) {
                    Swal.fire('Error', 'No se pudo conectar con el servidor', 'error');
                }
            }
        }

        function cerrarModalHistorialRecibos() {
            document.getElementById('modalHistorialRecibos').classList.add('hidden');
        }

        async function verificarActualizaciones() {
            try {
                const res = await fetch('api/gestionar_ventas.php?accion=check_update');
                const data = await res.json();
                if (data.huella) {
                    if (huellaActual === "") {
                        huellaActual = data.huella;
                    } else if (huellaActual !== data.huella) {
                        huellaActual = data.huella;
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Comprobante recibido', showConfirmButton: false, timer: 3000 });
                        cargarVentas();
                    }
                }
            } catch (e) {}
        }
        setInterval(verificarActualizaciones, 4000);

        function verComprobante(foto) {
            Swal.fire({ imageUrl: `uploads/comprobantes/${foto}`, imageAlt: 'Comprobante', confirmButtonText: 'Cerrar' });
        }

        async function eliminarComprobante(id) {
            if((await Swal.fire({title:'¿Quitar foto?', icon:'warning', showCancelButton:true})).isConfirmed) {
                await fetch('api/gestionar_ventas.php?accion=eliminar_comprobante', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ventaId: id }) });
                cargarVentas();
            }
        }

        function generarQR(ventaId, total, yaTieneComprobante) {
            let modal = document.createElement('div');
            modal.className = 'fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50';
            
            const bannerAlerta = yaTieneComprobante 
                ? `<div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold rounded-xl flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-rose-500 text-base shrink-0 animate-pulse"></i>
                        <span>Esta venta ya tiene comprobante. Si envías uno nuevo, el anterior se reemplazará.</span>
                   </div>`
                : "";

            modal.innerHTML = `
                <div class="bg-white w-full max-w-sm p-6 rounded-3xl shadow-2xl text-center space-y-4">
                    <h3 class="font-black text-lg text-slate-800">${yaTieneComprobante ? 'Reemplazar Soporte' : 'Enviar Comprobante'}</h3>
                    ${bannerAlerta}
                    <div id="qrContent" class="flex justify-center p-2 bg-slate-50 border rounded-2xl"></div>
                    <p class="text-xs font-bold text-slate-500">Factura #${ventaId} - Total: ${formatear(total)}</p>
                    <button onclick="this.parentElement.parentElement.remove()" class="w-full bg-slate-900 text-white py-3 rounded-xl font-bold hover:bg-slate-800 transition-all">Cerrar</button>
                </div>
            `;
            document.body.appendChild(modal);
            new QRCode(document.getElementById("qrContent"), {
                text: `https://wa.me/57${NUMERO_OFICIAL}?text=${encodeURIComponent('Comprobante Venta #' + ventaId)}`,
                width: 180, 
                height: 180
            });
        }

        async function exportarExcel(detallado) {
            if (typeof XLSX === 'undefined') {
                Swal.fire('Error', 'La librería de Excel no ha cargado.', 'error');
                return;
            }

            const res = await fetch(`api/gestionar_ventas.php?accion=${detallado ? 'detallado' : 'leer'}&ini=${document.getElementById('fechaIni').value}&fin=${document.getElementById('fechaFin').value}`);
            const data = await res.json();
            
            if (data.length === 0) {
                Swal.fire('Sin datos', 'No hay registros en este rango.', 'info');
                return;
            }

            // 1. Calcular el Gran Total
            // Si es detallado, sumamos el 'subtotal'. Si es resumen, sumamos el 'total'
            let totalGeneral = 0;
            data.forEach(item => {
                totalGeneral += parseFloat(detallado ? item.subtotal : item.total) || 0;
            });

            // 2. Agregar fila de total al final del array de datos
            let datosParaExcel = [...data];
            datosParaExcel.push({
                [detallado ? 'subtotal' : 'total']: "GRAN TOTAL",
                [detallado ? 'subtotal' : 'total']: totalGeneral // Esto coloca el número en la columna correcta
            });

            // 3. Crear hoja
            const ws = XLSX.utils.json_to_sheet(datosParaExcel);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Ventas");
            XLSX.writeFile(wb, "Reporte_Ventas_Completo.xlsx");
        }

        async function pasarVentaACotizacion(ventaId) {
            const confirmacion = await Swal.fire({
                title: '¿Convertir Venta a Cotización?',
                text: `La venta #${ventaId} será eliminada del historial y sus productos se pasarán al módulo de Cotizaciones para ser modificados. Esta acción solo la puede hacer el Administrador.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, convertir',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#9333ea'
            });

            if (confirmacion.isConfirmed) {
                Swal.fire({ title: 'Procesando...', didOpen: () => Swal.showLoading() });

                try {
                    const res = await fetch('api/gestionar_ventas.php?accion=pasar_a_cotizacion', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ venta_id: ventaId })
                    });
                    const data = await res.json();

                    if (data.status === 'ok') {
                        Swal.fire({
                            title: '¡Convertido con éxito!',
                            text: `La venta se convirtió en la Cotización #${data.cotizacion_id}`,
                            icon: 'success',
                            confirmButtonText: 'Ir a Cotizaciones'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Redirigir directamente al POS con el modal de cotizaciones abierto
                                window.location.href = 'index.php?cotizaciones=1';
                            } else {
                                cargarVentas();
                            }
                        });
                    } else {
                        Swal.fire('Error', data.msg, 'error');
                    }
                } catch (e) {
                    Swal.fire('Error', 'Falla de comunicación con el servidor', 'error');
                }
            }
        }
        
        window.onload = () => {
            cargarVentas();
            verificarActualizaciones();
        };
    </script>
</body>
</html>