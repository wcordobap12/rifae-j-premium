<?php
session_start();

// 1. SEGURIDAD: Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Variables de sesión
$user_id   = $_SESSION['usuario_id'];
$user_rol  = $_SESSION['rol'] ?? 'vendedor';
$user_nom  = $_SESSION['nombre'] ?? 'Usuario';

// 2. CONEXIÓN A BD
$conn = new mysqli("localhost", "u352770579_rifa", "Compu1415*", "u352770579_rifa");
if ($conn->connect_error) { 
    die("Error de conexión: " . $conn->connect_error); 
}
$conn->set_charset("utf8mb4");

// 3. PROCESAR: CAMBIAR ESTADO DE PAGO
if(isset($_POST['cambiar_pago_combo'])) {
    $nombre_ref = $_POST['nombre_ref'];
    $tel_ref = $_POST['tel_ref'];
    $nuevo_est = (int)$_POST['nuevo_estado'];
    
    $stmt = $conn->prepare("UPDATE participantes SET pagado = ? WHERE nombre = ? AND telefono = ?");
    $stmt->bind_param("iss", $nuevo_est, $nombre_ref, $tel_ref);
    $stmt->execute();
    $stmt->close();
    
    header("Location: index.php?msg=pago_actualizado"); 
    exit();
}

// 4. PROCESAR: REGISTRAR NUEVA VENTA
if(isset($_POST['registrar_compra'])) {
    if (!empty($_POST['indices'])) {
        $nombre = $_POST['nombre'];
        $telefono = $_POST['telefono'];
        $ids = explode(',', $_POST['indices']);
        $vendedor_id_actual = $_SESSION['usuario_id']; 

        $stmt = $conn->prepare("UPDATE participantes SET nombre=?, telefono=?, pagado=0, vendedor_id=? WHERE id=? AND nombre IS NULL");

        foreach($ids as $id_n) {
            $id_n = (int)$id_n;
            $stmt->bind_param("ssii", $nombre, $telefono, $vendedor_id_actual, $id_n);
            $stmt->execute();
        }
        $stmt->close();

        // Al ser venta nueva, el estado de pago siempre es 0 (Pendiente)
        header("Location: index.php?msg=exito&dl_nom=".urlencode($nombre)."&dl_tel=".urlencode($telefono)."&dl_nums=".urlencode($_POST['indices'])."&dl_est=0"); 
        exit();
    }
}

// 5. CARGAR CONFIGURACIÓN Y ESTADÍSTICAS
$res_conf = $conn->query("SELECT * FROM configuracion WHERE id=1");
$conf = $res_conf->fetch_assoc();

$titulo   = $conf['titulo_rifa'] ?? "Gran Rifa E&J";
$premio   = $conf['premio_principal'] ?? "Premio Sorpresa";
$valor    = $conf['valor_boleto'] ?? 0; 
$cifras   = $conf['cantidad_cifras'] ?? 3;
$n_combo  = $conf['numeros_por_combo'] ?? 2;
$loteria  = $conf['loteria'] ?? "Lotería Principal";
$fecha_s  = $conf['fecha_sorteo'] ?? "Por definir";

