<?php
// db_connect.php
$host = 'mysql-obras.alwaysdata.net';
$dbname = 'obras_db'; // El nombre de tu BD
$user = 'obras'; // Tu usuario de la BD (por defecto en XAMPP es 'root')
$pass = 'cinterobras01'; // Tu contraseña (por defecto en XAMPP es vacía)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    // Establecer el modo de error de PDO a excepción
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // En un entorno real, no mostrarías el error exacto
    die("Error de conexión: " . $e->getMessage());
}
?>