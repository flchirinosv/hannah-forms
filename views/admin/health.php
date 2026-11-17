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
    'ok'    => ['Correcto', 'bg-success-subtle text-success-emphasis'],
    'aviso' => ['Aviso', 'bg-warning-subtle text-warning-emphasis'],
    'error' => ['Error', 'bg-danger-subtle text-danger-emphasis'],
];
?>
<div class="container-fluid px-lg-4">
    <?= View::partial('admin/_page_head', [
        'icon'     => 'fa-heart-pulse',
        'title'    => 'Salud del sitio',
        'subtitle' => 'Diagnóstico de solo lectura del entorno, la instalación y los servicios.'
            . ($health['generado_en'] ?? null ? ' Generado el ' . View::escape(View::datetime($health['generado_en'])) . '.' : ''),
        'actions'  => '<a class="btn btn-outline-secondary app-form-cta" href="/admin/settings">'
            . '<i class="fa-solid fa-arrow-left me-1"></i>Volver a ajustes</a>',
    ]) ?>

    <div class="d-flex align-items-center gap-2 mb-4">
        <span class="badge <?= View::escape($cabecera[1]) ?> fs-6">
            <i class="fa-solid <?= View::escape($cabecera[2]) ?> me-1"></i><?= View::escape($cabecera[0]) ?>
        </span>
    </div>

    <div class="row g-3">
        <?php foreach (($health['grupos'] ?? []) as $grupo): ?>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="app-instance-head">
                            <span class="app-instance-head-icon"><i class="fa-solid fa-heart-pulse" aria-hidden="true"></i></span>
                            <div>
                                <h3 class="app-instance-head-title"><?= View::escape($grupo['titulo']) ?></h3>
                            </div>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach (($grupo['items'] ?? []) as $item): ?>
                                <?php $tono = $tonos[$item['estado']] ?? $tonos['error']; ?>
                                <div class="list-group-item px-0 py-3">
                                    <div class="d-flex align-items-start justify-content-between gap-3">
                                        <div>
                                            <div class="fw-semibold"><?= View::escape($item['etiqueta']) ?></div>
                                            <div class="small text-muted"><?= View::escape($item['valor']) ?></div>
                                            <?php if (($item['detalle'] ?? '') !== ''): ?>
                                                <div class="small text-muted mt-1"><?= View::escape($item['detalle']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <span class="badge <?= View::escape($tono[1]) ?> flex-shrink-0"><?= View::escape($tono[0]) ?></span>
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
