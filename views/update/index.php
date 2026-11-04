<?php
use App\Core\View;
?>
<?php if (!empty($ok)): ?>
    <div class="alert alert-success" role="status">
        <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
        <?= View::escape($ok) ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
        <?= View::escape($error) ?>
    </div>
<?php endif; ?>

<?php if (!$estado['instalado']): ?>
    <div class="alert alert-warning" role="alert">
        Esta instancia todavía no está instalada.
        <a href="/install.php" class="alert-link">Abrir el instalador</a>.
    </div>
<?php else: ?>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100">
                <div class="text-secondary small text-uppercase fw-semibold">Código desplegado</div>
                <div class="h4 mb-0"><?= View::escape($estado['app_version_actual']) ?></div>
                <div class="text-secondary small">
                    Instalado: <?= $estado['app_version_instalada'] !== '' ? View::escape($estado['app_version_instalada']) : 'desconocido' ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100">
                <div class="text-secondary small text-uppercase fw-semibold">Esquema de base</div>
                <div class="h6 mb-1 text-break">
                    <?= $estado['esquema_instalado'] !== '' ? View::escape($estado['esquema_instalado']) : 'Sin registrar' ?>
                </div>
                <div class="text-secondary small text-break">
                    Objetivo: <?= $estado['esquema_objetivo'] !== null ? View::escape($estado['esquema_objetivo']) : 'sin migraciones' ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($enCurso)): ?>
        <div class="alert alert-info" role="status">
            <i class="fa-solid fa-spinner fa-spin me-1" aria-hidden="true"></i>
            Hay una actualización en curso en este servidor. Espera a que termine antes de
            lanzar otra.
        </div>
    <?php endif; ?>

    <?php if ($estado['bloqueos'] !== []): ?>
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-2">No se puede actualizar todavía:</div>
            <ul class="mb-0 ps-3">
                <?php foreach ($estado['bloqueos'] as $bloqueo): ?>
                    <li><?= View::escape($bloqueo) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php elseif (!empty($enCurso)): ?>
        <div class="text-center">
            <a href="/update.php" class="btn btn-outline-secondary app-form-cta">Volver a comprobar</a>
        </div>
    <?php elseif (!$estado['puede_actualizar']): ?>
        <div class="alert alert-success" role="status">
            <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
            La aplicación y la base de datos están al día.
        </div>
    <?php else: ?>
        <?php if ($estado['regularizar']): ?>
            <div class="alert alert-info" role="status">
                Esta instalación es anterior al registro de versiones. No hay migraciones
                pendientes: al continuar se guardará la versión actual en el marcador.
            </div>
        <?php endif; ?>

        <?php if ($estado['app_pendiente']): ?>
            <p class="mb-3">
                Hay código nuevo desplegado:
                <strong><?= View::escape($estado['app_version_instalada']) ?></strong>
                → <strong><?= View::escape($estado['app_version_actual']) ?></strong>.
            </p>
        <?php endif; ?>

        <?php if ($estado['migraciones_pendientes'] !== []): ?>
            <div class="mb-4">
                <div class="fw-semibold mb-2">Migraciones pendientes</div>
                <ul class="list-group list-group-flush border rounded-3">
                    <?php foreach ($estado['migraciones_pendientes'] as $migracion): ?>
                        <li class="list-group-item font-monospace small"><?= View::escape($migracion) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="/update.php" class="border-top pt-4">
            <input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">

            <?php if ($estado['migraciones_pendientes'] !== []): ?>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" value="1" id="updateBackup"
                           name="backup" <?= $estado['backup_disponible'] ? 'checked' : 'disabled' ?>>
                    <label class="form-check-label" for="updateBackup">
                        Realizar copia de seguridad de la base de datos antes de actualizar
                        <span class="text-secondary">(recomendado)</span>
                    </label>
                </div>
                <?php if (!$estado['backup_disponible']): ?>
                    <div class="alert alert-warning py-2 small" role="alert">
                        No se encontró <code>mysqldump</code> ni <code>mariadb-dump</code> en el servidor.
                        Puedes continuar sin copia, pero no se podrá generar una desde aquí.
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 align-items-center">
                <button type="submit" class="btn btn-primary app-btn-primary app-form-cta">
                    <i class="fa-solid fa-arrows-rotate me-1" aria-hidden="true"></i>
                    <?= $estado['regularizar'] ? 'Registrar versión' : 'Actualizar ahora' ?>
                </button>
                <a href="/dashboard" class="btn btn-outline-secondary app-form-cta">Volver al panel</a>
            </div>
        </form>
    <?php endif; ?>

<?php endif; ?>
