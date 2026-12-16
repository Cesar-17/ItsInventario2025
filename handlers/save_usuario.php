<?php
// handlers/save_usuario.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

/** Regresa a la lista de usuarios con un código de error que la pantalla traduce a un mensaje. */
function volverConError(string $codigo): void {
    header('Location: ' . BASE_PATH . 'usuarios/main_usuarios.php?error=' . urlencode($codigo));
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$rol_asignado = trim($_POST['rol'] ?? 'usuario');
$departamento = trim($_POST['departamento'] ?? '');
$rol_creador = $_SESSION['usuario_rol'] ?? 'usuario';
$creadorEsJefe = strpos($rol_creador, 'jefe_') === 0;

// ============================================================
// VALIDACIÓN ESTRICTA DE PERMISOS
// ============================================================
$roles_permitidos = [];
if ($rol_creador === 'admin') {
    $roles_permitidos = [
        'usuario', 'activo_fijo', 'almacen_general', 'mantenimiento',
        'finanzas', 'compras', 'jefe_sistemas', 'jefe_mantenimiento', 'jefe_finanzas', 'jefe_compras', 'jefe_rh', 'admin'
    ];
} elseif ($rol_creador === 'jefe_sistemas') {
    $roles_permitidos = ['activo_fijo', 'almacen_general', 'usuario'];
} elseif ($rol_creador === 'jefe_mantenimiento') {
    $roles_permitidos = ['mantenimiento', 'usuario'];
} elseif ($rol_creador === 'jefe_finanzas') {
    $roles_permitidos = ['finanzas', 'usuario'];
} elseif ($rol_creador === 'jefe_compras') {
    $roles_permitidos = ['compras', 'usuario'];
} elseif ($rol_creador === 'jefe_rh') {
    $roles_permitidos = ['usuario'];
} else {
    volverConError('sin_permiso');
}

if (!in_array($rol_asignado, $roles_permitidos, true)) volverConError('rol_no_permitido');

if ($nombre === '' || $username === '') volverConError('datos_incompletos');
if ($id === 0 && $password === '') volverConError('password_requerido');
if ($password !== '' && mb_strlen($password) < 4) volverConError('password_corto');
if (strpos($rol_asignado, 'jefe_') === 0 && $departamento === '') volverConError('departamento_requerido');

try {
    // Al editar: el usuario debe existir y, si quien edita es un jefe, debe ser una cuenta que él pueda
    // administrar (en espera o con uno de los roles que puede asignar). Antes un jefe podía editar a
    // cualquier usuario, incluido el administrador, con solo cambiar el id del formulario.
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $rolActualDestino = $stmt->fetchColumn();
        if ($rolActualDestino === false) volverConError('no_encontrado');

        if ($creadorEsJefe && !in_array($rolActualDestino, $roles_permitidos, true)) volverConError('sin_permiso');

        // No dejar el sistema sin administradores activos.
        if ($rolActualDestino === 'admin' && $rol_asignado !== 'admin') {
            $admins = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin' AND activo = 1")->fetchColumn();
            if ($admins <= 1) volverConError('ultimo_admin');
        }
    }

    // Verificar si el username ya existe
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = ? AND id != ?");
    $stmt->execute([$username, $id]);
    if ($stmt->fetch()) volverConError('username_duplicado');

    // Mismo departamento sin importar mayúsculas, acentos o espacios (includes/departamentos.php)
    $departamento = deptoNormalizar($pdo, $departamento);

    // Limpiar el departamento si el rol no es de jefe
    if (strpos($rol_asignado, 'jefe_') !== 0) {
        $departamento = '';
    }

    // Si el creador es un jefe, forzar el departamento a que sea el suyo
    if ($creadorEsJefe) {
        $departamento = $_SESSION['usuario_departamento'] ?? '';
    }

    if ($id > 0) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET nombre=?, username=?, password_hash=?, rol=?, departamento=? WHERE id=?");
            $stmt->execute([$nombre, $username, $hash, $rol_asignado, $departamento, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE usuarios SET nombre=?, username=?, rol=?, departamento=? WHERE id=?");
            $stmt->execute([$nombre, $username, $rol_asignado, $departamento, $id]);
        }
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, username, password_hash, rol, departamento, activo) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$nombre, $username, $hash, $rol_asignado, $departamento]);
    }

    header('Location: ' . BASE_PATH . 'usuarios/main_usuarios.php?ok=1');
    exit;

} catch (Exception $e) {
    error_log('Error al guardar usuario: ' . $e->getMessage());
    volverConError('guardar');
}
