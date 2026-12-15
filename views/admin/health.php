<?php
use App\Core\View;

$health = $health ?? ['estado' => 'error', 'generado_en' => null, 'grupos' => []];
$estado = (string) ($health['estado'] ?? 'error');
$cabecera = [
    'ok'    => ['Correcto', 'bg-success-subtle text-success-emphasis', 'fa-circle-check'],
    'aviso' => ['Con avisos', 'bg-warning-subtle text-warning-emphasis', 'fa-triangle-exclamation'],
    'error' => ['Con errores', 'bg-danger-subtle text-danger-emphasis', 'fa-circle-xmark'],
][$estado] ?? ['Con errores', 'bg-danger-subtle text-danger-emphasis', 'fa-circle-xmark'];

$tonos = [
    'ok'    => ['Correcto', 'bg-success-subtle text-success-emphasis', 'fa-check'],
    'aviso' => ['Aviso', 'bg-warning-subtle text-warning-emphasis', 'fa-exclamation'],
    'error' => ['Error', 'bg-danger-subtle text-danger-emphasis', 'fa-xmark'],
];

$groupIcons = [
    'Entorno'     => 'fa-server',
    'Instalación' => 'fa-box-open',
    'Servicios'   => 'fa-plug',
    'Seguridad'   => 'fa-shield-halved',
];

$counts = ['ok' => 0, 'aviso' => 0, 'error' => 0, 'total' => 0];
foreach (($health['grupos'] ?? []) as $g) {
    foreach (($g['items'] ?? []) as $it) {
        $st = (string) ($it['estado'] ?? 'error');
        if (isset($counts[$st])) {
            $counts[$st]++;
        }
        $counts['total']++;
    }
}
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-heart-pulse',
        'title'    => 'Salud del sitio',
        'subtitle' => 'Diagnóstico de solo lectura del entorno, la instalación y los servicios.'
            . ($health['generado_en'] ?? null ? ' Generado el ' . View::escape(View::datetime($health['generado_en'])) . '.' : ''),
        'actions'  => '<a class="btn btn-outline-secondary btn-sm app-form-cta" href="/admin/settings">'
            . '<i class="fa-solid fa-arrow-left me-1"></i>Volver a ajustes</a>',
    ]) ?>

    <!-- Barra de resumen general + filtros rápidos por estado -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge <?= View::escape($cabecera[1]) ?> px-3 py-2">
                    <i class="fa-solid <?= View::escape($cabecera[2]) ?> me-1"></i><?= View::escape($cabecera[0]) ?>
                </span>
                <span class="small text-muted ms-1">
                    <strong><?= $counts['total'] ?></strong> comprobaciones:
                    <span class="text-success fw-semibold"><?= $counts['ok'] ?> correctas</span> ·
                    <span class="text-warning-emphasis fw-semibold"><?= $counts['aviso'] ?> avisos</span> ·
                    <span class="text-danger fw-semibold"><?= $counts['error'] ?> errores</span>
                </span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-1" role="group" aria-label="Filtrar diagnóstico por estado">
                <button type="button" class="btn btn-sm gf-filter-chip is-active" data-gf-health-filter="all">
                    Todos <span class="gf-chip-count"><?= $counts['total'] ?></span>
                </button>
                <button type="button" class="btn btn-sm gf-filter-chip" data-gf-health-filter="error">
                    Errores <span class="gf-chip-count"><?= $counts['error'] ?></span>
                </button>
                <button type="button" class="btn btn-sm gf-filter-chip" data-gf-health-filter="aviso">
                    Avisos <span class="gf-chip-count"><?= $counts['aviso'] ?></span>
                </button>
                <button type="button" class="btn btn-sm gf-filter-chip" data-gf-health-filter="ok">
                    Correctos <span class="gf-chip-count"><?= $counts['ok'] ?></span>
                </button>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach (($health['grupos'] ?? []) as $grupo): ?>
            <?php
            $gTitle = (string) ($grupo['titulo'] ?? '');
            $gIcon  = $groupIcons[$gTitle] ?? 'fa-heart-pulse';
            $gItems = is_array($grupo['items'] ?? null) ? $grupo['items'] : [];
            $gErrs  = count(array_filter($gItems, static fn (array $i): bool => ($i['estado'] ?? '') === 'error'));
            ?>
            <div class="col-lg-6" data-gf-health-group>
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="app-instance-head-icon gf-health-icon">
                                <i class="fa-solid <?= View::escape($gIcon) ?>" aria-hidden="true"></i>
                            </span>
                            <h3 class="h6 fw-bold mb-0"><?= View::escape($gTitle) ?></h3>
                        </div>
                        <span class="badge <?= $gErrs > 0 ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis' ?>">
                            <?= $gErrs > 0 ? ($gErrs . ' error' . ($gErrs === 1 ? '' : 'es')) : 'Todo correcto' ?>
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($gItems as $item): ?>
                                <?php
                                $itemEstado = (string) ($item['estado'] ?? 'error');
                                $tono = $tonos[$itemEstado] ?? $tonos['error'];
                                ?>
                                <div class="list-group-item px-4 py-2 gf-health-row gf-health-<?= View::escape($itemEstado) ?>" data-gf-health-item="<?= View::escape($itemEstado) ?>">
                                    <div class="d-flex align-items-start justify-content-between gap-3">
                                        <div class="min-w-0">
                                            <div class="d-flex flex-wrap align-items-baseline gap-2">
                                                <span class="fw-semibold small"><?= View::escape($item['etiqueta']) ?></span>
                                                <span class="small text-muted"><?= View::escape($item['valor']) ?></span>
                                            </div>
                                            <?php if (($item['detalle'] ?? '') !== ''): ?>
                                                <div class="gf-health-detail text-muted"><?= View::escape($item['detalle']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <span class="badge <?= View::escape($tono[1]) ?> flex-shrink-0">
                                            <i class="fa-solid <?= View::escape($tono[2]) ?> me-1" aria-hidden="true"></i><?= View::escape($tono[0]) ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
