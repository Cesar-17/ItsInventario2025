<?php
// handlers/save_producto.php
// Crea un grupo de producto (o usa uno igual que ya exista) y le agrega N piezas con código propio.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/piezas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

/** Regresa al formulario con el mensaje de error (en lugar de una página en blanco). */
// Regresa al formulario con el aviso y lo que ya se había capturado (includes/formulario.php)
function volverConError(string $mensaje): void {
    formRegresar($mensaje, 'productos/capturarProd.php');
}

if (!puedeVerProductos()) volverConError('No tienes permisos para capturar productos.');

$descripcion = trim($_POST['descripcion'] ?? '');
$marca = trim($_POST['marca'] ?? '');
$modelo = trim($_POST['modelo'] ?? '');
$categoria_id = is_numeric($_POST['categoria_id'] ?? null) ? (int)$_POST['categoria_id'] : null;
$unidad_medida_id = is_numeric($_POST['unidad_medida_id'] ?? null) ? (int)$_POST['unidad_medida_id'] : null;
$stock_minimo = is_numeric($_POST['stock_minimo'] ?? null) ? max(0, (int)$_POST['stock_minimo']) : 0;
$costo_promedio = is_numeric($_POST['costo_promedio'] ?? null) ? max(0, (float)$_POST['costo_promedio']) : 0.0;
$cantidad = is_numeric($_POST['cantidad'] ?? null) ? max(1, (int)$_POST['cantidad']) : 1;

$errors = [];
if ($descripcion === '') $errors[] = 'Descripción es requerida.';
if (!$categoria_id) $errors[] = 'Categoría es requerida.';
if (!$unidad_medida_id) $errors[] = 'Unidad de medida es requerida.';
if ($cantidad > 1000) $errors[] = 'La cantidad máxima por captura es 1000 piezas.';

if (!empty($errors)) volverConError(implode(' ', $errors));

try {
    asegurarTablaPiezas($pdo);

    $cat = $pdo->prepare('SELECT tipo FROM categorias_inventario WHERE id = :id LIMIT 1');
    $cat->execute([':id' => $categoria_id]);
    $tipo = $cat->fetchColumn() ?: null;
    if (!$tipo) volverConError('La categoría elegida ya no existe. Recarga la página y elige otra.');
    $letter = ['consumible' => 'C', 'herramienta' => 'H'][$tipo] ?? 'A';

    $pdo->beginTransaction();

    // Si ya existe un grupo igual (misma descripción, categoría, marca y modelo), se le agregan las piezas.
    $find = $pdo->prepare('SELECT id FROM productos WHERE descripcion = :descripcion AND categoria_id = :categoria_id AND marca = :marca AND modelo = :modelo AND activo = 1 LIMIT 1');
    $find->execute([':descripcion' => $descripcion, ':categoria_id' => $categoria_id, ':marca' => $marca, ':modelo' => $modelo]);
    $productoId = (int)$find->fetchColumn();
    $nuevo = !$productoId;

    if ($nuevo) {
        $stmt = $pdo->prepare("INSERT INTO productos
            (codigo_barras, descripcion, marca, modelo, categoria_id, unidad_medida_id, stock_minimo, stock_actual, costo_promedio, activo)
            VALUES (NULL, :descripcion, :marca, :modelo, :categoria_id, :unidad_medida_id, :stock_minimo, 0, :costo_promedio, 1)");
        $stmt->execute([
            ':descripcion' => $descripcion,
            ':marca' => $marca,
            ':modelo' => $modelo,
            ':categoria_id' => $categoria_id,
            ':unidad_medida_id' => $unidad_medida_id,
            ':stock_minimo' => $stock_minimo,
            ':costo_promedio' => $costo_promedio,
        ]);
        $productoId = (int)$pdo->lastInsertId();
        $codigoGrupo = $letter . $categoria_id . '-' . str_pad((string)$productoId, 6, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE productos SET codigo_barras = ? WHERE id = ?')->execute([$codigoGrupo, $productoId]);
    }

    agregarPiezas($pdo, $productoId, $cantidad);
    $pdo->commit();

    header('Location: ' . BASE_PATH . 'productos/capturarProd.php?ok=1&producto_id=' . $productoId . '&agregadas=' . $cantidad . ($nuevo ? '' : '&existente=1'));
    exit;
} catch (Exception $e) {
    // rollback si hay transacción activa
    try {
        if ($pdo->inTransaction()) $pdo->rollBack();
    } catch (Exception $rb) {
        error_log('Rollback failed in save_producto.php: ' . $rb->getMessage());
    }
    error_log('Insert producto error: ' . $e->getMessage());
    volverConError('No se pudo guardar el producto. Revisa los datos e intenta de nuevo.');
}

