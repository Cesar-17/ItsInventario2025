<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/piezas.php';
asegurarTablaPiezas($pdo);
$unidades   = getUnidadesMedida($pdo);
$categorias = getCategoriasInventario($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Capturar Producto — AlmacenaTec</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
  <style>
    .form-section-title {
      font-size: 11px; font-weight: 700; text-transform: uppercase;
      letter-spacing: 1px; color: var(--c-text-muted);
      padding: 18px 0 8px; border-bottom: 1px solid var(--c-border);
      margin-bottom: 16px;
    }
    .form-section-title i { color: var(--c-primary); }
    .tipo-badge {
      display: inline-block; padding: 3px 10px; border-radius: 20px;
      font-size: 11.5px; font-weight: 600; margin-top: 6px;
    }
    .tipo-badge.activo     { background: rgba(27,57,106,.1);  color: var(--c-primary); }
    .tipo-badge.consumible { background: rgba(22,163,74,.1);  color: var(--c-success); }
    .tipo-badge.herramienta { background: #fef3c7; color: #b45309; }
    .cat-fila select.cat-tipo { width:auto; font-size:12px; padding:2px 24px 2px 8px; border-radius:20px; border:1px solid var(--c-border); }
    #barcodeSection { background:#f8faff; border-radius:10px; padding:20px; border:1px solid var(--c-border); margin-top:20px; }
    .barcode-card { text-align:center; padding:16px; background:#fff; border-radius:8px; border:1px solid var(--c-border); }
    .btn-cat-admin { background:none; border:none; padding:0 0 6px; font-size:12.5px; font-weight:600; color:var(--c-primary); cursor:pointer; }
    .btn-cat-admin:hover { text-decoration:underline; }
    .cat-lista { border:1px solid var(--c-border); border-radius:8px; max-height:340px; overflow-y:auto; }
    .cat-fila { display:flex; align-items:center; gap:10px; padding:9px 12px; border-bottom:1px solid var(--c-border); }
    .cat-fila:last-child { border-bottom:none; }
    .cat-fila .cat-nombre { flex:1; min-width:0; font-weight:600; font-size:13.5px; }
    .cat-fila .cat-usos { font-size:11.5px; color:var(--c-text-muted); white-space:nowrap; }
    .cat-fila button { border:1px solid var(--c-border); background:#fff; border-radius:6px; padding:3px 8px; font-size:13px; }
    .cat-fila button.borrar { color:#9B2247; }
    .cat-fila button:disabled { opacity:.4; cursor:not-allowed; }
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
        <h1>Capturar Producto</h1>
        <div class="topbar-breadcrumb">
          <a href="../home/index.php">Inicio</a> &rsaquo;
          <a href="../productos/main_productos.php">Productos</a> &rsaquo; Capturar
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
        <span style="font-size:13px;color:var(--c-text-md)"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?></span>
        <a href="<?= BASE_PATH ?>logout.php" class="btn-accent-brand" style="padding:6px 12px;font-size:12px"><i class="bi bi-box-arrow-right me-1"></i> Salir</a>
      </div>
    </header>

    <main class="content">

      <?php
      $grupo = null;
      if (isset($_GET['ok'], $_GET['producto_id'])) {
          $stmt = $pdo->prepare("SELECT id, codigo_barras, descripcion, stock_actual FROM productos WHERE id = ?");
          $stmt->execute([(int)$_GET['producto_id']]);
          $grupo = $stmt->fetch(PDO::FETCH_ASSOC);
      }
      $agregadas = (int)($_GET['agregadas'] ?? 0);
      ?>

      <?php if (!empty($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($_GET['error']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>

      <?php if ($grupo): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?php if (isset($_GET['existente'])): ?>
          Se agregaron <strong><?= $agregadas ?></strong> piezas al grupo existente <strong><?= htmlspecialchars($grupo['descripcion']) ?></strong>.
        <?php else: ?>
          Producto <strong><?= htmlspecialchars($grupo['descripcion']) ?></strong> registrado con <strong><?= $agregadas ?></strong> piezas.
        <?php endif; ?>
        Ahora hay <strong><?= (int)$grupo['stock_actual'] ?></strong> disponibles.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>

      <div id="barcodeSection">
        <div class="row g-3 align-items-center">
          <div class="col-md-4">
            <div class="barcode-card">
              <svg class="barcode-svg" data-code="<?= htmlspecialchars($grupo['codigo_barras']) ?>"></svg>
              <div style="font-size:12px;margin-top:6px;font-weight:600"><?= htmlspecialchars($grupo['codigo_barras']) ?></div>
              <div style="font-size:11px;color:var(--c-text-muted)">Código del grupo</div>
            </div>
          </div>
          <div class="col-md-8">
            <h5 style="font-weight:700;margin-bottom:8px"><i class="bi bi-upc-scan me-2" style="color:var(--c-primary)"></i>Códigos de las piezas</h5>
            <p style="font-size:13px;color:var(--c-text-md);margin-bottom:12px">Cada pieza tiene su propio código de barras. Ábrelos para verlos o imprimir las etiquetas.</p>
            <a href="piezas.php?id=<?= (int)$grupo['id'] ?>" target="_blank" class="btn-primary-brand"><i class="bi bi-box-arrow-up-right me-1"></i> Ver códigos de las piezas</a>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <div class="page-header" style="margin-top:<?= $grupo ? '16px' : '0' ?>">
        <h2><i class="bi bi-plus-circle me-2" style="color:var(--c-primary)"></i>Nuevo Producto</h2>
        <a href="../productos/main_productos.php" class="btn-outline-brand"><i class="bi bi-arrow-left me-1"></i> Volver</a>
      </div>

      <form method="POST" action="<?= BASE_PATH ?>handlers/save_producto.php" id="formProducto">
        <div class="card-panel">
          <div class="card-panel-header">
            <h3><i class="bi bi-box-seam me-2" style="color:var(--c-primary)"></i>Datos del producto</h3>
          </div>
          <div style="padding:20px 24px">

            <div class="form-section-title"><i class="bi bi-tag me-1"></i>Clasificación</div>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                  <label class="form-label" for="categoria_id">Categoría <span class="text-danger">*</span></label>
                  <?php if (esAdmin()): ?>
                  <button type="button" class="btn-cat-admin" data-bs-toggle="modal" data-bs-target="#modalCategorias">
                    <i class="bi bi-pencil-square"></i> Administrar categorías
                  </button>
                  <?php endif; ?>
                </div>
                <select name="categoria_id" id="categoria_id" class="form-select" required onchange="updateTipoBadge(this)">
                  <option value="">— Seleccionar categoría —</option>
                  <?php foreach ($categorias as $cat): ?>
                  <option value="<?= $cat['id'] ?>" data-tipo="<?= htmlspecialchars($cat['tipo'] ?? '') ?>">
                    <?= htmlspecialchars($cat['nombre']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
                <div id="tipoBadge"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Unidad de medida <span class="text-danger">*</span></label>
                <select name="unidad_medida_id" class="form-select" required>
                  <option value="">— Seleccionar —</option>
                  <?php foreach ($unidades as $u): ?>
                  <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nombre']) ?> (<?= htmlspecialchars($u['abreviatura']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-section-title"><i class="bi bi-info-circle me-1"></i>Descripción</div>
            <div class="row g-3 mb-3">
              <div class="col-md-12">
                <label class="form-label">Descripción <span class="text-danger">*</span></label>
                <input type="text" name="descripcion" class="form-control" placeholder="Descripción completa del producto" required maxlength="255">
              </div>
              <div class="col-md-6">
                <label class="form-label">Marca</label>
                <input type="text" name="marca" class="form-control" placeholder="Marca del producto" maxlength="100">
              </div>
              <div class="col-md-6">
                <label class="form-label">Modelo</label>
                <input type="text" name="modelo" class="form-control" placeholder="Modelo / referencia" maxlength="100">
              </div>
            </div>

            <div class="form-section-title"><i class="bi bi-graph-up me-1"></i>Inventario y costo</div>
            <div class="row g-3 mb-3">
              <div class="col-md-4">
                <label class="form-label">Cantidad inicial</label>
                <input type="number" name="cantidad" class="form-control" min="1" max="1000" step="1" value="1">
                <small class="text-muted">Se crea un solo grupo con esta cantidad de piezas. Si el producto ya existe, las piezas se suman a su grupo.</small>
              </div>
              <div class="col-md-4">
                <label class="form-label">Stock mínimo</label>
                <input type="number" name="stock_minimo" class="form-control" min="0" value="0">
              </div>
              <div class="col-md-4">
                <label class="form-label">Costo promedio</label>
                <div class="input-group">
                  <span class="input-group-text">$</span>
                  <input type="number" name="costo_promedio" class="form-control" min="0" step="0.01" value="0.00">
                </div>
              </div>
            </div>

            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px">
              <a href="../productos/main_productos.php" class="btn-outline-brand"><i class="bi bi-x-lg me-1"></i> Cancelar</a>
              <button type="submit" class="btn-primary-brand"><i class="bi bi-save me-1"></i> Guardar Producto</button>
            </div>
          </div>
        </div>
      </form>
    </main>
  </div>
</div>

<?php if (esAdmin()): ?>
<div class="modal fade" id="modalCategorias" tabindex="-1" aria-labelledby="tituloCategorias" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="tituloCategorias"><i class="bi bi-tags me-2" style="color:var(--c-primary)"></i>Categorías de productos</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div id="catMensaje" class="alert d-none py-2" style="font-size:13px"></div>

        <form id="formNuevaCategoria" class="mb-3" autocomplete="off">
          <label class="form-label" style="font-weight:600;font-size:13px">Agregar categoría</label>
          <div class="d-flex gap-2 flex-wrap">
            <input type="text" id="catNombre" class="form-control" placeholder="Nombre, p. ej. Papelería" maxlength="150" required style="flex:1;min-width:180px">
            <select id="catTipo" class="form-select" style="width:auto" required>
              <option value="consumible">Consumible</option>
              <option value="activo">Activo fijo</option>
              <option value="herramienta">Herramienta (se presta)</option>
            </select>
            <button type="submit" class="btn-primary-brand"><i class="bi bi-plus-lg"></i> Agregar</button>
          </div>
          <small class="text-muted">Consumible: se gasta con los vales de material (papelería, tornillos…). Activo fijo: bienes que se resguardan (equipo, mobiliario…). Herramienta: se presta con vale de herramienta y regresa al inventario.</small>
        </form>

        <label class="form-label" style="font-weight:600;font-size:13px">Categorías existentes</label>
        <div class="cat-lista" id="catLista"><div class="cat-fila text-muted">Cargando…</div></div>
        <small class="text-muted d-block mt-2">Solo se puede quitar una categoría si ningún producto la usa.</small>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="../js/bootstrap.bundle.min.js"></script>
<script>
  function toggleSidebar(){const s=document.getElementById('sidebar'),o=document.getElementById('sidebarOverlay'),w=document.getElementById('mainWrapper');if(window.innerWidth<=1100){const open=s.classList.toggle('open');o.classList.toggle('visible',open);}else{s.classList.toggle('collapsed');w.classList.toggle('sidebar-hidden');}}
  function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('visible');}

  function updateTipoBadge(sel) {
    const opt = sel.options[sel.selectedIndex];
    const tipo = opt ? opt.dataset.tipo : '';
    const badge = document.getElementById('tipoBadge');
    if (!tipo) { badge.innerHTML = ''; return; }
    const label = { activo: 'Activo Fijo', herramienta: 'Herramienta · se presta y regresa al inventario', consumible: 'Consumible' }[tipo] || tipo;
    badge.innerHTML = `<span class="tipo-badge ${tipo}">${label}</span>`;
  }
<?php if (esAdmin()): ?>

  // ── Administración de categorías (solo admin) ──
  const URL_CATEGORIAS = '<?= BASE_PATH ?>handlers/categorias.php';

  async function categoriasPedir(datos) {
    try {
      const res = await fetch(URL_CATEGORIAS, { method: 'POST', body: new URLSearchParams(datos) });
      return await res.json();
    } catch (e) {
      return { ok: false, error: 'No se pudo conectar con el servidor.' };
    }
  }

  function categoriasMensaje(texto, ok) {
    const m = document.getElementById('catMensaje');
    m.className = 'alert py-2 ' + (ok ? 'alert-success' : 'alert-danger');
    m.textContent = texto;
  }

  // Actualiza la lista del formulario sin perder la categoría elegida.
  function categoriasActualizarSelect(categorias, elegir) {
    const sel = document.getElementById('categoria_id');
    const actual = elegir ? String(elegir) : sel.value;
    sel.innerHTML = '<option value="">— Seleccionar categoría —</option>';
    categorias.forEach(c => {
      const o = document.createElement('option');
      o.value = c.id;
      o.dataset.tipo = c.tipo;
      o.textContent = c.nombre;
      sel.appendChild(o);
    });
    sel.value = categorias.some(c => String(c.id) === actual) ? actual : '';
    updateTipoBadge(sel);
  }

  function categoriasPintar(categorias) {
    const lista = document.getElementById('catLista');
    lista.innerHTML = '';
    if (!categorias.length) {
      lista.innerHTML = '<div class="cat-fila text-muted">No hay categorías. Agrega la primera arriba.</div>';
      return;
    }
    categorias.forEach(c => {
      const fila = document.createElement('div');
      fila.className = 'cat-fila';
      const usos = Number(c.productos);
      fila.innerHTML = `
        <span class="cat-nombre"></span>
        <select class="cat-tipo tipo-badge ${c.tipo}" style="margin:0" title="Tipo de la categoría">
          <option value="consumible" ${c.tipo === 'consumible' ? 'selected' : ''}>Consumible</option>
          <option value="activo" ${c.tipo === 'activo' ? 'selected' : ''}>Activo fijo</option>
          <option value="herramienta" ${c.tipo === 'herramienta' ? 'selected' : ''}>Herramienta</option>
        </select>
        <span class="cat-usos">${usos} producto${usos === 1 ? '' : 's'}</span>
        <button type="button" class="renombrar" title="Cambiar nombre"><i class="bi bi-pencil"></i></button>
        <button type="button" class="borrar" title="${usos ? 'No se puede quitar: la usan ' + usos + ' producto(s)' : 'Quitar categoría'}" ${usos ? 'disabled' : ''}><i class="bi bi-trash"></i></button>`;
      fila.querySelector('.cat-nombre').textContent = c.nombre;

      fila.querySelector('.cat-tipo').addEventListener('change', async e => {
        const nuevo = e.target.value;
        const aviso = nuevo === 'herramienta'
          ? `Los productos de "${c.nombre}" pasarán a ser herramientas: solo se podrán prestar con Vale de Herramienta y regresarán al inventario. ¿Continuar?`
          : `Los productos de "${c.nombre}" dejarán de ser herramientas${c.tipo === 'herramienta' ? ' y ya no aparecerán en el Vale de Herramienta' : ''}. ¿Continuar?`;
        if (usos && !(await Avisos.confirmar(aviso, { titulo: 'Cambiar tipo de categoría', aceptar: 'Sí, cambiar' }))) { e.target.value = c.tipo; return; }
        const r = await categoriasPedir({ accion: 'cambiar_tipo', id: c.id, tipo: nuevo });
        categoriasMensaje(r.ok ? r.mensaje : r.error, r.ok);
        if (r.ok) { categoriasPintar(r.categorias); categoriasActualizarSelect(r.categorias); }
        else e.target.value = c.tipo;
      });
      fila.querySelector('.renombrar').addEventListener('click', async () => {
        const nuevo = await Avisos.pedir('Nuevo nombre para la categoría:', c.nombre, { titulo: 'Renombrar categoría', aceptar: 'Guardar' });
        if (nuevo === null || nuevo.trim() === '' || nuevo.trim() === c.nombre) return;
        const r = await categoriasPedir({ accion: 'renombrar', id: c.id, nombre: nuevo });
        categoriasMensaje(r.ok ? r.mensaje : r.error, r.ok);
        if (r.ok) { categoriasPintar(r.categorias); categoriasActualizarSelect(r.categorias); }
      });

      fila.querySelector('.borrar').addEventListener('click', async () => {
        if (!(await Avisos.confirmar(`¿Quitar la categoría "${c.nombre}"? Esta acción no se puede deshacer.`, { peligro: true, aceptar: 'Sí, quitar' }))) return;
        const r = await categoriasPedir({ accion: 'eliminar', id: c.id });
        categoriasMensaje(r.ok ? r.mensaje : r.error, r.ok);
        if (r.ok) { categoriasPintar(r.categorias); categoriasActualizarSelect(r.categorias); }
      });
      lista.appendChild(fila);
    });
  }

  document.getElementById('modalCategorias').addEventListener('show.bs.modal', async () => {
    document.getElementById('catMensaje').className = 'alert d-none py-2';
    const r = await categoriasPedir({ accion: 'listar' });
    if (r.ok) categoriasPintar(r.categorias);
    else categoriasMensaje(r.error, false);
  });

  document.getElementById('formNuevaCategoria').addEventListener('submit', async e => {
    e.preventDefault();
    const nombre = document.getElementById('catNombre');
    const r = await categoriasPedir({ accion: 'agregar', nombre: nombre.value, tipo: document.getElementById('catTipo').value });
    categoriasMensaje(r.ok ? r.mensaje + ' Ya está seleccionada en el formulario.' : r.error, r.ok);
    if (r.ok) {
      nombre.value = '';
      categoriasPintar(r.categorias);
      categoriasActualizarSelect(r.categorias, r.id);
    }
  });
<?php endif; ?>

  // Render barcodes after load
  document.addEventListener('DOMContentLoaded', function() {
    if (typeof JsBarcode !== 'undefined') {
      document.querySelectorAll('.barcode-svg[data-code]').forEach(function(el) {
        try {
          JsBarcode(el, el.dataset.code, {format:'CODE128',width:2,height:50,displayValue:false});
        } catch(e) { console.error('Barcode error', e); }
      });
    }
  });

</script>
</body>
</html>
