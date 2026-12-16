<?php
// includes/auth.php
// Errores visibles solo en desarrollo y cookie de sesión segura (includes/app.php, según includes/config.php)
require_once __DIR__ . '/app.php';
appIniciarSesion();

// ============================================================
// DETECCIÓN AUTOMÁTICA DE RUTA BASE (Local, IP Móvil o Internet)
// ============================================================
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');

if ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
    $subPath = trim(substr($projectRoot, strlen($docRoot)), '/');
    define('BASE_PATH', $subPath === '' ? '/' : '/' . $subPath . '/');
} else {
    define('BASE_PATH', '/');
}

require_once __DIR__ . '/acceso.php';
require_once __DIR__ . '/departamentos.php';
require_once __DIR__ . '/formulario.php';
require_once __DIR__ . '/menu.php';

// Apariencia personalizada por el admin: se inyecta en cada página HTML antes de </head>
require_once __DIR__ . '/apariencia.php';
if (!defined('APARIENCIA_BUFFER')) {
    define('APARIENCIA_BUFFER', true);
    ob_start('aparienciaInyectar');
}

$pagina_actual = basename($_SERVER['PHP_SELF']);

// IMPORTANTE: Si NO hay sesión, pero estamos en el login, 
// dejamos que cargue el login en lugar de crear un bucle infinito.
if (!isset($_SESSION['usuario_id'])) {
    if ($pagina_actual !== 'login.php') {
        header('Location: ' . BASE_PATH . 'login.php');
        exit;
    }
    return; // Detiene la ejecución de los permisos aquí para que el formulario de login pueda renderizarse
}

// La sesión se actualiza con la base de datos en cada petición: si el admin cambia el rol o el
// departamento de alguien, o desactiva/elimina su cuenta, el cambio aplica de inmediato y no hasta que cierre sesión.
require_once __DIR__ . '/db.php';
$stmtSesion = $pdo->prepare('SELECT nombre, rol, departamento, activo FROM usuarios WHERE id = ?');
$stmtSesion->execute([$_SESSION['usuario_id']]);
$usuarioSesion = $stmtSesion->fetch(PDO::FETCH_ASSOC);
if (!$usuarioSesion || !$usuarioSesion['activo']) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_PATH . 'login.php');
    exit;
}
$_SESSION['usuario_nombre']       = $usuarioSesion['nombre'];
$_SESSION['usuario_rol']          = $usuarioSesion['rol'];
$_SESSION['usuario_departamento'] = $usuarioSesion['departamento'];
unset($stmtSesion, $usuarioSesion);

// Aviso pendiente de un formulario (error o éxito) para mostrarlo en esta pantalla
formTomarAviso();

$rol = $_SESSION['usuario_rol'] ?? 'usuario';

// ============================================================
// FUNCIONES DE PERMISOS
// ============================================================

function puedeVerActivoFijo() {
    global $rol;
    if (strpos($rol, 'jefe_') === 0) return false;
    return !in_array($rol, ['finanzas', 'compras']);
}

function puedeVerAlmacenGeneral() {
    global $rol;
    if (strpos($rol, 'jefe_') === 0) return false;
    return in_array($rol, ['admin', 'almacen_general']);
}

function puedeVerProductos() {
    global $rol;
    if (strpos($rol, 'jefe_') === 0) return false;
    return !in_array($rol, ['activo_fijo', 'almacen_general', 'finanzas', 'compras']);
}

function puedeVerCompras() {
    global $rol;
    if (strpos($rol, 'jefe_') === 0) return false;
    return in_array($rol, ['admin', 'compras', 'finanzas', 'almacen_general', 'activo_fijo']);
}

function puedeVerFacturas() {
    global $rol;
    if (strpos($rol, 'jefe_') === 0) return false;
    return in_array($rol, ['admin', 'activo_fijo', 'almacen_general']);
}

function puedeCrearRequisicion() {
    global $rol;
    return in_array($rol, ['admin', 'compras']);
}

function puedeGenerarOrden() {
    global $rol;
    return in_array($rol, ['admin', 'almacen_general', 'activo_fijo']);
}

function puedeModificarCompras() {
    global $rol;
    if (strpos($rol, 'jefe_') === 0) return false;
    return in_array($rol, ['admin', 'compras']);
}

function esAdmin() {
    global $rol;
    return ($rol === 'admin');
}

function esJefeDepartamento() {
    global $rol;
    return strpos($rol, 'jefe_') === 0;
}

// ============================================================
// VALIDACIÓN DE ACCESO POR RUTA
// ============================================================
// Ruta real del script (sin parámetros de la URL): evita que "?x=index.php" abra páginas no permitidas.
$rutaActual = accesoRutaScript() ?? ltrim(substr($_SERVER['PHP_SELF'] ?? '', strlen(BASE_PATH)), '/');
$pagina_actual = basename($_SERVER['PHP_SELF']);

// 1. BLOQUEO PARA USUARIOS SIN ROL ASIGNADO
if ($rol === 'usuario') {
    if ($pagina_actual !== 'espera_rol.php' && $pagina_actual !== 'logout.php') {
        header('Location: ' . BASE_PATH . 'espera_rol.php');
        exit;
    }
    // Si ya está en la página de espera, dejarlo pasar
    return; 
}

// 2. JEFE DE DEPARTAMENTO: solo su panel de consulta y la gestión de usuarios (ver includes/acceso.php)
accesoVerificarJefe();

// 3. LOS DEMÁS ROLES: las reglas están en includes/acceso.php (accesoRutaPermitida), las mismas que usa el menú.
//    Compras/Finanzas: requisiciones, facturas y control de compras (Compras además captura requisiciones).
//    Activo Fijo: Activo Fijo + Almacén General de Partida 5000 y Licitación (sin Productos ni control de Compras).
//    Almacén General: todo menos Productos.  Mantenimiento: solo Productos y vales.

// Activo Fijo ya usa las mismas pantallas de Almacén General; las antiguas "_af" llevan a ellas.
$pantallasReemplazadas = [
    'activo_fijo/requisiciones_af.php' => 'orden_compra/requisiciones.php',
    'activo_fijo/facturas_af.php'      => 'orden_compra/facturas_lista.php',
];
if (isset($pantallasReemplazadas[$rutaActual])) {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . BASE_PATH . $pantallasReemplazadas[$rutaActual] . ($query !== '' ? '?' . $query : ''));
    exit;
}
if (!accesoRutaPermitida($rol, $rutaActual)) {
    header('Location: ' . BASE_PATH . 'home/index.php?error=acceso_denegado');
    exit;
}
