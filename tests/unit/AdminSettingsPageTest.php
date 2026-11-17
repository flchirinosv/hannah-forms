<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\AdminNavigation;

/**
 * Los ajustes de la INSTANCIA tienen una pantalla de resumen en `/admin/settings`
 * y una vista por sección. Antes eran un monolito de 856 líneas; las tarjetas
 * viven ahora en su propia URL y el resumen solo las explica y enlaza.
 *
 * Se ata en dos direcciones: que cada formulario exista con su endpoint y que
 * las tarjetas no se hayan quedado también en la ficha de usuarios.
 */
class AdminSettingsPageTest
{
    private static function raiz(): string
    {
        return dirname(__DIR__, 2);
    }

    private static function leer(string $rel): string
    {
        return (string) file_get_contents(self::raiz() . '/' . $rel);
    }

    private static function seccion(string $name): string
    {
        return self::leer('views/admin/settings/' . $name . '.php');
    }

    public function testLaRutaEsSuPropiaPantallaDetrasDelPanel(): void
    {
        $rutas = self::leer('config/routes.php');

        assertSame(
            1,
            preg_match(
                '#->get\(\s*\'/admin/settings\'\s*,\s*\[AdminController::class,\s*\'settings\'\]\s*,\s*\[\'auth\',\s*\'admin\'\]\s*\)#',
                $rutas
            ),
            'GET /admin/settings tiene que existir, apuntar a AdminController::settings y pasar por el middleware del panel'
        );
    }

    public function testLaPestanaDeLaInstanciaSoloVaConAdminAccess(): void
    {
        $items = AdminNavigation::settingsItems();

        assertSame('/admin/settings', $items['overview']['path'], 'el resumen es el destino del grupo');
        assertSame('admin.access', $items['overview']['permission'], 'y va con `admin.access`');

        $main = self::leer('views/layouts/main.php');
        assertTrue(
            str_contains($main, 'AdminNavigation::settingsItems()'),
            'la sidebar lee el catálogo de ajustes de AdminNavigation'
        );
        assertTrue(
            str_contains($main, 'app-sidebar-sublink'),
            'y pinta cada ajuste como subenlace, no como píldora suelta'
        );
    }

    public function testLasSeccionesTienenSuPropiaVistaYElResumenLasEnlaza(): void
    {
        $resumen = self::leer('views/admin/settings.php');

        assertTrue(
            str_contains($resumen, 'AdminNavigation::settingsGroups()')
                && str_contains($resumen, 'AdminNavigation::settingsItems()'),
            'el resumen compone sus tarjetas desde el catálogo único'
        );
        assertFalse(
            str_contains($resumen, '_settings_subnav') || str_contains($resumen, 'app-settings-nav'),
            'el resumen tampoco repite la navegación que ya está en la sidebar'
        );

        assertFalse(
            is_file(self::raiz() . '/views/admin/_settings_subnav.php'),
            'la sub-navegación horizontal ya no existe: la navegación vive solo en la sidebar'
        );

        foreach (array_keys(AdminNavigation::settingsSections()) as $seccion) {
            assertTrue(
                is_file(self::raiz() . '/views/admin/settings/' . $seccion . '.php'),
                'falta la vista de la sección ' . $seccion
            );
            assertFalse(
                str_contains(self::seccion($seccion), '_settings_subnav')
                    || str_contains(self::seccion($seccion), 'app-settings-nav'),
                'la sección ' . $seccion . ' no repite la navegación de la sidebar'
            );
        }
    }

    public function testLasTarjetasVivenEnLaPantallaPropiaYNoEnLaDeUsuarios(): void
    {
        $registro = self::seccion('registration');
        $revision = self::seccion('review');
        $users = self::leer('views/admin/users.php');

        assertTrue(
            str_contains($registro, '/admin/settings/registration'),
            'la tarjeta del registro tiene que apuntar a su endpoint'
        );
        assertTrue(
            str_contains($revision, 'action="/admin/settings/review"'),
            'y la de la revisión a la suya'
        );

        foreach (['/admin/settings/registration', '/admin/settings/review'] as $endpoint) {
            assertFalse(
                str_contains($users, $endpoint),
                'la ficha de usuarios ya no aloja el ajuste de la instalación ' . $endpoint
            );
        }
    }

    public function testLaTarjetaDeCorreoApuntaASusDosEndpoints(): void
    {
        $mail = self::seccion('mail');

        assertTrue(str_contains($mail, 'action="/admin/settings/mail"'), 'el formulario de guardar');
        assertTrue(str_contains($mail, 'action="/admin/settings/mail/test"'), 'y el de la prueba');
        assertTrue(str_contains($mail, 'name="mail_host"'), 'con los campos del SMTP');
        assertTrue(str_contains($mail, 'name="mail_password"'), 'y el de la contraseña');
    }

    public function testLaContrasenaNoSeDevuelveAlHtml(): void
    {
        $mail = self::seccion('mail');

        assertTrue(
            str_contains($mail, 'id="mailPassword"') && str_contains($mail, 'type="password"'),
            'la contraseña es un input de tipo password'
        );
        assertFalse(
            (bool) preg_match('/name="mail_password"[^>]*value="<\?=/', $mail),
            'el input de la contraseña no puede rellenar `value` con una variable de la vista'
        );
    }

