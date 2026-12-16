<?php
// includes/get_ordenes.php
// Lista de órdenes de compra con sus artículos (pantalla "Órdenes registradas").
// La consulta usa las columnas reales de ordenes_compra y detalles_orden_compra; la versión anterior
// pedía columnas de un esquema viejo (factura_remision, proyecto, departamento_id…) y fallaba siempre.
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['usuario_id'])) { echo json_encode(['ok'=>false,'error'=>'No autenticado']); exit; }
require_once __DIR__ . '/functions.php';
try {
    $rows = $pdo->query("
        SELECT o.id, o.folio, o.no_orden_compra, o.no_orden_compra AS numero, o.no_requisicion,
               o.proveedor, o.fecha, o.area_solicitante AS departamento,
               r.jefe_solicitante AS jefe_nombre,
               o.descripcion_general, o.condiciones AS observaciones,
               o.estatus, o.subtotal, o.iva, o.total, o.created_at
        FROM ordenes_compra o
        LEFT JOIN requisiciones r ON r.folio = o.no_requisicion
        ORDER BY o.created_at DESC, o.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Artículos de todas las órdenes en una sola consulta (antes era una consulta por orden)
    $detalles = [];
    if ($rows) {
        $ids = array_column($rows, 'id');
        $stmt = $pdo->prepare("
            SELECT d.id, d.orden_compra_id, NULL AS producto_id,
                   d.articulo_codigo AS codigo_barras, d.nombre_caracteristicas AS descripcion,
                   d.unidades AS cantidad, d.unidad_medida AS unidad,
                   d.precio AS precio_unitario, d.precio, d.descuento, d.importe
            FROM detalles_orden_compra d
            WHERE d.orden_compra_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
            ORDER BY d.id
        ");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $d) $detalles[$d['orden_compra_id']][] = $d;
    }
    foreach ($rows as &$r) $r['detalles'] = $detalles[$r['id']] ?? [];
    unset($r);

    echo json_encode(['ok' => true, 'ordenes' => $rows]);
} catch (Exception $e) {
    error_log('get_ordenes: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudieron cargar las órdenes.']);
}
