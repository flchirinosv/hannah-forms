<?php
use App\Controllers\AuthController;
use App\Core\Csrf;
use App\Core\View;

$isOpen = (bool) ($registrationEnabled ?? false);
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-globe',
        'title'    => 'Registro público',
        'subtitle' => 'Controla la puerta de <code>/register</code>. Con ella cerrada, las cuentas se crean'
            . ' únicamente desde la pantalla de usuarios del panel.',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" id="instance"
                 data-csrf="<?= View::escape(Csrf::token()) ?>"
                 data-registration-endpoint="/admin/settings/registration">
                <div class="card-body p-4 d-flex flex-column gap-3">
                    <div class="p-3 rounded-4 border bg-light-subtle d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="form-check form-switch d-flex align-items-center gap-3 mb-0">
                            <input type="checkbox" role="switch" class="form-check-input mt-0" id="registrationToggle"
                                   <?= ($registrationEnabled ?? false) ? 'checked' : '' ?>
                                   aria-describedby="registrationHint">
                            <label class="form-check-label" for="registrationToggle">
                                <span class="fw-semibold d-block" data-role="registration-state">
                                    <?= $isOpen ? 'Registro público abierto' : 'Registro público cerrado' ?>
                                </span>
                                <span class="small text-muted">
                                    Permite que cualquier visitante cree su propia cuenta desde la portada y el login.
                                </span>
                            </label>
                        </div>
                        <span class="app-instance-status <?= $isOpen ? 'is-on' : 'is-off' ?>">
                            <i class="fa-solid <?= $isOpen ? 'fa-lock-open' : 'fa-lock' ?>" aria-hidden="true"></i>
                            <?= $isOpen ? 'Abierto' : 'Cerrado' ?>
                        </span>
                    </div>

                    <p class="form-text mb-0" id="registrationHint" role="status"></p>
                </div>
                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-bolt me-1 text-primary" aria-hidden="true"></i>El interruptor guarda automáticamente al cambiarlo.
                    </span>
                    <a href="/admin" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-users me-1"></i>Gestionar usuarios
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-3">Resumen del acceso</p>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Ruta pública</span>
                            <code>/register</code>
                        </div>
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Rol inicial</span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis">user</span>
                        </div>
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Mínimo de contraseña</span>
                            <span class="small text-muted"><?= (int) AuthController::PASSWORD_MIN ?> caracteres</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= View::asset('js/dashboard.js') ?>" defer></script>
