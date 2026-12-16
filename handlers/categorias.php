<?php
// handlers/categorias.php
// Solo admin. Acciones: listar, agregar, renombrar, eliminar.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/piezas.php';

header('Content-Type: application/json; charset=utf-8');

function responder(array $datos, int $codigo = 200): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(['ok' => false, 'error' => 'Método no permitido'], 405);
if (!esAdmin()) responder(['ok' => false, 'error' => 'Solo el administrador puede modificar las categorías'], 403);

$listar = function () use ($pdo): array {
    return $pdo->query("
        SELECT c.id, c.nombre, c.tipo, COUNT(p.id) AS productos
        FROM categorias_inventario c
        LEFT JOIN productos p ON p.categoria_id = c.id
        GROUP BY c.id, c.nombre, c.tipo
        ORDER BY c.nombre
    ")->fetchAll(PDO::FETCH_ASSOC);
};

/** Valida el nombre y que no exista otra categoría igual (sin distinguir mayúsculas). */
$validarNombre = function (string $nombre, int $exceptoId = 0) use ($pdo): string {
    $nombre = trim(preg_replace('/\s+/u', ' ', $nombre));
    if ($nombre === '') responder(['ok' => false, 'error' => 'Escribe el nombre de la categoría.']);
    if (mb_strlen($nombre) > 150) responder(['ok' => false, 'error' => 'El nombre no puede pasar de 150 caracteres.']);
    $st = $pdo->prepare("SELECT COUNT(*) FROM categorias_inventario WHERE LOWER(nombre) = LOWER(?) AND id <> ?");
    $st->execute([$nombre, $exceptoId]);
    if ($st->fetchColumn() > 0) responder(['ok' => false, 'error' => "Ya existe una categoría llamada \"$nombre\"."]);
    return $nombre;
};

asegurarTablaPiezas($pdo);
$accion = $_POST['accion'] ?? 'listar';
$id = (int)($_POST['id'] ?? 0);

try {
    switch ($accion) {
        case 'listar':
            responder(['ok' => true, 'categorias' => $listar()]);

        case 'agregar':
            $nombre = $validarNombre($_POST['nombre'] ?? '');
            $tipo = $_POST['tipo'] ?? '';
            if (!in_array($tipo, ['activo', 'consumible', 'herramienta'], true)) responder(['ok' => false, 'error' => 'Elige si la categoría es consumible, de activo fijo o de herramienta.']);
            $pdo->prepare("INSERT INTO categorias_inventario (nombre, tipo) VALUES (?, ?)")->execute([$nombre, $tipo]);
            responder(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'mensaje' => "Categoría \"$nombre\" agregada.", 'categorias' => $listar()]);

        case 'cambiar_tipo':
            $tipo = $_POST['tipo'] ?? '';
            if (!in_array($tipo, ['activo', 'consumible', 'herramienta'], true)) responder(['ok' => false, 'error' => 'Tipo no válido.']);
            $st = $pdo->prepare("SELECT nombre, tipo FROM categorias_inventario WHERE id = ?");
            $st->execute([$id]);
            $cat = $st->fetch(PDO::FETCH_ASSOC);
            if (!$cat) responder(['ok' => false, 'error' => 'La categoría ya no existe.']);
            if ($cat['tipo'] === 'herramienta' && $tipo !== 'herramienta') {
                // No dejar herramientas prestadas "perdidas": primero que regresen
                $st = $pdo->prepare("SELECT COUNT(*) FROM producto_piezas pz JOIN productos p ON p.id = pz.producto_id WHERE p.categoria_id = ? AND pz.estatus = 'prestada'");
                $st->execute([$id]);
                $prestadas = (int)$st->fetchColumn();
                if ($prestadas > 0) responder(['ok' => false, 'error' => "No se puede cambiar: hay $prestadas herramienta(s) de \"{$cat['nombre']}\" prestadas. Registra su devolución primero."]);
            }
            $pdo->prepare("UPDATE categorias_inventario SET tipo = ? WHERE id = ?")->execute([$tipo, $id]);
            $nombres = ['activo' => 'Activo fijo', 'consumible' => 'Consumible', 'herramienta' => 'Herramienta'];
            responder(['ok' => true, 'mensaje' => "\"{$cat['nombre']}\" ahora es de tipo {$nombres[$tipo]}.", 'categorias' => $listar()]);

        case 'renombrar':
            $nombre = $validarNombre($_POST['nombre'] ?? '', $id);
            $st = $pdo->prepare("UPDATE categorias_inventario SET nombre = ? WHERE id = ?");
            $st->execute([$nombre, $id]);
            if (!$st->rowCount() && !$pdo->query("SELECT 1 FROM categorias_inventario WHERE id = $id")->fetchColumn()) {
                responder(['ok' => false, 'error' => 'La categoría ya no existe.']);
            }
            responder(['ok' => true, 'mensaje' => 'Nombre actualizado.', 'categorias' => $listar()]);

        case 'eliminar':
            $st = $pdo->prepare("SELECT nombre FROM categorias_inventario WHERE id = ?");
            $st->execute([$id]);
            $nombre = $st->fetchColumn();
            if ($nombre === false) responder(['ok' => false, 'error' => 'La categoría ya no existe.']);
            $st = $pdo->prepare("SELECT COUNT(*) FROM productos WHERE categoria_id = ?");
            $st->execute([$id]);
            $usos = (int)$st->fetchColumn();
            if ($usos > 0) {
                responder(['ok' => false, 'error' => "No se puede quitar \"$nombre\": la usan $usos producto(s). Cambia o elimina esos productos primero."]);
            }
            $pdo->prepare("DELETE FROM categorias_inventario WHERE id = ?")->execute([$id]);
            responder(['ok' => true, 'mensaje' => "Categoría \"$nombre\" eliminada.", 'categorias' => $listar()]);

        default:
            responder(['ok' => false, 'error' => 'Acción no válida'], 400);
    }
} catch (Throwable $e) {
    error_log('categorias: ' . $e->getMessage());
    responder(['ok' => false, 'error' => 'No se pudo completar la operación.'], 500);
}
