<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'u352770579_rifa');
define('DB_USER', 'u352770579_rifa');
define('DB_PASS', 'Compu1415*');

// 1. Conexión MySQLi (para tus scripts actuales)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) { 
    die("Error de conexión: " . $conn->connect_error); 
}
$conn->set_charset("utf8mb4");

// 2. Conexión PDO (Recomendada para consultas preparadas seguras)
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error de conexión PDO: " . $e->getMessage());
}

/**
 * Nota: Puedes usar $conn para consultas rápidas con mysqli,
 * o usar $pdo para todas tus consultas nuevas para mayor seguridad.
 */
?>