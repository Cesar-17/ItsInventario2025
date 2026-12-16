<?php
// includes/piezas.php
// Cada producto es un grupo; cada pieza física del grupo tiene su propio código de barras.
// productos.stock_actual = número de piezas disponibles del grupo.

function asegurarTablaPiezas(PDO $pdo): void {
    static $hecho = false;
    if ($hecho) return;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS producto_piezas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            producto_id INT NOT NULL,
            codigo_barras VARCHAR(60) NOT NULL,
            estatus ENUM('disponible','salida','baja') NOT NULL DEFAULT 'disponible',
            vale_tipo ENUM('material','herramienta') NULL,
            vale_id INT NULL,
            motivo_baja VARCHAR(255) NULL,
            fecha_movimiento DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_pieza_codigo (codigo_barras),
            KEY idx_pieza_producto_estatus (producto_id, estatus),
            KEY idx_pieza_vale (vale_tipo, vale_id),
            CONSTRAINT fk_pieza_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    asegurarEsquemaHerramientas($pdo);
    $hecho = true;
}

/** Tipo de columna ENUM tal como está en la base (para saber si ya tiene un valor). */
function tipoColumna(PDO $pdo, string $tabla, string $columna): string {
    $st = $pdo->prepare("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $st->execute([$tabla, $columna]);
    return (string)$st->fetchColumn();
}

/**
 * Herramientas: se prestan y se devuelven, no se consumen.
 *  - categorias_inventario.tipo admite 'herramienta' (la categoría "Herramienta" se marca así la primera vez).
 *  - producto_piezas.estatus admite 'prestada' (pieza fuera del almacén pero sigue siendo del inventario).
 *  - vales_herramienta.estatus admite 'devuelto' y guarda la fecha de devolución.
 * Los ALTER solo corren una vez: después la columna ya tiene el valor y no se toca.
 */
function asegurarEsquemaHerramientas(PDO $pdo): void {
    if (strpos(tipoColumna($pdo, 'categorias_inventario', 'tipo'), "'herramienta'") === false) {
        $pdo->exec("ALTER TABLE categorias_inventario MODIFY tipo ENUM('activo','consumible','herramienta') NOT NULL");
        foreach ($pdo->query("SELECT id, nombre FROM categorias_inventario")->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $clave = strtolower(strtr($c['nombre'], ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u']));
            if (strpos($clave, 'herramienta') !== false) {
                $pdo->prepare("UPDATE categorias_inventario SET tipo = 'herramienta' WHERE id = ?")->execute([$c['id']]);
            }
        }
    }
    if (strpos(tipoColumna($pdo, 'producto_piezas', 'estatus'), "'prestada'") === false) {
        $pdo->exec("ALTER TABLE producto_piezas MODIFY estatus ENUM('disponible','salida','prestada','baja') NOT NULL DEFAULT 'disponible'");
        $pdo->exec("UPDATE producto_piezas SET estatus = 'prestada' WHERE estatus = 'salida' AND vale_tipo = 'herramienta'");
    }
    $tipoVale = tipoColumna($pdo, 'vales_herramienta', 'estatus');
    if ($tipoVale !== '' && strpos($tipoVale, "'devuelto'") === false) {
        $pdo->exec("ALTER TABLE vales_herramienta MODIFY estatus ENUM('pendiente','autorizado','entregado','devuelto','cancelado') DEFAULT 'pendiente'");
    }
    if ($tipoVale !== '' && tipoColumna($pdo, 'vales_herramienta', 'fecha_devolucion') === '') {
        $pdo->exec("ALTER TABLE vales_herramienta ADD COLUMN fecha_devolucion DATETIME NULL");
    }
}

/** ¿El producto pertenece a una categoría de herramienta? */
function esHerramienta(PDO $pdo, int $productoId): bool {
    $st = $pdo->prepare("SELECT c.tipo FROM productos p LEFT JOIN categorias_inventario c ON c.id = p.categoria_id WHERE p.id = ?");
    $st->execute([$productoId]);
    return $st->fetchColumn() === 'herramienta';
}

function sincronizarStock(PDO $pdo, int $productoId): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM producto_piezas WHERE producto_id = ? AND estatus = 'disponible'");
    $stmt->execute([$productoId]);
    $disponibles = (int)$stmt->fetchColumn();
    $pdo->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?")->execute([$disponibles, $productoId]);
    return $disponibles;
}

function cantidadEntera($valor): int {
    if (!is_numeric($valor) || (float)$valor != floor((float)$valor) || (int)$valor < 1) {
        throw new InvalidArgumentException('La cantidad debe ser un número entero mayor a 0.');
    }
    return (int)$valor;
}

/** Crea $cantidad piezas nuevas en el grupo y devuelve sus códigos. */
function agregarPiezas(PDO $pdo, int $productoId, int $cantidad): array {
    asegurarTablaPiezas($pdo);
    $stmt = $pdo->prepare("SELECT codigo_barras FROM productos WHERE id = ? FOR UPDATE");
    $stmt->execute([$productoId]);
    $codigoGrupo = $stmt->fetchColumn();
    if ($codigoGrupo === false) throw new RuntimeException("El producto {$productoId} no existe.");

    $stmt = $pdo->prepare("SELECT codigo_barras FROM producto_piezas WHERE producto_id = ?");
    $stmt->execute([$productoId]);
    $consecutivo = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $cb) {
        $consecutivo = max($consecutivo, (int)substr(strrchr($cb, '-'), 1));
    }

    $insert = $pdo->prepare("INSERT INTO producto_piezas (producto_id, codigo_barras) VALUES (?, ?)");
    $codigos = [];
    for ($i = 0; $i < $cantidad; $i++) {
        $consecutivo++;
        $codigo = $codigoGrupo . '-' . str_pad((string)$consecutivo, 4, '0', STR_PAD_LEFT);
        $insert->execute([$productoId, $codigo]);
        $codigos[] = $codigo;
    }
    sincronizarStock($pdo, $productoId);
    return $codigos;
}

/**
 * Marca las $cantidad piezas disponibles más antiguas. Falla si no alcanzan.
 * Con vale de material salen del almacén ('salida'); con vale de herramienta solo se prestan ('prestada').
 */
function sacarPiezas(PDO $pdo, int $productoId, int $cantidad, string $valeTipo, int $valeId): void {
    asegurarTablaPiezas($pdo);
    $stmt = $pdo->prepare("SELECT id FROM producto_piezas WHERE producto_id = ? AND estatus = 'disponible' ORDER BY id LIMIT " . (int)$cantidad . " FOR UPDATE");
    $stmt->execute([$productoId]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (count($ids) < $cantidad) {
        $nombre = $pdo->prepare("SELECT descripcion FROM productos WHERE id = ?");
        $nombre->execute([$productoId]);
        throw new RuntimeException(sprintf(
            'No hay suficientes piezas de "%s": pediste %d y solo hay %d disponibles.',
            $nombre->fetchColumn() ?: "producto {$productoId}", $cantidad, count($ids)
        ));
    }
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $estatus = $valeTipo === 'herramienta' ? 'prestada' : 'salida';
    $pdo->prepare("UPDATE producto_piezas SET estatus = ?, vale_tipo = ?, vale_id = ?, fecha_movimiento = NOW() WHERE id IN ($marcadores)")
        ->execute(array_merge([$estatus, $valeTipo, $valeId], $ids));
    sincronizarStock($pdo, $productoId);
}

/** Regresa a disponibles las piezas que salieron o se prestaron con un vale (al cancelarlo o eliminarlo). */
function devolverPiezasVale(PDO $pdo, string $valeTipo, int $valeId): int {
    asegurarTablaPiezas($pdo);
    $stmt = $pdo->prepare("SELECT DISTINCT producto_id FROM producto_piezas WHERE vale_tipo = ? AND vale_id = ? AND estatus IN ('salida','prestada')");
    $stmt->execute([$valeTipo, $valeId]);
    $productos = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $upd = $pdo->prepare("UPDATE producto_piezas SET estatus = 'disponible', vale_tipo = NULL, vale_id = NULL, fecha_movimiento = NOW() WHERE vale_tipo = ? AND vale_id = ? AND estatus IN ('salida','prestada')");
    $upd->execute([$valeTipo, $valeId]);
    foreach ($productos as $productoId) sincronizarStock($pdo, (int)$productoId);
    return $upd->rowCount();
}

/** Piezas que siguen prestadas con un vale de herramienta. */
function piezasPrestadasVale(PDO $pdo, int $valeId): array {
    asegurarTablaPiezas($pdo);
    $st = $pdo->prepare("
        SELECT pz.id, pz.codigo_barras, pz.producto_id, pz.fecha_movimiento, p.descripcion, p.marca, p.modelo
        FROM producto_piezas pz
        JOIN productos p ON p.id = pz.producto_id
        WHERE pz.vale_tipo = 'herramienta' AND pz.vale_id = ? AND pz.estatus = 'prestada'
        ORDER BY p.descripcion, pz.codigo_barras
    ");
    $st->execute([$valeId]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Regresa al almacén las piezas indicadas de un vale de herramienta. Devuelve cuántas regresaron. */
function devolverPiezasHerramienta(PDO $pdo, int $valeId, array $piezaIds): int {
    $piezaIds = array_values(array_unique(array_filter(array_map('intval', $piezaIds))));
    if (!$piezaIds) return 0;
    $marcadores = implode(',', array_fill(0, count($piezaIds), '?'));
    $st = $pdo->prepare("SELECT id, producto_id FROM producto_piezas WHERE vale_tipo = 'herramienta' AND vale_id = ? AND estatus = 'prestada' AND id IN ($marcadores) FOR UPDATE");
    $st->execute(array_merge([$valeId], $piezaIds));
    $filas = $st->fetchAll(PDO::FETCH_ASSOC);
    if (count($filas) !== count($piezaIds)) {
        throw new RuntimeException('Algunas piezas ya fueron devueltas o no pertenecen a este vale. Recarga la página.');
    }
    $pdo->prepare("UPDATE producto_piezas SET estatus = 'disponible', vale_tipo = NULL, vale_id = NULL, fecha_movimiento = NOW() WHERE id IN ($marcadores)")
        ->execute($piezaIds);
    foreach (array_unique(array_column($filas, 'producto_id')) as $productoId) sincronizarStock($pdo, (int)$productoId);
    return count($filas);
}

/** Da de baja piezas disponibles: las indicadas en $piezaIds o, si no se indican, las $cantidad más recientes. */
function darDeBajaPiezas(PDO $pdo, int $productoId, int $cantidad, string $motivo, array $piezaIds = []): int {
    asegurarTablaPiezas($pdo);
    if ($piezaIds) {
        $piezaIds = array_map('intval', $piezaIds);
        $marcadores = implode(',', array_fill(0, count($piezaIds), '?'));
        $stmt = $pdo->prepare("SELECT id FROM producto_piezas WHERE producto_id = ? AND estatus = 'disponible' AND id IN ($marcadores) FOR UPDATE");
        $stmt->execute(array_merge([$productoId], $piezaIds));
    } else {
        $stmt = $pdo->prepare("SELECT id FROM producto_piezas WHERE producto_id = ? AND estatus = 'disponible' ORDER BY id DESC LIMIT " . (int)$cantidad . " FOR UPDATE");
        $stmt->execute([$productoId]);
    }
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $esperadas = $piezaIds ? count($piezaIds) : $cantidad;
    if (count($ids) < $esperadas) {
        throw new RuntimeException("Solo hay " . count($ids) . " piezas disponibles para dar de baja.");
    }
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE producto_piezas SET estatus = 'baja', motivo_baja = ?, fecha_movimiento = NOW() WHERE id IN ($marcadores)")
        ->execute(array_merge([$motivo], $ids));
    sincronizarStock($pdo, $productoId);
    return count($ids);
}
