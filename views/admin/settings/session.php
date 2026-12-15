<?php
use App\Core\Csrf;
use App\Core\View;

$effName     = (string) ($sessionSettings['name'] ?? $sessionSettings['env_name'] ?? 'vanillaforms_session');
$effLifetime = (int) ($sessionSettings['lifetime'] ?? $sessionSettings['env_lifetime'] ?? 7200);
$effSamesite = (string) ($sessionSettings['samesite'] ?? $sessionSettings['env_samesite'] ?? 'Lax');
$isSecure    = (($sessionSettings['stored_secure'] ?? '') === '1') || (($sessionSettings['stored_secure'] ?? '') === '' && !empty($sessionSettings['env_secure']));
$isHttpOnly  = (($sessionSettings['stored_httponly'] ?? '') === '1') || (($sessionSettings['stored_httponly'] ?? '') === '' && !empty($sessionSettings['env_httponly']));
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-cookie-bite',
        'title'    => 'Sesión y seguridad de cookies',
        'subtitle' => 'Nombre, duración, <code>Secure</code>, <code>HttpOnly</code> y <code>SameSite</code>.'
            . ' Vacíalos para volver al <code>.env</code>; los cambios afectan a las nuevas sesiones.',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/session" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4 d-flex flex-column gap-4">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="sessionName">
                                <i class="fa-solid fa-tag me-1 text-primary" aria-hidden="true"></i>Nombre de la cookie
                            </label>
                            <input type="text" class="form-control" id="sessionName" name="session_name"
                                   value="<?= View::escape($sessionSettings['stored_name'] ?? '') ?>"
                                   placeholder="<?= View::escape((string) ($sessionSettings['env_name'] ?? 'vanillaforms_session')) ?>">
                            <div class="form-text">Solo letras, números y guion bajo.</div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="sessionLifetime">
                                <i class="fa-regular fa-clock me-1 text-primary" aria-hidden="true"></i>Duración (segundos)
                            </label>
                            <input type="number" class="form-control" id="sessionLifetime" name="session_lifetime"
                                   min="60" value="<?= View::escape($sessionSettings['stored_lifetime'] ?? '') ?>"
                                   placeholder="<?= View::escape((string) ($sessionSettings['env_lifetime'] ?? 7200)) ?>">
                            <div class="form-text">Mínimo 60 s (actual: <strong><?= $effLifetime ?> s</strong>).</div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="sessionSamesite">
                                <i class="fa-solid fa-shield me-1 text-primary" aria-hidden="true"></i>SameSite
                            </label>
                            <select class="form-select" id="sessionSamesite" name="session_samesite">
                                <option value="" <?= ($sessionSettings['stored_samesite'] ?? '') === '' ? 'selected' : '' ?>>Por defecto (<?= View::escape((string) ($sessionSettings['env_samesite'] ?? 'Lax')) ?>)</option>
                                <option value="Lax" <?= ($sessionSettings['stored_samesite'] ?? '') === 'Lax' ? 'selected' : '' ?>>Lax</option>
                                <option value="Strict" <?= ($sessionSettings['stored_samesite'] ?? '') === 'Strict' ? 'selected' : '' ?>>Strict</option>
                                <option value="None" <?= ($sessionSettings['stored_samesite'] ?? '') === 'None' ? 'selected' : '' ?>>None</option>
                            </select>
                            <div class="form-text"><code>None</code> requiere <code>Secure</code>.</div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 border bg-light-subtle h-100">
                                <div class="form-check form-switch d-flex align-items-start gap-3 mb-0">
                                    <input class="form-check-input mt-1" type="checkbox" role="switch" id="sessionSecure" name="session_secure" value="1" <?= $isSecure ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="sessionSecure">
                                        <span class="fw-semibold d-block">Secure (solo HTTPS)</span>
                                        <span class="small text-muted">Envía la cookie únicamente sobre conexiones cifradas HTTPS.</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 rounded-4 border bg-light-subtle h-100">
                                <div class="form-check form-switch d-flex align-items-start gap-3 mb-0">
                                    <input class="form-check-input mt-1" type="checkbox" role="switch" id="sessionHttpOnly" name="session_httponly" value="1" <?= $isHttpOnly ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="sessionHttpOnly">
                                        <span class="fw-semibold d-block">HttpOnly</span>
                                        <span class="small text-muted">Impide que scripts del navegador lean la cookie de sesión.</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-circle-info me-1 text-primary" aria-hidden="true"></i>Se aplica al iniciar nuevas sesiones.
                    </span>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar sesión
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-3">Política de cookies activa</p>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Cookie</span>
                            <code><?= View::escape($effName) ?></code>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Duración</span>
                            <span class="small text-muted"><?= number_format($effLifetime) ?> s (<?= (int) round($effLifetime / 60) ?> min)</span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">SameSite</span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis"><?= View::escape($effSamesite) ?></span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Secure / HttpOnly</span>
                            <span class="d-inline-flex gap-1">
                                <span class="badge <?= $isSecure ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                    <?= $isSecure ? 'HTTPS' : 'HTTP/S' ?>
                                </span>
                                <span class="badge <?= $isHttpOnly ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' ?>">
                                    <?= $isHttpOnly ? 'HttpOnly' : 'Sin HttpOnly' ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
