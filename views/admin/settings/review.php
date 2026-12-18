<?php
use App\Core\Csrf;
use App\Core\View;

$isRequired = (bool) ($reviewRequired ?? false);
$isNotify   = (bool) ($reviewNotifyEmail ?? false);
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-user-check',
        'title'    => 'Revisión de formularios',
        'subtitle' => 'Con la revisión activa, un formulario pasa por la bandeja de aprobación antes de publicarse.',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/review" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4 d-flex flex-column gap-3">
                    <div class="p-3 rounded-4 border bg-light-subtle d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="form-check form-switch d-flex align-items-center gap-3 mb-0">
                            <input type="hidden" name="review_required" value="0">
                            <input class="form-check-input mt-0" type="checkbox" role="switch" id="reviewRequiredToggle"
                                   name="review_required" value="1"<?= ($reviewRequired ?? false) ? ' checked' : '' ?>>
                            <label class="form-check-label" for="reviewRequiredToggle">
                                <span class="fw-semibold d-block">Exigir revisión a todos</span>
                                <span class="small text-muted">Los formularios deben aprobarse antes de poder publicarse al público.</span>
                            </label>
                        </div>
                        <span class="app-instance-status <?= $isRequired ? 'is-on' : 'is-off' ?>">
                            <i class="fa-solid <?= $isRequired ? 'fa-shield-halved' : 'fa-lock-open' ?>" aria-hidden="true"></i>
                            <?= $isRequired ? 'Revisión activa' : 'Sin revisión' ?>
                        </span>
                    </div>

                    <div class="p-3 rounded-4 border bg-light-subtle d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="form-check form-switch d-flex align-items-center gap-3 mb-0">
                            <input type="hidden" name="review_notify_email" value="0">
                            <input class="form-check-input mt-0" type="checkbox" role="switch" id="reviewNotifyToggle"
                                   name="review_notify_email" value="1"<?= $isNotify ? ' checked' : '' ?>>
                            <label class="form-check-label" for="reviewNotifyToggle">
                                <span class="fw-semibold d-block">Avisar por correo a los revisores</span>
                                <span class="small text-muted">Envía una notificación por email a quienes tienen permiso de aprobación.</span>
                            </label>
                        </div>
                        <span class="badge <?= $isNotify ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                            <?= $isNotify ? 'Activado' : 'Desactivado' ?>
                        </span>
                    </div>

                    <p class="form-text mb-0">
                        Quien tenga el permiso <code>forms.publish_without_review</code> queda exento; se concede
                        en <a href="/admin/roles" class="link-primary fw-medium text-decoration-none">Roles y permisos</a> (a un rol) o como
                        <strong>permiso extra</strong> de una persona en la pantalla de usuarios.
                    </p>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <a href="/review" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-clipboard-check me-1"></i>Ir a bandeja de revisión
                    </a>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-3">Flujo de publicación</p>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Permiso de aprobación</span>
                            <code>forms.review</code>
                        </div>
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Permiso de exención</span>
                            <code>forms.publish_without_review</code>
                        </div>
                        <div class="list-group-item px-0 py-3">
                            <div class="small fw-semibold mb-1">Separación de pasos</div>
                            <div class="small text-muted">Aprobar deja el formulario listo (<code>approved</code>); el propietario decide cuándo publicarlo.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
