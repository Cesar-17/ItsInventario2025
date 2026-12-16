<?php
// includes/menu.php
// Menú único de la aplicación: el lateral de todas las pantallas, las pestañas de cada módulo y las
// tarjetas del Inicio salen de esta misma lista. Cada rol ve solo lo que puede abrir
// (accesoRutaPermitida en includes/acceso.php), así que el menú y los permisos nunca se contradicen.

/**
 * Módulos y sus pantallas. 'tambien' = pantallas internas que marcan esa opción como activa
 * (formularios, detalles), para que siempre se sepa en qué parte del sistema se está.
 */
const MENU_MODULOS = [
    'jefe' => [
        'titulo' => 'Mi Departamento', 'icono' => 'bi-building', 'color' => 'darkblue',
        'descripcion' => 'Consulta de lo que pidió tu departamento',
        'opciones' => [
            ['Mi departamento', 'bi-building', 'jefe_departamento.php'],
            ['Usuarios', 'bi-people', 'usuarios/main_usuarios.php'],
        ],
    ],
    'activo_fijo' => [
        'titulo' => 'Activo Fijo', 'icono' => 'bi-safe-fill', 'color' => 'darkblue',
        'descripcion' => 'Entradas, salidas, inventario y transferencias de activos',
        'opciones' => [
            ['Activos y movimientos', 'bi-safe', 'activo_fijo/index.php', ['activo_fijo/capturar.php', 'activo_fijo/generar_etiquetas.php']],
            ['Inventario', 'bi-clipboard-data', 'activo_fijo/inventario.php'],
            ['Equipos', 'bi-pc-display', 'activo_fijo/equipos.php'],
            ['Transferencias', 'bi-arrow-left-right', 'activo_fijo/historial_transferencias.php', ['activo_fijo/transferir.php']],
            ['Historial de salidas', 'bi-clipboard2-data', 'activo_fijo/main_activF.php'],
            ['Buscar activo', 'bi-search', 'activo_fijo/buscar_activo.php'],
        ],
    ],
    'almacen' => [
        'titulo' => 'Almacén General', 'icono' => 'bi-cart3', 'color' => 'blue',
        'descripcion' => 'Requisiciones, órdenes de compra y facturas',
        'opciones' => [
            ['Requisiciones', 'bi-file-earmark-text', 'orden_compra/requisiciones.php', ['orden_compra/capturar_requisicion.php']],
            ['Órdenes de compra', 'bi-cart-check', 'orden_compra/ordenes_compra.php', ['orden_compra/capturar_orden.php', 'orden_compra/factura.php']],
            ['Facturas', 'bi-receipt', 'orden_compra/facturas_lista.php', ['orden_compra/editar_factura.php']],
        ],
    ],
    'compras' => [
        'titulo' => 'Compras', 'icono' => 'bi-bag-check', 'color' => 'gold',
        'descripcion' => 'Entrega y pago de lo comprado',
        'opciones' => [
            ['Control de compras', 'bi-bag-check', 'orden_compra/compras.php', ['orden_compra/sincronizar_compras.php']],
        ],
    ],
    'productos' => [
        'titulo' => 'Productos', 'icono' => 'bi-box-seam', 'color' => 'green',
        'descripcion' => 'Productos, herramientas, inventario y vales',
        'opciones' => [
            ['Productos', 'bi-box-seam', 'productos/main_productos.php', ['productos/capturarProd.php', 'productos/piezas.php']],
            ['Inventario y stock', 'bi-boxes', 'productos/inventario.php'],
            ['Vales y préstamos', 'bi-receipt-cutoff', 'productos/listar_vales.php', ['productos/vale_material.php', 'productos/vale_herramienta.php']],
        ],
    ],
    'admin' => [
        'titulo' => 'Administración', 'icono' => 'bi-gear', 'color' => 'red',
        'descripcion' => 'Usuarios y apariencia del sistema',
        'opciones' => [
            ['Usuarios', 'bi-people', 'usuarios/main_usuarios.php'],
            ['Apariencia', 'bi-palette', 'usuarios/apariencia.php'],
        ],
    ],
];

