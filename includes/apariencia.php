<?php
// includes/apariencia.php
// Personalización visual (colores, tipos de letra y nombres de columnas), editable solo por el admin.
// Cada guardado es una versión nueva en configuracion_apariencia; la más reciente es la activa.

const APARIENCIA_COLORES = [
    'primario'        => ['#1B396A', 'Color principal', 'Menú lateral, encabezados de tablas, botones principales y títulos'],
    'primario_oscuro' => ['#12274A', 'Principal oscuro', 'Botones al pasar el cursor y degradados'],
    'dorado'          => ['#A57F2C', 'Dorado', 'Íconos de títulos y detalles'],
    'dorado_claro'    => ['#E6D194', 'Dorado claro', 'Líneas bajo los encabezados y resaltados'],
    'acento'          => ['#9B2247', 'Guinda', 'Botón Salir, alertas y botones de eliminar'],
    'fondo'           => ['#F4F6F9', 'Fondo', 'Fondo general de las páginas'],
    'texto'           => ['#161A1D', 'Texto', 'Color del texto principal'],
];

const APARIENCIA_FUENTES_DEFECTO = ['texto' => 'Inter', 'titulos' => 'Poppins'];

const APARIENCIA_FUENTES = [
    'Inter', 'Poppins', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Nunito', 'Source Sans 3',
    'Raleway', 'Work Sans', 'Rubik', 'Merriweather', 'Playfair Display', 'Arial', 'Georgia', 'Verdana',
];

/** Fuentes del sistema: no se descargan de Google Fonts. */
const APARIENCIA_FUENTES_SISTEMA = ['Arial', 'Georgia', 'Verdana'];

/** Carpetas cuyas páginas pueden tener tablas con columnas renombrables. */
const APARIENCIA_CARPETAS = ['', 'activo_fijo', 'orden_compra', 'productos', 'usuarios', 'home'];

