<?php
// handlers/movimiento_piezas.php
// Agregar piezas a un grupo o dar de baja piezas disponibles.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/piezas.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

if (!puedeVerProductos()) {
    echo json_encode(['ok' => false, 'error' => 'No tienes permisos para modificar productos']);
    exit;
}

$accion     = $_POST['accion'] ?? '';
$productoId = (int)($_POST['producto_id'] ?? 0);
$motivo     = trim($_POST['motivo'] ?? '');
$piezaIds   = array_filter(array_map('intval', (array)($_POST['pieza_ids'] ?? [])));

try {
    if (!$productoId || !in_array($accion, ['agregar', 'baja'], true)) {
        throw new InvalidArgumentException('Parámetros inválidos.');
    }
    $cantidad = $piezaIds ? count($piezaIds) : cantidadEntera($_POST['cantidad'] ?? 0);
    if ($accion === 'agregar' && $cantidad > 1000) {
        throw new InvalidArgumentException('Puedes agregar hasta 1000 piezas a la vez.');
    }
    if ($accion === 'baja' && $motivo === '') {
        throw new InvalidArgumentException('Indica el motivo de la baja.');
    }

    asegurarTablaPiezas($pdo);
    $pdo->beginTransaction();

    if ($accion === 'agregar') {
        $codigos = agregarPiezas($pdo, $productoId, $cantidad);
        $mensaje = 'Se agregaron ' . count($codigos) . ' piezas.';
    } else {
        $n = darDeBajaPiezas($pdo, $productoId, $cantidad, mb_substr($motivo, 0, 255), $piezaIds);
        $mensaje = "Se dieron de baja {$n} piezas.";
    }

    $stock = sincronizarStock($pdo, $productoId);
    $pdo->commit();
    echo json_encode(['ok' => true, 'mensaje' => $mensaje, 'stock_actual' => $stock]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('movimiento_piezas: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el movimiento.']);
} catch (InvalidArgumentException | RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('movimiento_piezas: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar el movimiento.']);
}
