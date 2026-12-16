<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (!esJefeDepartamento()) {
    header('Location: ' . BASE_PATH . 'home/index.php');
    exit;
}

// Panel de SOLO LECTURA: aquí no hay ningún formulario ni botón que modifique datos, y
// includes/acceso.php impide que un jefe abra cualquier otra pantalla o endpoint del sistema.

$nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario');
$jefeNombre = trim((string)($_SESSION['usuario_nombre'] ?? ''));
$departamento = trim((string)($_SESSION['usuario_departamento'] ?? ''));
$sinDepartamento = ($departamento === '');

// Solo lo que pertenece al departamento. El nombre del departamento se reconoce sin importar cómo se
// escribió: mayúsculas, acentos, espacios de más o prefijos como "Departamento de" (deptoIgual en
// includes/departamentos.php). Antes se buscaba el texto en descripciones, proveedores, etc., lo que
// mostraba registros de otras áreas, y un jefe sin departamento veía todo.
//
// Paso 1 (SQL): trae solo los registros cuyo campo contiene la palabra principal del departamento
//               (la intercalación de MySQL ya ignora mayúsculas y acentos).
// Paso 2 (PHP): se quedan solo los que son exactamente ese departamento según deptoIgual().
$clave = deptoClave($departamento);
$palabras = $clave === '' ? [] : explode(' ', $clave);
usort($palabras, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
$palabraClave = '%' . ($palabras[0] ?? '') . '%';
const JEFE_MAXIMO = 300;

$consultar = function (string $sql, array $params, ?callable $esDelDepartamento = null) use ($pdo, $sinDepartamento): array {
    if ($sinDepartamento) return [];
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($esDelDepartamento) $filas = array_values(array_filter($filas, $esDelDepartamento));
        return array_slice($filas, 0, JEFE_MAXIMO);
    } catch (Exception $e) {
        error_log('jefe_departamento: ' . $e->getMessage());
        return [];
    }
};
$p = [':p' => $palabraClave];

// 1. Requisiciones que pidió el departamento (todas: se usan también para encontrar sus compras)
$requisicionesTodas = $consultar("
    SELECT * FROM requisiciones WHERE area_solicitante LIKE :p ORDER BY id DESC", $p,
    fn($r) => deptoIgual($r['area_solicitante'], $departamento));
$foliosRequisiciones = array_column($requisicionesTodas, 'folio');
$requisiciones = array_slice($requisicionesTodas, 0, JEFE_MAXIMO);

// 2. Activos fijos que recibió o a los que pertenece el departamento
$activos = $consultar("
    SELECT * FROM activos_fijos
    WHERE departamento_recibe LIKE :p OR area_pertenece LIKE :p2
    ORDER BY id DESC", [':p' => $palabraClave, ':p2' => $palabraClave],
    fn($a) => deptoIgual($a['departamento_recibe'], $departamento) || deptoIgual($a['area_pertenece'], $departamento));

// 3. Salidas de inventario hacia el departamento
$salidas = $consultar("
    SELECT s.*, dep.nombre AS departamento_nombre
    FROM salidas_inventario s
    JOIN departamentos dep ON dep.id = s.departamento_id
    WHERE dep.nombre LIKE :p
    ORDER BY s.id DESC", $p,
    fn($s) => deptoIgual($s['departamento_nombre'], $departamento));

// 4. Vales de material del área
$vales_material = $consultar("
    SELECT * FROM vales_material WHERE area_uso LIKE :p ORDER BY id DESC", $p,
    fn($v) => deptoIgual($v['area_uso'], $departamento));

// 5. Vales de herramienta: no guardan área, así que se muestran los que solicitó o autorizó el jefe
//    (el nombre también se compara sin importar mayúsculas, acentos ni espacios)
$claveJefe = deptoClave($jefeNombre);
$vales_herramienta = $claveJefe === '' ? [] : $consultar("
    SELECT * FROM vales_herramienta ORDER BY id DESC", [],
    fn($v) => deptoClave($v['solicita']) === $claveJefe || deptoClave($v['autoriza']) === $claveJefe);

// 6. Compras: órdenes del área o que salieron de una requisición del área
$enFolios = $foliosRequisiciones ? implode(',', array_fill(0, count($foliosRequisiciones), '?')) : "''";
$compras = $consultar("
    SELECT c.*,
           oc.no_orden_compra, oc.no_requisicion, oc.fecha AS fecha_orden, oc.proveedor, oc.total,
           f.numero_factura AS no_factura,
           oc.area_solicitante,
           oc.descripcion_general AS descripcion,
           fin.pagado,
           fin.fecha_pago
    FROM compras c
    JOIN ordenes_compra oc ON oc.id = c.orden_compra_id
    LEFT JOIN facturas f ON f.id = c.factura_id
    LEFT JOIN finanzas fin ON fin.compra_id = c.id
    WHERE oc.area_solicitante LIKE ? OR oc.no_requisicion IN ($enFolios)
    ORDER BY c.id DESC", array_merge([$palabraClave], $foliosRequisiciones),
    fn($c) => deptoIgual($c['area_solicitante'], $departamento) || in_array($c['no_requisicion'], $foliosRequisiciones, true));

