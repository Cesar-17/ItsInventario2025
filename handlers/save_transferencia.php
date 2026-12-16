<?php
// handlers/save_transferencia.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

// Los errores regresan a la pantalla de transferencia con el aviso y lo ya escrito (includes/formulario.php)
const FORM_TRANSFERENCIA = 'activo_fijo/transferir.php';
formSoloPost(FORM_TRANSFERENCIA);

$activo_id = isset($_POST['activo_id']) ? (int)$_POST['activo_id'] : 0;
$fecha = trim($_POST['fecha'] ?? '');
$motivo = trim($_POST['motivo'] ?? '');
// Mismo departamento sin importar mayúsculas, acentos o espacios (includes/departamentos.php)
$area_destino = deptoNormalizar($pdo, $_POST['area_destino'] ?? '');
$resguardante_destino = trim($_POST['resguardante_destino'] ?? '');

if (!$activo_id || !$fecha || !$area_destino || !$resguardante_destino) {
    $faltan = [];
    if (!$activo_id) $faltan[] = 'el activo';
    if (!$fecha) $faltan[] = 'la fecha';
    if (!$area_destino) $faltan[] = 'el área destino';
    if (!$resguardante_destino) $faltan[] = 'el resguardante destino';
    formRegresar(formFaltan($faltan), FORM_TRANSFERENCIA);
}

try {
    $pdo->beginTransaction();

    // Obtener datos actuales del activo
    $stmt = $pdo->prepare("SELECT area_pertenece, resguardante FROM activos_fijos WHERE id = ? AND disponible = 1 AND tipo = 'entrada'");
    $stmt->execute([$activo_id]);
    $activo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$activo) {
        $pdo->rollBack();
        formRegresar('El activo seleccionado ya no está disponible para transferir (pudo haber salido). Elige otro.', FORM_TRANSFERENCIA);
    }

    $area_origen = $activo['area_pertenece'] ?? '';
    $resguardante_origen = $activo['resguardante'] ?? '';

    // Registrar transferencia en historial
    $stmt = $pdo->prepare("
        INSERT INTO transferencias 
        (activo_id, fecha, area_origen, area_destino, resguardante_origen, resguardante_destino, motivo)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$activo_id, $fecha, $area_origen, $area_destino, $resguardante_origen, $resguardante_destino, $motivo]);

    // Actualizar el activo con nueva área y resguardante
    $stmt = $pdo->prepare("UPDATE activos_fijos SET area_pertenece = ?, resguardante = ? WHERE id = ?");
    $stmt->execute([$area_destino, $resguardante_destino, $activo_id]);

    $pdo->commit();

    formIr('activo_fijo/index.php?transfer=ok', 'Transferencia registrada: el activo ahora pertenece a ' . $area_destino . '.');

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Error al transferir: ' . $e->getMessage());
    formRegresar('No se pudo registrar la transferencia. Inténtalo de nuevo.', FORM_TRANSFERENCIA);
}