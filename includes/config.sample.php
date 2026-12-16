<?php
// includes/config.sample.php
// Cópialo como includes/config.php y pon los datos de tu servidor. config.php NO se sube a git.

return [
    // Base de datos
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'almacenatec',
    'DB_USER' => 'almacenatec_app',        // un usuario solo para el sistema, no root
    'DB_PASS' => 'ESCRIBE_AQUI_LA_CONTRASEÑA',

    // En el servidor: 'production' (los errores no se muestran en pantalla, solo se guardan en el log).
    // En tu computadora: 'development'.
    'APP_ENV'   => 'production',
    'APP_DEBUG' => false,
];
