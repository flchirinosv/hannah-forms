<?php
use App\Core\Csrf;
use App\Core\View;

$configured = !empty($mailConfigured);
$secretOk   = !empty($mailSecretAvailable);
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-envelope',
        'title'    => 'Correo (SMTP)',
        'subtitle' => 'El servidor con el que la instancia manda sus correos: avisos de respuesta, invitaciones y'
            . ' recordatorios. Déjalo en blanco para volver al <code>.env</code>.',
    ]) ?>

    <?php if (!$secretOk): ?>
        <div class="alert alert-danger app-alert mb-4" role="status">
            <i class="fa-solid fa-key me-1"></i>
            No hay <code>APP_KEY</code>: no se puede guardar la contraseña cifrada. Genérala con
            <code>php scripts/generate-key.php --write</code> (la contraseña sigue leyéndose del <code>.env</code>).
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/mail" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4 d-flex flex-column gap-4">
                    <div>
                        <p class="app-instance-subhead mb-3">Servidor</p>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label" for="mailHost">Servidor</label>
                                <input type="text" class="form-control" id="mailHost" name="mail_host"
                                       value="<?= View::escape($mailHost ?? '') ?>" placeholder="smtp.gmail.com">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="mailPort">Puerto</label>
                                <input type="number" class="form-control" id="mailPort" name="mail_port"
                                       min="1" max="65535" value="<?= (int) ($mailPort ?? 587) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="mailEncryption">Cifrado</label>
                                <select class="form-select" id="mailEncryption" name="mail_encryption">
                                    <option value="tls" <?= ($mailEncryption ?? '') === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS)</option>
                                    <option value="ssl" <?= ($mailEncryption ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                    <option value="" <?= ($mailEncryption ?? 'tls') === '' ? 'selected' : '' ?>>Ninguno</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="mailTimeout">Espera (s)</label>
                                <input type="number" class="form-control" id="mailTimeout" name="mail_timeout"
                                       min="1" max="120" value="<?= (int) ($mailTimeout ?? 15) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-top">
                        <p class="app-instance-subhead mb-3">Acceso</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="mailUser">Usuario</label>
                                <input type="text" class="form-control" id="mailUser" name="mail_user"
                                       value="<?= View::escape($mailUser ?? '') ?>" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="mailPassword">
                                    Contraseña
                                    <?php if (!empty($mailPasswordStored)): ?>
                                        <span class="badge bg-success-subtle text-success-emphasis ms-1">guardada</span>
                                    <?php endif; ?>
                                </label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="mailPassword" name="mail_password"
                                           value="" autocomplete="new-password"
                                           placeholder="<?= !empty($mailPasswordStored) ? 'Déjalo vacío para no cambiarla' : 'Contraseña del servidor' ?>">
                                    <button type="button" class="btn btn-outline-secondary app-pwd-toggle" data-vf-toggle-password="#mailPassword" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <?php if (!empty($mailPasswordStored)): ?>
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" id="mailClearPassword" name="clear_password" value="1">
                                        <label class="form-check-label small" for="mailClearPassword">Borrar la contraseña guardada</label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-top">
                        <p class="app-instance-subhead mb-3">Remitente</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="mailFromAddress">Dirección</label>
                                <input type="email" class="form-control" id="mailFromAddress" name="mail_from_address"
                                       value="<?= View::escape($mailFromAddress ?? '') ?>" placeholder="no-reply@tudominio.com">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="mailFromName">Nombre</label>
                                <input type="text" class="form-control" id="mailFromName" name="mail_from_name"
                                       value="<?= View::escape($mailFromName ?? '') ?>" placeholder="<?= View::escape($brandName ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-lock me-1 text-primary" aria-hidden="true"></i>La contraseña SMTP se almacena cifrada en base de datos.
                    </span>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar correo
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <p class="app-instance-subhead mb-0">Estado del servicio</p>
                        <span class="app-instance-status <?= $configured ? 'is-on' : 'is-off' ?>">
                            <i class="fa-solid <?= $configured ? 'fa-plug-circle-check' : 'fa-plug-circle-xmark' ?>" aria-hidden="true"></i>
                            <?= $configured ? 'Configurado' : 'Sin configurar' ?>
                        </span>
                    </div>
                    <?php if (!$configured): ?>
                        <p class="small text-muted mb-0">
                            No hay ningún servidor configurado, así que los correos no se envían (la app funciona igual: solo no salen los avisos).
                        </p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                                <span class="small fw-semibold">Host</span>
                                <code><?= View::escape((string) ($mailHost ?? '')) ?>:<?= (int) ($mailPort ?? 587) ?></code>
                            </div>
                            <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                                <span class="small fw-semibold">Cifrado</span>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis text-uppercase"><?= View::escape((string) ($mailEncryption ?: 'ninguno')) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-2">Probar el envío</p>
                    <p class="text-muted small mb-3">
                        Guarda primero y luego manda un correo de prueba. Si no pones destino, se envía a tu propio correo.
                    </p>
                    <form method="post" action="/admin/settings/mail/test" class="d-flex flex-column gap-3">
                        <?= Csrf::field() ?>
                        <div>
                            <label class="form-label visually-hidden" for="mailTestTo">Destino de la prueba</label>
                            <input type="email" class="form-control" id="mailTestTo" name="test_to"
                                   placeholder="A quién (vacío = tu correo)">
                        </div>
                        <button type="submit" class="btn btn-outline-primary app-form-cta w-100" <?= !$configured ? 'disabled' : '' ?>>
                            <i class="fa-solid fa-paper-plane me-1"></i>Enviar prueba
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
