<?php 
require 'includes/auth.php'; 
require 'includes/db.php';

$stmtNum = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'numero_whatsapp'");
$stmtNum->execute();
$numero_whatsapp_oficial = $stmtNum->fetchColumn() ?: '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Punto de Venta - Ferresoluciones Porras</title>
    <!-- Cargamos todo desde tus recursos locales seguros de la carpeta assets -->
    <script src="assets/tailwind.js"></script>
    <link rel="stylesheet" href="assets/all.min.css">
    <script src="assets/sweetalert2.js"></script>
    <script src="assets/qrcode.min.js"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-7xl mx-auto p-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- BUSCADOR E INVENTARIO -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Catálogo / Búsqueda</h2>
                    <span id="labelCarritoActivo" class="text-xs font-black bg-blue-600 text-white px-3 py-1 rounded-full shadow-sm">Ticket #1</span>
                </div>
                <div class="relative">
                    <input type="text" id="buscador" onkeyup="buscarProducto()" 
                        class="w-full bg-slate-50 border-2 border-slate-100 p-4 rounded-2xl outline-none focus:border-blue-500 transition-all text-lg text-slate-800"
                        placeholder="Buscar por nombre o tag...">
                    <button id="btn-nuevo" onclick="abrirModalNuevo()" class="hidden w-full mt-3 bg-blue-600 text-white font-bold py-3 rounded-xl hover:bg-blue-700 transition-all shadow-sm">
                        <i class="fa fa-plus mr-2"></i> Crear Producto Nuevo
                    </button>
                </div>
                <div id="resultados" class="mt-4 space-y-2 max-h-[400px] overflow-y-auto"></div>
            </div>
        </div>

        <!-- LISTA DE COMPRA Y PAGOS -->
        <div class="lg:col-span-7">
            <div class="bg-white rounded-3xl shadow-xl border border-slate-200 flex flex-col min-h-[600px]">
                
                <!-- PESTAÑAS -->
                <div class="p-4 border-b bg-slate-50 flex justify-between items-center flex-wrap gap-2 rounded-t-3xl">
                    <div id="pestanasCarritos" class="flex gap-2"></div>
                    <div class="flex gap-2">
                        <button onclick="abrirModalCotizaciones()" class="bg-blue-600 text-white text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-blue-500 transition-all shadow-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-file-invoice"></i> Ver Cotizaciones
                        </button>
                        <button onclick="nuevoCarrito()" class="bg-slate-900 text-white text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-slate-800 transition-all shadow-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-plus"></i> Nueva Venta
                        </button>
                    </div>

                </div>

                <div class="p-4 border-b flex justify-between items-center bg-white">
                    <span id="nombreTicketActual" class="font-black text-slate-700 uppercase text-sm">Venta en Curso (#1)</span>
                    <span id="items-count" class="text-xs font-bold bg-blue-100 text-blue-600 px-3 py-1 rounded-full">0 Items</span>
                </div>

                <div id="bolsa-compra" class="flex-1 p-6 space-y-4 overflow-y-auto max-h-[300px]">
                    <p class="text-center text-slate-400 mt-20">El carrito está vacío</p>
                </div>

                <!-- SECCIÓN DE DESCUENTO Y PAGOS MÚLTIPLES -->
                <div class="p-6 bg-slate-900 text-white rounded-b-3xl space-y-4">
                    
                    <!-- INPUT DE DESCUENTO CORREGIDO CON aplicarDescuentoGlobal() -->
                    <div class="flex justify-between items-center bg-slate-800 p-3 rounded-2xl border border-slate-700">
                        <span class="text-xs font-bold text-slate-300 uppercase">Descuento aplicado ($):</span>
                        <input type="text" id="input-descuento" oninput="aplicarDescuentoGlobal()" placeholder="0" class="w-32 bg-slate-900 text-white font-black text-right text-sm p-2 rounded-xl outline-none border border-slate-600 focus:border-amber-500">
                    </div>

                    <div id="contenedor-pagos" class="space-y-3">
                        <div class="flex justify-between items-end">
                            <span class="text-[10px] font-bold text-slate-400 uppercase">Abonos registrados</span>
                            <span id="restante-pago" class="text-emerald-400 font-black text-sm">Restante: $ 0</span>
                        </div>
                        <div id="lista-pagos" class="space-y-1"></div>
                        <div class="flex gap-2">
                            <select id="select-metodo" class="flex-1 bg-slate-800 text-white text-xs p-2.5 rounded-lg outline-none border border-slate-700">
                                <option value="Efectivo">Efectivo</option>
                                <option value="Nequi">Nequi</option>
                                <option value="Daviplata">Daviplata</option>
                                <option value="Transferencia">Transferencia</option>
                            </select>
                            <input type="text" id="input-monto" placeholder="Monto o Vacío" class="w-28 bg-slate-800 text-white text-xs p-2.5 rounded-lg outline-none border border-slate-700">
                            <button onclick="agregarPago()" class="bg-blue-600 px-4 rounded-lg text-white font-bold text-xs"><i class="fa-solid fa-plus"></i></button>
                        </div>
                    </div>

                    <div class="border-t border-slate-700 pt-4 flex justify-between items-center">
                        <span class="text-slate-400 font-bold text-xs uppercase">TOTAL FINAL</span>
                        <span id="total-compra" class="text-3xl font-black text-emerald-400">$ 0</span>
                    </div>

                    <div class="bg-slate-800 p-4 rounded-2xl border border-slate-700 space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-[10px] font-bold text-slate-400 uppercase">Datos del Cliente (Opcional)</span>
                            <button onclick="document.getElementById('pos_cliente').value='Anónimo'; document.getElementById('pos_whatsapp').value=''" class="text-[9px] text-blue-400 hover:text-blue-300 font-bold uppercase">Limpiar / Anónimo</button>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" id="pos_cliente" placeholder="Nombre (Ej: Juan Pérez)" class="bg-slate-900 text-white text-xs p-2.5 rounded-xl outline-none border border-slate-700 focus:border-blue-500" value="Anónimo">
                            <input type="text" id="pos_whatsapp" placeholder="WhatsApp (Opcional)" class="bg-slate-900 text-white text-xs p-2.5 rounded-xl outline-none border border-slate-700 focus:border-emerald-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <button onclick="guardarCotizacion()" class="w-full bg-amber-500 py-4 rounded-2xl font-black text-sm hover:bg-amber-400 text-slate-900 transition-all shadow-lg uppercase">Guardar Cotización</button>
                        <button onclick="finalizarVenta()" class="w-full bg-emerald-600 py-4 rounded-2xl font-black text-sm hover:bg-emerald-500 transition-all shadow-lg uppercase">Procesar Venta</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modales -->
    <div id="modalQRPago" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-sm p-6 rounded-3xl shadow-2xl text-center space-y-4">
            <h3 class="font-black text-xl text-slate-800">Escanea para enviar comprobante</h3>
            <div id="qrcode" class="flex justify-center p-4 bg-slate-50 border rounded-2xl"></div>
            <p id="txtVentaId" class="text-xs font-bold text-blue-600"></p>
            <button onclick="cerrarModalQR()" class="w-full bg-slate-900 text-white font-bold py-3 rounded-xl">Cerrar y Continuar</button>
        </div>
    </div>

    <div id="modalNuevo" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-sm p-6 rounded-3xl shadow-2xl space-y-3">
            <h3 class="font-black text-lg mb-2">Registro Rápido</h3>
            <input type="text" id="nuevo-nombre" class="w-full p-3 border rounded-xl outline-none" placeholder="Nombre">
            <input type="text" id="nuevo-categoria" class="w-full p-3 border rounded-xl outline-none" placeholder="Tags" value="General">
            <input type="number" id="nuevo-precio" class="w-full p-3 border rounded-xl outline-none font-bold text-blue-600" placeholder="Precio">
            <div class="flex gap-2 pt-2">
                <button onclick="document.getElementById('modalNuevo').classList.add('hidden')" class="w-1/2 bg-slate-200 py-3 rounded-xl font-bold">Cancelar</button>
                <button onclick="guardarRapido()" class="w-1/2 bg-blue-600 text-white py-3 rounded-xl font-bold">Guardar</button>
            </div>
        </div>
    </div>

    <!-- MODAL DE COTIZACIONES -->
    <div id="modalCotizaciones" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-xl p-6 rounded-3xl shadow-2xl space-y-4 max-h-[85vh] flex flex-col">
            <div class="flex justify-between items-center border-b pb-3 shrink-0">
                <h3 class="font-black text-lg text-slate-800"><i class="fa-solid fa-file-invoice mr-2 text-blue-500"></i> Presupuestos y Cotizaciones</h3>
                <button onclick="cerrarModalCotizaciones()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <div class="overflow-y-auto flex-1 pr-1 space-y-3" id="listaCotizaciones">
                <p class="text-center text-slate-400 text-xs py-10">Cargando cotizaciones...</p>
            </div>
            <button onclick="cerrarModalCotizaciones()" class="w-full bg-slate-100 text-slate-500 font-bold py-3 rounded-xl text-xs shrink-0">Cerrar</button>
        </div>
    </div>

    <script>
        const numeroWhatsAppFerreteria = "<?= htmlspecialchars($numero_whatsapp_oficial) ?>";
        let carritos = JSON.parse(localStorage.getItem('ferreteria_carritos')) || { 1: { nombre: 'Ticket #1', items: [], pagos: [], descuento: 0 } };
        let carritoActivoId = localStorage.getItem('ferreteria_carrito_activo') || '1';

        function formatear(v) { return '$ ' + parseInt(v).toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); }

        function guardarEstado() {
            const descInput = document.getElementById('input-descuento');
            if(carritos[carritoActivoId] && descInput) {
                carritos[carritoActivoId].descuento = parseFloat(descInput.value.replace(/[.,]/g, '')) || 0;
            }
            localStorage.setItem('ferreteria_carritos', JSON.stringify(carritos));
            localStorage.setItem('ferreteria_carrito_activo', carritoActivoId);
        }

        function calcularTotalFinal() {
            const bolsa = carritos[carritoActivoId]?.items || [];
            const subtotal = bolsa.reduce((a, b) => a + (b.precioFinal * b.cantidad), 0);
            
            const descInput = document.getElementById('input-descuento');
            const descuento = descInput ? (parseFloat(descInput.value.replace(/[.,]/g, '')) || 0) : (carritos[carritoActivoId]?.descuento || 0);
            
            return Math.max(0, subtotal - descuento);
        }

        function aplicarDescuentoGlobal() {
            guardarEstado();
            
            const totalTxt = document.getElementById('total-compra');
            if(totalTxt) {
                totalTxt.innerText = formatear(calcularTotalFinal());
            }
            
            renderPagos();
        }

        function agregarPago() {
            const metodo = document.getElementById('select-metodo').value;
            let rawValue = document.getElementById('input-monto').value.trim();
            let cleanValue = rawValue.replace(/[.,]/g, '');

            const totalFinal = calcularTotalFinal();
            const pagadoActual = (carritos[carritoActivoId].pagos || []).reduce((a, b) => a + b.monto, 0);
            const restante = totalFinal - pagadoActual;

            let monto = (cleanValue === "") ? restante : parseFloat(cleanValue);

            if (monto <= 0) return;
            if (monto > (restante + 1)) { 
                Swal.fire('Atención', 'El monto ingresado supera el total restante.', 'warning'); 
                return; 
            }

            if (!carritos[carritoActivoId].pagos) carritos[carritoActivoId].pagos = [];
            carritos[carritoActivoId].pagos.push({metodo, monto});
            
            document.getElementById('input-monto').value = '';
            guardarEstado();
            renderBolsa();
        }

        function renderPagos() {
            const lista = document.getElementById('lista-pagos');
            const carritoActual = carritos[carritoActivoId];
            if (!carritoActual || !carritoActual.items || !carritoActual.pagos) return;

            const totalFinal = calcularTotalFinal();
            const pagado = carritoActual.pagos.reduce((a, b) => a + b.monto, 0);
            
            lista.innerHTML = carritoActual.pagos.map((p, i) => `
                <div class="flex justify-between text-[11px] bg-slate-800 p-2 rounded-lg border border-slate-700">
                    <span class="font-bold text-slate-200"><i class="fa-solid fa-check-circle text-emerald-400 mr-1.5"></i>${p.metodo}: ${formatear(p.monto)}</span>
                    <button onclick="carritos[carritoActivoId].pagos.splice(${i},1); guardarEstado(); renderBolsa()" class="text-red-400 hover:text-red-300"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            `).join('');
            document.getElementById('restante-pago').innerText = `Restante: ${formatear(totalFinal - pagado)}`;
        }

        function renderBolsa() {
            const contenedor = document.getElementById('bolsa-compra');
            const totalTxt = document.getElementById('total-compra');
            const carritoActual = carritos[carritoActivoId];
            if (!carritoActual) return;

            const bolsa = carritoActual.items || [];
            
            document.getElementById('input-descuento').value = carritoActual.descuento || '';

            contenedor.innerHTML = bolsa.length === 0 ? '<p class="text-center text-slate-400 mt-20">Carrito vacío</p>' : bolsa.map((item, index) => {
                const sub = item.precioFinal * item.cantidad;
                return `
                    <div class="bg-white p-4 rounded-2xl border flex items-center gap-4 shadow-sm">
                        <div class="flex-1">
                            <p class="font-black text-slate-800 text-sm">${item.nombre}</p>
                            <p class="text-[9px] text-slate-400 uppercase font-bold">Base: ${formatear(item.precio)}</p>
                        </div>
                        <div class="text-center">
                            <label class="text-[9px] text-slate-400 font-bold uppercase block">Cant</label>
                            <input type="number" value="${item.cantidad}" onchange="carritos[carritoActivoId].items[${index}].cantidad=parseInt(this.value)||1; guardarEstado(); renderBolsa()" class="w-12 p-1 border rounded text-xs font-bold text-center">
                        </div>
                        <div class="text-center">
                            <label class="text-[9px] text-slate-400 font-bold uppercase block">P. Unit.</label>
                            <input type="number" value="${item.precioFinal}" onchange="carritos[carritoActivoId].items[${index}].precioFinal=parseFloat(this.value)||0; guardarEstado(); renderBolsa()" class="w-20 p-1 border rounded text-xs font-bold text-center text-blue-600">
                        </div>
                        <span class="text-xs font-black text-slate-700 min-w-[60px] text-right">${formatear(sub)}</span>
                        <button onclick="carritos[carritoActivoId].items.splice(${index},1); guardarEstado(); renderBolsa()" class="text-rose-400 hover:text-rose-600 p-2"><i class="fa-solid fa-trash"></i></button>
                    </div>`;
            }).join('');

            totalTxt.innerText = formatear(calcularTotalFinal());
            renderPagos();
            renderPestanas();
        }

        function renderPestanas() {
            const cont = document.getElementById('pestanasCarritos');
            cont.innerHTML = Object.keys(carritos).map(id => `
                <div class="flex items-center gap-1 ${id === carritoActivoId ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-600'} px-3 py-1.5 rounded-lg shadow-sm">
                    <button onclick="carritoActivoId='${id}'; guardarEstado(); renderBolsa()" class="text-[10px] font-black uppercase">
                        ${carritos[id].nombre}
                    </button>
                    ${Object.keys(carritos).length > 1 ? `
                        <button onclick="eliminarCarrito('${id}')" class="text-[10px] hover:text-white ml-1"><i class="fa-solid fa-xmark"></i></button>
                    ` : ''}
                </div>
            `).join('');
            
            document.getElementById('nombreTicketActual').innerText = `Venta en Curso (${carritos[carritoActivoId].nombre})`;
            document.getElementById('labelCarritoActivo').innerText = carritos[carritoActivoId].nombre;
        }

        function nuevoCarrito() {
            const id = Date.now().toString();
            const num = Object.keys(carritos).length + 1;
            carritos[id] = { nombre: 'Ticket #' + num, items: [], pagos: [], descuento: 0 };
            carritoActivoId = id;
            guardarEstado();
            renderBolsa();
        }

        function eliminarCarrito(id) {
            if (Object.keys(carritos).length <= 1) {
                Swal.fire('Atención', 'No puedes eliminar el último ticket abierto.', 'info');
                return;
            }
            delete carritos[id];
            if (id === carritoActivoId) carritoActivoId = Object.keys(carritos)[0];
            guardarEstado();
            renderBolsa();
            renderPestanas();
        }

        async function buscarProducto() {
            const q = document.getElementById('buscador').value;
            const btnNuevo = document.getElementById('btn-nuevo');
            btnNuevo.classList.remove('hidden');

            if (q.length < 2) { document.getElementById('resultados').innerHTML = ''; return; }
            
            const res = await fetch(`api/gestionar_productos.php?accion=buscar&q=${q}`);
            const data = await res.json();
            
            document.getElementById('resultados').innerHTML = data.map(p => `
                <div class="p-4 border rounded-xl bg-slate-50 flex justify-between items-center hover:bg-blue-50/50 cursor-pointer" onclick="agregarABolsa(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">
                    <p class="font-bold text-slate-700">${p.nombre}</p>
                    <span class="text-blue-600 font-bold">${formatear(p.precio)}</span>
                </div>
            `).join('');
        }

        function agregarABolsa(id, nombre, precio) {
            const bolsa = carritos[carritoActivoId].items;
            const existe = bolsa.find(x => x.id === id);
            if (existe) existe.cantidad++;
            else bolsa.push({id, nombre, precio: parseFloat(precio), cantidad: 1, precioFinal: parseFloat(precio)});
            guardarEstado();
            renderBolsa();
        }

        async function finalizarVenta() { 
            guardarEstado();
            const bolsa = carritos[carritoActivoId].items;
            const pagos = carritos[carritoActivoId].pagos;
            const descuento = carritos[carritoActivoId].descuento || 0;
            const totalFinal = calcularTotalFinal();
            const pagado = pagos.reduce((a, b) => a + b.monto, 0);
            
            const clienteNombre = document.getElementById('pos_cliente').value.trim() || 'Anónimo';
            const clienteWhatsapp = document.getElementById('pos_whatsapp').value.trim();

            if (bolsa.length === 0) return;
            if (pagado < totalFinal) { Swal.fire('Error', 'Falta dinero por cubrir', 'warning'); return; }

            const metodoPagoTexto = pagos.map(p => `${p.metodo}: ${formatear(p.monto)}`).join(' | ');

            const res = await fetch('api/procesar_venta.php', { 
                method: 'POST', headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ 
                    total: totalFinal, 
                    descuento: descuento, 
                    bolsa, 
                    metodo_pago: metodoPagoTexto,
                    cliente_nombre: clienteNombre,
                    cliente_whatsapp: clienteWhatsapp
                }) 
            });
            const data = await res.json();

            if(data.status === 'ok') {
                delete carritos[carritoActivoId];
                if (Object.keys(carritos).length === 0) nuevoCarrito();
                else carritoActivoId = Object.keys(carritos)[0];
                guardarEstado();
                renderBolsa();
                Swal.fire('Venta Exitosa', `Registrada por ${formatear(totalFinal)} (Descuento: ${formatear(descuento)})`, 'success');
                
                document.getElementById('pos_cliente').value = 'Anónimo';
                document.getElementById('pos_whatsapp').value = '';
            }
        }

        async function guardarRapido() { 
            const nombre = document.getElementById('nuevo-nombre').value.toLowerCase().trim().replace(/\s+/g, ' ');
            const categoria = document.getElementById('nuevo-categoria').value.toLowerCase().trim().replace(/\s+/g, ' ');
            const precio = document.getElementById('nuevo-precio').value;

            if(!nombre || !precio) {
                Swal.fire('Atención', 'Rellena nombre y precio', 'warning');
                return;
            }

            const res = await fetch('api/gestionar_productos.php?accion=guardar', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' }, 
                body: JSON.stringify({ nombre, categoria, precio }) 
            }); 
            
            const data = await res.json(); 
            if(data.status==='ok') { 
                document.getElementById('modalNuevo').classList.add('hidden');
                document.getElementById('nuevo-nombre').value = '';
                document.getElementById('nuevo-precio').value = '';
                agregarABolsa(data.id, nombre, precio);
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Producto creado y agregado', showConfirmButton: false, timer: 1500 });
            } 
        }

        function abrirModalNuevo() { 
            const buscador = document.getElementById('buscador');
            const nuevoNombre = document.getElementById('nuevo-nombre');
            if(nuevoNombre) nuevoNombre.value = buscador.value;
            document.getElementById('modalNuevo').classList.remove('hidden'); 
        }

        // --- PROCESOS DE COTIZACIONES ---
        async function guardarCotizacion() {
            const bolsa = carritos[carritoActivoId].items;
            const totalFinal = calcularTotalFinal();
            const clienteNombre = document.getElementById('pos_cliente').value.trim() || 'Anónimo';
            const clienteWhatsapp = document.getElementById('pos_whatsapp').value.trim();

            if (bolsa.length === 0) {
                Swal.fire('Atención', 'El carrito debe tener productos para poder cotizar', 'warning');
                return;
            }

            Swal.fire({ title: 'Guardando Cotización...', didOpen: () => Swal.showLoading() });

            try {
                const res = await fetch('api/gestionar_cotizaciones.php?accion=crear', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        cliente_nombre: clienteNombre,
                        whatsapp: clienteWhatsapp,
                        total: totalFinal,
                        items: bolsa
                    })
                });
                const data = await res.json();

                if (data.status === 'ok') {
                    delete carritos[carritoActivoId];
                    if (Object.keys(carritos).length === 0) nuevoCarrito();
                    else carritoActivoId = Object.keys(carritos)[0];
                    guardarEstado();
                    renderBolsa();

                    Swal.fire('Cotización Guardada', `Se generó correctamente la cotización #${data.id}`, 'success');
                } else {
                    Swal.fire('Error', data.msg, 'error');
                }
            } catch (e) {
                Swal.fire('Error', 'No se pudo guardar la cotización', 'error');
            }
        }

        function abrirModalCotizaciones() {
            cargarCotizaciones();
            document.getElementById('modalCotizaciones').classList.remove('hidden');
        }

        function cerrarModalCotizaciones() {
            document.getElementById('modalCotizaciones').classList.add('hidden');
        }

        async function cargarCotizaciones() {
            const cont = document.getElementById('listaCotizaciones');
            cont.innerHTML = '<div class="text-center py-10 font-bold text-slate-400">Cargando...</div>';

            try {
                const res = await fetch('api/gestionar_cotizaciones.php?accion=leer');
                const data = await res.json();

                if (data.status === 'ok') {
                    if (data.cotizaciones.length === 0) {
                        cont.innerHTML = '<p class="text-center text-slate-400 text-xs py-10">No hay cotizaciones pendientes guardadas.</p>';
                        return;
                    }

                    cont.innerHTML = data.cotizaciones.map(c => `
                        <div class="bg-slate-50 border p-4 rounded-2xl flex justify-between items-center hover:bg-slate-100/50 transition-colors">
                            <div class="text-xs space-y-1">
                                <span class="text-[9px] font-black bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">COTIZACIÓN #${c.id}</span>
                                <p class="font-bold text-slate-800 text-sm">${c.cliente_nombre}</p>
                                <p class="text-slate-400">${c.creado_en}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <p class="font-black text-emerald-600 text-sm">${formatear(c.total)}</p>
                                <button onclick="recuperarCotizacion(${c.id})" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] px-3.5 py-2 rounded-xl transition-all shadow-sm">
                                    Cargar
                                </button>
                                <button onclick="eliminarCotizacion(${c.id})" class="text-rose-500 hover:text-rose-700 p-1.5"><i class="fa-solid fa-trash-can"></i></button>
                            </div>
                        </div>
                    `).join('');
                }
            } catch (e) {
                cont.innerHTML = '<p class="text-center text-rose-500 text-xs py-10">Error de conexión.</p>';
            }
        }

        async function recuperarCotizacion(id) {
            Swal.fire({ title: 'Cargando cotización al POS...', didOpen: () => Swal.showLoading() });

            try {
                const res = await fetch(`api/gestionar_cotizaciones.php?accion=obtener&id=${id}`);
                
                if (!res.ok) {
                    const textoError = await res.text();
                    console.error("Respuesta del servidor no válida:", textoError);
                    Swal.fire('Error del Servidor', 'PHP retornó un error. Revisa la consola para más detalles.', 'error');
                    return;
                }

                const data = await res.json();

                if (data.status === 'ok') {
                    const c = data.cotizacion;

                    carritos[carritoActivoId] = {
                        nombre: `Cotiz. #${c.id}`,
                        items: c.detalles.map(d => ({
                            id: Date.now() + Math.random(),
                            nombre: d.nombre_producto,
                            precio: parseFloat(d.precio_unitario),
                            cantidad: parseInt(d.cantidad),
                            precioFinal: parseFloat(d.precio_unitario)
                        })),
                        pagos: [],
                        descuento: 0
                    };

                    document.getElementById('pos_cliente').value = c.cliente_nombre || 'Anónimo';
                    document.getElementById('pos_whatsapp').value = c.cliente_whatsapp || '';

                    guardarEstado();
                    renderBolsa();
                    cerrarModalCotizaciones();
                    Swal.close();
                } else {
                    Swal.fire('Error', data.msg, 'error');
                }
            } catch (e) {
                console.error("Detalle del error capturado:", e);
                Swal.fire('Error', 'Falla de comunicación asíncrona: ' + e.message, 'error');
            }
        }

        async function eliminarCotizacion(id) {
            if((await Swal.fire({ title: '¿Borrar cotización?', icon: 'warning', showCancelButton: true })).isConfirmed) {
                await fetch('api/gestionar_cotizaciones.php?accion=eliminar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });
                cargarCotizaciones();
            }
        }

        function cerrarModalQR() { document.getElementById('modalQRPago').classList.add('hidden'); }

        // --- ARRANQUE SEGURO ---
        window.onload = () => {
            renderBolsa();

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('cotizaciones')) {
                abrirModalCotizaciones();
            }
        };
    </script>
</body>
</html>