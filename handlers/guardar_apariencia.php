<?php
// handlers/guardar_apariencia.php
// Solo admin. Acciones: guardar, deshacer, original, usar_version.
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}
if (!esAdmin()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Solo el administrador puede cambiar la apariencia']);
    exit;
}

$accion = $_POST['accion'] ?? '';

try {
    aparienciaAsegurarTabla();
    $pdo = aparienciaPdo();
    $insertar = $pdo->prepare("INSERT INTO configuracion_apariencia (datos, descripcion, usuario_id, usuario_nombre) VALUES (?, ?, ?, ?)");
    $guardar = function (array $datos, string $descripcion) use ($insertar) {
        $insertar->execute([
            json_encode(aparienciaNormalizar($datos), JSON_UNESCAPED_UNICODE),
            $descripcion,
            $_SESSION['usuario_id'] ?? null,
            $_SESSION['usuario_nombre'] ?? null,
        ]);
    };

    switch ($accion) {
        case 'guardar':
            $datos = json_decode($_POST['datos'] ?? '', true);
            if (!is_array($datos)) throw new InvalidArgumentException('Datos inválidos.');
            $nuevo = aparienciaNormalizar($datos);
            if ($nuevo == aparienciaActual()) throw new InvalidArgumentException('No hay cambios que guardar.');
            $guardar($nuevo, 'Cambio de apariencia');
            $mensaje = 'Apariencia guardada.';
            break;

        case 'deshacer':
            // Quita la versión activa: vuelve a quedar la anterior
            $ultima = $pdo->query("SELECT id FROM configuracion_apariencia ORDER BY id DESC LIMIT 1")->fetchColumn();
            if (!$ultima) throw new InvalidArgumentException('No hay cambios que deshacer: ya está la apariencia original.');
            $pdo->prepare("DELETE FROM configuracion_apariencia WHERE id = ?")->execute([$ultima]);
            $mensaje = 'Se regresó a la apariencia anterior.';
            break;

        case 'original':
            if (aparienciaEsDefecto(aparienciaActual())) throw new InvalidArgumentException('Ya está la apariencia original.');
            $guardar(aparienciaDefecto(), 'Restaurar apariencia original');
            $mensaje = 'Se restauró la apariencia original.';
            break;

        case 'usar_version':
            $st = $pdo->prepare("SELECT datos, created_at FROM configuracion_apariencia WHERE id = ?");
            $st->execute([(int)($_POST['id'] ?? 0)]);
            $version = $st->fetch(PDO::FETCH_ASSOC);
            if (!$version) throw new InvalidArgumentException('Esa versión ya no existe.');
            $guardar(json_decode($version['datos'], true), 'Volver a la versión del ' . date('d/m/Y H:i', strtotime($version['created_at'])));
            $mensaje = 'Se aplicó la versión elegida.';
            break;

        default:
            throw new InvalidArgumentException('Acción inválida.');
    }

    echo json_encode(['ok' => true, 'mensaje' => $mensaje]);
} catch (InvalidArgumentException $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('guardar_apariencia: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo guardar la apariencia.']);
}
