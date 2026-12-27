<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $precio = $_POST['precio'] ?? 0;

    if ($nombre != '' && $precio > 0) {
        $archivo = 'productos.json';
        $productos = file_exists($archivo) ? json_decode(file_get_contents($archivo), true) : [];
        
        $productos[] = [
            'nombre' => htmlspecialchars($nombre),
            'precio' => (int)$precio,
            'fecha' => date('Y-m-d H:i:s')
        ];
        
        file_put_contents($archivo, json_encode($productos));
        echo json_encode(['status' => 'ok']);
        exit;
    }
}
echo json_encode(['status' => 'error']);