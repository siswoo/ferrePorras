<?php require 'includes/auth.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario - Ferretería Pauna</title>
    <link rel="stylesheet" href="assets/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/tailwind.js"></script>
    <script src="assets/sweetalert2.js"></script>
    <script src="assets/qrcode.min.js"></script>
    <script src="assets/xlsx.full.min.js"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-6xl mx-auto p-6 grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- FORMULARIO -->
        <div class="lg:col-span-4">
            <div class="bg-white p-6 rounded-3xl shadow-sm sticky top-6 border border-slate-200">
                <h2 class="text-xl font-black mb-6 text-slate-700">Nuevo Producto</h2>
                <form id="formNuevoProducto" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Nombre</label>
                        <input type="text" id="nombre" required class="w-full bg-slate-50 border-2 p-3 rounded-xl focus:border-blue-500 outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Tags / Categorías (Sepáralas por comas)</label>
                        <input type="text" id="categoria" placeholder="Ej: pvc, tubería, agua" required class="w-full bg-slate-50 border-2 p-3 rounded-xl focus:border-blue-500 outline-none text-slate-800 font-medium" value="General">
                        <p class="text-[10px] text-slate-400 mt-1">Escribe varias palabras clave separadas por comas.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Precio ($)</label>
                        <input type="number" id="precio" required class="w-full bg-slate-50 border-2 p-3 rounded-xl focus:border-blue-500 outline-none font-bold text-blue-600">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white font-black py-4 rounded-xl hover:bg-blue-700 transition-all shadow-md">GUARDAR PRODUCTO</button>
                </form>
            </div>
        </div>

        <!-- TABLA CON PAGINACIÓN -->
        <div class="lg:col-span-8">
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
                <div class="p-6 border-b flex justify-between items-center bg-slate-50 flex-wrap gap-4">
                    <h2 class="font-black text-slate-700">Inventario Actual</h2>
                    <input type="text" id="busqueda" onkeyup="paginaActual=1; render()" placeholder="Buscar por nombre o tag..." class="px-4 py-2 border rounded-xl outline-none text-sm w-72">
                </div>
                
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-[10px] uppercase text-slate-400 font-bold border-b">
                        <tr><th class="p-4">Producto</th><th class="p-4">Tags / Categorías</th><th class="p-4 text-right">Precio</th><th class="p-4 text-center">Acciones</th></tr>
                    </thead>
                    <tbody id="tablaBody" class="divide-y"></tbody>
                </table>

                <!-- CONTROLES DE PAGINACIÓN -->
                <div class="p-5 bg-slate-50 border-t flex flex-wrap justify-between items-center gap-4">
                    <span id="infoPaginacion" class="text-xs font-bold text-slate-500">Mostrando 0 de 0 productos</span>
                    <div id="controlesPaginacion" class="flex gap-1"></div>
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL EDITAR -->
    <div id="modalEditar" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white w-full max-w-sm p-6 rounded-3xl shadow-2xl space-y-4">
            <h3 class="font-bold text-lg text-slate-800">Editar Producto</h3>
            <input type="hidden" id="edit-id">
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Nombre</label>
                <input type="text" id="edit-nombre" class="w-full p-3 border rounded-xl outline-none font-medium">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Tags (separados por comas)</label>
                <input type="text" id="edit-categoria" class="w-full p-3 border rounded-xl outline-none font-medium">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Precio ($)</label>
                <input type="number" id="edit-precio" class="w-full p-3 border rounded-xl outline-none font-bold text-blue-600">
            </div>
            <div class="flex gap-2 pt-2">
                <button onclick="document.getElementById('modalEditar').classList.add('hidden')" class="w-1/2 bg-slate-200 py-3 rounded-xl font-bold">Cancelar</button>
                <button onclick="guardarEdicion()" class="w-1/2 bg-blue-600 text-white py-3 rounded-xl font-bold shadow-md">Guardar</button>
            </div>
        </div>
    </div>

    <script>
        let productos = [];
        let paginaActual = 1;
        const limitePorPagina = 10;

        function formatearMoneda(v) {
            return '$ ' + parseInt(v).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        async function cargar() {
            const res = await fetch('api/gestionar_productos.php?accion=leer');
            productos = await res.json();
            render();
        }

        function render() {
            const filtro = document.getElementById('busqueda').value.toLowerCase();
            const body = document.getElementById('tablaBody');
            
            const filtrados = productos.filter(p => p.nombre.toLowerCase().includes(filtro) || p.categoria.toLowerCase().includes(filtro));

            if(filtrados.length === 0) {
                body.innerHTML = `<tr><td colspan="4" class="p-6 text-center text-slate-400">No hay productos registrados.</td></tr>`;
                document.getElementById('infoPaginacion').innerText = "Mostrando 0 de 0 productos";
                document.getElementById('controlesPaginacion').innerHTML = "";
                return;
            }

            const totalPaginas = Math.ceil(filtrados.length / limitePorPagina);
            if (paginaActual > totalPaginas) paginaActual = totalPaginas || 1;

            const inicio = (paginaActual - 1) * limitePorPagina;
            const fin = Math.min(inicio + limitePorPagina, filtrados.length);
            const itemsAMostrar = filtrados.slice(inicio, fin);

            body.innerHTML = itemsAMostrar.map(p => {
                const tagsHtml = p.categoria.split(',').map(tag => `<span class="bg-slate-100 text-slate-600 font-bold text-[9px] px-2 py-0.5 rounded-md uppercase mr-1 inline-block mt-0.5">${tag.trim()}</span>`).join('');

                return `
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="p-4 font-bold text-slate-700">${p.nombre}</td>
                        <td class="p-4">${tagsHtml}</td>
                        <td class="p-4 text-right font-bold text-blue-600">${formatearMoneda(p.precio)}</td>
                        <td class="p-4 text-center">
                            <button onclick="abrirEditar(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', '${p.categoria.replace(/'/g, "\\'")}', ${p.precio})" class="text-blue-500 mx-2 hover:text-blue-700" title="Editar"><i class="fa fa-edit"></i></button>
                            <button onclick="eliminar(${p.id})" class="text-red-500 mx-2 hover:text-red-700" title="Eliminar"><i class="fa fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }).join('');

            document.getElementById('infoPaginacion').innerText = `Mostrando ${inicio + 1}-${fin} de ${filtrados.length} productos`;
            renderizarPaginacion(totalPaginas);
        }

        function renderizarPaginacion(totalPaginas) {
            const cont = document.getElementById('controlesPaginacion');
            cont.innerHTML = "";
            if (totalPaginas <= 1) return;

            const btnPrev = document.createElement('button');
            btnPrev.className = `px-3 py-1.5 rounded-lg font-bold text-xs ${paginaActual === 1 ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-slate-200 text-slate-700 hover:bg-slate-300'}`;
            btnPrev.innerHTML = '<i class="fa-solid fa-chevron-left"></i>';
            if (paginaActual !== 1) btnPrev.onclick = () => { paginaActual--; render(); };
            cont.appendChild(btnPrev);

            for (let i = 1; i <= totalPaginas; i++) {
                const btnPag = document.createElement('button');
                btnPag.className = `px-3 py-1.5 rounded-lg font-bold text-xs transition-all ${paginaActual === i ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-200 text-slate-700 hover:bg-slate-300'}`;
                btnPag.innerText = i;
                btnPag.onclick = () => { paginaActual = i; render(); };
                cont.appendChild(btnPag);
            }

            const btnNext = document.createElement('button');
            btnNext.className = `px-3 py-1.5 rounded-lg font-bold text-xs ${paginaActual === totalPaginas ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-slate-200 text-slate-700 hover:bg-slate-300'}`;
            btnNext.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
            if (paginaActual !== totalPaginas) btnNext.onclick = () => { paginaActual++; render(); };
            cont.appendChild(btnNext);
        }

        // --- FUNCIÓN PARA LIMPIAR TEXTO ---
        function normalizarTexto(txt) {
            return txt.toLowerCase()               // Todo a minúsculas
                      .trim()                      // Quita espacios extremos
                      .replace(/\s+/g, ' ');       // Convierte espacios múltiples en uno solo
        }

        document.getElementById('formNuevoProducto').onsubmit = async (e) => {
            e.preventDefault();
            
            const nombreInput = document.getElementById('nombre');
            const categoriaInput = document.getElementById('categoria');
            const precioInput = document.getElementById('precio');

            // Normalización (Minúsculas, Trim y Espacios dobles)
            const nombreLimpio = nombreInput.value.toLowerCase().trim().replace(/\s+/g, ' ');
            const categoriaLimpia = categoriaInput.value.toLowerCase().trim().replace(/\s+/g, ' ');
            const precioValue = precioInput.value;

            if(!nombreLimpio || !precioValue) {
                Swal.fire('Atención', 'Nombre y Precio son obligatorios', 'warning');
                return;
            }

            try {
                await fetch('api/gestionar_productos.php?accion=guardar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        nombre: nombreLimpio, 
                        categoria: categoriaLimpia,
                        precio: precioValue 
                    })
                });

                // --- LÓGICA DE VELOCIDAD SOLICITADA ---
                
                // 1. Limpiamos solo Nombre y Precio
                nombreInput.value = '';
                precioInput.value = '';

                // 2. Mantenemos la categoría (no la borramos)
                // categoriaInput.value se queda tal cual estaba para el siguiente producto.

                // 3. Devolvemos el foco al nombre para seguir escribiendo de inmediato
                nombreInput.focus();

                Swal.fire({ 
                    toast: true, 
                    position: 'top-end', 
                    icon: 'success', 
                    title: 'Producto guardado', 
                    showConfirmButton: false, 
                    timer: 1000 
                });

                cargar(); // Refrescar la tabla
            } catch (err) {
                console.error(err);
            }
        };

        async function eliminar(id) {
            const res = await Swal.fire({ title: '¿Borrar producto?', icon: 'warning', showCancelButton: true });
            if (res.isConfirmed) {
                await fetch('api/gestionar_productos.php?accion=eliminar', { 
                    method: 'POST', 
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id }) 
                });
                cargar();
            }
        }

        function abrirEditar(id, nombre, categoria, precio) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-nombre').value = nombre;
            document.getElementById('edit-categoria').value = categoria;
            document.getElementById('edit-precio').value = precio;
            document.getElementById('modalEditar').classList.remove('hidden');
        }

        async function guardarEdicion() {
            const nombreLimpio = normalizarTexto(document.getElementById('edit-nombre').value);
            const categoriaLimpia = normalizarTexto(document.getElementById('edit-categoria').value);
            
            await fetch('api/gestionar_productos.php?accion=editar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    id: document.getElementById('edit-id').value, 
                    nombre: nombreLimpio, 
                    categoria: categoriaLimpia,
                    precio: document.getElementById('edit-precio').value 
                })
            });
            
            document.getElementById('modalEditar').classList.add('hidden');
            Swal.fire({ icon: 'success', title: 'Actualizado', timer: 1500 });
            cargar();
        }

        window.onload = cargar;
    </script>
</body>
</html>