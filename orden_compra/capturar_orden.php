<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario');
$rol = $_SESSION['usuario_rol'] ?? 'usuario';
$rolesRestringidos = ['almacenista', 'mantenimiento'];
$soloProductos = in_array($rol, $rolesRestringidos);

// Obtener requisición si viene por parámetro
$requisicion_id = isset($_GET['requisicion_id']) ? (int)$_GET['requisicion_id'] : 0;
$requisicion = null;
if ($requisicion_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM requisiciones WHERE id = ?");
        $stmt->execute([$requisicion_id]);
        $requisicion = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $requisicion = null;
    }
}
if (!puedeGenerarOrden()) {
    header('Location: ' . BASE_PATH . 'home/index.php?error=acceso_denegado');
    exit;
}

// Editar una orden existente (botón de lápiz en Órdenes de Compra)
$edit_id = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
$orden = null;
$detallesForm = [];
if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM ordenes_compra WHERE id = ?");
    $stmt->execute([$edit_id]);
    $orden = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$orden) {
        header('Location: ' . BASE_PATH . 'orden_compra/ordenes_compra.php?error=' . urlencode('La orden de compra ya no existe.'));
        exit;
    }
    if (!accesoTipoCompraPermitido($orden['tipo_compra'] ?? null)) {
        header('Location: ' . BASE_PATH . 'orden_compra/ordenes_compra.php?error=' . urlencode('Activo Fijo solo modifica órdenes de Partida 5000 y Licitación.'));
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM detalles_orden_compra WHERE orden_compra_id = ? ORDER BY id");
    $stmt->execute([$edit_id]);
    $detallesForm = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare("SELECT * FROM requisiciones WHERE folio = ?");
    $stmt->execute([$orden['no_requisicion']]);
    $requisicion = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
if (!$detallesForm) {
    $detallesForm = [['articulo_codigo' => '', 'nombre_caracteristicas' => '', 'unidad_medida' => '', 'unidades' => 1, 'precio' => 0, 'descuento' => 0]];
}
$valor = fn(string $campo, $porDefecto = '') => htmlspecialchars((string)($orden[$campo] ?? $porDefecto));

if ($rol === 'activo_fijo' && !$orden) {
    $motivo = null;
    if (!$requisicion) $motivo = 'Elige la requisición para la que vas a generar la orden.';
    elseif (!accesoTipoCompraPermitido($requisicion['tipo_compra'] ?? null)) $motivo = 'Activo Fijo solo genera órdenes de Partida 5000 y Licitación.';
    elseif ($requisicion['estatus'] === 'orden_generada') $motivo = 'La requisición ' . $requisicion['folio'] . ' ya tiene orden de compra.';
    if ($motivo) {
        formIr('orden_compra/requisiciones.php', $motivo, 'error');
    }
}
$etiquetasTipo = ['normal' => 'Compra normal', 'partida_5000' => 'Partida 5000', 'licitacion' => 'Licitación'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orden de Compra — AlmacenaTec</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .form-section-title {
            font-size: 11px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1px; color: var(--c-text-muted);
            padding: 18px 0 8px; border-bottom: 1px solid var(--c-border);
            margin-bottom: 16px;
        }
        .form-section-title i { color: var(--c-primary); }
        .detalle-row {
            background: #f8faff;
            padding: 12px;
            border-radius: var(--radius-sm);
            margin-bottom: 8px;
            border: 1px solid var(--c-border);
        }
        .detalle-row .row { align-items: end; }
        .total-section {
            background: #f0f4f9;
            padding: 16px 20px;
            border-radius: var(--radius-sm);
            margin-top: 16px;
        }
        .total-section .total-row {
            display: flex;
            justify-content: flex-end;
            gap: 40px;
            padding: 4px 0;
            font-size: 14px;
        }
        .total-section .total-row .label { font-weight: 600; color: var(--c-text-muted); width: 120px; text-align: right; }
        .total-section .total-row .value { font-weight: 700; width: 150px; text-align: right; }
        .total-section .total-row.total-final .value { font-size: 20px; color: var(--c-primary); }
        .total-section .total-row.total-final .label { font-size: 16px; color: var(--c-text); }
        .condiciones-section {
            background: #fafbfc;
            padding: 16px 20px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--c-border);
            margin-top: 16px;
        }
        .condiciones-section .row { margin-bottom: 8px; }
        .condiciones-section .row:last-child { margin-bottom: 0; }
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
                <h1><i class="bi bi-cart-check me-2" style="color:var(--c-accent)"></i><?= $orden ? 'Editar Orden de Compra' : 'Orden de Compra' ?></h1>
                <div class="topbar-breadcrumb"><a href="../home/index.php">Inicio</a> &rsaquo; <a href="<?= $orden ? 'ordenes_compra.php' : 'requisiciones.php' ?>"><?= $orden ? 'Órdenes de Compra' : 'Almacén General' ?></a> &rsaquo; <?= $orden ? 'Editar' : 'Orden de Compra' ?></div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
                <span style="font-size:13px;color:var(--c-text-md)"><i class="bi bi-person-circle me-1"></i><?= $nombre ?></span>
                <a href="<?= BASE_PATH ?>logout.php" class="btn-accent-brand" style="padding:6px 12px;font-size:12px"><i class="bi bi-box-arrow-right me-1"></i> Salir</a>
            </div>
        </header>

        <main class="content">
            <div class="card-panel" style="max-width: 1100px; margin: 0 auto;">
                <div style="padding: 24px;">
                    <form method="POST" action="<?= BASE_PATH ?>handlers/save_orden_compra.php" id="formOrden">

                        <?php if ($orden): ?>
                        <input type="hidden" name="orden_id" value="<?= (int)$orden['id'] ?>">
                        <div class="alert alert-warning">
                            <i class="bi bi-pencil-square me-2"></i>
                            Editando la orden <strong><?= $valor('no_orden_compra') ?></strong> de la requisición <strong><?= $valor('no_requisicion') ?></strong>.
                            Los artículos que guardes reemplazan a los anteriores.
                        </div>
                        <?php elseif ($requisicion): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            Generando orden para la requisición: <strong><?= htmlspecialchars($requisicion['folio']) ?></strong>
                            <?php if (!empty($requisicion['tipo_compra'])): ?><span class="badge" style="background:#1B396A"><?= htmlspecialchars($etiquetasTipo[$requisicion['tipo_compra']] ?? $requisicion['tipo_compra']) ?></span><?php endif; ?>
                            - <?= htmlspecialchars($requisicion['descripcion']) ?>
                            <input type="hidden" name="requisicion_id" value="<?= $requisicion['id'] ?>">
                        </div>
                        <?php endif; ?>

                        <!-- ============================================================ -->
                        <!-- SECCIÓN 1: DATOS DE LA ORDEN DE COMPRA                        -->
                        <!-- ============================================================ -->
                        <div class="form-section-title"><i class="bi bi-cart-check me-1"></i>Datos de la Orden de Compra</div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Fecha <span class="text-danger">*</span></label>
                                <input type="date" name="fecha" class="form-control" value="<?= $valor('fecha', date('Y-m-d')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">No. Orden de Compra <span class="text-danger">*</span></label>
                                <input type="text" name="no_orden_compra" class="form-control" placeholder="Ej: OC/IP/2026/1078" value="<?= $valor('no_orden_compra') ?>" required>
                                <small class="text-muted">Formato: OC/IP/2026/1078</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Proveedor <span class="text-danger">*</span></label>
                                <input type="text" name="proveedor" class="form-control" placeholder="Nombre del proveedor" value="<?= $valor('proveedor') ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">No. Requisición <span class="text-danger">*</span></label>
                                <input type="text" name="no_requisicion" class="form-control" placeholder="Ej: REQ/IP/CC/2026/0044" 
                                    value="<?= $orden ? $valor('no_requisicion') : htmlspecialchars($requisicion['folio'] ?? '') ?>" required <?= ($orden || $requisicion) ? 'readonly style="background:#F4F6F9" title="La orden queda ligada a esta requisición"' : '' ?>>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Área Solicitante <span class="text-danger">*</span></label>
                                <input type="text" name="area_solicitante" class="form-control" placeholder="Ej: Departamento de Sistemas"
                                    value="<?= $orden ? $valor('area_solicitante') : htmlspecialchars($requisicion['area_solicitante'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">No. de Artículos</label>
                                <input type="number" id="numArticulos" class="form-control" value="<?= count($detallesForm) ?>" min="1" max="50">
                            </div>
                        </div>

                        <!-- ============================================================ -->
                        <!-- SECCIÓN 2: DETALLE DE LA ORDEN DE COMPRA                       -->
                        <!-- ============================================================ -->
                        <div class="form-section-title"><i class="bi bi-list-ul me-1"></i>Detalle de la Orden de Compra</div>
                        <p class="text-muted" style="font-size:12px;margin-bottom:12px;">
                            <i class="bi bi-info-circle"></i> Complete los datos de cada artículo
                        </p>

                        <div id="detallesContainer">
                            <?php foreach ($detallesForm as $i => $d): ?>
                            <div class="detalle-row" data-index="<?= $i ?>">
                                <div class="row g-2">
                                    <div class="col-md-2">
                                        <label class="form-label">Artículo (Código)</label>
                                        <input type="text" name="detalle_articulo[]" class="form-control" placeholder="Ej: PL-7-120" value="<?= htmlspecialchars((string)($d['articulo_codigo'] ?? '')) ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Nombre y otras características <span class="text-danger">*</span></label>
                                        <input type="text" name="detalle_nombre[]" class="form-control" placeholder="Descripción del artículo" required value="<?= htmlspecialchars((string)($d['nombre_caracteristicas'] ?? '')) ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Unidad de Medida <span class="text-danger">*</span></label>
                                        <input type="text" name="detalle_unidad[]" class="form-control" placeholder="Pza, Kg, Lote" required value="<?= htmlspecialchars((string)($d['unidad_medida'] ?? '')) ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Unidades <span class="text-danger">*</span></label>
                                        <input type="number" name="detalle_unidades[]" class="form-control detalle-cantidad" min="1" value="<?= htmlspecialchars((string)($d['unidades'] + 0)) ?>" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Precio <span class="text-danger">*</span></label>
                                        <input type="number" name="detalle_precio[]" class="form-control detalle-precio" step="0.01" min="0" value="<?= htmlspecialchars((string)($d['precio'] + 0)) ?>" required>
                                    </div>
                                    <div class="col-md-1" style="display:flex;align-items:flex-end;padding-bottom:4px">
                                        <button type="button" class="btn-tbl-danger btn-remove-detalle" style="width:100%" onclick="removeDetalle(this)"><i class="bi bi-trash"></i></button>
                                    </div>
                                </div>
                                <div class="row g-2 mt-2">
                                    <div class="col-md-3 offset-md-9">
                                        <label class="form-label">Descuento</label>
                                        <input type="number" name="detalle_descuento[]" class="form-control detalle-descuento" step="0.01" min="0" value="<?= htmlspecialchars((string)($d['descuento'] + 0)) ?>">
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mt-2">
                            <button type="button" class="btn-outline-brand" onclick="addDetalle()"><i class="bi bi-plus-lg me-1"></i> Agregar artículo</button>
                        </div>

                        <!-- ============================================================ -->
                        <!-- SECCIÓN 3: TOTALES                                            -->
                        <!-- ============================================================ -->
                        <div class="total-section">
                            <div class="total-row">
                                <span class="label">SUBTOTAL:</span>
                                <span class="value" id="subtotalDisplay">$0.00</span>
                            </div>
                            <div class="total-row">
                                <span class="label">IVA (16%):</span>
                                <span class="value" id="ivaDisplay">$0.00</span>
                            </div>
                            <div class="total-row total-final">
                                <span class="label">TOTAL:</span>
                                <span class="value" id="totalDisplay">$0.00</span>
                            </div>
                            <input type="hidden" name="subtotal" id="subtotal_hidden" value="0">
                            <input type="hidden" name="iva" id="iva_hidden" value="0">
                            <input type="hidden" name="total" id="total_hidden" value="0">
                        </div>

                   

                        <!-- ============================================================ -->
                        <!-- BOTONES                                                      -->
                        <!-- ============================================================ -->
                        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px">
                            <a href="<?= $orden ? 'ordenes_compra.php' : 'requisiciones.php' ?>" class="btn-outline-brand"><i class="bi bi-x-lg me-1"></i> Cancelar</a>
                            <button type="submit" class="btn-accent-brand"><i class="bi bi-save me-1"></i> <?= $orden ? 'Guardar cambios' : 'Guardar Orden de Compra' ?></button>
                        </div>

                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="../js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        const s = document.getElementById('sidebar'), o = document.getElementById('sidebarOverlay'), w = document.getElementById('mainWrapper');
        if (window.innerWidth <= 1100) { const open = s.classList.toggle('open'); o.classList.toggle('visible', open); }
        else { s.classList.toggle('collapsed'); w.classList.toggle('sidebar-hidden'); }
    }
    function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('sidebarOverlay').classList.remove('visible'); }

    (function () {
        const p = new URLSearchParams(location.search);
        if (p.get('error')) Avisos.error(p.get('error'));
    })();

    function addDetalle() {
        const container = document.getElementById('detallesContainer');
        const index = container.children.length;
        const template = container.children[0].cloneNode(true);
        template.dataset.index = index;
        
        template.querySelectorAll('input').forEach(el => {
            if (el.type === 'number' && el.classList.contains('detalle-cantidad')) el.value = '1';
            else if (el.type === 'number' && el.classList.contains('detalle-precio')) el.value = '0';
            else if (el.type === 'number' && el.classList.contains('detalle-descuento')) el.value = '0';
            else if (el.type === 'text') el.value = '';
        });
        
        container.appendChild(template);
        calcularTotales();
    }

    function removeDetalle(btn) {
        const container = document.getElementById('detallesContainer');
        if (container.children.length <= 1) {
            alert('Debe haber al menos un artículo.');
            return;
        }
        btn.closest('.detalle-row').remove();
        calcularTotales();
    }

    function calcularTotales() {
        let subtotal = 0;
        const rows = document.querySelectorAll('.detalle-row');
        
        rows.forEach(row => {
            const unidades = parseFloat(row.querySelector('.detalle-cantidad')?.value) || 0;
            const precio = parseFloat(row.querySelector('.detalle-precio')?.value) || 0;
            const descuento = parseFloat(row.querySelector('.detalle-descuento')?.value) || 0;
            const importe = (unidades * precio) - descuento;
            subtotal += importe;
        });

        const iva = subtotal * 0.16;
        const total = subtotal + iva;

        document.getElementById('subtotalDisplay').textContent = '$' + subtotal.toFixed(2);
        document.getElementById('ivaDisplay').textContent = '$' + iva.toFixed(2);
        document.getElementById('totalDisplay').textContent = '$' + total.toFixed(2);
        document.getElementById('subtotal_hidden').value = subtotal.toFixed(2);
        document.getElementById('iva_hidden').value = iva.toFixed(2);
        document.getElementById('total_hidden').value = total.toFixed(2);
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('detalle-cantidad') || 
                e.target.classList.contains('detalle-precio') || 
                e.target.classList.contains('detalle-descuento')) {
                calcularTotales();
            }
        });
        calcularTotales();

        document.getElementById('numArticulos').addEventListener('change', function() {
            const target = parseInt(this.value) || 1;
            const current = document.querySelectorAll('.detalle-row').length;
            if (target > current) {
                for (let i = 0; i < target - current; i++) {
                    addDetalle();
                }
            } else if (target < current) {
                const rows = document.querySelectorAll('.detalle-row');
                for (let i = rows.length - 1; i >= target; i--) {
                    if (rows[i]) rows[i].remove();
                }
                calcularTotales();
            }
        });
    });
</script>
</body>
</html>