/** Pantalla actual relativa a la raíz ('orden_compra/requisiciones.php'). */
function menuRutaActual(): string {
    return (string)(accesoRutaScript() ?? '');
}

/** Módulos y opciones que el usuario actual puede abrir. */
function menuDelUsuario(): array {
    $rol = (string)($_SESSION['usuario_rol'] ?? '');
    $esJefe = str_starts_with($rol, 'jefe_');
    $resultado = [];
    foreach (MENU_MODULOS as $clave => $modulo) {
        // Cada rol ve sus módulos: el jefe solo el suyo; el almacenista solo Productos
        if ($esJefe !== ($clave === 'jefe')) continue;
        if ($rol === 'almacenista' && $clave !== 'productos') continue;
        if ($clave === 'admin' && $rol !== 'admin') continue;
        if ($clave === 'productos' && function_exists('puedeVerProductos') && !puedeVerProductos()) continue;
        $opciones = array_values(array_filter($modulo['opciones'], fn($o) => accesoRutaPermitida($rol, $o[2])));
        if (!$opciones) continue;
        $resultado[$clave] = ['opciones' => $opciones] + $modulo;
    }
    return $resultado;
}

/** [clave del módulo, índice de la opción] de la pantalla actual, o [null, null]. */
function menuUbicacion(?array $menu = null): array {
    $ruta = menuRutaActual();
    foreach ($menu ?? menuDelUsuario() as $clave => $modulo) {
        foreach ($modulo['opciones'] as $i => $o) {
            if (strcasecmp($ruta, $o[2]) === 0 || in_array($ruta, $o[3] ?? [], true)) return [$clave, $i];
        }
    }
    return [null, null];
}

function menuEnlace(string $ruta): string {
    return htmlspecialchars(BASE_PATH . $ruta);
}

/** Menú lateral: Inicio + un bloque por módulo con sus pantallas. */
function menuLateral(): void {
    $menu = menuDelUsuario();
    [$modActual, $opActual] = menuUbicacion($menu);
    $GLOBALS['MENU_MODULO_ACTUAL'] = $modActual;
    $enInicio = menuRutaActual() === 'home/index.php';
    echo '<nav class="sidebar-nav menu-almacenatec">' . "\n";
    echo '  <a href="' . menuEnlace('home/index.php') . '" class="sidebar-link' . ($enInicio ? ' active' : '') . '"><i class="bi bi-house-door"></i> Inicio</a>' . "\n";
    foreach ($menu as $clave => $modulo) {
        echo '  <div class="nav-section"><i class="bi ' . $modulo['icono'] . '"></i> ' . htmlspecialchars($modulo['titulo']) . "</div>\n";
        foreach ($modulo['opciones'] as $i => $o) {
            $activo = ($clave === $modActual && $i === $opActual) ? ' active' : '';
            echo '  <a href="' . menuEnlace($o[2]) . '" class="sidebar-link' . $activo . '"><i class="bi ' . $o[1] . '"></i> ' . htmlspecialchars($o[0]) . "</a>\n";
        }
    }
    echo "</nav>\n";
}

/**
 * Pestañas del módulo en el que se está (Requisiciones | Órdenes de compra | Facturas …).
 * Las inserta includes/apariencia.php al inicio del contenido de cada pantalla que tenga el menú lateral.
 */
