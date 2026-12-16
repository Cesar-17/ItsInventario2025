<?php
// callback.php
// Microsoft regresa aquí después de que el usuario inicia sesión con su cuenta institucional.
// Se valida la respuesta, se obtienen sus datos y se abre la sesión en AlmacenaTec.
// Si es la primera vez, se crea su usuario sin rol: el administrador se lo asigna (mientras, ve "espera de rol").
require_once __DIR__ . '/includes/microsoft.php';

appIniciarSesion();

$config = msConfig();
if ($config === null) {
    msVolverAlLogin('El inicio con cuenta institucional no está configurado en este servidor.', 'callback sin config_microsoft.php');
}

// 1. ¿Microsoft regresó un error (canceló, cuenta de otra organización, configuración)?
if (isset($_GET['error'])) {
    $codigo = (string)$_GET['error'];
    $descripcion = (string)($_GET['error_description'] ?? '');
    msVolverAlLogin(msMensajeError($codigo, $descripcion), "$codigo: $descripcion");
}

// 2. La respuesta debe ser la que pidió este navegador (state), y reciente
$pedido = $_SESSION['ms_oauth'] ?? null;
unset($_SESSION['ms_oauth']);   // se usa una sola vez
if (!$pedido || !isset($_GET['state']) || !hash_equals((string)$pedido['state'], (string)$_GET['state'])) {
    msVolverAlLogin('La sesión de inicio expiró o no es válida. Vuelve a dar clic en "Iniciar sesión con Microsoft".', 'state inválido o ausente');
}
if (time() - (int)$pedido['hora'] > 900) {
    msVolverAlLogin('Tardaste demasiado en iniciar sesión. Inténtalo de nuevo.', 'state vencido');
}
if (empty($_GET['code'])) {
    msVolverAlLogin('Microsoft no envió la autorización. Inténtalo de nuevo.', 'sin code');
}

// 3. Canjear el código por los tokens
[$codigoHttp, $token, $errorRed] = msPeticion(
    'https://login.microsoftonline.com/' . rawurlencode($config['tenantId']) . '/oauth2/v2.0/token',
    [
        'client_id'     => $config['clientId'],
        'client_secret' => $config['clientSecret'],
        'grant_type'    => 'authorization_code',
        'code'          => (string)$_GET['code'],
        'redirect_uri'  => $pedido['redirectUri'],
        'code_verifier' => $pedido['verifier'],
        'scope'         => $config['scopes'],
    ]
);
if ($errorRed !== '') {
    msVolverAlLogin('El servidor no pudo comunicarse con Microsoft. Revisa la conexión a internet del servidor.', 'token: ' . $errorRed);
}
if ($codigoHttp !== 200 || empty($token['access_token'])) {
    $desc = (string)($token['error_description'] ?? '');
    msVolverAlLogin(msMensajeError((string)($token['error'] ?? ''), $desc), "token HTTP $codigoHttp: $desc");
}

// 4. Comprobar que el token es de nuestra institución y de este inicio de sesión
$idToken = msLeerJwt((string)($token['id_token'] ?? ''));
if (($idToken['tid'] ?? '') !== $config['tenantId'] || ($idToken['aud'] ?? '') !== $config['clientId']) {
    msVolverAlLogin('Esa cuenta no pertenece a la institución. Entra con tu correo institucional.', 'tid/aud no coinciden');
}
if (!hash_equals((string)$pedido['nonce'], (string)($idToken['nonce'] ?? ''))) {
    msVolverAlLogin('La respuesta de Microsoft no corresponde a este inicio de sesión. Inténtalo de nuevo.', 'nonce no coincide');
}

// 5. Datos de la cuenta (Microsoft Graph)
[$codigoHttp, $perfil, $errorRed] = msPeticion(
    'https://graph.microsoft.com/v1.0/me?$select=id,mail,userPrincipalName,givenName,surname,displayName',
    null,
    ['Authorization: Bearer ' . $token['access_token']]
);
if ($errorRed !== '' || $codigoHttp !== 200 || empty($perfil['id'])) {
    msVolverAlLogin('No se pudieron leer los datos de tu cuenta de Microsoft. Inténtalo de nuevo.', "graph HTTP $codigoHttp $errorRed");
}

$email = strtolower(trim((string)(($perfil['mail'] ?? '') ?: ($perfil['userPrincipalName'] ?? ''))));
if ($email === '' || !str_contains($email, '@')) {
    msVolverAlLogin('Tu cuenta de Microsoft no tiene un correo asociado.', 'perfil sin correo');
}
$dominio = substr($email, strrpos($email, '@') + 1);
if ($config['dominiosPermitidos'] && !in_array($dominio, $config['dominiosPermitidos'], true)) {
    msVolverAlLogin('Solo se permiten correos institucionales (@' . implode(', @', $config['dominiosPermitidos']) . ').', "dominio no permitido: $dominio");
}
$nombreCompleto = trim((string)($perfil['displayName'] ?? ''))
    ?: trim(($perfil['givenName'] ?? '') . ' ' . ($perfil['surname'] ?? ''))
    ?: $email;

// 6. Buscar al usuario (el correo es su "usuario"; sin importar mayúsculas) o crearlo sin rol
require_once __DIR__ . '/includes/db.php';
try {
    $st = $pdo->prepare('SELECT id, nombre, rol, departamento, activo FROM usuarios WHERE LOWER(username) = ? LIMIT 1');
    $st->execute([$email]);
    $usuario = $st->fetch(PDO::FETCH_ASSOC);

    if ($usuario && !$usuario['activo']) {
        msVolverAlLogin('Tu cuenta está desactivada. Pide al administrador que la active.', "cuenta inactiva: $email");
    }
    if (!$usuario) {
        // Contraseña aleatoria: estos usuarios entran con Microsoft, no con usuario y contraseña
        $pdo->prepare("INSERT INTO usuarios (username, password_hash, nombre, rol, activo) VALUES (?, ?, ?, 'usuario', 1)")
            ->execute([$email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $nombreCompleto]);
        $usuario = ['id' => (int)$pdo->lastInsertId(), 'nombre' => $nombreCompleto, 'rol' => 'usuario', 'departamento' => null];
    }
    $pdo->prepare('UPDATE usuarios SET last_login = NOW() WHERE id = ?')->execute([$usuario['id']]);
} catch (Throwable $e) {
    msVolverAlLogin('No se pudo abrir tu sesión. Inténtalo de nuevo.', 'BD: ' . $e->getMessage());
}

// 7. Abrir la sesión (id nuevo para evitar fijación de sesión)
session_regenerate_id(true);
$_SESSION['usuario_id']           = $usuario['id'];
$_SESSION['usuario_nombre']       = $usuario['nombre'];
$_SESSION['usuario_rol']          = $usuario['rol'];
$_SESSION['usuario_departamento'] = $usuario['departamento'];
$_SESSION['usuario_email']        = $email;
$_SESSION['auth_provider']        = 'microsoft';

header('Location: home/index.php');
exit;
