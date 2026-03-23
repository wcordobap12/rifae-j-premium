<?php
$conn = new mysqli("localhost", "u352770579_rifa", "Compu1415*", "u352770579_rifa");
if ($conn->connect_error) { die("Error: " . $conn->connect_error); }

// 1. Cargar Configuración
$res_conf = $conn->query("SELECT * FROM configuracion WHERE id=1");
$conf = $res_conf->fetch_assoc();
if (!$conf) { die("Error: Configure la rifa en el panel administrativo."); }

$titulo = $conf['titulo_rifa'];
$premio = $conf['premio_principal'];
$valor = $conf['valor_boleto'];
$cifras = $conf['cantidad_cifras'];
$n_combo = $conf['numeros_por_combo'];
$fecha_s = $conf['fecha_sorteo'];
$loteria = $conf['loteria'];

// 2. Lógica: Cambiar Pago
if(isset($_POST['cambiar_pago_combo'])) {
    $nombre_ref = $conn->real_escape_string($_POST['nombre_ref']);
    $tel_ref = $conn->real_escape_string($_POST['tel_ref']);
    $nuevo_est = (int)$_POST['nuevo_estado'];
    $conn->query("UPDATE participantes SET pagado = $nuevo_est WHERE nombre = '$nombre_ref' AND telefono = '$tel_ref'");
    header("Location: index.php"); exit();
}

// 3. Lógica: Registrar Compra
if(isset($_POST['registrar_compra'])) {
    if (!empty($_POST['indices'])) {
        $nombre = $conn->real_escape_string($_POST['nombre']);
        $telefono = $conn->real_escape_string($_POST['telefono']);
        $ids = explode(',', $_POST['indices']);
        foreach($ids as $id_n) {
            $id_n = (int)$id_n;
            $conn->query("UPDATE participantes SET nombre='$nombre', telefono='$telefono', pagado=0 WHERE id=$id_n AND nombre IS NULL");
        }
        header("Location: index.php?success=1"); exit();
    }
}

// 4. Estadísticas
$stats = $conn->query("SELECT 
    COUNT(CASE WHEN nombre IS NULL THEN 1 END) as libres,
    COUNT(CASE WHEN nombre IS NOT NULL AND pagado = 0 THEN 1 END) as apartados,
    COUNT(CASE WHEN pagado = 1 THEN 1 END) as pagados
    FROM participantes")->fetch_assoc();

// 5. Estados para Tablero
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
    <title><?php echo $titulo; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#4f46e5"> <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <style>
        :root { --primary: #6366f1; --success: #10b981; --warning: #f59e0b; --dark: #0f172a; --bg: #f1f5f9; --gold: #d4af37; }
        body { background-color: var(--bg); font-family: 'Outfit', sans-serif; color: var(--dark); min-height: 100vh; display: flex; flex-direction: column; }
        .hero-card { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); border-radius: 0 0 40px 40px; padding: 40px 20px; color: white; box-shadow: 0 10px 30px rgba(79, 70, 229, 0.2); }
        .rifa-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(55px, 1fr)); gap: 10px; padding: 10px; }
        .numero { aspect-ratio: 1; display: flex; align-items: center; justify-content: center; background: white; border-radius: 12px; font-weight: 700; cursor: pointer; transition: 0.2s; color: #64748b; border: 1px solid #e2e8f0; font-size: 0.8rem; }
        .numero.estado-apartado { background: var(--warning); color: white; border: none; cursor: not-allowed; opacity: 0.7; }
        .numero.estado-pagado { background: var(--success); color: white; border: none; cursor: not-allowed; }
        .numero.selected { background: var(--dark) !important; color: white !important; transform: scale(1.1); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .card-buy { background: white; border-radius: 24px; padding: 25px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); position: sticky; top: 20px; }
        .num-badge { background: var(--primary); color: white; padding: 6px 12px; border-radius: 8px; font-weight: 800; font-size: 0.9rem; }
        .ticket-card { background: white; border-radius: 20px; padding: 20px; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .stats-pill { background: rgba(255,255,255,0.15); backdrop-filter: blur(5px); padding: 10px; border-radius: 15px; text-align: center; }
        footer { background: var(--dark); color: white; padding: 40px 0; margin-top: auto; }

        /* Optimización para móviles */
        @media (max-width: 768px) {
            .container { padding-left: 10px; padding-right: 10px; }
            .table-responsive { border: 0; }
            .hero-card { padding: 20px 10px; }
            .stats-pill { margin-bottom: 10px; font-size: 0.8rem; }
            h1 { font-size: 1.5rem !important; }
            
            /* Ajuste de botones para pulgares */
            .btn { padding: 12px; margin-bottom: 5px; width: 100%; }
            
            /* Hacer que el ticket visual no se desborde */
            #ticket-visual { width: 100% !important; max-width: 350px; margin: 0 auto; }
        }

    </style>
</head>
<body>

<header class="hero-card mb-4 text-center">
    <div class="container">
        <h1 class="fw-bold mb-1 fs-2"><?php echo $titulo; ?></h1>
        <p class="opacity-75 mb-4">Premio: <span class="fw-bold text-warning"><?php echo $premio; ?></span> | Valor: $<?php echo number_format($valor, 0); ?></p>
        <div class="row g-2 justify-content-center">
            <div class="col-4 col-md-2"><div class="stats-pill"><small class="d-block opacity-75">Libres</small><span class="fw-bold"><?php echo $stats['libres']; ?></span></div></div>
            <div class="col-4 col-md-2"><div class="stats-pill"><small class="d-block opacity-75">Apartados</small><span class="fw-bold"><?php echo $stats['apartados']; ?></span></div></div>
            <div class="col-4 col-md-2"><div class="stats-pill"><small class="d-block opacity-75 text-info">Pagados</small><span class="fw-bold"><?php echo $stats['pagados']; ?></span></div></div>
        </div>
    </div>
</header>