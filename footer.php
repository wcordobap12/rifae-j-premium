<footer class="mt-5">
    <div class="container text-center">
        <img src="Logo.jpg" alt="Logo" style="width: 80px; filter: brightness(0) invert(1); margin-bottom: 20px;">
        <p class="mb-1 fw-bold"><?php echo $titulo; ?> &copy; <?php echo date('Y'); ?></p>
        <p class="small opacity-50">Sistema gestionado por J&E Premium • Todos los derechos reservados</p>
        <div class="d-flex justify-content-center gap-3 mt-3">
            <a href="#" class="text-white opacity-75"><i class="fab fa-facebook fa-lg"></i></a>
            <a href="#" class="text-white opacity-75"><i class="fab fa-instagram fa-lg"></i></a>
            <a href="https://wa.me/3234284605" class="text-white opacity-75"><i class="fab fa-whatsapp fa-lg"></i></a>
        </div>
    </div>
</footer>

<div id="ticket-capture-area" style="position: absolute; left: -9999px;">
    <div id="ticket-visual" style="width: 500px; background: #0f172a; padding: 40px; border: 4px solid #6366f1; border-radius: 30px; color: white; font-family: 'Outfit', sans-serif;">
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="Logo.jpg" alt="Logo J&E" style="width: 150px; height: auto; margin-bottom: 15px;">
            <div style="color: #6366f1; font-size: 11px; font-weight: 800; letter-spacing: 3px; text-transform: uppercase;">Comprobante Digital Oficial</div>
            <h2 style="margin: 5px 0; text-transform: uppercase; font-size: 24px; letter-spacing: 1px;"><?php echo $titulo; ?></h2>
            <div style="color: #10b981; font-weight: 700; font-size: 18px; margin-top: 5px;">Premio: <?php echo $premio; ?></div>
        </div>
        <div style="margin: 20px 0; background: rgba(255,255,255,0.05); padding: 20px; border-radius: 15px; border-left: 5px solid #6366f1;">
            <div style="font-size: 11px; color: #6366f1; font-weight: 800; margin-bottom: 5px; text-transform: uppercase;">Participante</div>
            <div id="t-nombre" style="font-size: 22px; font-weight: 700; color: #f8fafc;"></div>
            <div id="t-tel" style="font-size: 14px; opacity: 0.7; font-weight: 400;"></div>
        </div>
        <div style="text-align: center; margin: 25px 0;">
            <div style="font-size: 11px; opacity: 0.5; margin-bottom: 12px; font-weight: 600; letter-spacing: 1px;">NÚMEROS ASIGNADOS</div>
            <div id="t-nums" style="display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;"></div>
        </div>
        <div style="margin-top: 30px; background: #1e293b; padding: 20px; border-radius: 20px; font-size: 12px; line-height: 1.5; border: 1px solid rgba(255,255,255,0.1);">
            <b style="color: #f59e0b; display: block; margin-bottom: 8px; font-size: 13px;"> <i class="fas fa-info-circle"></i> INFO:</b>
            Sorteo con <b><?php echo $loteria; ?></b>. Valor pagado: <b>$<?php echo number_format($valor, 0, ',', '.'); ?></b>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
let modoActual = 'manual';
const cifras = <?php echo $cifras; ?>;
const cantidadCombo = <?php echo $n_combo; ?>;

function cambiarModo(m) {
    modoActual = m;
    document.getElementById('mode-manual').classList.toggle('active', m === 'manual');
    document.getElementById('mode-auto').classList.toggle('active', m === 'auto');
    document.getElementById('section-auto').classList.toggle('d-none', m === 'manual');
    document.querySelectorAll('.numero').forEach(el => el.classList.remove('selected'));
    document.getElementById('indices_input').value = '';
    document.getElementById('selection-preview').classList.add('d-none');
    document.getElementById('btn-submit').disabled = true;
}

function actualizarUI(combo) {
    document.querySelectorAll('.numero').forEach(el => el.classList.remove('selected'));
    const display = document.getElementById('combo-display');
    display.innerHTML = '';
    combo.forEach(n => {
        const el = document.querySelector(`[data-num='${n}']`);
        if(el) el.classList.add('selected');
        let b = document.createElement('span');
        b.className = 'num-badge';
        b.innerText = n.toString().padStart(cifras, '0');
        display.appendChild(b);
    });
    document.getElementById('indices_input').value = combo.join(',');
    document.getElementById('selection-preview').classList.remove('d-none');
    document.getElementById('btn-submit').disabled = false;
}

function seleccionarEnTablero(n) {
    if(modoActual !== 'manual') return;
    const target = document.querySelector(`[data-num='${n}']`);
    if(target.dataset.ocupado === '1') return;
    let combo = [n];
    let disponibles = Array.from(document.querySelectorAll('.numero'))
        .filter(el => el.dataset.ocupado === '0' && parseInt(el.dataset.num) !== n)
        .map(el => parseInt(el.dataset.num))
        .sort(() => Math.random() - 0.5);
    for(let i=0; i < (cantidadCombo - 1); i++) {
        if(disponibles[i] !== undefined) combo.push(disponibles[i]);
    }
    actualizarUI(combo);
}

function generarAlAzar() {
    let disponibles = Array.from(document.querySelectorAll('.numero'))
        .filter(el => el.dataset.ocupado === '0')
        .map(el => parseInt(el.dataset.num))
        .sort(() => Math.random() - 0.5);
    if(disponibles.length < cantidadCombo) return alert("No hay suficientes.");
    actualizarUI(disponibles.slice(0, cantidadCombo));
}

function descargarTicketImagen(nombre, tel, nums) {
    document.getElementById('t-nombre').innerText = nombre;
    document.getElementById('t-tel').innerText = tel;
    const container = document.getElementById('t-nums');
    container.innerHTML = '';
    nums.split(',').forEach(n => {
        let d = document.createElement('div');
        d.style = "background: #cf0404; color: white; padding: 6px 10px; border-radius: 8px; font-weight: 800;";
        d.innerText = n.padStart(cifras, '0');
        container.appendChild(d);
    });
    html2canvas(document.getElementById('ticket-visual'), { backgroundColor: "#1a1a1a" }).then(canvas => {
        const link = document.createElement('a');
        link.download = `Ticket_${nombre}.png`;
        link.href = canvas.toDataURL();
        link.click();
    });
}
</script>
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