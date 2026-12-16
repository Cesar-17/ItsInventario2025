<?php
// includes/functions.php
require_once __DIR__ . '/db.php';

function getUnidadesMedida(PDO $pdo) {
    $stmt = $pdo->query('SELECT id, nombre, abreviatura FROM unidades_medida ORDER BY nombre');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoriasInventario(PDO $pdo) {
    $stmt = $pdo->query("SELECT id, nombre, tipo FROM categorias_inventario ORDER BY nombre");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getDepartamentos(PDO $pdo) {
    $stmt = $pdo->query("SELECT id, nombre FROM departamentos ORDER BY nombre");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getJefeByDepartamento(PDO $pdo, int $departamento_id) {
    $stmt = $pdo->prepare('SELECT id, nombre, correo FROM jefes_departamento WHERE departamento_id = :d AND activo = 1 LIMIT 1');
    $stmt->execute([':d' => $departamento_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Productos activos. $tipo: null = todos, 'herramienta' = solo herramientas,
 * 'sin_herramienta' = todo menos herramientas (lo que sí se consume).
 */
function getProductos(PDO $pdo, ?string $tipo = null) {
    $where = 'p.activo = 1';
    if ($tipo === 'herramienta') $where .= " AND c.tipo = 'herramienta'";
    if ($tipo === 'sin_herramienta') $where .= " AND (c.tipo IS NULL OR c.tipo <> 'herramienta')";
    $stmt = $pdo->query("SELECT p.id, p.codigo_barras, p.descripcion, p.marca, p.modelo, p.stock_actual, c.nombre AS categoria, c.tipo AS categoria_tipo
        FROM productos p LEFT JOIN categorias_inventario c ON c.id = p.categoria_id
        WHERE $where ORDER BY p.descripcion");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function tableExists(PDO $pdo, string $tableName): bool {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :tn");
    $stmt->execute([':tn' => $tableName]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Inserta en una tabla solo las columnas que existan.
 * $data es un array asociativo column => value
 */
function insertIntoTable(PDO $pdo, string $tableName, array $data) {
    // obtener columnas de la tabla
    $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :tn");
    $stmt->execute([':tn' => $tableName]);
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

    $insertCols = array_values(array_intersect($cols, array_keys($data)));
    if (empty($insertCols)) {
        throw new Exception('No hay columnas válidas para insertar en ' . $tableName);
    }

    $placeholders = array_map(function($c){ return ':' . $c; }, $insertCols);
    $sql = sprintf("INSERT INTO %s (%s) VALUES (%s)", $tableName, implode(',', $insertCols), implode(',', $placeholders));
    $stmt2 = $pdo->prepare($sql);
    $params = [];
    foreach ($insertCols as $c) {
        $params[':' . $c] = $data[$c];
    }
    $stmt2->execute($params);
    return $pdo->lastInsertId();
}