    public function testLaTarjetaDeIdentidadApuntaASuEndpoint(): void
    {
        $instance = self::seccion('instance');

        assertTrue(str_contains($instance, 'action="/admin/settings/instance"'), 'el formulario de la identidad');
        assertTrue(str_contains($instance, 'name="instance_public_url"'), 'con la URL pública');
        assertTrue(str_contains($instance, 'name="instance_timezone"'), 'la zona horaria');
        assertTrue(str_contains($instance, 'name="instance_locale"'), 'y el idioma');
    }

    public function testElIdiomaEsUnaListaCerradaYLaZonaEsUnDesplegable(): void
    {
        $instance = self::seccion('instance');

        assertTrue(
            (bool) preg_match('/<select[^>]*name="instance_timezone"/', $instance),
            'la zona horaria es un desplegable, no un campo de texto'
        );
        assertTrue(
            str_contains($instance, 'foreach (($timezoneOptions ?? []) as $tz)'),
            'y se rellena con la lista IANA que pasa el controlador'
        );

        assertTrue(
            (bool) preg_match('/<select[^>]*name="instance_locale"/', $instance),
            'el idioma también es un desplegable'
        );
        assertTrue(str_contains($instance, 'value="es"'), 'con español');
        assertTrue(str_contains($instance, 'value="en"'), 'e inglés');
        assertTrue(
            str_contains($instance, '<option value=""'),
            'y una opción vacía «Por defecto» para borrar la fila'
        );
    }

    public function testLaTarjetaDeTurnstileApuntaASuEndpoint(): void
    {
        $turnstile = self::seccion('turnstile');

        assertTrue(str_contains($turnstile, 'action="/admin/settings/turnstile"'), 'el formulario de Turnstile');
        assertTrue(str_contains($turnstile, 'name="turnstile_site_key"'), 'con la site key');
        assertTrue(str_contains($turnstile, 'name="turnstile_secret"'), 'y la secret key');
    }

    public function testLaSecretKeyDeTurnstileNoSeDevuelveAlHtml(): void
    {
        $turnstile = self::seccion('turnstile');

        assertTrue(
            str_contains($turnstile, 'id="turnstileSecret"') && str_contains($turnstile, 'type="password"'),
            'la secret key es un input de tipo password'
        );
        assertFalse(
            (bool) preg_match('/name="turnstile_secret"[^>]*value="<\?=/', $turnstile),
            'el input de la secret key no puede rellenar `value` con una variable de la vista'
        );
    }

    public function testLaTarjetaDeSubidasApuntaASuEndpoint(): void
    {
        $uploads = self::seccion('uploads');

        assertTrue(str_contains($uploads, 'action="/admin/settings/uploads"'), 'el formulario de subidas');
        assertTrue(str_contains($uploads, 'name="upload_max_size_mb"'), 'con el tamaño máximo');
        assertTrue(str_contains($uploads, 'name="upload_max_files"'), 'y el número de archivos');
    }

    public function testLaTarjetaDeCuposDelDashboardApuntaASuEndpoint(): void
    {
        $limits = self::seccion('dashboard_limits');

        assertTrue(str_contains($limits, 'action="/admin/settings/dashboard-limits"'), 'el formulario de cupos');
        assertTrue(str_contains($limits, 'name="dash_create_per_hour"'), 'con formularios por hora');
        assertTrue(str_contains($limits, 'name="dash_export_per_hour"'), 'y exportaciones por hora');
    }

    public function testLaTarjetaDeSesionApuntaASuEndpoint(): void
    {
        $session = self::seccion('session');

        assertTrue(str_contains($session, 'action="/admin/settings/session"'), 'el formulario de sesión');
        assertTrue(str_contains($session, 'name="session_name"'), 'con nombre de cookie');
        assertTrue(str_contains($session, 'name="session_lifetime"'), 'y duración');
    }

    public function testLaTarjetaDeRedApuntaASuEndpoint(): void
    {
        $network = self::seccion('network');

        assertTrue(str_contains($network, 'action="/admin/settings/network"'), 'el formulario de red');
        assertTrue(str_contains($network, 'name="trust_proxy"'), 'con trust proxy');
        assertTrue(str_contains($network, 'name="redirect_allowlist"'), 'y allowlist');
    }

    public function testLaTarjetaDeWebhookApuntaASuEndpoint(): void
    {
        $webhook = self::seccion('webhook');

        assertTrue(str_contains($webhook, 'action="/admin/settings/webhook"'), 'el formulario de webhook');
        assertTrue(str_contains($webhook, 'name="webhook_allow_private_hosts"'), 'con allow private');
    }

    public function testLaSaludEsUnaPantallaAparteConSuPropiaRuta(): void
    {
        $rutas = self::leer('config/routes.php');

        assertSame(
            1,
            preg_match(
                '#->get\(\s*\'/admin/health\'\s*,\s*\[AdminController::class,\s*\'health\'\]\s*,\s*\[\'auth\',\s*\'admin\'\]\s*\)#',
                $rutas
            ),
            'GET /admin/health tiene que existir con el middleware del panel'
        );
        assertTrue(
            is_file(self::raiz() . '/views/admin/health.php'),
            'y la pantalla de salud tiene su propia vista'
        );
    }
}
