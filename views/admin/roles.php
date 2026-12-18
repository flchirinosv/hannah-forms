<?php
/**
 * Matriz de permisos por rol.
 *
 * Los permisos van agrupados por prefijo (admin.*, forms.*, responses.*...) con
 * una cabecera por grupo y buscador/filtros rápidos por categoría.
 *
 * Cada sección lleva un checkbox de "todo" que marca esa sección en TODOS los
 * roles a la vez.
 */
use App\Core\View;

/** Prefijo -> rótulo legible, para no dejar el nombre crudo como único guía. */
$sectionLabels = [
    'admin'       => 'Administración',
    'forms'       => 'Formularios',
    'responses'   => 'Respuestas',
    'analytics'   => 'Analítica',
    'attachments' => 'Adjuntos',
    'logs'        => 'Log de seguridad',
    'webhooks'    => 'Webhooks',
    'dashboard'   => 'Panel',
];
$sectionIcons = [
    'admin'       => 'fa-user-shield',
    'forms'       => 'fa-clipboard-list',
    'responses'   => 'fa-inbox',
    'analytics'   => 'fa-chart-simple',
    'attachments' => 'fa-paperclip',
    'logs'        => 'fa-shield-halved',
    'webhooks'    => 'fa-bolt',
    'dashboard'   => 'fa-gauge',
];

$sections = [];
foreach ($permissions as $key => $description) {
    $sections[explode('.', (string) $key)[0]][(string) $key] = $description;
}

