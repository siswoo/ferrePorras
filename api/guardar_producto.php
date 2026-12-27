<?php
require 'conexion.php';
session_start();
if(!isset($_SESSION['admin'])) die("No autorizado");

$nombre = $_POST['nombre'];
$precio = $_POST['precio'];

$stmt = $pdo->prepare("INSERT INTO productos (nombre, precio) VALUES (?, ?)");
$stmt->execute([$nombre, $precio]);

echo json_encode(['status' => 'ok', 'producto' => ['id' => $pdo->lastInsertId(), 'nombre' => $nombre, 'precio' => $precio]]);
?>