<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Maintenance;
use App\Core\SecurityLog;
use App\Core\Version;

/**
 * Motor de la actualización web.
 *
 * No descarga código: eso lo hace el despliegue (git/SFTP). Lo que sí hace es
 * leer la versión del código (`VERSION`), compararla con la registrada en el
 * lock, aplicar las migraciones pendientes y dejar el lock al día.
 *
 * Reglas que no se pueden saltar:
 * - Solo se ejecuta desde `/update.php`, que exige el rol `admin` del sistema.
 * - Nunca corre `schema.sql` ni `seed.sql`: eso es de una instalación nueva.
 * - Si el código es más antiguo que la base o hay migraciones aplicadas que no
 *   existen en este código, se bloquea en vez de adivinar.
 * - El lock de versión solo se escribe DESPUÉS de que las migraciones terminen.
 */
final class Updater
{
    /** @var array<string, mixed> */
    private array $config;
    private string $raiz;
    private string $backupDir;

    /** @var string|null Ruta alternativa del lock de proceso, solo para tests. */
    private static ?string $lockPathForTesting = null;

    public function __construct(array $config, ?string $raiz = null, ?string $backupDir = null)
    {
        $this->config = $config;
        $this->raiz = rtrim($raiz ?? dirname(__DIR__, 2), '/');
        $this->backupDir = rtrim($backupDir ?? $this->raiz . '/storage/backups', '/');
    }

    /**
     * Estado completo de la instalación para la pantalla de actualización.
     *
     * @return array{
     *   instalado:bool, lock_valido:bool, legacy:bool,
     *   app_version_actual:string, app_version_instalada:string, app_pendiente:bool,
     *   esquema_objetivo:?string, esquema_instalado:string,
     *   migraciones_pendientes:array<int,string>, migraciones_desconocidas:array<int,string>,
     *   bloqueos:array<int,string>, puede_actualizar:bool, regularizar:bool,
     *   backup_disponible:bool, db_error:?string
     * }
     */
    public static function setLockPathForTesting(?string $path): void
    {
        self::$lockPathForTesting = $path;
    }

    public function estado(): array
    {
        $instalado = InstallGuard::estaInstalado();
        $lock = InstallGuard::leerLock();
        $lockValido = $lock !== [];

        $appActual = Version::currentIn($this->raiz);
        $appInstalada = trim((string) ($lock['app_version'] ?? ''));
        $esquemaInstalado = trim((string) ($lock['schema_version'] ?? ''));
        $legacy = $instalado && ($appInstalada === '' || $esquemaInstalado === '');

        $migracionesDir = $this->raiz . '/database/migrations';
        $ficheros = MigrationRunner::ficherosEn($migracionesDir);
        $objetivo = $ficheros === [] ? null : (string) end($ficheros);

        $bloqueos = [];
        $dbError = null;

        if (!$instalado) {
            $bloqueos[] = 'No hay una instalación marcada; usa el instalador.';
        }
        if ($instalado && !$lockValido) {
            $bloqueos[] = 'El marcador de instalación no se puede leer. Corrígelo antes de actualizar.';
        }
        if ($appActual === '0.0.0') {
            $bloqueos[] = 'El fichero `VERSION` falta o no tiene un formato válido.';
        }
        if ($appInstalada !== '' && !Version::isValid($appInstalada)) {
            $bloqueos[] = 'La versión registrada en el lock no es válida.';
        }
        if ($appInstalada !== '' && Version::isValid($appInstalada)
            && Version::compare($appActual, $appInstalada) < 0) {
            $bloqueos[] = 'El código desplegado (' . $appActual . ') es más antiguo que la '
                . 'versión instalada (' . $appInstalada . '). Despliega el código correcto.';
        }
        if ($objetivo === null) {
            $bloqueos[] = 'No hay migraciones en este código; no se puede verificar el esquema.';
        }
        if ($esquemaInstalado !== '' && !in_array($esquemaInstalado, $ficheros, true)) {
            $bloqueos[] = 'El esquema registrado (`' . $esquemaInstalado . '`) no existe en este código.';
        } elseif ($esquemaInstalado !== '' && $objetivo !== null) {
            $posInstalado = array_search($esquemaInstalado, $ficheros, true);
            $posObjetivo = array_search($objetivo, $ficheros, true);
            if ($posInstalado !== false && $posObjetivo !== false && $posInstalado > $posObjetivo) {
                $bloqueos[] = 'La base tiene un esquema más nuevo que este código. '
                    . 'Despliega la versión que corresponde.';
            }
        }

        $pendientes = [];
        $desconocidas = [];
        if ($instalado) {
            try {
                $db = Database::getInstance($this->config['database']);
                $runner = new MigrationRunner($db, $migracionesDir);
                $pendientes = $runner->pendientes();
                $desconocidas = $runner->desconocidas();
            } catch (\Throwable $e) {
                $dbError = $e->getMessage();
                $bloqueos[] = 'No se pudo consultar la base de datos: ' . $dbError;
            }
        }

        if ($desconocidas !== []) {
            $bloqueos[] = 'La base tiene migraciones que este código no conoce: '
                . implode(', ', $desconocidas) . '.';
        }

        $appPendiente = $appInstalada !== ''
            && Version::isValid($appInstalada)
            && Version::compare($appActual, $appInstalada) > 0;

        $regularizar = $lockValido && $legacy && $dbError === null
            && $desconocidas === [] && $pendientes === [] && $bloqueos === [];
        $hayCambios = $appPendiente || $pendientes !== [] || $regularizar;

        return [
            'instalado'                => $instalado,
            'lock_valido'              => $lockValido,
            'legacy'                   => $legacy,
            'app_version_actual'       => $appActual,
            'app_version_instalada'    => $appInstalada,
            'app_pendiente'            => $appPendiente,
            'esquema_objetivo'         => $objetivo,
            'esquema_instalado'        => $esquemaInstalado,
            'migraciones_pendientes'   => $pendientes,
            'migraciones_desconocidas' => $desconocidas,
            'bloqueos'                 => $bloqueos,
            'puede_actualizar'         => $bloqueos === [] && $hayCambios,
            'regularizar'              => $regularizar,
            'backup_disponible'        => DatabaseBackup::binary() !== null,
            'db_error'                 => $dbError,
        ];
    }

