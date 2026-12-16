<?php
// instalacion/crear_admin.php
// Crea (o restablece) un usuario ADMINISTRADOR. Solo se ejecuta desde la terminal del servidor:
//
//     php instalacion/crear_admin.php
//
// Pregunta el usuario, el nombre y la contraseña. Usa la base de datos de includes/config.php.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/db.php';

function preguntar(string $texto, string $porDefecto = ''): string {
    echo $texto . ($porDefecto !== '' ? " [$porDefecto]" : '') . ': ';
    $r = trim((string)fgets(STDIN));
    return $r !== '' ? $r : $porDefecto;
}

echo "\n=== Crear administrador de AlmacenaTec ===\n\n";
$usuario = preguntar('Usuario para entrar', 'admin');
$nombre  = preguntar('Nombre que se mostrará', 'Administrador');
$pass    = preguntar('Contraseña (mínimo 8 caracteres)');
if (strlen($pass) < 8) exit("\n✗ La contraseña debe tener al menos 8 caracteres. No se hizo ningún cambio.\n");
if (preguntar('Repite la contraseña') !== $pass) exit("\n✗ Las contraseñas no coinciden. No se hizo ningún cambio.\n");

$hash = password_hash($pass, PASSWORD_DEFAULT);
$st = $pdo->prepare('SELECT id FROM usuarios WHERE username = ?');
$st->execute([$usuario]);
$id = $st->fetchColumn();

if ($id) {
    $pdo->prepare("UPDATE usuarios SET password_hash = ?, nombre = ?, rol = 'admin', activo = 1 WHERE id = ?")->execute([$hash, $nombre, $id]);
    echo "\n✓ El usuario «{$usuario}» ya existía: ahora es administrador y tiene la contraseña nueva.\n";
} else {
    $pdo->prepare("INSERT INTO usuarios (username, password_hash, nombre, rol, activo) VALUES (?, ?, ?, 'admin', 1)")->execute([$usuario, $hash, $nombre]);
    echo "\n✓ Administrador «{$usuario}» creado. Ya puedes entrar al sistema con él.\n";
}
