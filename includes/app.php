<?php
// includes/app.php
// Ajustes generales según el entorno (includes/config.php → APP_ENV / APP_DEBUG):
//  - En el servidor (APP_ENV = 'production') los errores de PHP NO se muestran en pantalla, solo van al log.
//  - La cookie de sesión no se puede leer desde JavaScript y, con https, solo viaja cifrada.

/** Valores de includes/config.php (o variables de entorno APP_ENV / APP_DEBUG del servidor). */
function appConfig(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $archivo = __DIR__ . '/config.php';
    $cfg = is_file($archivo) ? (include $archivo) : [];
    if (!is_array($cfg)) $cfg = [];
    if (getenv('APP_ENV') !== false) $cfg['APP_ENV'] = getenv('APP_ENV');
    if (getenv('APP_DEBUG') !== false) $cfg['APP_DEBUG'] = filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN);
    return $cfg;
}

function appEsProduccion(): bool {
    return strtolower((string)(appConfig()['APP_ENV'] ?? 'development')) === 'production';
}

/** ¿Mostrar errores de PHP en pantalla? Solo en desarrollo y si APP_DEBUG no está apagado. */
function appMostrarErrores(): bool {
    return !appEsProduccion() && (bool)(appConfig()['APP_DEBUG'] ?? true);
}

function appConfigurarErrores(): void {
    static $hecho = false;
    if ($hecho) return;
    $hecho = true;
    error_reporting(E_ALL);
    ini_set('display_errors', appMostrarErrores() ? '1' : '0');
    ini_set('display_startup_errors', appMostrarErrores() ? '1' : '0');
    ini_set('log_errors', '1');
}

/** session_start() con cookie segura. Úsalo en lugar de session_start(). */
function appIniciarSesion(): void {
    if (session_status() !== PHP_SESSION_NONE) return;
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
          || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    if (!headers_sent()) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',   // Lax: permite volver de Microsoft (callback.php) con la sesión
        ]);
        ini_set('session.use_strict_mode', '1');
    }
    session_start();
}

appConfigurarErrores();
