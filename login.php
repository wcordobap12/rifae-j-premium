<?php
/**
 * LOGIN PROFESIONAL - SISTEMA WM RIFA 2026
 */
session_start();
require 'config.php'; // Asegúrate que aquí exista la variable $pdo

// 1. Si ya está logueado, redirigir
if (isset($_SESSION['usuario_id'])) {
    header("Location: " . ($_SESSION['rol'] === 'lider' ? 'dashboard_lider.php' : 'index.php'));
    exit();
}

$error = "";

// 2. Procesar Login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = trim($_POST['usuario']);
    $password = $_POST['password'];

    if (!empty($usuario) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ? LIMIT 1");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();

        // 3. Verificación de contraseña segura
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['nombre']     = $user['nombre'];
            $_SESSION['rol']        = $user['rol'];
            $_SESSION['last_activity'] = time();
            
            header("Location: " . ($user['rol'] === 'lider' ? 'dashboard_lider.php' : 'index.php'));
            exit();
        } else {
            $error = "Usuario o contraseña inválidos.";
        }
    } else {
        $error = "Por favor, complete todos los campos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Seguro | WM Rifa 2026</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-blue: #0f172a; --accent: #10b981; }
        body { 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #10b981 100%);
            min-height: 100vh; display: flex; align-items: center; justify-content: center; 
            font-family: 'Inter', sans-serif; margin: 0; padding: 20px;
        }
        .login-card { 
            display: flex; width: 100%; max-width: 900px; min-height: 500px; background: rgba(255, 255, 255, 0.95); 
            border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); overflow: hidden; 
        }
        .login-sidebar { 
            width: 40%; background: var(--primary-blue); color: white; padding: 40px; 
            display: flex; flex-direction: column; justify-content: center;
            background-image: radial-gradient(circle at top right, rgba(16, 185, 129, 0.2), transparent);
        }
        .login-form { width: 60%; padding: 60px; display: flex; flex-direction: column; justify-content: center; }
        .form-control { padding: 14px; border-radius: 12px; border: 2px solid #e2e8f0; background-color: #f8fafc; }
        .btn-custom { 
            background: var(--primary-blue); color: white; padding: 14px; border-radius: 12px; 
            font-weight: 600; border: none; transition: 0.3s;
        }
        .btn-custom:hover { background: #1e293b; transform: translateY(-2px); color: white; }

        /* AJUSTES RESPONSIVE */
        @media (max-width: 850px) {
            .login-card { flex-direction: column; max-width: 450px; height: auto; }
            .login-sidebar { width: 100%; padding: 30px; text-align: center; }
            .login-sidebar hr { margin: 15px auto !important; width: 50%; }
            .login-sidebar div { justify-content: center; }
            .login-form { width: 100%; padding: 35px 25px; }
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-sidebar">
        <h2 class="fw-bold">Gestión Premium</h2>
        <p class="text-white-50">Sistema de Control E&J Premium 2026</p>
        <hr class="opacity-25 my-4">
        <div class="d-flex align-items-center">
            <i class="fas fa-shield-halved fa-2x text-success me-3"></i>
            <small class="text-white-50">Acceso restringido para personal autorizado.</small>
        </div>
    </div>

    <div class="login-form">
        <h4 class="fw-bold text-dark mb-1">Bienvenido de nuevo</h4>
        <p class="text-muted small mb-4">Ingrese sus credenciales para acceder al panel.</p>

        <?php if($error): ?>
            <div class="alert alert-danger py-2 small border-0"><i class="fas fa-times-circle me-2"></i><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div class="mb-3">
                <label class="form-label small fw-bold">USUARIO</label>
                <input type="text" name="usuario" class="form-control" required placeholder="Nombre de usuario">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold">CONTRASEÑA</label>
                <input type="password" name="password" class="form-control" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-custom w-100" id="btnSubmit">
                INGRESAR AL PANEL <i class="fas fa-arrow-right ms-2"></i>
            </button>
        </form>
    </div>
</div>

<script>
    document.getElementById('loginForm').addEventListener('submit', function() {
        const btn = document.getElementById('btnSubmit');
        btn.innerHTML = 'VALIDANDO...';
        btn.disabled = true;
    });
</script>
</body>
</html>