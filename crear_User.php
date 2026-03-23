<?php
// Configuración de conexión
$host = 'localhost';
$db   = 'u352770579_rifa';
$user = 'u352770579_rifa';
$pass_db = 'Compu1415*';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass_db, $options);

    // Contraseña segura (admin123)
    $password_segura = password_hash('admin123', PASSWORD_DEFAULT);

    // Usamos INSERT IGNORE para no generar error si el usuario ya existe
    $sql = "INSERT IGNORE INTO usuarios (nombre, usuario, password, rol) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);

    // 1. Insertar Administrador Central
    $stmt->execute(['Administrador Central', 'admin', $password_segura, 'admin']);

    // 2. Insertar Líder de prueba
    // Importante: Asegúrate de haber ejecutado el ALTER TABLE para que 'lider' sea válido
    $stmt->execute(['Juan Líder', 'lider1', $password_segura, 'lider']);

    echo "✅ Usuarios procesados con éxito en J&E PREMIUM.";

} catch (\PDOException $e) {
    echo "❌ Error al crear usuarios: " . $e->getMessage();
}
?>