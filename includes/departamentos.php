<?php
// includes/departamentos.php
// Nombres de departamentos/áreas escritos a mano: "SISTEMAS", "sistemas ", "Depto. de Sistemas" o
// "Sistémas" son el mismo departamento. Aquí está la única regla para reconocerlos (deptoClave) y para
// guardarlos siempre con la misma escritura (deptoNormalizar).

/** Prefijos que no forman parte del nombre: "Departamento de Sistemas" → "Sistemas". */
const DEPTO_PREFIJOS = '/^(?:(?:el|la)\s+)?(?:departamento|depto|dpto|dep|area|coordinacion|oficina|jefatura)\.?\s+(?:de(?:l)?\s+(?:la\s+|los\s+|las\s+)?)?/u';

/**
 * Clave para comparar: sin mayúsculas, acentos, espacios de más, signos en los extremos ni prefijos
 * como "Departamento de". Dos textos con la misma clave son el mismo departamento.
 */
function deptoClave(?string $texto): string {
    $t = mb_strtolower(trim((string)$texto), 'UTF-8');
    $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u', 'ñ' => 'n']);
    $t = preg_replace('/[\s_]+/u', ' ', $t);
    $t = trim($t, " .,;:-/");
    $sinPrefijo = trim((string)preg_replace(DEPTO_PREFIJOS, '', $t), " .,;:-/");
    return $sinPrefijo !== '' ? $sinPrefijo : $t;
}

/** Departamentos ya conocidos (clave => escritura oficial): primero la tabla departamentos, luego los de los jefes. */
function deptosConocidos(PDO $pdo): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
    $fuentes = [
        "SELECT nombre FROM departamentos ORDER BY id",
        "SELECT departamento FROM usuarios WHERE rol LIKE 'jefe\\_%' AND departamento IS NOT NULL AND TRIM(departamento) <> '' ORDER BY id",
    ];
    foreach ($fuentes as $sql) {
        try {
            foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $nombre) {
                $clave = deptoClave($nombre);
                if ($clave !== '' && !isset($cache[$clave])) $cache[$clave] = deptoLimpiar($nombre);
            }
        } catch (Exception $e) {
            error_log('departamentos: ' . $e->getMessage());
        }
    }
    return $cache;
}

/** Quita espacios de más y, si todo venía en minúsculas, pone mayúscula inicial a cada palabra. */
function deptoLimpiar(?string $texto): string {
    $t = trim((string)preg_replace('/\s+/u', ' ', (string)$texto));
    if ($t !== '' && $t === mb_strtolower($t, 'UTF-8')) {
        $t = mb_convert_case($t, MB_CASE_TITLE, 'UTF-8');
        $t = preg_replace_callback('/\b(De|Del|La|Las|Los|Y|E)\b/u', fn($m) => mb_strtolower($m[1], 'UTF-8'), $t);
        $t = mb_strtoupper(mb_substr($t, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($t, 1, null, 'UTF-8');
    }
    return $t;
}

/**
 * Lo que se guarda: si el texto corresponde a un departamento conocido, se guarda con su escritura
 * oficial ("sistemas " → "Sistemas"); si es nuevo, solo se limpia.
 */
function deptoNormalizar(PDO $pdo, ?string $texto): string {
    $clave = deptoClave($texto);
    if ($clave === '') return '';
    return deptosConocidos($pdo)[$clave] ?? deptoLimpiar($texto);
}

/** ¿Los dos textos son el mismo departamento? */
function deptoIgual(?string $a, ?string $b): bool {
    $ca = deptoClave($a);
    return $ca !== '' && $ca === deptoClave($b);
}
