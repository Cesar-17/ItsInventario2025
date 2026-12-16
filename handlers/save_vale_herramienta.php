<?php
// handlers/save_vale_herramienta.php
// Las herramientas se PRESTAN: sus piezas quedan como 'prestada' (siguen siendo del inventario)
// y regresan al almacén cuando se registra la devolución en Ver Vales.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/piezas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

/** Regresa al formulario con el mensaje de error. */
// Regresa al formulario con el aviso y lo que ya se había capturado (includes/formulario.php)
function volverConError(string $mensaje): void {
    formRegresar($mensaje, 'productos/vale_herramienta.php');
}

if (!puedeVerProductos()) volverConError('No tienes permisos para hacer vales.');

$fecha       = trim($_POST['fecha'] ?? '');
$solicita    = trim($_POST['solicita'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$autoriza    = trim($_POST['autoriza'] ?? '');

$productos     = (array)($_POST['detalle_producto_id'] ?? []);
$cantidades    = (array)($_POST['detalle_cantidad'] ?? []);
$detalles_desc = (array)($_POST['detalle_descripcion'] ?? []);

$errors = [];
if (!$fecha || !DateTime::createFromFormat('Y-m-d', $fecha)) $errors[] = 'La fecha es requerida';
if (!$solicita) $errors[] = 'El nombre de quien solicita es requerido';
if (!$descripcion) $errors[] = 'La descripción de los bienes es requerida';
if (!$autoriza) $errors[] = 'El nombre de quien autoriza es requerido';
if (!array_filter($productos, 'is_numeric')) $errors[] = 'Agrega al menos una herramienta';
if ($errors) volverConError(implode('. ', $errors) . '.');

try {
    asegurarTablaPiezas($pdo);

    $stmtProd = $pdo->prepare("
        SELECT p.descripcion, p.costo_promedio, p.unidad_medida_id, p.activo, c.tipo
        FROM productos p LEFT JOIN categorias_inventario c ON c.id = p.categoria_id
        WHERE p.id = ?
    ");
    $stmtDetalle = $pdo->prepare("
        INSERT INTO detalles_vale_herramienta
        (vale_herramienta_id, producto_id, descripcion, cantidad, unidad_medida_id, precio_unitario, importe)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $pdo->beginTransaction();

    $folio = 'HERR-' . date('Ymd') . '-' . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    $pdo->prepare("
        INSERT INTO vales_herramienta (folio, fecha, solicita, descripcion, autoriza, estatus)
        VALUES (?, ?, ?, ?, ?, 'pendiente')
    ")->execute([$folio, $fecha, $solicita, $descripcion, $autoriza]);
    $valeId = (int)$pdo->lastInsertId();

    $insertados = 0;
    foreach ($productos as $i => $producto_id) {
        if (!is_numeric($producto_id) || (int)$producto_id <= 0) continue;
        $productoId = (int)$producto_id;
        $cantidad = cantidadEntera($cantidades[$i] ?? 1);

        $stmtProd->execute([$productoId]);
        $prod = $stmtProd->fetch(PDO::FETCH_ASSOC);
        if (!$prod || !$prod['activo']) {
            throw new RuntimeException("El producto seleccionado ya no existe o está desactivado.");
        }
        if ($prod['tipo'] !== 'herramienta') {
            throw new RuntimeException("\"{$prod['descripcion']}\" no es una herramienta. Los productos que se consumen van en un Vale por Material.");
        }

        $detalle_desc = trim($detalles_desc[$i] ?? '');
        if ($detalle_desc === '') $detalle_desc = $prod['descripcion'];
        $precio    = (float)$prod['costo_promedio'];
        $unidad_id = !empty($prod['unidad_medida_id']) ? (int)$prod['unidad_medida_id'] : 1;

        $stmtDetalle->execute([$valeId, $productoId, $detalle_desc, $cantidad, $unidad_id, $precio, $cantidad * $precio]);
        sacarPiezas($pdo, $productoId, $cantidad, 'herramienta', $valeId);
        $insertados++;
    }
    if ($insertados === 0) throw new RuntimeException('Agrega al menos una herramienta.');

    $pdo->commit();
    header('Location: ' . BASE_PATH . 'productos/vale_herramienta.php?ok=1&folio=' . urlencode($folio));
    exit;
} catch (InvalidArgumentException | RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    volverConError($e->getMessage());
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Error al guardar vale de herramienta: ' . $e->getMessage());
    volverConError('No se pudo guardar el vale de herramienta. Intenta de nuevo.');
}
