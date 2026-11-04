<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\View;

/**
 * Pantalla del actualizador: contrato de la vista, backup por defecto y
 * retirada del bypass público del instalador.
 */
class UpdatePageTest
{
    public function testLaPantallaPideBackupPorDefectoYUsaElEntrypointPropio(): void
    {
        $html = View::partial('update/index', [
            'csrf'    => 'token-de-prueba',
            'estado'  => $this->estado(),
            'enCurso' => false,
            'error'   => '',
            'ok'      => '',
        ]);

        assertTrue(str_contains($html, 'action="/update.php"'));
        assertTrue(str_contains($html, 'name="backup"'));
        assertTrue(str_contains($html, 'checked'), 'el backup viene marcado por defecto');
        assertTrue(str_contains($html, 'token-de-prueba'), 'el CSRF viaja en el formulario');
        assertTrue(str_contains($html, '0022_form_reviews.php'), 'enseña la migración pendiente');
    }

    public function testSinBinarioDeBackupLoDeshabilitaYLoExplica(): void
    {
        $estado = $this->estado();
        $estado['backup_disponible'] = false;

        $html = View::partial('update/index', [
            'csrf'    => 'x',
            'estado'  => $estado,
            'enCurso' => false,
            'error'   => '',
            'ok'      => '',
        ]);

        assertTrue(str_contains($html, 'disabled'), 'no se puede prometer un backup que no existe');
        assertTrue(str_contains($html, 'No se encontró'), 'y se explica por qué');
        assertTrue(str_contains($html, 'continuar sin copia'), 'deja claro que se puede seguir sin backup');
    }

    public function testUnBloqueoNoOfreceElFormulario(): void
    {
        $estado = $this->estado();
        $estado['bloqueos'] = ['El código es más antiguo que la base.'];
        $estado['puede_actualizar'] = false;

        $html = View::partial('update/index', [
            'csrf'    => 'x',
            'estado'  => $estado,
            'enCurso' => false,
            'error'   => '',
            'ok'      => '',
        ]);

        assertTrue(str_contains($html, 'No se puede actualizar todavía'));
        assertTrue(str_contains($html, 'El código es más antiguo que la base.'));
        assertFalse(str_contains($html, 'action="/update.php"'), 'no hay botón para saltarse el bloqueo');
    }

    public function testSinCambiosDiceQueEstaAlDia(): void
    {
        $estado = $this->estado();
        $estado['migraciones_pendientes'] = [];
        $estado['app_pendiente'] = false;
        $estado['puede_actualizar'] = false;
        $estado['regularizar'] = false;

        $html = View::partial('update/index', [
            'csrf'    => 'x',
            'estado'  => $estado,
            'enCurso' => false,
            'error'   => '',
            'ok'      => '',
        ]);

        assertTrue(str_contains($html, 'al día'));
        assertFalse(str_contains($html, 'action="/update.php"'));
    }

    public function testElInstaladorYaNoTieneElBypassForce(): void
    {
        $src = (string) file_get_contents(dirname(__DIR__, 2) . '/public/install.php');

        assertFalse(str_contains($src, "isset(\$_GET['force'])"), 'no queda el bypass por URL');
        assertFalse(str_contains($src, "\$_GET['force']"), 'no se lee force en ninguna rama');
        assertTrue(str_contains($src, 'se retiró'), 'el comentario deja constancia');
    }

    public function testElUpdateNoUsaAuthUserNiElLayoutPrincipal(): void
    {
        $src = (string) file_get_contents(dirname(__DIR__, 2) . '/public/update.php');

        assertFalse(str_contains($src, 'Auth::user()'), 'la auth es break-glass y no depende de Auth::user');
        assertTrue(str_contains($src, "View::render('update/denied'"), 'deniega a quien no es admin del sistema');
        assertTrue(str_contains($src, "r.name AS role_name"), 'lee el rol con una consulta mínima');
        assertTrue(str_contains($src, "'update'"), 'usa el layout propio');
        assertTrue(str_contains($src, 'SessionSettings::name()'), 'abre la sesión con el nombre que guardó el panel');
        assertFalse(str_contains($src, "Session::start(\$config['session'])"), 'no arranca con el nombre del .env a pelo');
    }

    /**
     * @return array<string,mixed>
     */
    private function estado(): array
    {
        return [
            'instalado'                => true,
            'lock_valido'              => true,
            'legacy'                   => false,
            'app_version_actual'       => '1.1.0',
            'app_version_instalada'    => '1.0.0',
            'app_pendiente'            => true,
            'esquema_objetivo'         => '0022_form_reviews.php',
            'esquema_instalado'        => '0021_form_participants_cedula_nombre_correo_telefono.php',
            'migraciones_pendientes'   => ['0022_form_reviews.php'],
            'migraciones_desconocidas' => [],
            'bloqueos'                 => [],
            'puede_actualizar'         => true,
            'regularizar'              => false,
            'backup_disponible'        => true,
            'db_error'                 => null,
        ];
    }
}
