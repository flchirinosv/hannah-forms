<?php
use App\Core\Csrf;
use App\Core\View;

$effCreate = (int) ($dashboardLimits['create_per_hour'] ?? 30);
$effExport = (int) ($dashboardLimits['export_per_hour'] ?? 120);
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-gauge-high',
        'title'    => 'Cupos del dashboard',
        'subtitle' => 'Límites por usuario autenticado y por hora. Protegen la cuenta, no la IP.'
            . ' Vacíalos para volver al <code>.env</code>.',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/dashboard-limits" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label" for="dashCreatePerHour">
                                <i class="fa-solid fa-file-circle-plus me-1 text-primary" aria-hidden="true"></i>Formularios creados
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="dashCreatePerHour" name="dash_create_per_hour"
                                       min="1" value="<?= View::escape($dashboardLimits['stored_create_per_hour'] ?? '') ?>"
                                       placeholder="<?= View::escape((string) ($dashboardLimits['env_create_per_hour'] ?? 30)) ?>">
                                <span class="input-group-text">/ hora</span>
                            </div>
                            <div class="form-text">
                                Efectivo ahora: <strong><?= $effCreate ?>/h</strong> por cuenta.
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="dashExportPerHour">
                                <i class="fa-solid fa-file-export me-1 text-primary" aria-hidden="true"></i>Exportaciones
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="dashExportPerHour" name="dash_export_per_hour"
                                       min="1" value="<?= View::escape($dashboardLimits['stored_export_per_hour'] ?? '') ?>"
                                       placeholder="<?= View::escape((string) ($dashboardLimits['env_export_per_hour'] ?? 120)) ?>">
                                <span class="input-group-text">/ hora</span>
                            </div>
                            <div class="form-text">
                                Efectivo ahora: <strong><?= $effExport ?>/h</strong> por cuenta (CSV y JSON).
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-clock-rotate-left me-1 text-primary" aria-hidden="true"></i>Ventana deslizante de 1 hora por usuario autenticado.
                    </span>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar cupos
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-3">Cupos efectivos</p>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Creación de formularios</span>
                            <span class="badge bg-primary-subtle text-primary"><?= $effCreate ?>/h</span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Exportaciones CSV / JSON</span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis"><?= $effExport ?>/h</span>
                        </div>
                        <div class="list-group-item px-0 py-3">
                            <div class="small text-muted">Al alcanzar el cupo, la cuenta espera al cierre de la ventana sin afectar a otros usuarios de la misma red.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