/** Artículos de cada registro, agrupados por el id del registro padre. */
$articulos = function (string $sql, array $ids) use ($pdo): array {
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) return [];
    try {
        $stmt = $pdo->prepare(sprintf($sql, implode(',', array_fill(0, count($ids), '?'))));
        $stmt->execute($ids);
        $grupos = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) $grupos[$fila['padre_id']][] = $fila;
        return $grupos;
    } catch (Exception $e) {
        error_log('jefe_departamento (artículos): ' . $e->getMessage());
        return [];
    }
};

// Artículos para el detalle de cada registro
$artSalidas = $articulos("
    SELECT ds.salida_id AS padre_id, ds.descripcion, ds.cantidad, u.abreviatura AS unidad, ds.precio_unitario, ds.importe
    FROM detalles_salida ds LEFT JOIN unidades_medida u ON u.id = ds.unidad_medida_id
    WHERE ds.salida_id IN (%s) ORDER BY ds.id", array_column($salidas, 'id'));
$artValesMaterial = $articulos("
    SELECT dv.vale_material_id AS padre_id, dv.descripcion, dv.cantidad, u.abreviatura AS unidad, dv.precio_unitario, dv.importe
    FROM detalles_vale_material dv LEFT JOIN unidades_medida u ON u.id = dv.unidad_medida_id
    WHERE dv.vale_material_id IN (%s) ORDER BY dv.id", array_column($vales_material, 'id'));
$artValesHerramienta = $articulos("
    SELECT dv.vale_herramienta_id AS padre_id, dv.descripcion, dv.cantidad, u.abreviatura AS unidad, dv.precio_unitario, dv.importe
    FROM detalles_vale_herramienta dv LEFT JOIN unidades_medida u ON u.id = dv.unidad_medida_id
    WHERE dv.vale_herramienta_id IN (%s) ORDER BY dv.id", array_column($vales_herramienta, 'id'));
$artCompras = $articulos("
    SELECT d.orden_compra_id AS padre_id, d.nombre_caracteristicas AS descripcion, d.unidades AS cantidad, d.unidad_medida AS unidad, d.precio AS precio_unitario, d.importe
    FROM detalles_orden_compra d
    WHERE d.orden_compra_id IN (%s) ORDER BY d.id", array_column($compras, 'orden_compra_id'));

/** Fecha en formato dd/mm/aaaa, sin hora. */
function fechaCorta($fecha): string {
    if (!$fecha) return '—';
    $t = strtotime((string)$fecha);
    return $t ? date('d/m/Y', $t) : htmlspecialchars((string)$fecha);
}

/** JSON seguro para incrustar dentro de <script>. */
function jsonScript($datos): string {
    return json_encode($datos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

$h = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Departamento — AlmacenaTec</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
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
        .table-almacenatec {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            background: #FFFFFF;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,.07), 0 4px 14px rgba(0,0,0,.05);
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
        .table-responsive-almacenatec { overflow-x: auto; border-radius: 10px; }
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
        .badge-almacenatec {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-almacenatec.pendiente { background: rgba(230,209,148,.45); color: #7a5c18; }
        .badge-almacenatec.autorizada,
        .badge-almacenatec.autorizado { background: rgba(27,57,106,.12); color: #1B396A; }
        .badge-almacenatec.entregada,
        .badge-almacenatec.entregado { background: #d1fae5; color: #059669; }
        .badge-almacenatec.devuelto { background: #dcfce7; color: #15803d; }
        .badge-almacenatec.cancelada,
        .badge-almacenatec.cancelado { background: rgba(155,34,71,.12); color: #9B2247; }
        .badge-almacenatec.pagado { background: rgba(27,57,106,.12); color: #1B396A; }
        .badge-almacenatec.activo { background: #d1fae5; color: #059669; }
        .badge-almacenatec.inactivo { background: rgba(155,34,71,.12); color: #9B2247; }
        .badge-almacenatec.orden_generada { background: #d1fae5; color: #059669; }
        .badge-almacenatec.rechazada { background: rgba(155,34,71,.12); color: #9B2247; }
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
        .btn-accent-almacenatec:hover { background: #611232; color: #FFFFFF; }
        .btn-ver-almacenatec {
            background: rgba(27,57,106,.08);
            color: #1B396A;
            border: none;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-ver-almacenatec:hover {
            background: #1B396A;
            color: #FFFFFF;
        }
        .info-banner {
            background: linear-gradient(135deg, #1B396A, #12274A);
            color: #fff;
            padding: 20px 24px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .info-banner h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 4px;
        }
        .info-banner p {
            font-size: 13px;
            color: rgba(255,255,255,.7);
            margin: 0;
        }
        .info-banner i { color: #E6D194; }
        .resumen-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
            border-left: 4px solid #1B396A;
        }
        .resumen-card .numero {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 800;
            color: #1B396A;
        }
        .resumen-card .label {
            font-size: 12px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-top: 4px;
        }
        .sin-resultados {
            text-align: center;
            padding: 40px 20px;
            color: #807E82;
        }
        .sin-resultados i {
            font-size: 48px;
            display: block;
            margin-bottom: 12px;
            color: #E2E8F0;
        }

        /* Modal detalle */
        .modal-header-almacenatec {
            background: #1B396A;
            color: #fff;
            border-radius: 10px 10px 0 0;
            padding: 16px 20px;
            border-bottom: 3px solid #E6D194;
        }
        .modal-header-almacenatec h5 { color: #fff; margin: 0; }
        .modal-header-almacenatec .btn-close { filter: invert(1); }
        .detalle-row {
            display: flex;
            padding: 8px 0;
            border-bottom: 1px solid #F4F6F9;
        }
        .detalle-row:last-child { border-bottom: none; }
        .detalle-row .label {
            font-weight: 600;
            color: #475569;
            width: 180px;
            flex-shrink: 0;
            font-size: 13px;
        }
        .buscador-jefe { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .buscador-jefe .campo { position: relative; flex: 1; min-width: 240px; max-width: 460px; }
        .buscador-jefe .campo i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #807E82; }
        .buscador-jefe input { width: 100%; padding: 9px 12px 9px 36px; border: 1.5px solid #E2E8F0; border-radius: 8px; font-size: 13.5px; }
        .buscador-jefe input:focus { outline: none; border-color: #1B396A; box-shadow: 0 0 0 3px rgba(27,57,106,.1); }
        .solo-lectura { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 20px; background: rgba(27,57,106,.08); color: #1B396A; font-size: 12px; font-weight: 600; }
        .aviso-depto { background: #FFFBEB; border: 1px solid #E6D194; color: #7a5c18; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; font-size: 13.5px; }
        .tabla-articulos { width: 100%; font-size: 12.5px; margin-top: 6px; border-collapse: collapse; }
        .tabla-articulos th { background: #F4F6F9; color: #475569; font-weight: 600; padding: 6px 8px; text-align: left; }
        .tabla-articulos td { padding: 6px 8px; border-bottom: 1px solid #F4F6F9; }
        .tabla-articulos .num { text-align: right; white-space: nowrap; }
        .detalle-row .value {
            color: #161A1D;
            font-size: 13px;
            flex: 1;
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
                <h1><i class="bi bi-building me-2" style="color:#1B396A"></i>Mi Departamento</h1>
                <div class="topbar-breadcrumb"><a href="home/index.php">Inicio</a> &rsaquo; <?= htmlspecialchars($departamento) ?></div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
                <span style="font-size:13px;color:#475569"><i class="bi bi-person-circle me-1"></i><?= $nombre ?></span>
                <a href="logout.php" class="btn-accent-almacenatec" style="padding:6px 12px;font-size:12px"><i class="bi bi-box-arrow-right me-1"></i> Salir</a>
            </div>
        </header>

        <main class="content">

            <!-- Banner de información -->
            <div class="info-banner">
                <h2><i class="bi bi-building me-2"></i>Departamento de <?= htmlspecialchars($departamento) ?></h2>
                <p><i class="bi bi-info-circle me-1"></i>Vista de solo lectura — Solo se muestran los registros de su departamento</p>
            </div>

            <?php if ($sinDepartamento): ?>
            <div class="aviso-depto">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Su cuenta no tiene un departamento asignado, por eso no se muestra ninguna información.
                Pida al administrador que le asigne su departamento en <strong>Usuarios</strong>.
            </div>
            <?php endif; ?>

            <div class="buscador-jefe">
                <div class="campo">
                    <i class="bi bi-search"></i>
                    <input type="search" id="buscarJefe" placeholder="Buscar en todas las tablas (folio, descripción, proveedor…)">
                </div>
                <span class="solo-lectura"><i class="bi bi-eye"></i> Solo consulta: no se puede modificar nada</span>
            </div>

            <!-- Botón de Gestión de Usuarios para Jefes -->
            <a href="usuarios/main_usuarios.php" style="display: flex; align-items: center; background: #fff; border: 1px solid #E2E8F0; border-radius: 12px; padding: 20px; margin-bottom: 24px; text-decoration: none; box-shadow: 0 4px 10px rgba(0,0,0,.03); transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <div style="width: 48px; height: 48px; background: rgba(27,57,106,.10); border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 16px;">
                    <i class="bi bi-people-fill" style="font-size: 24px; color: #1B396A;"></i>
                </div>
                <div style="flex-grow: 1;">
                    <h5 style="margin: 0; color: #161A1D; font-weight: 600; font-size: 16px;">Gestión de Usuarios</h5>
                    <span style="color: #807E82; font-size: 14px;">Crear y administrar cuentas de tu departamento</span>
                </div>
                <i class="bi bi-chevron-right" style="font-size: 20px; color: #807E82;"></i>
            </a>

            <!-- Resumen de cantidades -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="resumen-card">
                        <div class="numero"><?= count($requisiciones) ?></div>
                        <div class="label">Requisiciones</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="resumen-card">
                        <div class="numero"><?= count($activos) ?></div>
                        <div class="label">Activos Fijos</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="resumen-card">
                        <div class="numero"><?= count($vales_material) + count($vales_herramienta) ?></div>
                        <div class="label">Vales</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="resumen-card">
                        <div class="numero"><?= count($compras) ?></div>
                        <div class="label">Compras</div>
                    </div>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- REQUISICIONES                                                 -->
            <!-- ============================================================ -->
            <div class="tabla-titulo">
                <i class="bi bi-file-earmark-text"></i>
                Requisiciones
                <small>Solicitudes de su departamento</small>
            </div>

            <div class="card-panel" style="margin-bottom:24px;">
                <div class="table-responsive-almacenatec">
                    <table class="table-almacenatec">
                        <thead>
                            <tr>
                                <th><i class="bi bi-hash"></i> Folio</th>
                                <th><i class="bi bi-calendar"></i> Fecha</th>
                                <th><i class="bi bi-person"></i> Jefe Solicitante</th>
                                <th><i class="bi bi-tag"></i> Partida</th>
                                <th><i class="bi bi-cash"></i> Costo Estimado</th>
                                <th><i class="bi bi-info-circle"></i> Estatus</th>
                                <th><i class="bi bi-tools"></i> Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requisiciones)): ?>
                            <tr><td colspan="7"><div class="sin-resultados"><i class="bi bi-inbox"></i>No hay requisiciones para su departamento.</div></td></tr>
                            <?php else: ?>
                            <?php foreach ($requisiciones as $r): ?>
                            <tr>
                                <td><span style="font-weight:600;color:#1B396A"><?= htmlspecialchars($r['folio'] ?? '') ?></span></td>
                                <td><?= fechaCorta($r['fecha'] ?? null) ?></td>
                                <td><?= htmlspecialchars($r['jefe_solicitante'] ?? '') ?></td>
                                <td><?= htmlspecialchars($r['partida'] ?? '') ?></td>
                                <td>$<?= number_format($r['costo_estimado_total'] ?? 0, 2) ?></td>
                                <td><span class="badge-almacenatec <?= $h($r['estatus'] ?? 'pendiente') ?>"><?= $h(ucfirst(str_replace('_', ' ', $r['estatus'] ?? 'Pendiente'))) ?></span></td>
                                <td>
                                    <button class="btn-ver-almacenatec" onclick="verRequisicion(<?= $r['id'] ?>)">
                                        <i class="bi bi-eye"></i> Ver más
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- ACTIVOS FIJOS                                                 -->
            <!-- ============================================================ -->
            <div class="tabla-titulo">
                <i class="bi bi-safe-fill"></i>
                Activos Fijos
                <small>Bienes que recibió o que pertenecen a su departamento</small>
            </div>

            <div class="card-panel" style="margin-bottom:24px;">
                <div class="table-responsive-almacenatec">
                    <table class="table-almacenatec">
                        <thead>
                            <tr>
                                <th><i class="bi bi-hash"></i> Folio</th>
                                <th><i class="bi bi-info-circle"></i> Descripción</th>
                                <th><i class="bi bi-tag"></i> Marca/Modelo</th>
                                <th><i class="bi bi-person"></i> Resguardante</th>
                                <th><i class="bi bi-circle"></i> Disponible</th>
                                <th><i class="bi bi-tools"></i> Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($activos)): ?>
                            <tr><td colspan="6"><div class="sin-resultados"><i class="bi bi-inbox"></i>No hay activos fijos relacionados con su departamento.</div></td></tr>
                            <?php else: ?>
                            <?php foreach ($activos as $a): ?>
                            <tr>
                                <td><span style="font-weight:600;color:#1B396A"><?= htmlspecialchars($a['folio'] ?? '') ?></span></td>
                                <td><?= htmlspecialchars($a['descripcion_bien'] ?? '') ?></td>
                                <td><?= htmlspecialchars(($a['marca'] ?? '') . ' ' . ($a['modelo'] ?? '')) ?></td>
                                <td><?= htmlspecialchars($a['resguardante'] ?? '—') ?></td>
                                <td><span class="badge-almacenatec <?= $a['disponible'] ? 'activo' : 'inactivo' ?>"><?= $a['disponible'] ? 'Disponible' : 'No disponible' ?></span></td>
                                <td>
                                    <button class="btn-ver-almacenatec" onclick="verActivo(<?= $a['id'] ?>)">
                                        <i class="bi bi-eye"></i> Ver más
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- SALIDAS DE INVENTARIO                                          -->
            <!-- ============================================================ -->
            <div class="tabla-titulo">
                <i class="bi bi-clipboard2-data"></i>
                Salidas de Inventario
                <small>Movimientos de su departamento</small>
            </div>

            <div class="card-panel" style="margin-bottom:24px;">
                <div class="table-responsive-almacenatec">
                    <table class="table-almacenatec">
                        <thead>
                            <tr>
                                <th><i class="bi bi-hash"></i> Folio</th>
                                <th><i class="bi bi-calendar"></i> Fecha</th>
                                <th><i class="bi bi-building"></i> Departamento</th>
                                <th><i class="bi bi-person"></i> Proveedor</th>
                                <th><i class="bi bi-info-circle"></i> Observaciones</th>
                                <th><i class="bi bi-tools"></i> Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($salidas)): ?>
                            <tr><td colspan="6"><div class="sin-resultados"><i class="bi bi-inbox"></i>No hay salidas de inventario para su departamento.</div></td></tr>
                            <?php else: ?>
                            <?php foreach ($salidas as $s): ?>
                            <tr>
                                <td><span style="font-weight:600;color:#1B396A"><?= htmlspecialchars($s['folio'] ?? '') ?></span></td>
                                <td><?= fechaCorta($s['fecha'] ?? null) ?></td>
                                <td><?= htmlspecialchars($s['departamento_nombre'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($s['proveedor'] ?? '') ?></td>
                                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($s['observaciones'] ?? '') ?></td>
                                <td>
                                    <button class="btn-ver-almacenatec" onclick="verSalida(<?= $s['id'] ?>)">
                                        <i class="bi bi-eye"></i> Ver más
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- VALES DE MATERIAL                                             -->
            <!-- ============================================================ -->
            <div class="tabla-titulo">
                <i class="bi bi-file-earmark-text"></i>
                Vales de Material
                <small>Solicitudes de su departamento</small>
            </div>

            <div class="card-panel" style="margin-bottom:24px;">
                <div class="table-responsive-almacenatec">
                    <table class="table-almacenatec">
                        <thead>
                            <tr>
                                <th><i class="bi bi-hash"></i> Folio</th>
                                <th><i class="bi bi-calendar"></i> Fecha</th>
                                <th><i class="bi bi-person"></i> Solicita</th>
                                <th><i class="bi bi-geo-alt"></i> Área de uso</th>
                                <th><i class="bi bi-info-circle"></i> Estatus</th>
                                <th><i class="bi bi-tools"></i> Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vales_material)): ?>
                            <tr><td colspan="6"><div class="sin-resultados"><i class="bi bi-inbox"></i>No hay vales de material para su departamento.</div></td></tr>
                            <?php else: ?>
                            <?php foreach ($vales_material as $v): ?>
                            <tr>
                                <td><span style="font-weight:600;color:#1B396A"><?= htmlspecialchars($v['folio'] ?? '') ?></span></td>
                                <td><?= htmlspecialchars($v['fecha'] ?? '') ?></td>
                                <td><?= htmlspecialchars($v['solicita'] ?? '') ?></td>
                                <td><?= htmlspecialchars($v['area_uso'] ?? '') ?></td>
                                <td><span class="badge-almacenatec <?= $v['estatus'] ?? 'pendiente' ?>"><?= ucfirst($v['estatus'] ?? 'Pendiente') ?></span></td>
                                <td>
                                    <button class="btn-ver-almacenatec" onclick="verValeMaterial(<?= $v['id'] ?>)">
                                        <i class="bi bi-eye"></i> Ver más
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- VALES DE HERRAMIENTA                                          -->
            <!-- ============================================================ -->
            <div class="tabla-titulo">
                <i class="bi bi-tools"></i>
                Vales de Herramienta
                <small>Vales que usted solicitó o autorizó (estos vales no registran el área)</small>
            </div>

            <div class="card-panel" style="margin-bottom:24px;">
                <div class="table-responsive-almacenatec">
                    <table class="table-almacenatec">
                        <thead>
                            <tr>
                                <th><i class="bi bi-hash"></i> Folio</th>
                                <th><i class="bi bi-calendar"></i> Fecha</th>
                                <th><i class="bi bi-person"></i> Solicita</th>
                                <th><i class="bi bi-person-check"></i> Autoriza</th>
                                <th><i class="bi bi-info-circle"></i> Estatus</th>
                                <th><i class="bi bi-tools"></i> Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vales_herramienta)): ?>
                            <tr><td colspan="6"><div class="sin-resultados"><i class="bi bi-inbox"></i>No hay vales de herramienta para su departamento.</div></td></tr>
                            <?php else: ?>
                            <?php foreach ($vales_herramienta as $v): ?>
                            <tr>
                                <td><span style="font-weight:600;color:#1B396A"><?= htmlspecialchars($v['folio'] ?? '') ?></span></td>
                                <td><?= htmlspecialchars($v['fecha'] ?? '') ?></td>
                                <td><?= htmlspecialchars($v['solicita'] ?? '') ?></td>
                                <td><?= htmlspecialchars($v['autoriza'] ?? '') ?></td>
                                <td><span class="badge-almacenatec <?= $v['estatus'] ?? 'pendiente' ?>"><?= ucfirst($v['estatus'] ?? 'Pendiente') ?></span></td>
                                <td>
                                    <button class="btn-ver-almacenatec" onclick="verValeHerramienta(<?= $v['id'] ?>)">
                                        <i class="bi bi-eye"></i> Ver más
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- COMPRAS                                                       -->
            <!-- ============================================================ -->
            <div class="tabla-titulo">
                <i class="bi bi-cart-check"></i>
                Compras
                <small>Compras de su departamento o de sus requisiciones</small>
            </div>

            <div class="card-panel">
                <div class="table-responsive-almacenatec">
                    <table class="table-almacenatec">
                        <thead>
                            <tr>
                                <th><i class="bi bi-hash"></i> No. Orden</th>
                                <th><i class="bi bi-file-earmark"></i> Factura</th>
                                <th><i class="bi bi-info-circle"></i> Descripción</th>
                                <th><i class="bi bi-check-circle"></i> Entregado</th>
                                <th><i class="bi bi-credit-card"></i> Pagado</th>
                                <th><i class="bi bi-clock"></i> Fecha pago</th>
                                <th><i class="bi bi-tools"></i> Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($compras)): ?>
                            <tr><td colspan="7"><div class="sin-resultados"><i class="bi bi-inbox"></i>No hay compras para su departamento.</div></td></tr>
                            <?php else: ?>
                            <?php foreach ($compras as $c): ?>
                            <tr>
                                <td><span style="font-weight:600;color:#1B396A"><?= htmlspecialchars($c['no_orden_compra'] ?? '') ?></span></td>
                                <td><?= htmlspecialchars($c['no_factura'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($c['descripcion'] ?? '') ?></td>
                                <td><span class="badge-almacenatec <?= $c['entregado'] ? 'entregado' : 'pendiente' ?>"><?= $c['entregado'] ? '✅ Entregado' : '⏳ Pendiente' ?></span></td>
                                <td><span class="badge-almacenatec <?= $c['pagado'] ? 'pagado' : 'pendiente' ?>"><?= $c['pagado'] ? '✅ Pagado' : '⏳ Pendiente' ?></span></td>
                                <td><?= $c['fecha_pago'] ? date('d/m/Y', strtotime($c['fecha_pago'])) : '—' ?></td>
                                <td>
                                    <button class="btn-ver-almacenatec" onclick="verCompra(<?= $c['orden_compra_id'] ?>)">
                                        <i class="bi bi-eye"></i> Ver más
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: DETALLE GENÉRICO                                       -->
<!-- ============================================================ -->
<div class="modal fade" id="modalDetalle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header-almacenatec">
                <h5 class="modal-title" id="modalDetalleTitle"><i class="bi bi-info-circle me-2"></i>Detalle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalDetalleBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn-outline-almacenatec" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1"></i> Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script src="js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        const s = document.getElementById('sidebar'), o = document.getElementById('sidebarOverlay'), w = document.getElementById('mainWrapper');
        if (window.innerWidth <= 1100) { const open = s.classList.toggle('open'); o.classList.toggle('visible', open); }
        else { s.classList.toggle('collapsed'); w.classList.toggle('sidebar-hidden'); }
    }
    function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('sidebarOverlay').classList.remove('visible'); }

    function escapeHtml(text) {
        if (!text && text !== 0) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Buscador: filtra las filas de todas las tablas del panel
    document.getElementById('buscarJefe').addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('.table-almacenatec tbody').forEach(tbody => {
            let visibles = 0;
            tbody.querySelectorAll('tr').forEach(tr => {
                if (tr.querySelector('.sin-resultados') || tr.classList.contains('sin-coincidencias')) return;
                const ok = !q || tr.textContent.toLowerCase().includes(q);
                tr.style.display = ok ? '' : 'none';
                if (ok) visibles++;
            });
            let aviso = tbody.querySelector('.sin-coincidencias');
            const filas = tbody.querySelectorAll('tr:not(.sin-coincidencias)').length;
            const hayDatos = !tbody.querySelector('.sin-resultados');
            if (hayDatos && filas && !visibles) {
                if (!aviso) {
                    aviso = document.createElement('tr');
                    aviso.className = 'sin-coincidencias';
                    aviso.innerHTML = `<td colspan="${tbody.closest('table').querySelectorAll('thead th').length}" style="text-align:center;color:#807E82;padding:14px">Sin coincidencias</td>`;
                    tbody.appendChild(aviso);
                }
            } else if (aviso) aviso.remove();
        });
    });

    const dinero = n => Number(n || 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });
    const fecha = f => f ? String(f).substring(0, 10).split('-').reverse().join('/') : '—';

    /** Tabla de artículos (solo lectura) para el detalle. */
    function tablaArticulos(lista) {
        if (!lista || !lista.length) return '<p style="font-size:13px;color:#807E82;margin:10px 0 0">Sin artículos registrados.</p>';
        let total = 0;
        const filas = lista.map(a => {
            total += Number(a.importe || 0);
            return `<tr><td>${escapeHtml(a.descripcion)}</td><td class="num">${Number(a.cantidad).toLocaleString('es-MX', { maximumFractionDigits: 2 })} ${escapeHtml(a.unidad || '')}</td><td class="num">${dinero(a.precio_unitario)}</td><td class="num">${dinero(a.importe)}</td></tr>`;
        }).join('');
        return `<h6 style="margin:16px 0 4px;font-weight:700;color:#1B396A"><i class="bi bi-list-ul me-1"></i>Artículos</h6>
            <table class="tabla-articulos"><thead><tr><th>Descripción</th><th class="num">Cantidad</th><th class="num">Precio</th><th class="num">Importe</th></tr></thead>
            <tbody>${filas}</tbody><tfoot><tr><td colspan="3" class="num" style="font-weight:700">Suma de artículos</td><td class="num" style="font-weight:700">${dinero(total)}</td></tr></tfoot></table>`;
    }

    const ARTICULOS = {
        salidas: <?= jsonScript($artSalidas) ?>,
        valesMaterial: <?= jsonScript($artValesMaterial) ?>,
        valesHerramienta: <?= jsonScript($artValesHerramienta) ?>,
        compras: <?= jsonScript($artCompras) ?>,
    };

    function row(label, value) {
        return `<div class="detalle-row"><div class="label">${label}</div><div class="value">${escapeHtml(value) || '—'}</div></div>`;
    }

    // ── VER REQUISICIÓN ──
    function verRequisicion(id) {
        const r = <?= jsonScript($requisiciones) ?>.find(x => x.id == id);
        if (!r) return alert('Requisición no encontrada');
        let html = '';
        html += row('Folio', r.folio);
        html += row('Fecha', fecha(r.fecha));
        html += row('Jefe Solicitante', r.jefe_solicitante);
        html += row('Área Solicitante', r.area_solicitante);
        html += row('Programa Operativo Anual', r.programa_operativo_anual ? '✅ Completado' : '❌ No completado');
        html += row('Clave Presupuestal', r.clave_presupuestal);
        html += row('Partida', r.partida);
        html += row('Cantidad', r.cantidad);
        html += row('Unidad', r.unidad);
        html += row('Descripción', r.descripcion);
        html += row('Costo Estimado Total', dinero(r.costo_estimado_total));
        html += row('Estatus', r.estatus);
        document.getElementById('modalDetalleTitle').innerHTML = '<i class="bi bi-file-earmark-text me-2"></i>Detalle de Requisición';
        document.getElementById('modalDetalleBody').innerHTML = html;
        new bootstrap.Modal(document.getElementById('modalDetalle')).show();
    }

    // ── VER ACTIVO ──
    function verActivo(id) {
        const a = <?= jsonScript($activos) ?>.find(x => x.id == id);
        if (!a) return alert('Activo no encontrado');
        let html = '';
        html += row('Folio', a.folio);
        html += row('Núm. Oficina', a.num_oficina);
        html += row('Fecha', fecha(a.fecha));
        html += row('Jefe de Departamento', a.jefe_departamento);
        html += row('Descripción del Bien', a.descripcion_bien);
        html += row('Número SIMENU', a.num_simenu);
        html += row('Código SEP', a.sep);
        html += row('Etiqueta', a.etiqueta);
        html += row('Departamento que Recibe', a.departamento_recibe);
        html += row('Área Pertenece', a.area_pertenece);
        html += row('Resguardante', a.resguardante);
        html += row('Marca', a.marca);
        html += row('Modelo', a.modelo);
        html += row('Serie', a.serie);
        html += row('Disponible', a.disponible ? '✅ Sí' : '❌ No');
        if (a.memoria_ram) html += row('Memoria RAM', a.memoria_ram);
        if (a.sistema_operativo) html += row('Sistema Operativo', a.sistema_operativo);
        if (a.tipo_disco) html += row('Tipo de Disco', a.tipo_disco);
        if (a.capacidad_disco) html += row('Capacidad del Disco', a.capacidad_disco);
        if (a.anio_asignacion) html += row('Año de Asignación', a.anio_asignacion);
        if (a.antiguedad) html += row('Antigüedad', a.antiguedad + ' años');
        if (a.aire_tipo) html += row('Tipo de Aire', a.aire_tipo);
        if (a.aire_capacidad) html += row('Capacidad', a.aire_capacidad);
        if (a.aire_ubicacion) html += row('Ubicación', a.aire_ubicacion);
        if (a.aire_tecnologia) html += row('Tecnología', a.aire_tecnologia);
        if (a.aire_ciclo) html += row('Ciclo de Climatización', a.aire_ciclo);
        if (a.aire_funciona !== undefined && a.aire_funciona !== null) html += row('Funciona', a.aire_funciona ? '✅ Sí' : '❌ No');
        document.getElementById('modalDetalleTitle').innerHTML = '<i class="bi bi-safe-fill me-2"></i>Detalle de Activo Fijo';
        document.getElementById('modalDetalleBody').innerHTML = html;
        new bootstrap.Modal(document.getElementById('modalDetalle')).show();
    }

    // ── VER SALIDA ──
    function verSalida(id) {
        const s = <?= jsonScript($salidas) ?>.find(x => x.id == id);
        if (!s) return alert('Salida no encontrada');
        let html = '';
        html += row('Folio', s.folio);
        html += row('Fecha', fecha(s.fecha));
        html += row('Departamento', s.departamento_nombre);
        html += row('Proveedor', s.proveedor);
        html += row('Factura', s.factura);
        html += row('Proyecto', s.proyecto);
        html += row('Observaciones', s.observaciones);
        html += tablaArticulos(ARTICULOS.salidas[s.id]);
        document.getElementById('modalDetalleTitle').innerHTML = '<i class="bi bi-clipboard2-data me-2"></i>Detalle de Salida';
        document.getElementById('modalDetalleBody').innerHTML = html;
        new bootstrap.Modal(document.getElementById('modalDetalle')).show();
    }

    // ── VER VALE DE MATERIAL ──
    function verValeMaterial(id) {
        const v = <?= jsonScript($vales_material) ?>.find(x => x.id == id);
        if (!v) return alert('Vale no encontrado');
        let html = '';
        html += row('Folio', v.folio);
        html += row('Fecha', fecha(v.fecha));
        html += row('Solicita', v.solicita);
        html += row('Área de Uso', v.area_uso);
        html += row('Descripción', v.descripcion);
        html += row('Autoriza', v.autoriza);
        html += row('Estatus', v.estatus);
        html += tablaArticulos(ARTICULOS.valesMaterial[v.id]);
        document.getElementById('modalDetalleTitle').innerHTML = '<i class="bi bi-file-earmark-text me-2"></i>Detalle de Vale de Material';
        document.getElementById('modalDetalleBody').innerHTML = html;
        new bootstrap.Modal(document.getElementById('modalDetalle')).show();
    }

    // ── VER VALE DE HERRAMIENTA ──
    function verValeHerramienta(id) {
        const v = <?= jsonScript($vales_herramienta) ?>.find(x => x.id == id);
        if (!v) return alert('Vale no encontrado');
        let html = '';
        html += row('Folio', v.folio);
        html += row('Fecha', fecha(v.fecha));
        html += row('Solicita', v.solicita);
        html += row('Descripción', v.descripcion);
        html += row('Autoriza', v.autoriza);
        html += row('Estatus', v.estatus);
        html += tablaArticulos(ARTICULOS.valesHerramienta[v.id]);
        document.getElementById('modalDetalleTitle').innerHTML = '<i class="bi bi-tools me-2"></i>Detalle de Vale de Herramienta';
        document.getElementById('modalDetalleBody').innerHTML = html;
        new bootstrap.Modal(document.getElementById('modalDetalle')).show();
    }

    // ── VER COMPRA ──
    function verCompra(ordenId) {
        const c = <?= jsonScript($compras) ?>.find(x => x.orden_compra_id == ordenId);
        if (!c) return alert('Compra no encontrada');
        let html = '';
        html += row('No. Orden', c.no_orden_compra);
        html += row('Fecha de la orden', fecha(c.fecha_orden));
        html += row('Requisición', c.no_requisicion);
        html += row('Proveedor', c.proveedor);
        html += row('No. Factura', c.no_factura);
        html += row('Descripción', c.descripcion);
        html += row('Total', dinero(c.total));
        html += row('Entregado', c.entregado ? '✅ Sí' + (c.fecha_entrega ? ' (' + fecha(c.fecha_entrega) + ')' : '') : '❌ No');
        html += row('Pagado', c.pagado ? '✅ Sí' : '❌ No');
        html += row('Fecha de Pago', fecha(c.fecha_pago));
        html += tablaArticulos(ARTICULOS.compras[c.orden_compra_id]);
        document.getElementById('modalDetalleTitle').innerHTML = '<i class="bi bi-cart-check me-2"></i>Detalle de Compra';
        document.getElementById('modalDetalleBody').innerHTML = html;
        new bootstrap.Modal(document.getElementById('modalDetalle')).show();
    }
</script>
</body>
</html>