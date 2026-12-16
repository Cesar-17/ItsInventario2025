<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/piezas.php';

if (!puedeVerProductos()) {
    header('Location: ' . BASE_PATH . 'home/index.php?error=acceso_denegado');
    exit;
}

asegurarTablaPiezas($pdo);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, c.nombre AS categoria, c.tipo AS categoria_tipo, u.nombre AS unidad
    FROM productos p
    LEFT JOIN categorias_inventario c ON c.id = p.categoria_id
    LEFT JOIN unidades_medida u ON u.id = p.unidad_medida_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

$piezas = [];
$conteo = ['disponible' => 0, 'prestada' => 0, 'salida' => 0, 'baja' => 0];
if ($producto) {
    $stmt = $pdo->prepare("
        SELECT pp.*, COALESCE(vm.folio, vh.folio) AS vale_folio
        FROM producto_piezas pp
        LEFT JOIN vales_material vm ON pp.vale_tipo = 'material' AND vm.id = pp.vale_id
        LEFT JOIN vales_herramienta vh ON pp.vale_tipo = 'herramienta' AND vh.id = pp.vale_id
        WHERE pp.producto_id = ?
        ORDER BY pp.id
    ");
    $stmt->execute([$id]);
    $piezas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($piezas as $p) $conteo[$p['estatus']] = ($conteo[$p['estatus']] ?? 0) + 1;
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $producto ? $h($producto['descripcion']) . ' — Piezas' : 'Producto no encontrado' ?> — AlmacenaTec</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Inter', sans-serif; background: #F4F6F9; color: #161A1D; }
    .wrap { max-width: 1200px; margin: 0 auto; padding: 24px; }
    .cabecera {
      background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 20px 24px;
      display: flex; gap: 24px; align-items: center; flex-wrap: wrap; margin-bottom: 18px;
      border-top: 4px solid #1B396A;
    }
    .cabecera h1 { font-family: 'Poppins', sans-serif; font-size: 22px; color: #1B396A; margin: 0 0 4px; }
    .cabecera .sub { font-size: 13px; color: #475569; }
    .cabecera .grupo-code { text-align: center; }
    .cabecera .grupo-code small { display: block; font-size: 11px; color: #807E82; }
    .contadores { display: flex; gap: 10px; margin-left: auto; flex-wrap: wrap; }
    .contador { background: #F4F6F9; border-radius: 10px; padding: 10px 16px; text-align: center; min-width: 96px; }
    .contador b { display: block; font-family: 'Poppins', sans-serif; font-size: 22px; }
    .contador span { font-size: 11px; font-weight: 700; color: #807E82; text-transform: uppercase; }
    .contador.disponible b { color: #059669; } .contador.salida b { color: #1B396A; } .contador.baja b { color: #9B2247; }

    .barra {
      display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 14px;
      background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 12px 16px;
    }
    .barra select, .barra input[type=text] {
      padding: 8px 12px; border: 1.5px solid #E2E8F0; border-radius: 8px; font-size: 13px; font-family: inherit;
    }
    .barra .derecha { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }
    .btn {
      display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px;
      font-weight: 600; border: 1.5px solid #1B396A; background: #FFFFFF; color: #1B396A; cursor: pointer; font-family: inherit;
    }
    .btn:hover { background: #1B396A; color: #FFFFFF; }
    .btn.primario { background: #1B396A; color: #FFFFFF; }
    .btn.peligro { border-color: #9B2247; color: #9B2247; }
    .btn.peligro:hover { background: #9B2247; color: #FFFFFF; }
    .btn:disabled { opacity: .45; cursor: not-allowed; }

    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; }
    .pieza {
      background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 12px; text-align: center;
      position: relative; transition: box-shadow .15s;
    }
    .pieza.sel { box-shadow: 0 0 0 3px rgba(27,57,106,.35); }
    .pieza.salida, .pieza.baja { opacity: .6; }
    .pieza svg { max-width: 100%; height: 56px; }
    .pieza .codigo { font-family: monospace; font-size: 12.5px; font-weight: 700; margin-top: 4px; }
    .pieza .estado { display: inline-block; margin-top: 6px; padding: 2px 10px; border-radius: 20px; font-size: 10.5px; font-weight: 700; text-transform: uppercase; }
    .estado.disponible { background: #d1fae5; color: #059669; }
    .estado.salida { background: rgba(27,57,106,.12); color: #1B396A; }
    .estado.prestada { background: #fff7ed; color: #c2410c; }
    .contador.prestada b { color: #c2410c; }
    .estado.baja { background: rgba(155,34,71,.12); color: #9B2247; }
    .pieza .info { font-size: 11px; color: #475569; margin-top: 4px; min-height: 14px; }
    .pieza { cursor: pointer; user-select: none; }
    .pieza:hover { border-color: #1B396A; }
    .pieza.sel { border-color: #1B396A; background: #EEF3FB; }
    .pieza input[type=checkbox] { position: absolute; top: 10px; left: 10px; width: 20px; height: 20px; cursor: pointer; z-index: 2; accent-color: #1B396A; }
    .pieza.sel.salida, .pieza.sel.baja { opacity: 1; }
    .vacio { text-align: center; padding: 40px; color: #807E82; background: #FFFFFF; border-radius: 10px; border: 1px dashed #E2E8F0; }

    .mensaje { padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; display: none; }
    .mensaje.ok { display: block; background: #d1fae5; color: #065f46; }
    .mensaje.error { display: block; background: #fee2e2; color: #991b1b; }

    @media print {
      body { background: #FFFFFF; }
      .wrap { padding: 0; max-width: none; }
      .cabecera, .barra, .mensaje, .pieza input, .pieza .info, .pieza .estado { display: none !important; }
      .grid { grid-template-columns: repeat(4, 1fr); gap: 6px; }
      .pieza { border: 1px dashed #999; border-radius: 0; opacity: 1 !important; break-inside: avoid; }
      .pieza.oculta-impresion { display: none; }
    }
  </style>
</head>
<body>
<div class="wrap">
<?php if (!$producto): ?>
  <div class="vacio"><i class="bi bi-exclamation-circle" style="font-size:28px"></i><p>El producto no existe.</p></div>
<?php else: ?>
  <div class="cabecera">
    <div class="grupo-code">
      <svg class="barcode" data-code="<?= $h($producto['codigo_barras']) ?>" style="height:56px"></svg>
      <small>Código del grupo · <?= $h($producto['codigo_barras']) ?></small>
    </div>
    <div>
      <h1><?= $h($producto['descripcion']) ?></h1>
      <div class="sub">
        <?= $h(trim($producto['marca'] . ' ' . $producto['modelo'])) ?: 'Sin marca / modelo' ?>
        · <?= $h($producto['categoria'] ?? '—') ?> · Stock mínimo: <?= (int)$producto['stock_minimo'] ?>
        <?= $producto['activo'] ? '' : ' · <b style="color:#9B2247">Grupo inactivo</b>' ?>
      </div>
    </div>
    <div class="contadores">
      <div class="contador disponible"><b id="cDisp"><?= $conteo['disponible'] ?></b><span>Disponibles</span></div>
      <?php if ($conteo['prestada'] || ($producto['categoria_tipo'] ?? '') === 'herramienta'): ?>
      <div class="contador prestada"><b><?= $conteo['prestada'] ?></b><span>Prestadas</span></div>
      <?php endif; ?>
      <?php if ($conteo['salida'] || ($producto['categoria_tipo'] ?? '') !== 'herramienta'): ?>
      <div class="contador salida"><b><?= $conteo['salida'] ?></b><span>Salieron</span></div>
      <?php endif; ?>
      <div class="contador baja"><b><?= $conteo['baja'] ?></b><span>De baja</span></div>
    </div>
  </div>

  <div id="mensaje" class="mensaje"></div>

  <div class="barra">
    <select id="filtro">
      <option value="disponible">Disponibles</option>
      <option value="prestada">Prestadas (herramientas)</option>
      <option value="salida">Salieron con vale</option>
      <option value="baja">Dadas de baja</option>
      <option value="todas">Todas</option>
    </select>
    <input type="text" id="buscar" placeholder="Buscar código…">
    <label style="font-size:13px;display:flex;align-items:center;gap:6px">
      <input type="checkbox" id="selTodas"> Seleccionar visibles
    </label>
    <div class="derecha">
      <button class="btn" onclick="imprimir(false)"><i class="bi bi-printer"></i> Imprimir visibles</button>
      <button class="btn" id="btnImprimirSel" onclick="imprimir(true)" disabled><i class="bi bi-printer-fill"></i> Imprimir seleccionadas</button>
      <button class="btn peligro" id="btnBajaSel" onclick="bajaSeleccionadas()" disabled><i class="bi bi-trash"></i> Dar de baja seleccionadas</button>
    </div>
  </div>

  <?php if (!$piezas): ?>
  <div class="vacio">Este grupo todavía no tiene piezas. Agrégalas desde Productos con el botón <b>Agregar</b>.</div>
  <?php else: ?>
  <div class="grid" id="grid">
    <?php foreach ($piezas as $p): ?>
    <div class="pieza <?= $h($p['estatus']) ?>" data-estatus="<?= $h($p['estatus']) ?>" data-codigo="<?= $h($p['codigo_barras']) ?>" data-id="<?= (int)$p['id'] ?>">
      <input type="checkbox" class="chk" aria-label="Seleccionar <?= $h($p['codigo_barras']) ?>">
      <svg class="barcode" data-code="<?= $h($p['codigo_barras']) ?>"></svg>
      <div class="codigo"><?= $h($p['codigo_barras']) ?></div>
      <span class="estado <?= $h($p['estatus']) ?>"><?= ['disponible' => 'Disponible', 'prestada' => 'Prestada', 'salida' => 'Salió', 'baja' => 'De baja'][$p['estatus']] ?? $h($p['estatus']) ?></span>
      <div class="info">
        <?php if ($p['estatus'] === 'salida' || $p['estatus'] === 'prestada'): ?>Vale <?= $h($p['vale_folio'] ?? '#' . $p['vale_id']) ?> · <?= $fecha($p['fecha_movimiento']) ?>
        <?php elseif ($p['estatus'] === 'baja'): ?><?= $h($p['motivo_baja']) ?> · <?= $fecha($p['fecha_movimiento']) ?>
        <?php else: ?>Alta: <?= $fecha($p['created_at']) ?><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
</div>

<?php if ($producto): ?>
<script>
  const PRODUCTO_ID = <?= (int)$producto['id'] ?>;
  const piezas = [...document.querySelectorAll('.pieza')];

  document.querySelectorAll('svg.barcode').forEach(el => {
    try { JsBarcode(el, el.dataset.code, { format: 'CODE128', height: 50, displayValue: false, margin: 0 }); } catch (e) {}
  });

  function visibles() { return piezas.filter(p => p.style.display !== 'none'); }
  function seleccionadas() { return piezas.filter(p => p.querySelector('.chk')?.checked && p.style.display !== 'none'); }

  function actualizarBotones() {
    const n = seleccionadas().length;
    const nBaja = seleccionadas().filter(p => p.dataset.estatus === 'disponible').length;
    document.getElementById('btnImprimirSel').disabled = n === 0;
    document.getElementById('btnImprimirSel').innerHTML = `<i class="bi bi-printer-fill"></i> Imprimir seleccionadas${n ? ' (' + n + ')' : ''}`;
    document.getElementById('btnBajaSel').disabled = nBaja === 0;
    document.getElementById('btnBajaSel').innerHTML = `<i class="bi bi-trash"></i> Dar de baja seleccionadas${nBaja ? ' (' + nBaja + ')' : ''}`;
    piezas.forEach(p => p.classList.toggle('sel', !!p.querySelector('.chk')?.checked));
    const vis = visibles();
    const todas = document.getElementById('selTodas');
    todas.checked = vis.length > 0 && vis.every(p => p.querySelector('.chk').checked);
    todas.indeterminate = !todas.checked && vis.some(p => p.querySelector('.chk').checked);
  }

  function filtrar() {
    const estado = document.getElementById('filtro').value;
    const q = document.getElementById('buscar').value.trim().toLowerCase();
    piezas.forEach(p => {
      const ok = (estado === 'todas' || p.dataset.estatus === estado) && (!q || p.dataset.codigo.toLowerCase().includes(q));
      p.style.display = ok ? '' : 'none';
    });
    document.getElementById('selTodas').checked = false;
    actualizarBotones();
  }

  function imprimir(soloSeleccionadas) {
    const elegidas = soloSeleccionadas ? seleccionadas() : visibles();
    piezas.forEach(p => p.classList.toggle('oculta-impresion', !elegidas.includes(p)));
    window.print();
    piezas.forEach(p => p.classList.remove('oculta-impresion'));
  }

  async function bajaSeleccionadas() {
    const sel = seleccionadas().filter(p => p.dataset.estatus === 'disponible');
    if (!sel.length) return;
    const motivo = await Avisos.pedir(`Motivo de la baja de ${sel.length} pieza(s):`, 'Dañado', { titulo: 'Dar de baja piezas', aceptar: 'Dar de baja', placeholder: 'Dañado, extraviado, obsoleto…' });
    if (motivo === null) return;
    if (!motivo.trim()) return alert('El motivo es obligatorio.');
    const body = new URLSearchParams({ accion: 'baja', producto_id: PRODUCTO_ID, motivo: motivo.trim() });
    sel.forEach(p => body.append('pieza_ids[]', p.dataset.id));
    const res = await fetch('<?= BASE_PATH ?>handlers/movimiento_piezas.php', { method: 'POST', body });
    const data = await res.json();
    if (!data.ok) {
      const m = document.getElementById('mensaje');
      m.className = 'mensaje error';
      m.textContent = data.error;
      return;
    }
    location.reload();
  }

  document.getElementById('filtro').addEventListener('change', filtrar);
  document.getElementById('buscar').addEventListener('input', filtrar);
  document.getElementById('selTodas').addEventListener('change', e => {
    visibles().forEach(p => { const c = p.querySelector('.chk'); if (c) c.checked = e.target.checked; });
    actualizarBotones();
  });
  document.querySelectorAll('.chk').forEach(c => c.addEventListener('change', actualizarBotones));
  piezas.forEach(p => p.addEventListener('click', e => {
    if (e.target.classList.contains('chk')) return;
    const c = p.querySelector('.chk');
    c.checked = !c.checked;
    actualizarBotones();
  }));
  filtrar();
</script>
<?php endif; ?>
</body>
</html>
