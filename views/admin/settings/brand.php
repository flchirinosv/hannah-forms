<?php
use App\Core\Brand;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-palette',
        'title'    => 'Marca de la instancia',
        'subtitle' => 'El nombre, el logo, el favicon y los colores con los que se presenta la aplicación en el'
            . ' panel, el inicio de sesión y los formularios publicados.',
    ]) ?>

    <div class="row g-3">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="app-instance-head">
                        <span class="app-instance-head-icon"><i class="fa-solid fa-palette" aria-hidden="true"></i></span>
                        <div>
                            <h3 class="app-instance-head-title">Marca de la instancia</h3>
                            <p class="app-instance-head-sub">
                                El nombre, el logo, el favicon y el color con los que se presenta la aplicación en el
                                panel, el inicio de sesión y los formularios publicados. Deja un campo en blanco para
                                volver al valor por defecto.
                            </p>
                        </div>
                    </div>

                    <form method="post" action="/admin/settings/brand">
                        <?= Csrf::field() ?>
                        <div class="row g-3">
                            <div class="col-lg-5">
                                <label class="form-label" for="instanceName">Nombre</label>
                                <input type="text" class="form-control" id="instanceName" name="instance_name"
                                       maxlength="100" value="<?= View::escape($brandName ?? '') ?>"
                                       placeholder="<?= View::escape(\App\Core\Config::get('app.name', 'VanillaForms')) ?>">
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label" for="instanceColor">Color primario</label>
                                <div class="input-group">
                                    <input type="color" class="form-control form-control-color" id="instanceColor"
                                           value="<?= View::escape($brandColor ?? Brand::DEFAULT_COLOR) ?>"
                                           aria-label="Selector de color" data-vf-color-for="instanceColorText">
                                    <input type="text" class="form-control" id="instanceColorText" name="instance_color"
                                           value="<?= View::escape($brandColorStored ?? '') ?>"
                                           pattern="#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" maxlength="7">
                                </div>
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label invisible" for="brandSaveBtn">Guardar</label>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" id="brandSaveBtn" class="btn btn-primary app-btn-primary">
                                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar marca
                                    </button>
                                </div>
                            </div>
                        </div>

                        <p class="app-instance-subhead mt-4">Colores de la marca</p>
                        <div class="row g-3">
                            <div class="col-lg-3 col-md-4">
                                <label class="form-label" for="instanceGradStart">Degradado: inicio</label>
                                <div class="input-group">
                                    <input type="color" class="form-control form-control-color" id="instanceGradStart"
                                           value="<?= View::escape($brandGradStart ?? $brandColor ?? Brand::DEFAULT_COLOR) ?>"
                                           aria-label="Selector de color" data-vf-color-for="instanceGradStartText">
                                    <input type="text" class="form-control" id="instanceGradStartText" name="instance_color_grad_start"
                                           value="<?= View::escape($brandGradStartStored ?? '') ?>"
                                           pattern="#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" maxlength="7" placeholder="—">
                                </div>
                            </div>
                            <div class="col-lg-3 col-md-4">
                                <label class="form-label" for="instanceGradEnd">Degradado: fin</label>
                                <div class="input-group">
                                    <input type="color" class="form-control form-control-color" id="instanceGradEnd"
                                           value="<?= View::escape($brandGradEnd ?? Brand::DEFAULT_GRAD_END) ?>"
                                           aria-label="Selector de color" data-vf-color-for="instanceGradEndText">
                                    <input type="text" class="form-control" id="instanceGradEndText" name="instance_color_grad_end"
                                           value="<?= View::escape($brandGradEndStored ?? '') ?>"
                                           pattern="#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" maxlength="7" placeholder="—">
                                </div>
                            </div>
                            <div class="col-lg-3 col-md-4">
                                <label class="form-label" for="instanceBg">Fondo de acceso</label>
                                <div class="input-group">
                                    <input type="color" class="form-control form-control-color" id="instanceBg"
                                           value="<?= View::escape($brandBg ?? '#eef1fa') ?>"
                                           aria-label="Selector de color" data-vf-color-for="instanceBgText">
                                    <input type="text" class="form-control" id="instanceBgText" name="instance_color_bg"
                                           value="<?= View::escape($brandBg ?? '') ?>"
                                           pattern="#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" maxlength="7" placeholder="Automático">
                                </div>
                            </div>
                            <div class="col-lg-3 col-md-4">
                                <label class="form-label" for="instanceTextColor">Texto sobre el degradado</label>
                                <div class="input-group">
                                    <input type="color" class="form-control form-control-color" id="instanceTextColor"
                                           value="<?= View::escape($brandText ?? '#ffffff') ?>"
                                           aria-label="Selector de color" data-vf-color-for="instanceTextColorText">
                                    <input type="text" class="form-control" id="instanceTextColorText" name="instance_color_text"
                                           value="<?= View::escape($brandText ?? '') ?>"
                                           pattern="#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" maxlength="7" placeholder="Automático">
                                </div>
                            </div>
                        </div>
                        <div class="form-text mt-2">
                            Formato <code>#rrggbb</code> (o <code>#rgb</code>, que se guarda como
                            <code>#rrggbb</code>). El <strong>fondo de acceso</strong> y el <strong>texto sobre
                            el degradado</strong> en blanco se calculan solos: el fondo cae al degradado de siempre y el
                            texto elige blanco u oscuro según el contraste del inicio del degradado.
                        </div>
                    </form>

                    <hr class="my-4">

                    <p class="app-instance-subhead">Imágenes</p>
                    <div class="row g-4">
                        <div class="col-lg-6 d-flex flex-column">
                            <h4 class="h6 fw-semibold">Logo</h4>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <span class="app-logo-lg">
                                    <?php if (!empty($brandHasLogo) && !empty($brandLogoUrl)): ?>
                                        <img src="<?= View::escape($brandLogoUrl) ?>" alt="" class="app-logo-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </span>
                                <div class="small text-muted">
                                    PNG, JPG, GIF o WEBP. Se muestra en la barra lateral y en la pantalla de acceso.
                                </div>
                            </div>
                            <form method="post" action="/admin/settings/brand/logo" enctype="multipart/form-data" class="mt-auto">
                                <?= Csrf::field() ?>
                                <div class="d-flex gap-2">
                                    <input type="file" class="form-control" name="brand_image" accept="image/png,image/jpeg,image/gif,image/webp" required>
                                    <button type="submit" class="btn btn-outline-primary app-form-cta">Subir</button>
                                </div>
                            </form>
                            <?php if (!empty($brandHasLogo)): ?>
                                <form method="post" action="/admin/settings/brand/logo/remove" data-confirm="¿Quitar el logo de la instancia?"
                                      data-confirm-ok="Sí, quitar" data-confirm-tone="danger">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-outline-danger app-form-cta btn-sm">
                                        <i class="fa-solid fa-trash me-1"></i>Quitar logo
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <div class="col-lg-6 d-flex flex-column">
                            <h4 class="h6 fw-semibold">Favicon</h4>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <span class="app-logo-lg">
                                    <?php if (!empty($brandHasFavicon) && !empty($brandFaviconUrl)): ?>
                                        <img src="<?= View::escape($brandFaviconUrl) ?>" alt="" class="app-logo-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </span>
                                <div class="small text-muted">
                                    La pestaña del navegador. Cuadrado y pequeño (p. ej. 64×64).
                                </div>
                            </div>
                            <form method="post" action="/admin/settings/brand/favicon" enctype="multipart/form-data" class="mt-auto">
                                <?= Csrf::field() ?>
                                <div class="d-flex gap-2">
                                    <input type="file" class="form-control" name="brand_image" accept="image/png,image/jpeg,image/gif,image/webp" required>
                                    <button type="submit" class="btn btn-outline-primary app-form-cta">Subir</button>
                                </div>
                            </form>
                            <?php if (!empty($brandHasFavicon)): ?>
                                <form method="post" action="/admin/settings/brand/favicon/remove" data-confirm="¿Quitar el favicon de la instancia?"
                                      data-confirm-ok="Sí, quitar" data-confirm-tone="danger">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-outline-danger app-form-cta btn-sm">
                                        <i class="fa-solid fa-trash me-1"></i>Quitar favicon
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= View::asset('js/dashboard.js') ?>" defer></script>
