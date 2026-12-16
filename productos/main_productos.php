<?php require_once __DIR__ . '/../includes/auth.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Productos — AlmacenaTec</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/bootstrap-grid.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
  <script src="js/html5-qrcode.min.js"></script>
  <style>
    /* ============================================================
       ESTILOS UNIFICADOS - PALETA OFICIAL TECNM
       ============================================================ */
    .tabla-titulo {
      font-family: 'Poppins', sans-serif;
      font-size: 18px;
      font-weight: 700;
      color: #1B396A;
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 10px;
      padding-bottom: 10px;
      border-bottom: 3px solid #E6D194;
    }
    .tabla-titulo i {
      color: #A57F2C;
      font-size: 22px;
    }
    .tabla-titulo small {
      font-size: 13px;
      font-weight: 400;
      color: #475569;
      margin-left: 8px;
    }
    .table-almacenatec {
      width: 100%;
      border-collapse: collapse;
      font-size: 14px;
      background: #FFFFFF;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 1px 3px rgba(0,0,0,.07), 0 4px 14px rgba(0,0,0,.05);
    }
    .table-almacenatec thead {
      background: #1B396A;
      color: #FFFFFF;
    }
    .table-almacenatec thead th {
      padding: 12px 16px;
      text-align: left;
      font-weight: 600;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 3px solid #E6D194;
      white-space: nowrap;
    }
    .table-almacenatec thead th i {
      margin-right: 6px;
      color: #E6D194;
    }
    .table-almacenatec tbody td {
      padding: 10px 16px;
      border-bottom: 1px solid #E2E8F0;
      color: #161A1D;
      vertical-align: middle;
    }
    .table-almacenatec tbody tr:hover {
      background: #F4F6F9;
    }
    .table-almacenatec tbody tr:last-child td {
      border-bottom: none;
    }
    .table-responsive-almacenatec {
      overflow-x: auto;
      border-radius: 10px;
    }
    .card-header-almacenatec {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 20px;
      background: #FFFFFF;
      border-bottom: 1px solid #E2E8F0;
      flex-wrap: wrap;
      gap: 12px;
    }
    .card-header-almacenatec h3 {
      font-family: 'Poppins', sans-serif;
      font-size: 15px;
      font-weight: 700;
      color: #1B396A;
      margin: 0;
    }
    .card-header-almacenatec h3 i {
      color: #A57F2C;
      margin-right: 8px;
    }
    .search-almacenatec {
      position: relative;
      display: inline-flex;
      align-items: center;
    }
    .search-almacenatec i {
      position: absolute;
      left: 12px;
      color: #807E82;
    }
    .search-almacenatec input {
      padding: 8px 12px 8px 36px;
      border: 1.5px solid #E2E8F0;
      border-radius: 8px;
      font-size: 13px;
      font-family: 'Inter', sans-serif;
      background: #FFFFFF;
      color: #161A1D;
      transition: border-color 0.2s;
      min-width: 200px;
    }
    .search-almacenatec input:focus {
      outline: none;
      border-color: #1B396A;
      box-shadow: 0 0 0 3px rgba(27,57,106,.1);
    }
    .badge-almacenatec {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .badge-almacenatec.activo {
      background: #d1fae5;
      color: #059669;
    }
    .badge-almacenatec.inactivo {
      background: #fee2e2;
      color: #dc2626;
    }

    .btn-almacenatec {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px 10px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      border: none;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none;
    }
    .btn-almacenatec.ver {
      background: rgba(27,57,106,.08);
      color: #1B396A;
    }
    .btn-almacenatec.ver:hover {
      background: #1B396A;
      color: #FFFFFF;
    }
    .btn-almacenatec.editar {
      background: rgba(217,119,6,.08);
      color: #d97706;
    }
    .btn-almacenatec.editar:hover {
      background: #d97706;
      color: #FFFFFF;
    }
    .btn-almacenatec.eliminar {
      background: rgba(155,34,71,.08);
      color: #9B2247;
    }
    .btn-almacenatec.eliminar:hover {
      background: #9B2247;
      color: #FFFFFF;
    }
    .btn-almacenatec.imprimir {
      background: rgba(27,57,106,.08);
      color: #1B396A;
    }
    .btn-almacenatec.imprimir:hover {
      background: #1B396A;
      color: #FFFFFF;
    }

    /* ── Botones de acción principales (azules) ── */
    .btn-primary-almacenatec {
      background: #1B396A;
      color: #FFFFFF;
      border: none;
      padding: 9px 18px;
      border-radius: 8px;
      font-size: 13.5px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn-primary-almacenatec:hover {
      background: #12274A;
      color: #FFFFFF;
    }
    .btn-primary-almacenatec i {
      color: #FFFFFF;
    }
    .btn-primary-almacenatec i:hover {
      color: #FFFFFF;
    }
    .btn-accent-almacenatec {
      background: #9B2247;
      color: #FFFFFF;
      border: none;
      padding: 9px 18px;
      border-radius: 8px;
      font-size: 13.5px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn-accent-almacenatec:hover {
      background: #611232;
      color: #FFFFFF;
    }
    .btn-warning-almacenatec {
      background: #1B396A;
      color: #FFFFFF;
      border: none;
      padding: 9px 18px;
      border-radius: 8px;
      font-size: 13.5px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn-warning-almacenatec:hover {
      background: #12274A;
      color: #FFFFFF;
    }
    .btn-outline-almacenatec {
      background: #1B396A;
      color: #FFFFFF;
      border: 1.5px solid #1B396A;
      padding: 8px 18px;
      border-radius: 8px;
      font-size: 13.5px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn-outline-almacenatec:hover {
      background: #12274A;
      color: #FFFFFF;
    }

    .grupo-num { font-family: 'Poppins', sans-serif; font-size: 22px; font-weight: 700; color: #059669; }
    .grupo-num.bajo { color: #b45309; } .grupo-num.critico { color: #dc2626; } .grupo-num.agotado { color: #9B2247; }
    .badge-stock { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; white-space: nowrap; }
    .badge-stock.ok { background: #d1fae5; color: #059669; } .badge-stock.bajo { background: #fef3c7; color: #b45309; }
    .vista-tipo { display: inline-flex; background: #F4F6F9; border: 1.5px solid #E2E8F0; border-radius: 10px; padding: 3px; gap: 2px; }
    .vista-tipo button { border: none; background: transparent; padding: 6px 14px; border-radius: 7px; font-size: 13px; font-weight: 600; color: #475569; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
    .vista-tipo button:hover { color: #1B396A; }
    .vista-tipo button.activo { background: #FFFFFF; color: #1B396A; box-shadow: 0 1px 4px rgba(22,26,29,.12); }
    .vista-tipo .cuenta { background: #E2E8F0; color: #475569; border-radius: 10px; font-size: 11px; padding: 0 7px; }
    .vista-tipo button.activo .cuenta { background: #1B396A; color: #fff; }
    .tipo-chip { display: inline-block; font-size: 10.5px; font-weight: 700; padding: 1px 8px; border-radius: 10px; margin-left: 6px; vertical-align: middle; text-transform: uppercase; }
    .tipo-chip.herramienta { background: #fef3c7; color: #b45309; }
    .badge-stock.critico { background: #fee2e2; color: #dc2626; } .badge-stock.agotado { background: rgba(155,34,71,.12); color: #9B2247; }
    .btn-almacenatec.agregar { background: rgba(5,150,105,.1); color: #059669; }
    .btn-almacenatec.agregar:hover { background: #059669; color: #fff; }
    .btn-almacenatec.baja { background: rgba(155,34,71,.08); color: #9B2247; }
    .btn-almacenatec.baja:hover { background: #9B2247; color: #fff; }
    .btn-almacenatec:disabled { opacity: .4; cursor: not-allowed; }
    .acciones-botones {
      display: flex;
      gap: 4px;
      flex-wrap: wrap;
      justify-content: center;
    }

    @media (max-width: 768px) {
      .table-almacenatec thead th {
        font-size: 10px;
        padding: 8px 10px;
      }
      .table-almacenatec tbody td {
        font-size: 12px;
        padding: 8px 10px;
      }
      .table-almacenatec thead th i {
        display: none;
      }
      .search-almacenatec input {
        min-width: 140px;
      }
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
        <h1><i class="bi bi-box-seam me-2" style="color:#1B396A"></i>Productos</h1>
        <div class="topbar-breadcrumb"><a href="../home/index.php">Inicio</a> &rsaquo; Productos</div>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
        <span style="font-size:13px;color:#475569"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?></span>
        <a href="<?= BASE_PATH ?>logout.php" class="btn-accent-almacenatec" style="padding:6px 12px;font-size:12px"><i class="bi bi-box-arrow-right me-1"></i> Salir</a>
      </div>
    </header>

    <main class="content">
      <div class="page-header">
        <h2><i class="bi bi-box-seam me-2" style="color:#1B396A"></i>Productos</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <a href="capturarProd.php" class="btn-primary-almacenatec"><i class="bi bi-plus-lg me-1"></i> Capturar Producto</a>
          <a href="vale_material.php" class="btn-accent-almacenatec"><i class="bi bi-file-earmark-text me-1"></i> Vale por Material</a>
          <a href="vale_herramienta.php" class="btn-warning-almacenatec"><i class="bi bi-tools me-1"></i> Vale de Herramienta</a>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- TÍTULO DE LA TABLA                                             -->
      <!-- ============================================================ -->
      <div class="tabla-titulo">
        <i class="bi bi-box-seam"></i>
        Productos en almacén
        <small>Cada fila es un grupo; el número indica cuántas piezas hay disponibles en el almacén. Las herramientas prestadas siguen siendo del inventario.</small>
      </div>

      <div class="card-panel">
        <div class="card-header-almacenatec">
          <h3><i class="bi bi-table"></i>Productos registrados</h3>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <div class="vista-tipo" role="tablist" aria-label="Qué mostrar">
              <button type="button" class="activo" data-vista="todos" onclick="cambiarVista('todos')"><i class="bi bi-grid"></i> Todos <span class="cuenta" id="cuentaTodos">0</span></button>
              <button type="button" data-vista="productos" onclick="cambiarVista('productos')"><i class="bi bi-box-seam"></i> Productos <span class="cuenta" id="cuentaProductos">0</span></button>
              <button type="button" data-vista="herramientas" onclick="cambiarVista('herramientas')"><i class="bi bi-tools"></i> Herramientas <span class="cuenta" id="cuentaHerramientas">0</span></button>
            </div>
            <div class="search-almacenatec">
              <i class="bi bi-search"></i>
              <input type="text" id="searchItem" placeholder="Nombre, marca, código…">
            </div>
            <div style="display:flex;gap:6px">
              <input type="text" id="barcodeInput" class="form-control" placeholder="Escanear código…" style="min-width:170px;border:1.5px solid #E2E8F0;border-radius:8px;padding:8px 12px;font-size:13px;">
              <button class="btn-primary-almacenatec" id="btnBarcode" style="padding:7px 12px;white-space:nowrap"><i class="bi bi-upc-scan"></i> Buscar</button>
              <button class="btn-primary-almacenatec" id="openScannerBtn" style="padding:7px 12px"><i class="bi bi-camera"></i></button>
            </div>
          </div>
        </div>

        <div class="table-responsive-almacenatec">
          <table class="table-almacenatec">
            <thead>
              <tr>
                <th><i class="bi bi-tag"></i> Producto / Código del grupo</th>
                <th><i class="bi bi-folder"></i> Categoría</th>
                <th><i class="bi bi-boxes"></i> Disponibles</th>
                <th><i class="bi bi-cash"></i> Costo</th>
                <th><i class="bi bi-info-circle"></i> Estado</th>
                <th><i class="bi bi-tools"></i> Acciones</th>
              </tr>
            </thead>
            <tbody id="productosTableBody"></tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<div class="modal fade" id="modalProducto" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header" style="background:#1B396A;color:#fff;">
      <h5 class="modal-title" style="color:#fff;"><i class="bi bi-box-seam me-2"></i>Información del Producto</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter:invert(1);"></button>
    </div>
    <div class="modal-body" id="modalProductoBody"></div>
    <div class="modal-footer">
      <button type="button" id="printLabelBtn" class="btn-primary-almacenatec" style="display:none"><i class="bi bi-printer me-1"></i> Imprimir etiqueta</button>
      <button type="button" class="btn-outline-almacenatec" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i> Cerrar</button>
    </div>
  </div></div>
</div>

<div class="modal fade" id="modalMovimiento" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form id="formMovimiento">
      <div class="modal-header" id="movHeader" style="background:#1B396A;color:#fff;">
        <h5 class="modal-title" style="color:#fff;" id="movTitulo"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter:invert(1);"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="accion" id="movAccion">
        <input type="hidden" name="producto_id" id="movProducto">
        <p style="font-size:13.5px;margin-bottom:14px" id="movInfo"></p>
        <label class="form-label" for="movCantidad">Cantidad de piezas</label>
        <input type="number" class="form-control" name="cantidad" id="movCantidad" min="1" step="1" value="1" required>
        <div id="movMotivoWrap" style="margin-top:12px">
          <label class="form-label" for="movMotivo">Motivo de la baja</label>
          <input type="text" class="form-control" name="motivo" id="movMotivo" maxlength="255" placeholder="Dañado, extraviado, obsoleto…">
          <small class="text-muted">Se dan de baja las piezas disponibles más recientes. Para elegir piezas específicas usa <b>Ver códigos</b>.</small>
        </div>
        <div id="movError" class="alert alert-danger" style="display:none;margin-top:12px;font-size:13px"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-outline-almacenatec" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn-primary-almacenatec" id="movGuardar"><i class="bi bi-check-lg me-1"></i> Guardar</button>
      </div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="scannerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
    <div class="modal-header" style="background:#1B396A;color:#fff;">
      <h5 class="modal-title" style="color:#fff;"><i class="bi bi-camera me-2"></i>Escanear código</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter:invert(1);"></button>
    </div>
    <div class="modal-body"><div id="qr-reader" style="width:100%"></div><div id="qr-status" class="mt-2" style="font-size:12px;color:#94A3B8">Permite el acceso a la cámara y apunta al código de barras.</div></div>
    <div class="modal-footer"><button type="button" class="btn-outline-almacenatec" data-bs-dismiss="modal">Cerrar</button></div>
  </div></div>
</div>

<script>
  function toggleSidebar(){const s=document.getElementById('sidebar'),o=document.getElementById('sidebarOverlay'),w=document.getElementById('mainWrapper');if(window.innerWidth<=1100){const open=s.classList.toggle('open');o.classList.toggle('visible',open);}else{s.classList.toggle('collapsed');w.classList.toggle('sidebar-hidden');}}
  function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('visible');}
  async function fetchProductos(){try{const res=await fetch('<?= BASE_PATH ?>includes/get_productos.php');const data=await res.json();if(!data.ok){console.error('Error:',data.error);return;}window._productos=data.productos||[];aplicarFiltros();}catch(err){console.error('fetchProductos:',err);}}
  function ensureHtml5Qrcode(t=8000){const src=['js/html5-qrcode.min.js','https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js','https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js'];function tryLoad(s,p){return new Promise((res,rej)=>{if(window.Html5Qrcode)return res();const el=document.createElement('script');el.src=s;let done=false;const to=setTimeout(()=>{if(!done){done=true;rej(new Error('timeout '+s));}},p);el.onload=function(){if(done)return;done=true;clearTimeout(to);if(window.Html5Qrcode)res();else rej(new Error('not found '+s));};el.onerror=function(){if(done)return;done=true;clearTimeout(to);rej(new Error('Failed '+s));};document.head.appendChild(el);});}return new Promise(async(res,rej)=>{const p=Math.max(3000,Math.floor(t/src.length));for(const s of src){try{await tryLoad(s,p);return res();}catch(e){}}rej(new Error('All html5-qrcode sources failed'));});}
  function escapeHtml(s){if(!s&&s!==0)return'';return String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));}
  function estadoGrupo(p){const prest=p.categoria_tipo==='herramienta'?Number(p.piezas_prestadas||0):0;const d=Number(p.stock_actual)+prest,m=Number(p.stock_minimo);if(d<=0)return{c:'agotado',t:'Agotado'};if(prest>0&&Number(p.stock_actual)<=0)return{c:'bajo',t:'Todas prestadas'};if(d<=m)return{c:'critico',t:'En mínimo'};if(d<=Math.ceil(m*1.5))return{c:'bajo',t:'Por agotarse'};return{c:'ok',t:'Con stock'};}
  // Todos | Productos | Herramientas (las herramientas se prestan y regresan; los productos se consumen)
  let vistaTipo='todos';
  const esHerr=p=>p.categoria_tipo==='herramienta';
  function cambiarVista(v){vistaTipo=v;document.querySelectorAll('.vista-tipo button').forEach(b=>b.classList.toggle('activo',b.dataset.vista===v));aplicarFiltros();}
  function aplicarFiltros(){
    const todos=window._productos||[];
    document.getElementById('cuentaTodos').textContent=todos.length;
    document.getElementById('cuentaHerramientas').textContent=todos.filter(esHerr).length;
    document.getElementById('cuentaProductos').textContent=todos.filter(p=>!esHerr(p)).length;
    const q=(document.getElementById('searchItem').value||'').toLowerCase().trim();
    renderTable(todos.filter(p=>(vistaTipo==='todos'||(vistaTipo==='herramientas')===esHerr(p))&&(!q||(p.descripcion||'').toLowerCase().includes(q)||(p.marca||'').toLowerCase().includes(q)||(p.codigo_barras||'').toLowerCase().includes(q)||(p.categoria||'').toLowerCase().includes(q))));
  }
  function renderTable(rows){
    const tbody=document.getElementById('productosTableBody');tbody.innerHTML='';
    if(!rows.length){tbody.innerHTML='<tr><td colspan="6" style="text-align:center;color:#807E82;padding:24px">'+((document.getElementById('searchItem').value||'').trim()?'Ninguno coincide con la búsqueda.':vistaTipo==='herramientas'?'No hay herramientas. Captura productos en una categoría de tipo Herramienta.':vistaTipo==='productos'?'No hay productos (sin contar herramientas).':'No hay productos.')+'</td></tr>';return;}
    for(const p of rows){
      const isActive=p.activo==1;const e=estadoGrupo(p);const u=escapeHtml(p.unidad_abrev||'pzas');
      const tr=document.createElement('tr');if(!isActive)tr.style.opacity='.55';
      tr.innerHTML=`
        <td style="text-align:left;min-width:220px">
          <div style="font-weight:600;font-size:13.5px">${escapeHtml(p.descripcion)}</div>
          <div style="font-size:11.5px;color:#475569">${escapeHtml(p.marca||'')} ${escapeHtml(p.modelo||'')}</div>
          <div style="font-size:11px;color:#94A3B8;font-family:monospace">${escapeHtml(p.codigo_barras||'')}</div>
          <div style="margin-top:5px"><svg id="barcode-row-${p.id}" width="130" height="28"></svg></div>
        </td>
        <td>${escapeHtml(p.categoria||'')}${esHerr(p)?'<span class="tipo-chip herramienta"><i class="bi bi-tools"></i> Se presta</span>':''}</td>
        <td>
          <div class="grupo-stock"><span class="grupo-num ${e.c}">${Number(p.stock_actual)}</span> <span style="font-size:12px;color:#475569">${u}</span></div>
          <div style="font-size:11px;color:#807E82">${esHerr(p)
            ?`${Number(p.stock_actual)+Number(p.piezas_prestadas||0)} en inventario · <b style="color:#c2410c">${Number(p.piezas_prestadas||0)} prestadas</b>`
            :`${Number(p.piezas_total)} registradas · ${Number(p.piezas_salida)} salieron`}${Number(p.piezas_baja)?` · ${Number(p.piezas_baja)} de baja`:''}</div>
          <div style="font-size:11px;color:#807E82">Mínimo: ${Number(p.stock_minimo)}</div>
        </td>
        <td style="font-weight:600">$${Number(p.costo_promedio||0).toFixed(2)}</td>
        <td>
          ${isActive?`<span class="badge-stock ${e.c}">${e.t}</span>`:'<span class="badge-almacenatec inactivo"><i class="bi bi-x-circle-fill"></i> Inactivo</span>'}
        </td>
        <td>
          <div class="acciones-botones">
            ${isActive?`<button class="btn-almacenatec agregar" onclick="abrirMovimiento(${p.id},'agregar')" title="Agregar piezas"><i class="bi bi-plus-lg"></i> Agregar</button>
            <button class="btn-almacenatec baja" onclick="abrirMovimiento(${p.id},'baja')" title="Dar de baja piezas" ${Number(p.stock_actual)<1?'disabled':''}><i class="bi bi-dash-lg"></i> Baja</button>`:''}
            <a class="btn-almacenatec ver" href="piezas.php?id=${p.id}" target="_blank" rel="noopener" title="Ver códigos de las piezas en otra pestaña"><i class="bi bi-upc-scan"></i> Códigos</a>
            <button class="btn-almacenatec ver" onclick="viewProducto(${p.id})" title="Ver información"><i class="bi bi-eye"></i></button>
            <button class="btn-almacenatec imprimir" onclick="printLabelFromRow(${p.id})" title="Imprimir etiqueta del grupo"><i class="bi bi-printer"></i></button>
            <button class="btn-almacenatec eliminar" onclick="toggleProducto(${p.id},${p.activo})" title="${isActive?'Desactivar grupo':'Reactivar grupo'}">${isActive?'<i class="bi bi-archive"></i>':'<i class="bi bi-arrow-up-circle"></i>'}</button>
            ${window.botonEliminar ? botonEliminar('producto', p.id, p.descripcion, 'fetchProductos') : ''}
          </div>
        </td>`;
      tbody.appendChild(tr);
      setTimeout(function(){try{const svg=document.getElementById('barcode-row-'+p.id);if(svg&&p.codigo_barras)JsBarcode(svg,String(p.codigo_barras),{format:'CODE128',displayValue:false,height:28,margin:0});}catch(e){}},10);
    }
  }
  function abrirMovimiento(id,accion){
    const p=(window._productos||[]).find(x=>x.id==id);if(!p)return;
    const agregar=accion==='agregar';
    document.getElementById('movAccion').value=accion;
    document.getElementById('movProducto').value=id;
    document.getElementById('movTitulo').innerHTML=agregar?'<i class="bi bi-plus-circle me-2"></i>Agregar piezas':'<i class="bi bi-dash-circle me-2"></i>Dar de baja piezas';
    document.getElementById('movHeader').style.background=agregar?'#1B396A':'#9B2247';
    document.getElementById('movInfo').innerHTML=`<b>${escapeHtml(p.descripcion)}</b> — ${Number(p.stock_actual)} disponibles. ${agregar?'Cada pieza nueva recibe su propio código de barras.':''}`;
    const cant=document.getElementById('movCantidad');cant.value=1;cant.max=agregar?1000:Number(p.stock_actual);
    document.getElementById('movMotivoWrap').style.display=agregar?'none':'block';
    document.getElementById('movMotivo').required=!agregar;document.getElementById('movMotivo').value='';
    document.getElementById('movError').style.display='none';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalMovimiento')).show();
  }
  async function guardarMovimiento(ev){
    ev.preventDefault();
    const btn=document.getElementById('movGuardar');btn.disabled=true;
    try{
      const res=await fetch('<?= BASE_PATH ?>handlers/movimiento_piezas.php',{method:'POST',body:new URLSearchParams(new FormData(ev.target))});
      const data=await res.json();
      if(!data.ok){const e=document.getElementById('movError');e.textContent=data.error||'Error';e.style.display='block';return;}
      bootstrap.Modal.getInstance(document.getElementById('modalMovimiento')).hide();
      await fetchProductos();
    }catch(err){const e=document.getElementById('movError');e.textContent='Error de conexión';e.style.display='block';}
    finally{btn.disabled=false;}
  }
  function viewProducto(id){const p=(window._productos||[]).find(x=>x.id==id);if(!p)return alert('Producto no encontrado');const body=document.getElementById('modalProductoBody');body.innerHTML=`<dl class="row" style="font-size:13.5px"><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">ID</dt><dd class="col-sm-8">${p.id}</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Descripción</dt><dd class="col-sm-8">${escapeHtml(p.descripcion||'')}</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Cód. barras</dt><dd class="col-sm-8"><span style="font-family:monospace">${escapeHtml(p.codigo_barras||'')}</span><br><svg id="barcode-svg-${p.id}" style="margin-top:8px"></svg></dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Marca</dt><dd class="col-sm-8">${escapeHtml(p.marca||'—')}</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Modelo</dt><dd class="col-sm-8">${escapeHtml(p.modelo||'—')}</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Categoría</dt><dd class="col-sm-8">${escapeHtml(p.categoria||'')}</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Unidad</dt><dd class="col-sm-8">${escapeHtml(p.unidad||'')}</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Costo prom.</dt><dd class="col-sm-8" style="font-weight:700;color:#1B396A">$${p.costo_promedio||'0.00'}</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Stock mín.</dt><dd class="col-sm-8">${p.stock_minimo||'0'}</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Piezas</dt><dd class="col-sm-8">${Number(p.stock_actual)} disponibles de ${Number(p.piezas_total)} registradas</dd><dt class="col-sm-4" style="color:#94A3B8;font-weight:600">Estado</dt><dd class="col-sm-8">${p.activo==1?'<span class="badge-almacenatec activo"><i class="bi bi-check-circle-fill"></i> Activo</span>':'<span class="badge-almacenatec inactivo"><i class="bi bi-x-circle-fill"></i> Inactivo</span>'}</dd></dl>`;const btn=document.getElementById('printLabelBtn');if(btn){btn.style.display='inline-flex';btn.onclick=function(){printLabel(p);};}new bootstrap.Modal(document.getElementById('modalProducto')).show();setTimeout(function(){try{const svg=document.getElementById('barcode-svg-'+p.id);if(svg&&p.codigo_barras)JsBarcode(svg,String(p.codigo_barras),{format:'CODE128',displayValue:true,fontSize:14});}catch(err){}},50);}
  async function toggleProducto(id,activo){const action=activo==1?'deactivate':'activate';if(activo==1&&!(await Avisos.confirmar('El grupo se desactivará y dejará de aparecer en los vales. Podrás reactivarlo después.',{titulo:'¿Desactivar este producto?',aceptar:'Sí, desactivar',peligro:true})))return;const form=new URLSearchParams();form.append('id',id);form.append('action',action);const res=await fetch('<?= BASE_PATH ?>handlers/toggle_producto.php',{method:'POST',body:form});const data=await res.json();if(data.ok){await fetchProductos();}else{alert('Error: '+(data.error||''));}}
  function printLabel(p){const w=window.open('','_blank','width=400,height=240');let html='<!doctype html><html><head><meta charset="utf-8"><title>Etiqueta</title><style>body{font-family:Arial,sans-serif;padding:8px;text-align:center}</style></head><body><div style="font-size:14px;font-weight:600;margin-bottom:6px">'+escapeHtml(p.descripcion||'')+'</div><svg id="print-barcode" width="300" height="60"></svg><div style="margin-top:6px;font-size:12px">'+escapeHtml(p.codigo_barras||'')+'</div></body></html>';w.document.open();w.document.write(html);w.document.close();try{const s=w.document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js';s.onload=function(){try{w.JsBarcode('#print-barcode',String(p.codigo_barras||''),{format:'CODE128',displayValue:true,fontSize:16});}catch(e){}try{w.print();}catch(e){}setTimeout(()=>{try{w.close();}catch(e){}},500);};w.document.body.appendChild(s);}catch(e){}}
  function printLabelFromRow(id){const p=(window._productos||[]).find(x=>x.id==id);if(p)printLabel(p);}
  document.addEventListener('DOMContentLoaded',function(){
    fetchProductos();
    document.getElementById('formMovimiento').addEventListener('submit',guardarMovimiento);
    document.getElementById('searchItem').addEventListener('input',aplicarFiltros);
    document.getElementById('btnBarcode').addEventListener('click',async function(){const code=document.getElementById('barcodeInput').value.trim();if(!code)return alert('Introduce un código de barras');const res=await fetch('<?= BASE_PATH ?>includes/get_producto_por_barcode.php?barcode='+encodeURIComponent(code));const data=await res.json();if(!data.ok)return alert('Error: '+(data.error||''));if(!data.producto)return alert('Producto no encontrado');const p=data.producto;const body=document.getElementById('modalProductoBody');body.innerHTML=`<dl class="row" style="font-size:13.5px"><dt class="col-sm-3" style="color:#94A3B8">ID</dt><dd class="col-sm-9">${p.id}</dd><dt class="col-sm-3" style="color:#94A3B8">Código</dt><dd class="col-sm-9" style="font-family:monospace">${escapeHtml(p.codigo_barras)}</dd><dt class="col-sm-3" style="color:#94A3B8">Descripción</dt><dd class="col-sm-9" style="font-weight:600">${escapeHtml(p.descripcion)}</dd><dt class="col-sm-3" style="color:#94A3B8">Marca/Modelo</dt><dd class="col-sm-9">${escapeHtml(p.marca)} ${escapeHtml(p.modelo)}</dd><dt class="col-sm-3" style="color:#94A3B8">Categoría</dt><dd class="col-sm-9">${escapeHtml(p.categoria)}</dd><dt class="col-sm-3" style="color:#94A3B8">Unidad</dt><dd class="col-sm-9">${escapeHtml(p.unidad)}</dd><dt class="col-sm-3" style="color:#94A3B8">Disponibles</dt><dd class="col-sm-9">${Number(p.stock_actual)}</dd>${data.pieza?`<dt class="col-sm-3" style="color:#94A3B8">Pieza</dt><dd class="col-sm-9"><span style="font-family:monospace">${escapeHtml(data.pieza.codigo_barras)}</span> — ${escapeHtml(data.pieza.estatus)}</dd>`:''}</dl><a href="piezas.php?id=${p.id}" target="_blank" rel="noopener" class="btn-outline-almacenatec"><i class="bi bi-upc-scan me-1"></i> Ver códigos de las piezas</a>`;const btn=document.getElementById('printLabelBtn');if(btn){btn.style.display='inline-flex';btn.onclick=function(){printLabel(p);};}new bootstrap.Modal(document.getElementById('modalProducto')).show();});
    document.getElementById('openScannerBtn').addEventListener('click',function(){openScannerModal();});
    let scanner=null;
    async function openScannerModal(){let statusEl=document.getElementById('qr-status');let loaded=false;try{await ensureHtml5Qrcode();loaded=true;}catch(e){}const modalEl=document.getElementById('scannerModal');if(!modalEl)return;statusEl&&(statusEl.textContent='Solicitando cámara...');const modal=new bootstrap.Modal(modalEl);modal.show();modalEl.addEventListener('hidden.bs.modal',function(){try{if(loaded&&scanner){scanner.stop().then(()=>{try{scanner.clear();}catch(e){}scanner=null;}).catch(()=>{scanner=null;});}}catch(e){}},{once:true});modalEl.addEventListener('shown.bs.modal',async function(){statusEl&&(statusEl.textContent='Inicializando...');if(loaded){try{scanner=new Html5Qrcode('qr-reader');}catch(e){statusEl&&(statusEl.textContent='Error: '+e);return;}Html5Qrcode.getCameras().then(cams=>{const id=cams&&cams.length?cams[0].id:null;if(!id){statusEl&&(statusEl.textContent='No se detectó cámara');return;}statusEl&&(statusEl.textContent='Apunta al código...');scanner.start(id,{fps:10,qrbox:250},(code)=>{try{const local=(window._productos||[]).find(x=>String(x.codigo_barras||'')===String(code).trim());if(local){try{if(scanner)scanner.stop().then(()=>{try{scanner.clear();}catch(e){}scanner=null;}).catch(()=>{scanner=null;});}catch(e){}modal.hide();viewProducto(local.id);return;}document.getElementById('barcodeInput').value=String(code).trim();document.getElementById('btnBarcode').click();if(scanner)scanner.stop().then(()=>{try{scanner.clear();}catch(e){}scanner=null;}).catch(()=>{scanner=null;});modal.hide();}catch(e){}},()=>{statusEl&&(statusEl.textContent='Buscando...');}).catch(err=>{statusEl&&(statusEl.textContent='Error: '+err);});}).catch(err=>{statusEl&&(statusEl.textContent='No se pudo acceder a cámaras: '+err);});}},{once:true});}
  });
</script>
<script src="../js/bootstrap.bundle.min.js"></script>
<script src="../js/alertas_stock.js"></script>
<?php if (esAdmin()): ?><script src="../js/eliminar_registro.js"></script><?php endif; ?>
<script>
  AlertasStock.init({ endpoint: '<?= BASE_PATH ?>includes/get_inventario.php', inventarioUrl: '<?= BASE_PATH ?>productos/inventario.php' });
</script>
</body>
</html>