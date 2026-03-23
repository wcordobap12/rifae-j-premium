<?php
// 1. INICIALIZACIÓN Y SEGURIDAD
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.php?error=acceso_denegado");
    exit();
}

// Obtenemos los datos de la sesión
$nombre_real_sesion = $_SESSION['nombre'] ?? 'Administrador';
$usuario_logueado   = $_SESSION['usuario'] ?? 'admin';

// 2. CONEXIÓN A BASE DE DATOS
$conn = new mysqli("localhost", "u352770579_rifa", "Compu1415*", "u352770579_rifa");
if ($conn->connect_error) { 
    die("Error de conexión: " . $conn->connect_error); 
}
$conn->set_charset("utf8mb4");

// 3. LÓGICA DE PROCESAMIENTO
if (isset($_GET['eliminar'])) {
    $id_del = (int)$_GET['eliminar'];
    if ($id_del != ($_SESSION['usuario_id'] ?? 0)) { 
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $id_del);
        $stmt->execute();
        $stmt->close();
        header("Location: usuarios.php?msg=eliminado");
        exit();
    }
}

if (isset($_POST['registrar_usuario'])) {
    $nombre_real = $_POST['nombre_completo'];
    $user = $_POST['nuevo_usuario'];
    $pass = password_hash($_POST['nueva_pass'], PASSWORD_BCRYPT);
    $rol  = $_POST['nuevo_rol'];

    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, usuario, password, rol) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nombre_real, $user, $pass, $rol);
    
    if ($stmt->execute()) {
        header("Location: usuarios.php?msg=creado");
    } else {
        $error = "Error: El usuario ya existe.";
    }
    $stmt->close();
}

