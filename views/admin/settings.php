<?php
/**
 * Resumen de los ajustes de la INSTANCIA.
 *
 * Cada tarjeta es una sección con su propia URL. Los ajustes no viven aquí: esta
 * pantalla es el índice que los explica y enlaza, para que no haya dos copias del
 * mismo formulario que se vayan separando.
 */
use App\Core\AdminNavigation;
use App\Core\Auth;
use App\Core\View;

$descripciones = [
    'instance'         => 'URL pública, zona horaria e idioma por defecto.',
    'brand'            => 'Nombre, colores, logo y favicon de la instancia.',
    'registration'     => 'Quién puede crear una cuenta desde /register.',
    'review'           => 'Si los formularios pasan por la bandeja antes de publicarse.',
    'session'          => 'Nombre, duración y atributos de la cookie de sesión.',
    'mail'             => 'Servidor SMTP para avisos, invitaciones y recuperación.',
    'webhook'          => 'Permitir webhooks hacia la red local.',
    'network'          => 'Proxy de confianza, redirecciones, frame y CSP.',
    'turnstile'        => 'Claves de Cloudflare Turnstile para el anti-bot.',
    'uploads'          => 'Tamaño y número de archivos por campo.',
    'dashboard_limits' => 'Cuotas por usuario para crear y exportar.',
    'health'           => 'Comprobación de entorno, instalación y servicios.',
];

$estados = [
    'instance' => [
        'label' => ($instancePublicUrl ?? '') !== '' ? 'URL propia' : 'Desde la petición',
        'class' => 'bg-success-subtle text-success-emphasis',
    ],
    'brand' => [
        'label' => $brandColorStored !== '' || $brandGradStartStored !== '' || $brandGradEndStored !== ''
            ? 'Personalizada'
            : 'Por defecto',
        'class' => 'bg-success-subtle text-success-emphasis',
    ],
    'registration' => [
        'label' => ($registrationEnabled ?? false) ? 'Abierto' : 'Cerrado',
        'class' => ($registrationEnabled ?? false) ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis',
    ],
    'review' => [
        'label' => ($reviewRequired ?? false) ? 'Activa' : 'Sin revisión',
        'class' => ($reviewRequired ?? false) ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis',
    ],
    'session' => [
        'label' => (int) ($sessionSettings['lifetime'] ?? 0) . ' s',
        'class' => 'bg-secondary-subtle text-secondary-emphasis',
    ],
    'mail' => [
        'label' => ($mailConfigured ?? false) ? 'Configurado' : 'Sin configurar',
        'class' => ($mailConfigured ?? false) ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis',
    ],
    'webhook' => [
        'label' => !empty($webhookSettings['allow_private_hosts']) ? 'Red local' : 'Solo público',
        'class' => 'bg-secondary-subtle text-secondary-emphasis',
    ],
    'network' => [
        'label' => !empty($networkSettings['trust_proxy']) ? 'Proxy de confianza' : 'Sin proxy',
        'class' => 'bg-secondary-subtle text-secondary-emphasis',
    ],
    'turnstile' => [
        'label' => !empty($turnstile['configured']) ? 'Configurado' : 'Sin configurar',
        'class' => !empty($turnstile['configured']) ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis',
    ],
    'uploads' => [
        'label' => (int) ($uploads['max_size_mb'] ?? 0) . ' MB',
        'class' => 'bg-secondary-subtle text-secondary-emphasis',
    ],
    'dashboard_limits' => [
        'label' => (int) ($dashboardLimits['create_per_hour'] ?? 0) . '/h',
        'class' => 'bg-secondary-subtle text-secondary-emphasis',
    ],
    'health' => [
        'label' => 'Abrir diagnóstico',
        'class' => 'bg-secondary-subtle text-secondary-emphasis',
    ],
];

$items = AdminNavigation::settingsItems();
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-sliders',
        'title'    => 'Ajustes de la instancia',
        'subtitle' => 'Cómo se presenta esta instalación, con qué manda correo y quién puede'
            . ' <strong>crear cuentas</strong> o <strong>publicar formularios</strong>. Son del panel entero.',
    ]) ?>

    <?php foreach (AdminNavigation::settingsGroups() as $grupo): ?>
        <?php if ($grupo['title'] === ''): continue; endif; ?>
        <?php
        $visibles = array_filter(
            $grupo['keys'],
            static fn (string $key): bool => isset($items[$key]) && Auth::can($items[$key]['permission'])
        );
        if ($visibles === []) {
            continue;
        }
        ?>
        <h3 class="h6 text-muted text-uppercase fw-semibold mt-4 mb-3"><?= View::escape($grupo['title']) ?></h3>
        <div class="row g-3">
            <?php foreach ($visibles as $key): $item = $items[$key]; ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100 position-relative">
                        <div class="card-body">
                            <div class="app-instance-head">
                                <span class="app-instance-head-icon"><i class="fa-solid <?= View::escape($item['icon']) ?>" aria-hidden="true"></i></span>
                                <div class="flex-grow-1">
                                    <h4 class="h6 fw-bold mb-1"><?= View::escape($item['label']) ?></h4>
                                    <p class="app-instance-head-sub mb-0"><?= View::escape($descripciones[$key] ?? '') ?></p>
                                </div>
                            </div>
                            <?php if (isset($estados[$key])): ?>
                                <span class="badge <?= View::escape($estados[$key]['class']) ?> mt-3"><?= View::escape($estados[$key]['label']) ?></span>
                            <?php endif; ?>
                            <a class="stretched-link small fw-semibold" href="<?= View::escape($item['path']) ?>">Abrir</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
