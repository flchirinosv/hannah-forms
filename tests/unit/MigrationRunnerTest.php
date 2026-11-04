<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Core\Env;
use App\Services\MigrationRunner;

/**
 * Runner compartido de migraciones. Usa el directorio temporal para no tocar
 * `database/migrations/`, pero la tabla `migrations` es la real: las filas de
 * prueba se borran siempre en `tearDown()`.
 */
class MigrationRunnerTest
{
    private ?Database $db = null;
    private string $dir;
    private string $tag;
    private string $tabla;
    private array $nombres = [];

    public function setUp(): void
    {
        $this->db = Database::getInstance([
            'host'     => (string) (Env::get('DB_HOST') ?? '127.0.0.1'),
            'port'     => (string) (Env::get('DB_PORT') ?? '3306'),
            'name'     => (string) (Env::get('DB_NAME') ?? ''),
            'user'     => (string) (Env::get('DB_USER') ?? ''),
            'password' => (string) (Env::get('DB_PASSWORD') ?? ''),
            'charset'  => (string) (Env::get('DB_CHARSET') ?? 'utf8mb4'),
        ]);
        $this->dir = sys_get_temp_dir() . '/vf_migrations_' . bin2hex(random_bytes(4));
        if (!mkdir($this->dir, 0700, true) && !is_dir($this->dir)) {
            throw new \RuntimeException('No se pudo crear el tmpdir de prueba');
        }

        $this->tag = bin2hex(random_bytes(4));
        $this->tabla = '_db_test_runner_' . $this->tag;
    }

    public function tearDown(): void
    {
        foreach (array_unique($this->nombres) as $nombre) {
            try {
                $this->db?->execute('DELETE FROM migrations WHERE name = :name', ['name' => $nombre]);
            } catch (\Throwable $e) {
                // La tabla puede no existir si el setUp falló.
            }
        }

        $this->db?->query('DROP TABLE IF EXISTS `' . $this->tabla . '`');

        foreach (glob($this->dir . '/*') ?: [] as $fichero) {
            @unlink($fichero);
        }
        @rmdir($this->dir);
    }

    public function testFicherosEnDevuelveSoloPhpYEnOrden(): void
    {
        file_put_contents($this->dir . '/0010_diez.php', '<?php return static function (): void {};');
        file_put_contents($this->dir . '/0002_dos.php', '<?php return static function (): void {};');
        file_put_contents($this->dir . '/nota.txt', 'no es una migración');

        $runner = new MigrationRunner($this->db, $this->dir);

        assertSame(['0002_dos.php', '0010_diez.php'], $runner->ficheros());
        assertSame('0010_diez.php', $runner->objetivo());
    }

    public function testAplicarUnaMigracionLaRegistraYEsIdempotente(): void
    {
        $nombre = '9000_runner_' . $this->tag . '.php';
        $this->nombres[] = $nombre;
        $this->escribirMigracion($nombre, 'CREATE TABLE IF NOT EXISTS `' . $this->tabla . '` (id INT)');

        $runner = new MigrationRunner($this->db, $this->dir);

        assertSame(1, $runner->ejecutar(), 'la primera pasada aplica una');
        assertNotNull($this->db->fetch('SELECT id FROM migrations WHERE name = :name', ['name' => $nombre]));
        assertSame(0, $runner->ejecutar(), 'la segunda pasada no repite');
    }

    public function testUnaMigracionQueFallaNoSeRegistra(): void
    {
        $nombre = '9001_runner_fail_' . $this->tag . '.php';
        $this->nombres[] = $nombre;
        file_put_contents(
            $this->dir . '/' . $nombre,
            '<?php return static function (): void { throw new \RuntimeException("fallo de prueba"); };'
        );

        $runner = new MigrationRunner($this->db, $this->dir);

        try {
            $runner->ejecutar();
            fail('se esperaba que la migración fallara');
        } catch (\RuntimeException $e) {
            assertTrue(str_contains($e->getMessage(), $nombre), 'el mensaje nombra la migración');
        }

        assertNull(
            $this->db->fetch('SELECT id FROM migrations WHERE name = :name', ['name' => $nombre]),
            'una migración fallida no queda registrada'
        );
    }

    public function testDesconocidasDetectaUnaMigracionAplicadaQueYaNoEstaEnElCodigo(): void
    {
        $nombre = '9002_runner_unknown_' . $this->tag . '.php';
        $this->nombres[] = $nombre;
        $this->escribirMigracion($nombre, 'CREATE TABLE IF NOT EXISTS `' . $this->tabla . '` (id INT)');

        $runner = new MigrationRunner($this->db, $this->dir);
        $runner->ejecutar();

        $otroDir = sys_get_temp_dir() . '/vf_migrations_vacio_' . $this->tag;
        mkdir($otroDir, 0700, true);
        $vacio = new MigrationRunner($this->db, $otroDir);

        assertTrue(in_array($nombre, $vacio->desconocidas(), true), 'la migración sin fichero es desconocida');

        @rmdir($otroDir);
    }

    public function testAsegurarTablaEsIdempotente(): void
    {
        $runner = new MigrationRunner($this->db, $this->dir);
        $runner->asegurarTabla();
        $runner->asegurarTabla();

        assertNotNull($this->db->fetch("SHOW TABLES LIKE 'migrations'"));
    }

    private function escribirMigracion(string $nombre, string $sql): void
    {
        $contenido = '<?php return static function (\App\Core\Database $db): void {'
            . ' $db->query(' . var_export($sql, true) . ');'
            . ' };';

        file_put_contents($this->dir . '/' . $nombre, $contenido);
    }
}
