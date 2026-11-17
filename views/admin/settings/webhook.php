<?php
use App\Core\Csrf;
use App\Core\View;
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-satellite-dish',
        'title'    => 'Webhook',
        'subtitle' => 'Permitir que los webhooks apunten a la red local (dos opt-ins: este y el del formulario).',
    ]) ?>

    <div class="row g-3">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="app-instance-head">
                        <span class="app-instance-head-icon"><i class="fa-solid fa-satellite-dish" aria-hidden="true"></i></span>
                        <div>
                            <h3 class="app-instance-head-title">Webhook</h3>
                            <p class="app-instance-head-sub">
                                Permitir que los webhooks apunten a la red local (dos opt-ins: este y el del formulario).
                            </p>
                        </div>
                    </div>

                    <form method="post" action="/admin/settings/webhook">
                        <?= Csrf::field() ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="webhookAllowPrivate" name="webhook_allow_private_hosts" value="1" <?= (($webhookSettings['stored_allow_private_hosts'] ?? '') === '1') || (($webhookSettings['stored_allow_private_hosts'] ?? '') === '' && !empty($webhookSettings['env_allow_private_hosts'])) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="webhookAllowPrivate">Permitir hosts de red privada</label>
                        </div>
                        <div class="form-text">Efectivo ahora: <strong><?= !empty($webhookSettings['allow_private_hosts']) ? 'sí' : 'no' ?></strong>.</div>
                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary app-btn-primary">
                                <i class="fa-solid fa-floppy-disk me-1"></i>Guardar ajustes de webhook
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
