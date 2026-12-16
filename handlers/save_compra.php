<?php
// handlers/save_compra.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

formSoloPost('orden_compra/compras.php');

$orden_compra_id = isset($_POST['orden_compra_id']) ? (int)$_POST['orden_compra_id'] : 0;
$factura_id = isset($_POST['factura_id']) ? (int)$_POST['factura_id'] : 0;

if (!$orden_compra_id || !$factura_id) {
    formRegresar('Selecciona una orden de compra y una factura.', 'orden_compra/compras.php');
}

try {
    // Verificar duplicado
    $stmt = $pdo->prepare("SELECT id FROM compras WHERE orden_compra_id = ? AND factura_id = ?");
    $stmt->execute([$orden_compra_id, $factura_id]);
    if ($stmt->fetch()) {
        throw new Exception('Ya existe una compra con esa Orden de Compra y Factura.');
    }
    
    // Insertar compra
    $stmt = $pdo->prepare("INSERT INTO compras (orden_compra_id, factura_id) VALUES (?, ?)");
    $stmt->execute([$orden_compra_id, $factura_id]);
    
    formIr('orden_compra/compras.php', 'Compra registrada correctamente.');

} catch (Exception $e) {
    error_log('save_compra: ' . $e->getMessage());
    formRegresar(strpos($e->getMessage(), 'Ya existe') === 0 ? $e->getMessage() : 'No se pudo registrar la compra. Inténtalo de nuevo.', 'orden_compra/compras.php');
}