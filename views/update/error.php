<div class="alert alert-danger" role="alert">
    <div class="fw-semibold mb-2">No se pudo abrir la actualización</div>
    <p class="mb-0"><?= \App\Core\View::escape((string) ($error ?? 'Error desconocido.')) ?></p>
</div>
<div class="text-center">
    <a href="/dashboard" class="btn btn-outline-secondary app-form-cta">Volver al panel</a>
</div>
