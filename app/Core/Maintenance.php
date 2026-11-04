<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Modo mantenimiento para la actualización.
 *
 * Es un fichero en `storage/`, no una fila de BD: `public/index.php` tiene que
 * poder contestar 503 **antes** de conectar a la base, porque durante una
 * migración el esquema puede estar a medio camino y la conexión puede fallar.
 *
 * El lock CADUCA. Si el proceso muere a mitad, la app no se queda en 503 para
 * siempre: al pasar el TTL, la siguiente petición lo considera viejo y lo
 * ignora. La página de actualización lo desactiva explícitamente al acabar.
 */
final class Maintenance
{
    public const TTL = 900;

    private static ?string $lockPathOverride = null;

    public static function lockPath(): string
    {
        return self::$lockPathOverride ?? dirname(__DIR__, 2) . '/storage/maintenance.lock';
    }

    public static function setLockPathForTesting(?string $path): void
    {
        self::$lockPathOverride = $path;
    }

    /**
     * Activa el modo mantenimiento. Escritura atómica `0600`.
     */
    public static function activar(string $motivo = 'Actualización en curso', ?int $ttl = null): void
    {
        $path = self::lockPath();
        $dir = dirname($path);

        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('No se pudo crear el directorio del modo mantenimiento.');
        }

        $ttl = $ttl ?? self::TTL;
        $ahora = time();
        $contenido = json_encode([
            'iniciado_en' => gmdate('c', $ahora),
            'expira_en'   => gmdate('c', $ahora + $ttl),
            'expira'      => $ahora + $ttl,
            'motivo'      => $motivo,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

        $tmp = $dir . '/.maintenance.lock.tmp.' . bin2hex(random_bytes(6));
        if (file_put_contents($tmp, $contenido) === false) {
            throw new \RuntimeException('No se pudo activar el modo mantenimiento.');
        }

        @chmod($tmp, 0600);

        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException('No se pudo activar el modo mantenimiento.');
        }

        @chmod($path, 0600);
    }

    /**
     * Datos del mantenimiento activo, o `null` si no hay o ya caducó. Un lock
     * ilegible se trata como activo hasta su TTL (por `mtime`): es el lado
     * seguro, y la caducidad evita dejarlo para siempre.
     *
     * @return array{iniciado_en?:string,expira_en?:string,expira:int,motivo:string}|null
     */
    public static function activo(): ?array
    {
        $path = self::lockPath();
        if (!is_file($path)) {
            return null;
        }

        $contenido = @file_get_contents($path);
        $datos = $contenido !== false ? json_decode($contenido, true) : null;

        if (!is_array($datos)) {
            $mtime = @filemtime($path) ?: time();
            $datos = [
                'iniciado_en' => gmdate('c', $mtime),
                'expira_en'   => gmdate('c', $mtime + self::TTL),
                'expira'      => $mtime + self::TTL,
                'motivo'      => 'Actualización en curso',
            ];
        }

        $expira = (int) ($datos['expira'] ?? 0);
        if ($expira <= 0) {
            $expira = (@filemtime($path) ?: time()) + self::TTL;
        }

        if ($expira <= time()) {
            @unlink($path);
            return null;
        }

        $datos['expira'] = $expira;
        $datos['motivo'] = (string) ($datos['motivo'] ?? 'Actualización en curso');

        return $datos;
    }

    public static function estaActivo(): bool
    {
        return self::activo() !== null;
    }

    public static function desactivar(): void
    {
        $path = self::lockPath();
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
