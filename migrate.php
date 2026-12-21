<?php
/**
 * Runner de migraciones SQL para Taller (adaptado del de Corona).
 *
 * Aplica, en orden, los archivos migrations/NNN_*.sql que aún no se han corrido
 * en ESTA base de datos, y lleva el registro en la tabla `_migraciones`.
 * Usa la misma conexión que la app (.env), así que local y producción se
 * manejan igual: cada entorno con su propia BD y su propio registro.
 *
 * USO (solo por terminal, nunca desde el navegador):
 *   php migrate.php                     Aplica las pendientes.
 *   php migrate.php --estado            Muestra cuáles están aplicadas y cuáles faltan, sin tocar nada.
 *   php migrate.php --stamp             Marca TODAS las pendientes como aplicadas, sin correrlas.
 *   php migrate.php --stamp-hasta=019   Marca como aplicadas solo hasta la 019 (incluida), sin correrlas.
 *
 * --stamp sirve para una BD que ya tiene esos cambios hechos a mano (p. ej. la
 * primera vez que se usa este runner en un servidor ya existente).
 *
 * Reglas:
 *  - Se detiene en el primer error (no aplica migraciones fuera de orden).
 *  - Ignora archivos que empiezan con "_" (p. ej. _diagnostico.sql).
 *  - Ignora "CREATE DATABASE" y "USE basedatos;" de los .sql viejos: siempre trabaja
 *    sobre la BD del .env (en producción no se llama "taller").
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_DIR', __DIR__);

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $file = BASE_DIR . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require $file;
});

use App\Core\Config;
use App\Core\Database;

Config::boot();

try {
    $pdo = Database::conn();
} catch (\Throwable $e) {
    fwrite(STDERR, "ERROR: " . $e->getMessage() . "\n");
    exit(1);
}

$bd = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
echo "Base de datos: {$bd}\n\n";

$pdo->exec("
    CREATE TABLE IF NOT EXISTS _migraciones (
        id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        archivo   VARCHAR(255) NOT NULL UNIQUE,
        aplicada  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$aplicadas = array_flip($pdo->query('SELECT archivo FROM _migraciones')->fetchAll(PDO::FETCH_COLUMN));

$archivos = array_values(array_filter(
    glob(BASE_DIR . '/migrations/*.sql') ?: [],
    static fn (string $f): bool => basename($f)[0] !== '_'
));
sort($archivos);

$pendientes = array_values(array_filter($archivos, static fn (string $f): bool => !isset($aplicadas[basename($f)])));

$args       = array_slice($argv ?? [], 1);
$estado     = in_array('--estado', $args, true);
$stampTodo  = in_array('--stamp', $args, true);
$stampHasta = null;
foreach ($args as $a) {
    if (str_starts_with($a, '--stamp-hasta=')) {
        $stampHasta = substr($a, strlen('--stamp-hasta='));
    }
}

// ── --estado ────────────────────────────────────────────────────────────────
if ($estado) {
    foreach ($archivos as $f) {
        $n = basename($f);
        echo (isset($aplicadas[$n]) ? '  [x] ' : '  [ ] ') . $n . "\n";
    }
    echo "\n" . count($pendientes) . " pendiente(s).\n";
    exit(0);
}

if ($pendientes === []) {
    echo "✓ No hay migraciones pendientes. La base de datos está al día.\n";
    exit(0);
}

// ── --stamp / --stamp-hasta ─────────────────────────────────────────────────
if ($stampTodo || $stampHasta !== null) {
    $aMarcar = $pendientes;
    if ($stampHasta !== null) {
        $tope = str_pad(preg_replace('/\D/', '', $stampHasta), 3, '0', STR_PAD_LEFT);
        $aMarcar = array_values(array_filter($pendientes, static fn (string $f): bool => substr(basename($f), 0, 3) <= $tope));
    }
    echo "Modo STAMP — se marcan como aplicadas SIN ejecutarlas:\n";
    $stmt = $pdo->prepare('INSERT IGNORE INTO _migraciones (archivo) VALUES (?)');
    foreach ($aMarcar as $f) {
        $stmt->execute([basename($f)]);
        echo "  ✓ " . basename($f) . "\n";
    }
    echo "\n" . count($aMarcar) . " marcada(s). Corre `php migrate.php` para aplicar las que sigan pendientes.\n";
    exit(0);
}

// ── Candado: BD existente que nunca ha usado este runner ───────────────────
// Si el registro está vacío pero la BD ya tiene las tablas de la app, correr
// todo desde la 001 re-aplicaría cambios viejos. Hay que "estampar" primero.
if ($aplicadas === []) {
    $yaTieneApp = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas'"
    )->fetchColumn() > 0;
    if ($yaTieneApp) {
        echo "ALTO: esta base de datos ya tiene las tablas de la app, pero `_migraciones` está vacío\n";
        echo "(es la primera vez que se usa el runner aquí). No se aplicó nada.\n\n";
        echo "1) Revisa qué tiene realmente:   mysql ... < migrations/_diagnostico.sql\n";
        echo "2) Marca como aplicadas las que ya estén (ej. hasta la 019):   php migrate.php --stamp-hasta=019\n";
        echo "3) Aplica el resto:   php migrate.php\n";
        exit(1);
    }
}

// ── Aplicar ─────────────────────────────────────────────────────────────────
/**
 * Divide un .sql en sentencias, respetando comillas y comentarios, para
 * ejecutarlas una por una (con varias sentencias en un solo exec(), PDO puede
 * no reportar el error de la segunda en adelante).
 */
