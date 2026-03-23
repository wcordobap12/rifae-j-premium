<?php
session_start(); 

// 1. CONFIGURACIÓN DE CONEXIÓN Y SESIÓN
$conn = new mysqli("localhost", "u352770579_rifa", "Compu1415*", "u352770579_rifa");
if ($conn->connect_error) { die("Error: " . $conn->connect_error); }
$conn->set_charset("utf8mb4");

if (!isset($_SESSION['rol'])) { $_SESSION['usuario_nombre'] = "Administrador J&E"; }
$nombre_usuario = $_SESSION['usuario_nombre'] ?? "Administrador";

// Asegurar que la columna lotería exista
$conn->query("ALTER TABLE configuracion ADD COLUMN IF NOT EXISTS loteria VARCHAR(100) DEFAULT 'Lotería del Valle'");

$mensaje = "";

// 2. LÓGICA DE ACTUALIZACIÓN (PROCESAMIENTO POST)
if (isset($_POST['guardar_config'])) {
    $titulo = $conn->real_escape_string($_POST['titulo']);
    $premio = $conn->real_escape_string($_POST['premio']);
    $valor  = (float)$_POST['valor'];
    $cifras = (int)$_POST['cifras'];
    $combo  = (int)$_POST['combo'];
    $fecha  = $_POST['fecha'];
    $loteria_input = $conn->real_escape_string($_POST['loteria']);

    $sql_update = "UPDATE configuracion SET 
                    titulo_rifa = '$titulo', premio_principal = '$premio', 
                    valor_boleto = '$valor', cantidad_cifras = '$cifras',
                    numeros_por_combo = '$combo', fecha_sorteo = '$fecha',
                    loteria = '$loteria_input' WHERE id = 1";

    if ($conn->query($sql_update)) {
        // REGENERACIÓN MASIVA OPTIMIZADA (Transaccional)
        $conn->query("TRUNCATE TABLE participantes");
        $max = pow(10, $cifras);
        
        $conn->autocommit(FALSE);
        $values = [];
        for ($i = 0; $i < $max; $i++) {
            $values[] = "($i, NULL, NULL, 0)";
            if (count($values) >= 1000) { 
                $conn->query("INSERT INTO participantes (id, nombre, telefono, pagado) VALUES " . implode(',', $values));
                $values = [];
            }
        }
        if (!empty($values)) { $conn->query("INSERT INTO participantes (id, nombre, telefono, pagado) VALUES " . implode(',', $values)); }
        $conn->commit();
        $conn->autocommit(TRUE);

        $mensaje = "
        <div class='alert alert-success border-0 shadow-lg animate__animated animate__backInRight text-white' style='background: linear-gradient(45deg, #10b981, #059669);'>
            <div class='d-flex align-items-center'>
                <i class='fas fa-check-double fa-2x me-3'></i>
                <div>
                    <h5 class='mb-0 fw-bold'>¡SISTEMA REINICIADO 2026!</h5>
                    <span>Talonario de $max números generado. Valor: <b>$" . number_format($valor) . " COP</b>.</span>
                </div>
            </div>
        </div>";
    }
}

