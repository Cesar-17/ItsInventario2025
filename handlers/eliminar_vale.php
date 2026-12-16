<?php
// handlers/eliminar_vale.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/piezas.php';

header('Content-Type: application/json');

// Solo el administrador elimina vales (los demás pueden cancelarlos: las piezas regresan igual)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !esAdmin()) {
    echo json_encode(['ok' => false, 'error' => 'Solo el administrador puede eliminar vales']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';

if (!$id || !$tipo) {
    echo json_encode(['ok' => false, 'error' => 'Datos incompletos']);
    exit;
}

try {
    asegurarTablaPiezas($pdo);
    $pdo->beginTransaction();

    // Las piezas que salieron con este vale regresan al inventario
    if (in_array($tipo, ['herramienta', 'material'], true)) {
        devolverPiezasVale($pdo, $tipo, $id);
    }
    
    if ($tipo === 'herramienta') {
        // Eliminar detalles
        $stmt = $pdo->prepare("DELETE FROM detalles_vale_herramienta WHERE vale_herramienta_id = ?");
        $stmt->execute([$id]);
        
        // Eliminar vale
        $stmt = $pdo->prepare("DELETE FROM vales_herramienta WHERE id = ?");
        $stmt->execute([$id]);
        
    } elseif ($tipo === 'material') {
        // Eliminar detalles del vale
        $stmt = $pdo->prepare("DELETE FROM detalles_vale_material WHERE vale_material_id = ?");
        $stmt->execute([$id]);
        
        // Eliminar vale
        $stmt = $pdo->prepare("DELETE FROM vales_material WHERE id = ?");
        $stmt->execute([$id]);
        
    } else {
        echo json_encode(['ok' => false, 'error' => 'Tipo no válido']);
        exit;
    }
    
    $pdo->commit();
    echo json_encode(['ok' => true, 'mensaje' => 'Vale eliminado correctamente']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
?>