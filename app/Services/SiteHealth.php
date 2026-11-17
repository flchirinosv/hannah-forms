<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\DashboardLimitSettings;
use App\Core\MailSettings;
use App\Core\Maintenance;
use App\Core\NetworkSettings;
use App\Core\SessionSettings;
use App\Core\TurnstileSettings;
use App\Core\UploadSettings;
use App\Core\WebhookSettings;

/**
 * Diagnóstico de solo lectura de la instancia.
 *
 * No escribe nada y no lanza: una comprobación que falla se pinta como aviso o
 * error, porque la pantalla de salud tiene que seguir sirviendo cuando algo va
 * mal. Nunca devuelve contraseñas, secretos ni hashes.
 */
final class SiteHealth
{
    /**
     * @return array{
     *   generado_en:string,
     *   estado:string,
     *   grupos:array<int, array{titulo:string,items:array<int, array{etiqueta:string,valor:string,estado:string,detalle:string}>}>
     * }
     */
    public static function check(string $raiz): array
    {
        $raiz = rtrim($raiz, '/');
        $grupos = [
            self::entorno($raiz),
            self::instalacion($raiz),
            self::servicios($raiz),
        ];

        $estado = 'ok';
        foreach ($grupos as $grupo) {
            foreach ($grupo['items'] as $item) {
                if ($item['estado'] === 'error') {
                    $estado = 'error';
                    break 2;
                }
                if ($item['estado'] === 'aviso') {
                    $estado = 'aviso';
                }
            }
        }

        return [
            'generado_en' => gmdate('c'),
            'estado'      => $estado,
            'grupos'      => $grupos,
        ];
    }

    /**
     * @return array{titulo:string,items:array<int, array{etiqueta:string,valor:string,estado:string,detalle:string}>}
     */
    private static function entorno(string $raiz): array
    {
        $items = [];
        $items[] = self::item(
            'PHP',
            PHP_VERSION,
            version_compare(PHP_VERSION, '8.2.0', '<') ? 'error' : 'ok',
            'Se requiere PHP 8.2 o superior.'
        );

        $faltantes = array_values(array_filter(
            ['pdo_mysql', 'mbstring', 'fileinfo', 'openssl'],
            static fn (string $ext): bool => !extension_loaded($ext)
        ));
        $items[] = self::item(
            'Extensiones de PHP',
            $faltantes === [] ? 'Todas presentes' : 'Faltan: ' . implode(', ', $faltantes),
            $faltantes === [] ? 'ok' : 'error',
            'pdo_mysql, mbstring, fileinfo y openssl.'
        );

        $items[] = self::baseDeDatos();

        $requisitos = [];
        try {
            $requisitos = InstallGuard::revisarRequisitos($raiz);
        } catch (\Throwable $e) {
            $requisitos = [['nivel' => 'error', 'texto' => 'No se pudieron revisar los requisitos: ' . $e->getMessage()]];
        }
        $errores = array_filter($requisitos, static fn (array $p): bool => ($p['nivel'] ?? '') === 'error');
        $avisos = array_filter($requisitos, static fn (array $p): bool => ($p['nivel'] ?? '') === 'aviso');
        $textos = array_map(static fn (array $p): string => (string) ($p['texto'] ?? ''), $requisitos);
        $items[] = self::item(
            'Requisitos del servidor',
            $errores === [] && $avisos === [] ? 'Sin problemas' : count($errores) . ' errores, ' . count($avisos) . ' avisos',
            $errores !== [] ? 'error' : ($avisos !== [] ? 'aviso' : 'ok'),
            implode(' ', array_filter($textos))
        );

        $items[] = self::directorio($raiz, 'storage/uploads', 'Subidas');
        $items[] = self::directorio($raiz, 'storage/branding', 'Marca');
        $items[] = self::directorio($raiz, 'storage/backups', 'Copias de seguridad');

        $items[] = self::item(
            'Marcador de instalación',
            InstallGuard::estaInstalado() ? 'Presente' : 'Ausente',
            InstallGuard::estaInstalado() ? 'ok' : 'aviso',
            'storage/installed.lock'
        );

        $mantenimiento = Maintenance::activo();
        $items[] = self::item(
            'Mantenimiento',
            $mantenimiento === null ? 'Inactivo' : 'Activo',
            $mantenimiento === null ? 'ok' : 'aviso',
            $mantenimiento === null ? '' : (string) ($mantenimiento['motivo'] ?? 'Actualización en curso')
        );

        return ['titulo' => 'Entorno', 'items' => $items];
    }

