<?php
session_start();

// 1. SEGURIDAD: Verificar sesión
if (!isset($_SESSION['rol'])) {
    header("Location: login.php");
    exit();
}

// 2. CONEXIÓN A BASE DE DATOS
$conn = new mysqli("localhost", "u352770579_rifa", "Compu1415*", "u352770579_rifa");
if ($conn->connect_error) { 
    die("Error de conexión: " . $conn->connect_error); 
}
$conn->set_charset("utf8mb4");

// Variables de sesión
$user_id = $_SESSION['user_id'] ?? 0;
$user_rol = $_SESSION['rol'] ?? 'vendedor';

// Consultar datos actuales del usuario directamente de la BD
$res_user = $conn->query("SELECT nombre, usuario FROM usuarios WHERE id = $user_id");
$data_user = $res_user->fetch_assoc();
$user_nom = $data_user['nombre'] ?? '';
$user_login = $data_user['usuario'] ?? ''; // El login/nick

// Determinar si el nombre ya fue establecido (para bloquearlo)
$nombre_fijado = (!empty($user_nom) && $user_nom !== 'Nuevo Usuario');

// 3. PROCESAR ACTUALIZACIÓN
$mensaje = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pass1 = $_POST['pass1'];
    $pass2 = $_POST['pass2'];
    
    // Si el nombre NO está fijado, tomamos el del POST. Si ya está fijado, usamos el de la BD.
    $nuevo_nombre = ($nombre_fijado) ? $user_nom : ($_POST['nombre_input'] ?? $user_nom);

    if (!empty($pass1)) {
        if ($pass1 === $pass2) {
            // Actualizar con nueva contraseña
            $stmt = $conn->prepare("UPDATE usuarios SET nombre = ?, password = ? WHERE id = ?");
            $stmt->bind_param("ssi", $nuevo_nombre, $pass1, $user_id);
            if ($stmt->execute()) {
                $mensaje = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Perfil y contraseña actualizados.</div>";
                $user_nom = $nuevo_nombre; // Actualizar variable local
                $nombre_fijado = true; // Se fija tras el primer guardado
            }
        } else {
            $mensaje = "<div class='alert alert-danger shadow-sm'><i class='fas fa-exclamation-triangle me-2'></i> Las contraseñas no coinciden.</div>";
        }
    } else {
        // Actualizar solo nombre (si no estaba fijado)
        $stmt = $conn->prepare("UPDATE usuarios SET nombre = ? WHERE id = ?");
        $stmt->bind_param("si", $nuevo_nombre, $user_id);
        if ($stmt->execute()) {
            $mensaje = "<div class='alert alert-info shadow-sm'><i class='fas fa-info-circle me-2'></i> Nombre actualizado correctamente.</div>";
            $user_nom = $nuevo_nombre;
            $nombre_fijado = true;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de Usuario | WM TECHNOLOGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary-dark: #0f172a; --accent: #10b981; --sidebar-w: 260px; }
        body { background-color: #f1f5f9; font-family: 'Outfit', sans-serif; min-height: 100vh; }
        
        .sidebar { background: var(--primary-dark); width: var(--sidebar-w); height: 100vh; position: fixed; color: white; z-index: 1000; }
        .nav-link { color: #94a3b8; padding: 12px 20px; border-radius: 10px; margin-bottom: 5px; transition: 0.2s; text-decoration: none; display: block; }
        .nav-link:hover, .nav-link.active { background: rgba(16, 185, 129, 0.15); color: var(--accent); }
        
        #main-content { margin-left: var(--sidebar-w); padding: 40px; }
        .profile-card { background: white; border-radius: 25px; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.05); overflow: hidden; }
        .profile-header { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: white; padding: 50px 20px; text-align: center; position: relative; }
        
        .avatar-wrapper { position: relative; width: 110px; height: 110px; margin: 0 auto 15px; }
        .avatar-main { width: 100%; height: 100%; background: var(--accent); border-radius: 35px; display: flex; align-items: center; justify-content: center; font-size: 45px; border: 5px solid rgba(255,255,255,0.1); transform: rotate(-5deg); transition: 0.3s; }
        .profile-card:hover .avatar-main { transform: rotate(0deg) scale(1.05); }
        
        .form-label { font-weight: 700; color: #334155; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { border-radius: 12px; padding: 12px 15px; border: 2px solid #f1f5f9; background-color: #f8fafc; font-size: 0.95rem; }
        .form-control:focus { border-color: var(--accent); background-color: white; box-shadow: none; }
        .form-control[readonly] { background-color: #e2e8f0; color: #64748b; cursor: not-allowed; border-color: #e2e8f0; }
        
        .btn-save { background: var(--primary-dark); color: white; border: none; padding: 14px; border-radius: 15px; font-weight: 800; transition: 0.3s; }
        .btn-save:hover { background: #1e293b; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); color: white; }
        
        @media (max-width: 992px) {
            .sidebar { display: none; }
            #main-content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

<aside class="sidebar p-3 shadow">
    <div class="text-center py-4 mb-4 border-bottom border-secondary">
        <h5 class="fw-bold mb-0 text-white">WM TECHNOLOGY</h5>
        <small class="text-success fw-bold">PANEL DE CONTROL</small>
    </div>
    <nav class="nav flex-column">
        <a class="nav-link" href="dashboard.php"><i class="fas fa-chart-pie me-2"></i> Dashboard</a>
        <a class="nav-link" href="participantes.php"><i class="fas fa-ticket-alt me-2"></i> Boletas</a>
        <hr class="text-secondary opacity-25">
        <a class="nav-link active" href="perfil.php"><i class="fas fa-user-gear me-2"></i> Mi Perfil</a>
        <a class="nav-link text-danger mt-5" href="logout.php"><i class="fas fa-power-off me-2"></i> Salir</a>
    </nav>
</aside>

<main id="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-xl-6">
            
            <?= $mensaje ?>

            <div class="profile-card">
                <div class="profile-header">
                    <div class="avatar-wrapper">
                        <div class="avatar-main shadow-lg">
                            <i class="fas fa-user-shield text-white"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1"><?= htmlspecialchars($user_nom ?: 'Usuario') ?></h3>
                    <span class="badge rounded-pill bg-success px-3 py-2 text-uppercase fw-800" style="font-size: 0.7rem; letter-spacing: 1px;">
                        Acceso: <?= $user_rol ?>
                    </span>
                </div>

                <div class="p-4 p-md-5">
                    <form action="" method="POST" autocomplete="off">
                        
                        <div class="row g-4">
                            <div class="col-12">
                                <label class="form-label">Nombre Completo</label>
                                <div class="input-group">
                                    <input type="text" 
                                           name="nombre_input" 
                                           class="form-control shadow-sm" 
                                           value="<?= htmlspecialchars($user_nom) ?>" 
                                           <?= ($nombre_fijado) ? 'readonly' : 'required placeholder="Ej: Juan Pérez"' ?>>
                                </div>
                                <?php if($nombre_fijado): ?>
                                    <div class="form-text text-muted mt-2">
                                        <i class="fas fa-lock me-1"></i> El nombre está verificado y no puede cambiarse.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-12">
                                <label class="form-label">ID de Usuario (Login)</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($user_login) ?>" readonly>
                            </div>

                            <div class="col-12 mt-5">
                                <h6 class="fw-bold text-dark border-start border-4 border-success ps-3 mb-4">SEGURIDAD Y ACCESO</h6>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Nueva Contraseña</label>
                                <input type="password" name="pass1" class="form-control shadow-sm" placeholder="••••••••">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirmar Contraseña</label>
                                <input type="password" name="pass2" class="form-control shadow-sm" placeholder="••••••••">
                            </div>
                            
                            <div class="col-12 mt-4">
                                <div class="alert bg-light border-0 small text-muted p-3 rounded-4">
                                    <i class="fas fa-shield-halved me-2 text-primary"></i> 
                                    Para mantener tu cuenta segura, usa una combinación de letras y números. Si dejas los campos vacíos, se mantendrá tu contraseña actual.
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-save w-100 shadow-lg mt-3">
                                    <i class="fas fa-cloud-arrow-up me-2"></i> ACTUALIZAR PERFIL
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <footer class="text-center mt-5">
                <p class="text-muted small">
                    <strong>WM TECHNOLOGY Colombia</strong> &copy; 2026<br>
                    <span class="opacity-50">Soporte técnico especializado</span>
                </p>
            </footer>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>