$res_usuarios = $conn->query("SELECT id, nombre, usuario, rol FROM usuarios ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios | WM TECHNOLOGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #6366f1; --dark: #0f172a; --bg: #f8fafc; --sidebar-w: 260px; }
        body { background-color: var(--bg); font-family: 'Outfit', sans-serif; min-height: 100vh; margin: 0; }
        
        /* Sidebar mejorado */
        .sidebar { width: var(--sidebar-w); height: 100vh; background: var(--dark); position: fixed; color: white; padding: 20px; z-index: 1050; transition: all 0.3s ease; left: 0; }
        #page-content-wrapper { margin-left: var(--sidebar-w); width: calc(100% - var(--sidebar-w)); transition: all 0.3s ease; display: flex; flex-direction: column; min-height: 100vh; }
        
        /* Links del Sidebar */
        .nav-link { color: #94a3b8; padding: 12px 15px; border-radius: 10px; margin-bottom: 5px; transition: 0.3s; display: flex; align-items: center; gap: 10px; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; }

        /* Header Superior */
        .top-header { background: white; padding: 15px 30px; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 1000; }
        .user-pill { background: #f1f5f9; padding: 5px 15px; border-radius: 50px; display: flex; align-items: center; gap: 10px; }

        .card-custom { border: none; border-radius: 20px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); background: white; }
        
        /* Footer */
        footer { background: white; border-top: 1px solid #e2e8f0; padding: 20px 0; margin-top: auto; }

        /* Mobile Adjustments */
        @media (max-width: 992px) {
            .sidebar { left: calc(-1 * var(--sidebar-w)); }
            .sidebar.active { left: 0; }
            #page-content-wrapper { margin-left: 0; width: 100%; }
            .top-header { padding: 15px; }
        }

        /* Overlay para cerrar sidebar en móvil */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1040; }
        .sidebar-overlay.active { display: block; }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<div class="d-flex">
    <div class="sidebar shadow" id="sidebar">
        <div class="text-center py-4 mb-4 border-bottom border-secondary">
            <h5 class="fw-bold mb-0 text-white text-nowrap">E&J PREMIUM</h5>
            <small class="text-success fw-bold">ADMIN PANEL</small>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link" href="dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
            <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Inicio</a>
            <a class="nav-link" href="participantes.php"><i class="fas fa-ticket-alt"></i> Gestión Boletas</a>
            <a class="nav-link active" href="usuarios.php"><i class="fas fa-user-friends"></i> Vendedores</a>
            <a class="nav-link" href="configuracion.php"><i class="fas fa-tools"></i> Configuración</a>
            <hr class="text-secondary w-100">
            <a class="nav-link text-danger" href="logout.php"><i class="fas fa-power-off"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <div id="page-content-wrapper">
        <header class="top-header d-flex justify-content-between align-items-center">
            <button class="btn btn-light d-lg-none shadow-sm border" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="ms-auto d-flex align-items-center">
                <div class="text-end me-3 d-none d-sm-block">
                    <div class="fw-bold text-dark lh-1 small"><?= htmlspecialchars($nombre_real_sesion) ?></div>
                    <small class="text-muted" style="font-size: 0.7rem;">@<?= htmlspecialchars($usuario_logueado) ?></small>
                </div>
                <div class="user-pill shadow-sm">
                    <i class="fas fa-user-shield text-primary"></i>
                    <span class="small fw-bold text-uppercase d-none d-md-inline">Admin</span>
                </div>
            </div>
        </header>

        <div class="container-fluid p-3 p-md-4">
            <div class="row mb-4">
                <div class="col-12 text-center text-md-start">
                    <h2 class="fw-bold m-0">Gestión de Personal</h2>
                    <p class="text-secondary small">Panel de control de acceso WM TECHNOLOGY</p>
                </div>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-12 col-lg-4">
                    <div class="card card-custom p-4 shadow-sm border-top border-primary border-4">
                        <h5 class="fw-bold mb-4"><i class="fas fa-user-plus me-2 text-primary"></i>Registrar</h5>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="small fw-bold text-secondary mb-1">Nombre Completo</label>
                                <input type="text" name="nombre_completo" class="form-control form-control-sm" placeholder="Nombre real" required>
                            </div>
                            <div class="mb-3">
                                <label class="small fw-bold text-secondary mb-1">Usuario de Acceso</label>
                                <input type="text" name="nuevo_usuario" class="form-control form-control-sm" placeholder="Nickname" required>
                            </div>
                            <div class="mb-3">
                                <label class="small fw-bold text-secondary mb-1">Contraseña</label>
                                <input type="password" name="nueva_pass" class="form-control form-control-sm" placeholder="********" required>
                            </div>
                            <div class="mb-4">
                                <label class="small fw-bold text-secondary mb-1">Rol</label>
                                <select name="nuevo_rol" class="form-select form-select-sm">
                                    <option value="vendedor">Vendedor</option>
                                    <option value="admin">Administrador</option>
                                </select>
                            </div>
                            <button type="submit" name="registrar_usuario" class="btn btn-primary w-100 py-2 fw-bold">CREAR CUENTA</button>
                        </form>
                    </div>
                </div>

                <div class="col-12 col-lg-8">
                    <div class="card card-custom overflow-hidden shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr class="small text-muted">
                                        <th class="ps-4">PERSONAL</th>
                                        <th class="d-none d-md-table-cell">USUARIO</th>
                                        <th>ROL</th>
                                        <th class="text-end pe-4">ACCIÓN</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($u = $res_usuarios->fetch_assoc()): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary text-white rounded-circle d-none d-sm-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                                    <?= substr($u['nombre'], 0, 1) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold small"><?= htmlspecialchars($u['nombre']) ?></div>
                                                    <div class="d-md-none text-muted small" style="font-size: 0.7rem;">@<?= htmlspecialchars($u['usuario']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="d-none d-md-table-cell"><span class="text-secondary small">@<?= htmlspecialchars($u['usuario']) ?></span></td>
                                        <td>
                                            <span class="badge rounded-pill px-3 py-1 <?= ($u['rol'] == 'admin') ? 'bg-info-subtle text-info border border-info' : 'bg-light text-dark border' ?>" style="font-size: 0.65rem;">
                                                <?= strtoupper($u['rol']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <?php if($u['usuario'] !== $usuario_logueado): ?>
                                                <a href="usuarios.php?eliminar=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('¿Eliminar?')">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary small" style="font-size: 0.6rem;">TÚ</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <footer>
            <div class="container-fluid px-4">
                <div class="row align-items-center justify-content-between flex-column flex-sm-row gap-2">
                    <div class="col-auto text-center">
                        <div class="small m-0 text-muted">
                            <strong>WM TECHNOLOGY</strong> &copy; 2026
                        </div>
                    </div>
                    <div class="col-auto">
                        <div class="small text-muted d-flex gap-3 justify-content-center">
                            <span>Soporte</span>
                            <span>v1.2.5</span>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</div>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
        document.getElementById('overlay').classList.toggle('active');
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>