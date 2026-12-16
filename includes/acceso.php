<?php
// includes/acceso.php
// Reglas de acceso por ruta que comparten auth.php y db.php.
// Se comparan rutas del script real (sin parámetros de la URL), para que "?x=index.php" o
// "/pagina.php/otra.php" no sirvan para saltarse las listas de páginas permitidas.

/** Páginas y endpoints que puede abrir un jefe de departamento (todo lo demás se bloquea). */
const ACCESO_RUTAS_JEFE = [
    'jefe_departamento.php',
    'home/index.php',
    'usuarios/main_usuarios.php',
    'handlers/save_usuario.php',
    'includes/get_usuarios.php',
    'logout.php',
    'login.php',
    'callback.php',
    'microsoft_login.php',
];

/** Ruta del script que atiende la petición, relativa a la raíz del proyecto ('orden_compra/compras.php'). */
function accesoRutaScript(): ?string {
    $archivo = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    $raiz = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    if ($archivo === '' || $raiz === '' || stripos($archivo, $raiz . '/') !== 0) return null; // scripts fuera del proyecto (consola)
    return substr($archivo, strlen($raiz) + 1);
}

/**
 * ¿La ruta está en la lista? Una entrada con carpeta ('home/index.php') debe coincidir completa;
 * una sin carpeta ('compras.php') coincide por nombre de archivo, salvo 'index.php', que solo es el de la raíz.
 */
function accesoRutaEnLista(string $ruta, array $lista): bool {
    foreach ($lista as $entrada) {
        if (str_contains($entrada, '/')) {
            if (strcasecmp($ruta, $entrada) === 0) return true;
        } elseif ($entrada === 'index.php') {
            if (strcasecmp($ruta, 'index.php') === 0) return true;
        } elseif (strcasecmp(basename($ruta), $entrada) === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Los jefes de departamento solo ven su panel (de solo lectura) y la gestión de usuarios.
 * Se llama desde auth.php y también desde db.php, porque muchos endpoints de datos no cargan auth.php.
 */
function accesoVerificarJefe(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) return;
    if (!str_starts_with((string)($_SESSION['usuario_rol'] ?? ''), 'jefe_')) return;
    $ruta = accesoRutaScript();
    if ($ruta === null || accesoRutaEnLista($ruta, ACCESO_RUTAS_JEFE)) return;

    if (preg_match('#^(includes|handlers)/#', $ruta)) {
        while (ob_get_level()) ob_end_clean();
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Los jefes de departamento solo pueden consultar su panel.'], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ' . str_repeat('../', substr_count($ruta, '/')) . 'jefe_departamento.php');
    }
    exit;
}

/** Activo Fijo solo trabaja las compras de Partida 5000 y Licitación (requisiciones, órdenes y facturas). */
const TIPOS_COMPRA_ACTIVO_FIJO = ['partida_5000', 'licitacion'];

/** ¿El usuario actual puede crear/modificar una compra de este tipo? Los demás roles no se limitan aquí. */
function accesoTipoCompraPermitido(?string $tipoCompra): bool {
    if (($_SESSION['usuario_rol'] ?? '') !== 'activo_fijo') return true;
    return in_array($tipoCompra, TIPOS_COMPRA_ACTIVO_FIJO, true);
}

// ============================================================
// QUÉ PANTALLAS PUEDE ABRIR CADA ROL
// Una sola regla para auth.php (bloquea) y para includes/menu.php (muestra solo lo que se puede abrir).
// ============================================================

/** Compras y Finanzas: solo estas rutas (Compras además captura requisiciones). */
const ACCESO_RUTAS_COMPRAS_FINANZAS = [
    'requisiciones.php', 'get_requisiciones.php', 'get_requisicion_detalle.php', 'get_requisicion_by_folio.php',
    'compras.php', 'facturas_lista.php', 'get_facturas.php',
    'home/index.php', 'index.php', 'logout.php',
];
const ACCESO_RUTAS_SOLO_COMPRAS = ['capturar_requisicion.php', 'save_requisicion.php'];

/** Productos y vales (Activo Fijo y Almacén General no los usan). */
const ACCESO_RUTAS_PRODUCTOS = [
    'main_productos.php', 'capturarProd.php', 'vale_material.php', 'vale_herramienta.php', 'listar_vales.php',
    'productos/inventario.php', 'productos/piezas.php', 'movimiento_piezas.php',
    'devolver_herramienta.php', 'cambiar_estatus_vale.php', 'eliminar_vale.php',
];

/**
 * Activo Fijo: trabaja Almacén General (requisiciones, órdenes y facturas) solo de Partida 5000 y Licitación;
 * no captura requisiciones ni ve Productos ni el control de Compras.
 */
const ACCESO_PROHIBIDAS_ACTIVO_FIJO = [
    ...ACCESO_RUTAS_PRODUCTOS,
    'capturar_requisicion.php', 'save_requisicion.php',
    'orden_compra/compras.php', 'get_compras.php', 'sincronizar_compras.php',
];

/** Almacén General: sin Productos ni el control de Compras (eso lo llevan Compras y Finanzas). */
const ACCESO_PROHIBIDAS_ALMACEN_GENERAL = [
    ...ACCESO_RUTAS_PRODUCTOS,
    'orden_compra/compras.php', 'get_compras.php', 'sincronizar_compras.php',
];

/** Mantenimiento: solo Productos y vales. */
const ACCESO_RUTAS_MANTENIMIENTO = [
    'main_productos.php', 'capturarProd.php', 'vale_material.php', 'vale_herramienta.php', 'listar_vales.php',
    'productos/inventario.php', 'productos/piezas.php', 'movimiento_piezas.php',
    'devolver_herramienta.php', 'cambiar_estatus_vale.php',   // borrar vales es solo del admin
    'save_producto.php', 'save_vale_herramienta.php', 'save_vale.php',
    'home/index.php', 'index.php', 'logout.php',
];

/** ¿El rol puede abrir la ruta ('orden_compra/requisiciones.php')? */
function accesoRutaPermitida(string $rol, string $ruta): bool {
    if ($rol === 'usuario') return accesoRutaEnLista($ruta, ['espera_rol.php', 'logout.php']);
    if (str_starts_with($rol, 'jefe_')) return accesoRutaEnLista($ruta, ACCESO_RUTAS_JEFE);
    if ($rol === 'compras' || $rol === 'finanzas') {
        $lista = ACCESO_RUTAS_COMPRAS_FINANZAS;
        if ($rol === 'compras') $lista = array_merge($lista, ACCESO_RUTAS_SOLO_COMPRAS);
        return accesoRutaEnLista($ruta, $lista);
    }
    if ($rol === 'mantenimiento') return accesoRutaEnLista($ruta, ACCESO_RUTAS_MANTENIMIENTO);
    if ($rol === 'activo_fijo') return !accesoRutaContiene($ruta, ACCESO_PROHIBIDAS_ACTIVO_FIJO);
    if ($rol === 'almacen_general') return !accesoRutaContiene($ruta, ACCESO_PROHIBIDAS_ALMACEN_GENERAL);
    return true; // admin (y almacenista, que se limita desde el menú)
}

/** Para las listas de prohibidas: basta con que la ruta contenga la entrada (como se ha hecho siempre). */
function accesoRutaContiene(string $ruta, array $lista): bool {
    foreach ($lista as $entrada) {
        if (stripos($ruta, $entrada) !== false) return true;
    }
    return false;
}