// 3. CARGAR DATOS PARA EL FORMULARIO
$res = $conn->query("SELECT * FROM configuracion WHERE id = 1");
$conf = $res->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración  | J&E Premium</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

    <style>
        :root { --sidebar-dark: #0f172a; --indigo: #6366f1; --accent: #10b981; --warning: #f59e0b; }
        body { background: #f8fafc; font-family: 'Outfit', sans-serif; overflow-x: hidden; }

        /* SIDEBAR */
        #sidebar { width: 280px; height: 100vh; position: fixed; background: var(--sidebar-dark); color: white; transition: 0.3s; z-index: 1000; }
        .sidebar-header { padding: 30px; background: rgba(255,255,255,0.03); text-align: center; }
        .nav-link { color: #94a3b8; padding: 15px 25px; margin: 5px 15px; border-radius: 12px; display: flex; align-items: center; transition: 0.2s; text-decoration: none; }
        .nav-link:hover, .nav-link.active { background: var(--indigo); color: white; }
        
        /* CONTENT */
        #content { margin-left: 280px; width: calc(100% - 280px); padding: 40px; transition: 0.3s; }
        .card-glass { background: white; border-radius: 25px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.04); padding: 40px; }
        
        /* MODAL PERSONALIZADO (ESTILO TICKET) */
        .modal-overlay { 
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(15, 23, 42, 0.9); display: none; 
            justify-content: center; align-items: center; z-index: 9999; backdrop-filter: blur(8px);
        }
        .ticket-modal { 
            width: 90%; max-width: 500px; background: #0f172a; border-radius: 30px; 
            border: 3px solid var(--indigo); color: white; padding: 35px; text-align: center;
        }
        .ticket-icon { font-size: 50px; color: var(--warning); margin-bottom: 15px; }
        .btn-modern { padding: 12px 25px; border-radius: 12px; font-weight: 700; border: none; transition: 0.3s; cursor: pointer; flex: 1; }
        .btn-confirm { background: #84cc16; color: #0f172a; } /* Verde Lima */
        .btn-cancel { background: #ffedd5; color: #0f172a; }  /* Melocotón */

        @media (max-width: 992px) {
            #sidebar { margin-left: -280px; }
            #sidebar.active { margin-left: 0; }
            #content { margin-left: 0; width: 100%; padding: 20px; }
        }
    </style>
</head>
<body>

<nav id="sidebar">
    <div class="sidebar-header">
        <h5 class="fw-800 mb-0 text-primary">E&J PREMIUM</h5>
        <small class="opacity-50 text-uppercase" style="font-size: 0.6rem; letter-spacing: 2px;">Enterprise 2026</small>
    </div>
    <div class="mt-4">
        <a href="#" class="nav-link active"><i class="fas fa-cog me-3"></i> Configuración</a>
        <a href="dashboard.php" class="nav-link"><i class="fas fa-chart-pie me-3"></i> Dashboard</a>
        <a href="participantes.php" class="nav-link"><i class="fas fa-ticket-alt me-3"></i> Participantes</a>
        <hr class="mx-4 opacity-25">
        <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-3"></i> Salir</a>
    </div>
</nav>

<div id="content">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <button id="sidebarCollapse" class="btn btn-white shadow-sm d-lg-none"><i class="fas fa-bars"></i></button>
        <div class="ms-auto bg-white p-2 rounded-pill shadow-sm d-flex align-items-center pe-4">
            <div class="bg-primary rounded-circle text-white d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                <i class="fas fa-user-tie"></i>
            </div>
            <div>
                <span class="d-block fw-bold text-dark small leading-1"><?= $nombre_usuario ?></span>
                <span class="badge bg-success" style="font-size: 0.5rem;">CONECTADO 2026</span>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-10">
            <?= $mensaje ?>

            <div class="card-glass animate__animated animate__fadeIn">
                <div class="row mb-4">
                    <div class="col-md-8">
                        <h2 class="fw-800">Panel de Configuración</h2>
                        <p class="text-muted">Ajusta los parámetros para el nuevo sorteo del año 2026.</p>
                    </div>
                </div>

                <form id="formConfig" method="POST">
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label fw-bold">Nombre del Evento</label>
                            <input type="text" name="titulo" class="form-control form-control-lg" value="<?= htmlspecialchars($conf['titulo_rifa']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-primary">Premio Mayor</label>
                            <input type="text" name="premio" class="form-control" value="<?= htmlspecialchars($conf['premio_principal']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-success">Precio por Boleta (COP)</label>
                            <input type="number" name="valor" class="form-control" value="<?= $conf['valor_boleto'] ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Cifras del Sorteo</label>
                            <select name="cifras" class="form-select">
                                <option value="2" <?= $conf['cantidad_cifras']==2?'selected':'' ?>>2 Cifras (100 números)</option>
                                <option value="3" <?= $conf['cantidad_cifras']==3?'selected':'' ?>>3 Cifras (1.000 números)</option>
                                <option value="4" <?= $conf['cantidad_cifras']==4?'selected':'' ?>>4 Cifras (10.000 números)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Números por Combo</label>
                            <input type="number" name="combo" class="form-control" value="<?= $conf['numeros_por_combo'] ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Fecha de Sorteo</label>
                            <input type="date" name="fecha" class="form-control" value="<?= $conf['fecha_sorteo'] ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Lotería o Sorteo Oficial</label>
                            <input type="text" name="loteria" class="form-control" value="<?= htmlspecialchars($conf['loteria']) ?>">
                        </div>
                        <div class="col-12 mt-5">
                            <button type="submit" class="btn btn-update w-100 py-3 text-white fw-bold shadow-lg" style="background: var(--indigo); border-radius: 15px; border: none;">
                                <i class="fas fa-sync-alt me-2"></i> ACTUALIZAR SISTEMA Y REINICIAR DATOS
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div id="modern-modal" class="modal-overlay">
    <div class="ticket-modal animate__animated animate__zoomIn">
        <div class="ticket-icon"><i class="fas fa-exclamation-circle"></i></div>
        <h3 class="fw-800 text-uppercase" style="letter-spacing: 2px;">¿REINICIAR TODO?</h3>
        <p class="opacity-75 mb-4">
            Atención: Se borrarán todas las ventas y participantes actuales para generar el nuevo talonario **2026**. Esta acción es irreversible.
        </p>
        <div class="d-flex gap-3">
            <button id="confirm-ok" class="btn-modern btn-confirm">SÍ, REINICIAR</button>
            <button id="confirm-cancel" class="btn-modern btn-cancel">CANCELAR</button>
        </div>
        <div class="mt-4 opacity-25 small">WM TECHNOLOGY - SEGURIDAD ACTIVADA</div>
    </div>
</div>

<script>
    // Toggle Sidebar
    document.getElementById('sidebarCollapse').onclick = function() {
        document.getElementById('sidebar').classList.toggle('active');
    };

    // Lógica del Modal Moderno
    const form = document.getElementById('formConfig');
    const modal = document.getElementById('modern-modal');
    const btnOk = document.getElementById('confirm-ok');
    const btnCancel = document.getElementById('confirm-cancel');

    // Al intentar enviar el formulario
    form.onsubmit = function(e) {
        e.preventDefault(); // Detener envío
        modal.style.display = 'flex'; // Mostrar modal profesional
    };

    // Si cancela
    btnCancel.onclick = function() {
        modal.style.display = 'none';
    };

    // Si confirma
    btnOk.onclick = function() {
        modal.style.display = 'none';
        // Crear el input oculto para que PHP detecte el POST
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'guardar_config';
        hiddenInput.value = '1';
        form.appendChild(hiddenInput);
        
        // Efecto de carga en el botón
        document.querySelector('.btn-update').innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> PROCESANDO BASE DE DATOS...';
        form.submit();
    };
</script>

</body>
</html>