    /**
     * Aplica la actualización. Lanza si hay un bloqueo, si el backup falla o si
     * una migración falla; en los tres casos el lock de versión NO se toca.
     *
     * @return array{ok:bool,mensaje:string,aplicadas:int,backup:?array<string,mixed>,esquema:?string,app_version:string}
     */
    public function aplicar(bool $hacerBackup): array
    {
        @set_time_limit(0);

        $lock = $this->tomarLock();
        $mantenimientoActivo = false;

        // Un error fatal (no una excepción) no pasa por `finally`: sin este
        // hook, el mantenimiento se quedaría puesto hasta que caducara el TTL.
        register_shutdown_function(function () use (&$mantenimientoActivo, &$lock): void {
            if ($mantenimientoActivo) {
                Maintenance::desactivar();
            }
            if (is_resource($lock)) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        });

        try {
            $estado = $this->estado();
            if ($estado['bloqueos'] !== []) {
                throw new \RuntimeException(implode(' ', $estado['bloqueos']));
            }
            if (!$estado['puede_actualizar']) {
                throw new \RuntimeException('No hay ninguna actualización pendiente.');
            }

            Maintenance::activar(
                'Actualizando a la versión ' . $estado['app_version_actual'],
                Maintenance::TTL
            );
            $mantenimientoActivo = true;

            $backup = null;
            if ($hacerBackup) {
                $backup = (new DatabaseBackup($this->config['database'], $this->backupDir))->crear();
            }

            $db = Database::getInstance($this->config['database']);
            $runner = new MigrationRunner($db, $this->raiz . '/database/migrations');
            $aplicadas = $runner->ejecutar();
            $esquema = $runner->objetivo();

            if ($esquema === null) {
                throw new \RuntimeException('No hay una migración objetivo para registrar.');
            }

            InstallGuard::actualizarLock([
                'updated_at'     => gmdate('c'),
                'app_version'    => $estado['app_version_actual'],
                'schema_version' => $esquema,
                'php_version'    => PHP_VERSION,
            ]);

            SecurityLog::record(
                'instance.update',
                'app=' . $estado['app_version_actual']
                . ' esquema=' . $esquema
                . ' migraciones=' . $aplicadas
                . ($backup !== null ? ' backup=' . $backup['fichero'] : ' sin_backup')
            );

            return [
                'ok'          => true,
                'mensaje'     => $aplicadas === 0
                    ? 'Versión registrada correctamente.'
                    : 'Actualización completada. Se aplicaron ' . $aplicadas . ' migración(es).',
                'aplicadas'   => $aplicadas,
                'backup'      => $backup,
                'esquema'     => $esquema,
                'app_version' => $estado['app_version_actual'],
            ];
        } catch (\Throwable $e) {
            SecurityLog::record('instance.update_failed', $e->getMessage());
            throw $e;
        } finally {
            if ($mantenimientoActivo) {
                Maintenance::desactivar();
                $mantenimientoActivo = false;
            }
            $this->soltarLock($lock);
            $lock = null;
        }
    }

    /**
     * ¿Hay otro proceso de actualización en marcha? Se comprueba intentando el
     * mismo lock sin bloquear y soltándolo inmediatamente.
     */
    public function enCurso(): bool
    {
        $lock = $this->abrirLock();
        if ($lock === null) {
            return false;
        }

        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return true;
        }

        flock($lock, LOCK_UN);
        fclose($lock);

        return false;
    }

    private function tomarLock()
    {
        $lock = $this->abrirLock();
        if ($lock === null) {
            throw new \RuntimeException('No se pudo abrir el lock de actualización.');
        }

        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            throw new \RuntimeException('Ya hay una actualización en curso.');
        }

        return $lock;
    }

    /**
     * @return resource|null
     */
    private function abrirLock()
    {
        $path = self::$lockPathForTesting ?? $this->raiz . '/storage/update.lock';
        $dir = dirname($path);

        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return null;
        }

        $lock = @fopen($path, 'c+');
        if ($lock === false) {
            return null;
        }

        @chmod($path, 0600);

        return $lock;
    }

    /**
     * @param resource $lock
     */
    private function soltarLock($lock): void
    {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
