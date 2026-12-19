<?php
use App\Controllers\AdminController;
use App\Core\View;

$q = (string) ($q ?? '');
$filtrado = $event !== '' || $q !== '';
$totalItems = (int) ($logs['total'] ?? 0);
$loadedCount = count($logs['items'] ?? []);
$currentPage = (int) ($logs['page'] ?? 1);
$totalPages = (int) ($logs['pages'] ?? 1);
$hasMore = $currentPage < $totalPages;

$filtroQs = static function () use ($event, $q): string {
    $qs = array_filter([
        'event' => $event !== '' ? $event : null,
        'q'     => $q !== '' ? $q : null,
    ], static fn ($v): bool => $v !== null);
    return $qs === [] ? '' : '?' . http_build_query($qs);
};
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-shield-halved',
        'title'    => 'Log de seguridad',
        'subtitle' => 'Eventos de autenticación, CSRF, rate limits, webhooks bloqueados, subidas denegadas y cambios administrativos.',
    ]) ?>

    <div class="card border-0 shadow-sm gf-log-card">
        <div class="card-header py-2 px-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <form method="get" action="/admin/security-log" class="d-flex flex-wrap align-items-center gap-2 m-0 flex-grow-1">
                    <div class="input-group input-group-sm app-dash-search">
                        <span class="input-group-text app-dash-search-icon app-input-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="search" name="q" value="<?= View::escape($q) ?>" class="form-control form-control-sm" placeholder="Buscar detalle, IP o usuario…" aria-label="Buscar en el log">
                    </div>
                    <select name="event" class="form-select form-select-sm app-dash-sort app-dash-sort-wide js-auto-submit" aria-label="Filtrar por evento">
                        <option value="">Todos los eventos</option>
                        <?php foreach ($events as $e): ?>
                            <option value="<?= View::escape($e) ?>" <?= $event === $e ? 'selected' : '' ?>><?= View::escape($e) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($filtrado): ?>
                        <a href="/admin/security-log" class="btn btn-sm btn-outline-secondary">
                            <i class="fa-solid fa-rotate-left me-1"></i>Limpiar
                        </a>
                    <?php endif; ?>
                    <noscript><button type="submit" class="btn btn-sm btn-outline-secondary">Aplicar</button></noscript>
                </form>

                <span class="badge gf-role-pill" data-gf-log-counter>
                    Mostrando <?= $loadedCount ?> de <?= number_format($totalItems) ?>
                </span>
            </div>
        </div>

        <?php if (empty($logs['items'])): ?>
            <div class="card-body text-center py-5">
                <div class="app-empty-icon mb-3"><i class="fa-solid fa-shield-halved"></i></div>
                <h4 class="h6 fw-bold"><?= $filtrado ? 'Sin resultados' : 'Todavía no hay eventos' ?></h4>
                <p class="text-muted small mb-3">
                    <?= $filtrado
                        ? 'Ningún evento coincide con el filtro o la búsqueda.'
                        : 'Aquí aparecerán los eventos de seguridad según vayan ocurriendo.' ?>
                </p>
                <?php if ($filtrado): ?>
                    <a href="/admin/security-log" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-rotate-left me-1"></i>Quitar los filtros</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="card-body p-0">
                <div class="table-responsive gf-log-scroll" data-gf-log-scroll>
                    <table class="table table-hover align-middle mb-0 gf-log-table">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3 small text-muted" style="width:155px;">Fecha</th>
                                <th class="small text-muted" style="width:210px;">Evento</th>
                                <th class="small text-muted">Detalle</th>
                                <th class="small text-muted" style="width:140px;">IP</th>
                                <th class="px-3 small text-muted text-end" style="width:150px;">Usuario</th>
                            </tr>
                        </thead>
                        <tbody data-gf-log-feed
                               data-page="<?= $currentPage ?>"
                               data-pages="<?= $totalPages ?>"
                               data-total="<?= $totalItems ?>"
                               data-event="<?= View::escape($event) ?>"
                               data-q="<?= View::escape($q) ?>">
                            <?php foreach ($logs['items'] as $log): ?>
                            <?php $tone = AdminController::securityEventTone((string) ($log['event'] ?? '')); ?>
                            <tr>
                                <td class="px-3 gf-log-date"><?= View::datetime($log['created_at']) ?></td>
                                <td>
                                    <span class="gf-log-pill gf-log-<?= View::escape($tone) ?>">
                                        <?= View::escape($log['event']) ?>
                                    </span>
                                </td>
                                <td class="gf-log-detail"><?= View::escape($log['detail'] ?? '') ?></td>
                                <td class="gf-log-ip"><code><?= View::escape($log['ip'] ?? '—') ?></code></td>
                                <td class="px-3 text-end gf-log-user">
                                    <?= $log['user_name'] !== null ? View::escape($log['user_name']) : '<span class="text-muted">—</span>' ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="gf-log-sentinel-bar text-center py-2 px-3" data-gf-log-sentinel>
                        <?php if ($hasMore): ?>
                            <div class="d-inline-flex align-items-center gap-2 small text-muted py-1" data-gf-log-loader>
                                <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                                <span>Desplázate para cargar más eventos…</span>
                            </div>
                        <?php else: ?>
                            <span class="small text-muted">Has llegado al final del registro (<?= number_format($totalItems) ?> evento<?= $totalItems === 1 ? '' : 's' ?>).</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($logs['items'])): ?>
        <noscript>
            <?= View::partial('dashboard/_pagination', [
                'listado' => $logs,
                'base'    => '/admin/security-log',
                'qs'      => $filtroQs(),
                'sujeto'  => 'evento',
                'aria'    => 'Paginación del log de seguridad',
            ]) ?>
        </noscript>
    <?php endif; ?>
</div>
