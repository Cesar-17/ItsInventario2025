<?php
// handlers/eliminar_registro.php
// Borrado definitivo de registros. Solo el rol admin.
// POST tipo, id, confirmar=1. Sin confirmar devuelve lo que se borraría.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/piezas.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}
if (!esAdmin()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Solo el administrador puede eliminar registros']);
    exit;
}

$tipo      = $_POST['tipo'] ?? '';
$id        = (int)($_POST['id'] ?? 0);
$confirmar = !empty($_POST['confirmar']);

/** Ejecuta una consulta y devuelve la primera columna de todas las filas. */
function columna(PDO $pdo, string $sql, array $params): array {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

function borrar(PDO $pdo, string $sql, array $params): int {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

class Borrado {
    public array $resumen = [];
    /** Compras que ya se van a borrar en esta operación (para no contarlas dos veces). */
    private array $comprasBorradas = [];
    public function __construct(private PDO $pdo, private bool $ejecutar) {}

    private function anotar(string $que, int $n): void {
        if ($n > 0) $this->resumen[$que] = ($this->resumen[$que] ?? 0) + $n;
    }

    /** Cuenta (y si se ejecuta, borra) las filas de $tabla que cumplen $where. */
    private function quitar(string $etiqueta, string $tabla, string $where, array $params): void {
        $n = (int)columna($this->pdo, "SELECT COUNT(*) FROM $tabla WHERE $where", $params)[0];
        if ($this->ejecutar && $n) borrar($this->pdo, "DELETE FROM $tabla WHERE $where", $params);
        $this->anotar($etiqueta, $n);
    }

    public function compra(int $id): void {
        $this->comprasBorradas[] = $id;
        $this->quitar('Registros de pago (finanzas)', 'finanzas', 'compra_id = ?', [$id]);
        $this->quitar('Registros de área solicitante', 'area_solicitante', 'compra_id = ?', [$id]);
        $this->quitar('Compras', 'compras', 'id = ?', [$id]);
    }

    public function factura(int $id): void {
        // La compra pertenece a la orden: solo se le quita la factura
        $quedan = array_diff(array_map('intval', columna($this->pdo, "SELECT id FROM compras WHERE factura_id = ?", [$id])), $this->comprasBorradas);
        $n = count($quedan);
        if ($n) {
            $this->anotar('Compras que quedan sin factura', $n);
            if ($this->ejecutar) {
                borrar($this->pdo, "UPDATE compras SET factura_id = NULL WHERE factura_id = ?", [$id]);
                borrar($this->pdo, "UPDATE area_solicitante SET factura_id = NULL, no_factura = NULL WHERE factura_id = ?", [$id]);
            }
        }
        $this->quitar('Partidas de factura', 'detalles_factura', 'factura_id = ?', [$id]);
        $this->quitar('Facturas', 'facturas', 'id = ?', [$id]);
    }

    public function orden(int $id): void {
        $folioReq = columna($this->pdo, "SELECT no_requisicion FROM ordenes_compra WHERE id = ?", [$id])[0] ?? null;
        foreach (columna($this->pdo, "SELECT id FROM compras WHERE orden_compra_id = ?", [$id]) as $c) $this->compra((int)$c);
        foreach (columna($this->pdo, "SELECT id FROM facturas WHERE orden_compra_id = ?", [$id]) as $f) $this->factura((int)$f);
        $this->quitar('Partidas de orden de compra', 'detalles_orden_compra', 'orden_compra_id = ?', [$id]);
        $this->quitar('Órdenes de compra', 'ordenes_compra', 'id = ?', [$id]);
        // Si la requisición ya no tiene órdenes, vuelve a quedar pendiente
        if ($this->ejecutar && $folioReq !== null && !columna($this->pdo, "SELECT id FROM ordenes_compra WHERE no_requisicion = ?", [$folioReq])) {
            borrar($this->pdo, "UPDATE requisiciones SET estatus = 'pendiente' WHERE folio = ? AND estatus = 'orden_generada'", [$folioReq]);
        }
    }

    public function requisicion(int $id): void {
        $folio = columna($this->pdo, "SELECT folio FROM requisiciones WHERE id = ?", [$id])[0] ?? null;
        if ($folio !== null) {
            foreach (columna($this->pdo, "SELECT id FROM ordenes_compra WHERE no_requisicion = ?", [$folio]) as $o) $this->orden((int)$o);
        }
        $this->quitar('Requisiciones', 'requisiciones', 'id = ?', [$id]);
    }

    public function salida(int $id): void {
        $folio = columna($this->pdo, "SELECT folio FROM salidas_inventario WHERE id = ?", [$id])[0] ?? null;
        $this->quitar('Partidas de salida', 'detalles_salida', 'salida_id = ?', [$id]);
        $this->quitar('Salidas de inventario', 'salidas_inventario', 'id = ?', [$id]);
        if ($folio !== null) {
            foreach (columna($this->pdo, "SELECT id FROM activos_fijos WHERE folio = ? AND tipo = 'salida'", [$folio]) as $a) {
                $this->activo((int)$a, false);
            }
        }
    }

    /** Borra un activo. Si es un movimiento de salida, borra también su salida y vuelve disponible el activo original. */
    public function activo(int $id, bool $conSalida = true): void {
        $st = $this->pdo->prepare("SELECT * FROM activos_fijos WHERE id = ?");
        $st->execute([$id]);
        $a = $st->fetch(PDO::FETCH_ASSOC);
        if (!$a) return;

        if ($a['tipo'] === 'salida') {
            // El activo original es la entrada con los mismos datos; solo se reactiva si hay exactamente uno
            $orig = columna($this->pdo, "SELECT id FROM activos_fijos WHERE tipo = 'entrada' AND disponible = 0 AND num_oficina <=> ? AND descripcion_bien <=> ? AND serie <=> ? AND marca <=> ? AND modelo <=> ?",
                [$a['num_oficina'], $a['descripcion_bien'], $a['serie'], $a['marca'], $a['modelo']]);
            if (count($orig) === 1) {
                $this->anotar('Activos que vuelven a estar disponibles', 1);
                if ($this->ejecutar) borrar($this->pdo, "UPDATE activos_fijos SET disponible = 1 WHERE id = ?", [$orig[0]]);
            }
            if ($conSalida) {
                foreach (columna($this->pdo, "SELECT id FROM salidas_inventario WHERE folio = ?", [$a['folio']]) as $s) {
                    $this->quitar('Partidas de salida', 'detalles_salida', 'salida_id = ?', [$s]);
                    $this->quitar('Salidas de inventario', 'salidas_inventario', 'id = ?', [$s]);
                }
            }
        }
        $this->quitar('Etiquetas de activo', 'etiquetas_activos', 'activo_id = ?', [$id]);
        $this->quitar('Transferencias', 'transferencias', 'activo_id = ?', [$id]);
        $this->quitar('Activos fijos', 'activos_fijos', 'id = ?', [$id]);
    }

    public function producto(int $id): void {
        $usos = 0;
        foreach (['detalles_vale_material', 'detalles_vale_herramienta', 'detalles_salida', 'movimientos_inventario'] as $t) {
            $usos += (int)columna($this->pdo, "SELECT COUNT(*) FROM $t WHERE producto_id = ?", [$id])[0];
        }
        if ($usos > 0) {
            throw new RuntimeException("Este producto aparece en {$usos} registro(s) de vales o salidas, así que no se puede borrar sin perder ese historial. Desactívalo en su lugar o elimina primero esos vales.");
        }
        $this->quitar('Piezas con código de barras', 'producto_piezas', 'producto_id = ?', [$id]);
        $this->quitar('Productos', 'productos', 'id = ?', [$id]);
    }
}

$metodos = ['activo' => 'activo', 'salida' => 'salida', 'requisicion' => 'requisicion', 'orden' => 'orden', 'factura' => 'factura', 'compra' => 'compra', 'producto' => 'producto'];

try {
    if (!$id || !isset($metodos[$tipo])) {
        throw new InvalidArgumentException('Parámetros inválidos.');
    }
    asegurarTablaPiezas($pdo);
    $pdo->beginTransaction();

    $b = new Borrado($pdo, $confirmar);
    $b->{$metodos[$tipo]}($id);

    if (!$b->resumen) {
        throw new RuntimeException('El registro ya no existe.');
    }

    if ($confirmar) {
        $pdo->commit();
    } else {
        $pdo->rollBack();
    }
    echo json_encode(['ok' => true, 'eliminado' => $confirmar, 'resumen' => $b->resumen]);
} catch (InvalidArgumentException | RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $esBd = $e instanceof PDOException;
    if ($esBd) error_log('eliminar_registro: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => $esBd ? 'No se pudo eliminar por un error de base de datos.' : $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('eliminar_registro: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'No se pudo eliminar.']);
}
