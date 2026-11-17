<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-globe',
        'title'    => 'Registro público',
        'subtitle' => 'La puerta de <code>/register</code>. Con ella cerrada, las cuentas se crean'
            . ' desde la pantalla de usuarios del panel.',
    ]) ?>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" id="instance"
                 data-csrf="<?= View::escape(Csrf::token()) ?>"
                 data-registration-endpoint="/admin/settings/registration">
                <div class="card-body">
                    <div class="app-instance-head">
                        <span class="app-instance-head-icon"><i class="fa-solid fa-globe" aria-hidden="true"></i></span>
                        <div>
                            <h3 class="app-instance-head-title">Acceso de cualquiera</h3>
                            <p class="app-instance-head-sub">
                                La puerta de <code>/register</code>. Con ella cerrada, las cuentas se crean
                                desde la pantalla de usuarios de este panel.
                            </p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="form-check form-switch d-flex align-items-center gap-2 mb-0">
                            <input type="checkbox" role="switch" class="form-check-input" id="registrationToggle"
                                   <?= ($registrationEnabled ?? false) ? 'checked' : '' ?>
                                   aria-describedby="registrationHint">
                            <label class="form-check-label fw-semibold" for="registrationToggle">
                                <span data-role="registration-state">
                                    <?= ($registrationEnabled ?? false) ? 'Registro público abierto' : 'Registro público cerrado' ?>
                                </span>
                            </label>
                        </div>
                        <span class="app-instance-status <?= ($registrationEnabled ?? false) ? 'is-on' : 'is-off' ?>">
                            <i class="fa-solid <?= ($registrationEnabled ?? false) ? 'fa-lock-open' : 'fa-lock' ?>" aria-hidden="true"></i>
                            <?= ($registrationEnabled ?? false) ? 'Abierto' : 'Cerrado' ?>
                        </span>
                    </div>
                    <p class="form-text mb-0 mt-2" id="registrationHint" role="status"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= View::asset('js/dashboard.js') ?>" defer></script>
