<?php

declare(strict_types=1);

/**
 * Migrate — Aplicador de migraciones de base de datos de VanillaForms.
 *
 * Resuelve la "nota de despliegue": permite aplicar cambios de schema
 * incrementales a una base existente SIN perder datos. Sustituye a
 * re-ejecutar database/schema.sql (que está pensado para instalaciones
 * nuevas desde cero).
 *
 * Uso:
 *   php database/migrate.php            # aplica las migraciones pendientes
 *   php database/migrate.php --status   # muestra aplicadas/pendientes
 *
 * Convenciones:
 *   - Las migraciones viven en database/migrations/0001_nombre.php, 0002_...
 *   - Cada archivo devuelve un closure que recibe la instancia de Database.
 *   - El estado se registra en la tabla `migrations` SOLO tras éxito.
 *   - NO se envuelve en transacción: el DDL de MariaDB hace commit implícito.
 */

require_once __DIR__ . '/../config/autoload.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;
use App\Core\Version;
use App\Services\InstallGuard;
use App\Services\MigrationRunner;

// Cargar variables de entorno desde .env antes de leer config
Env::load(dirname(__DIR__) . '/.env');

$config = Config::all();

try {
    $db = Database::getInstance($config['database']);
} catch (Throwable $e) {
    fwrite(STDERR, 'Error de conexión: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$migrationsDir = __DIR__ . '/migrations';
$runner = new MigrationRunner($db, $migrationsDir);
$runner->asegurarTabla();

$files = $runner->ficheros();
if ($files === []) {
    fwrite(STDERR, 'No se encontraron migraciones en ' . $migrationsDir . PHP_EOL);
    exit(1);
}

$args = $_SERVER['argv'] ?? [];
$statusOnly = in_array('--status', $args, true);

if ($statusOnly) {
    $aplicadas = array_fill_keys($runner->aplicadas(), true);
    echo "=== Estado de migraciones ===\n";
    foreach ($files as $name) {
        $state = isset($aplicadas[$name]) ? 'APLICADA' : 'PENDIENTE';
        echo sprintf("  [%s] %s\n", str_pad($state, 9), $name);
    }
    exit(0);
}

// Nota: NO se envuelve en transacción. Las migraciones de este proyecto usan
// DDL (CREATE TABLE/INDEX) y en MariaDB/MySQL el DDL provoca commit implícito,
// de modo que una transacción envolvente se cerraría sola (daría falsos
// errores). Cada migración debe ser idempotente y lo más atómica posible; el
// registro en `migrations` se hace SOLO tras éxito.
try {
    $pending = $runner->ejecutar(
        static function (string $name): void {
            echo "  [APLICADA] $name\n";
        },
        static function (string $name): void {
            echo "  [OK] $name (ya aplicada)\n";
        }
    );
} catch (Throwable $e) {
    fwrite(STDERR, '  [ERROR] ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo $pending === 0
    ? "\nBase de datos actualizada (0 migraciones pendientes).\n"
    : "\nAplicadas $pending migración(es) pendiente(s).\n";

// Una instalación hecha por terminal (schema.sql + seed.sql + create-admin.php)
// no pasó por el asistente y, por tanto, no tiene `storage/installed.lock`.
// Sin ese marcador `/update.php` redirige a `/install.php`, que ahora se niega
// a tocar una base con tablas: el operador queda en un callejón sin salida.
// Este comando ya tiene la base migrada y un admin delante, así que es el sitio
// natural para regularizarla. No reescribe un marcador existente.
if (!InstallGuard::estaInstalado()) {
    $admin = null;
    $aplicadas = [];
    try {
        $admin = $db->fetch(
            'SELECT u.email
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE r.name = :rol AND u.is_active = 1
             ORDER BY u.id
             LIMIT 1',
            ['rol' => 'admin']
        );
        $aplicadas = $runner->aplicadas();
    } catch (Throwable $e) {
        // Una base a medio instalar no se marca; el mensaje de abajo lo explica.
    }

    $esquema = $aplicadas === [] ? null : (string) end($aplicadas);
    if ($admin !== null && $esquema !== null) {
        try {
            InstallGuard::marcarInstalado(
                (string) $admin['email'],
                Version::current(),
                $esquema
            );
            echo "Marcador de instalación creado para {$admin['email']} (esquema $esquema).\n";
        } catch (Throwable $e) {
            fwrite(STDERR, 'No se pudo crear el marcador de instalación: ' . $e->getMessage() . PHP_EOL);
        }
    } elseif ($admin === null) {
        echo "No se creó el marcador: todavía no hay un administrador activo. "
            . "Ejecuta scripts/create-admin.php y vuelve a lanzar este comando.\n";
    }
}
