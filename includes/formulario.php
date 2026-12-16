<?php
// includes/formulario.php
// Respuestas de los handlers que reciben formularios: en lugar de dejar una página en blanco con el error,
// se regresa a la pantalla del formulario, se muestra el aviso (js/avisos.js) y se vuelven a llenar
// los campos con lo que el usuario ya había escrito.

/** Campos que nunca se guardan para volver a llenar el formulario. */
const FORM_CAMPOS_PRIVADOS = '/pass|contrase|token|csrf/i';

/** Ruta de regreso: la indicada, o la página desde la que se envió el formulario (si es de este sitio). */
function formDestino(?string $destino): string {
    if ($destino !== null && $destino !== '') return BASE_PATH . ltrim($destino, '/');
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && $host !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
        $ruta = (string)parse_url($ref, PHP_URL_PATH);
        $query = (string)parse_url($ref, PHP_URL_QUERY);
        // No arrastrar avisos viejos en la dirección
        parse_str($query, $params);
        unset($params['ok'], $params['error']);
        return $ruta . ($params ? '?' . http_build_query($params) : '');
    }
    return BASE_PATH . 'home/index.php';
}

/** Guarda un aviso para la siguiente página (y, si se pide, lo capturado en el formulario). */
function formAviso(string $mensaje, string $tipo = 'exito', bool $conDatos = false, ?string $destino = null): string {
    $url = formDestino($destino);
    $datos = [];
    if ($conDatos) {
        foreach ($_POST as $k => $v) {
            if (!preg_match(FORM_CAMPOS_PRIVADOS, (string)$k)) $datos[$k] = $v;
        }
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['__aviso_formulario'] = [
            'tipo'    => $tipo,
            'mensaje' => $mensaje,
            'datos'   => $datos,
            'ruta'    => (string)parse_url($url, PHP_URL_PATH),
            'hora'    => time(),
        ];
    }
    return $url;
}

/** Regresa al formulario con el error y lo que el usuario había capturado. */
function formRegresar(string $mensaje, ?string $destino = null): void {
    $url = formAviso($mensaje, 'error', true, $destino);
    while (ob_get_level() > 1) ob_end_clean();
    header('Location: ' . $url);
    exit;
}

/** Varios errores de validación en un solo mensaje legible. */
function formListaErrores(array $errores): string {
    $errores = array_values(array_filter(array_map('trim', $errores)));
    if (count($errores) === 1) return rtrim($errores[0], '.') . '.';
    $errores = array_map(fn($e) => mb_strtolower(mb_substr($e, 0, 1)) . mb_substr(rtrim($e, '.'), 1), $errores);
    return 'Revisa lo siguiente: ' . implode('; ', $errores) . '.';
}

/** "Falta la fecha." / "Faltan la fecha, el área y el proveedor." */
function formFaltan(array $campos): string {
    if (count($campos) === 1) return 'Falta ' . $campos[0] . '.';
    $ultimo = array_pop($campos);
    return 'Faltan ' . implode(', ', $campos) . ' y ' . $ultimo . '.';
}

/** Va a otra página mostrando un aviso (éxito por defecto). */
function formIr(string $destino, string $mensaje = '', string $tipo = 'exito'): void {
    $url = $mensaje !== '' ? formAviso($mensaje, $tipo, false, $destino) : BASE_PATH . ltrim($destino, '/');
    header('Location: ' . $url);
    exit;
}

/** Si alguien abre el handler directamente (sin enviar el formulario), lo manda a la pantalla correcta. */
function formSoloPost(string $destino): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Location: ' . BASE_PATH . ltrim($destino, '/'));
        exit;
    }
}

/**
 * Lo llama auth.php en cada pantalla: toma el aviso pendiente (una sola vez) para que
 * includes/apariencia.php lo entregue a js/avisos.js.
 */
function formTomarAviso(): void {
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['__aviso_formulario'])) return;
    $ruta = function_exists('accesoRutaScript') ? (string)accesoRutaScript() : '';
    if (preg_match('#^(handlers|includes)/#', $ruta)) return;   // los endpoints no lo consumen
    $aviso = $_SESSION['__aviso_formulario'];
    unset($_SESSION['__aviso_formulario']);
    if (time() - (int)($aviso['hora'] ?? 0) > 300) return;     // viejo: se descarta
    $GLOBALS['AVISO_FORMULARIO'] = $aviso;
    // Si esta pantalla a su vez redirige a otra, el aviso se guarda otra vez para que se vea allá
    header_register_callback(function () use ($aviso) {
        foreach (headers_list() as $h) {
            if (stripos($h, 'Location:') === 0 && session_status() === PHP_SESSION_ACTIVE
                && empty($_SESSION['__aviso_formulario'])) {
                $_SESSION['__aviso_formulario'] = $aviso;
                return;
            }
        }
    });
}
