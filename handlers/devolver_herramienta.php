<?php
// handlers/devolver_herramienta.php
// GET  ?vale_id=N            → herramientas que siguen prestadas con ese vale.
// POST vale_id, pieza_ids[]  → esas piezas regresan al almacén (devolución parcial o total).
//      Cuando ya no queda nada prestado el vale pasa a 'devuelto' con su fecha.
//      Vales hechos antes del control por piezas (no tienen piezas ligadas): POST vale_id, cerrar=1.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/piezas.php';

header('Content-Type: application/json; charset=utf-8');

function responder(array $datos): void {
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!puedeVerProductos()) responder(['ok' => false, 'error' => 'No tienes permisos para registrar devoluciones']);

$valeId = (int)($_REQUEST['vale_id'] ?? 0);
if ($valeId <= 0) responder(['ok' => false, 'error' => 'Vale no válido']);

try {
    asegurarTablaPiezas($pdo);

    $leerVale = function (bool $bloquear) use ($pdo, $valeId) {
        $st = $pdo->prepare("SELECT id, folio, solicita, estatus, fecha_devolucion FROM vales_herramienta WHERE id = ?" . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([$valeId]);
        return $st->fetch(PDO::FETCH_ASSOC);
    };
    $totalPrestado = function () use ($pdo, $valeId): int {
        $st = $pdo->prepare("SELECT COALESCE(SUM(cantidad), 0) FROM detalles_vale_herramienta WHERE vale_herramienta_id = ?");
        $st->execute([$valeId]);
        return (int)$st->fetchColumn();
    };

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $vale = $leerVale(false);
        if (!$vale) responder(['ok' => false, 'error' => 'No se encontró el vale']);
        $piezas = piezasPrestadasVale($pdo, $valeId);
        $total = $totalPrestado();
        // Sin piezas ligadas y nunca hubo devoluciones: vale anterior al control por piezas
        $st = $pdo->prepare("SELECT COUNT(*) FROM producto_piezas WHERE vale_tipo = 'herramienta' AND vale_id = ?");
        $st->execute([$valeId]);
        $sinControl = !$piezas && in_array($vale['estatus'], ['pendiente', 'autorizado', 'entregado'], true) && (int)$st->fetchColumn() === 0;
        responder([
            'ok'          => true,
            'vale'        => $vale,
            'piezas'      => $piezas,
            'total'       => $total,
            'prestadas'   => count($piezas),
            'sin_control' => $sinControl,
        ]);
    }

    $pdo->beginTransaction();
    $vale = $leerVale(true);
    if (!$vale) throw new RuntimeException('No se encontró el vale');
    if ($vale['estatus'] === 'cancelado') throw new RuntimeException('El vale está cancelado: sus herramientas ya regresaron al almacén.');
    if ($vale['estatus'] === 'devuelto') throw new RuntimeException('Este vale ya se devolvió completo.');

    $devueltas = 0;
    if (!empty($_POST['cerrar'])) {
        if (piezasPrestadasVale($pdo, $valeId)) {
            throw new RuntimeException('Este vale todavía tiene piezas prestadas: márcalas una por una.');
        }
    } else {
        $ids = (array)($_POST['pieza_ids'] ?? []);
        if (!array_filter($ids)) throw new RuntimeException('Marca al menos una herramienta que haya regresado.');
        $devueltas = devolverPiezasHerramienta($pdo, $valeId, $ids);
    }

    $pendientes = count(piezasPrestadasVale($pdo, $valeId));
    $estatus = $vale['estatus'];
    if ($pendientes === 0) {
        $estatus = 'devuelto';
        $pdo->prepare("UPDATE vales_herramienta SET estatus = 'devuelto', fecha_devolucion = NOW() WHERE id = ?")->execute([$valeId]);
    } elseif ($estatus !== 'entregado') {
        // Si ya regresaron algunas, la herramienta claramente se entregó
        $estatus = 'entregado';
        $pdo->prepare("UPDATE vales_herramienta SET estatus = 'entregado' WHERE id = ?")->execute([$valeId]);
    }
    $pdo->commit();

    responder([
        'ok'         => true,
        'devueltas'  => $devueltas,
        'pendientes' => $pendientes,
        'estatus'    => $estatus,
        'mensaje'    => $pendientes === 0
            ? 'Listo: todas las herramientas del vale ' . $vale['folio'] . ' regresaron al almacén.'
            : "Se registraron {$devueltas} devueltas. Faltan {$pendientes} por regresar.",
    ]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    responder(['ok' => false, 'error' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('devolver_herramienta: ' . $e->getMessage());
    responder(['ok' => false, 'error' => 'No se pudo registrar la devolución.']);
}
