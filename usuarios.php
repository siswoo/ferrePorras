<?php 
require 'includes/auth.php'; 

if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== 'admin') {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios - Ferretería Pauna</title>
    <link rel="stylesheet" href="assets/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/tailwind.js"></script>
    <script src="assets/sweetalert2.js"></script>
    <script src="assets/qrcode.min.js"></script>
    <script src="assets/xlsx.full.min.js"></script>
</head>
<body class="bg-slate-100 min-h-screen">

    <?php include 'includes/navbar.php'; ?>

    <main class="max-w-5xl mx-auto p-6 grid grid-cols-1 md:grid-cols-12 gap-6">
        
        <!-- FORMULARIO CREAR USUARIO -->
        <div class="md:col-span-5">
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 space-y-4 sticky top-6">
                <div>
                    <span class="bg-blue-100 text-blue-800 text-[10px] font-black px-2.5 py-1 rounded-md uppercase tracking-wider">Panel Administrador</span>
                    <h2 class="text-xl font-black text-slate-800 mt-2">Nuevo Usuario</h2>
                    <p class="text-xs text-slate-400 mt-1">Crea accesos para el equipo de trabajo.</p>
                </div>

                <form id="formUsuario" class="space-y-3">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Nombre de Usuario</label>
                        <input type="text" id="nuevoUsuario" placeholder="Ej: cajero1" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-medium">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Contraseña</label>
                        <input type="password" id="nuevoPassword" placeholder="••••••••" required class="w-full p-3 bg-slate-50 border rounded-xl outline-none text-sm font-medium">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-black py-3.5 rounded-xl transition-all shadow-md text-sm">
                        GUARDAR USUARIO
                    </button>
                </form>
            </div>
        </div>

        <!-- LISTA DE USUARIOS -->
        <div class="md:col-span-7">
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
                <div class="p-5 border-b bg-slate-50 flex justify-between items-center">
                    <h2 class="font-black text-slate-700 uppercase text-sm">Personal del Sistema</h2>
                    <span id="contadorUsuarios" class="text-xs font-bold bg-slate-200 px-3 py-1 rounded-full text-slate-700">0 usuarios</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-400 font-bold border-b">
                        <tr>
                            <th class="p-4">ID</th>
                            <th class="p-4">Usuario</th>
                            <th class="p-4 text-center">Estado</th>
                            <th class="p-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="bodyUsuarios" class="divide-y"></tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        async function cargarUsuarios() {
            try {
                const res = await fetch('api/gestionar_usuarios.php?accion=leer');
                const data = await res.json();

                if (data.status === 'ok') {
                    const tbody = document.getElementById('bodyUsuarios');
                    document.getElementById('contadorUsuarios').innerText = `${data.usuarios.length} usuarios`;

                    tbody.innerHTML = data.usuarios.map(u => {
                        const esActivo = parseInt(u.activo) === 1;
                        return `
                        <tr class="hover:bg-slate-50 transition-colors ${!esActivo ? 'opacity-50 bg-slate-50/50' : ''}">
                            <td class="p-4 font-black text-slate-700">#${u.id}</td>
                            <td class="p-4 font-bold text-slate-800">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-user-circle ${esActivo ? 'text-blue-500' : 'text-slate-400'}"></i>
                                    <span>${u.usuario}</span>
                                    ${u.usuario === 'admin' ? '<span class="bg-amber-100 text-amber-800 text-[9px] px-2 py-0.5 rounded-full font-black">Principal</span>' : ''}
                                </div>
                            </td>
                            <td class="p-4 text-center">
                                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full ${esActivo ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'}">
                                    ${esActivo ? 'Activo' : 'Inactivo'}
                                </span>
                            </td>
                            <td class="p-4 text-center">
                                ${u.usuario !== 'admin' 
                                    ? `<button onclick="cambiarEstadoUsuario(${u.id}, ${esActivo ? 0 : 1}, '${u.usuario}')" 
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all ${esActivo ? 'bg-rose-50 text-rose-600 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-100'}">
                                        <i class="fa-solid ${esActivo ? 'fa-user-slash mr-1' : 'fa-user-check mr-1'}"></i>
                                        ${esActivo ? 'Desactivar' : 'Reactivar'}
                                       </button>` 
                                    : '<span class="text-slate-300 text-xs italic">Protegido</span>'}
                            </td>
                        </tr>
                    `}).join('');
                }
            } catch (err) {
                console.error(err);
            }
        }

        document.getElementById('formUsuario').onsubmit = async (e) => {
            e.preventDefault();
            const usuario = document.getElementById('nuevoUsuario').value.trim();
            const password = document.getElementById('nuevoPassword').value.trim();

            const res = await fetch('api/gestionar_usuarios.php?accion=crear', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ usuario, password })
            });

            const data = await res.json();
            if (data.status === 'ok') {
                e.target.reset();
                Swal.fire({ 
                    toast: true, 
                    position: 'top-end', 
                    icon: 'success', 
                    title: data.reactivado ? 'Usuario reactivado con nueva contraseña' : 'Usuario creado con éxito', 
                    showConfirmButton: false, 
                    timer: 2000 
                });
                cargarUsuarios();
            } else {
                Swal.fire('Error', data.msg, 'error');
            }
        };

        async function cambiarEstadoUsuario(id, nuevoEstado, nombreUsuario) {
            const accionTexto = nuevoEstado === 1 ? 'reactivar' : 'desactivar';
            const confirmacion = await Swal.fire({ 
                title: `¿Deseas ${accionTexto} a "${nombreUsuario}"?`, 
                text: nuevoEstado === 0 ? "El usuario no podrá ingresar, pero su historial de ventas se conservará intacto." : "El usuario podrá volver a ingresar al sistema normalmente.", 
                icon: nuevoEstado === 0 ? 'warning' : 'question', 
                showCancelButton: true,
                confirmButtonText: `Sí, ${accionTexto}`,
                cancelButtonText: 'Cancelar'
            });

            if (confirmacion.isConfirmed) {
                const res = await fetch('api/gestionar_usuarios.php?accion=cambiar_estado', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, activo: nuevoEstado })
                });
                const data = await res.json();
                if (data.status === 'ok') {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: `Usuario ${nuevoEstado === 1 ? 'reactivado' : 'desactivado'}`, showConfirmButton: false, timer: 2000 });
                    cargarUsuarios();
                } else {
                    Swal.fire('Error', data.msg, 'error');
                }
            }
        }

        window.onload = cargarUsuarios;
    </script>
</body>
</html>