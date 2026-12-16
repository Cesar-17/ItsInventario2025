<?php
// handlers/save_orden_compra.php
// Crea una orden de compra (desde una requisición) o, si llega orden_id, guarda los cambios de una existente.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

$orden_id       = (int)($_POST['orden_id'] ?? 0);
$requisicion_id = (int)($_POST['requisicion_id'] ?? 0);
$esActivoFijo   = ($_SESSION['usuario_rol'] ?? '') === 'activo_fijo';

/** Regresa al formulario (o a la lista) con el mensaje de error. */
function volverConError(string $mensaje): void {
    global $orden_id, $requisicion_id, $esActivoFijo;
    if ($orden_id) $destino = 'orden_compra/capturar_orden.php?edit_id=' . $orden_id;
    elseif ($requisicion_id) $destino = 'orden_compra/capturar_orden.php?requisicion_id=' . $requisicion_id;
    else $destino = $esActivoFijo ? 'orden_compra/requisiciones.php' : 'orden_compra/capturar_orden.php';
    formRegresar($mensaje, $destino);   // aviso + lo ya capturado (includes/formulario.php)
}

if (!puedeGenerarOrden()) volverConError('No tienes permisos para crear o modificar órdenes de compra.');

$fecha = trim($_POST['fecha'] ?? '');
$no_orden_compra = trim($_POST['no_orden_compra'] ?? '');
$proveedor = trim($_POST['proveedor'] ?? '');
$no_requisicion = trim($_POST['no_requisicion'] ?? '');
// Mismo departamento sin importar mayúsculas, acentos o espacios (includes/departamentos.php)
$area_solicitante = deptoNormalizar($pdo, $_POST['area_solicitante'] ?? '');

// Artículos: solo los que tienen nombre
$detalles = [];
foreach ((array)($_POST['detalle_nombre'] ?? []) as $i => $nombre) {
    $nombre = trim((string)$nombre);
    if ($nombre === '') continue;
    $unidades  = max(0, (float)($_POST['detalle_unidades'][$i] ?? 0));
    $precio    = max(0, (float)($_POST['detalle_precio'][$i] ?? 0));
    $descuento = max(0, (float)($_POST['detalle_descuento'][$i] ?? 0));
    $detalles[] = [
        'articulo'  => trim((string)($_POST['detalle_articulo'][$i] ?? '')),
        'nombre'    => $nombre,
        'unidad'    => trim((string)($_POST['detalle_unidad'][$i] ?? '')),
        'unidades'  => $unidades,
        'precio'    => $precio,
        'descuento' => $descuento,
        'importe'   => round($unidades * $precio - $descuento, 2),
    ];
}

$errors = [];
if (!$fecha) $errors[] = 'La fecha es requerida';
if (!$proveedor) $errors[] = 'El proveedor es requerido';
if (!$no_requisicion) $errors[] = 'El número de requisición es requerido';
if (!$area_solicitante) $errors[] = 'El área solicitante es requerida';
if (!$detalles) $errors[] = 'Debe agregar al menos un artículo';
if ($errors) volverConError(implode('. ', $errors) . '.');

// Los totales se calculan aquí con los mismos artículos (no se confía en los del navegador)
$subtotal = round(array_sum(array_column($detalles, 'importe')), 2);
$iva      = round($subtotal * 0.16, 2);
$total    = round($subtotal + $iva, 2);

/** ¿Ya existe otra orden con ese número? */
$numeroOcupado = function (string $numero, int $exceptoId = 0) use ($pdo): bool {
    $st = $pdo->prepare("SELECT COUNT(*) FROM ordenes_compra WHERE no_orden_compra = ? AND id <> ?");
    $st->execute([$numero, $exceptoId]);
    return (bool)$st->fetchColumn();
};
$numeroNuevo = function () use ($numeroOcupado): string {
    for ($i = 0; $i < 20; $i++) {
        $n = 'OC/' . date('Y') . '/' . random_int(1000, 9999);
        if (!$numeroOcupado($n)) return $n;
    }
    return 'OC/' . date('Y') . '/' . uniqid();
};