$stats = $conn->query("SELECT 
    COUNT(CASE WHEN nombre IS NULL THEN 1 END) as libres,
    COUNT(CASE WHEN nombre IS NOT NULL AND pagado = 0 THEN 1 END) as apartados,
    COUNT(CASE WHEN pagado = 1 THEN 1 END) as pagados
    FROM participantes")->fetch_assoc();

$res_tablero = $conn->query("SELECT id, nombre, pagado FROM participantes");
$estados = [];
while($row = $res_tablero->fetch_assoc()) {
    $estados[$row['id']] = ['o' => !is_null($row['nombre']), 'p' => (bool)$row['pagado']];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E&J Premium | Gestión de Rifas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="theme-color" content="#4f46e5"> <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#6366f1">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="icon-192.png">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        :root { --primary: #6366f1; --success: #10b981; --warning: #f59e0b; --dark: #0f172a; --bg: #f8fafc; }
        body { background-color: var(--bg); font-family: 'Outfit', sans-serif; min-height: 100vh; overflow-x: hidden; }
        
        /* SIDEBAR RESPONSIVE */
        .sidebar { width: 260px; height: 100vh; background: var(--dark); position: fixed; color: white; padding: 25px; z-index: 1050; transition: all 0.3s; left: 0; }
        #page-content-wrapper { margin-left: 260px; width: calc(100% - 260px); min-height: 100vh; display: flex; flex-direction: column; transition: all 0.3s; }
        
        .top-navbar { background: white; padding: 12px 20px; border-bottom: 1px solid #e2e8f0; margin-bottom: 20px; }
        .hero-card { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); border-radius: 24px; padding: 25px; color: white; border: none; }
        .card-custom { border: none; border-radius: 20px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); background: white; }
        
        /* GRID DE NÚMEROS */
        .rifa-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(60px, 1fr)); gap: 8px; }
        .numero { aspect-ratio: 1; display: flex; align-items: center; justify-content: center; background: white; border-radius: 10px; font-weight: 700; cursor: pointer; border: 1px solid #e2e8f0; font-size: 0.9rem; transition: 0.2s; }
        .numero.estado-apartado { background: var(--warning); color: #2d1a00; border: none; opacity: 0.8; }
        .numero.estado-pagado { background: var(--success); color: white; border: none; }
        .numero.selected { background: var(--primary) !important; color: white !important; transform: scale(1.05); box-shadow: 0 0 15px rgba(99, 102, 241, 0.4); }
        
        .nav-link { color: #94a3b8; padding: 12px 18px; border-radius: 14px; margin-bottom: 5px; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); color: white; }
        .nav-link.active { background: var(--primary); }

        /* MEDIA QUERIES PARA MÓVIL */
        @media (max-width: 992px) {
            .sidebar { left: -260px; }
            .sidebar.active { left: 0; }
            #page-content-wrapper { margin-left: 0; width: 100%; }
            .rifa-grid { grid-template-columns: repeat(auto-fill, minmax(50px, 1fr)); }
            .hero-card h1 { font-size: 1.5rem; }
            .login-card { width: 95%; }
        }

        /* Overlay para cerrar sidebar en móvil */
        .sidebar-overlay { display: none; position: fixed; width: 100vw; height: 100vh; background: rgba(0,0,0,0.5); z-index: 1040; top: 0; left: 0; }
        .sidebar.active + .sidebar-overlay { display: block; }
    </style>
</head>
<body>

<div class="sidebar shadow" id="sidebar">
    <div class="text-center py-4 mb-4 border-bottom border-secondary">
        <h5 class="fw-bold mb-0 text-white">E&J PREMIUM</h5>
        <small class="text-success fw-bold">PANEL DE VENTAS</small>
    </div>
    <nav class="nav flex-column">
        <a class="nav-link active" href="index.php"><i class="fas fa-home me-2"></i> Inicio</a>
        <a class="nav-link" href="participantes.php"><i class="fas fa-ticket-alt me-2"></i> Gestión Boletas</a>
        <?php if($user_rol === 'admin'): ?>
            <a class="nav-link" href="dashboard.php"><i class="fas fa-chart-line me-2"></i> Dashboard</a>
            <a class="nav-link" href="usuarios.php"><i class="fas fa-user-friends me-2"></i> Vendedores</a>
            <a class="nav-link" href="configuracion.php"><i class="fas fa-tools me-2"></i> Configuración</a>
        <?php endif; ?>
        <hr class="text-secondary">
        <a class="nav-link text-danger" href="logout.php"><i class="fas fa-power-off me-2"></i> Cerrar Sesión</a>
    </nav>
</div>
<div class="sidebar-overlay" onclick="document.getElementById('sidebar').classList.remove('active')"></div>

<div id="page-content-wrapper">
    <nav class="top-navbar d-flex justify-content-between align-items-center">
        <button class="btn btn-dark d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('active')">
            <i class="fas fa-bars"></i>
        </button>
        <div class="user-info ms-auto d-flex align-items-center gap-2">
            <div class="text-end d-none d-sm-block">
                <p class="m-0 fw-bold small"><?php echo htmlspecialchars($user_nom); ?></p>
                <small class="text-muted text-uppercase" style="font-size: 10px;"><?php echo $user_rol; ?></small>
            </div>
            <i class="fas fa-user-circle fs-3 text-secondary"></i>
        </div>
    </nav>

    <div class="container-fluid px-4">
        <div class="hero-card mb-4 shadow-sm">
            <h1 class="fw-bold mb-1"><?php echo $titulo; ?></h1>
            <p class="fs-6 opacity-75 mb-0">Premio: <strong><?php echo $premio; ?></strong></p>
        </div>

        <div class="row g-2 mb-4">
            <div class="col-4">
                <div class="card card-custom p-2 p-md-3 text-center border-bottom border-primary border-4">
                    <small class="text-muted d-block">Libres</small>
                    <h4 class="fw-bold m-0"><?php echo $stats['libres']; ?></h4>
                </div>
            </div>
            <div class="col-4">
                <div class="card card-custom p-2 p-md-3 text-center border-bottom border-warning border-4">
                    <small class="text-muted d-block">Apart.</small>
                    <h4 class="fw-bold m-0"><?php echo $stats['apartados']; ?></h4>
                </div>
            </div>
            <div class="col-4">
                <div class="card card-custom p-2 p-md-3 text-center border-bottom border-success border-4">
                    <small class="text-muted d-block">Pagad.</small>
                    <h4 class="fw-bold m-0"><?php echo $stats['pagados']; ?></h4>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-8 col-lg-7 mb-4">
                <div class="card card-custom p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold m-0 small-title"><i class="fas fa-th me-2 text-primary"></i>Tablero</h5>
                        <span class="badge bg-light text-dark border">Cifras: <?php echo $cifras; ?></span>
                    </div>
                    <div class="rifa-grid">
                        <?php 
                        $max = pow(10, $cifras) - 1;
                        for($i=0; $i <= $max; $i++): 
                            $ocupado = isset($estados[$i]['o']) && $estados[$i]['o'];
                            $clase = $ocupado ? ($estados[$i]['p'] ? 'estado-pagado' : 'estado-apartado') : '';
                        ?>
                            <div class="numero <?php echo $clase; ?>" data-num="<?php echo $i; ?>" data-ocupado="<?php echo $ocupado ? '1' : '0'; ?>" onclick="seleccionarEnTablero(<?php echo $i; ?>)">
                                <?php echo str_pad($i, $cifras, "0", STR_PAD_LEFT); ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-5">
                <div class="card card-custom p-4 sticky-top" style="top: 20px; z-index: 100;">
                    <h5 class="fw-bold mb-4"><i class="fas fa-shopping-cart me-2 text-primary"></i>Registrar Venta</h5>
                    <form method="POST">
                        <input type="hidden" name="indices" id="indices_input">
                        <div class="mb-3">
                            <label class="small fw-bold text-secondary">Nombre del Cliente</label>
                            <input type="text" name="nombre" class="form-control" placeholder="Ej. Juan Pérez" required>
                        </div>
                        <div class="mb-3">
                            <label class="small fw-bold text-secondary">WhatsApp</label>
                            <input type="tel" name="telefono" class="form-control" placeholder="3100000000" required>
                        </div>
                        
                        <div id="resumen-pago" class="d-none p-3 bg-light rounded-4 text-center border mb-3">
                            <small class="text-muted d-block mb-2">Números Seleccionados (Combo de <?php echo $n_combo; ?>)</small>
                            <div id="display-nums" class="mb-3 d-flex flex-wrap justify-content-center gap-2"></div>
                            <div class="border-top pt-2">
                                <small class="text-muted">Total a Pagar</small>
                                <h4 class="fw-bold text-primary mb-0">$<?php echo number_format($valor, 0, ',', '.'); ?></h4>
                            </div>
                        </div>

                        <button type="submit" name="registrar_compra" id="btn-submit" class="btn btn-primary w-100 py-3 fw-bold shadow-sm" disabled>
                            CONFIRMAR VENTA <i class="fas fa-check-circle ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card card-custom mt-4 mb-5 overflow-hidden">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold m-0">Últimas Ventas</h6>
                <a href="participantes.php" class="btn btn-sm btn-light text-primary fw-bold">Ver todas</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Cliente</th>
                            <th>Números</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql_ventas = "SELECT nombre, telefono, MAX(pagado) as est, GROUP_CONCAT(id) as mis_nums FROM participantes WHERE nombre IS NOT NULL GROUP BY nombre, telefono ORDER BY MAX(id) DESC LIMIT 8";
                        $res_ventas = $conn->query($sql_ventas);
                        while($v = $res_ventas->fetch_assoc()):
                            $pago_ok = (int)$v['est'];
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold small"><?php echo htmlspecialchars($v['nombre']); ?></div>
                                <div class="text-muted" style="font-size: 11px;"><i class="fab fa-whatsapp text-success me-1"></i><?php echo $v['telefono']; ?></div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach(explode(',', $v['mis_nums']) as $n): ?>
                                        <span class="badge bg-light text-primary border" style="font-size: 10px;"><?php echo str_pad($n, $cifras, "0", STR_PAD_LEFT); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <form method="POST">
                                    <input type="hidden" name="nombre_ref" value="<?php echo htmlspecialchars($v['nombre']); ?>">
                                    <input type="hidden" name="tel_ref" value="<?php echo $v['telefono']; ?>">
                                    <input type="hidden" name="nuevo_estado" value="<?php echo $pago_ok ? 0 : 1; ?>">
                                    <button type="submit" name="cambiar_pago_combo" class="btn btn-sm <?php echo $pago_ok ? 'btn-success':'btn-warning'; ?> rounded-pill px-3 py-1" style="font-size: 9px; font-weight: 800;">
                                        <?php echo $pago_ok ? 'PAGADO':'PENDIENTE'; ?>
                                    </button>
                                </form>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <button onclick="generarTicketDirecto('<?php echo addslashes($v['nombre']); ?>', '<?php echo $v['telefono']; ?>', '<?php echo $v['mis_nums']; ?>', <?php echo $pago_ok; ?>)" class="btn btn-sm btn-outline-primary border-0" title="Descargar Ticket">
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <a href="https://wa.me/57<?php echo $v['telefono']; ?>" target="_blank" class="btn btn-sm btn-outline-success border-0"><i class="fab fa-whatsapp"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <footer class="text-center p-3 border-top bg-white mt-auto">
        <small class="text-muted">© 2026 E&J PREMIUM | **WM TECHNOLOGY**</small>
    </footer>
</div>

<div id="ticket-capture-area" style="position: absolute; left: -9999px; top: 0;">
    <div id="ticket-visual" style="width: 850px; background: #111; display: flex; color: white; font-family: 'Outfit', sans-serif; border: 1px solid #333; overflow: hidden;">
        <div style="width: 180px; background: #222; display: flex; flex-direction: column; align-items: center; justify-content: space-around; padding: 20px; border-right: 2px solid #444;">
             <img src="Logo.jpg" style="width: 120px; height: auto;">
        </div>
        <div style="flex: 1; padding: 40px; position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="margin: 0; font-size: 40px; font-weight: 800; letter-spacing: 2px; text-transform: uppercase;"><?php echo $titulo; ?></h1>
                    <h2 style="margin: 5px 0; color: #f59e0b; font-size: 35px; font-weight: 700; text-transform: uppercase;"><?php echo $premio; ?></h2>
                </div>
                <div id="t-estado-pago" style="padding: 10px 20px; border-radius: 12px; font-weight: 900; font-size: 18px; text-transform: uppercase;"></div>
            </div>
            <div style="display: flex; justify-content: space-between; margin-top: 20px;">
                <div style="width: 60%;">
                    <b style="color: #f59e0b; display: block; margin-bottom: 5px; font-size: 18px;">CLIENTE:</b>
                    <p style="font-size: 15px; opacity: 0.9; margin-bottom: 15px;">
                        <b id="t-cliente-nom" style="color: #fff; font-size: 22px;"></b><br>
                        Lotería: <b><?php echo $loteria; ?></b>
                    </p>
                </div>
            </div>
            <div id="t-nums" style="display: flex; gap: 10px; margin-top: 20px; flex-wrap: wrap;"></div>
            <div style="position: absolute; bottom: 30px; right: 40px; text-align: right;">
                <div style="color: #f59e0b; font-size: 20px; font-weight: 800;">VALOR: $<?php echo number_format($valor, 0, ',', '.'); ?></div>
                <div style="font-size: 12px; opacity: 0.5;">Sorteo: <?php echo $fecha_s; ?></div>
            </div>
        </div>
    </div>
</div>

<script>
    const cifras = <?php echo $cifras; ?>;
    const nCombo = <?php echo $n_combo; ?>;

    function seleccionarEnTablero(n) {
        const el = document.querySelector(`[data-num='${n}']`);
        if(el.dataset.ocupado === '1') return;
        
        document.querySelectorAll('.numero').forEach(num => num.classList.remove('selected'));
        
        let disponibles = Array.from(document.querySelectorAll('.numero:not(.estado-apartado):not(.estado-pagado)'))
            .filter(e => parseInt(e.dataset.num) !== n)
            .map(e => parseInt(e.dataset.num)).sort(() => Math.random() - 0.5);
        
        let combo = [n, ...disponibles.slice(0, nCombo - 1)];
        const display = document.getElementById('display-nums');
        display.innerHTML = '';
        
        combo.forEach(num => {
            const target = document.querySelector(`[data-num='${num}']`);
            if(target) target.classList.add('selected');
            let s = document.createElement('span'); 
            s.className = 'badge bg-primary px-3 py-2 fs-6 shadow-sm';
            s.innerText = num.toString().padStart(cifras, '0');
            display.appendChild(s);
        });
        
        document.getElementById('indices_input').value = combo.join(',');
        document.getElementById('resumen-pago').classList.remove('d-none');
        document.getElementById('btn-submit').disabled = false;
        
        // Scroll suave al formulario en móvil
        if(window.innerWidth < 992) {
            document.querySelector('form').scrollIntoView({ behavior: 'smooth' });
        }
    }

    function generarTicketDirecto(nombre, telefono, numeros, esPagado) {
        document.getElementById('t-cliente-nom').innerText = nombre;
        const etiquetaEstado = document.getElementById('t-estado-pago');
        if (esPagado == 1) {
            etiquetaEstado.innerText = "PAGADO ✅";
            etiquetaEstado.style.background = "#10b981";
            etiquetaEstado.style.color = "#fff";
        } else {
            etiquetaEstado.innerText = "PENDIENTE ⏳";
            etiquetaEstado.style.background = "#f59e0b";
            etiquetaEstado.style.color = "#000";
        }

        const contenedor = document.getElementById('t-nums'); 
        contenedor.innerHTML = '';
        numeros.split(',').forEach(n => {
            let box = document.createElement('div');
            box.style.cssText = "background:white; color:black; padding:10px 20px; border-radius:10px; font-size:25px; font-weight:900; border: 1px solid #ddd; min-width: 100px; text-align:center;";
            box.innerText = n.trim().padStart(cifras, '0'); 
            contenedor.appendChild(box);
        });

        setTimeout(() => {
            html2canvas(document.getElementById('ticket-visual'), { 
                scale: 2,
                useCORS: true 
            }).then(canvas => {
                const link = document.createElement('a');
                link.download = `Ticket_${nombre}.png`;
                link.href = canvas.toDataURL("image/png");
                link.click();
            });
        }, 500);
    }

    window.onload = function() {
        const p = new URLSearchParams(window.location.search);
        if (p.has('dl_nom')) {
            generarTicketDirecto(p.get('dl_nom'), p.get('dl_tel'), p.get('dl_nums'), p.get('dl_est'));
        }
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<link rel="manifest" href="manifest.json">

<script>
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('sw.js')
        .then(reg => console.log('PWA lista para usar'))
        .catch(err => console.log('Error al registrar PWA', err));
    });
  }
</script>
</body>
</html>