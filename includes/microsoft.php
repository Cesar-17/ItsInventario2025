<?php
// includes/microsoft.php
// Inicio de sesión con la cuenta institucional (Microsoft Entra ID / Azure AD), flujo "authorization code" + PKCE.
// Lo usan microsoft_login.php (manda a Microsoft), callback.php (Microsoft regresa aquí) y login.php (botón y errores).
// Las credenciales van en config_microsoft.php (no se sube a git; ver config_microsoft.sample.php).
require_once __DIR__ . '/app.php';

/** Dirección pública de la carpeta del proyecto, p. ej. https://almacen.saltillo.tecnm.mx/ItsInventario2025/ */
function msUrlBase(): string {
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
          || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443
          || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';   // detrás de un proxy / balanceador
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
    $host = trim(explode(',', $host)[0]);
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $raiz = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    $sub = ($docRoot !== '' && stripos($raiz, $docRoot) === 0) ? trim(substr($raiz, strlen($docRoot)), '/') : '';
    return ($https ? 'https://' : 'http://') . $host . '/' . ($sub !== '' ? $sub . '/' : '');
}

/**
 * Configuración lista para usar, o null si no está configurado (falta el archivo o tiene los datos de ejemplo).
 * redirectUri: la del archivo si se escribió una; si no, se calcula sola (incluye la carpeta del proyecto).
 */
function msConfig(): ?array {
    $archivo = __DIR__ . '/../config_microsoft.php';
    if (!is_file($archivo)) return null;
    $c = include $archivo;
    if (!is_array($c)) return null;
    foreach (['tenantId', 'clientId', 'clientSecret'] as $k) {
        $v = trim((string)($c[$k] ?? ''));
        if ($v === '' || stripos($v, 'TU_') === 0) return null;
        $c[$k] = $v;
    }
    $c['redirectUri'] = trim((string)($c['redirectUri'] ?? '')) ?: msUrlBase() . 'callback.php';
    $c['scopes'] = trim((string)($c['scopes'] ?? '')) ?: 'openid profile email User.Read';
    $c['dominiosPermitidos'] = array_values(array_filter(array_map(
        fn($d) => strtolower(ltrim(trim((string)$d), '@')), (array)($c['dominiosPermitidos'] ?? [])
    )));
    return $c;
}

function msConfigurado(): bool {
    try { return msConfig() !== null; } catch (Throwable $e) { return false; }
}

/** Regresa al login mostrando el mensaje (login.php lo lee de la sesión). */
function msVolverAlLogin(string $mensaje, ?string $detalleTecnico = null): void {
    if ($detalleTecnico !== null) error_log('Login Microsoft: ' . $detalleTecnico);
    if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['login_error'] = $mensaje;
    header('Location: login.php');   // microsoft_login.php y callback.php están junto a login.php
    exit;
}

/** Petición HTTPS a Microsoft. Devuelve [código HTTP, cuerpo JSON decodificado o null, error de conexión]. */
function msPeticion(string $url, ?array $post = null, array $cabeceras = []): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER     => array_merge(['Accept: application/json'], $cabeceras),
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $cuerpo = curl_exec($ch);
    $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error  = $cuerpo === false ? curl_error($ch) : '';
    curl_close($ch);
    return [$codigo, is_string($cuerpo) ? json_decode($cuerpo, true) : null, $error];
}

/** Datos (sin verificar firma) de un JWT recibido directamente de Microsoft por HTTPS. */
function msLeerJwt(string $jwt): array {
    $partes = explode('.', $jwt);
    if (count($partes) < 2) return [];
    $json = base64_decode(strtr($partes[1], '-_', '+/') . str_repeat('=', (4 - strlen($partes[1]) % 4) % 4));
    return is_string($json) ? (json_decode($json, true) ?: []) : [];
}

/** Valor aleatorio seguro para URL (state, nonce, PKCE). */
function msAleatorio(int $bytes = 32): string {
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

/** Mensaje entendible para los errores que regresa Microsoft (códigos AADSTS). */
function msMensajeError(string $codigo, string $descripcion): string {
    if ($codigo === 'access_denied' || str_contains($descripcion, 'AADSTS65004')) return 'Cancelaste el inicio de sesión con Microsoft.';
    if (str_contains($descripcion, 'AADSTS50011')) return 'La dirección de regreso no está registrada en Azure. Avisa al administrador (falta agregar la URI de redirección del servidor).';
    if (str_contains($descripcion, 'AADSTS7000215') || str_contains($descripcion, 'AADSTS7000222')) return 'La clave secreta de Microsoft no es válida o ya venció. Avisa al administrador para renovarla en Azure.';
    if (str_contains($descripcion, 'AADSTS50020') || str_contains($descripcion, 'AADSTS50177')) return 'Esa cuenta no pertenece a la institución. Entra con tu correo institucional.';
    if (str_contains($descripcion, 'AADSTS700016')) return 'La aplicación de Microsoft no está bien configurada (ID de aplicación). Avisa al administrador.';
    return 'No se pudo iniciar sesión con Microsoft. Inténtalo de nuevo.';
}
