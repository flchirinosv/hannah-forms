<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Version;

/**
 * Versión de la aplicación: lectura de `VERSION`, validación y comparación.
 */
class VersionTest
{
    private string $raiz;

    public function setUp(): void
    {
        $this->raiz = sys_get_temp_dir() . '/vf_version_' . bin2hex(random_bytes(4));
        if (!mkdir($this->raiz, 0700, true) && !is_dir($this->raiz)) {
            throw new \RuntimeException('No se pudo crear el tmpdir de prueba');
        }
    }

    public function tearDown(): void
    {
        @unlink($this->raiz . '/VERSION');
        @rmdir($this->raiz);
    }

    public function testLeeLaVersionDelFicheroYLaNormaliza(): void
    {
        file_put_contents($this->raiz . '/VERSION', "1.2.3\n");

        assertSame('1.2.3', Version::currentIn($this->raiz));
    }

    public function testSinFicheroDevuelveCeroCeroCero(): void
    {
        assertSame('0.0.0', Version::currentIn($this->raiz));
    }

    public function testUnFicheroQueNoEsSemverDevuelveCeroCeroCero(): void
    {
        file_put_contents($this->raiz . '/VERSION', "no-es-una-version\n");

        assertSame('0.0.0', Version::currentIn($this->raiz));
    }

    public function testValidaSemverYRechazaBasura(): void
    {
        assertTrue(Version::isValid('1.0.0'));
        assertTrue(Version::isValid('10.20.30'));
        assertTrue(Version::isValid('1.0.0-beta.1'));
        assertFalse(Version::isValid('1.0'));
        assertFalse(Version::isValid('v1.0.0'));
        assertFalse(Version::isValid('1.0.0.0'));
        assertFalse(Version::isValid(''));
    }

    public function testComparaComoVersionYNoComoTexto(): void
    {
        assertTrue(Version::compare('1.10.0', '1.9.0') > 0, '10 va después de 9');
        assertTrue(Version::compare('1.0.0', '1.0.0') === 0);
        assertTrue(Version::compare('1.0.0', '2.0.0') < 0);
    }
}
