<?php
require_once __DIR__ . '/../includes/auth.php';
if (!puedeVerProductos()) {
    header('Location: ' . BASE_PATH . 'home/index.php?error=acceso_denegado');
    exit;
}
$rol = $_SESSION['usuario_rol'] ?? 'usuario';
$soloProductos = in_array($rol, ['almacenista', 'mantenimiento']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventario — AlmacenaTec</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <style>
    .tabla-titulo {
      font-family: 'Poppins', sans-serif; font-size: 18px; font-weight: 700; color: #1B396A;
      margin-bottom: 16px; display: flex; align-items: center; gap: 10px;
      padding-bottom: 10px; border-bottom: 3px solid #E6D194;
    }
    .tabla-titulo i { color: #A57F2C; font-size: 22px; }
    .tabla-titulo small { font-size: 13px; font-weight: 400; color: #475569; margin-left: 8px; }

    .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 22px; }
    .kpi {
      background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 16px 18px;
      display: flex; flex-direction: column; gap: 4px; cursor: default; text-align: left;
      border-left: 4px solid #1B396A; font-family: 'Inter', sans-serif;
    }
    button.kpi { cursor: pointer; transition: all .2s; }
    button.kpi:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(27,57,106,.12); }
    button.kpi.activo { box-shadow: 0 0 0 3px rgba(27,57,106,.18); }
    .kpi-label { font-size: 11px; font-weight: 700; color: #807E82; text-transform: uppercase; letter-spacing: .5px; }
    .kpi-valor { font-family: 'Poppins', sans-serif; font-size: 26px; font-weight: 700; color: #161A1D; line-height: 1.1; }
    .kpi-sub { font-size: 12px; color: #475569; }
    .kpi.agotado { border-left-color: #9B2247; } .kpi.agotado .kpi-valor { color: #9B2247; }
    .kpi.critico { border-left-color: #dc2626; } .kpi.critico .kpi-valor { color: #dc2626; }
    .kpi.bajo { border-left-color: #d97706; } .kpi.bajo .kpi-valor { color: #b45309; }
    .kpi.valor { border-left-color: #A57F2C; }

    .card-header-almacenatec {
      display: flex; justify-content: space-between; align-items: center; padding: 16px 20px;
      background: #FFFFFF; border-bottom: 1px solid #E2E8F0; flex-wrap: wrap; gap: 12px;
    }
    .card-header-almacenatec h3 { font-family: 'Poppins', sans-serif; font-size: 15px; font-weight: 700; color: #1B396A; margin: 0; }
    .card-header-almacenatec h3 i { color: #A57F2C; margin-right: 8px; }
    .filtros { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .search-almacenatec { position: relative; display: inline-flex; align-items: center; }
    .search-almacenatec i { position: absolute; left: 12px; color: #807E82; }
    .search-almacenatec input, .filtros select {
      padding: 8px 12px; border: 1.5px solid #E2E8F0; border-radius: 8px; font-size: 13px;
      font-family: 'Inter', sans-serif; background: #FFFFFF; color: #161A1D;
    }
    .search-almacenatec input { padding-left: 36px; min-width: 220px; }
    .search-almacenatec input:focus, .filtros select:focus { outline: none; border-color: #1B396A; box-shadow: 0 0 0 3px rgba(27,57,106,.1); }

    .table-almacenatec { width: 100%; border-collapse: collapse; font-size: 14px; background: #FFFFFF; }
    .table-almacenatec thead { background: #1B396A; color: #FFFFFF; }
    .table-almacenatec thead th {
      padding: 12px 14px; text-align: left; font-weight: 600; font-size: 12px; text-transform: uppercase;
      letter-spacing: .5px; border-bottom: 3px solid #E6D194; white-space: nowrap;
    }
    .table-almacenatec thead th i { margin-right: 6px; color: #E6D194; }
    .table-almacenatec tbody td { padding: 11px 14px; border-bottom: 1px solid #E2E8F0; color: #161A1D; vertical-align: middle; }
    .table-almacenatec tbody tr:hover { background: #F4F6F9; }
    .table-almacenatec tbody tr.fila-agotado { background: rgba(155,34,71,.04); }
    .table-almacenatec tbody tr.fila-critico { background: rgba(220,38,38,.04); }
    .table-almacenatec .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .producto-nombre { font-weight: 600; font-size: 13.5px; }
    .producto-sub { font-size: 11.5px; color: #475569; }
    .producto-codigo { font-size: 11px; color: #807E82; font-family: monospace; }

    .stock-num { font-family: 'Poppins', sans-serif; font-weight: 700; font-size: 16px; color: #1B396A; }
    .stock-barra { height: 6px; background: #E2E8F0; border-radius: 4px; margin-top: 6px; min-width: 110px; overflow: hidden; }
    .stock-barra span { display: block; height: 100%; border-radius: 4px; }
    .stock-barra .ok { background: #059669; } .stock-barra .bajo { background: #d97706; }
    .stock-barra .critico { background: #dc2626; } .stock-barra .agotado { background: #9B2247; }

    .badge-estado {
      display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px;
      font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; white-space: nowrap;
    }
    .badge-estado.ok { background: #d1fae5; color: #059669; }
    .badge-estado.bajo { background: #fef3c7; color: #b45309; }
    .badge-estado.critico { background: #fee2e2; color: #dc2626; }
    .badge-estado.agotado { background: rgba(155,34,71,.12); color: #9B2247; }
    .faltante { font-size: 12px; }
    .faltante.rojo { color: #dc2626; font-weight: 600; }
    .faltante.verde { color: #059669; }
    .vacio { text-align: center; color: #807E82; padding: 28px !important; }
    .nota-calculo { font-size: 12px; color: #807E82; padding: 12px 20px; border-top: 1px solid #E2E8F0; }

    .btn-outline-almacenatec {
      background: transparent; color: #1B396A; border: 1.5px solid #1B396A; padding: 8px 16px; border-radius: 6px;
      font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
    }
    .btn-outline-almacenatec:hover { background: #1B396A; color: #FFFFFF; }

    @media (max-width: 768px) {
      .table-almacenatec thead th { font-size: 10px; padding: 8px 10px; }
      .table-almacenatec thead th i { display: none; }
      .table-almacenatec tbody td { font-size: 12px; padding: 8px 10px; }
      .search-almacenatec input { min-width: 150px; }
    }
    @media print {
      .sidebar, .topbar, .filtros, .page-header .acciones, .stock-toast { display: none !important; }
      .main-wrapper { margin: 0 !important; }
    }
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
        <h1><i class="bi bi-clipboard-data me-2" style="color:#1B396A"></i>Inventario</h1>
        <div class="topbar-breadcrumb"><a href="../home/index.php">Inicio</a> &rsaquo; <a href="main_productos.php">Productos</a> &rsaquo; Inventario</div>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
        <span style="font-size:13px;color:#475569"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?></span>
        <a href="<?= BASE_PATH ?>logout.php" class="btn-accent-brand" style="padding:6px 12px;font-size:12px"><i class="bi bi-box-arrow-right me-1"></i> Salir</a>
      </div>
    </header>

    <main class="content">
      <div class="page-header">
        <h2><i class="bi bi-clipboard-data me-2" style="color:#1B396A"></i>Inventario actual</h2>
        <div class="acciones" style="display:flex;gap:8px;flex-wrap:wrap">
          <button class="btn-outline-almacenatec" onclick="cargarInventario()"><i class="bi bi-arrow-clockwise"></i> Actualizar</button>
          <button class="btn-outline-almacenatec" onclick="exportarCSV()"><i class="bi bi-download"></i> Exportar CSV</button>
          <button class="btn-outline-almacenatec" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
        </div>
      </div>

      <div class="kpi-grid">
        <button type="button" class="kpi" data-filtro="todos">
          <span class="kpi-label">Productos en inventario</span>
          <span class="kpi-valor" id="kpiProductos">—</span>
          <span class="kpi-sub" id="kpiUnidades">— unidades en existencia</span>
        </button>
        <div class="kpi valor">
          <span class="kpi-label">Valor del inventario</span>
          <span class="kpi-valor" id="kpiValor">—</span>
          <span class="kpi-sub">Según costo promedio</span>
        </div>
        <button type="button" class="kpi bajo" data-filtro="bajo">
          <span class="kpi-label">Por agotarse</span>
          <span class="kpi-valor" id="kpiBajos">—</span>
          <span class="kpi-sub">Cerca del mínimo</span>
        </button>
        <button type="button" class="kpi critico" data-filtro="critico">
          <span class="kpi-label">En stock mínimo</span>
          <span class="kpi-valor" id="kpiCriticos">—</span>
          <span class="kpi-sub">Hay que reabastecer</span>
        </button>
        <button type="button" class="kpi agotado" data-filtro="agotado">
          <span class="kpi-label">Agotados</span>
          <span class="kpi-valor" id="kpiAgotados">—</span>
          <span class="kpi-sub">Sin existencia</span>
        </button>
      </div>

      <div class="tabla-titulo">
        <i class="bi bi-clipboard-data"></i>
        Existencias
        <small id="generado">Cargando…</small>
      </div>

      <div class="card-panel">
        <div class="card-header-almacenatec">
          <h3><i class="bi bi-table"></i>Stock por producto</h3>
          <div class="filtros">
            <div class="search-almacenatec">
              <i class="bi bi-search"></i>
              <input type="text" id="buscar" placeholder="Nombre, marca, código…">
            </div>
            <select id="filtroEstado">
              <option value="todos">Todos los estados</option>
              <option value="alertas">Solo alertas</option>
              <option value="agotado">Agotados</option>
              <option value="critico">En stock mínimo</option>
              <option value="bajo">Por agotarse</option>
              <option value="ok">Con stock suficiente</option>
            </select>
            <select id="filtroTipo">
              <option value="">Productos y herramientas</option>
              <option value="productos">Solo productos</option>
              <option value="herramientas">Solo herramientas</option>
            </select>
            <select id="filtroCategoria"><option value="">Todas las categorías</option></select>
          </div>
        </div>

        <div style="overflow-x:auto">
          <table class="table-almacenatec">
            <thead>
              <tr>
                <th><i class="bi bi-tag"></i> Producto</th>
                <th><i class="bi bi-folder"></i> Categoría</th>
                <th class="num"><i class="bi bi-box"></i> Stock actual</th>
                <th class="num"><i class="bi bi-arrow-down-circle"></i> Mínimo</th>
                <th><i class="bi bi-hourglass-split"></i> Para agotarse</th>
                <th class="num"><i class="bi bi-graph-down"></i> Consumo 30 días</th>
                <th class="num"><i class="bi bi-cash"></i> Valor</th>
                <th><i class="bi bi-info-circle"></i> Estado</th>
                <?php if (esAdmin()): ?><th><i class="bi bi-gear"></i> Acciones</th><?php endif; ?>
              </tr>
            </thead>
            <tbody id="inventarioBody">
              <tr><td colspan="<?= esAdmin() ? 9 : 8 ?>" class="vacio">Cargando inventario…</td></tr>
            </tbody>
          </table>
        </div>
        <div class="nota-calculo">
          <i class="bi bi-info-circle me-1"></i>
          Los días estimados se calculan con lo que salió en vales (material y herramienta) en los últimos 30 días.
          <strong>Por agotarse</strong>: quedan menos de 1.5 veces el mínimo o menos de 7 días de consumo.
          <strong>En stock mínimo</strong>: el stock llegó al mínimo o está por debajo.
        </div>
      </div>
    </main>
  </div>
</div>

<script src="../js/bootstrap.bundle.min.js"></script>
<script src="../js/alertas_stock.js"></script>
<?php if (esAdmin()): ?><script src="../js/eliminar_registro.js"></script><?php endif; ?>
<script>
  const ENDPOINT = '<?= BASE_PATH ?>includes/get_inventario.php';
  const ETIQUETAS = { ok: 'Suficiente', bajo: 'Por agotarse', critico: 'En mínimo', agotado: 'Agotado' };
  const ICONOS = { ok: 'bi-check-circle-fill', bajo: 'bi-exclamation-circle-fill', critico: 'bi-exclamation-triangle-fill', agotado: 'bi-x-octagon-fill' };
  const ORDEN = { agotado: 0, critico: 1, bajo: 2, ok: 3 };
  const ES_ADMIN = <?= esAdmin() ? 'true' : 'false' ?>;
  const COLUMNAS = ES_ADMIN ? 9 : 8;
  let inventario = [];

  function toggleSidebar(){const s=document.getElementById('sidebar'),o=document.getElementById('sidebarOverlay'),w=document.getElementById('mainWrapper');if(window.innerWidth<=1100){const open=s.classList.toggle('open');o.classList.toggle('visible',open);}else{s.classList.toggle('collapsed');w.classList.toggle('sidebar-hidden');}}
  function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('visible');}

  function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }
  const num = n => Number(n).toLocaleString('es-MX', { maximumFractionDigits: 2 });
  const dinero = n => Number(n).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });

  function textoParaAgotarse(p) {
    const u = escapeHtml(p.unidad_abrev || p.unidad || 'pzas');
    if (p.es_herramienta) {
      // Las herramientas no se consumen: lo importante es cuántas están en el almacén y cuántas prestadas
      let html = `<span class="faltante verde">${num(p.disponibles)} ${u} en almacén</span>`;
      if (p.prestadas > 0) html += `<br><span class="faltante" style="color:#c2410c"><i class="bi bi-box-arrow-up-right"></i> ${num(p.prestadas)} prestadas</span>`;
      if (p.margen <= 0) html += `<br><span class="faltante rojo">${num(-p.margen)} ${u} por debajo del mínimo</span>`;
      return html;
    }
    if (p.stock_actual <= 0) {
      const deficit = p.stock_actual < 0 ? ` · faltan ${num(-p.stock_actual)} ${u} por reponer` : '';
      return `<span class="faltante rojo">Sin existencia${deficit}</span>`;
    }
    let html = p.margen > 0
      ? `<span class="faltante verde">${num(p.margen)} ${u} antes del mínimo</span>`
      : `<span class="faltante rojo">${num(-p.margen)} ${u} por debajo del mínimo</span>`;
    html += p.dias_restantes !== null
      ? `<br><span class="faltante ${p.dias_restantes <= 7 ? 'rojo' : ''}">≈ ${p.dias_restantes} ${p.dias_restantes === 1 ? 'día' : 'días'} de existencia</span>`
      : `<br><span class="faltante" style="color:#807E82">Sin consumo reciente</span>`;
    return html;
  }

  function render() {
    const q = document.getElementById('buscar').value.toLowerCase().trim();
    const estado = document.getElementById('filtroEstado').value;
    const categoria = document.getElementById('filtroCategoria').value;

    const filas = inventario.filter(p => {
      if (estado === 'alertas' && p.estado === 'ok') return false;
      if (!['todos', 'alertas'].includes(estado) && p.estado !== estado) return false;
      if (categoria && p.categoria !== categoria) return false;
      const tipo = document.getElementById('filtroTipo').value;
      if (tipo && (tipo === 'herramientas') !== !!p.es_herramienta) return false;
      if (q && ![p.descripcion, p.marca, p.modelo, p.codigo_barras].some(v => (v || '').toLowerCase().includes(q))) return false;
      return true;
    }).sort((a, b) => ORDEN[a.estado] - ORDEN[b.estado] || a.descripcion.localeCompare(b.descripcion, 'es'));

    document.querySelectorAll('button.kpi').forEach(b => b.classList.toggle('activo', b.dataset.filtro === estado));

    const tbody = document.getElementById('inventarioBody');
    if (!filas.length) {
      tbody.innerHTML = `<tr><td colspan="${COLUMNAS}" class="vacio">${inventario.length ? 'Ningún producto coincide con los filtros.' : 'No hay productos activos registrados.'}</td></tr>`;
      return;
    }
    tbody.innerHTML = filas.map(p => {
      const tope = Math.max(p.stock_minimo * 3, p.stock_actual, 1);
      const pct = Math.max(0, Math.min(100, (p.stock_actual / tope) * 100));
      return `<tr class="fila-${p.estado}">
        <td style="min-width:200px">
          <div class="producto-nombre">${escapeHtml(p.descripcion)}</div>
          <div class="producto-sub">${escapeHtml([p.marca, p.modelo].filter(Boolean).join(' '))}</div>
          <div class="producto-codigo">${escapeHtml(p.codigo_barras || '')}</div>
        </td>
        <td>${escapeHtml(p.categoria || '—')}${p.es_herramienta ? '<br><small style="color:#b45309;font-weight:600"><i class="bi bi-tools"></i> Se presta</small>' : ''}</td>
        <td class="num">
          <span class="stock-num">${num(p.stock_actual)}</span> <small>${escapeHtml(p.unidad_abrev || p.unidad || '')}</small>
          <div class="stock-barra"><span class="${p.estado}" style="width:${pct}%"></span></div>
        </td>
        <td class="num">${num(p.stock_minimo)}</td>
        <td>${textoParaAgotarse(p)}</td>
        <td class="num">${p.es_herramienta ? '<small style="color:#807E82">No se consume</small>' : `${num(p.consumo_periodo)}<br><small style="color:#807E82">${num(p.consumo_diario)}/día</small>`}</td>
        <td class="num">${dinero(p.valor)}</td>
        <td><span class="badge-estado ${p.estado}"><i class="bi ${ICONOS[p.estado]}"></i> ${ETIQUETAS[p.estado]}</span></td>
        ${ES_ADMIN && window.botonEliminar ? `<td>${botonEliminar('producto', p.id, p.descripcion, 'cargarInventario')}</td>` : ''}
      </tr>`;
    }).join('');
  }

  async function cargarInventario() {
    try {
      const res = await fetch(ENDPOINT, { credentials: 'same-origin' });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || 'Error desconocido');
      inventario = data.productos || [];
      const r = data.resumen;
      document.getElementById('kpiProductos').textContent = num(r.total_productos);
      document.getElementById('kpiUnidades').textContent = `${num(r.total_unidades)} unidades en existencia`;
      document.getElementById('kpiValor').textContent = dinero(r.valor_total);
      document.getElementById('kpiBajos').textContent = num(r.bajos);
      document.getElementById('kpiCriticos').textContent = num(r.criticos);
      document.getElementById('kpiAgotados').textContent = num(r.agotados);
      const [fecha, hora] = data.generado.split(' ');
      document.getElementById('generado').textContent = `Corte al ${fecha.split('-').reverse().join('/')} a las ${hora.substring(0, 5)}`;

      const sel = document.getElementById('filtroCategoria');
      const actual = sel.value;
      const categorias = [...new Set(inventario.map(p => p.categoria).filter(Boolean))].sort();
      sel.innerHTML = '<option value="">Todas las categorías</option>' + categorias.map(c => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join('');
      sel.value = categorias.includes(actual) ? actual : '';
      render();
    } catch (err) {
      document.getElementById('inventarioBody').innerHTML = `<tr><td colspan="${COLUMNAS}" class="vacio">No se pudo cargar el inventario: ${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function exportarCSV() {
    const cab = ['Código', 'Producto', 'Marca', 'Modelo', 'Categoría', 'Unidad', 'Stock actual', 'Stock mínimo', 'Margen sobre mínimo', 'Consumo 30 días', 'Consumo diario', 'Días estimados', 'Costo promedio', 'Valor', 'Estado'];
    const filas = inventario.map(p => [p.codigo_barras, p.descripcion, p.marca, p.modelo, p.categoria, p.unidad, p.stock_actual, p.stock_minimo, p.margen, p.consumo_periodo, p.consumo_diario, p.dias_restantes ?? '', p.costo_promedio, p.valor.toFixed(2), ETIQUETAS[p.estado]]);
    const csv = [cab, ...filas].map(f => f.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
    a.download = `inventario_${new Date().toISOString().substring(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(location.search);
    if (params.get('buscar')) document.getElementById('buscar').value = params.get('buscar');
    if (params.get('estado')) document.getElementById('filtroEstado').value = params.get('estado');
    document.getElementById('buscar').addEventListener('input', render);
    document.getElementById('filtroEstado').addEventListener('change', render);
    document.getElementById('filtroCategoria').addEventListener('change', render);
    document.getElementById('filtroTipo').addEventListener('change', render);
    document.querySelectorAll('button.kpi').forEach(b => b.addEventListener('click', () => {
      document.getElementById('filtroEstado').value = b.dataset.filtro;
      render();
    }));
    cargarInventario();
    AlertasStock.init({ endpoint: ENDPOINT, inventarioUrl: '<?= BASE_PATH ?>productos/inventario.php' });
  });
</script>
</body>
</html>
