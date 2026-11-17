<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-user-check',
        'title'    => 'Revisión de formularios',
        'subtitle' => 'Con la revisión activa, un formulario pasa por la bandeja antes de publicarse.',
    ]) ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <form method="post" action="/admin/settings/review" class="h-100 d-flex flex-column">
                    <?= Csrf::field() ?>
                    <div class="card-body">
                        <div class="app-instance-head">
                            <span class="app-instance-head-icon"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
                            <div>
                                <h3 class="app-instance-head-title">Revisión de formularios</h3>
                                <p class="app-instance-head-sub">
                                    Con la revisión activa, un formulario pasa por la bandeja antes de publicarse.
                                </p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-3">
                            <div class="form-check form-switch mb-0">
                                <input type="hidden" name="review_required" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="reviewRequiredToggle"
                                       name="review_required" value="1"<?= ($reviewRequired ?? false) ? ' checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="reviewRequiredToggle">Exigir revisión a todos</label>
                            </div>
                            <span class="app-instance-status <?= ($reviewRequired ?? false) ? 'is-on' : 'is-off' ?>">
                                <i class="fa-solid <?= ($reviewRequired ?? false) ? 'fa-lock-open' : 'fa-lock' ?>" aria-hidden="true"></i>
                                <?= ($reviewRequired ?? false) ? 'Revisión activa' : 'Sin revisión' ?>
                            </span>
                        </div>
                        <div class="form-check form-switch">
                            <input type="hidden" name="review_notify_email" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="reviewNotifyToggle"
                                   name="review_notify_email" value="1"<?= ($reviewNotifyEmail ?? false) ? ' checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="reviewNotifyToggle">Avisar por correo a los revisores</label>
                        </div>
                        <p class="form-text mb-0 mt-2">
                            Quien tenga el permiso <code>forms.publish_without_review</code> queda exento; se concede
                            en <a href="/admin/roles">Roles y permisos</a> (a un rol) o como
                            <strong>permiso extra</strong> de una persona, en la pantalla de usuarios.
                        </p>
                    </div>
                    <div class="card-footer bg-white border-0 d-flex justify-content-end mt-auto">
                        <button type="submit" class="btn btn-primary app-btn-primary">
                            <i class="fa-solid fa-floppy-disk me-1"></i>Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
