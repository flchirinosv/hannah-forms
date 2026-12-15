<?php
/**
 * Cabecera compartida de las pantallas de /admin.
 *
 * Emite las dos piezas que todas repiten y que, copiadas en cada vista, ya
 * habían divergido: el bloque título+subtítulo y la fila de acciones
 * (`.app-head-actions`). La navegación del panel vive en la sidebar.
 *
 * Variables esperadas:
 *   - `$icon`     icono FontAwesome del título, sin el prefijo `fa-solid`.
 *   - `$title`    título de la pantalla (se escapa).
 *   - `$subtitle` HTML de apoyo bajo el título. Es contenido de la PROPIA vista
 *                 (literales con `<strong>`/`<a>`, nunca datos de usuario), por
 *                 eso se pinta tal cual; si algún día llevara un dato, habría
 *                 que escaparlo en el llamante.
 *   - `$actions`  HTML opcional de la fila de acciones (botones o el formulario
 *                 de filtro). Vacío = sin fila.
 */
use App\Core\View;

$icon     = (string) ($icon ?? '');
$title    = (string) ($title ?? '');
$subtitle = (string) ($subtitle ?? '');
$actions  = (string) ($actions ?? '');
$reqPath  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($actions === '' && str_starts_with($reqPath, '/admin/settings/')) {
    $actions = '<a class="btn btn-outline-secondary btn-sm app-form-cta" href="/admin/settings">'
        . '<i class="fa-solid fa-arrow-left me-1"></i>Volver a ajustes</a>';
}
?>
<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4 app-page-head">
    <div class="app-page-head-text d-flex align-items-start gap-3">
        <?php if ($icon !== ''): ?>
            <span class="gf-page-head-icon" aria-hidden="true">
                <i class="fa-solid <?= View::escape($icon) ?>"></i>
            </span>
        <?php endif; ?>
        <div>
            <h2 class="h4 fw-bold mb-1 gf-page-head-title"><?= View::escape($title) ?></h2>
            <?php if ($subtitle !== ''): ?>
                <p class="text-muted small mb-0"><?= $subtitle ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($actions !== ''): ?>
        <div class="app-head-actions"><?= $actions ?></div>
    <?php endif; ?>
</div>
