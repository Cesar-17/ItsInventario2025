<?php
require_once __DIR__ . '/../includes/auth.php';
if (!esAdmin()) {
    header('Location: ' . BASE_PATH . 'home/index.php?error=acceso_denegado');
    exit;
}

aparienciaAsegurarTabla();
$actual     = aparienciaActual();
$defecto    = aparienciaDefecto();
$paginas    = aparienciaColumnasDisponibles();
$historial  = aparienciaPdo()->query("SELECT id, descripcion, usuario_nombre, created_at FROM configuracion_apariencia ORDER BY id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

$secciones = [];
foreach ($paginas as $ruta => $p) $secciones[$p['seccion']][$ruta] = $p;
$googleFonts = array_diff(APARIENCIA_FUENTES, APARIENCIA_FUENTES_SISTEMA);
$urlFuentes = 'https://fonts.googleapis.com/css2?' . implode('&', array_map(fn($f) => 'family=' . str_replace(' ', '+', $f) . ':wght@400;600;700', $googleFonts)) . '&display=swap';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Apariencia — AlmacenaTec</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="<?= $h($urlFuentes) ?>" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <style>
    .ap-grid { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 20px; align-items: start; }
    .ap-card { background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; margin-bottom: 20px; overflow: hidden; }
    .ap-card > header { padding: 14px 20px; border-bottom: 1px solid #E2E8F0; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
    .ap-card > header h3 { font-family: 'Poppins', sans-serif; font-size: 15px; font-weight: 700; color: #1B396A; margin: 0; }
    .ap-card > header h3 i { color: #A57F2C; margin-right: 8px; }
    .ap-card > .cuerpo { padding: 18px 20px; }
    .ap-nota { font-size: 12.5px; color: #475569; margin: 0; }

    .colores { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 12px; }
    .color-item { display: flex; gap: 12px; align-items: center; padding: 10px 12px; border: 1px solid #E2E8F0; border-radius: 10px; }
    .color-item input[type=color] { width: 46px; height: 46px; border: 1px solid #E2E8F0; border-radius: 8px; padding: 2px; cursor: pointer; background: #fff; flex-shrink: 0; }
    .color-item .info { flex: 1; min-width: 0; }
    .color-item b { display: block; font-size: 13px; }
    .color-item small { display: block; font-size: 11px; color: #807E82; line-height: 1.3; }
    .color-item code { font-size: 11.5px; color: #475569; }
    .color-item .modificado { color: #A57F2C; font-weight: 700; font-size: 10.5px; text-transform: uppercase; }
    .btn-mini { background: none; border: none; color: #807E82; font-size: 15px; cursor: pointer; padding: 4px; }
    .btn-mini:hover { color: #9B2247; }

    .fuentes { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .muestra-fuente { margin-top: 8px; padding: 10px 12px; background: #F4F6F9; border-radius: 8px; font-size: 15px; }

    .columnas-lista { margin-top: 14px; }
    .col-pantalla-info { margin-top: 10px; font-size: 12.5px; color: #475569; display: flex; gap: 6px; align-items: center; }
    .col-pantalla-info strong { color: #1B396A; }
    .col-tabla { border: 1px solid #E2E8F0; border-radius: 10px; padding: 12px 14px; margin-bottom: 12px; }
    .col-tabla h4 { font-size: 13px; font-weight: 700; color: #1B396A; margin: 0 0 10px; display: flex; align-items: center; gap: 6px; }
    .col-tabla h4 i { color: #A57F2C; }
    .col-tabla .campos { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 16px; }
    .columnas-lista label { font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 3px; display: block; }
    .columnas-lista input.cambiada { border-color: #A57F2C; background: #FFFBEB; }

    .acciones-ap { display: flex; gap: 10px; flex-wrap: wrap; position: sticky; bottom: 0; background: #F4F6F9; padding: 12px 0; z-index: 5; }
    .btn-ap { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 8px; font-size: 13.5px; font-weight: 600; border: 1.5px solid #1B396A; background: #FFFFFF; color: #1B396A; cursor: pointer; }
    .btn-ap:hover { background: #1B396A; color: #FFFFFF; }
    .btn-ap.principal { background: #1B396A; color: #FFFFFF; }
    .btn-ap.principal:hover { background: #12274A; }
    .btn-ap:disabled { opacity: .45; cursor: not-allowed; }
    .pendiente { font-size: 12.5px; color: #A57F2C; font-weight: 600; align-self: center; }

    .historial { width: 100%; font-size: 13px; border-collapse: collapse; }
    .historial td { padding: 8px 10px; border-bottom: 1px solid #E2E8F0; vertical-align: middle; }
    .historial tr.activa td { background: #F0FDF4; }

    /* Vista previa: usa variables propias, independientes del tema guardado */
    .preview { position: sticky; top: 80px; }
    .pv { border: 1px solid #ddd; border-radius: 12px; overflow: hidden; background: var(--pv-fondo); font-family: var(--pv-texto-f); color: var(--pv-texto); }
    .pv-layout { display: grid; grid-template-columns: 96px 1fr; min-height: 340px; }
    .pv-side { background: var(--pv-primario); padding: 12px 8px; color: #fff; font-size: 10px; }
    .pv-side .logo { background: var(--pv-dorado-claro); color: var(--pv-primario); font-family: var(--pv-titulos-f); font-weight: 800; border-radius: 6px; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; margin-bottom: 12px; font-size: 11px; }
    .pv-side div.item { padding: 5px 6px; border-radius: 5px; margin-bottom: 3px; opacity: .8; }
    .pv-side div.item.act { background: rgba(255,255,255,.15); opacity: 1; border-left: 2px solid var(--pv-dorado-claro); }
    .pv-main { display: flex; flex-direction: column; }
    .pv-top { background: #fff; padding: 10px 12px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #E2E8F0; }
    .pv-top h4 { font-family: var(--pv-titulos-f); font-size: 13px; font-weight: 700; color: var(--pv-texto); margin: 0; }
    .pv-salir { background: var(--pv-acento); color: #fff; border-radius: 5px; padding: 3px 8px; font-size: 10px; font-weight: 600; }
    .pv-body { padding: 12px; }
    .pv-titulo { font-family: var(--pv-titulos-f); font-weight: 700; color: var(--pv-primario); font-size: 13px; padding-bottom: 6px; border-bottom: 3px solid var(--pv-dorado-claro); margin-bottom: 10px; }
    .pv-titulo i { color: var(--pv-dorado); }
    .pv table { width: 100%; border-collapse: collapse; font-size: 10.5px; background: #fff; }
    .pv thead { background: var(--pv-primario); color: #fff; }
    .pv th { padding: 6px; text-align: left; border-bottom: 2px solid var(--pv-dorado-claro); font-weight: 600; text-transform: uppercase; font-size: 9px; }
    .pv td { padding: 6px; border-bottom: 1px solid #E2E8F0; }
    .pv-btns { display: flex; gap: 6px; margin-top: 10px; }
    .pv-btn { background: var(--pv-primario); color: #fff; border-radius: 5px; padding: 5px 10px; font-size: 10px; font-weight: 600; }
    .pv-btn.hover { background: var(--pv-primario-oscuro); }
    .pv-btn.guinda { background: var(--pv-acento); }

    @media (max-width: 1200px) { .ap-grid { grid-template-columns: 1fr; } .preview { position: static; } }
    @media (max-width: 700px) { .fuentes, .col-tabla .campos { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
<div class="app-layout">

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="sidebar-logo">
        <div class="logo-mark">AT</div>
        <div class="logo-text">
          <span class="logo-name">AlmacenaTec</span>
          <span class="logo-sub">TecNM Saltillo</span>
        </div>
      </div>
    </div>
    <?php menuLateral(); /* menú único: includes/menu.php */ ?>
    <div class="sidebar-footer"><i class="bi bi-geo-alt-fill me-1"></i> TecNM · Campus Saltillo</div>
  </aside>

  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

  <div class="main-wrapper" id="mainWrapper">
    <header class="topbar">
      <button class="topbar-toggle" onclick="toggleSidebar()"><i class="bi bi-list" style="font-size:22px"></i></button>
      <div class="topbar-info">
        <h1><i class="bi bi-palette me-2" style="color:#1B396A"></i>Apariencia</h1>
        <div class="topbar-breadcrumb"><a href="../home/index.php">Inicio</a> &rsaquo; Administración &rsaquo; Apariencia</div>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
        <span style="font-size:13px;color:#475569"><i class="bi bi-person-circle me-1"></i><?= $h($_SESSION['usuario_nombre'] ?? 'Usuario') ?></span>
        <a href="<?= BASE_PATH ?>logout.php" class="btn-accent-brand" style="padding:6px 12px;font-size:12px"><i class="bi bi-box-arrow-right me-1"></i> Salir</a>
      </div>
    </header>

    <main class="content">
      <div class="page-header">
        <h2><i class="bi bi-palette me-2" style="color:#1B396A"></i>Apariencia del sistema</h2>
      </div>
      <p class="ap-nota" style="margin-bottom:18px">
        Cambia los colores, los tipos de letra y los nombres de las columnas. Los cambios se ven en todo el sistema y para todos los usuarios,
        y se quedan así hasta que se vuelvan a cambiar. La distribución de las pantallas no cambia.
      </p>

      <div class="ap-grid">
        <div>
          <section class="ap-card">
            <header>
              <h3><i class="bi bi-droplet-half"></i>Colores</h3>
              <button type="button" class="btn-ap" onclick="restablecerSeccion('colores')"><i class="bi bi-arrow-counterclockwise"></i> Colores originales</button>
            </header>
            <div class="cuerpo">
              <div class="colores">
                <?php foreach (APARIENCIA_COLORES as $clave => [$original, $etiqueta, $descripcion]): ?>
                <div class="color-item">
                  <input type="color" data-color="<?= $h($clave) ?>" value="<?= $h($actual['colores'][$clave]) ?>" aria-label="<?= $h($etiqueta) ?>">
                  <div class="info">
                    <b><?= $h($etiqueta) ?> <span class="modificado" data-mod="<?= $h($clave) ?>"></span></b>
                    <small><?= $h($descripcion) ?></small>
                    <code data-hex="<?= $h($clave) ?>"><?= $h($actual['colores'][$clave]) ?></code>
                    <code style="color:#94A3B8"> · original <?= $h($original) ?></code>
                  </div>
                  <button type="button" class="btn-mini" title="Volver a <?= $h($original) ?>" onclick="restablecerColor('<?= $h($clave) ?>')"><i class="bi bi-arrow-counterclockwise"></i></button>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </section>

          <section class="ap-card">
            <header>
              <h3><i class="bi bi-fonts"></i>Tipos de letra</h3>
              <button type="button" class="btn-ap" onclick="restablecerSeccion('fuentes')"><i class="bi bi-arrow-counterclockwise"></i> Letras originales</button>
            </header>
            <div class="cuerpo fuentes">
              <?php foreach (['titulos' => 'Títulos y encabezados', 'texto' => 'Texto general'] as $clave => $etiqueta): ?>
              <div>
                <label class="form-label" for="fuente-<?= $clave ?>"><?= $h($etiqueta) ?> <span style="color:#94A3B8;font-weight:400">(original: <?= $h(APARIENCIA_FUENTES_DEFECTO[$clave]) ?>)</span></label>
                <select class="form-select" id="fuente-<?= $clave ?>" data-fuente="<?= $clave ?>">
                  <?php foreach (APARIENCIA_FUENTES as $f): ?>
                  <option value="<?= $h($f) ?>" style="font-family:'<?= $h($f) ?>'" <?= $actual['fuentes'][$clave] === $f ? 'selected' : '' ?>><?= $h($f) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="muestra-fuente" data-muestra="<?= $clave ?>" data-tema-ignorar>AlmacenaTec — Inventario 2026 · Ññ Áé 0123</div>
              </div>
              <?php endforeach; ?>
            </div>
          </section>

          <section class="ap-card">
            <header>
              <h3><i class="bi bi-layout-three-columns"></i>Nombres de columnas</h3>
              <button type="button" class="btn-ap" onclick="restablecerSeccion('columnas')"><i class="bi bi-arrow-counterclockwise"></i> Todos los nombres originales</button>
            </header>
            <div class="cuerpo">
              <p class="ap-nota">
                <strong>1.</strong> Elige la sección y la pantalla donde está la tabla.
                <strong>2.</strong> Escribe el nombre nuevo debajo del nombre actual de cada columna (déjalo vacío para conservar el original).
              </p>
              <label class="form-label" for="paginaColumnas" style="margin:12px 0 4px;font-weight:600;font-size:13px">¿Qué tabla quieres editar?</label>
              <select class="form-select" id="paginaColumnas" style="max-width:520px">
                <?php foreach ($secciones as $seccion => $pantallas): ?>
                <optgroup label="<?= $h($seccion) ?>">
                  <?php foreach ($pantallas as $ruta => $p): $n = array_sum(array_map(fn($t) => count($t['columnas']), $p['tablas'])); ?>
                  <option value="<?= $h($ruta) ?>"><?= $h($seccion) ?> › <?= $h($p['nombre']) ?> (<?= $n ?> columnas)</option>
                  <?php endforeach; ?>
                </optgroup>
                <?php endforeach; ?>
              </select>
              <div class="col-pantalla-info" id="pantallaInfo"></div>
              <div class="columnas-lista" id="columnasLista" data-tema-ignorar></div>
            </div>
          </section>

          <section class="ap-card">
            <header><h3><i class="bi bi-clock-history"></i>Historial de cambios</h3></header>
            <div class="cuerpo" style="padding:0">
              <?php if (!$historial): ?>
              <p class="ap-nota" style="padding:16px 20px">Todavía no hay cambios: se usa la apariencia original.</p>
              <?php else: ?>
              <table class="historial">
                <?php foreach ($historial as $i => $v): ?>
                <tr class="<?= $i === 0 ? 'activa' : '' ?>">
                  <td style="white-space:nowrap"><?= date('d/m/Y H:i', strtotime($v['created_at'])) ?></td>
                  <td><?= $h($v['descripcion']) ?><?= $i === 0 ? ' <b style="color:#059669">· en uso</b>' : '' ?></td>
                  <td style="color:#807E82"><?= $h($v['usuario_nombre'] ?? '') ?></td>
                  <td style="text-align:right"><?php if ($i > 0): ?><button type="button" class="btn-ap" style="padding:5px 10px;font-size:12px" onclick="accion('usar_version', {id: <?= (int)$v['id'] ?>}, '¿Volver a usar la apariencia guardada el <?= date('d/m/Y H:i', strtotime($v['created_at'])) ?>?')">Usar esta</button><?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
              </table>
              <?php endif; ?>
            </div>
          </section>

          <div class="acciones-ap">
            <button type="button" class="btn-ap principal" id="btnGuardar" onclick="guardar()" disabled><i class="bi bi-save"></i> Guardar cambios</button>
            <button type="button" class="btn-ap" onclick="accion('deshacer', {}, '¿Regresar a la apariencia anterior? Se quitará el último cambio guardado.')" <?= $historial ? '' : 'disabled' ?>><i class="bi bi-arrow-90deg-left"></i> Regresar a la anterior</button>
            <button type="button" class="btn-ap" onclick="accion('original', {}, '¿Restaurar los colores, letras y nombres originales del sistema? Podrás regresar a la versión actual desde el historial.')"><i class="bi bi-arrow-counterclockwise"></i> Restaurar todo lo original</button>
            <span class="pendiente" id="pendiente"></span>
          </div>
        </div>

        <aside class="preview">
          <div class="ap-card" style="margin-bottom:0">
            <header><h3><i class="bi bi-eye"></i>Vista previa</h3></header>
            <div class="cuerpo">
              <style data-tema-ignorar id="pvVars"></style>
              <div class="pv" data-tema-ignorar>
                <div class="pv-layout">
                  <div class="pv-side">
                    <div class="logo">AT</div>
                    <div class="item act">Inicio</div>
                    <div class="item">Activo Fijo</div>
                    <div class="item">Compras</div>
                    <div class="item">Productos</div>
                  </div>
                  <div class="pv-main">
                    <div class="pv-top"><h4>Control de Compras</h4><span class="pv-salir">Salir</span></div>
                    <div class="pv-body">
                      <div class="pv-titulo"><i class="bi bi-cart-check"></i> Lista de Compras</div>
                      <table>
                        <thead><tr><th id="pvTh1">No. Orden</th><th id="pvTh2">Factura</th><th id="pvTh3">Pagado</th></tr></thead>
                        <tbody>
                          <tr><td>OC-0012</td><td>F-881</td><td>✅</td></tr>
                          <tr><td>OC-0013</td><td>F-902</td><td>⏳</td></tr>
                        </tbody>
                      </table>
                      <div class="pv-btns">
                        <span class="pv-btn">Botón</span>
                        <span class="pv-btn hover">Al pasar el cursor</span>
                        <span class="pv-btn guinda">Eliminar</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <p class="ap-nota" style="margin-top:10px">La vista previa muestra los cambios sin guardar. Al guardar se aplican en todo el sistema.</p>
            </div>
          </div>
        </aside>
      </div>
    </main>
  </div>
</div>

<script src="../js/bootstrap.bundle.min.js"></script>
<script>
  function toggleSidebar(){const s=document.getElementById('sidebar'),o=document.getElementById('sidebarOverlay'),w=document.getElementById('mainWrapper');if(window.innerWidth<=1100){const open=s.classList.toggle('open');o.classList.toggle('visible',open);}else{s.classList.toggle('collapsed');w.classList.toggle('sidebar-hidden');}}
  function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('visible');}

  const DEFECTO = <?= json_encode($defecto, JSON_UNESCAPED_UNICODE) ?>;
  const GUARDADO = <?= json_encode($actual, JSON_UNESCAPED_UNICODE) ?>;
  const PAGINAS = <?= json_encode($paginas, JSON_UNESCAPED_UNICODE) ?>;
  const borrador = JSON.parse(JSON.stringify(GUARDADO));
  let saliendo = false;
  if (Array.isArray(borrador.columnas)) borrador.columnas = {};

  const pila = f => `'${f}', ${['Georgia', 'Merriweather', 'Playfair Display'].includes(f) ? 'serif' : 'sans-serif'}`;
  const igual = (a, b) => JSON.stringify(ordenar(a)) === JSON.stringify(ordenar(b));
  function ordenar(o) {
    if (Array.isArray(o)) return o.length ? o.map(ordenar) : {};
    if (o && typeof o === 'object') return Object.keys(o).sort().reduce((r, k) => (r[k] = ordenar(o[k]), r), {});
    return o;
  }

  function pintarPrevia() {
    const c = borrador.colores, f = borrador.fuentes;
    document.getElementById('pvVars').textContent = `.pv{
      --pv-primario:${c.primario};--pv-primario-oscuro:${c.primario_oscuro};--pv-dorado:${c.dorado};
      --pv-dorado-claro:${c.dorado_claro};--pv-acento:${c.acento};--pv-fondo:${c.fondo};--pv-texto:${c.texto};
      --pv-texto-f:${pila(f.texto)};--pv-titulos-f:${pila(f.titulos)};}`;
    const col = borrador.columnas['orden_compra/compras.php'] || {};
    document.getElementById('pvTh1').textContent = col['No. Orden'] || 'No. Orden';
    document.getElementById('pvTh2').textContent = col['Factura'] || 'Factura';
    document.getElementById('pvTh3').textContent = col['Pagado'] || 'Pagado';

    document.querySelectorAll('[data-color]').forEach(inp => {
      const k = inp.dataset.color;
      inp.value = c[k].toLowerCase();
      document.querySelector(`[data-hex="${k}"]`).textContent = c[k];
      document.querySelector(`[data-mod="${k}"]`).textContent = c[k].toUpperCase() !== DEFECTO.colores[k].toUpperCase() ? '· modificado' : '';
    });
    document.querySelectorAll('[data-fuente]').forEach(sel => {
      sel.value = f[sel.dataset.fuente];
      document.querySelector(`[data-muestra="${sel.dataset.fuente}"]`).style.fontFamily = pila(f[sel.dataset.fuente]);
    });

    const cambios = !igual(borrador, GUARDADO);
    document.getElementById('btnGuardar').disabled = !cambios;
    document.getElementById('pendiente').textContent = cambios ? '● Hay cambios sin guardar' : '';
  }

  function pintarColumnas() {
    const pagina = document.getElementById('paginaColumnas').value;
    const pantalla = PAGINAS[pagina];
    const mapa = borrador.columnas[pagina] || {};
    const cont = document.getElementById('columnasLista');
    const info = document.getElementById('pantallaInfo');
    cont.innerHTML = '';
    info.innerHTML = '';
    if (!pantalla) return;
    if (pantalla.menu) {
      info.innerHTML = '<i class="bi bi-signpost-2"></i> Dónde está: <strong></strong>';
      info.querySelector('strong').textContent = pantalla.menu;
    }
    if (pantalla.tablas.length > 1) {
      const aviso = document.createElement('p');
      aviso.className = 'ap-nota';
      aviso.style.marginBottom = '10px';
      aviso.textContent = 'Esta pantalla tiene ' + pantalla.tablas.length + ' tablas. Si un nombre se repite en varias, aparece una sola vez y el cambio se aplica en todas.';
      cont.appendChild(aviso);
    }
    let i = 0;
    pantalla.tablas.forEach(tabla => {
      const caja = document.createElement('div');
      caja.className = 'col-tabla';
      caja.innerHTML = '<h4><i class="bi bi-table"></i><span></span></h4><div class="campos"></div>';
      caja.querySelector('h4 span').textContent = 'Tabla: ' + tabla.titulo;
      const campos = caja.querySelector('.campos');
      cont.appendChild(caja);
      tabla.columnas.forEach(original => {
      const div = document.createElement('div');
      const id = 'col-' + (i++);
      div.innerHTML = `<label for="${id}"></label><input type="text" class="form-control" id="${id}" maxlength="60">`;
      div.querySelector('label').textContent = 'Columna "' + original + '"';
      const inp = div.querySelector('input');
      inp.placeholder = original;
      inp.value = mapa[original] || '';
      inp.classList.toggle('cambiada', !!mapa[original]);
      inp.addEventListener('input', () => {
        const v = inp.value.trim();
        borrador.columnas[pagina] = borrador.columnas[pagina] || {};
        if (v && v !== original) borrador.columnas[pagina][original] = v;
        else delete borrador.columnas[pagina][original];
        if (!Object.keys(borrador.columnas[pagina]).length) delete borrador.columnas[pagina];
        inp.classList.toggle('cambiada', !!(v && v !== original));
        pintarPrevia();
      });
      campos.appendChild(div);
      });
    });
  }

  function restablecerColor(k) { borrador.colores[k] = DEFECTO.colores[k]; pintarPrevia(); }
  function restablecerSeccion(s) {
    borrador[s] = JSON.parse(JSON.stringify(s === 'columnas' ? {} : DEFECTO[s]));
    pintarPrevia();
    if (s === 'columnas') pintarColumnas();
  }

  async function enviar(datos) {
    const res = await fetch('<?= BASE_PATH ?>handlers/guardar_apariencia.php', { method: 'POST', body: new URLSearchParams(datos) });
    try { return await res.json(); } catch (e) { return { ok: false, error: 'Respuesta inesperada del servidor.' }; }
  }

  async function guardar(destino) {
    const r = await enviar({ accion: 'guardar', datos: JSON.stringify(borrador) });
    if (!r.ok) { alert('❌ ' + r.error); return false; }
    saliendo = true;
    Avisos.exito('La apariencia se guardó y ya se aplica en todas las pantallas.');
    if (destino) location.href = destino; else location.reload();
    return true;
  }

  async function accion(nombre, extra, pregunta) {
    if (!igual(borrador, GUARDADO) && !(await Avisos.confirmar('Tienes cambios sin guardar que se perderán. ¿Continuar?', { titulo: 'Cambios sin guardar', aceptar: 'Continuar' }))) return;
    if (!(await Avisos.confirmar(pregunta, { aceptar: 'Sí, continuar' }))) return;
    const r = await enviar({ accion: nombre, ...extra });
    if (!r.ok) return alert('❌ ' + r.error);
    saliendo = true;
    location.reload();
  }

  document.querySelectorAll('[data-color]').forEach(inp => inp.addEventListener('input', () => {
    borrador.colores[inp.dataset.color] = inp.value.toUpperCase();
    pintarPrevia();
  }));
  document.querySelectorAll('[data-fuente]').forEach(sel => sel.addEventListener('change', () => {
    borrador.fuentes[sel.dataset.fuente] = sel.value;
    pintarPrevia();
  }));
  document.getElementById('paginaColumnas').addEventListener('change', pintarColumnas);
  // Salir por un enlace (menú, Inicio, Salir) con cambios sin guardar: pregunta con la ventana de la aplicación
  document.addEventListener('click', async e => {
    const a = e.target.closest('a[href]');
    if (!a || saliendo || igual(borrador, GUARDADO)) return;
    const href = a.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || a.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    e.preventDefault();
    const r = await Avisos.confirmar('Hiciste cambios en la apariencia que todavía no guardas.', {
      titulo: 'Cambios sin guardar', icono: 'bi-palette-fill',
      aceptar: 'Guardar y salir', extra: 'Salir sin guardar', cancelar: 'Seguir editando',
    });
    if (r === true) await guardar(a.href);
    else if (r === 'extra') { saliendo = true; location.href = a.href; }
  }, true);
  // Cerrar la pestaña o recargar: ahí el navegador solo permite su propio aviso
  window.addEventListener('beforeunload', e => { if (!saliendo && !igual(borrador, GUARDADO)) { e.preventDefault(); e.returnValue = ''; } });

  pintarColumnas();
  pintarPrevia();
</script>
</body>
</html>
