<?php
// index.php
// Entrada del sitio: quien abra la dirección principal va al inicio (o al login si no ha entrado).
require_once __DIR__ . '/includes/auth.php';
header('Location: ' . BASE_PATH . 'home/index.php');
exit;