$sectionTitle = static fn(string $prefix): string => (string) ($sectionLabels[$prefix] ?? ucfirst($prefix));
$totalPerms = max(1, count($permissions));
?>
<div class="container-fluid px-lg-4">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <?= View::partial('admin/_page_head', [
                'icon'     => 'fa-key',
                'title'    => 'Permisos por rol',
                'subtitle' => 'Cada rol tiene una lista de permisos; cada persona hereda los de su rol'
                    . ' <strong>y</strong> los de los roles de sus <a href="/admin/groups">grupos</a>. Los permisos'
                    . ' se suman, nunca se restan: nadie pierde lo que su rol propio le da.',
            ]) ?>
        </div>
        <div class="pt-1">
            <button type="button" class="btn btn-primary app-btn-primary" data-bs-toggle="collapse" data-bs-target="#newRolePanel" aria-expanded="false" aria-controls="newRolePanel">
                <i class="fa-solid fa-plus me-1"></i>Nuevo rol
            </button>
        </div>
    </div>

    <!-- Panel desplegable compacto para crear un rol nuevo -->
    <div class="collapse mb-4" id="newRolePanel">
        <div class="card border-0 shadow-sm gf-new-role-card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-user-tag me-2 text-primary"></i>Crear nuevo rol</h3>
                    <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#newRolePanel" aria-label="Cerrar"></button>
                </div>
                <form method="post" action="/admin/roles/create">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="roleName">Nombre del rol</label>
                            <input type="text" class="form-control" id="roleName" name="name"
                                   required maxlength="50" placeholder="ej. revisor">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold" for="roleDesc">Descripción</label>
                            <input type="text" class="form-control" id="roleDesc" name="description"
                                   maxlength="255" placeholder="Para qué existe este rol">
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-primary app-btn-primary app-btn-mobile-icon">
                                <i class="fa-solid fa-plus me-1"></i>Crear rol
                            </button>
                        </div>
                    </div>
                    <div class="form-text mt-2">
                        Sin espacios (letras, números, <code>.</code>, <code>-</code> y <code>_</code>; se guarda en minúsculas). Nace <strong>sin ningún permiso</strong>: márcalos abajo en la matriz.
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tarjetas resumen de roles (con baja integrada para roles personalizados sin uso) -->
    <div class="row g-3 mb-4">
        <?php foreach ($roles as $rol): ?>
            <?php
            $rid = (int) $rol['id'];
            $delSistema = \App\Models\Role::isSystem((string) $rol['name']);
            $conGente = (int) ($userCounts[$rid] ?? 0);
            $borrable = !$delSistema && $conGente === 0;
            $permCount = count($rol['permissions']);
            $pct = (int) round(($permCount / $totalPerms) * 100);
            ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100 gf-role-card">
                    <div class="card-body d-flex flex-column gap-2 py-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="fw-bold text-capitalize gf-role-title"><?= View::escape($rol['name']) ?></span>
                            <?php if ($borrable): ?>
                                <form method="post" action="/admin/roles/delete" class="d-inline m-0"
                                      data-confirm="¿Borrar el rol '<?= View::escape($rol['name']) ?>'? Se quitará también de los grupos que lo confieran."
                                      data-confirm-ok="Borrar rol">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="role_id" value="<?= $rid ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2"
                                            title="Borrar el rol"
                                            aria-label="Borrar el rol <?= View::escape($rol['name']) ?>">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="badge gf-role-pill" title="<?= $delSistema ? 'Es un rol del sistema' : 'Sácale antes el rol a sus ' . ($conGente === 1 ? 'persona' : $conGente . ' personas') ?>">
                                    <?= $delSistema ? 'Sistema' : ($conGente === 1 ? '1 persona' : $conGente . ' personas') ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($rol['description'])): ?>
                            <p class="small text-muted mb-1 flex-grow-1"><?= View::escape((string) $rol['description']) ?></p>
                        <?php else: ?>
                            <p class="small text-muted mb-1 flex-grow-1"><?= $delSistema ? 'Rol integrado del sistema' : 'Rol personalizado' ?></p>
                        <?php endif; ?>

                        <div>
                            <div class="d-flex align-items-center justify-content-between small mb-1">
                                <span class="text-muted">Permisos activos</span>
                                <span class="fw-semibold text-primary"><?= $permCount ?>/<?= count($permissions) ?></span>
                            </div>
                            <div class="gf-role-bar" aria-hidden="true">
                                <span style="width: <?= $pct ?>%"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Matriz de permisos a ancho completo -->
    <form method="post" action="/admin/roles/save" data-vf-async="slots">
        <?= \App\Core\Csrf::field() ?>
        <div class="card border-0 shadow-sm gf-matrix-card">
            <div class="card-header py-2 px-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="gf-matrix-search-wrap">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text app-input-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="search" class="form-control" id="rbacSearch" data-gf-rbac-search placeholder="Buscar permiso..." aria-label="Buscar permiso">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-1" role="group" aria-label="Filtrar secciones de permisos" data-gf-rbac-filters>
                        <button type="button" class="btn btn-sm gf-filter-chip is-active" data-gf-rbac-filter="all">Todas</button>
                        <?php foreach ($sections as $prefix => $keys): ?>
                            <button type="button" class="btn btn-sm gf-filter-chip" data-gf-rbac-filter="<?= View::escape($prefix) ?>">
                                <?= View::escape($sectionTitle($prefix)) ?>
                                <span class="gf-chip-count"><?= count($keys) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="app-rbac-matrix-scroll gf-rbac-scroll">
                    <table class="table table-hover align-middle mb-0 app-rbac-matrix gf-rbac-table">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3 small text-muted">Permiso</th>
                                <?php foreach ($roles as $role): ?>
                                    <th class="small text-center gf-role-col">
                                        <div class="fw-semibold text-body text-capitalize"><?= View::escape($role['name']) ?></div>
                                        <div class="text-muted fw-normal app-rbac-count" data-vf-count="<?= (int) $role['id'] ?>">
                                            <?= count($role['permissions']) ?>/<?= count($permissions) ?>
                                        </div>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <?php foreach ($sections as $prefix => $keys): ?>
                            <tbody data-gf-rbac-group="<?= View::escape($prefix) ?>">
                                <tr class="app-rbac-section gf-rbac-section-row">
                                    <th colspan="<?= count($roles) + 1 ?>" class="px-3 py-1">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <span class="d-inline-flex align-items-center gap-2">
                                                <i class="fa-solid <?= $sectionIcons[$prefix] ?? 'fa-circle' ?> text-primary"></i>
                                                <span><?= View::escape($sectionTitle($prefix)) ?></span>
                                                <span class="badge gf-role-pill"><?= count($keys) ?></span>
                                            </span>
                                            <?php if (count($roles) > 0): ?>
                                                <span class="app-rbac-bulk">
                                                    <label class="form-check-label small fw-normal d-inline-flex align-items-center gap-2 m-0">
                                                        <input class="form-check-input m-0" type="checkbox"
                                                               data-vf-bulk-all="<?= View::escape($prefix) ?>"
                                                               aria-label="Marcar toda la sección <?= View::escape($sectionTitle($prefix)) ?>">
                                                        <span>Marcar toda la sección</span>
                                                    </label>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </th>
                                </tr>
                                <?php foreach ($keys as $key => $description): ?>
                                    <tr data-gf-rbac-row="<?= View::escape(mb_strtolower($key . ' ' . $description)) ?>">
                                        <td class="px-3 gf-perm-cell">
                                            <div class="gf-perm-inline">
                                                <span class="fw-semibold text-monospace gf-perm-key"><?= View::escape($key) ?></span>
                                                <span class="gf-perm-desc"><?= View::escape($description) ?></span>
                                            </div>
                                        </td>
                                        <?php foreach ($roles as $role): ?>
                                            <?php $rid = (int) $role['id']; ?>
                                            <?php
                                            $locked = strtolower((string) $role['name']) === 'admin' && $key === 'admin.access';
                                            $checked = $locked || in_array($key, $role['permissions'], true);
                                            ?>
                                            <td class="text-center">
                                                <input class="form-check-input js-perm gf-perm-check" type="checkbox"
                                                       data-vf-section="<?= View::escape($prefix) ?>"
                                                       data-vf-role-id="<?= $rid ?>"
                                                       name="perms[<?= $rid ?>][]" value="<?= View::escape($key) ?>"
                                                       <?= $checked ? 'checked' : '' ?>
                                                       <?= $locked ? 'disabled title="El rol admin siempre conserva admin.access"' : '' ?>>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>

            <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="small text-muted">
                    <i class="fa-solid fa-circle-info me-1 text-primary"></i>Un rol sin permisos deja a sus usuarios con lo que les dé su grupo o su rol propio.
                </span>
                <button type="submit" class="btn btn-primary app-btn-primary">
                    <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                    <i class="fa-solid fa-floppy-disk me-1"></i>Guardar matriz
                </button>
            </div>
        </div>
    </form>
</div>
