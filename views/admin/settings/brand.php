<?php
use App\Core\Brand;
use App\Core\Csrf;
use App\Core\View;

$previewName  = trim((string) ($brandName ?? '')) !== '' ? (string) $brandName : (string) \App\Core\Config::get('app.name', 'VanillaForms');
$colorCustom  = ($brandColorStored ?? '') !== '';
$previewColor = $colorCustom ? (string) $brandColorStored : Brand::DEFAULT_COLOR;
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-palette',
        'title'    => 'Marca de la instancia',
        'subtitle' => 'El nombre, el logo, el favicon y el color de acento con los que se presenta tu cuenta'
            . ' en el panel, la portada y los formularios.',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8 d-flex flex-column gap-4">
            <!-- Tarjeta 1: Nombre y color -->
            <form method="post" action="/admin/settings/brand" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <input type="hidden" name="instance_color_grad_start" value="">
                <input type="hidden" name="instance_color_grad_end" value="">
                <input type="hidden" name="instance_color_bg" value="">
                <input type="hidden" name="instance_color_text" value="">
                <div class="card-body p-4 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label" for="instanceName">
                            <i class="fa-solid fa-signature me-1 text-primary" aria-hidden="true"></i>Nombre visible
                        </label>
                        <div class="input-group">
                            <span class="input-group-text app-input-icon"><i class="fa-solid fa-building"></i></span>
                            <input type="text" class="form-control" id="instanceName" name="instance_name"
                                   maxlength="100" value="<?= View::escape($brandName ?? '') ?>"
                                   placeholder="<?= View::escape(\App\Core\Config::get('app.name', 'VanillaForms')) ?>">
                        </div>
                        <div class="form-text">Aparece en la barra lateral, la portada y el pie de página.</div>
                    </div>

                    <div>
                        <label class="form-label" for="instanceColor">
                            <i class="fa-solid fa-droplet me-1 text-primary" aria-hidden="true"></i>Color de acento y selección
                        </label>
                        <div class="input-group" style="max-width: 340px;">
                            <input type="color" class="form-control form-control-color" id="instanceColor"
                                   value="<?= View::escape($brandColor ?? Brand::DEFAULT_COLOR) ?>"
                                   aria-label="Selector de color" data-vf-color-for="instanceColorText">
                            <input type="text" class="form-control" id="instanceColorText" name="instance_color"
                                   value="<?= View::escape($brandColorStored ?? '') ?>"
                                   pattern="#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?" maxlength="7" placeholder="#1a73e8">
                        </div>
                        <div class="form-text">
                            Aplica el color puntual a los botones principales, el enlace activo del menú y las selecciones (formato <code>#rrggbb</code> o <code>#rgb</code>). El fondo permanece siempre blanco/claro. Déjalo vacío para volver al color por defecto.
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-circle-info me-1 text-primary" aria-hidden="true"></i>Esta personalización se guarda únicamente para tu cuenta.
                    </span>
                    <button type="submit" id="brandSaveBtn" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar marca
                    </button>
                </div>
            </form>

            <!-- Tarjeta 2: Imágenes (Logo y Favicon) -->
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4 d-flex flex-column gap-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <h4 class="h6 fw-bold mb-0"><i class="fa-regular fa-image me-2 text-primary" aria-hidden="true"></i>Logo</h4>
                                <span class="badge <?= !empty($brandHasLogo) ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                    <?= !empty($brandHasLogo) ? 'Personalizado' : 'Por defecto' ?>
                                </span>
                            </div>

                            <div class="d-flex align-items-center gap-3">
                                <span class="app-logo-lg">
                                    <?php if (!empty($brandHasLogo) && !empty($brandLogoUrl)): ?>
                                        <img src="<?= View::escape($brandLogoUrl) ?>" alt="" class="app-logo-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </span>
                                <div class="small text-muted">
                                    PNG, JPG, GIF o WEBP. Se muestra con fondo transparente en la barra lateral y la portada.
                                </div>
                            </div>

                            <form method="post" action="/admin/settings/brand/logo" enctype="multipart/form-data" class="mt-auto">
                                <?= Csrf::field() ?>
                                <div class="d-flex gap-2">
                                    <input type="file" class="form-control form-control-sm" name="brand_image" accept="image/png,image/jpeg,image/gif,image/webp" required>
                                    <button type="submit" class="btn btn-outline-primary btn-sm app-form-cta">Subir</button>
                                </div>
                            </form>

                            <?php if (!empty($brandHasLogo)): ?>
                                <form method="post" action="/admin/settings/brand/logo/remove" class="m-0" data-confirm="¿Quitar el logo de tu cuenta?"
                                      data-confirm-ok="Sí, quitar" data-confirm-tone="danger">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-outline-danger app-form-cta btn-sm">
                                        <i class="fa-solid fa-trash me-1"></i>Quitar logo
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4 d-flex flex-column gap-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <h4 class="h6 fw-bold mb-0"><i class="fa-solid fa-icons me-2 text-primary" aria-hidden="true"></i>Favicon</h4>
                                <span class="badge <?= !empty($brandHasFavicon) ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                    <?= !empty($brandHasFavicon) ? 'Personalizado' : 'Por defecto' ?>
                                </span>
                            </div>

                            <div class="d-flex align-items-center gap-3">
                                <span class="app-logo-lg">
                                    <?php if (!empty($brandHasFavicon) && !empty($brandFaviconUrl)): ?>
                                        <img src="<?= View::escape($brandFaviconUrl) ?>" alt="" class="app-logo-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </span>
                                <div class="small text-muted">
                                    Icono de la pestaña del navegador. Recomendado cuadrado (p. ej. 64×64).
                                </div>
                            </div>

                            <form method="post" action="/admin/settings/brand/favicon" enctype="multipart/form-data" class="mt-auto">
                                <?= Csrf::field() ?>
                                <div class="d-flex gap-2">
                                    <input type="file" class="form-control form-control-sm" name="brand_image" accept="image/png,image/jpeg,image/gif,image/webp" required>
                                    <button type="submit" class="btn btn-outline-primary btn-sm app-form-cta">Subir</button>
                                </div>
                            </form>

                            <?php if (!empty($brandHasFavicon)): ?>
                                <form method="post" action="/admin/settings/brand/favicon/remove" class="m-0" data-confirm="¿Quitar el favicon de tu cuenta?"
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

        <!-- Columna derecha: Vista previa en vivo -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex flex-column gap-3">
                    <p class="app-instance-subhead mb-0">Vista previa de tu marca</p>

                    <div class="p-3 rounded-4 border bg-light-subtle d-flex flex-column gap-3">
                        <div class="d-flex align-items-center gap-2 pb-2 border-bottom">
                            <?= View::brandLogo('app-logo') ?>
                            <span class="fw-bold"><?= View::escape($previewName) ?></span>
                        </div>

                        <div class="d-flex flex-column gap-2">
                            <span class="px-3 py-2 rounded-3 small fw-semibold bg-primary-subtle text-primary d-inline-flex align-items-center gap-2">
                                <i class="fa-solid fa-gauge" aria-hidden="true"></i>Elemento activo
                            </span>
                            <span class="btn btn-primary btn-sm app-btn-primary disabled opacity-100">
                                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Botón principal
                            </span>
                        </div>
                    </div>

                    <div class="list-group list-group-flush mt-1">
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between">
                            <span class="small text-muted">Color de acento</span>
                            <span class="d-inline-flex align-items-center gap-2 small">
                                <span class="d-inline-block rounded-circle border" style="width:14px;height:14px;background:<?= View::escape($previewColor) ?>;"></span>
                                <code><?= View::escape($colorCustom ? $previewColor : 'Por defecto') ?></code>
                            </span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between">
                            <span class="small text-muted">Fondo</span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis">Blanco / Claro</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
