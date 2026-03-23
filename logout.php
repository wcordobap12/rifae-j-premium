<?php
// 1. Iniciar el motor de sesiones para poder manipular la sesión actual
session_start();

// 2. Limpiar todas las variables de la sesión ($_SESSION)
$_SESSION = array();

// 3. Destruir la cookie de sesión en el navegador si existe (Opcional pero recomendado)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Destruir la sesión en el servidor
session_destroy();

// 5. Redirigir al usuario (puedes cambiar 'login.php' por 'index.php' según tu estructura)
header("Location: login.php");
exit();
?>