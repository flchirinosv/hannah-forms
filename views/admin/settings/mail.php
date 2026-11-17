<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-envelope',
        'title'    => 'Correo (SMTP)',
        'subtitle' => 'El servidor con el que la instancia manda sus correos: avisos de respuesta, invitaciones y'
            . ' recordatorios de una lista. Déjalo en blanco para volver al <code>.env</code>.',
    ]) ?>

    <div class="row g-3">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="app-instance-head">
                        <span class="app-instance-head-icon"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
                        <div class="flex-grow-1">
                            <h3 class="app-instance-head-title">Correo (SMTP)</h3>
                            <p class="app-instance-head-sub">
                                El servidor con el que la instancia manda sus correos: avisos de respuesta, invitaciones y
                                recordatorios de una lista. Déjalo en blanco para volver al <code>.env</code>.
                            </p>
                        </div>
                        <span class="app-instance-status <?= empty($mailConfigured) ? 'is-off' : 'is-on' ?>">
                            <i class="fa-solid <?= empty($mailConfigured) ? 'fa-plug-circle-xmark' : 'fa-plug-circle-check' ?>" aria-hidden="true"></i>
                            <?= empty($mailConfigured) ? 'Sin configurar' : 'Configurado' ?>
                        </span>
                    </div>

                    <?php if (empty($mailConfigured)): ?>
                        <div class="alert alert-warning app-alert mb-3" role="status">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                            No hay ningún servidor configurado, así que los correos no se envían (la app funciona igual:
                            solo no salen los avisos).
                        </div>
                    <?php endif; ?>
                    <?php if (empty($mailSecretAvailable)): ?>
                        <div class="alert alert-danger app-alert mb-3" role="status">
                            <i class="fa-solid fa-key me-1"></i>
                            No hay <code>APP_KEY</code>: no se puede guardar la contraseña cifrada. Genérala con
                            <code>php scripts/generate-key.php --write</code> (la contraseña sigue leyéndose del <code>.env</code>).
                        </div>
                    <?php endif; ?>

                    <form method="post" action="/admin/settings/mail">
                        <?= Csrf::field() ?>

                        <p class="app-instance-subhead">Servidor</p>
                        <div class="row g-3">
                            <div class="col-lg-5">
                                <label class="form-label" for="mailHost">Servidor</label>
                                <input type="text" class="form-control" id="mailHost" name="mail_host"
                                       value="<?= View::escape($mailHost ?? '') ?>" placeholder="smtp.gmail.com">
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label" for="mailPort">Puerto</label>
                                <input type="number" class="form-control" id="mailPort" name="mail_port"
                                       min="1" max="65535" value="<?= (int) ($mailPort ?? 587) ?>">
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label" for="mailEncryption">Cifrado</label>
                                <select class="form-select" id="mailEncryption" name="mail_encryption">
                                    <option value="tls" <?= ($mailEncryption ?? '') === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS)</option>
                                    <option value="ssl" <?= ($mailEncryption ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                                    <option value="" <?= ($mailEncryption ?? 'tls') === '' ? 'selected' : '' ?>>Ninguno</option>
                                </select>
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label" for="mailTimeout">Espera (s)</label>
                                <input type="number" class="form-control" id="mailTimeout" name="mail_timeout"
                                       min="1" max="120" value="<?= (int) ($mailTimeout ?? 15) ?>">
                            </div>
                        </div>

                        <p class="app-instance-subhead mt-4">Acceso</p>
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <label class="form-label" for="mailUser">Usuario</label>
                                <input type="text" class="form-control" id="mailUser" name="mail_user"
                                       value="<?= View::escape($mailUser ?? '') ?>" autocomplete="off">
                            </div>
                            <div class="col-lg-6">
                                <label class="form-label" for="mailPassword">
                                    Contraseña
                                    <?php if (!empty($mailPasswordStored)): ?>
                                        <span class="badge bg-success-subtle text-success-emphasis ms-1">guardada</span>
                                    <?php endif; ?>
                                </label>
                                <input type="password" class="form-control" id="mailPassword" name="mail_password"
                                       value="" autocomplete="new-password"
                                       placeholder="<?= !empty($mailPasswordStored) ? 'Déjalo vacío para no cambiarla' : 'Contraseña del servidor' ?>">
                                <?php if (!empty($mailPasswordStored)): ?>
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" id="mailClearPassword" name="clear_password" value="1">
                                        <label class="form-check-label small" for="mailClearPassword">Borrar la contraseña guardada</label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <p class="app-instance-subhead mt-4">Remitente</p>
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <label class="form-label" for="mailFromAddress">Dirección</label>
                                <input type="email" class="form-control" id="mailFromAddress" name="mail_from_address"
                                       value="<?= View::escape($mailFromAddress ?? '') ?>" placeholder="no-reply@tudominio.com">
                            </div>
                            <div class="col-lg-6">
                                <label class="form-label" for="mailFromName">Nombre</label>
                                <input type="text" class="form-control" id="mailFromName" name="mail_from_name"
                                       value="<?= View::escape($mailFromName ?? '') ?>" placeholder="<?= View::escape($brandName ?? '') ?>">
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary app-btn-primary">
                                <i class="fa-solid fa-floppy-disk me-1"></i>Guardar correo
                            </button>
                        </div>
                    </form>

                    <div class="app-instance-subpanel mt-4">
                        <p class="app-instance-subhead">Probar el envío</p>
                        <p class="text-muted small mb-2">
                            Guarda primero y luego manda un correo de prueba. Si no pones destino, se manda a tu propio correo.
                        </p>
                        <form method="post" action="/admin/settings/mail/test" class="row g-2 align-items-end">
                            <?= Csrf::field() ?>
                            <div class="col-lg-6">
                                <label class="form-label visually-hidden" for="mailTestTo">Destino de la prueba</label>
                                <input type="email" class="form-control" id="mailTestTo" name="test_to"
                                       placeholder="A quién (vacío = tu correo)">
                            </div>
                            <div class="col-lg-6 d-flex justify-content-end">
                                <button type="submit" class="btn btn-outline-primary app-form-cta" <?= empty($mailConfigured) ? 'disabled' : '' ?>>
                                    <i class="fa-solid fa-paper-plane me-1"></i>Enviar prueba
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
