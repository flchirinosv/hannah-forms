<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Role;
use App\Models\User;
use PDO;
use PDOException;

/**
 * Instalador web (AG11): crea la base, aplica el esquema, siembra los roles y
 * crea el primer administrador, para poder arrancar una instancia nueva sin
 * SSH (hoy exige `mysql < schema.sql`, `mysql < seed.sql`, copiar el `.env`,
 * generar la `APP_KEY` y `php scripts/create-admin.php`).
 *
 * Por qué NO vive dentro del arranque normal de la app: `config/bootstrap.php`
 * conecta la BD y **mata el proceso** si falla. En una instalación nueva la
 * base no existe, así que ninguna ruta de `config/routes.php` llegaría a
 * ejecutarse. Por eso el instalador es un entrypoint propio (`public/install.php`)
 * que no carga el bootstrap, y esta clase es su motor: todo lo que toca la BD
 * lo hace con su **propia** conexión PDO.
 *
 * Reglas de seguridad:
 * - El nombre de la base se valida con una regex estricta antes de concatenarlo
 *   (no admite marcadores en un `CREATE DATABASE`).
 * - `schema.sql`/`seed.sql` llevan `USE vanilla_forms;` embebido; se reemplaza
 *   por la base elegida antes de ejecutarlos.
 * - `PDO::exec()` sí acepta multi-sentencia; `query()` (con `prepare`) no.
 */
final class Installer
{
    /** @var array{host:string,port:string,name:string,user:string,password:string,charset:string} */
    private array $db;

    public function __construct(array $db)
    {
        $this->db = [
            'host'     => (string) ($db['host'] ?? ''),
            'port'     => (string) ($db['port'] ?? '3306'),
            'name'     => (string) ($db['name'] ?? ''),
            'user'     => (string) ($db['user'] ?? ''),
            'password' => (string) ($db['password'] ?? ''),
            'charset'  => (string) ($db['charset'] ?? 'utf8mb4'),
        ];
    }

