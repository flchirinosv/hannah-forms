<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Aplicador de migraciones compartido por el instalador, el CLI y el
 * actualizador web.
 *
 * Antes había dos copias (una en `database/migrate.php` y otra en `Installer`)
 * y ya habían divergido en detalles. La regla es la misma en los tres sitios:
 * cada fichero devuelve un closure, se registra en `migrations` SOLO después de
 * ejecutarse con éxito, y no se envuelve en una transacción porque el DDL de
 * MariaDB hace commit implícito.
 *
 * No ejecuta `schema.sql` ni `seed.sql`: eso es exclusivo de una instalación
 * nueva. Una actualización solo aplica los ficheros pendientes de `migrations`.
 */
final class MigrationRunner
{
    private Database $db;
    private string $dir;

    public function __construct(Database $db, string $dir)
    {
        $this->db = $db;
        $this->dir = rtrim($dir, '/');
    }

    public function asegurarTabla(): void
    {
        $this->db->query(
            'CREATE TABLE IF NOT EXISTS migrations (
                id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name        VARCHAR(190) NOT NULL UNIQUE,
                applied_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB'
        );
    }

    /**
     * Nombres de los ficheros de migración, en orden.
     *
     * @return array<int, string>
     */
    public function ficheros(): array
    {
        return self::ficherosEn($this->dir);
    }

    /**
     * @return array<int, string>
     */
    public static function ficherosEn(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob(rtrim($dir, '/') . '/*.php') ?: [];
        sort($files);

        return array_map('basename', $files);
    }

    /**
     * Nombres registrados en la tabla `migrations`.
     *
     * @return array<int, string>
     */
    public function aplicadas(): array
    {
        $this->asegurarTabla();

        return array_map(
            static fn (array $row): string => (string) $row['name'],
            $this->db->fetchAll('SELECT name FROM migrations ORDER BY name')
        );
    }

    /**
     * @return array<int, string>
     */
    public function pendientes(): array
    {
        $aplicadas = array_fill_keys($this->aplicadas(), true);

        return array_values(array_filter(
            $this->ficheros(),
            static fn (string $name): bool => !isset($aplicadas[$name])
        ));
    }

    /**
     * Migraciones registradas que ya no existen en el código. Es una señal de
     * que se está desplegando código más antiguo que la base; el actualizador
     * debe bloquear en vez de intentar «arreglarlo» a ciegas.
     *
     * @return array<int, string>
     */
    public function desconocidas(): array
    {
        $ficheros = array_fill_keys($this->ficheros(), true);

        return array_values(array_filter(
            $this->aplicadas(),
            static fn (string $name): bool => !isset($ficheros[$name])
        ));
    }

    /**
     * Último fichero de migración del directorio, exista o no aplicado. Es la
     * versión de esquema objetivo del código desplegado.
     */
    public function objetivo(): ?string
    {
        return self::ultima($this->dir);
    }

    public static function ultima(string $dir): ?string
    {
        $files = self::ficherosEn($dir);

        return $files === [] ? null : (string) end($files);
    }

    /**
     * Aplica las pendientes. Devuelve cuántas se aplicaron.
     *
     * @param callable(string):void|null $alAplicar
     * @param callable(string):void|null $alSaltar
     * @throws \RuntimeException con el nombre de la migración que falló.
     */
    public function ejecutar(?callable $alAplicar = null, ?callable $alSaltar = null): int
    {
        $this->asegurarTabla();
        $aplicadas = array_fill_keys($this->aplicadas(), true);
        $total = 0;

        foreach ($this->ficheros() as $name) {
            if (isset($aplicadas[$name])) {
                if ($alSaltar !== null) {
                    $alSaltar($name);
                }
                continue;
            }

            $file = $this->dir . '/' . $name;
            $migration = require $file;
            if (!is_callable($migration)) {
                throw new \RuntimeException("La migración $name no devuelve un closure ejecutable.");
            }

            try {
                $migration($this->db);
                $this->db->execute('INSERT INTO migrations (name) VALUES (:name)', ['name' => $name]);
            } catch (\Throwable $e) {
                throw new \RuntimeException("Falló la migración $name: " . $e->getMessage(), 0, $e);
            }

            $aplicadas[$name] = true;
            $total++;

            if ($alAplicar !== null) {
                $alAplicar($name);
            }
        }

        return $total;
    }
}
