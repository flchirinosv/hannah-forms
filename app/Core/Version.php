<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Versión de la aplicación.
 *
 * La fuente es el fichero `VERSION` de la raíz, no una constante PHP: el
 * despliegue de código ya tiene que traer ese fichero, y así actualizar la
 * versión no exige tocar una clase. `storage/installed.lock` guarda la versión
 * con la que se instaló o actualizó la instancia; la comparación entre ambas es
 * lo que decide si hay una actualización de código pendiente.
 */
final class Version
{
    private static ?string $rootOverride = null;

    /**
     * Versión actual del código desplegado. Si `VERSION` falta o no tiene un
     * formato válido devuelve `0.0.0`: es un valor reconociblemente inválido y
     * nunca se confunde con una versión publicada.
     */
    public static function current(): string
    {
        return self::currentIn(self::root());
    }

    public static function currentIn(string $root): string
    {
        $path = rtrim($root, '/') . '/VERSION';
        if (!is_file($path)) {
            return '0.0.0';
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return '0.0.0';
        }

        $version = trim($raw);

        return self::isValid($version) ? $version : '0.0.0';
    }

    public static function isValid(string $version): bool
    {
        return preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/D', trim($version)) === 1;
    }

    /**
     * Compara dos versiones con el criterio de `version_compare()`.
     * Devuelve negativo si `$a < $b`, 0 si son iguales y positivo si `$a > $b`.
     */
    public static function compare(string $a, string $b): int
    {
        return version_compare($a, $b);
    }

    /**
     * Fija la raíz para un test. `null` vuelve a la raíz de la instalación.
     */
    public static function setRootForTesting(?string $root): void
    {
        self::$rootOverride = $root;
    }

    private static function root(): string
    {
        return self::$rootOverride ?? dirname(__DIR__, 2);
    }
}