function aparienciaPdo(): ?PDO {
    static $pdo = null, $intentado = false;
    if ($intentado) return $pdo;
    $intentado = true;
    try {
        $cargar = function () { require __DIR__ . '/db.php'; return $pdo ?? null; };
        $pdo = $cargar();
    } catch (Throwable $e) {
        error_log('apariencia: ' . $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}

/** Crea la tabla si no existe. Solo la llaman la pantalla y el handler del admin. */
function aparienciaAsegurarTabla(): void {
    $pdo = aparienciaPdo();
    if (!$pdo) throw new RuntimeException('Sin conexión a la base de datos.');
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS configuracion_apariencia (
            id INT AUTO_INCREMENT PRIMARY KEY,
            datos LONGTEXT NOT NULL,
            descripcion VARCHAR(255) NULL,
            usuario_id INT NULL,
            usuario_nombre VARCHAR(150) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function aparienciaDefecto(): array {
    return [
        'colores'  => array_map(fn($c) => $c[0], APARIENCIA_COLORES),
        'fuentes'  => APARIENCIA_FUENTES_DEFECTO,
        'columnas' => new stdClass(),
    ];
}

/** Valida y completa una configuración recibida. */
function aparienciaNormalizar($datos): array {
    $d = aparienciaDefecto();
    $datos = is_array($datos) ? $datos : [];
    foreach (APARIENCIA_COLORES as $k => $_) {
        $v = $datos['colores'][$k] ?? null;
        if (is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v)) $d['colores'][$k] = strtoupper($v);
    }
    foreach (APARIENCIA_FUENTES_DEFECTO as $k => $_) {
        $v = $datos['fuentes'][$k] ?? null;
        if (in_array($v, APARIENCIA_FUENTES, true)) $d['fuentes'][$k] = $v;
    }
    $columnas = [];
    foreach ((array)($datos['columnas'] ?? []) as $pagina => $mapa) {
        if (!is_string($pagina) || !preg_match('#^[a-z_]+(/[a-z_]+)?\.php$#i', $pagina) || !is_array($mapa)) continue;
        foreach ($mapa as $original => $nuevo) {
            $original = trim((string)$original);
            $nuevo = trim(mb_substr(strip_tags((string)$nuevo), 0, 60));
            if ($original !== '' && $nuevo !== '' && $nuevo !== $original) $columnas[$pagina][$original] = $nuevo;
        }
    }
    $d['columnas'] = $columnas ?: new stdClass();
    return $d;
}

/** Configuración activa (la versión más reciente). */
function aparienciaActual(): array {
    static $actual = null;
    if ($actual !== null) return $actual;
    $actual = aparienciaDefecto();
    $pdo = aparienciaPdo();
    if (!$pdo) return $actual;
    try {
        $json = $pdo->query("SELECT datos FROM configuracion_apariencia ORDER BY id DESC LIMIT 1")->fetchColumn();
        if ($json) $actual = aparienciaNormalizar(json_decode($json, true));
    } catch (Throwable $e) {
        error_log('apariencia: ' . $e->getMessage());
    }
    return $actual;
}

function aparienciaEsDefecto(array $d): bool {
    $def = aparienciaDefecto();
    return $d['colores'] == $def['colores'] && $d['fuentes'] == $def['fuentes'] && empty((array)$d['columnas']);
}

/** Ruta de la página actual relativa a la raíz del proyecto, p. ej. "orden_compra/compras.php". */
function aparienciaPaginaActual(): string {
    $self = $_SERVER['PHP_SELF'] ?? '';
    $base = defined('BASE_PATH') ? BASE_PATH : '/';
    return ltrim(str_starts_with($self, $base) ? substr($self, strlen($base)) : basename($self), '/');
}

/** Fragmento que se inyecta antes de </head>. */
function aparienciaFragmento(): string {
    $d = aparienciaActual();
    if (aparienciaEsDefecto($d) && !esAdminApariencia()) return '';

    $pagina = aparienciaPaginaActual();
    $config = [
        'colores'    => $d['colores'],
        'originales' => array_map(fn($c) => $c[0], APARIENCIA_COLORES),
        'fuentes'    => $d['fuentes'],
        'fuentesOriginales' => APARIENCIA_FUENTES_DEFECTO,
        'columnas'   => (object)(((array)$d['columnas'])[$pagina] ?? []),
        'admin'      => esAdminApariencia(),
        'base'       => defined('BASE_PATH') ? BASE_PATH : '/',
    ];
    $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    $html = '';
    $google = array_values(array_diff(array_unique(array_values($d['fuentes'])), APARIENCIA_FUENTES_SISTEMA, APARIENCIA_FUENTES_DEFECTO));
    if ($google) {
        $familias = implode('&', array_map(fn($f) => 'family=' . str_replace(' ', '+', $f) . ':wght@300;400;500;600;700;800', $google));
        $html .= '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . $familias . '&display=swap">' . "\n";
    }
    if (!aparienciaEsDefecto($d)) {
        // Evita ver un instante los colores originales antes de aplicar el tema
        $html .= '<style id="tema-ocultar">html{visibility:hidden}</style>' . "\n";
    }
    $html .= '<script>window.TEMA_APARIENCIA=' . $json . ';</script>' . "\n";
    $html .= '<script src="' . htmlspecialchars($config['base']) . 'js/tema.js?v=' . @filemtime(__DIR__ . '/../js/tema.js') . '"></script>' . "\n";
    return $html;
}

function esAdminApariencia(): bool {
    return ($_SESSION['usuario_rol'] ?? '') === 'admin';
}

/** Callback de ob_start: inyecta el tema en cualquier página HTML. */
function aparienciaInyectar(string $salida): string {
    $pos = stripos($salida, '</head>');
    if ($pos === false) return $salida;
    // Avisos con estilo en todas las páginas (reemplazan alert/confirm del navegador): js/avisos.js
    $archivoAvisos = dirname(__DIR__) . '/js/avisos.js';
    $avisos = defined('BASE_PATH') && is_file($archivoAvisos)
        ? '<script src="' . BASE_PATH . 'js/avisos.js?v=' . filemtime($archivoAvisos) . '"></script>' . "\n"
        : '';
    // Aviso que dejó un formulario al regresar (includes/formulario.php): mensaje + lo capturado
    if ($avisos !== '' && !empty($GLOBALS['AVISO_FORMULARIO'])) {
        $avisos = '<script>window.AVISO_FORMULARIO = '
            . json_encode($GLOBALS['AVISO_FORMULARIO'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR)
            . ";</script>\n" . $avisos;
        unset($GLOBALS['AVISO_FORMULARIO']);
    }
    try {
        $fragmento = aparienciaFragmento();
    } catch (Throwable $e) {
        error_log('apariencia: ' . $e->getMessage());
        $fragmento = '';
    }
    // Menú único (includes/menu.php): estilos y, en las pantallas con menú lateral, las pestañas del módulo
    if (array_key_exists('MENU_MODULO_ACTUAL', $GLOBALS) && function_exists('menuPestanas')) {
        $fragmento = menuEstilos() . "
" . $fragmento;
        if (preg_match('/<main\b[^>]*class="[^"]*\bcontent\b[^"]*"[^>]*>/i', $salida, $m, PREG_OFFSET_CAPTURE, $pos)) {
            try { $pestanas = menuPestanas(); } catch (Throwable $e) { $pestanas = ''; }
            if ($pestanas !== '') $salida = substr_replace($salida, "
" . $pestanas, $m[0][1] + strlen($m[0][0]), 0);
        }
        $salida = preg_replace_callback('#(<div class="topbar-breadcrumb">)(.*?)(</div>)#s', function ($b) {
            try { $migas = menuMigas($b[2]); } catch (Throwable $e) { $migas = null; }
            return $migas === null ? $b[0] : $b[1] . $migas . $b[3];
        }, $salida, 1);
    }
    return substr_replace($salida, $avisos . $fragmento, $pos, 0);
}

/** Lista las columnas (encabezados <th> de tablas) de cada página, leyendo los archivos. */
/**
 * Nombre que ve el admin para cada pantalla: [sección del menú, nombre, cómo llegar, (opcional) títulos de sus tablas en orden].
 * Las pantallas que no estén aquí se muestran en "Otras pantallas" con el título de la página.
 */
const APARIENCIA_PANTALLAS = [
    'activo_fijo/index.php'          => ['Activo Fijo', 'Activos y movimientos', 'Menú › Activo Fijo › Activos y movimientos'],
    'activo_fijo/inventario.php'     => ['Activo Fijo', 'Inventario de activos fijos', 'Menú › Activo Fijo › Inventario'],
    'activo_fijo/equipos.php'        => ['Activo Fijo', 'Equipos', 'Menú › Activo Fijo › Equipos'],
    'activo_fijo/historial_transferencias.php' => ['Activo Fijo', 'Transferencias', 'Menú › Activo Fijo › Transferencias'],
    'activo_fijo/main_activF.php'    => ['Activo Fijo', 'Historial de salidas', 'Menú › Activo Fijo › Historial de salidas'],
    'activo_fijo/generar_etiquetas.php' => ['Activo Fijo', 'Etiquetas generadas', 'Activo Fijo › Activos y movimientos › Etiquetas'],
    'orden_compra/requisiciones.php' => ['Almacén General', 'Requisiciones', 'Menú › Almacén General › Requisiciones'],
    'orden_compra/ordenes_compra.php' => ['Almacén General', 'Órdenes de compra', 'Menú › Almacén General › Órdenes de compra'],
    'orden_compra/facturas_lista.php' => ['Almacén General', 'Facturas', 'Menú › Almacén General › Facturas'],
    'orden_compra/factura.php'       => ['Almacén General', 'Orden de compra impresa', 'Órdenes de compra › Ver / imprimir'],
    'orden_compra/compras.php'       => ['Compras', 'Control de compras', 'Menú › Compras › Control de compras'],
    'productos/main_productos.php'   => ['Productos', 'Lista de productos', 'Menú › Productos › Productos'],
    'productos/inventario.php'       => ['Productos', 'Inventario y stock', 'Menú › Productos › Inventario y stock'],
    'productos/listar_vales.php'     => ['Productos', 'Vales de material y herramienta', 'Menú › Productos › Vales y préstamos',
                                         [0 => 'Artículos de cada vale', 1 => 'Artículos de cada vale', 2 => 'Reporte de vales (impresión)', 3 => 'Reporte de vales (impresión)']],
    'usuarios/main_usuarios.php'     => ['Usuarios', 'Usuarios del sistema', 'Menú › Usuarios'],
    'jefe_departamento.php'          => ['Jefes de departamento', 'Panel del jefe de departamento', 'Pantalla de inicio de los jefes'],
];

/** Lee el texto visible de un fragmento de HTML/PHP. */
function aparienciaTextoPlano(string $html): string {
    $html = preg_replace('/<\?(php|=).*?\?>/s', '', $html);
    $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $texto));
}

/**
 * Pantallas con tablas cuyos encabezados se pueden renombrar.
 * Devuelve [ruta => ['seccion','nombre','ruta_menu','tablas' => [['titulo','columnas' => [...]]]]].
 */
function aparienciaColumnasDisponibles(): array {
    $raiz = realpath(__DIR__ . '/..');
    $resultado = [];
    foreach (APARIENCIA_CARPETAS as $carpeta) {
        foreach (glob($raiz . '/' . ($carpeta === '' ? '' : $carpeta . '/') . '*.php') as $archivo) {
            if (basename($archivo) === 'apariencia.php') continue;
            $codigo = file_get_contents($archivo);
            if (!preg_match_all('#<thead[^>]*>(.*?)</thead>#is', $codigo, $theads, PREG_OFFSET_CAPTURE)) continue;

            $rutaPantalla = ltrim(($carpeta === '' ? '' : $carpeta . '/') . basename($archivo), '/');
            $tablas = [];
            $vistos = [];
            foreach ($theads[1] as $i => [$thead]) {
                if (str_contains($thead, '${')) continue; // tablas que arma JavaScript
                $columnas = [];
                preg_match_all('#<th\b[^>]*>(.*?)</th>#is', $thead, $ths);
                foreach ($ths[1] as $th) {
                    $texto = aparienciaTextoPlano($th);
                    // Un mismo encabezado se renombra en toda la pantalla: se muestra una sola vez.
                    if ($texto !== '' && !isset($vistos[$texto])) { $vistos[$texto] = true; $columnas[] = $texto; }
                }
                if (!$columnas) continue;

                // Título de la tabla: el último encabezado (h1-h6 o título de tarjeta/ventana) antes de ella.
                $pos = $theads[0][$i][1];
                $antes = substr($codigo, max(0, $pos - 5000), min($pos, 5000));
                $titulo = '';
                if (preg_match_all('#<(h[1-6]|div|span|p)\b[^>]*class="[^"]*(?:modal-title|titulo|card-title|section-title|header)[^"]*"[^>]*>(.*?)</\1>|<(h[1-6])\b[^>]*>(.*?)</\3>#is', $antes, $hs, PREG_SET_ORDER)) {
                    $u = end($hs);
                    $t = $u[2] !== '' ? $u[2] : ($u[4] ?? '');
                    $t = preg_split('#<(?:p|small|br|button|a|div)\b#i', $t)[0]; // sin subtítulos ni botones
                    $titulo = aparienciaTextoPlano($t);
                }
                if ($titulo === '' || mb_strlen($titulo) > 45 || str_contains($titulo, 'AlmacenaTec') || str_contains($titulo, '$')) {
                    $titulo = $tablas ? 'Otras columnas de esta pantalla' : 'Tabla principal';
                }
                $titulo = APARIENCIA_PANTALLAS[$rutaPantalla][3][$i] ?? $titulo;
                if ($titulo === 'Detalles') $titulo = 'Detalles (ventana que se abre al ver un registro)';
                // Tablas con el mismo título se juntan en un solo grupo.
                if (isset($tablas[$titulo])) array_push($tablas[$titulo]['columnas'], ...$columnas);
                else $tablas[$titulo] = ['titulo' => $titulo, 'columnas' => $columnas];
            }
            if (!$tablas) continue;
            $tablas = array_values($tablas);
            $ruta = $rutaPantalla;
            if (isset(APARIENCIA_PANTALLAS[$ruta])) {
                [$seccion, $nombre, $menu] = APARIENCIA_PANTALLAS[$ruta] + [3 => []];
            } else {
                $seccion = 'Otras pantallas';
                $nombre = preg_match('#<title>(.*?)</title>#is', $codigo, $t) ? trim(explode('—', aparienciaTextoPlano($t[1]))[0]) : '';
                if ($nombre === '') $nombre = ucfirst(str_replace('_', ' ', basename($archivo, '.php')));
                $menu = '';
            }
            $resultado[$ruta] = ['seccion' => $seccion, 'nombre' => $nombre, 'menu' => $menu, 'tablas' => $tablas];
        }
    }
    // Ordenadas por sección (en el orden del menú) y luego por nombre.
    $orden = ['Activo Fijo', 'Almacén General y Compras', 'Productos', 'Usuarios', 'Jefes de departamento', 'Otras pantallas'];
    uasort($resultado, fn($a, $b) => [array_search($a['seccion'], $orden), $a['nombre']] <=> [array_search($b['seccion'], $orden), $b['nombre']]);
    return $resultado;
}
