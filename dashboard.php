<?php
session_start();

// 1. SEGURIDAD Y SESIÓN
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$user_nom = $_SESSION['usuario'] ?? 'Administrador';
$user_rol = $_SESSION['rol'] ?? 'admin';

// 2. CONEXIÓN A BASE DE DATOS
$conn = new mysqli("localhost", "u352770579_rifa", "Compu1415*", "u352770579_rifa");
if ($conn->connect_error) { 
    die("Error de conexión: " . $conn->connect_error); 
}
$conn->set_charset("utf8mb4");

// 3. CARGAR CONFIGURACIÓN
$res_conf = $conn->query("SELECT * FROM configuracion WHERE id=1");
$conf = $res_conf->fetch_assoc();

$valor_boleta = (float)($conf['valor_boleto'] ?? 0); 
$cifras = (int)($conf['cantidad_cifras'] ?? 3);
$total_numeros = pow(10, $cifras);

// 4. ESTADÍSTICAS GLOBALES
$vendidos = $conn->query("SELECT COUNT(DISTINCT nombre, telefono) as t FROM participantes WHERE nombre IS NOT NULL")->fetch_assoc()['t'] ?? 0;
$pagados = $conn->query("SELECT COUNT(DISTINCT nombre, telefono) as t FROM participantes WHERE nombre IS NOT NULL AND pagado = 1")->fetch_assoc()['t'] ?? 0;
$pendientes = $vendidos - $pagados;
$recaudo_real = $pagados * $valor_boleta;

$ocupados_totales = $conn->query("SELECT COUNT(*) as t FROM participantes WHERE nombre IS NOT NULL")->fetch_assoc()['t'] ?? 0;
$porcentaje_progreso = ($total_numeros > 0) ? ($ocupados_totales / $total_numeros) * 100 : 0;

// 5. DATOS PARA EL GRÁFICO
$sql_grafico = "SELECT u.nombre as vendedor, COUNT(DISTINCT p.nombre, p.telefono) as cantidad 
                FROM participantes p 
                INNER JOIN usuarios u ON p.vendedor_id = u.id 
                WHERE p.nombre IS NOT NULL 
                GROUP BY u.id 
                ORDER BY cantidad DESC LIMIT 5";
$res_grafico = $conn->query($sql_grafico);
$datosVentas = $res_grafico ? $res_grafico->fetch_all(MYSQLI_ASSOC) : [];

// 6. ÚLTIMOS MOVIMIENTOS
$sql_ultimos = "SELECT nombre, pagado, GROUP_CONCAT(id) as numeros_cliente 
                FROM participantes 
                WHERE nombre IS NOT NULL 
                GROUP BY nombre, telefono 
                ORDER BY MAX(id) DESC LIMIT 5";
