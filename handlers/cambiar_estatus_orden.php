<?php
// handlers/cambiar_estatus_orden.php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['ok' => false, 'error' => 'No autenticado']);
    exit;
}
if (!in_array($_SESSION['usuario_rol'] ?? '', ['admin', 'almacen_general', 'activo_fijo'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'No tienes permiso para cambiar el estatus de las órdenes']);
    exit;
}

require_once __DIR__ . '/../includes/db.php';

// Activo Fijo solo modifica órdenes de Partida 5000 y Licitación
if (($_SESSION['usuario_rol'] ?? '') === 'activo_fijo') {
    $stTipo = $pdo->prepare('SELECT tipo_compra FROM ordenes_compra WHERE id = ?');
    $stTipo->execute([(int)($_POST['id'] ?? (json_decode(file_get_contents('php://input'), true)['id'] ?? 0))]);
    if (!accesoTipoCompraPermitido($stTipo->fetchColumn() ?: null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Activo Fijo solo modifica órdenes de Partida 5000 y Licitación']);
        exit;
    }
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$estatus = isset($_POST['estatus']) ? trim($_POST['estatus']) : '';

if (!$id || !$estatus) {
    echo json_encode(['ok' => false, 'error' => 'Datos incompletos']);
    exit;
}

$estatusPermitidos = ['pendiente', 'autorizada', 'entregada', 'cancelada'];
if (!in_array($estatus, $estatusPermitidos)) {
    echo json_encode(['ok' => false, 'error' => 'Estatus no válido']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE ordenes_compra SET estatus = ? WHERE id = ?");
    $stmt->execute([$estatus, $id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['ok' => true, 'mensaje' => 'Estatus actualizado']);
    } else {
        echo json_encode(['ok' => false, 'error' => 'No se encontró la orden o no hubo cambios']);
    }
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
?>