<?php
session_start();

// 1. SEGURIDAD: Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$user_id   = $_SESSION['usuario_id'];
$user_rol  = $_SESSION['rol'];
$user_nom  = $_SESSION['nombre'];

// 2. CONEXIÓN A BASE DE DATOS
$conn = new mysqli("localhost", "u352770579_rifa", "Compu1415*", "u352770579_rifa");
if ($conn->connect_error) { 
    die("Error de conexión: " . $conn->connect_error); 
}
$conn->set_charset("utf8mb4");

// 3. CARGAR CONFIGURACIÓN
$res_conf = $conn->query("SELECT * FROM configuracion WHERE id=1");
$conf = $res_conf->fetch_assoc();
$cifras = (int)($conf['cantidad_cifras'] ?? 3);

// 4. LÓGICA DE FILTROS
$where = "WHERE p.nombre IS NOT NULL";

if ($user_rol !== 'admin') {
    $where .= " AND p.vendedor_id = '$user_id'";
}

$busqueda = "";
if (isset($_GET['buscar']) && !empty($_GET['buscar'])) {
    $busqueda = $conn->real_escape_string($_GET['buscar']);
    $where .= " AND (p.nombre LIKE '%$busqueda%' OR p.telefono LIKE '%$busqueda%')";
}

// 5. CONSULTA
$sql = "SELECT 
            p.nombre, 
            p.telefono, 
            p.pagado, 
            p.vendedor_id,
            u.nombre as nombre_real_vendedor,
            GROUP_CONCAT(p.id ORDER BY p.id ASC SEPARATOR ',') as mis_numeros,
            COUNT(p.id) as cantidad_total
        FROM participantes p 
        LEFT JOIN usuarios u ON p.vendedor_id = u.id 
        $where 
        GROUP BY p.nombre, p.telefono, p.pagado, p.vendedor_id
        ORDER BY MAX(p.id) DESC";

