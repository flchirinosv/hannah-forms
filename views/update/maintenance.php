<div class="text-center">
    <i class="fa-solid fa-wrench fa-3x text-secondary mb-3" aria-hidden="true"></i>
    <h2 class="h4 mb-3">Actualización en curso</h2>
    <p class="text-secondary mb-2">
        <?= \App\Core\View::escape((string) ($motivo ?? 'La aplicación está en mantenimiento.')) ?>
    </p>
    <p class="text-secondary small">
        Vuelve a intentarlo en unos minutos. Si la actualización ya terminó y sigues viendo
        esta pantalla, pide al administrador que revise el estado.
    </p>
    <a href="<?= \App\Core\View::escape($volver ?? '/') ?>" class="btn btn-outline-secondary app-form-cta">
        Reintentar
    </a>
</div>