try {
    $insertDetalle = $pdo->prepare("
        INSERT INTO detalles_orden_compra
        (orden_compra_id, articulo_codigo, nombre_caracteristicas, unidad_medida,
         unidades, precio, descuento, importe)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $guardarDetalles = function (int $ordenId) use ($insertDetalle, $detalles): void {
        foreach ($detalles as $d) {
            $insertDetalle->execute([$ordenId, $d['articulo'], $d['nombre'], $d['unidad'], $d['unidades'], $d['precio'], $d['descuento'], $d['importe']]);
        }
    };

    // ============================================================
    // EDITAR UNA ORDEN EXISTENTE
    // ============================================================
    if ($orden_id) {
        $st = $pdo->prepare("SELECT * FROM ordenes_compra WHERE id = ?");
        $st->execute([$orden_id]);
        $orden = $st->fetch(PDO::FETCH_ASSOC);
        if (!$orden) volverConError('La orden de compra ya no existe.');
        if (!accesoTipoCompraPermitido($orden['tipo_compra'] ?? null)) {
            volverConError('Activo Fijo solo modifica órdenes de Partida 5000 y Licitación.');
        }
        if ($no_orden_compra === '') $no_orden_compra = $orden['no_orden_compra'];
        if ($numeroOcupado($no_orden_compra, $orden_id)) {
            volverConError("Ya existe otra orden con el número $no_orden_compra. Usa un número distinto.");
        }

        $pdo->beginTransaction();
        // La requisición no cambia al editar (la orden sigue ligada a la misma)
        $pdo->prepare("
            UPDATE ordenes_compra
            SET fecha = ?, proveedor = ?, no_orden_compra = ?, area_solicitante = ?, subtotal = ?, iva = ?, total = ?
            WHERE id = ?
        ")->execute([$fecha, $proveedor, $no_orden_compra, $area_solicitante, $subtotal, $iva, $total, $orden_id]);
        $pdo->prepare("DELETE FROM detalles_orden_compra WHERE orden_compra_id = ?")->execute([$orden_id]);
        $guardarDetalles($orden_id);
        $pdo->commit();

        header('Location: ' . BASE_PATH . 'orden_compra/ordenes_compra.php?ok=editada');
        exit;
    }

    // ============================================================
    // NUEVA ORDEN
    // ============================================================
    $st = $pdo->prepare("SELECT tipo_compra, estatus FROM requisiciones WHERE folio = ?");
    $st->execute([$no_requisicion]);
    $req = $st->fetch(PDO::FETCH_ASSOC);
    $tipo_compra = ($req && !empty($req['tipo_compra'])) ? $req['tipo_compra'] : 'normal';

    if ($esActivoFijo && (!$req || !accesoTipoCompraPermitido($tipo_compra))) {
        formIr('orden_compra/requisiciones.php', 'Activo Fijo solo puede generar órdenes de requisiciones de Partida 5000 o Licitación.', 'error');
    }

    // Si el número ya existe (o no se escribió) se genera uno libre
    if ($no_orden_compra === '' || $numeroOcupado($no_orden_compra)) {
        $no_orden_compra = $numeroNuevo();
    }

    $pdo->beginTransaction();

    $folio = 'OC-' . date('Ymd') . '-' . random_int(1000, 9999);
    $pdo->prepare("
        INSERT INTO ordenes_compra
        (folio, fecha, proveedor, no_orden_compra, no_requisicion, area_solicitante,
         subtotal, iva, total, condiciones, vendedor, via_embarque, tipo_compra)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        $folio, $fecha, $proveedor, $no_orden_compra, $no_requisicion, $area_solicitante,
        $subtotal, $iva, $total,
        trim($_POST['condiciones'] ?? ''), trim($_POST['vendedor'] ?? ''), trim($_POST['via_embarque'] ?? ''),
        $tipo_compra,
    ]);
    $ordenId = (int)$pdo->lastInsertId();
    $guardarDetalles($ordenId);

    // Registro en compras (factura_id queda vacío hasta que se registre la factura)
    $pdo->prepare("INSERT INTO compras (orden_compra_id, factura_id) VALUES (?, NULL)")->execute([$ordenId]);

    $pdo->prepare("UPDATE requisiciones SET estatus = 'orden_generada' WHERE folio = ?")->execute([$no_requisicion]);

    $pdo->commit();

    // Se queda en Órdenes de compra con el aviso; el control de compras lo llevan Compras y Finanzas
    formIr('orden_compra/ordenes_compra.php', 'Orden de compra ' . $no_orden_compra . ' creada. Cuando llegue la factura, regístrala con el botón de factura de la orden.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Error al guardar orden de compra: ' . $e->getMessage());
    volverConError('No se pudo guardar la orden de compra. Revisa los datos e intenta de nuevo.');
}
