<?php
// handlers/save_requisicion.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

// Los errores regresan al formulario con el aviso y lo que ya se había escrito (includes/formulario.php)
const FORM_REQUISICION = 'orden_compra/capturar_requisicion.php';
formSoloPost(FORM_REQUISICION);

$folio = trim($_POST['folio'] ?? '');
$fecha = trim($_POST['fecha'] ?? '');
$jefe_solicitante = trim($_POST['jefe_solicitante'] ?? '');
// Mismo departamento sin importar mayúsculas, acentos o espacios (includes/departamentos.php)
$area_solicitante = deptoNormalizar($pdo, $_POST['area_solicitante'] ?? '');
$fecha_solicitud = trim($_POST['fecha_solicitud'] ?? date('Y-m-d')); // NUEVO CAMPO RECIBIDO
$programa_operativo_anual = isset($_POST['programa_operativo_anual']) ? 1 : 0;
$clave_presupuestal = trim($_POST['clave_presupuestal'] ?? '');
$partida = trim($_POST['partida'] ?? '');
$cantidad = floatval($_POST['cantidad'] ?? 0);
$unidad = trim($_POST['unidad'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$costo_estimado_total = floatval($_POST['costo_estimado_total'] ?? 0);
$tipo_compra = isset($_POST['tipo_compra']) && in_array($_POST['tipo_compra'], ['normal', 'partida_5000', 'licitacion']) ? $_POST['tipo_compra'] : 'normal';

$errors = [];
if (!$folio) $errors[] = 'El folio es requerido';
if (!$fecha) $errors[] = 'La fecha es requerida';
if (!$jefe_solicitante) $errors[] = 'El jefe solicitante es requerido';
if (!$area_solicitante) $errors[] = 'El área solicitante es requerida';
if (!$fecha_solicitud) $errors[] = 'La fecha de solicitud es requerida'; // NUEVA VALIDACIÓN
if (!$clave_presupuestal) $errors[] = 'La clave presupuestal es requerida';
if (!$partida) $errors[] = 'La partida es requerida';
if ($cantidad <= 0) $errors[] = 'La cantidad debe ser mayor a 0';
if (!$unidad) $errors[] = 'La unidad de medida es requerida';
if (!$descripcion) $errors[] = 'La descripción es requerida';
if ($costo_estimado_total <= 0) $errors[] = 'El costo estimado debe ser mayor a 0';

if ($fecha !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) $errors[] = 'La fecha no es válida';
if ($fecha_solicitud !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_solicitud)) $errors[] = 'La fecha de solicitud no es válida';

if (!empty($errors)) {
    formRegresar(formListaErrores($errors), FORM_REQUISICION);
}

// Folio repetido: se avisa antes de intentar guardar
$dup = $pdo->prepare('SELECT 1 FROM requisiciones WHERE folio = ? LIMIT 1');
$dup->execute([$folio]);
if ($dup->fetchColumn()) {
    formRegresar('El folio «' . $folio . '» ya está registrado en otra requisición. Escribe un folio diferente.', FORM_REQUISICION);
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO requisiciones 
        (folio, fecha, jefe_solicitante, area_solicitante, fecha_solicitud, programa_operativo_anual, 
         clave_presupuestal, partida, cantidad, unidad, descripcion, costo_estimado_total, tipo_compra)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $folio, $fecha, $jefe_solicitante, $area_solicitante, $fecha_solicitud, $programa_operativo_anual,
        $clave_presupuestal, $partida, $cantidad, $unidad, $descripcion, $costo_estimado_total, $tipo_compra
    ]);

    formIr('orden_compra/requisiciones.php', 'Requisición ' . $folio . ' guardada correctamente.');

} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        formRegresar('El folio «' . $folio . '» ya está registrado en otra requisición. Escribe un folio diferente.', FORM_REQUISICION);
    }
    error_log('save_requisicion: ' . $e->getMessage());
    formRegresar('No se pudo guardar la requisición. Revisa los datos e inténtalo de nuevo.', FORM_REQUISICION);
}