    /**
     * @return array{titulo:string,items:array<int, array{etiqueta:string,valor:string,estado:string,detalle:string}>}
     */
    private static function instalacion(string $raiz): array
    {
        $items = [];

        try {
            $estado = (new Updater(Config::all(), $raiz))->estado();
        } catch (\Throwable $e) {
            return [
                'titulo' => 'Instalación',
                'items'  => [self::item('Actualizador', 'No disponible', 'error', $e->getMessage())],
            ];
        }

        $items[] = self::item(
            'Versión desplegada',
            $estado['app_version_actual'],
            $estado['app_version_actual'] === '0.0.0' ? 'error' : 'ok',
            'Contenido de VERSION.'
        );
        $items[] = self::item(
            'Versión instalada',
            $estado['app_version_instalada'] !== '' ? $estado['app_version_instalada'] : 'Sin registrar',
            $estado['app_version_instalada'] !== '' ? 'ok' : 'aviso',
            'Registrada en storage/installed.lock.'
        );
        $items[] = self::item(
            'Esquema',
            ($estado['esquema_instalado'] !== '' ? $estado['esquema_instalado'] : 'Sin registrar')
                . ' → ' . ($estado['esquema_objetivo'] ?? 'sin objetivo'),
            $estado['db_error'] === null ? 'ok' : 'error',
            $estado['db_error'] ?? ''
        );

        $pendientes = $estado['migraciones_pendientes'];
        $items[] = self::item(
            'Migraciones pendientes',
            $pendientes === [] ? 'Ninguna' : (string) count($pendientes),
            $pendientes === [] ? 'ok' : 'aviso',
            implode(', ', $pendientes)
        );

        $desconocidas = $estado['migraciones_desconocidas'];
        $items[] = self::item(
            'Migraciones desconocidas',
            $desconocidas === [] ? 'Ninguna' : (string) count($desconocidas),
            $desconocidas === [] ? 'ok' : 'error',
            implode(', ', $desconocidas)
        );

        $bloqueos = $estado['bloqueos'];
        $items[] = self::item(
            'Bloqueos de actualización',
            $bloqueos === [] ? 'Ninguno' : (string) count($bloqueos),
            $bloqueos === [] ? 'ok' : 'error',
            implode(' ', $bloqueos)
        );

        $items[] = self::item(
            'Actualización',
            $estado['puede_actualizar'] ? 'Disponible' : ($bloqueos === [] ? 'Al día' : 'Bloqueada'),
            $estado['puede_actualizar'] ? 'aviso' : ($bloqueos === [] ? 'ok' : 'error'),
            $estado['backup_disponible'] ? 'La copia de seguridad está disponible.' : 'No hay una herramienta de copia disponible.'
        );

        return ['titulo' => 'Instalación', 'items' => $items];
    }

    /**
     * @return array{titulo:string,items:array<int, array{etiqueta:string,valor:string,estado:string,detalle:string}>}
     */
    private static function servicios(string $raiz): array
    {
        $items = [];

        $smtp = MailSettings::isConfigured();
        $items[] = self::item(
            'Correo (SMTP)',
            $smtp ? 'Configurado' : 'No configurado',
            $smtp ? 'ok' : 'aviso',
            $smtp ? '' : 'Los avisos, invitaciones y recuperación de contraseña no podrán enviarse.'
        );

        $turnstile = TurnstileSettings::siteKey() !== '' && TurnstileSettings::secretKey() !== '';
        $items[] = self::item(
            'Anti-bot (Turnstile)',
            $turnstile ? 'Configurado' : 'No configurado',
            $turnstile ? 'ok' : 'aviso',
            $turnstile ? '' : 'Los formularios con anti-bot activado no se servirán hasta configurar las dos claves.'
        );

        $items[] = self::item(
            'Subidas',
            UploadSettings::maxSizeMb() . ' MB / ' . UploadSettings::maxFiles() . ' archivos',
            'ok',
            'Límite efectivo de la instancia.'
        );

        $items[] = self::item(
            'Cupos del dashboard',
            DashboardLimitSettings::createPerHour() . ' altas/h · ' . DashboardLimitSettings::exportPerHour() . ' exportaciones/h',
            'ok',
            'Límites por usuario.'
        );

        $items[] = self::item(
            'Sesión',
            SessionSettings::lifetime() . ' s · SameSite ' . SessionSettings::samesite(),
            'ok',
            'Secure: ' . (SessionSettings::secure() ? 'sí' : 'no') . ' · HttpOnly: ' . (SessionSettings::httponly() ? 'sí' : 'no')
        );

        $items[] = self::item(
            'Red',
            NetworkSettings::trustProxy() ? 'Confía en proxy' : 'Sin proxy de confianza',
            'ok',
            'X-Frame-Options: ' . NetworkSettings::frameOptions() . ' · CSP: ' . (NetworkSettings::cspPolicy() !== '' ? 'configurada' : 'vacía')
        );

        $items[] = self::item(
            'Webhook',
            WebhookSettings::allowPrivateHosts() ? 'Red local permitida' : 'Solo hosts públicos',
            'ok',
            'El permiso por formulario se configura en el constructor.'
        );

        return ['titulo' => 'Servicios', 'items' => $items];
    }

    /**
     * @return array{etiqueta:string,valor:string,estado:string,detalle:string}
     */
    private static function baseDeDatos(): array
    {
        try {
            $db = Database::getInstance(Config::all()['database']);
            $fila = $db->fetch('SELECT VERSION() AS version');
            $version = trim((string) ($fila['version'] ?? ''));

            return self::item(
                'Base de datos',
                $version !== '' ? $version : 'Conectada',
                'ok',
                'MariaDB / MySQL.'
            );
        } catch (\Throwable $e) {
            return self::item('Base de datos', 'Sin conexión', 'error', $e->getMessage());
        }
    }

    /**
     * @return array{etiqueta:string,valor:string,estado:string,detalle:string}
     */
    private static function directorio(string $raiz, string $relativo, string $etiqueta): array
    {
        $dir = $raiz . '/' . $relativo;
        if (!is_dir($dir)) {
            return self::item($etiqueta, 'No existe', 'error', $relativo . '/');
        }
        if (!is_writable($dir)) {
            return self::item($etiqueta, 'Sin escritura', 'error', $relativo . '/');
        }

        return self::item($etiqueta, 'Escribible', 'ok', $relativo . '/');
    }

    /**
     * @return array{etiqueta:string,valor:string,estado:string,detalle:string}
     */
    private static function item(string $etiqueta, string $valor, string $estado, string $detalle = ''): array
    {
        return [
            'etiqueta' => $etiqueta,
            'valor'    => $valor,
            'estado'   => $estado,
            'detalle'  => $detalle,
        ];
    }
}
