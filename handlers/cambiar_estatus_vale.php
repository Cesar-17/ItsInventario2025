<?php
// handlers/cambiar_estatus_vale.php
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
    echo json_encode(['ok' => false, 'error' => 'No tienes permisos para modificar vales']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$tipo = $_POST['tipo'] ?? '';
$estatus = $_POST['estatus'] ?? '';

if (!$id || !$tipo || !$estatus) {
    echo json_encode(['ok' => false, 'error' => 'Datos incompletos']);
    exit;
}

$tablas = ['herramienta' => 'vales_herramienta', 'material' => 'vales_material'];
if (!isset($tablas[$tipo])) {
    echo json_encode(['ok' => false, 'error' => 'Tipo no válido']);
    exit;
}
if ($estatus === 'devuelto') {
    echo json_encode(['ok' => false, 'error' => 'Para marcar la devolución usa el botón "Registrar devolución".']);
    exit;
}
if (!in_array($estatus, ['pendiente', 'autorizado', 'entregado', 'cancelado'], true)) {
    echo json_encode(['ok' => false, 'error' => 'Estatus no válido']);
    exit;
}

try {
    asegurarTablaPiezas($pdo);
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT estatus FROM {$tablas[$tipo]} WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $actual = $stmt->fetchColumn();
    if ($actual === false) {
        throw new RuntimeException('No se encontró el vale');
    }
    if ($actual === 'cancelado' && $estatus !== 'cancelado') {
        throw new RuntimeException('Un vale cancelado ya devolvió sus piezas al inventario. Crea un vale nuevo.');
    }
    if ($actual === 'devuelto') {
        throw new RuntimeException('Este vale ya se cerró: todas las herramientas fueron devueltas.');
    }

    $pdo->prepare("UPDATE {$tablas[$tipo]} SET estatus = ? WHERE id = ?")->execute([$estatus, $id]);

    // Al cancelar, las piezas que salieron o se prestaron con el vale regresan al inventario
    if ($estatus === 'cancelado' && $actual !== 'cancelado') {
        devolverPiezasVale($pdo, $tipo, $id);
    }

    $pdo->commit();
    echo json_encode(['ok' => true, 'mensaje' => 'Estatus actualizado']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