function dividir_sql(string $sql): array
{
    $sentencias = [];
    $actual = '';
    $len = strlen($sql);
    $comilla = null;

    for ($i = 0; $i < $len; $i++) {
        $c = $sql[$i];
        $sig = $i + 1 < $len ? $sql[$i + 1] : '';

        if ($comilla !== null) {
            $actual .= $c;
            if ($c === '\\') { $actual .= $sig; $i++; continue; }
            if ($c === $comilla) {
                if ($sig === $comilla) { $actual .= $sig; $i++; continue; } // '' escapada
                $comilla = null;
            }
            continue;
        }
        if ($c === "'" || $c === '"' || $c === '`') { $comilla = $c; $actual .= $c; continue; }
        if (($c === '-' && $sig === '-') || $c === '#') {           // comentario de línea
            $fin = strpos($sql, "\n", $i);
            $i = $fin === false ? $len : $fin;
            $actual .= "\n";
            continue;
        }
        if ($c === '/' && $sig === '*') {                            // comentario de bloque
            $fin = strpos($sql, '*/', $i + 2);
            $i = $fin === false ? $len : $fin + 1;
            continue;
        }
        if ($c === ';') {
            if (trim($actual) !== '') $sentencias[] = trim($actual);
            $actual = '';
            continue;
        }
        $actual .= $c;
    }
    if (trim($actual) !== '') $sentencias[] = trim($actual);

    // Los .sql viejos traen "CREATE DATABASE taller" + "USE taller;": se ignoran para usar
    // siempre la BD del .env (que ya debe existir; en el hosting se llama distinto).
    return array_values(array_filter($sentencias, static fn (string $s): bool =>
        !preg_match('/^USE\s+\S+$/i', $s) && !preg_match('/^CREATE\s+DATABASE\b/i', $s)
    ));
}

$ok = 0;
foreach ($pendientes as $f) {
    $nombre = basename($f);
    echo "  → {$nombre} ... ";
    try {
        foreach (dividir_sql((string) file_get_contents($f)) as $sentencia) {
            $pdo->exec($sentencia);
        }
        $pdo->prepare('INSERT INTO _migraciones (archivo) VALUES (?)')->execute([$nombre]);
        echo "OK\n";
        $ok++;
    } catch (\PDOException $e) {
        echo "ERROR\n     " . $e->getMessage() . "\n\n";
        echo "Aplicadas: {$ok}. Se detuvo en {$nombre}: corrígela y vuelve a correr `php migrate.php`.\n";
        exit(1);
    }
}

echo "\n✓ Listo. {$ok} migración(es) aplicada(s).\n";
exit(0);