$resultado = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participantes | WM TECHNOLOGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="theme-color" content="#6366f1">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="icon-192.png">
    
    <style>
        :root { 
            --primary: #6366f1; 
            --dark: #0f172a; 
            --bg: #f8fafc; 
            --accent: #4f46e5;
        }
        
        body { background-color: var(--bg); font-family: 'Outfit', sans-serif; min-height: 100vh; overflow-x: hidden; }

        /* Estructura Sidebar Responsive */
        .sidebar { width: 260px; height: 100vh; background: var(--dark); position: fixed; color: white; padding: 25px; z-index: 1000; transition: all 0.3s; left: 0; }
        #page-content-wrapper { margin-left: 260px; width: calc(100% - 260px); min-height: 100vh; display: flex; flex-direction: column; transition: all 0.3s; }
        
        /* Navbars */
        .top-navbar { background: white; padding: 12px 30px; border-bottom: 1px solid #e2e8f0; margin-bottom: 20px; z-index: 900; }
        .user-info-pill { display: flex; align-items: center; gap: 10px; background: #f1f5f9; padding: 5px 15px; border-radius: 50px; border: 1px solid #e2e8f0; }

        /* Links Sidebar */
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 18px; color: #94a3b8; text-decoration: none; border-radius: 14px; margin-bottom: 8px; transition: 0.3s; border: none; background: transparent; width: 100%; text-align: left; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); }

        /* Cards & Tables */
        .card-main { border: none; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.04); background: white; overflow: hidden; }
        .table thead th { background: #f8fafc; text-transform: uppercase; font-size: 0.7rem; letter-spacing: 0.05em; color: #64748b; padding: 18px; border-bottom: 1px solid #f1f5f9; }
        .badge-number { background: #f5f7ff; color: var(--primary); font-weight: 700; padding: 4px 10px; border-radius: 8px; border: 1px solid #e0e7ff; font-size: 0.85rem; }

        /* Buscador */
        .search-container .form-control { border-radius: 12px; border: 2px solid #f1f5f9; padding: 10px 20px; padding-left: 45px; transition: 0.3s; }
        .search-icon { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: #94a3b8; }

        /* Responsive Breakpoints */
        @media (max-width: 992px) {
            .sidebar { left: -260px; }
            .sidebar.active { left: 0; }
            #page-content-wrapper { margin-left: 0; width: 100%; }
            .top-navbar { padding: 12px 15px; }
        }

        @media (max-width: 576px) {
            .search-container { flex-direction: column; }
            .search-container button { width: 100%; }
            .table-responsive { border: 0; }
        }
    </style>
</head>
<body>

<div class="d-flex">
   <div class="sidebar p-3 shadow" id="sidebar">
        <div class="text-center py-4 mb-4 border-bottom border-secondary">
            <h5 class="fw-bold mb-0 text-white">E&J PREMIUM</h5>
            <small class="text-success fw-bold">ADMIN PANEL</small>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link" href="dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
            <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Inicio</a>
            <a class="nav-link active" href="participantes.php"><i class="fas fa-ticket-alt"></i> Gestión Boletas</a>
            <a class="nav-link" href="usuarios.php"><i class="fas fa-user-friends"></i> Vendedores</a>
            <a class="nav-link" href="configuracion.php"><i class="fas fa-tools"></i> Configuración</a>
            <hr class="text-secondary">
            <a class="nav-link text-danger" href="logout.php"><i class="fas fa-power-off"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <div id="page-content-wrapper">
        <nav class="top-navbar d-flex justify-content-between align-items-center sticky-top">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none" id="menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="fw-bold m-0 d-none d-md-block text-dark">Base de Datos</h5>
            </div>
            
            <div class="user-info-pill">
                <div class="text-end d-none d-sm-block">
                    <p class="m-0 fw-bold text-dark small lh-1"><?= htmlspecialchars($user_nom) ?></p>
                    <small class="text-primary text-uppercase fw-800" style="font-size: 9px;"><?= $user_rol ?></small>
                </div>
                <i class="fas fa-user-circle fs-3 text-secondary"></i>
            </div>
        </nav>

        <div class="container-fluid px-3 px-md-4 py-3">
            <div class="row mb-4 align-items-center g-3">
                <div class="col-lg-6">
                    <h3 class="fw-800 text-dark mb-1">Participantes</h3>
                    <p class="text-muted small mb-0">Visualizando <?= $resultado->num_rows ?> registros activos.</p>
                </div>
                <div class="col-lg-6">
                    <form action="" method="GET" class="search-container position-relative d-flex gap-2">
                        <div class="position-relative flex-grow-1">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="buscar" class="form-control" placeholder="Nombre o celular..." value="<?= htmlspecialchars($busqueda) ?>">
                        </div>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-bold">Buscar</button>
                        <?php if(!empty($busqueda)): ?>
                            <a href="participantes.php" class="btn btn-light rounded-3 border"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card card-main border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Participante</th>
                                <th>Números</th>
                                <th class="d-none d-md-table-cell">Responsable</th>
                                <th class="text-center">Estado</th>
                                <th class="text-end pe-4">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($resultado && $resultado->num_rows > 0): ?>
                                <?php while($v = $resultado->fetch_assoc()): 
                                    $pago_ok = (bool)$v['pagado'];
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($v['nombre']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($v['telefono']) ?></div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1" style="max-width: 200px;">
                                            <?php 
                                            $nums_arr = explode(',', $v['mis_numeros']);
                                            foreach($nums_arr as $n): ?>
                                                <span class="badge-number"><?= str_pad($n, $cifras, "0", STR_PAD_LEFT) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <div class="small fw-600 text-secondary">
                                            <?= htmlspecialchars($v['nombre_real_vendedor'] ?? 'Admin') ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill px-2 py-2 <?= $pago_ok ? 'bg-success-subtle text-success':'bg-warning-subtle text-warning'; ?>" style="font-size: 9px; font-weight: 800;">
                                            <i class="fas <?= $pago_ok ? 'fa-check-circle':'fa-clock'; ?>"></i>
                                            <span class="d-none d-sm-inline"><?= $pago_ok ? 'LIQUIDADO':'PENDIENTE'; ?></span>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">
                                            <a href="https://wa.me/57<?= $v['telefono'] ?>?text=Hola%20<?= urlencode($v['nombre']) ?>,%20le%20contacto%20de%20E&J%20Premium." target="_blank" class="btn btn-sm btn-outline-success border-0">
                                                <i class="fab fa-whatsapp fs-5"></i>
                                            </a>
                                            <button class="btn btn-sm btn-outline-primary border-0">
                                                <i class="fas fa-file-invoice fs-5"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <img src="https://cdn-icons-png.flaticon.com/512/6134/6134065.png" style="width: 60px; opacity: 0.2;" class="mb-3">
                                        <p class="text-muted">No hay registros.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <footer class="mt-auto py-3 bg-white border-top text-center">
            <small class="text-muted">© 2026 E&J PREMIUM | **WM TECHNOLOGY**</small>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Lógica para abrir/cerrar menú en móviles
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('sidebar');
    
    if(menuToggle) {
        menuToggle.onclick = function() {
            sidebar.classList.toggle('active');
        };
    }

    // Cerrar menú al hacer clic fuera en móviles
    document.addEventListener('click', function(event) {
        const isClickInside = sidebar.contains(event.target) || menuToggle.contains(event.target);
        if (!isClickInside && sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
</script>
<script>
  // Registro del Service Worker
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('sw.js')
        .then(reg => console.log('PWA lista:', reg.scope))
        .catch(err => console.log('Fallo en PWA:', err));
    });
  }
</script>
</body>
</html>