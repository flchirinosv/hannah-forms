<?php
use App\Core\Csrf;
use App\Core\View;

$isChecked = (($webhookSettings['stored_allow_private_hosts'] ?? '') === '1')
    || (($webhookSettings['stored_allow_private_hosts'] ?? '') === '' && !empty($webhookSettings['env_allow_private_hosts']));
$isActive  = !empty($webhookSettings['allow_private_hosts']);
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-satellite-dish',
        'title'    => 'Webhook',
        'subtitle' => 'Controla si los webhooks salientes pueden apuntar a direcciones de red privada o loopback (requiere doble confirmación: instancia y formulario).',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/webhook" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4 d-flex flex-column gap-3">
                    <div class="p-3 rounded-4 border bg-light-subtle d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="form-check form-switch d-flex align-items-center gap-3 mb-0">
                            <input class="form-check-input mt-0" type="checkbox" role="switch" id="webhookAllowPrivate" name="webhook_allow_private_hosts" value="1" <?= $isChecked ? 'checked' : '' ?>>
                            <label class="form-check-label" for="webhookAllowPrivate">
                                <span class="fw-semibold d-block">Permitir hosts de red privada</span>
                                <span class="small text-muted">Habilita destinos en <code>localhost</code>, <code>127.0.0.1</code> y rangos internos RFC1918.</span>
                            </label>
                        </div>
                        <span class="badge <?= $isActive ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success-emphasis' ?>">
                            <?= $isActive ? 'Red local permitida' : 'Solo públicos' ?>
                        </span>
                    </div>

                    <div class="form-text mb-0">
                        Estado efectivo ahora: <strong><?= $isActive ? 'sí (red privada permitida)' : 'no (bloqueado contra SSRF)' ?></strong>.
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-shield-halved me-1 text-primary" aria-hidden="true"></i>Cada formulario debe activar además su propio opt-in.
                    </span>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar ajustes de webhook
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-3">Protección SSRF</p>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Destinos locales</span>
                            <span class="badge <?= $isActive ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success-emphasis' ?>">
                                <?= $isActive ? 'Permitidos' : 'Bloqueados' ?>
                            </span>
                        </div>
                        <div class="list-group-item px-0 py-3">
                            <div class="small fw-semibold mb-1">Doble opt-in</div>
                            <div class="small text-muted">Incluso con esta opción activa, un formulario solo alcanza hosts internos si su propietario lo habilita explícitamente en su ficha.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