$ultimos = $conn->query($sql_ultimos)->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | <?= htmlspecialchars($conf['titulo_rifa']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --primary-dark: #0f172a; --accent: #10b981; --sidebar-w: 260px; }
        body { background-color: #f1f5f9; font-family: 'Outfit', sans-serif; overflow-x: hidden; }
        
        /* Sidebar Responsive */
        .sidebar { background: var(--primary-dark); width: var(--sidebar-w); height: 100vh; position: fixed; color: white; z-index: 1100; transition: all 0.3s; left: 0; }
        .nav-link { color: #94a3b8; padding: 12px 20px; border-radius: 10px; margin-bottom: 5px; transition: 0.2s; text-decoration: none; display: block; }
        .nav-link:hover, .nav-link.active { background: rgba(16, 185, 129, 0.15); color: var(--accent); }
        
        .top-header { margin-left: var(--sidebar-w); background: white; padding: 15px 30px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 900; transition: all 0.3s; }
        #main-content { margin-left: var(--sidebar-w); padding: 30px; transition: all 0.3s; }
        
        .stat-card { border: none; border-radius: 15px; transition: 0.3s; background: white; border-bottom: 4px solid #e2e8f0; height: 100%; }
        .bg-success-soft { background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
        .status-dot { height: 8px; width: 8px; background-color: #10b981; border-radius: 50%; display: inline-block; margin-right: 5px; }

        /* Ajustes Móviles */
        @media (max-width: 992px) {
            .sidebar { left: -100%; }
            .sidebar.active { left: 0; }
            .top-header, #main-content { margin-left: 0; }
            .overlay { display: none; position: fixed; width: 100vw; height: 100vh; background: rgba(0,0,0,0.5); z-index: 1050; }
            .overlay.show { display: block; }
        }
        
        @media (max-width: 576px) {
            #main-content { padding: 15px; }
            .top-header { padding: 10px 15px; }
            h2 { font-size: 1.5rem; }
        }
    </style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<div class="sidebar p-3 shadow" id="sidebar">
    <div class="text-center py-4 mb-4 border-bottom border-secondary">
        <h5 class="fw-bold mb-0 text-white">E&J PREMIUM</h5>
        <small class="text-success fw-bold">ADMIN PANEL</small>
    </div>
    <nav class="nav flex-column">
        <a class="nav-link active" href="dashboard.php"><i class="fas fa-th-large me-2"></i> Dashboard</a>
        <a class="nav-link" href="index.php"><i class="fas fa-home me-2"></i> Inicio Público</a>
        <a class="nav-link" href="participantes.php"><i class="fas fa-ticket-alt me-2"></i> Gestión Boletas</a>
        <a class="nav-link" href="usuarios.php"><i class="fas fa-user-friends me-2"></i> Vendedores</a>
        <a class="nav-link" href="admin_config.php"><i class="fas fa-tools me-2"></i> Configuración</a>
        <hr class="text-secondary">
        <a class="nav-link text-danger" href="logout.php"><i class="fas fa-power-off me-2"></i> Cerrar Sesión</a>
    </nav>
</div>

<header class="top-header shadow-sm">
    <div class="d-flex align-items-center">
        <button class="btn btn-light d-lg-none me-3" id="btnToggle">
            <i class="fas fa-bars"></i>
        </button>
        <div class="date-info d-none d-sm-block">
            <span class="text-muted small fw-bold"><i class="far fa-calendar-alt me-2 text-accent"></i> <?= date('d M, Y') ?></span>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="text-end d-none d-sm-block">
            <div class="fw-bold text-dark small mb-0"><?= htmlspecialchars($user_nom) ?></div>
            <div style="font-size: 0.7rem;" class="text-success fw-bold text-uppercase"><?= $user_rol ?></div>
        </div>
        <div class="avatar-circle" style="width: 40px; height: 40px; background: #f1f5f9; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid #e2e8f0;">
            <i class="fas fa-user-shield"></i>
        </div>
    </div>
</header>

<main id="main-content">
    <div class="row mb-4 align-items-center">
        <div class="col-12 col-sm-8 mb-3 mb-sm-0">
            <h2 class="fw-bold text-dark mb-0"><?= htmlspecialchars($conf['titulo_rifa'] ?? 'Rifa Principal') ?></h2>
            <p class="text-muted mb-0 small"><i class="fas fa-award text-warning me-1"></i> <?= htmlspecialchars($conf['premio_principal'] ?? 'Premio no configurado') ?></p>
        </div>
        <div class="col-12 col-sm-4 text-sm-end">
            <button class="btn btn-dark rounded-pill px-4 shadow-sm w-100 w-sm-auto" onclick="window.print()">
                <i class="fas fa-download me-2"></i> PDF
            </button>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card p-4">
                <div class="text-muted small fw-bold mb-1">RECAUDO TOTAL</div>
                <h3 class="fw-bold text-success mb-0">$<?= number_format($recaudo_real, 0, ',', '.') ?></h3>
                <small class="text-muted">Boletas pagadas</small>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card p-4">
                <div class="text-muted small fw-bold mb-1">BOLETAS VENDIDAS</div>
                <h3 class="fw-bold mb-0 text-dark"><?= $vendidos ?></h3>
                <small class="text-muted">Clientes registrados</small>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card p-4">
                <div class="text-muted small fw-bold mb-1">POR COBRAR</div>
                <h3 class="fw-bold text-danger mb-0"><?= $pendientes ?></h3>
                <small class="text-muted">Boletas pendientes</small>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="stat-card p-4">
                <div class="text-muted small fw-bold mb-1">% NÚMEROS VENDIDOS</div>
                <h3 class="fw-bold text-primary mb-0"><?= number_format($porcentaje_progreso, 1) ?>%</h3>
                <div class="progress mt-2" style="height: 6px;">
                    <div class="progress-bar bg-primary" style="width: <?= $porcentaje_progreso ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <div class="stat-card p-4">
                <h6 class="fw-bold mb-4 text-dark"><i class="fas fa-chart-line me-2 text-success"></i>Rendimiento por Vendedor</h6>
                <div style="height: 300px; position: relative;">
                    <canvas id="chartVentas"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-xl-5">
            <div class="stat-card overflow-hidden">
                <div class="p-4 border-bottom bg-light">
                    <h6 class="fw-bold mb-0 small text-uppercase">Últimos Registros</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr style="font-size: 0.75rem;">
                                <th class="ps-4">CLIENTE</th>
                                <th>NÚMEROS</th>
                                <th class="text-center">ESTADO</th>
                            </tr>
                        </thead>
                        <tbody style="font-size: 0.85rem;">
                            <?php if(empty($ultimos)): ?>
                                <tr><td colspan="3" class="text-center py-4 text-muted">No hay registros aún</td></tr>
                            <?php else: foreach ($ultimos as $u): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-dark"><?= htmlspecialchars($u['nombre']) ?></td>
                                <td>
                                    <?php 
                                        $nums = explode(',', $u['numeros_cliente']);
                                        foreach(array_slice($nums, 0, 2) as $n) {
                                            echo '<span class="badge bg-primary me-1" style="font-size: 0.65rem;">#'.str_pad($n, $cifras, "0", STR_PAD_LEFT).'</span>';
                                        }
                                        if(count($nums) > 2) echo '<span class="text-muted small">...</span>';
                                    ?>
                                </td>
                                <td class="text-center">
                                    <span class="<?= $u['pagado'] ? 'bg-success-soft' : 'text-danger fw-bold border border-danger px-2 rounded-pill' ?>" style="font-size: 0.65rem;">
                                        <?= $u['pagado'] ? 'PAGADO' : 'PENDIENTE' ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="p-3 text-center border-top">
                    <a href="participantes.php" class="text-accent text-decoration-none small fw-bold">Ver todos los movimientos <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>

    <footer class="mt-5 pb-4">
        <div class="d-flex justify-content-between align-items-center flex-column flex-sm-row border-top pt-4 text-center text-sm-start">
            <div class="small text-muted mb-2 mb-sm-0">
                &copy; 2026 <strong>WM TECHNOLOGY Colombia</strong>.
            </div>
            <div class="d-flex align-items-center">
                <span class="status-dot"></span>
                <span class="small text-muted fw-bold">SERVIDOR ACTIVO - V.3.2.5</span>
            </div>
        </div>
    </footer>
</main>

<script>
    // Lógica Responsive para Sidebar
    const btnToggle = document.getElementById('btnToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');

    btnToggle.onclick = () => {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('show');
    };

    overlay.onclick = () => {
        sidebar.classList.remove('active');
        overlay.classList.remove('show');
    };

    // Gráfico Chart.js
    const ctx = document.getElementById('chartVentas').getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, '#10b981');
    gradient.addColorStop(1, '#34d399');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($datosVentas, 'vendedor')) ?>,
            datasets: [{
                label: 'Boletas Vendidas',
                data: <?= json_encode(array_column($datosVentas, 'cantidad')) ?>,
                backgroundColor: gradient,
                borderRadius: 8,
                barThickness: 'flex',
                maxBarThickness: 40
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { 
                y: { beginAtZero: true, ticks: { font: { size: 10 } } },
                x: { ticks: { font: { size: 10, weight: '600' } } }
            }
        }
    });
</script>
</body>
</html>