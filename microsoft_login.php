<?php
// microsoft_login.php
// Botón "Iniciar sesión con Microsoft": manda al usuario a la página de Microsoft de la institución.
// Al terminar, Microsoft lo regresa a callback.php.
require_once __DIR__ . '/includes/microsoft.php';

appIniciarSesion();

$config = msConfig();
if ($config === null) {
    msVolverAlLogin('El inicio con cuenta institucional todavía no está configurado en este servidor. Entra con usuario y contraseña.',
                    'falta config_microsoft.php o tiene datos de ejemplo');
}

// Seguridad: "state" evita que alguien inyecte un inicio de sesión ajeno; "nonce" ata el token a esta petición;
// PKCE (code_verifier) impide usar el código si alguien lo intercepta.
$state    = msAleatorio();
$nonce    = msAleatorio();
$verifier = msAleatorio(48);
$_SESSION['ms_oauth'] = [
    'state'       => $state,
    'nonce'       => $nonce,
    'verifier'    => $verifier,
    'redirectUri' => $config['redirectUri'],   // la misma dirección debe usarse al canjear el código
    'hora'        => time(),
];

$parametros = [
    'client_id'             => $config['clientId'],
    'response_type'         => 'code',
    'redirect_uri'          => $config['redirectUri'],
    'response_mode'         => 'query',
    'scope'                 => $config['scopes'],
    'state'                 => $state,
    'nonce'                 => $nonce,
    'code_challenge'        => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
    'code_challenge_method' => 'S256',
    // Pregunta con qué cuenta entrar: en computadoras compartidas no entra solo con la cuenta del anterior
    'prompt'                => 'select_account',
];
if (!empty($config['dominiosPermitidos'])) $parametros['domain_hint'] = $config['dominiosPermitidos'][0];

header('Location: https://login.microsoftonline.com/' . rawurlencode($config['tenantId']) . '/oauth2/v2.0/authorize?'
     . http_build_query($parametros, '', '&', PHP_QUERY_RFC3986));
exit;
