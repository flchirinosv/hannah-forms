<?php

declare(strict_types=1);

/**
 * Actualizador web de VanillaForms.
 *
 * Entrypoint PROPIO, como el instalador: `config/bootstrap.php` conecta la BD y
 * mata el proceso si falla, y durante una migración el esquema puede estar a
 * medio camino. Aquí se carga solo autoload, `.env` y una sesión.
 *
 * La autorización es deliberadamente mínima (rol `admin` del sistema, leído con
 * columnas que existen desde las primeras versiones): el código nuevo puede
 * esperar columnas que la base todavía no tiene, y un update que dependa del
 * usuario cacheado de `Auth` podría quedarse fuera de su propia pantalla.
 */

require_once __DIR__ . '/../config/autoload.php';

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Core\Maintenance;
use App\Core\Response;
use App\Core\Session;
use App\Core\SessionSettings;
use App\Core\View;
use App\Services\InstallGuard;
use App\Services\Updater;

$raiz = dirname(__DIR__);

if (is_file($raiz . '/.env')) {
    Env::load($raiz . '/.env');
}

$config = Config::all();

$app = $config['app'] ?? [];
$frameOptions = (string) ($app['frame_options'] ?? 'DENY');
if ($frameOptions !== '') {
    header('X-Frame-Options: ' . $frameOptions);
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$csp = (string) ($app['csp_policy'] ?? '');
if ($csp !== '') {
    header('Content-Security-Policy: ' . $csp);
}

if (!InstallGuard::estaInstalado()) {
    Response::redirect('/install.php');
    return;
}

// La sesión se abre con los ajustes de la INSTANCIA (`SessionSettings`), no con
// el `.env` crudo: si el panel cambió el nombre de la cookie, arrancar con el
// default dejaría al admin fuera de su propia pantalla de actualización. Si la
// BD no responde todavía (mitad de una migración), se cae al default: en ese
// caso solo se pinta el mantenimiento/error, sin autenticar a nadie.
$db = null;
$conexionError = null;
$sessionCfg = $config['session'];
try {
    $db = Database::getInstance($config['database']);
    $sessionCfg = [
        'name'     => SessionSettings::name(),
        'lifetime' => SessionSettings::lifetime(),
        'path'     => '/',
        'secure'   => SessionSettings::secure(),
        'httponly' => SessionSettings::httponly(),
        'samesite' => SessionSettings::samesite(),
    ];
} catch (\Throwable $e) {
    $conexionError = $e;
}

Session::start($sessionCfg);

$error = '';
$estado = null;
$enCurso = false;
$ok = '';

if ($db === null) {
    if (Maintenance::estaActivo()) {
        http_response_code(503);
        header('Retry-After: 120');
        View::render('update/maintenance', [
            'motivo' => 'La actualización está en curso o la base todavía no responde.',
            'volver' => '/update.php',
        ], 'update');
        exit;
    }

    http_response_code(500);
    View::render('update/error', [
        'error' => $conexionError !== null ? $conexionError->getMessage() : 'No se pudo conectar a la base de datos.',
    ], 'update');
    exit;
}

try {
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    if ($userId <= 0) {
        Response::redirect('/login');
        return;
    }

    $admin = $db->fetch(
        'SELECT u.id, u.name, u.email, u.is_active, r.name AS role_name
         FROM users u
         LEFT JOIN roles r ON r.id = u.role_id
         WHERE u.id = :id',
        ['id' => $userId]
    );

    if ($admin === null
        || (int) ($admin['is_active'] ?? 0) !== 1
        || (string) ($admin['role_name'] ?? '') !== 'admin') {
        http_response_code(403);
        View::render('update/denied', [], 'update');
        exit;
    }
} catch (\Throwable $e) {
    if (Maintenance::estaActivo()) {
        http_response_code(503);
        header('Retry-After: 120');
        View::render('update/maintenance', [
            'motivo' => 'La actualización está en curso o la base todavía no responde.',
            'volver' => '/update.php',
        ], 'update');
        exit;
    }

    http_response_code(500);
    View::render('update/error', ['error' => $e->getMessage()], 'update');
    exit;
}

$updater = new Updater($config, $raiz);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Csrf::verifyRequest()) {
        $error = 'Token de seguridad inválido. Recarga la página.';
    } else {
        try {
            $hacerBackup = isset($_POST['backup']) && (string) $_POST['backup'] === '1';
            $resultado = $updater->aplicar($hacerBackup);

            $mensaje = $resultado['mensaje'];
            if ($resultado['backup'] !== null) {
                $mensaje .= ' Copia de seguridad: ' . $resultado['backup']['fichero'] . '.';
            }

            Session::flash('update_ok', $mensaje);
            Response::redirect('/update.php');
            return;
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
    }
} else {
    $ok = Session::getFlash('update_ok');
}

try {
    $estado = $updater->estado();
    $enCurso = $updater->enCurso();
} catch (\Throwable $e) {
    $error = $error !== '' ? $error : $e->getMessage();
    $estado = null;
    $enCurso = false;
}

if ($estado === null) {
    http_response_code(500);
    View::render('update/error', ['error' => $error], 'update');
    exit;
}

View::render('update/index', [
    'csrf'    => Csrf::token(),
    'estado'  => $estado,
    'enCurso' => $enCurso,
    'error'   => $error,
    'ok'      => $ok,
], 'update');
