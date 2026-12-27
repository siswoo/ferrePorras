<?php 
require 'includes/auth.php'; 
require 'includes/db.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Base de Datos de Clientes - Ferretería Pauna</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="assets/tailwind.js"></script>
    <script src="assets/sweetalert2.js"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-7xl mx-auto p-6 space-y-6">
        
        <!-- BARRA DE BÚSQUEDA Y CONTROL -->
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-wrap justify-between items-center gap-4">
            <div>
                <h2 class="text-xl font-black text-slate-800"><i class="fa-solid fa-address-book text-blue-500 mr-2"></i> Directorio de Clientes</h2>
                <p class="text-xs text-slate-400 mt-0.5">Gestión y edición de base de datos de clientes.</p>
            </div>
            
            <div class="w-full md:w-80">
                <input type="text" id="buscadorClientes" onkeyup="cargarClientes()" placeholder="Buscar por nombre, cédula o WhatsApp..." class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-medium focus:border-blue-500 transition-all">
            </div>
        </div>

        <!-- TABLA DE CLIENTES -->
        <div class="bg-white rounded-3xl shadow-sm border overflow-hidden">
            <div class="p-5 border-b bg-slate-50 flex justify-between items-center">
                <span id="contadorClientes" class="text-xs font-bold bg-slate-200 px-3 py-1 rounded-full text-slate-700">0 clientes registrados</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-400 font-bold border-b">
                        <tr>
                            <th class="p-4">Cliente / Razón Social</th>
                            <th class="p-4">Documento / NIT</th>
                            <th class="p-4">WhatsApp</th>
                            <th class="p-4">Dirección</th>
                            <th class="p-4 text-center">Tipo</th>
                            <th class="p-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="bodyClientes" class="divide-y"></tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- MODAL EDITAR CLIENTE -->
    <div id="modalEditarCliente" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-md p-6 rounded-3xl shadow-2xl space-y-4">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="font-black text-lg text-slate-800">Editar Información del Cliente</h3>
                <button onclick="cerrarModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            
            <form id="formEditarCliente" class="space-y-3">
                <input type="hidden" id="edit_id">
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Nombre / Razón Social</label>
                    <input type="text" id="edit_nombre" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-bold">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Documento / NIT</label>
                        <input type="text" id="edit_documento" class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">WhatsApp</label>
                        <input type="text" id="edit_whatsapp" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-bold text-emerald-600">
                    </div>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Tipo de Cliente</label>
                    <select id="edit_tipo" class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-bold">
                        <option value="NATURAL">Persona Natural</option>
                        <option value="EMPRESA">Empresa / NIT</option>
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Dirección</label>
                    <input type="text" id="edit_direccion" class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm">
                </div>

                <div class="flex gap-2 pt-3">
                    <button type="button" onclick="cerrarModal()" class="w-1/3 bg-slate-100 text-slate-500 font-bold py-3 rounded-xl text-xs">Cancelar</button>
                    <button type="submit" class="w-2/3 bg-blue-600 text-white font-black py-3 rounded-xl text-xs shadow-lg">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let listaClientes = [];

        function normalizarTexto(txt) {
            return txt.toLowerCase().trim().replace(/\s+/g, ' ');
        }

        async function cargarClientes() {
            const q = document.getElementById('buscadorClientes').value.trim();
            try {
                const res = await fetch(`api/gestionar_clientes.php?accion=leer&q=${encodeURIComponent(q)}`);
                const data = await res.json();
                if (data.status === 'ok') {
                    listaClientes = data.clientes;
                    renderizar();
                }
            } catch (err) { console.error(err); }
        }

        function renderizar() {
            const tbody = document.getElementById('bodyClientes');
            document.getElementById('contadorClientes').innerText = `${listaClientes.length} clientes registrados`;

            if (listaClientes.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="p-8 text-center text-slate-400 font-medium">No se encontraron clientes.</td></tr>`;
                return;
            }

            tbody.innerHTML = listaClientes.map(c => `
                <tr class="hover:bg-slate-50 transition-all">
                    <td class="p-4 font-black text-slate-800 uppercase text-xs">${c.nombre}</td>
                    <td class="p-4 text-slate-600 text-xs font-bold">${c.documento}</td>
                    <td class="p-4 text-emerald-600 text-xs font-black"><i class="fa-brands fa-whatsapp mr-1 text-sm"></i> ${c.whatsapp}</td>
                    <td class="p-4 text-slate-500 text-xs">${c.direccion || 'Sin dirección'}</td>
                    <td class="p-4 text-center"><span class="text-[9px] font-black px-2.5 py-1 rounded-full ${c.tipo === 'EMPRESA' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700'}">${c.tipo}</span></td>
                    <td class="p-4 text-center">
                        <div class="flex justify-center gap-2">
                            <button onclick='abrirEditar(${JSON.stringify(c)})' class="text-blue-500 hover:text-blue-700 p-1"><i class="fa-solid fa-pen-to-square"></i></button>
                            <button onclick="eliminarCliente(${c.id})" class="text-rose-400 hover:text-rose-600 p-1"><i class="fa-solid fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function abrirEditar(c) {
            document.getElementById('edit_id').value = c.id;
            document.getElementById('edit_nombre').value = c.nombre;
            document.getElementById('edit_documento').value = c.documento;
            document.getElementById('edit_whatsapp').value = c.whatsapp;
            document.getElementById('edit_tipo').value = c.tipo;
            document.getElementById('edit_direccion').value = c.direccion || '';
            document.getElementById('modalEditarCliente').classList.remove('hidden');
        }

        function cerrarModal() { document.getElementById('modalEditarCliente').classList.add('hidden'); }

        document.getElementById('formEditarCliente').onsubmit = async (e) => {
            e.preventDefault();
            const payload = {
                id: document.getElementById('edit_id').value,
                nombre: normalizarTexto(document.getElementById('edit_nombre').value),
                documento: document.getElementById('edit_documento').value.trim(),
                whatsapp: document.getElementById('edit_whatsapp').value.trim(),
                tipo: document.getElementById('edit_tipo').value,
                direccion: normalizarTexto(document.getElementById('edit_direccion').value)
            };

            const res = await fetch('api/gestionar_clientes.php?accion=editar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.status === 'ok') {
                cerrarModal();
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Cliente actualizado', showConfirmButton: false, timer: 1500 });
                cargarClientes();
            }
        };

        async function eliminarCliente(id) {
            const result = await Swal.fire({ title: '¿Eliminar cliente?', text: "Se borrará permanentemente de la base de datos.", icon: 'warning', showCancelButton: true });
            if (result.isConfirmed) {
                await fetch('api/gestionar_clientes.php?accion=eliminar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });
                cargarClientes();
            }
        }

        window.onload = cargarClientes;
    </script>
</body>
</html>