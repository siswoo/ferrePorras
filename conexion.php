<?php
$host = "localhost";
$db = "ferreteria_pauna";
$user = "root";
$pass = ""; // Ajusta según tu configuración

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>