function menuPestanas(): string {
    $menu = menuDelUsuario();
    [$modActual, $opActual] = menuUbicacion($menu);
    if ($modActual === null || count($menu[$modActual]['opciones']) < 2) return '';
    $modulo = $menu[$modActual];
    $html = '<nav class="modulo-pestanas" aria-label="' . htmlspecialchars($modulo['titulo']) . '">'
          . '<span class="modulo-pestanas-titulo"><i class="bi ' . $modulo['icono'] . '"></i>' . htmlspecialchars($modulo['titulo']) . '</span>';
    foreach ($modulo['opciones'] as $i => $o) {
        $activa = $i === $opActual;
        $html .= '<a href="' . menuEnlace($o[2]) . '" class="modulo-pestana' . ($activa ? ' activa' : '') . '"' . ($activa ? ' aria-current="page"' : '')
               . '><i class="bi ' . $o[1] . '"></i>' . htmlspecialchars($o[0]) . '</a>';
    }
    $html .= '</nav>';
    // Activo Fijo trabaja Almacén General solo con sus tipos de compra: se le recuerda qué está viendo
    if ($modActual === 'almacen' && ($_SESSION['usuario_rol'] ?? '') === 'activo_fijo') {
        $html .= '<div class="modulo-nota"><i class="bi bi-funnel"></i><span>Como usuario de <strong>Activo Fijo</strong> aquí ves y trabajas solo las compras de <strong>Partida 5000</strong> y <strong>Licitación</strong>.</span></div>';
    }
    return $html;
}

/** Estilos del menú y las pestañas (se insertan una vez en el <head>). */
function menuEstilos(): string {
    return <<<'CSS'
<style id="menu-almacenatec-estilos">
.menu-almacenatec .nav-section{display:flex;align-items:center;gap:6px;margin-top:6px}
.menu-almacenatec .nav-section i{font-size:11px}
.menu-almacenatec .sidebar-link{padding:8px 12px;font-size:13px}
.menu-almacenatec .sidebar-link.active{padding-left:9px}
.modulo-pestanas{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0 0 16px;padding:6px;background:#fff;border:1px solid #E2E8F0;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.04)}
.modulo-pestanas-titulo{display:flex;align-items:center;gap:6px;font-family:'Poppins',sans-serif;font-weight:700;font-size:13px;color:#1B396A;padding:6px 10px 6px 8px;margin-right:4px;border-right:1px solid #E2E8F0}
.modulo-pestana{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:8px;font-size:13px;font-weight:500;color:#475569;text-decoration:none;transition:background .15s,color .15s}
.modulo-pestana:hover{background:#F1F5F9;color:#1B396A}
.modulo-pestana.activa{background:#1B396A;color:#fff;font-weight:600}
.modulo-nota{display:flex;align-items:center;gap:8px;margin:-8px 0 16px;padding:8px 12px;border-radius:8px;background:#EFF6FF;color:#1E3A8A;font-size:12.5px}
@media (max-width:640px){.modulo-pestanas-titulo{width:100%;border-right:0;border-bottom:1px solid #E2E8F0;margin:0 0 4px}.modulo-pestana{flex:1 1 auto;justify-content:center}}
@media print{.modulo-pestanas,.modulo-nota{display:none!important}}
</style>
CSS;
}

/**
 * Ruta de navegación de la barra superior: Inicio › Módulo › Pantalla (› detalle, en formularios).
 * Reemplaza la que trae cada pantalla para que todas digan lo mismo que el menú.
 */
function menuMigas(string $migasOriginales): ?string {
    $menu = menuDelUsuario();
    [$modActual, $opActual] = menuUbicacion($menu);
    if ($modActual === null) return null;
    $modulo = $menu[$modActual];
    $opcion = $modulo['opciones'][$opActual];
    $sep = ' &rsaquo; ';
    $html = '<a href="' . menuEnlace('home/index.php') . '">Inicio</a>' . $sep . htmlspecialchars($modulo['titulo']) . $sep;
    if (strcasecmp(menuRutaActual(), $opcion[2]) === 0) {
        return $html . htmlspecialchars($opcion[0]);
    }
    // Formulario o detalle dentro de una opción: se enlaza la opción y se conserva el último tramo original
    $partes = preg_split('/\s*(?:&rsaquo;|›)\s*/u', trim($migasOriginales));
    $ultimo = trim(strip_tags((string)end($partes)));
    $html .= '<a href="' . menuEnlace($opcion[2]) . '">' . htmlspecialchars($opcion[0]) . '</a>';
    return $html . ($ultimo !== '' && strcasecmp($ultimo, $opcion[0]) !== 0 ? $sep . htmlspecialchars($ultimo) : '');
}
