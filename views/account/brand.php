<?php
use App\Core\Brand;
use App\Core\Csrf;
use App\Core\View;
?>
<div class="container-fluid px-lg-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <a href="/dashboard" class="text-decoration-none text-muted small">
                <i class="fa-solid fa-arrow-left me-1"></i>Volver al dashboard
            </a>
            <h2 class="h4 fw-bold mb-0 mt-2">
                <i class="fa-solid fa-palette me-2 text-primary" aria-hidden="true"></i>Mi marca y colores
            </h2>
            <p class="text-muted small mb-0">
                Personaliza el nombre, el color de acento, el logo y el favicon solo para tu cuenta.
            </p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="post" action="/account/brand">
                        <?= Csrf::field() ?>
                        <div class="row g-3">
                            <div class="col-lg-5">
                                <label class="form-label" for="accountBrandName">Nombre</label>
                                <input type="text" class="form-control" id="accountBrandName" name="instance_name"
                                       maxlength="100" value="<?= View::escape($brandName ?? '') ?>"
                                       placeholder="<?= View::escape(\App\Core\Config::get('app.name', 'VanillaForms')) ?>">
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label" for="accountBrandColor">Color de acento y selección</label>
                                <div class="input-group">
                                    <input type="color" class="form-control form-control-color" id="accountBrandColor"
                                           value="<?= View::escape($brandColor ?? Brand::DEFAULT_COLOR) ?>"
                                           aria-label="Selector de color" data-vf-color-for="accountBrandColorText">
                                    <input type="text" class="form-control" id="accountBrandColorText" name="instance_color"
                                           value="<?= View::escape($brandColorStored ?? '') ?>"
                                           pattern="#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" maxlength="7" placeholder="#1a73e8">
                                </div>
                            </div>
                            <div class="col-lg-3">
                                <label class="form-label invisible" for="accountBrandSaveBtn">Guardar</label>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" id="accountBrandSaveBtn" class="btn btn-primary app-btn-primary">
                                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar marca
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="form-text mt-2">
                            Este color se aplica a los botones principales, el enlace activo y las selecciones solo en tu cuenta. El fondo permanece siempre blanco/claro.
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
                                    PNG, JPG, GIF o WEBP. Se muestra en la barra lateral y en la portada cuando inicias sesión.
                                </div>
                            </div>
                            <form method="post" action="/account/brand/logo" enctype="multipart/form-data" class="mt-auto">
                                <?= Csrf::field() ?>
                                <div class="d-flex gap-2">
                                    <input type="file" class="form-control" name="brand_image" accept="image/png,image/jpeg,image/gif,image/webp" required>
                                    <button type="submit" class="btn btn-outline-primary app-form-cta">Subir</button>
                                </div>
                            </form>
                            <?php if (!empty($brandHasLogo)): ?>
                                <form method="post" action="/account/brand/logo/remove" class="mt-2" data-confirm="¿Quitar tu logo?"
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
                                    Icono de la pestaña del navegador (cuadrado, p. ej. 64×64).
                                </div>
                            </div>
                            <form method="post" action="/account/brand/favicon" enctype="multipart/form-data" class="mt-auto">
                                <?= Csrf::field() ?>
                                <div class="d-flex gap-2">
                                    <input type="file" class="form-control" name="brand_image" accept="image/png,image/jpeg,image/gif,image/webp" required>
                                    <button type="submit" class="btn btn-outline-primary app-form-cta">Subir</button>
                                </div>
                            </form>
                            <?php if (!empty($brandHasFavicon)): ?>
                                <form method="post" action="/account/brand/favicon/remove" class="mt-2" data-confirm="¿Quitar tu favicon?"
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
