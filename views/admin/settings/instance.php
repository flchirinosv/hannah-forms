<?php
use App\Core\Clock;
use App\Core\Csrf;
use App\Core\PublicUrl;
use App\Core\View;

$effectiveUrl    = ($instancePublicUrl ?? '') !== '' ? (string) $instancePublicUrl : PublicUrl::base();
$urlFromPanel    = ($instancePublicUrl ?? '') !== '';
$effectiveTz     = ($instanceTimezone ?? '') !== '' ? (string) $instanceTimezone : (string) ($envTimezone ?? 'America/Caracas');
$tzFromPanel     = ($instanceTimezone ?? '') !== '';
$effectiveLocale = ($instanceLocale ?? '') !== '' ? (string) $instanceLocale : (string) ($envLocale ?? 'es');
$localeFromPanel = ($instanceLocale ?? '') !== '';
$localeLabel     = $effectiveLocale === 'en' ? 'Inglés (en)' : 'Español (es)';
$nowLocal        = Clock::format(gmdate('Y-m-d H:i:s'), 'd/m/Y H:i');
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-earth-americas',
        'title'    => 'Identidad operativa',
        'subtitle' => 'La dirección con la que se comparten los formularios, la zona horaria con la que se ven'
            . ' las fechas y el idioma por defecto. Deja un campo en blanco para volver al <code>.env</code>.',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/instance" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4 d-flex flex-column gap-4">
                    <div class="gf-setting-row">
                        <label class="form-label" for="instancePublicUrl">
                            <i class="fa-solid fa-link me-1 text-primary" aria-hidden="true"></i>URL pública
                        </label>
                        <div class="input-group">
                            <span class="input-group-text app-input-icon"><i class="fa-solid fa-globe"></i></span>
                            <input type="url" class="form-control" id="instancePublicUrl" name="instance_public_url"
                                   value="<?= View::escape($instancePublicUrl ?? '') ?>"
                                   placeholder="<?= View::escape(($envPublicUrl ?? '') !== '' ? $envPublicUrl : 'https://formularios.tudominio.com') ?>">
                        </div>
                        <div class="form-text">
                            Se usa en el enlace copiado, el código QR y el embed.<?= ($envPublicUrl ?? '') !== '' ? ' Sin valor guardado manda el <code>.env</code>.' : ' Vacía se deduce automáticamente de cada petición.' ?>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="instanceTimezone">
                                <i class="fa-regular fa-clock me-1 text-primary" aria-hidden="true"></i>Zona horaria
                            </label>
                            <div class="input-group">
                                <span class="input-group-text app-input-icon"><i class="fa-solid fa-clock"></i></span>
                                <select class="form-select" id="instanceTimezone" name="instance_timezone">
                                    <option value=""<?= ($instanceTimezone ?? '') === '' ? ' selected' : '' ?>>
                                        Por defecto (<?= View::escape($envTimezone ?? 'America/Caracas') ?>)
                                    </option>
                                    <?php foreach (($timezoneOptions ?? []) as $tz): ?>
                                        <option value="<?= View::escape($tz) ?>"<?= ($instanceTimezone ?? '') === $tz ? ' selected' : '' ?>><?= View::escape($tz) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-text">Zona con la que se muestran todas las fechas y horas del sistema.</div>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label" for="instanceLocale">
                                <i class="fa-solid fa-language me-1 text-primary" aria-hidden="true"></i>Idioma por defecto
                            </label>
                            <div class="input-group">
                                <span class="input-group-text app-input-icon"><i class="fa-solid fa-language"></i></span>
                                <select class="form-select" id="instanceLocale" name="instance_locale">
                                    <option value=""<?= ($instanceLocale ?? '') === '' ? ' selected' : '' ?>>
                                        Por defecto (<?= View::escape($envLocale ?? 'es') ?>)
                                    </option>
                                    <option value="es"<?= ($instanceLocale ?? '') === 'es' ? ' selected' : '' ?>>Español</option>
                                    <option value="en"<?= ($instanceLocale ?? '') === 'en' ? ' selected' : '' ?>>Inglés</option>
                                </select>
                            </div>
                            <div class="form-text">Cada formulario puede elegir su propio idioma.</div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-circle-info me-1 text-primary" aria-hidden="true"></i>Los cambios se aplican al instante en toda la instancia.
                    </span>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar identidad
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-3">Configuración activa</p>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="small fw-semibold">URL pública</span>
                                <span class="badge <?= $urlFromPanel ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                    <?= $urlFromPanel ? 'Personalizada' : 'Automática' ?>
                                </span>
                            </div>
                            <div class="small text-muted text-break"><code><?= View::escape($effectiveUrl) ?></code></div>
                        </div>

                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="small fw-semibold">Zona horaria</span>
                                <span class="badge <?= $tzFromPanel ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                    <?= $tzFromPanel ? 'Panel' : 'Por defecto' ?>
                                </span>
                            </div>
                            <div class="small text-muted"><?= View::escape($effectiveTz) ?> · <strong class="text-body"><?= View::escape($nowLocal) ?></strong></div>
                        </div>

                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="small fw-semibold">Idioma público</span>
                                <span class="badge <?= $localeFromPanel ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                    <?= $localeFromPanel ? 'Panel' : 'Por defecto' ?>
                                </span>
                            </div>
                            <div class="small text-muted"><?= View::escape($localeLabel) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
