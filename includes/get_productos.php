<?php
// includes/get_productos.php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['usuario_id'])) { echo json_encode(['ok'=>false,'error'=>'No autenticado']); exit; }
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/piezas.php';

try {
    asegurarTablaPiezas($pdo);
    $stmt = $pdo->query("SELECT p.id, p.codigo_barras, p.descripcion, p.marca, p.modelo, p.costo_promedio, p.stock_actual, p.stock_minimo, p.activo, p.categoria_id, c.nombre AS categoria, c.tipo AS categoria_tipo, p.unidad_medida_id AS unidad_medida_id, u.nombre AS unidad, u.abreviatura AS unidad_abrev,
               COALESCE(pz.total, 0) AS piezas_total, COALESCE(pz.salidas, 0) AS piezas_salida, COALESCE(pz.prestadas, 0) AS piezas_prestadas, COALESCE(pz.bajas, 0) AS piezas_baja
        FROM productos p
        LEFT JOIN categorias_inventario c ON c.id = p.categoria_id
        LEFT JOIN unidades_medida u ON u.id = p.unidad_medida_id
        LEFT JOIN (
            SELECT producto_id, COUNT(*) AS total, SUM(estatus = 'salida') AS salidas, SUM(estatus = 'prestada') AS prestadas, SUM(estatus = 'baja') AS bajas
            FROM producto_piezas GROUP BY producto_id
        ) pz ON pz.producto_id = p.id
        ORDER BY p.activo DESC, p.descripcion ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['ok' => true, 'productos' => $rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

?>
