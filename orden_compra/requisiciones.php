<?php
require_once __DIR__ . '/../includes/auth.php';
$nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario');
$rol = $_SESSION['usuario_rol'] ?? 'usuario';
$rolesRestringidos = ['almacenista', 'mantenimiento'];
$soloProductos = in_array($rol, $rolesRestringidos);
$esAdmin = ($rol === 'admin');
$esFinanzas = ($rol === 'finanzas');
$esCompras = ($rol === 'compras');
$puedeCrearRequisicion = ($esAdmin || $esCompras);
$puedeGenerarOrden = ($esAdmin || $rol === 'almacen_general' || $rol === 'activo_fijo');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Requisiciones — AlmacenaTec</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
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
        .tabla-titulo i { color: #A57F2C; font-size: 22px; }
        .tabla-titulo small {
            font-size: 13px;
            font-weight: 400;
            color: #475569;
            margin-left: 8px;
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
        .card-header-almacenatec h3 i { color: #A57F2C; margin-right: 8px; }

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
            min-width: 200px;
        }
        .search-almacenatec input:focus {
            outline: none;
            border-color: #1B396A;
            box-shadow: 0 0 0 3px rgba(27,57,106,.1);
        }

        .table-responsive-almacenatec { overflow-x: auto; }

        .table-almacenatec {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            background: #FFFFFF;
        }
        .table-almacenatec thead { background: #1B396A; color: #FFFFFF; }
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
        .table-almacenatec thead th i { margin-right: 6px; color: #E6D194; }
        .table-almacenatec tbody td {
            padding: 10px 16px;
            border-bottom: 1px solid #E2E8F0;
            color: #161A1D;
            vertical-align: middle;
        }
        .table-almacenatec tbody tr:hover { background: #F4F6F9; }
        .table-almacenatec tbody tr:last-child td { border-bottom: none; }

        .badge-almacenatec {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-almacenatec.pendiente { background: #fef3c7; color: #d97706; }
        .badge-almacenatec.aprobada { background: rgba(27,57,106,.12); color: #1B396A; }
        .badge-almacenatec.rechazada { background: rgba(155,34,71,.12); color: #9B2247; }
        .badge-almacenatec.orden_generada { background: #d1fae5; color: #059669; }
        .badge-almacenatec.partida_5000 { background: rgba(27,57,106,.12); color: #1B396A; }
        .badge-almacenatec.licitacion { background: #d1fae5; color: #059669; }
        .badge-almacenatec.normal { background: #e5e7eb; color: #6b7280; }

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
        .btn-almacenatec.ver:hover { background: #1B396A; color: #FFFFFF; }
        .btn-almacenatec.success {
            background: rgba(5,150,105,.08);
            color: #059669;
        }
        .btn-almacenatec.success:hover { background: #059669; color: #FFFFFF; }

        .btn-azul-almacenatec {
            background: #1B396A;
            color: #FFFFFF;
            border: none;
            padding: 9px 18px;
            border-radius: 6px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: 'Poppins', sans-serif;
        }
        .btn-azul-almacenatec:hover {
            background: #12274A;
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(27,57,106,.35);
        }

        @media (max-width: 768px) {
            .table-almacenatec thead th { font-size: 10px; padding: 8px 10px; }
            .table-almacenatec thead th i { display: none; }
            .table-almacenatec tbody td { font-size: 12px; padding: 8px 10px; }
            .search-almacenatec input { min-width: 140px; }
            .btn-azul-almacenatec { padding: 6px 12px; font-size: 12px; }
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
                <h1><i class="bi bi-cart3 me-2" style="color:#1B396A"></i>Almacén General</h1>
                <div class="topbar-breadcrumb"><a href="../home/index.php">Inicio</a> &rsaquo; Almacén General &rsaquo; Requisiciones</div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
                <span style="font-size:13px;color:#475569"><i class="bi bi-person-circle me-1"></i><?= $nombre ?></span>
                <a href="<?= BASE_PATH ?>logout.php" class="btn-accent-brand" style="padding:6px 12px;font-size:12px"><i class="bi bi-box-arrow-right me-1"></i> Salir</a>
            </div>
        </header>

        <main class="content">
            <div class="page-header">
                <h2><i class="bi bi-file-earmark-text me-2" style="color:#1B396A"></i>Requisiciones de Bienes y Servicios</h2>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <?php if ($puedeCrearRequisicion): ?>
                    <button class="btn-azul-almacenatec" onclick="location.href='capturar_requisicion.php'"><i class="bi bi-plus-lg"></i> Nueva Requisición</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tabla-titulo">
                <i class="bi bi-file-earmark-text"></i>
                Requisiciones de Bienes y Servicios
                <small>Control de solicitudes de compra</small>
            </div>

            <div class="card-panel">
                <div class="card-header-almacenatec">
                    <h3><i class="bi bi-table"></i>Lista de Requisiciones</h3>
                    <div class="search-almacenatec">
                        <i class="bi bi-search"></i>
                        <input type="text" id="searchItem" placeholder="Buscar por folio, nombre, área, tipo, costo…">
                    </div>
                </div>

                <div class="table-responsive-almacenatec">
                    <table class="table-almacenatec">
                        <thead>
                            <tr>
                                <th><i class="bi bi-hash"></i> Folio</th>
                                <th><i class="bi bi-calendar"></i> Fecha</th>
                                <th><i class="bi bi-person"></i> Jefe Solicitante</th>
                                <th><i class="bi bi-building"></i> Área</th>
                                <th><i class="bi bi-tags"></i> Tipo</th>
                                <th><i class="bi bi-cash"></i> Costo Estimado</th>
                                <th><i class="bi bi-info-circle"></i> Estatus</th>
                                <th><i class="bi bi-tools"></i> Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="requisicionesTableBody">
                            <tr><td colspan="8" class="text-center text-muted">Cargando datos...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- MODAL: DETALLE DE REQUISICIÓN -->
<div class="modal fade" id="modalRequisicion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:#1B396A;color:#fff;">
                <h5 class="modal-title" style="color:#fff;"><i class="bi bi-file-earmark-text me-2"></i>Detalle de Requisición</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter:invert(1);"></button>
            </div>
            <div class="modal-body" id="modalRequisicionBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn-outline-brand" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i> Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script src="../js/bootstrap.bundle.min.js"></script>
<?php if (esAdmin()): ?><script src="../js/eliminar_registro.js"></script><?php endif; ?>
<script>
    function toggleSidebar() {
        const s = document.getElementById('sidebar'), o = document.getElementById('sidebarOverlay'), w = document.getElementById('mainWrapper');
        if (window.innerWidth <= 1100) { const open = s.classList.toggle('open'); o.classList.toggle('visible', open); }
        else { s.classList.toggle('collapsed'); w.classList.toggle('sidebar-hidden'); }
    }
    function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('sidebarOverlay').classList.remove('visible'); }

    // Buscador: filtra por cualquier dato visible de la fila (folio, nombre, área, tipo, costo, estatus…)
    function buscarRequisiciones() {
        const q = document.getElementById('searchItem').value.toLowerCase().trim();
        const tbody = document.getElementById('requisicionesTableBody');
        tbody.querySelector('.sin-coincidencias')?.remove();
        let visibles = 0, filas = 0;
        tbody.querySelectorAll('tr').forEach(row => {
            if (row.cells.length < 8) return; // filas de aviso ("Cargando…", "No hay…")
            filas++;
            const ok = !q || row.textContent.toLowerCase().includes(q);
            row.style.display = ok ? '' : 'none';
            if (ok) visibles++;
        });
        if (filas && !visibles) {
            const tr = document.createElement('tr');
            tr.className = 'sin-coincidencias';
            tr.innerHTML = '<td colspan="8" class="text-center text-muted">Ninguna requisición coincide con la búsqueda.</td>';
            tbody.appendChild(tr);
        }
    }

    async function fetchRequisiciones() {
        try {
            const res = await fetch('<?= BASE_PATH ?>includes/get_requisiciones.php');
            const data = await res.json();
            if (!data.ok) throw new Error(data.error);
            renderRequisiciones(data.requisiciones || []);
            buscarRequisiciones();
        } catch(err) { console.error(err); }
    }

    function renderRequisiciones(rows) {
        const tbody = document.getElementById('requisicionesTableBody');
        tbody.innerHTML = '';
        if (!rows || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No hay requisiciones registradas.</td></tr>';
            return;
        }
        const estatusLabels = {
            'pendiente': 'Pendiente',
            'aprobada': 'Aprobada',
            'rechazada': 'Rechazada',
            'orden_generada': 'Orden Generada'
        };
        const tipoLabels = { 'normal': 'Normal', 'partida_5000': 'Partida 5000', 'licitacion': 'Licitación' };
        for (const r of rows) {
            const tipo = r.tipo_compra || 'normal';
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><span style="font-weight:600;color:#1B396A">${r.folio || ''}</span></td>
                <td>${r.fecha || ''}</td>
                <td>${r.jefe_solicitante || ''}</td>
                <td>${r.area_solicitante || ''}</td>
                <td><span class="badge-almacenatec ${tipo}">${tipoLabels[tipo] || tipo}</span></td>
                <td>$${Number(r.costo_estimado_total || 0).toFixed(2)}</td>
                <td><span class="badge-almacenatec ${r.estatus || 'pendiente'}">${estatusLabels[r.estatus] || r.estatus}</span></td>
                <td>
                    <button class="btn-almacenatec ver" onclick="verDetalle(${r.id})"><i class="bi bi-eye"></i></button>
                    ${['pendiente', 'aprobada'].includes(r.estatus || 'pendiente') && <?= json_encode($puedeGenerarOrden) ?> ? `<button class="btn-almacenatec success" onclick="generarOrden(${r.id})" title="Generar orden de compra"><i class="bi bi-cart-check"></i></button>` : ''}
                    ${window.botonEliminar ? botonEliminar('requisicion', r.id, r.folio, 'fetchRequisiciones') : ''}
                </td>
            `;
            tbody.appendChild(tr);
        }
    }

    function verDetalle(id) {
        fetch('<?= BASE_PATH ?>includes/get_requisicion_detalle.php?id=' + id)
            .then(r => r.json())
            .then(data => {
                if (!data.ok) return alert('Error: ' + data.error);
                const r = data.requisicion;
                if (!r) return alert('Requisición no encontrada');

                const estatusLabels = { 'pendiente': 'Pendiente', 'aprobada': 'Aprobada', 'rechazada': 'Rechazada', 'orden_generada': 'Orden Generada' };
                const tipoLabels = { 'normal': 'Compra Normal', 'partida_5000': 'Partida 5000', 'licitacion': 'Licitación' };
                const tipo = r.tipo_compra || 'normal';

                let html = `
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:16px">
                        <div style="background:#F4F6F9;padding:12px;border-radius:8px;border-left:3px solid #1B396A">
                            <div style="font-size:11px;font-weight:700;color:#807E82;text-transform:uppercase;">Folio</div>
                            <div style="font-weight:700;font-size:16px;color:#1B396A">${r.folio || ''}</div>
                        </div>
                        <div style="background:#F4F6F9;padding:12px;border-radius:8px;border-left:3px solid #A57F2C">
                            <div style="font-size:11px;font-weight:700;color:#807E82;text-transform:uppercase;">Fecha</div>
                            <div style="font-weight:600;font-size:15px">${r.fecha || ''}</div>
                        </div>
                        <div style="background:#F4F6F9;padding:12px;border-radius:8px;border-left:3px solid #059669">
                            <div style="font-size:11px;font-weight:700;color:#807E82;text-transform:uppercase;">Tipo</div>
                            <div><span class="badge-almacenatec ${tipo}">${tipoLabels[tipo] || tipo}</span></div>
                        </div>
                    </div>
                    <table style="width:100%;font-size:13px;margin-bottom:12px">
                        <tr><td style="padding:5px 0;color:#807E82;width:180px">Jefe Solicitante</td><td style="font-weight:600">${r.jefe_solicitante || ''}</td></tr>
                        <tr><td style="padding:5px 0;color:#807E82">Área Solicitante</td><td>${r.area_solicitante || ''}</td></tr>
                        <tr><td style="padding:5px 0;color:#807E82">Programa Operativo Anual</td><td>${r.programa_operativo_anual ? '✅ Completado' : '❌ No completado'}</td></tr>
                        <tr><td style="padding:5px 0;color:#807E82">Clave Presupuestal</td><td style="font-weight:600">${r.clave_presupuestal || ''}</td></tr>
                        <tr><td style="padding:5px 0;color:#807E82">Partida</td><td style="font-weight:600">${r.partida || ''}</td></tr>
                        <tr><td style="padding:5px 0;color:#807E82">Cantidad</td><td>${r.cantidad || ''} ${r.unidad || ''}</td></tr>
                        <tr><td style="padding:5px 0;color:#807E82">Costo Estimado Total</td><td style="font-weight:700;color:#1B396A">$${Number(r.costo_estimado_total || 0).toFixed(2)}</td></tr>
                        <tr><td style="padding:5px 0;color:#807E82">Descripción</td><td>${r.descripcion || ''}</td></tr>
                        <tr><td style="padding:5px 0;color:#807E82">Estatus</td><td><span class="badge-almacenatec ${r.estatus || 'pendiente'}">${estatusLabels[r.estatus] || r.estatus}</span></td></tr>
                    </table>
                `;
                if (r.estatus === 'orden_generada') {
                    html += `<div style="background:#d1fae5;padding:10px 16px;border-radius:8px;margin-top:8px;border-left:4px solid #059669;">
                        <i class="bi bi-check-circle-fill" style="color:#059669;"></i>
                        <strong>Esta requisición ya tiene una Orden de Compra generada.</strong>
                        <a href="ordenes_compra.php" style="color:#1B396A;text-decoration:underline;"> Ver órdenes de compra</a>
                    </div>`;
                }
                document.getElementById('modalRequisicionBody').innerHTML = html;
                new bootstrap.Modal(document.getElementById('modalRequisicion')).show();
            })
            .catch(err => alert('Error al cargar detalles: ' + err));
    }

    async function generarOrden(id) {
        if (await Avisos.confirmar('¿Generar la orden de compra para esta requisición?', { aceptar: 'Generar orden' })) {
            window.location.href = 'capturar_orden.php?requisicion_id=' + id;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        fetchRequisiciones();
        document.getElementById('searchItem').addEventListener('input', buscarRequisiciones);
    });
</script>
</body>
</html>