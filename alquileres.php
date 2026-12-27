<?php 
require 'includes/auth.php'; 
require 'includes/db.php';
$stmtUrl = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'url_bot'");
$stmtUrl->execute();
$url_bot_dinamica = $stmtUrl->fetchColumn() ?: 'http://localhost:3000';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Alquileres - Ferretería Pauna</title>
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
        
        <!-- BARRA SUPERIOR: FILTROS Y EXPORTAR -->
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-wrap justify-between items-end gap-4">
            <div class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Desde</label>
                    <input type="date" id="fechaIni" onchange="paginaActual=1; cargarAlquileres()" class="p-2.5 bg-slate-50 border rounded-xl text-sm font-medium outline-none">
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Hasta</label>
                    <input type="date" id="fechaFin" onchange="paginaActual=1; cargarAlquileres()" class="p-2.5 bg-slate-50 border rounded-xl text-sm font-medium outline-none">
                </div>
                <div>
                    <label class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Estado</label>
                    <select id="filtroEstado" onchange="paginaActual=1; cargarAlquileres()" class="p-2.5 bg-slate-50 border rounded-xl font-bold text-xs outline-none">
                        <option value="ACTIVO">Activos</option>
                        <option value="DEVUELTO">Devueltos</option>
                        <option value="TODOS">Todos</option>
                    </select>
                </div>
                <button onclick="exportarExcel()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2.5 rounded-xl text-xs transition-all shadow-sm flex items-center gap-2">
                    <i class="fa-solid fa-file-excel"></i> DESCARGAR EXCEL
                </button>
            </div>
            
            <button onclick="abrirModalNuevo()" class="bg-amber-500 hover:bg-amber-600 text-slate-900 font-black px-6 py-3 rounded-xl text-xs transition-all shadow-md flex items-center gap-2">
                <i class="fa-solid fa-plus"></i> NUEVO ALQUILER
            </button>
        </div>

        <!-- LISTADO -->
        <div id="contenedorAlquileres" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>

        <!-- PAGINACIÓN -->
        <div class="flex flex-wrap justify-between items-center bg-white p-5 rounded-3xl border border-slate-200 gap-4">
            <span id="infoPaginacion" class="text-xs font-bold text-slate-500">Mostrando 0 de 0 registros</span>
            <div id="controlesPaginacion" class="flex gap-1"></div>
        </div>
    </main>

    <!-- MODAL NUEVO (Idéntico al anterior) -->
    <div id="modalNuevo" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-lg p-6 rounded-3xl shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="font-black text-lg text-slate-800">Registrar Alquiler</h3>
                <button onclick="cerrarModalNuevo()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <form id="formNuevoAlquiler" class="space-y-3">
                <input type="text" id="herramienta" placeholder="Herramienta" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-bold">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" id="cliente" placeholder="Cliente" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                    <input type="text" id="whatsapp" placeholder="WhatsApp" class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                </div>
                <input type="text" id="direccion" placeholder="Dirección de Obra" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                <div class="grid grid-cols-3 gap-3">
                    <input type="number" id="costo" placeholder="Mensual ($)" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-black text-amber-600">
                    <input type="date" id="fechaInicio" value="<?= date('Y-m-d') ?>" class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                    <input type="number" id="abonoInicial" value="0" class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-bold text-emerald-600">
                </div>
                <textarea id="observaciones" placeholder="Observaciones..." class="w-full p-3 bg-slate-50 border rounded-xl text-xs h-16 resize-none"></textarea>
                <button type="submit" class="w-full bg-slate-900 text-white font-black py-3.5 rounded-xl text-sm shadow-md">GUARDAR ALQUILER</button>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR -->
    <div id="modalEditar" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-lg p-6 rounded-3xl shadow-2xl space-y-4">
            <h3 class="font-black text-lg text-slate-800 border-b pb-2">Editar Alquiler</h3>
            <form id="formEditarAlquiler" class="space-y-3">
                <input type="hidden" id="edit_id">
                <input type="text" id="edit_herramienta" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-bold">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" id="edit_cliente" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                    <input type="text" id="edit_whatsapp" class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                </div>
                <input type="text" id="edit_direccion" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                <div class="grid grid-cols-2 gap-3">
                    <input type="number" id="edit_costo" required class="w-full p-3 bg-slate-50 border rounded-xl text-sm font-black text-amber-600">
                    <input type="date" id="edit_fechaInicio" required class="w-full p-3 bg-slate-50 border rounded-xl text-sm">
                </div>
                <textarea id="edit_observaciones" class="w-full p-3 bg-slate-50 border rounded-xl text-xs h-16"></textarea>
                <button type="submit" class="w-full bg-blue-600 text-white font-black py-3.5 rounded-xl text-sm">GUARDAR CAMBIOS</button>
                <button type="button" onclick="cerrarModalEditar()" class="w-full bg-slate-100 text-slate-500 font-bold py-2 rounded-xl text-xs">CANCELAR</button>
            </form>
        </div>
    </div>

    <script>
        const URL_BOT = "<?= $url_bot_dinamica ?>";
        let todasLasAlquileres = [];
        let paginaActual = 1;
        const limitePorPagina = 6;

        function formatear(v) { return '$ ' + parseInt(v).toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); }

        async function cargarAlquileres() {
            const estado = document.getElementById('filtroEstado').value;
            const ini = document.getElementById('fechaIni').value;
            const fin = document.getElementById('fechaFin').value;

            const res = await fetch(`api/gestionar_alquileres.php?accion=leer&estado=${estado}&ini=${ini}&fin=${fin}`);
            const data = await res.json();
            todasLasAlquileres = data.alquileres || [];
            renderizar();
        }

        function renderizar() {
            const cont = document.getElementById('contenedorAlquileres');
            const totalItems = todasLasAlquileres.length;
            const totalPaginas = Math.ceil(totalItems / limitePorPagina);
            
            if (paginaActual > totalPaginas) paginaActual = totalPaginas || 1;

            const inicio = (paginaActual - 1) * limitePorPagina;
            const fin = Math.min(inicio + limitePorPagina, totalItems);
            const itemsAMostrar = todasLasAlquileres.slice(inicio, fin);

            if (totalItems === 0) {
                cont.innerHTML = `<div class="col-span-full bg-white p-12 rounded-3xl border text-center text-slate-400 font-medium">Sin registros.</div>`;
                document.getElementById('infoPaginacion').innerText = "Mostrando 0 de 0 registros";
                document.getElementById('controlesPaginacion').innerHTML = "";
                return;
            }

            cont.innerHTML = itemsAMostrar.map(a => {
                const esActivo = a.estado === 'ACTIVO';
                const dias = a.dias_transcurridos;
                const meses = a.meses_cobrados;
                const saldo = a.saldo_pendiente;

                return `
                    <div class="bg-white rounded-3xl border p-6 flex flex-col justify-between space-y-4 hover:shadow-md transition-all ${!esActivo ? 'opacity-70 grayscale-[0.5]' : ''}">
                        <div class="flex justify-between items-start gap-2">
                            <h3 class="font-black text-slate-800 text-lg leading-tight">${a.herramienta}</h3>
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full ${esActivo ? (dias >= 30 ? 'bg-rose-100 text-rose-700 animate-pulse' : 'bg-blue-100 text-blue-700') : 'bg-slate-100 text-slate-500'}">
                                ${esActivo ? (dias < 30 ? dias + ' días' : meses + ' meses') : 'DEVUELTO'}
                            </span>
                        </div>
                        <div class="text-xs text-slate-600 space-y-1">
                            <p><b>Cliente:</b> ${a.cliente_nombre}</p>
                            <p><b>Obra:</b> ${a.direccion_obra}</p>
                            <p><b>Desde:</b> ${a.fecha_inicio}</p>
                        </div>
                        <div class="bg-slate-50 p-4 rounded-2xl border text-xs font-bold space-y-1">
                            <div class="flex justify-between"><span>Canon:</span><span>${formatear(a.costo_mensual)}</span></div>
                            <div class="flex justify-between text-rose-600 font-black border-t pt-1 mt-1"><span>SALDO:</span><span class="text-lg">${formatear(saldo)}</span></div>
                        </div>
                        <div class="flex gap-2">
                            ${esActivo ? `
                                <button onclick="enviarRecordatorioWhatsApp(${a.id})" class="flex-1 bg-emerald-600 text-white font-bold py-2 rounded-xl text-[10px]"><i class="fa-brands fa-whatsapp"></i> Avisar</button>
                                <button onclick="registrarAbono(${a.id})" class="bg-blue-600 text-white px-3 py-2 rounded-xl text-[10px]"><i class="fa fa-hand-holding-dollar"></i></button>
                                <button onclick="marcarDevuelto(${a.id})" class="bg-slate-800 text-white px-3 py-2 rounded-xl text-[10px]"><i class="fa fa-box-archive"></i></button>
                                <button onclick="abrirModalEditar(${a.id})" class="text-blue-500 p-2"><i class="fa fa-edit"></i></button>
                            ` : ''}
                            <button onclick="eliminarAlquiler(${a.id})" class="text-slate-300 hover:text-rose-500 p-2 ml-auto"><i class="fa fa-trash"></i></button>
                        </div>
                    </div>
                `;
            }).join('');

            document.getElementById('infoPaginacion').innerText = `Mostrando ${inicio + 1}-${fin} de ${totalItems} registros`;
            renderizarPaginacion(totalPaginas);
        }

        function renderizarPaginacion(total) {
            const cont = document.getElementById('controlesPaginacion');
            cont.innerHTML = "";
            if(total <= 1) return;
            for(let i=1; i<=total; i++) {
                const btn = document.createElement('button');
                btn.className = `px-3 py-1.5 rounded-lg text-xs font-bold ${paginaActual === i ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-700'}`;
                btn.innerText = i;
                btn.onclick = () => { paginaActual = i; renderizar(); };
                cont.appendChild(btn);
            }
        }

        async function exportarExcel() {
            if(todasLasAlquileres.length === 0) return Swal.fire('Sin datos');
            const dataExcel = todasLasAlquileres.map(a => ({
                "Herramienta": a.herramienta,
                "Cliente": a.cliente_nombre,
                "WhatsApp": a.whatsapp,
                "Ubicación": a.direccion_obra,
                "Fecha Inicio": a.fecha_inicio,
                "Estado": a.estado,
                "Días Transc": a.dias_transcurridos,
                "Meses Cobrados": a.meses_cobrados,
                "Canon Mensual": parseInt(a.costo_mensual),
                "Total Generado": a.total_generado,
                "Total Abonado": parseInt(a.total_abonos),
                "SALDO PENDIENTE": a.saldo_pendiente
            }));
            const ws = XLSX.utils.json_to_sheet(dataExcel);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Alquileres");
            XLSX.writeFile(wb, "Reporte_Alquileres_Ferreteria_Pauna.xlsx");
        }

        // --- FUNCIONES RESTANTES (Mismas que ya teníamos pero con AJAX) ---
        async function enviarRecordatorioWhatsApp(id) {
            const a = todasLasAlquileres.find(x => x.id === id);
            const tiempo = a.dias_transcurridos < 30 ? a.dias_transcurridos + ' día(s)' : a.meses_cobrados + ' mes(es)';
            const mensaje = `Hola ${a.cliente_nombre}, recordamos que tiene en alquiler: *${a.herramienta}* (${a.direccion_obra}). Tiempo: *${tiempo}*. Saldo: *${formatear(a.saldo_pendiente)}*. ¡Gracias!`;
            Swal.fire({title:'Enviando...', didOpen:()=>Swal.showLoading()});
            const res = await fetch(`${URL_BOT}/enviar-cobro`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({numero:a.whatsapp, mensaje}) });
            const data = await res.json();
            Swal.fire(data.status === 'ok' ? '¡Enviado!' : 'Error', '', data.status === 'ok' ? 'success' : 'error');
        }

        async function registrarAbono(id) {
            const { value: abono } = await Swal.fire({ title: 'Abonar', input: 'number', showCancelButton: true });
            if (abono > 0) {
                await fetch('api/gestionar_alquileres.php?accion=abonar', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id, abono}) });
                cargarAlquileres();
            }
        }

        async function marcarDevuelto(id) {
            if((await Swal.fire({title:'¿Recibir equipo?', icon:'question', showCancelButton:true})).isConfirmed) {
                await fetch('api/gestionar_alquileres.php?accion=devolver', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) });
                cargarAlquileres();
            }
        }

        async function eliminarAlquiler(id) {
            if((await Swal.fire({title:'¿Borrar?', icon:'warning', showCancelButton:true})).isConfirmed) {
                await fetch('api/gestionar_alquileres.php?accion=eliminar', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) });
                cargarAlquileres();
            }
        }

        function abrirModalNuevo() { document.getElementById('modalNuevo').classList.remove('hidden'); }
        function cerrarModalNuevo() { document.getElementById('modalNuevo').classList.add('hidden'); }

        function abrirModalEditar(id) {
            const a = todasLasAlquileres.find(x => x.id === id);
            document.getElementById('edit_id').value = a.id;
            document.getElementById('edit_herramienta').value = a.herramienta;
            document.getElementById('edit_cliente').value = a.cliente_nombre;
            document.getElementById('edit_whatsapp').value = a.whatsapp;
            document.getElementById('edit_direccion').value = a.direccion_obra;
            document.getElementById('edit_costo').value = parseInt(a.costo_mensual);
            document.getElementById('edit_fechaInicio').value = a.fecha_inicio;
            document.getElementById('edit_observaciones').value = a.observaciones || '';
            document.getElementById('modalEditar').classList.remove('hidden');
        }

        function cerrarModalEditar() { document.getElementById('modalEditar').classList.add('hidden'); }

        document.getElementById('formNuevoAlquiler').onsubmit = async (e) => {
            e.preventDefault();
            const payload = {
                herramienta: document.getElementById('herramienta').value,
                cliente_nombre: document.getElementById('cliente').value,
                whatsapp: document.getElementById('whatsapp').value,
                direccion_obra: document.getElementById('direccion').value,
                costo_mensual: document.getElementById('costo').value,
                fecha_inicio: document.getElementById('fechaInicio').value,
                abono_inicial: document.getElementById('abonoInicial').value,
                observaciones: document.getElementById('observaciones').value
            };
            await fetch('api/gestionar_alquileres.php?accion=crear', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
            cerrarModalNuevo(); cargarAlquileres();
        };

        document.getElementById('formEditarAlquiler').onsubmit = async (e) => {
            e.preventDefault();
            const payload = {
                id: document.getElementById('edit_id').value,
                herramienta: document.getElementById('edit_herramienta').value,
                cliente_nombre: document.getElementById('edit_cliente').value,
                whatsapp: document.getElementById('edit_whatsapp').value,
                direccion_obra: document.getElementById('edit_direccion').value,
                costo_mensual: document.getElementById('edit_costo').value,
                fecha_inicio: document.getElementById('edit_fechaInicio').value,
                observaciones: document.getElementById('edit_observaciones').value
            };
            await fetch('api/gestionar_alquileres.php?accion=editar', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
            cerrarModalEditar(); cargarAlquileres();
        };

        window.onload = cargarAlquileres;
    </script>
</body>
</html>