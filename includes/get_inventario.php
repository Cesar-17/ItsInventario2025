<?php
// includes/get_inventario.php
// Inventario actual: stock, consumo de los últimos 30 días y estado de cada producto.
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['ok' => false, 'error' => 'No autenticado']);
    exit;
}

$rol = $_SESSION['usuario_rol'] ?? 'usuario';
if (strpos($rol, 'jefe_') === 0 || in_array($rol, ['usuario', 'activo_fijo', 'almacen_general', 'finanzas', 'compras'])) {
    echo json_encode(['ok' => false, 'error' => 'No tienes permisos para ver el inventario']);
    exit;
}

require_once __DIR__ . '/db.php';

const DIAS_CONSUMO = 30;
const DIAS_AVISO = 7;
const FACTOR_STOCK_BAJO = 1.5;

try {
    $sql = "
        SELECT p.id, p.codigo_barras, p.descripcion, p.marca, p.modelo,
               p.stock_actual, p.stock_minimo, p.costo_promedio,
               c.nombre AS categoria, c.tipo AS categoria_tipo, u.nombre AS unidad, u.abreviatura AS unidad_abrev,
               COALESCE(pr.prestadas, 0) AS prestadas,
               COALESCE(cm.cantidad, 0) AS consumo_periodo
        FROM productos p
        LEFT JOIN categorias_inventario c ON c.id = p.categoria_id
        LEFT JOIN unidades_medida u ON u.id = p.unidad_medida_id
        LEFT JOIN (
            SELECT d.producto_id, SUM(d.cantidad) AS cantidad
            FROM detalles_vale_material d
            JOIN vales_material v ON v.id = d.vale_material_id
            WHERE v.estatus <> 'cancelado' AND v.fecha >= DATE_SUB(CURDATE(), INTERVAL " . DIAS_CONSUMO . " DAY)
            GROUP BY d.producto_id
        ) cm ON cm.producto_id = p.id
        -- Herramientas: prestar no es consumir; las prestadas siguen contando como inventario
        LEFT JOIN (
            SELECT producto_id, COUNT(*) AS prestadas
            FROM producto_piezas
            WHERE estatus = 'prestada'
            GROUP BY producto_id
        ) pr ON pr.producto_id = p.id
        WHERE p.activo = 1
        ORDER BY p.descripcion ASC
    ";

    $productos = [];
    $resumen = [
        'total_productos' => 0,
        'total_unidades'  => 0,
        'valor_total'     => 0.0,
        'agotados'        => 0,
        'criticos'        => 0,
        'bajos'           => 0,
    ];

    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $esHerramienta = $p['categoria_tipo'] === 'herramienta';
        $prestadas = (int)$p['prestadas'];
        $disponibles = (float)$p['stock_actual'];
        // Una herramienta prestada sigue siendo del inventario: solo está fuera del almacén
        $stock   = $disponibles + $prestadas;
        $minimo  = (float)$p['stock_minimo'];
        $consumo = $esHerramienta ? 0.0 : (float)$p['consumo_periodo'];
        $consumoDiario = $consumo / DIAS_CONSUMO;

        $diasRestantes = null;
        if ($stock > 0 && $consumoDiario > 0) {
            $diasRestantes = (int)floor($stock / $consumoDiario);
        }

        if ($stock <= 0) {
            $estado = 'agotado';
        } elseif ($stock <= $minimo) {
            $estado = 'critico';
        } elseif ($stock <= ceil($minimo * FACTOR_STOCK_BAJO) || ($diasRestantes !== null && $diasRestantes <= DIAS_AVISO)) {
            $estado = 'bajo';
        } else {
            $estado = 'ok';
        }

        $productos[] = [
            'id'              => (int)$p['id'],
            'codigo_barras'   => $p['codigo_barras'],
            'descripcion'     => $p['descripcion'],
            'marca'           => $p['marca'],
            'modelo'          => $p['modelo'],
            'categoria'       => $p['categoria'],
            'unidad'          => $p['unidad'],
            'unidad_abrev'    => $p['unidad_abrev'],
            'stock_actual'    => $stock,
            'disponibles'     => $disponibles,
            'prestadas'       => $prestadas,
            'es_herramienta'  => $esHerramienta,
            'stock_minimo'    => $minimo,
            'margen'          => $stock - $minimo,
            'costo_promedio'  => (float)$p['costo_promedio'],
            'valor'           => max(0, $stock) * (float)$p['costo_promedio'],
            'consumo_periodo' => $consumo,
            'consumo_diario'  => round($consumoDiario, 2),
            'dias_restantes'  => $diasRestantes,
            'estado'          => $estado,
        ];

        $resumen['total_productos']++;
        $resumen['total_unidades'] += max(0, $stock);
        $resumen['valor_total']    += max(0, $stock) * (float)$p['costo_promedio'];
        if ($estado === 'agotado') $resumen['agotados']++;
        if ($estado === 'critico') $resumen['criticos']++;
        if ($estado === 'bajo')    $resumen['bajos']++;
    }

    if (isset($_GET['solo_alertas'])) {
        $productos = array_values(array_filter($productos, fn($p) => $p['estado'] !== 'ok'));
    }

    echo json_encode([
        'ok'           => true,
        'generado'     => date('Y-m-d H:i:s'),
        'dias_consumo' => DIAS_CONSUMO,
        'resumen'      => $resumen,
        'productos'    => $productos,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
