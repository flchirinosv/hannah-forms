<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Services\TemplateService;

/**
 * Portada pública de la instancia (`/`).
 *
 * Muestra la página de presentación inspirada en Formularios de Google.
 * Sin sesión ofrece el botón «Acceder»; con sesión iniciada muestra el perfil
 * del usuario en la barra superior con acceso directo al dashboard y cierre de
 * sesión.
 */
class HomeController
{
    public function index(): void
    {
        View::render('home/index', [
            'user'                => Auth::user(),
            'registrationEnabled' => AuthController::registrationEnabled(),
            'templates'           => TemplateService::list(),
        ], 'landing');
    }
}
