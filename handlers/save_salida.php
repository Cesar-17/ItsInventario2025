<?php
// handlers/save_salida.php
// Guarda la "Nueva Salida" de Activo Fijo (activo_fijo/capturarAFijo.php): encabezado en salidas_inventario
// y los artículos en detalles_salida. Es lo que muestra el historial de salidas (includes/get_salidas.php).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

const FORM_SALIDA = 'activo_fijo/capturarAFijo.php';
// La pantalla "Nueva Salida" está desactivada: no se aceptan envíos.
formIr('activo_fijo/main_activF.php');

if (($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    formIr('home/index.php', 'Solo el administrador puede registrar salidas de activo fijo.', 'error');
}

$folio          = trim($_POST['folio'] ?? '');
$fecha          = trim($_POST['fecha'] ?? '');
$factura        = trim($_POST['factura'] ?? '');
$departamentoId = (int)($_POST['departamento_id'] ?? 0);
$jefeId         = (int)($_POST['jefe_id'] ?? 0) ?: null;
$proveedor      = trim($_POST['proveedor'] ?? '');
$proyecto       = trim($_POST['proyecto'] ?? '');
$descripcion    = trim($_POST['descripcion'] ?? '');

$errores = [];
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) $errores[] = 'la fecha';
if ($departamentoId <= 0) $errores[] = 'el departamento';
if ($proveedor === '') $errores[] = 'el proveedor';
if ($errores) formRegresar(formFaltan($errores), FORM_SALIDA);

// Artículos
$campos = ['producto_id', 'descripcion', 'cantidad', 'unidad_medida_id', 'precio_unitario'];
$listas = [];
foreach ($campos as $c) $listas[$c] = array_values((array)($_POST['detalle_' . $c] ?? []));
$detalles = [];
foreach ($listas['producto_id'] as $i => $productoId) {
    $d = [
        'producto_id'      => (int)$productoId,
        'descripcion'      => trim((string)($listas['descripcion'][$i] ?? '')),
        'cantidad'         => (float)($listas['cantidad'][$i] ?? 0),
        'unidad_medida_id' => (int)($listas['unidad_medida_id'][$i] ?? 0),
        'precio_unitario'  => max(0, (float)($listas['precio_unitario'][$i] ?? 0)),
    ];
    if ($d['producto_id'] <= 0 || $d['unidad_medida_id'] <= 0 || $d['cantidad'] <= 0) {
        formRegresar('El artículo ' . ($i + 1) . ' está incompleto (producto, cantidad y unidad son obligatorios).', FORM_SALIDA);
    }
    $d['importe'] = round($d['cantidad'] * $d['precio_unitario'], 2);
    $detalles[] = $d;
}
if (!$detalles) formRegresar('Agrega al menos un producto al detalle de la salida.', FORM_SALIDA);

try {
    // Que existan el departamento, los productos y las unidades
    $st = $pdo->prepare('SELECT COUNT(*) FROM departamentos WHERE id = ?');
    $st->execute([$departamentoId]);
    if (!$st->fetchColumn()) formRegresar('El departamento seleccionado no existe.', FORM_SALIDA);

    $prod = $pdo->prepare('SELECT descripcion FROM productos WHERE id = ?');
    $uni  = $pdo->prepare('SELECT COUNT(*) FROM unidades_medida WHERE id = ?');
    foreach ($detalles as $i => &$d) {
        $prod->execute([$d['producto_id']]);
        $nombre = $prod->fetchColumn();
        if ($nombre === false) formRegresar('El producto del artículo ' . ($i + 1) . ' ya no existe.', FORM_SALIDA);
        if ($d['descripcion'] === '') $d['descripcion'] = (string)$nombre;
        $uni->execute([$d['unidad_medida_id']]);
        if (!$uni->fetchColumn()) formRegresar('La unidad del artículo ' . ($i + 1) . ' no existe.', FORM_SALIDA);
    }
    unset($d);

    // Folio: el capturado (sin repetir) o uno automático
    $existe = $pdo->prepare('SELECT 1 FROM salidas_inventario WHERE folio = ? LIMIT 1');
    if ($folio !== '') {
        $existe->execute([$folio]);
        if ($existe->fetchColumn()) {
            formRegresar('El folio «' . $folio . '» ya está registrado en otra salida. Escribe otro o déjalo vacío para generarlo.', FORM_SALIDA);
        }
    } else {
        do {
            $folio = 'SAL-' . date('Ymd') . '-' . random_int(1000, 9999);
            $existe->execute([$folio]);
        } while ($existe->fetchColumn());
    }

    $jefeNombre = '';
    if ($jefeId) {
        $st = $pdo->prepare('SELECT nombre FROM jefes_departamento WHERE id = ?');
        $st->execute([$jefeId]);
        $jefeNombre = (string)($st->fetchColumn() ?: '');
        if ($jefeNombre === '') $jefeId = null;
    }
    $observaciones = 'Salida de activo fijo.' . ($jefeNombre !== '' ? ' | Jefe: ' . $jefeNombre : '')
                   . ($descripcion !== '' ? ' | ' . $descripcion : '');

    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO salidas_inventario (folio, fecha, proveedor, factura, proyecto, departamento_id, jefe_id, observaciones)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$folio, $fecha, $proveedor, $factura ?: null, $proyecto ?: null, $departamentoId, $jefeId, $observaciones]);
    $salidaId = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare('INSERT INTO detalles_salida (salida_id, producto_id, descripcion, cantidad, unidad_medida_id, precio_unitario, importe)
                          VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($detalles as $d) {
        $ins->execute([$salidaId, $d['producto_id'], $d['descripcion'], $d['cantidad'], $d['unidad_medida_id'], $d['precio_unitario'], $d['importe']]);
    }
    $pdo->commit();

    formIr('activo_fijo/main_activF.php', 'Salida ' . $folio . ' registrada con ' . count($detalles) . ' artículo(s).');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('save_salida: ' . $e->getMessage());
    formRegresar('No se pudo guardar la salida. Revisa los datos e inténtalo de nuevo.', FORM_SALIDA);
}
