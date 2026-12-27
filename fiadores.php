<?php 
require 'includes/auth.php'; 
require 'includes/db.php';

// Obtener la URL dinámica del bot de WhatsApp guardada en la base de datos
$stmtUrl = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'url_bot'");
$stmtUrl->execute();
$url_bot_dinamica = $stmtUrl->fetchColumn() ?: 'http://localhost:3000';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Fiadores - Ferretería Pauna</title>
    <link rel="stylesheet" href="assets/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/tailwind.js"></script>
    <script src="assets/sweetalert2.js"></script>
    <script src="assets/qrcode.min.js"></script>
    <script src="assets/xlsx.full.min.js"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-7xl mx-auto p-6 space-y-6">
        
        <!-- BARRA SUPERIOR: Filtros de Excel y Fechas -->
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-wrap gap-4 items-end justify-between">
            <div class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="text-xs font-bold uppercase text-slate-500">Desde</label>
                    <input type="date" id="fechaIni" class="block p-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm font-medium">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-slate-500">Hasta</label>
                    <input type="date" id="fechaFin" class="block p-2.5 bg-slate-50 border border-slate-200 rounded-xl outline-none text-sm font-medium">
                </div>
                <button onclick="exportarExcel()" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-bold text-sm transition-all shadow-sm flex items-center gap-2">
                    <i class="fa-solid fa-file-excel"></i> Descargar Excel Fiadores
                </button>
            </div>
            
            <div class="flex items-center gap-2">
                <label class="text-xs font-bold uppercase text-slate-500">Filtro Estado:</label>
                <select id="filtroEstado" onchange="paginaActual=1; cargarFiadores()" class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl font-bold text-sm outline-none">
                    <option value="TODOS">Todos</option>
                    <option value="PENDIENTE" selected>Pendientes</option>
                    <option value="PAGADO">Pagados</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- COLUMNA IZQUIERDA: Crear y Listar con Paginación -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200">
                    <h2 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-4">Registrar Nuevo Fiado</h2>
                    <form id="formFiador" class="space-y-3">
                        <input type="text" id="nombre" placeholder="Nombre completo o apodo..." required class="w-full bg-slate-50 border-2 p-3 rounded-xl focus:border-amber-500 outline-none font-medium text-slate-800">
                        <input type="text" id="whatsapp" placeholder="WhatsApp (Ej: 3124567890)" class="w-full bg-slate-50 border-2 p-3 rounded-xl focus:border-amber-500 outline-none font-medium text-slate-800">
                        <input type="number" id="monto" placeholder="Monto Inicial ($)" required class="w-full bg-slate-50 border-2 p-3 rounded-xl focus:border-amber-500 outline-none font-bold text-amber-600 text-lg">
                        <textarea id="nota" placeholder="¿Qué productos se lleva fiados?..." required class="w-full bg-slate-50 border-2 p-3 rounded-xl focus:border-amber-500 outline-none text-sm h-20 resize-none text-slate-800"></textarea>
                        <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-black py-3.5 rounded-xl transition-all shadow-md">REGISTRAR DEUDA</button>
                    </form>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
                    <div class="p-4 bg-slate-50 border-b font-black text-slate-700 text-sm uppercase text-center">Cuentas Registradas</div>
                    <div id="listaFiadores" class="divide-y max-h-[350px] overflow-y-auto"></div>
                    <!-- Paginación -->
                    <div class="p-4 bg-slate-50 border-t flex justify-between items-center text-xs font-bold">
                        <button onclick="cambiarPagina(-1)" class="bg-slate-200 hover:bg-slate-300 px-3 py-1.5 rounded-lg">Anterior</button>
                        <span id="paginacionInfo" class="text-slate-500">Página 1 de 1</span>
                        <button onclick="cambiarPagina(1)" class="bg-slate-200 hover:bg-slate-300 px-3 py-1.5 rounded-lg">Siguiente</button>
                    </div>
                </div>
            </div>

            <!-- COLUMNA DERECHA: Vista Factura / Estado de Cuenta -->
            <div class="lg:col-span-7">
                <div id="vistaFactura" class="bg-white rounded-3xl shadow-xl border border-slate-200 min-h-[600px] flex flex-col p-8 justify-center items-center text-slate-400">
                    <i class="fa-solid fa-file-invoice text-6xl mb-4 text-slate-200"></i>
                    <p class="font-medium text-sm text-center">Selecciona un fiador del listado para gestionar su cuenta.</p>
                </div>
            </div>
        </div>
    </main>

    <script>
        let paginaActual = 1;
        let totalPaginasGlobal = 1;
        let fiadorSeleccionado = null;
        let enviandoMensaje = false; // Bloqueo anti doble clic

        // Formato colombiano de moneda (puntos para miles)
        function formatear(v) { 
            return '$ ' + parseInt(v).toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); 
        }

        async function cargarFiadores() {
            const estado = document.getElementById('filtroEstado').value;
            try {
                const res = await fetch(`api/gestionar_fiadores.php?accion=leer&estado=${estado}&pagina=${paginaActual}`);
                const data = await res.json();
                
                totalPaginasGlobal = data.totalPaginas || 1;
                document.getElementById('paginacionInfo').innerText = `Página ${data.paginaActual} de ${totalPaginasGlobal}`;

                const cont = document.getElementById('listaFiadores');
                if(data.fiadores.length === 0) {
                    cont.innerHTML = `<p class="p-6 text-center text-slate-400 text-sm font-medium">No hay cuentas activas en este filtro.</p>`;
                    return;
                }

                cont.innerHTML = data.fiadores.map(f => `
                    <div onclick="cargarFactura(${f.id})" class="p-4 hover:bg-slate-50 cursor-pointer flex justify-between items-center transition-all ${f.estado === 'PAGADO' ? 'opacity-50 bg-slate-50/50' : ''}">
                        <div>
                            <p class="font-bold text-slate-800">${f.nombre}</p>
                            <p class="text-[10px] text-slate-400 font-medium">${f.fecha_registro}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-black ${f.estado === 'PAGADO' ? 'text-slate-400 line-through' : 'text-amber-600'}">${formatear(f.monto)}</p>
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full ${f.estado === 'PENDIENTE' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'}">${f.estado}</span>
                        </div>
                    </div>
                `).join('');
            } catch (err) {
                console.error(err);
            }
        }

        function cambiarPagina(dir) {
            paginaActual += dir;
            if (paginaActual < 1) paginaActual = 1;
            if (paginaActual > totalPaginasGlobal) paginaActual = totalPaginasGlobal;
            cargarFiadores();
        }

        async function cargarFactura(id) {
            try {
                const res = await fetch(`api/gestionar_fiadores.php?accion=detalles&id=${id}`);
                const data = await res.json();
                
                if (data.status === 'error') {
                    Swal.fire('Error', data.error, 'error');
                    return;
                }

                fiadorSeleccionado = data.fiador;
                
                const cont = document.getElementById('vistaFactura');
                cont.classList.remove('justify-center', 'items-center');
                
                // Botón con acción silenciosa hacia el servidor del bot de WhatsApp
                const waButton = fiadorSeleccionado.whatsapp 
                    ? `<button id="btnWa" onclick="enviarWhatsAppAutomatico()" class="bg-green-500 text-white p-3 rounded-xl font-bold hover:bg-green-600 flex items-center gap-2 shadow-md transition-all"><i class="fa-brands fa-whatsapp text-lg"></i> Cobro Automático</button>`
                    : `<span class="text-xs text-slate-400 font-medium italic">Sin WhatsApp</span>`;

                const payButton = fiadorSeleccionado.estado === 'PENDIENTE'
                    ? `<button onclick="registrarPago(${fiadorSeleccionado.id})" class="bg-emerald-600 hover:bg-emerald-700 text-white p-3 rounded-xl font-bold transition-all shadow-md">Saldar Cuenta</button>`
                    : `<span class="bg-green-100 text-green-700 font-bold px-4 py-2 rounded-xl text-sm">Cuenta Saldada</span>`;

                cont.innerHTML = `
                    <div class="w-full space-y-6 flex-1 flex flex-col">
                        <div class="border-b pb-4 flex justify-between items-start">
                            <div>
                                <span class="text-[10px] bg-amber-100 text-amber-800 font-bold px-2.5 py-1 rounded-md uppercase tracking-wider">Estado de Cuenta</span>
                                <h2 class="text-3xl font-black text-slate-800 mt-2">${fiadorSeleccionado.nombre}</h2>
                                <p class="text-xs text-slate-400 mt-1">Abierto el: ${fiadorSeleccionado.fecha_registro}</p>
                            </div>
                            <button onclick="eliminarFiador(${fiadorSeleccionado.id})" class="text-slate-300 hover:text-red-500 transition-colors text-sm"><i class="fa-solid fa-trash-can mr-1"></i> Eliminar Cuenta</button>
                        </div>

                        <div class="bg-slate-50 p-6 rounded-3xl border border-slate-100 flex justify-between items-center flex-wrap gap-4">
                            <div>
                                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Saldo Pendiente</p>
                                <p class="text-4xl font-black text-amber-500 mt-1">${formatear(fiadorSeleccionado.monto)}</p>
                            </div>
                            <div class="flex gap-2 flex-wrap">
                                ${waButton}
                                ${payButton}
                            </div>
                        </div>

                        <!-- HISTORIAL Y MOVIMIENTOS -->
                        <div class="flex-1 space-y-4">
                            <h3 class="font-bold text-slate-700 text-sm uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-receipt text-amber-500"></i> Historial de Movimientos y Abonos
                            </h3>
                            
                            <!-- Caja para agregar nota o ABONO DIRECTO -->
                            <div class="bg-slate-50 p-4 rounded-2xl border flex flex-col gap-3">
                                <div class="flex gap-2 flex-wrap md:flex-nowrap">
                                    <input type="text" id="nuevaNota" placeholder="Nota o detalle del movimiento..." class="flex-1 p-3 border rounded-xl bg-white outline-none focus:border-amber-500 text-slate-800 text-sm">
                                    <input type="number" id="valorAbono" placeholder="Abono ($)" class="w-32 p-3 border rounded-xl bg-white outline-none font-bold text-emerald-600 text-sm">
                                    <select id="metodoPago" class="p-3 border rounded-xl bg-white font-bold outline-none text-slate-700 text-sm">
                                        <option value="Ninguno">Método</option>
                                        <option value="Efectivo">Efectivo</option>
                                        <option value="Transferencia">Transferencia</option>
                                        <option value="Nequi">Nequi</option>
                                        <option value="Daviplata">Daviplata</option>
                                    </select>
                                    <button onclick="guardarComentario(${fiadorSeleccionado.id})" class="bg-slate-800 hover:bg-slate-900 text-white font-bold px-5 py-3 rounded-xl transition-colors">Añadir</button>
                                </div>
                            </div>

                            <div class="space-y-3 overflow-y-auto max-h-[220px] pr-2">
                                ${data.comentarios.map(c => `
                                    <div class="bg-white border p-4 rounded-2xl shadow-sm flex justify-between items-start gap-4">
                                        <div class="space-y-1 flex-1">
                                            <div class="flex gap-2 items-center flex-wrap">
                                                <span class="text-[9px] bg-slate-100 text-slate-600 font-bold px-2 py-0.5 rounded-full uppercase">${c.metodo_pago !== 'Ninguno' ? 'PAGO: ' + c.metodo_pago : 'NOTA'}</span>
                                                ${c.abono > 0 ? '<span class="text-[9px] bg-emerald-100 text-emerald-700 font-bold px-2 py-0.5 rounded-full uppercase">ABONO: ' + formatear(c.abono) + '</span>' : ''}
                                                <span class="text-[10px] text-slate-400 font-medium">${c.fecha}</span>
                                            </div>
                                            <p class="text-sm text-slate-700 font-medium">${c.comentario}</p>
                                        </div>
                                        <div class="flex gap-1">
                                            <button onclick="editarComentario(${c.id}, '${c.comentario.replace(/'/g, "\\'")}', '${c.metodo_pago}', ${c.abono}, ${fiadorSeleccionado.id})" class="text-slate-400 hover:text-blue-500 p-1 text-sm"><i class="fa-solid fa-pen-to-square"></i></button>
                                            <button onclick="eliminarComentario(${c.id}, ${fiadorSeleccionado.id})" class="text-slate-400 hover:text-red-500 p-1 text-sm"><i class="fa-solid fa-trash-can"></i></button>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>
                `;
            } catch (err) {
                console.error(err);
            }
        }

        // ENVÍO AUTOMÁTICO USANDO LA URL DINÁMICA DE LA BASE DE DATOS
        async function enviarWhatsAppAutomatico() {
            if (enviandoMensaje) return;
            enviandoMensaje = true;

            const btn = document.getElementById('btnWa');
            if (btn) {
                btn.disabled = true;
                btn.classList.add('opacity-50', 'cursor-not-allowed');
            }

            const numero = fiadorSeleccionado.whatsapp;
            const nombre = fiadorSeleccionado.nombre;
            const saldo = formatear(fiadorSeleccionado.monto);
            const mensaje = `Hola ${nombre}, te saludamos de Ferretería Pauna. Queremos recordarte tu saldo pendiente de ${saldo}. ¡Feliz día!`;
            
            Swal.fire({ title: 'Enviando WhatsApp...', allowOutsideClick: false, didOpen: () => { Swal.showLoading() } });

            try {
                // Usamos la variable de PHP inyectada dinámicamente
                const res = await fetch('<?= $url_bot_dinamica ?>/enviar-cobro', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ numero: numero, mensaje: mensaje })
                });

                const data = await res.json();
                if(data.status === 'ok') {
                    Swal.fire({ icon: 'success', title: '¡Mensaje Enviado!', text: 'El cliente recibió la notificación.', timer: 2000, showConfirmButton: false });
                } else {
                    Swal.fire('Error del Bot', data.msg, 'error');
                }
            } catch (err) {
                Swal.fire('Error de Conexión', 'No se pudo conectar a la URL del Bot configurada (<?= $url_bot_dinamica ?>). Revisa el módulo WhatsApp.', 'error');
            } finally {
                enviandoMensaje = false;
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
        }

        document.getElementById('formFiador').onsubmit = async (e) => {
            e.preventDefault();
            const nombre = document.getElementById('nombre').value;
            const whatsapp = document.getElementById('whatsapp').value;
            const monto = document.getElementById('monto').value;
            const nota = document.getElementById('nota').value;

            try {
                const res = await fetch('api/gestionar_fiadores.php?accion=crear', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ nombre, whatsapp, monto, nota })
                });
                
                const data = await res.json();
                
                if(data.status === 'ok') {
                    e.target.reset();
                    Swal.fire('Cuenta Registrada', 'La deuda ha sido configurada correctamente', 'success');
                    cargarFiadores();
                } else {
                    Swal.fire('Error de registro', data.error || 'No se pudo guardar la deuda', 'error');
                }
            } catch (err) {
                console.error(err);
                Swal.fire('Error de Conexión', 'No se pudo comunicar con el servidor PHP', 'error');
            }
        };

        async function guardarComentario(fiadorId) {
            const txt = document.getElementById('nuevaNota').value;
            const abono = parseFloat(document.getElementById('valorAbono').value) || 0;
            const metodo = document.getElementById('metodoPago').value;

            if(!txt && abono <= 0) {
                Swal.fire('Atención', 'Escribe una nota o ingresa un valor de abono', 'warning');
                return;
            }

            try {
                const res = await fetch('api/gestionar_fiadores.php?accion=agregar_comentario', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        fiador_id: fiadorId, 
                        comentario: txt || `Abono registrado por ${formatear(abono)}`, 
                        metodo_pago: metodo,
                        abono: abono 
                    })
                });
                const data = await res.json();
                
                if (data.status === 'ok') {
                    cargarFiadores();
                    cargarFactura(fiadorId);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Movimiento guardado', showConfirmButton: false, timer: 1500 });
                } else {
                    Swal.fire('Error', data.error, 'error');
                }
            } catch (err) {
                console.error(err);
            }
        }

        async function editarComentario(id, comentarioActual, metodoActual, abonoActual, fiadorId) {
            const { value: formValues } = await Swal.fire({
                title: 'Editar Movimiento',
                html:
                    `<input id="swal-comentario" class="swal2-input font-medium" style="width: 85%;" value="${comentarioActual}">` +
                    `<input id="swal-abono" type="number" class="swal2-input font-bold text-emerald-600" style="width: 85%;" value="${abonoActual}" placeholder="Valor Abono">` +
                    `<select id="swal-metodo" class="swal2-input" style="width: 85%;">
                        <option value="Ninguno" ${metodoActual === 'Ninguno' ? 'selected' : ''}>Ninguno</option>
                        <option value="Efectivo" ${metodoActual === 'Efectivo' ? 'selected' : ''}>Efectivo</option>
                        <option value="Transferencia" ${metodoActual === 'Transferencia' ? 'selected' : ''}>Transferencia</option>
                        <option value="Nequi" ${metodoActual === 'Nequi' ? 'selected' : ''}>Nequi</option>
                        <option value="Daviplata" ${metodoActual === 'Daviplata' ? 'selected' : ''}>Daviplata</option>
                    </select>`,
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: 'Actualizar',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    return {
                        comentario: document.getElementById('swal-comentario').value,
                        abono: parseFloat(document.getElementById('swal-abono').value) || 0,
                        metodo_pago: document.getElementById('swal-metodo').value
                    }
                }
            });

            if (formValues) {
                try {
                    const res = await fetch('api/gestionar_fiadores.php?accion=editar_comentario', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: id, ...formValues })
                    });
                    const data = await res.json();
                    if(data.status === 'ok') {
                        cargarFiadores();
                        cargarFactura(fiadorId);
                    } else {
                        Swal.fire('Error', data.error, 'error');
                    }
                } catch (err) {
                    console.error(err);
                }
            }
        }

        async function eliminarComentario(id, fiadorId) {
            const confirmacion = await Swal.fire({ title: '¿Borrar Movimiento?', text: "Se eliminará esta nota y su abono se devolverá al saldo del cliente.", icon: 'warning', showCancelButton: true });
            if(confirmacion.isConfirmed) {
                try {
                    const res = await fetch('api/gestionar_fiadores.php?accion=eliminar_comentario', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id })
                    });
                    const data = await res.json();
                    if(data.status === 'ok') {
                        cargarFiadores();
                        cargarFactura(fiadorId);
                    }
                } catch(err) {
                    console.error(err);
                }
            }
        }

        async function registrarPago(id) {
            const { value: metodoPago } = await Swal.fire({
                title: 'Saldar Cuenta Total',
                text: 'Selecciona el método de pago:',
                input: 'select',
                inputOptions: {
                    'Efectivo': 'Efectivo',
                    'Transferencia': 'Transferencia',
                    'Nequi': 'Nequi',
                    'Daviplata': 'Daviplata'
                },
                inputPlaceholder: 'Selecciona método...',
                showCancelButton: true,
                confirmButtonText: 'Saldar',
                cancelButtonText: 'Cancelar'
            });

            if(metodoPago) {
                const res = await fetch('api/gestionar_fiadores.php?accion=pagar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, metodo_pago: metodoPago })
                });
                const data = await res.json();
                if(data.status === 'ok') {
                    Swal.fire('¡Saldado!', 'La cuenta se ha establecido en $0 y se registró el pago total.', 'success');
                    cargarFiadores();
                    cargarFactura(id);
                }
            }
        }

        async function eliminarFiador(id) {
            const confirmacion = await Swal.fire({ title: '¿Eliminar Cuenta?', text: "Se borrarán todos sus registros permanentemente.", icon: 'warning', showCancelButton: true });
            if(confirmacion.isConfirmed) {
                const res = await fetch('api/gestionar_fiadores.php?accion=eliminar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });
                const data = await res.json();
                if (data.status === 'ok') {
                    location.reload();
                }
            }
        }

        async function exportarExcel() {
            const ini = document.getElementById('fechaIni').value;
            const fin = document.getElementById('fechaFin').value;
            
            const res = await fetch(`api/gestionar_fiadores.php?accion=exportar&ini=${ini}&fin=${fin}`);
            const data = await res.json();

            if (data.length === 0) {
                Swal.fire('Sin datos', 'No hay registros en este rango de fechas', 'info');
                return;
            }

            let datosFormateados = [];
            let granTotalPendiente = 0;
            let clientesProcesados = new Set();

            data.forEach((item) => {
                if (!clientesProcesados.has(item.id_fiador)) {
                    if (item.estado === 'PENDIENTE') {
                        granTotalPendiente += parseFloat(item.saldo_actual) || 0;
                    }
                    clientesProcesados.add(item.id_fiador);
                }

                datosFormateados.push({
                    "Cliente": item.nombre,
                    "WhatsApp": item.whatsapp || 'N/A',
                    "Estado Cuenta": item.estado,
                    "Saldo Actual Pendiente": item.estado === 'PENDIENTE' ? parseInt(item.saldo_actual) : 0,
                    "Fecha Apertura": item.fecha_registro,
                    "Detalle Movimiento": item.movimiento || 'Apertura',
                    "Método Pago": item.metodo_pago,
                    "Valor Abono": parseInt(item.abono) || 0,
                    "Fecha Movimiento": item.fecha_movimiento || item.fecha_registro
                });
            });

            datosFormateados.push({});
            datosFormateados.push({
                "Cliente": "GRAN TOTAL PENDIENTE EN PRESTAMOS",
                "WhatsApp": "",
                "Estado Cuenta": "",
                "Saldo Actual Pendiente": granTotalPendiente,
                "Fecha Apertura": "",
                "Detalle Movimiento": "",
                "Método Pago": "",
                "Valor Abono": "",
                "Fecha Movimiento": ""
            });

            const ws = XLSX.utils.json_to_sheet(datosFormateados);

            const anchos = [];
            datosFormateados.forEach(row => {
                Object.keys(row).forEach((col, idx) => {
                    const valor = row[col] !== undefined && row[col] !== null ? row[col].toString() : '';
                    const longitud = Math.max(valor.length, col.length) + 4;
                    if (!anchos[idx] || longitud > anchos[idx].wch) {
                        anchos[idx] = { wch: longitud };
                    }
                });
            });
            ws['!cols'] = anchos;

            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Reporte de Fiadores");
            XLSX.writeFile(wb, "Reporte_Fiadores_Ferreteria_Pauna.xlsx");
        }

        window.onload = cargarFiadores;
    </script>
</body>
</html>