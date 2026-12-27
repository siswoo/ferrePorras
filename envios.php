<?php 
require 'includes/auth.php'; 
require 'includes/db.php';

$stmtUrl = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'url_bot'");
$stmtUrl->execute();
$url_bot_dinamica = $stmtUrl->fetchColumn() ?: 'http://localhost:3000';

$stmtNum = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'numero_whatsapp'");
$stmtNum->execute();
$numero_whatsapp_oficial = $stmtNum->fetchColumn() ?: '';

$ventaIdRedireccionado = isset($_GET['venta_id']) ? (int)$_GET['venta_id'] : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Despachos y Envíos - Ferresoluciones Porras</title>
    <script src="assets/tailwind.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="assets/sweetalert2.js"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-7xl mx-auto p-6 space-y-6">
        <!-- BARRA DE CONTROLES -->
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-wrap justify-between items-end gap-4">
            <div class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Desde</label>
                    <input type="date" id="filtroIni" onchange="cargarEnvios()" value="<?= date('Y-m-d') ?>" class="p-2.5 bg-slate-50 border rounded-xl text-sm font-medium outline-none">
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Hasta</label>
                    <input type="date" id="filtroFin" onchange="cargarEnvios()" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="p-2.5 bg-slate-50 border rounded-xl text-sm font-medium outline-none">
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Estado Entrega</label>
                    <select id="filtroEstado" onchange="cargarEnvios()" class="p-2.5 bg-slate-50 border rounded-xl font-bold text-xs outline-none">
                        <option value="TODOS">Todos</option>
                        <option value="PENDIENTE" selected>Pendientes</option>
                        <option value="ALISTANDO">Alistando</option>
                        <option value="EN_RUTA">En Ruta</option>
                        <option value="ENTREGADO">Entregados</option>
                        <option value="CANCELADO">Cancelados</option>
                    </select>
                </div>
            </div>
            <button onclick="abrirModalNuevo()" class="bg-blue-600 hover:bg-blue-700 text-white font-black px-6 py-3 rounded-xl text-xs transition-all shadow-md flex items-center gap-2">
                <i class="fa-solid fa-truck-fast"></i> PROGRAMAR DESPACHO
            </button>
        </div>

        <!-- LISTADO DE ENVÍOS -->
        <div id="contenedorEnvios" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
    </main>

    <!-- MODAL NUEVO/EDITAR DESPACHO -->
    <div id="modalEnvio" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-lg p-6 rounded-3xl shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 id="tituloModal" class="font-black text-lg text-slate-800">Programar Envío</h3>
                <button onclick="cerrarModal()" class="text-slate-400 hover:text-slate-600 transition-all">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>
            <form id="formEnvio" class="space-y-3">
                <input type="hidden" id="envio_id_edit">
                <div class="grid grid-cols-3 gap-3">
                    <input type="number" id="venta_id" onblur="autofectarVenta()" placeholder="ID Venta" class="col-span-1 p-3 bg-slate-50 border rounded-xl text-sm font-bold text-blue-600">
                    
                    <!-- CAMPO DE CLIENTE CON AUTOSUGERENCIA ADAPTADO -->
                    <div class="col-span-2 relative">
                        <input type="text" id="cliente" placeholder="Nombre Cliente" required autocomplete="off" onkeyup="buscarClienteSugerencias(this.value)" class="w-full p-3 bg-slate-50 border rounded-xl text-sm font-bold">
                        <div id="sugerencias-clientes" class="absolute left-0 right-0 top-full mt-1 bg-white border rounded-xl shadow-lg max-h-48 overflow-y-auto z-50 hidden divide-y"></div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" id="whatsapp" placeholder="WhatsApp" required class="p-3 bg-slate-50 border rounded-xl text-sm">
                    <input type="date" id="fecha_programada" value="<?= date('Y-m-d') ?>" required class="p-3 bg-slate-50 border rounded-xl text-sm">
                </div>
                <input type="text" id="direccion" placeholder="Dirección Exacta" required class="w-full p-3 bg-slate-50 border rounded-xl text-sm">
                
                <div id="contenedor-items-venta" class="p-3 border rounded-xl bg-slate-50 text-xs font-bold space-y-1 max-h-40 overflow-y-auto">
                    <span class="text-slate-400 italic">Los productos aparecerán al ingresar un ID de Venta.</span>
                </div>
                
                <!-- Este campo se llena automáticamente si hay checkboxes, o manualmente si no hay venta_id -->
                <textarea id="detalles_manual" placeholder="Detalles de productos (Si no hay ID Venta)..." class="w-full p-3 bg-slate-50 border rounded-xl text-xs h-16 hidden"></textarea>

                <textarea id="observaciones" placeholder="Notas adicionales (Ej: El cliente no estará después de las 4pm)..." class="w-full p-3 bg-slate-50 border rounded-xl text-xs h-16 font-medium text-blue-800"></textarea>
                
                <button type="submit" class="w-full bg-slate-900 text-white font-black py-3 rounded-xl text-sm shadow-lg">GUARDAR DESPACHO</button>
            </form>
        </div>
    </div>

    <script>
        const URL_BOT = "<?= $url_bot_dinamica ?>";
        const NUMERO_FERRETERIA = "<?= $numero_whatsapp_oficial ?>";
        let envios = [];

        async function autofectarVenta(idManual = null) {
            const vId = idManual || document.getElementById('venta_id').value.trim();
            if(!vId) {
                document.getElementById('detalles_manual').classList.remove('hidden');
                return;
            }
            
            const res = await fetch(`api/gestionar_ventas.php?accion=obtener_venta_completa&id=${vId}`);
            const data = await res.json();
            if (data.status === 'ok') {
                document.getElementById('detalles_manual').classList.add('hidden');
                document.getElementById('cliente').value = data.venta.responsable.includes('Admin') ? `Cliente Ref #${data.venta.id}` : data.venta.responsable;
                const contenedor = document.getElementById('contenedor-items-venta');
                contenedor.innerHTML = `<label class="text-[10px] uppercase text-slate-400 block mb-2 font-bold">Selecciona qué se envía hoy:</label>` + 
                data.venta.detalles.map(d => `
                    <div class="flex items-center gap-2 py-1 border-b border-slate-200">
                        <input type="checkbox" checked class="check-item w-4 h-4" data-nombre="${d.nombre_producto}" data-cant="${d.cantidad}">
                        <span class="flex-1 text-slate-700">${d.nombre_producto} (${d.cantidad} un.)</span>
                    </div>
                `).join('');
            }
        }

        async function cargarEnvios() {
            const estado = document.getElementById('filtroEstado').value;
            const ini = document.getElementById('filtroIni').value;
            const fin = document.getElementById('filtroFin').value;
            const res = await fetch(`api/gestionar_envios.php?accion=leer&estado=${estado}&ini=${ini}&fin=${fin}`);
            const data = await res.json();
            envios = data.envios || [];
            renderizar();
        }

        function renderizar() {
            const cont = document.getElementById('contenedorEnvios');
            cont.innerHTML = envios.map(e => {
                let botonFlujo = '';
                
                if (e.estado === 'PENDIENTE') {
                    botonFlujo = `<button onclick="notificarAlistando(${e.id})" class="flex-1 bg-blue-600 text-white font-bold py-2 rounded-lg text-[10px] uppercase shadow-sm">Alistar</button>`;
                } else if (e.estado === 'ALISTANDO') {
                    botonFlujo = `<button onclick="notificarEnRuta(${e.id})" class="flex-1 bg-amber-500 text-white font-bold py-2 rounded-lg text-[10px] uppercase shadow-sm">Despachar</button>`;
                } else if (e.estado === 'EN_RUTA') {
                    botonFlujo = `<button onclick="notificarEntregado(${e.id})" class="flex-1 bg-green-600 text-white font-bold py-2 rounded-lg text-[10px] uppercase shadow-sm">Entregado</button>`;
                }

                return `
                <div class="bg-white rounded-3xl border p-6 space-y-3 shadow-sm hover:shadow-md transition-all">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="font-black text-slate-800 text-sm leading-tight">${e.cliente_nombre}</h3>
                            <p class="text-[9px] text-slate-400 font-bold">ID VENTA: #${e.venta_id || 'N/A'}</p>
                        </div>
                        <span class="text-[9px] font-black px-2 py-1 rounded-full ${e.estado === 'PENDIENTE' ? 'bg-slate-100 text-slate-500' : (e.estado === 'ALISTANDO' ? 'bg-blue-100 text-blue-700 animate-pulse' : (e.estado === 'EN_RUTA' ? 'bg-amber-100 text-amber-700 animate-pulse' : 'bg-green-100 text-green-700'))}">${e.estado}</span>
                    </div>
                    <p class="text-xs text-slate-600">📍 <b>Dirección:</b> ${e.direccion_entrega}</p>
                    <p class="text-[11px] bg-blue-50 p-3 rounded-xl border border-blue-100 font-bold text-slate-700">📦 ${e.detalles_envio}</p>
                    
                    ${e.observaciones ? `<div class="bg-amber-50 p-2 rounded-lg border border-amber-100 text-[10px] text-amber-800"><b>Nota:</b> ${e.observaciones}</div>` : ''}
                    
                    <div class="flex gap-2 pt-2 border-t">
                        ${botonFlujo}
                        <button onclick="abrirModalEditar(${e.id})" class="bg-slate-100 text-blue-600 px-3 rounded-lg text-xs hover:bg-blue-50"><i class="fa-solid fa-pen"></i></button>
                        <button onclick="eliminarEnvio(${e.id})" class="bg-slate-100 text-rose-500 px-3 rounded-lg text-xs hover:bg-rose-50"><i class="fa-solid fa-trash"></i></button>
                    </div>
                </div>
            `;
            }).join('');
        }

        function abrirModalNuevo() {
            document.getElementById('formEnvio').reset();
            document.getElementById('envio_id_edit').value = "";
            document.getElementById('tituloModal').innerText = "Programar Envío";
            document.getElementById('contenedor-items-venta').innerHTML = '<span class="text-slate-400 italic text-xs">Los productos aparecerán al ingresar un ID de Venta.</span>';
            document.getElementById('modalEnvio').classList.remove('hidden');
        }

        async function abrirModalEditar(id) {
            const e = envios.find(x => x.id === id);
            document.getElementById('envio_id_edit').value = e.id;
            document.getElementById('venta_id').value = e.venta_id || "";
            document.getElementById('cliente').value = e.cliente_nombre;
            document.getElementById('whatsapp').value = e.whatsapp;
            document.getElementById('fecha_programada').value = e.fecha_programada;
            document.getElementById('direccion').value = e.direccion_entrega;
            document.getElementById('observaciones').value = e.observaciones || "";
            document.getElementById('tituloModal').innerText = "Editar Despacho";
            
            if(e.venta_id) {
                await autofectarVenta(e.venta_id);
            } else {
                document.getElementById('detalles_manual').value = e.detalles_envio;
                document.getElementById('detalles_manual').classList.remove('hidden');
            }

            document.getElementById('modalEnvio').classList.remove('hidden');
        }

        function cerrarModal() { document.getElementById('modalEnvio').classList.add('hidden'); }

        document.getElementById('formEnvio').onsubmit = async (e) => {
            e.preventDefault();
            const idEdit = document.getElementById('envio_id_edit').value;
            
            let items = "";
            const checkboxes = document.querySelectorAll('.check-item:checked');
            if(checkboxes.length > 0) {
                // Modificado: Eliminamos la letra "x" del formateo
                items = Array.from(checkboxes).map(c => `${c.dataset.cant} ${c.dataset.nombre}`).join(', ');
            } else {
                items = document.getElementById('detalles_manual').value;
            }

            const payload = {
                id: idEdit,
                venta_id: document.getElementById('venta_id').value,
                cliente_nombre: document.getElementById('cliente').value,
                whatsapp: document.getElementById('whatsapp').value,
                fecha_programada: document.getElementById('fecha_programada').value,
                direccion_entrega: document.getElementById('direccion').value,
                detalles_envio: items,
                observaciones: document.getElementById('observaciones').value
            };

            const accion = idEdit ? 'editar' : 'crear';
            await fetch(`api/gestionar_envios.php?accion=${accion}`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
            
            cerrarModal();
            cargarEnvios();
            Swal.fire({ icon: 'success', title: idEdit ? 'Actualizado' : 'Guardado', timer: 1500, showConfirmButton: false });
        };

        async function notificarAlistando(id) {
            const e = envios.find(x => x.id === id);
            const mensaje = `📦 *¡Hola ${e.cliente_nombre}!* Te informamos de *Ferresoluciones Porras* que tu pedido se está alistando, con los siguientes materiales: *${e.detalles_envio}*.`;
            Swal.fire({title:'Alistando...', didOpen:()=>Swal.showLoading()});
            await fetch('api/gestionar_envios.php?accion=cambiar_estado', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id, estado:'ALISTANDO'}) });
            await fetch(`${URL_BOT}/enviar-cobro`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({numero: e.whatsapp, mensaje}) });
            cargarEnvios();
            Swal.close();
        }

        async function notificarEnRuta(id) {
            const e = envios.find(x => x.id === id);
            const mensaje = `🚛 *¡Hola ${e.cliente_nombre}!* Te informamos de *Ferresoluciones Porras* que tu pedido (${e.detalles_envio}) ya va en camino a: *${e.direccion_entrega}*.`;
            Swal.fire({title:'Despachando...', didOpen:()=>Swal.showLoading()});
            await fetch('api/gestionar_envios.php?accion=cambiar_estado', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id, estado:'EN_RUTA'}) });
            await fetch(`${URL_BOT}/enviar-cobro`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({numero: e.whatsapp, mensaje}) });
            cargarEnvios();
            Swal.close();
        }

        async function notificarEntregado(id) {
            const e = envios.find(x => x.id === id);
            const mensaje = `✅ *¡Entrega Confirmada!* Tu pedido fue entregado correctamente en la obra. ¡Gracias!\n\n_Si hay alguna inconformidad con su entrega, por favor llamar a este número (*${NUMERO_FERRETERIA}*) lo antes posible, ¡muchas gracias!_`;
            Swal.fire({title:'Completando...', didOpen:()=>Swal.showLoading()});
            await fetch('api/gestionar_envios.php?accion=cambiar_estado', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id, estado:'ENTREGADO'}) });
            await fetch(`${URL_BOT}/enviar-cobro`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({numero: e.whatsapp, mensaje}) });
            cargarEnvios();
            Swal.close();
        }

        async function eliminarEnvio(id) {
            if((await Swal.fire({title:'¿Eliminar?', icon:'warning', showCancelButton:true})).isConfirmed) {
                await fetch('api/gestionar_envios.php?accion=eliminar', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) });
                cargarEnvios();
            }
        }

        async function buscarClienteSugerencias(q) {
            const cont = document.getElementById('sugerencias-clientes');
            
            if (q.trim().length < 1) {
                cont.innerHTML = '';
                cont.classList.add('hidden');
                return;
            }

            try {
                const res = await fetch(`api/gestionar_clientes.php?accion=leer&q=${encodeURIComponent(q)}`);
                const data = await res.json();

                if (data.status === 'ok' && data.clientes.length > 0) {
                    cont.classList.remove('hidden');
                    cont.innerHTML = data.clientes.map(c => `
                        <div onclick="seleccionarClienteSugerencia('${c.nombre.replace(/'/g, "\\'")}', '${c.whatsapp.replace(/'/g, "\\'")}', '${(c.direccion || '').replace(/'/g, "\\'")}')" 
                             class="p-2.5 hover:bg-slate-50 cursor-pointer flex justify-between items-center text-xs">
                            <div>
                                <span class="font-bold text-slate-800 uppercase block">${c.nombre}</span>
                                <span class="text-[10px] text-slate-400">WA: ${c.whatsapp}</span>
                            </div>
                            <i class="fa-solid fa-chevron-right text-slate-300"></i>
                        </div>
                    `).join('');
                } else {
                    cont.innerHTML = '';
                    cont.classList.add('hidden');
                }
            } catch (err) {
                console.error("Error al buscar sugerencias:", err);
            }
        }

        function seleccionarClienteSugerencia(nombre, whatsapp, direccion) {
            document.getElementById('cliente').value = nombre;
            document.getElementById('whatsapp').value = whatsapp;
            
            if (direccion && direccion.trim() !== '') {
                document.getElementById('direccion').value = direccion;
            }
            
            cerrarSugerencias();
        }

        function cerrarSugerencias() {
            const cont = document.getElementById('sugerencias-clientes');
            cont.innerHTML = '';
            cont.classList.add('hidden');
        }

        document.addEventListener('click', function(e) {
            const cont = document.getElementById('sugerencias-clientes');
            const inputCli = document.getElementById('cliente');
            if (cont && !inputCli.contains(e.target) && !cont.contains(e.target)) {
                cerrarSugerencias();
            }
        });

        window.onload = () => {
            cargarEnvios();
            const idRedir = "<?= $ventaIdRedireccionado ?>";
            if(idRedir) { 
                abrirModalNuevo(); 
                document.getElementById('venta_id').value = idRedir; 
                autofectarVenta(); 
            }
        };
    </script>
</body>
</html>