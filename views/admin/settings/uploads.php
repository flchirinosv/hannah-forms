<?php
use App\Core\Csrf;
use App\Core\View;

$effSize  = (int) ($uploads['max_size_mb'] ?? 10);
$effFiles = (int) ($uploads['max_files'] ?? 5);
$phpUpMax = (string) ini_get('upload_max_filesize');
$phpPost  = (string) ini_get('post_max_size');
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-file-arrow-up',
        'title'    => 'Subidas de archivos',
        'subtitle' => 'Tamaño máximo por archivo y número máximo por campo. Un campo puede bajar estos'
            . ' límites, pero nunca subirlos. Vacíalos para volver al <code>.env</code>.',
    ]) ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" action="/admin/settings/uploads" class="card border-0 shadow-sm">
                <?= Csrf::field() ?>
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label" for="uploadMaxSizeMb">
                                <i class="fa-solid fa-weight-hanging me-1 text-primary" aria-hidden="true"></i>Tamaño máximo por archivo
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="uploadMaxSizeMb" name="upload_max_size_mb"
                                       min="1" value="<?= View::escape($uploads['stored_max_size_mb'] ?? '') ?>"
                                       placeholder="<?= View::escape((string) ($uploads['env_max_size_mb'] ?? 10)) ?>">
                                <span class="input-group-text">MB</span>
                            </div>
                            <div class="form-text">
                                Efectivo ahora: <strong><?= $effSize ?> MB</strong>. Si PHP lo limita más, <code>Uploader</code> lo aplica igual.
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="uploadMaxFiles">
                                <i class="fa-regular fa-copy me-1 text-primary" aria-hidden="true"></i>Archivos máximos por campo
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="uploadMaxFiles" name="upload_max_files"
                                       min="1" value="<?= View::escape($uploads['stored_max_files'] ?? '') ?>"
                                       placeholder="<?= View::escape((string) ($uploads['env_max_files'] ?? 5)) ?>">
                                <span class="input-group-text">archivos</span>
                            </div>
                            <div class="form-text">
                                Efectivo ahora: <strong><?= $effFiles ?></strong> archivo<?= $effFiles === 1 ? '' : 's' ?> por pregunta.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-lock me-1 text-primary" aria-hidden="true"></i>Los adjuntos se almacenan fuera de <code>public/</code>.
                    </span>
                    <button type="submit" class="btn btn-primary app-btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Guardar límites
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <p class="app-instance-subhead mb-3">Límites efectivos y PHP</p>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Techo por archivo</span>
                            <span class="badge bg-primary-subtle text-primary"><?= $effSize ?> MB</span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold">Máximo por campo</span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis"><?= $effFiles ?> archivo<?= $effFiles === 1 ? '' : 's' ?></span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold"><code>upload_max_filesize</code></span>
                            <code><?= View::escape($phpUpMax !== '' ? $phpUpMax : '—') ?></code>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-2">
                            <span class="small fw-semibold"><code>post_max_size</code></span>
                            <code><?= View::escape($phpPost !== '' ? $phpPost : '—') ?></code>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
