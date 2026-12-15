<?php
use App\Core\Csrf;
use App\Core\View;

$configured = !empty($turnstile['configured']);
$secretOk   = !empty($secretAvailable);
$hasSite    = ($turnstile['stored_site_key'] ?? '') !== '' || ($turnstile['env_site_key'] ?? '') !== '';
$hasSecret  = !empty($turnstile['secret_stored']) || $configured;
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-shield-halved',
        'title'    => 'Anti-bot (Cloudflare Turnstile)',
        'subtitle' => 'Claves con las que se verifica que quien responde no es un robot. Cada formulario'
            . ' decide si lo usa; déjalas en blanco para volver al <code>.env</code>.',
    ]) ?>

    <?php if (!$secretOk): ?>
        <div class="alert alert-danger app-alert mb-4" role="status">
            <i class="fa-solid fa-key me-1"></i>
            No hay <code>APP_KEY</code>: no se puede guardar la secret key cifrada. Genérala con
            <code>php scripts/generate-key.php --write</code> (la secret del <code>.env</code> se sigue leyendo).
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/turnstile" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label" for="turnstileSiteKey">
                            <i class="fa-solid fa-code me-1 text-primary" aria-hidden="true"></i>Site key
                        </label>
                        <input type="text" class="form-control font-monospace" id="turnstileSiteKey" name="turnstile_site_key"
                               value="<?= View::escape($turnstile['stored_site_key'] ?? '') ?>"
                               placeholder="<?= View::escape(($turnstile['env_site_key'] ?? '') !== '' ? $turnstile['env_site_key'] : '0x4AAAAAAA…') ?>"
                               autocomplete="off">
                        <div class="form-text">
                            Pública: viaja en el HTML del widget.<?= ($turnstile['env_site_key'] ?? '') !== '' ? ' Sin fila manda el <code>.env</code>.' : '' ?>
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="turnstileSecret">
                            <i class="fa-solid fa-key me-1 text-primary" aria-hidden="true"></i>Secret key
                            <?php if (!empty($turnstile['secret_stored'])): ?>
                                <span class="badge bg-success-subtle text-success-emphasis ms-1">guardada</span>
                            <?php endif; ?>
                        </label>
                        <div class="input-group">
                            <input type="password" class="form-control font-monospace" id="turnstileSecret" name="turnstile_secret"
                                   value="" autocomplete="new-password"
                                   placeholder="<?= !empty($turnstile['secret_stored']) ? 'Déjala vacía para no cambiarla' : 'Secret key de siteverify' ?>">
                            <button type="button" class="btn btn-outline-secondary app-pwd-toggle" data-vf-toggle-password="#turnstileSecret" aria-label="Mostrar secret key" aria-pressed="false" title="Mostrar secret key">
                                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <?php if (!empty($turnstile['secret_stored'])): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="turnstileClearSecret" name="clear_secret" value="1">
                                <label class="form-check-label small" for="turnstileClearSecret">Borrar la secret key guardada</label>
                            </div>
                        <?php endif; ?>
                        <div class="form-text">
                            Privada: se guarda cifrada y no se vuelve a mostrar. Se necesitan <strong>las dos</strong> claves.
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-lock me-1 text-primary" aria-hidden="true"></i>La secret key se almacena cifrada con <code>APP_KEY</code>.
                    </span>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar claves
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <p class="app-instance-subhead mb-0">Estado del anti-bot</p>
                        <span class="app-instance-status <?= $configured ? 'is-on' : 'is-off' ?>">
                            <i class="fa-solid <?= $configured ? 'fa-shield' : 'fa-shield-halved' ?>" aria-hidden="true"></i>
                            <?= $configured ? 'Configurado' : 'Sin configurar' ?>
                        </span>
                    </div>

                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Site key</span>
                            <span class="badge <?= $hasSite ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                <?= $hasSite ? 'Presente' : 'Falta' ?>
                            </span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Secret key</span>
                            <span class="badge <?= $hasSecret ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                <?= $hasSecret ? 'Guardada' : 'Falta' ?>
                            </span>
                        </div>
                        <div class="list-group-item px-0 py-3">
                            <div class="small text-muted">
                                <?= $configured
                                    ? 'Los formularios con Turnstile activado verificarán cada envío antes del rate limit.'
                                    : 'Sin claves, los formularios que tengan el anti-bot encendido no se sirven al público (el resto funciona normal).' ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
