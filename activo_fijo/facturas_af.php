<?php
// activo_fijo/facturas_af.php
// Activo Fijo ya trabaja en Almacén General › Facturas (orden_compra/facturas_lista.php), que le muestra solo
// lo de Partida 5000 y Licitación. includes/auth.php manda allá a quien abra esta dirección antigua.
require_once __DIR__ . '/../includes/auth.php';
header('Location: ' . BASE_PATH . 'orden_compra/facturas_lista.php');
exit;
