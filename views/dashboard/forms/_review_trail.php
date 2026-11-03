<?php

use App\Core\View;
/**
 * Historial de revisión de la ficha (T8).
 *
 * Antes solo cabían dos líneas —pedido y aprobación—, que era todo lo que
 * guardaba `forms`. Con el historial en `form_reviews` se pintan todos los
 * eventos: envíos, aprobaciones, devoluciones con su motivo e invalidaciones
 * por edición. La ficha lo carga SIEMPRE (no solo en revisión o aprobado):
 * una aprobación invalidada tiene que seguir contando lo que pasó.
 *
 * Es un partial porque las acciones sin recarga reponen este mismo hueco; si
 * el bloque viviera en la vista, el POST pintaría un historial y el GET otro.
 *
 * Variables: `$reviewTrail` (lista de eventos; vacía = no se pinta).
 */
$reviewTrail = is_array($reviewTrail ?? null) ? $reviewTrail : [];

$meta = [
    'submitted'   => ['Enviado a revisión', 'fa-regular fa-clock', 'text-muted'],
    'approved'    => ['Aprobado', 'fa-solid fa-check', 'text-success'],
    'returned'    => ['Devuelto a borrador', 'fa-solid fa-rotate-left', 'text-warning'],
    'invalidated' => ['Aprobación invalidada por una edición', 'fa-solid fa-pen', 'text-secondary'],
];
?>
<?php if ($reviewTrail !== []): ?>
    <div class="alert alert-light border small mb-4">
        <div class="fw-semibold mb-1"><i class="fa-solid fa-clipboard-check me-1 text-primary"></i>Historial de revisión</div>
        <ul class="list-unstyled mb-0 small text-muted">
            <?php foreach ($reviewTrail as $evento): ?>
                <?php
                $accion = (string) ($evento['action'] ?? '');
                [$etiqueta, $icono, $color] = $meta[$accion] ?? [ucfirst($accion), 'fa-regular fa-circle', 'text-muted'];
                $actor = $evento['actor_name'] ?? null;
                $actorId = $evento['actor_id'] ?? null;
                $motivo = trim((string) ($evento['reason'] ?? ''));
                ?>
                <li class="mb-2">
                    <i class="<?= View::escape($icono) ?> me-1 <?= View::escape($color) ?>"></i>
                    <span class="fw-semibold text-body"><?= View::escape($etiqueta) ?></span>
                    <?php if ($actor !== null): ?>
                        por <?= View::escape((string) $actor) ?>
                    <?php elseif ($actorId !== null): ?>
                        por un usuario eliminado
                    <?php endif; ?>
                    <span class="text-muted">el <?= View::escape(View::datetime((string) ($evento['created_at'] ?? ''))) ?></span>
                    <?php if ($motivo !== ''): ?>
                        <div class="ms-4 mt-1">Motivo: <?= nl2br(View::escape($motivo)) ?></div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