    /**
     * ¿El nombre de base es válido para concatenar en `CREATE DATABASE`?
     */
    public static function nombreValido(string $name): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_]+$/', $name);
    }

    /**
     * Conecta SIN `dbname` (para poder crear la base si no existe) y la crea.
     * Si la base ya existe, no falla.
     *
     * @throws \RuntimeException con el mensaje REAL de MySQL (no el genérico de
     *                           `Database`, que oculta el detalle en el log).
     */
    public function crearBase(): void
    {
        if (!self::nombreValido($this->db['name'])) {
            throw new \RuntimeException('El nombre de la base solo admite letras, números y guion bajo.');
        }

        $pdo = $this->conectarSinBase();

        $nombre = '`' . $this->db['name'] . '`';
        try {
            $pdo->exec(
                'CREATE DATABASE IF NOT EXISTS ' . $nombre
                . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );
        } catch (PDOException $e) {
            throw new \RuntimeException($this->errorCreacionBase($e));
        }
    }

    /**
     * Se niega a seguir si la base elegida ya tiene tablas. `schema.sql` no es
     * idempotente (usa `CREATE INDEX` plano), así que el instalador solo sirve
     * para una base vacía; sobre una instalación viva el camino es el
     * actualizador o `database/migrate.php`, nunca volver a aplicar el esquema.
     *
     * @throws \RuntimeException si hay alguna tabla.
     */
    public function comprobarBaseVacia(): void
    {
        $pdo = $this->conectarConBase();

        $total = (int) $pdo->query(
            'SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()'
        )->fetchColumn();

        if ($total === 0) {
            return;
        }

        $tablas = $pdo->query(
            'SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
             ORDER BY TABLE_NAME
             LIMIT 3'
        )->fetchAll(PDO::FETCH_COLUMN);

        $muestra = implode(', ', array_map(
            static fn (string $tabla): string => '`' . $tabla . '`',
            $tablas
        ));
        if ($total > count($tablas)) {
            $muestra .= '…';
        }

        throw new \RuntimeException(
            'La base de datos `' . $this->db['name'] . '` ya contiene ' . $total
            . ' tabla(s) (' . $muestra . '). El instalador solo puede trabajar '
            . 'sobre una base vacía: para actualizar una instalación existente '
            . 'usa /update.php o `php database/migrate.php`, y no vuelvas a '
            . 'ejecutar database/schema.sql. Si es un intento de instalación a '
            . 'medias, revisa su contenido antes de continuar.'
        );
    }

    /**
     * Comprueba que se puede conectar con la base ya creada.
     */
    public function probarConexionConBase(): void
    {
        $this->conectarConBase();
    }

    /**
     * Aplica `schema.sql` y `seed.sql` (reemplazando su `USE vanilla_forms;`) y
     * las migraciones pendientes.
     *
     * **No es idempotente a propósito**: `schema.sql` usa `CREATE INDEX` plano
     * (y `CREATE TABLE IF NOT EXISTS`), así que está pensado para una base
     * VACÍA. Volver a correrlo sobre una instalada revienta con 1061
     * «Duplicate key name» —el mismo aviso que AGENTS.md da para no re-ejecutar
     * `schema.sql` sobre una base con datos—. Las migraciones SÍ son
     * idempotentes (se saltan las ya aplicadas).
     */
    public function aplicarEsquema(string $raiz): void
    {
        $pdo = $this->conectarConBase();

        $schema = $this->sqlSinUseDesde($raiz . '/database/schema.sql');
        $pdo->exec($schema);

        $seed = $this->sqlSinUseDesde($raiz . '/database/seed.sql');
        $pdo->exec($seed);

        $this->aplicarMigraciones($raiz . '/database/migrations');
    }

    /**
     * Crea el primer administrador. Valida con `AuthController::validateNewUser`
     * (la fuente compartida entre registro público, alta por panel e instalador)
     * y resuelve el rol `admin` **por nombre**, nunca por id fijo.
     *
     * @return int id del usuario creado.
     * @throws \RuntimeException si la validación falla o el email ya existe.
     */
    public function crearAdmin(string $nombre, string $email, string $password, string $passwordConfirm): int
    {
        $invalid = \App\Controllers\AuthController::validateNewUser($nombre, $email, $password, $passwordConfirm);
        if ($invalid !== null) {
            throw new \RuntimeException($invalid);
        }

        // Tras `aplicarEsquema()`, el singleton `Database` puede apuntar a la
        // base recién creada: los modelos lo necesitan.
        Database::getInstance($this->config());

        if (User::findByEmail($email) !== null) {
            throw new \RuntimeException('Ya hay una cuenta con ese email.');
        }

        $rolAdmin = Role::findByName('admin');
        if ($rolAdmin === null) {
            throw new \RuntimeException('No se encontró el rol `admin` tras aplicar el esquema.');
        }

        $id = User::create($nombre, $email, $password, (int) $rolAdmin['id']);
        if ($id === null) {
            throw new \RuntimeException('No se pudo crear el administrador.');
        }

        return $id;
    }

    /**
     * @return array{host:string,port:string,name:string,user:string,password:string,charset:string}
     */
    public function config(): array
    {
        return $this->db;
    }

    /**
     * Nombre del último fichero de migración del repositorio. Es la versión de
     * esquema que queda registrada en el lock tras una instalación correcta.
     * El llamador debe usarlo **después** de que `aplicarEsquema()` haya
     * terminado sin error.
     */
    public static function versionEsquema(string $raiz): ?string
    {
        return MigrationRunner::ultima($raiz . '/database/migrations');
    }

    private function conectarSinBase(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=%s',
            $this->db['host'],
            $this->db['port'],
            $this->db['charset']
        );

        return $this->pdo($dsn);
    }

    private function conectarConBase(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $this->db['host'],
            $this->db['port'],
            $this->db['name'],
            $this->db['charset']
        );

        return $this->pdo($dsn);
    }

    private function pdo(string $dsn): PDO
    {
        try {
            return new PDO($dsn, $this->db['user'], $this->db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // El mensaje REAL (p. ej. «Access denied for user…») es lo que el
            // instalador tiene que mostrar; el de `Database` lo esconde.
            $detalle = $e->getMessage();
            if ((int) ($e->errorInfo[1] ?? 0) === 1044) {
                $detalle .= ' — el usuario no tiene privilegios sobre `'
                    . $this->db['name'] . '`; concédele ALL PRIVILEGES o usa otro usuario.';
            }

            throw new \RuntimeException('No se pudo conectar a la base de datos: ' . $detalle);
        }
    }

    /**
     * Traduce el fallo de `CREATE DATABASE`: el 1044 es el caso típico de un
     * usuario con permisos solo sobre otra base, y el mensaje de MariaDB no dice
     * qué hacer. Se conserva el detalle real para no ocultar el diagnóstico.
     */
    private function errorCreacionBase(PDOException $e): string
    {
        if ((int) ($e->errorInfo[1] ?? 0) === 1044) {
            return 'No se pudo crear la base de datos `' . $this->db['name']
                . '`: el usuario `' . $this->db['user'] . '` no tiene permiso para crearla. '
                . 'Crea la base y concédele ALL PRIVILEGES desde una cuenta administradora '
                . 'de MariaDB, o usa un usuario que ya los tenga. Detalle de MariaDB: '
                . $e->getMessage();
        }

        return 'No se pudo crear la base de datos `' . $this->db['name'] . '`: ' . $e->getMessage();
    }

    /**
     * Reemplaza el `USE vanilla_forms;` de un `.sql` por la base elegida y
     * neutraliza un `CREATE DATABASE ... vanilla_forms` para que no cree una
     * base con el nombre por defecto. Es el punto delicado del instalador (el
     * esquema trae su propio `USE`, ver AGENTS.md), así que es puro y estático
     * para poder probarlo sin base de datos.
     */
    public static function sqlSinUse(string $sql, string $nombre): string
    {
        $sql = (string) preg_replace('/^\s*USE\s+`?vanilla_forms`?\s*;/mi', '', $sql);

        return (string) preg_replace(
            '/CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+`?vanilla_forms`?/mi',
            'CREATE DATABASE IF NOT EXISTS `' . $nombre . '`',
            $sql
        );
    }

    /**
     * Lee un `.sql` y le aplica `sqlSinUse()`.
     */
    private function sqlSinUseDesde(string $path): string
    {
        if (!is_file($path)) {
            throw new \RuntimeException('No se encontró el archivo SQL: ' . basename($path));
        }

        return self::sqlSinUse((string) file_get_contents($path), $this->db['name']);
    }

    /**
     * Aplica las migraciones pendientes con el runner compartido. El singleton
     * `Database` ya apunta a la base (lo fijó `crearAdmin`) o se fija aquí si se
     * llamó `aplicarEsquema()` solo; las migraciones reciben un `Database`.
     */
    private function aplicarMigraciones(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $db = Database::getInstance($this->config());
        (new MigrationRunner($db, $dir))->ejecutar();
    }
}
