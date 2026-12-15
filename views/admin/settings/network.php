<?php
use App\Core\Csrf;
use App\Core\View;

$isProxy      = (($networkSettings['stored_trust_proxy'] ?? '') === '1')
    || (($networkSettings['stored_trust_proxy'] ?? '') === '' && !empty($networkSettings['env_trust_proxy']));
$effFrame     = (string) ($networkSettings['frame_options'] ?? $networkSettings['env_frame_options'] ?? 'DENY');
$effAllowlist = trim((string) ($networkSettings['redirect_allowlist'] ?? $networkSettings['env_redirect_allowlist'] ?? ''));
$effCsp       = trim((string) ($networkSettings['csp_policy'] ?? $networkSettings['env_csp_policy'] ?? ''));
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-network-wired',
        'title'    => 'Red, proxy y cabeceras',
        'subtitle' => 'Configura <code>TRUST_PROXY</code>, <code>APP_REDIRECT_ALLOWLIST</code>, <code>X-Frame-Options</code>'
            . ' y <code>Content-Security-Policy</code>. Vacíalos para volver al <code>.env</code>.',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/network" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4 d-flex flex-column gap-4">
                    <div class="p-3 rounded-4 border bg-light-subtle d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="form-check form-switch d-flex align-items-center gap-3 mb-0">
                            <input class="form-check-input mt-0" type="checkbox" role="switch" id="trustProxy" name="trust_proxy" value="1" <?= $isProxy ? 'checked' : '' ?>>
                            <label class="form-check-label" for="trustProxy">
                                <span class="fw-semibold d-block">Confiar en proxy (<code>TRUST_PROXY</code>)</span>
                                <span class="small text-muted">Lee la IP y esquema reales desde <code>X-Forwarded-For</code> y <code>X-Forwarded-Proto</code>.</span>
                            </label>
                        </div>
                        <span class="badge <?= $isProxy ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                            <?= $isProxy ? 'Activo' : 'Sin proxy' ?>
                        </span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="redirectAllowlist">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1 text-primary" aria-hidden="true"></i>Allowlist de redirección externa
                            </label>
                            <input type="text" class="form-control" id="redirectAllowlist" name="redirect_allowlist"
                                   value="<?= View::escape($networkSettings['stored_redirect_allowlist'] ?? '') ?>"
                                   placeholder="<?= View::escape((string) ($networkSettings['env_redirect_allowlist'] ?? 'ejemplo.com, intranet.local')) ?>">
                            <div class="form-text">Dominios separados por coma. Vacío = redirecciones externas bloqueadas.</div>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label" for="frameOptions">
                                <i class="fa-regular fa-window-maximize me-1 text-primary" aria-hidden="true"></i>X-Frame-Options
                            </label>
                            <select class="form-select" id="frameOptions" name="frame_options">
                                <option value="" <?= ($networkSettings['stored_frame_options'] ?? '') === '' ? 'selected' : '' ?>>Por defecto (<?= View::escape((string) ($networkSettings['env_frame_options'] ?? 'SAMEORIGIN')) ?>)</option>
                                <option value="DENY" <?= ($networkSettings['stored_frame_options'] ?? '') === 'DENY' ? 'selected' : '' ?>>DENY</option>
                                <option value="SAMEORIGIN" <?= ($networkSettings['stored_frame_options'] ?? '') === 'SAMEORIGIN' ? 'selected' : '' ?>>SAMEORIGIN</option>
                            </select>
                            <div class="form-text">Para embeber en iframe usa <code>SAMEORIGIN</code>.</div>
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="cspPolicy">
                            <i class="fa-solid fa-shield-halved me-1 text-primary" aria-hidden="true"></i>Content-Security-Policy global
                        </label>
                        <textarea class="form-control font-monospace small" id="cspPolicy" name="csp_policy" rows="3" placeholder="<?= View::escape((string) ($networkSettings['env_csp_policy'] ?? '')) ?>"><?= View::escape($networkSettings['stored_csp_policy'] ?? '') ?></textarea>
                        <div class="form-text">Vacío = usa el valor por defecto del servidor. El formulario público puede aplicar su propia política.</div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-circle-info me-1 text-primary" aria-hidden="true"></i>Las cabeceras se aplican en las siguientes peticiones HTTP.
                    </span>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar ajustes de red
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-3">Cabeceras y red activas</p>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Proxy inverso</span>
                            <span class="badge <?= $isProxy ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                <?= $isProxy ? 'Confiable' : 'Directo' ?>
                            </span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">X-Frame-Options</span>
                            <code><?= View::escape($effFrame !== '' ? $effFrame : 'ninguna') ?></code>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Redirecciones</span>
                            <span class="badge <?= $effAllowlist !== '' ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                <?= $effAllowlist !== '' ? 'Allowlist activa' : 'Bloqueadas' ?>
                            </span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">CSP global</span>
                            <span class="badge <?= $effCsp !== '' ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' ?>">
                                <?= $effCsp !== '' ? 'Activa' : 'Vacía' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
