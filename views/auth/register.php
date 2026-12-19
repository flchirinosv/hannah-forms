<?php
use App\Core\View;
?>
<form method="post" action="/register" class="needs-validation" novalidate>
    <?= \App\Core\Csrf::field() ?>
    <div class="mb-3">
        <label for="name" class="form-label fw-medium">Nombre completo</label>
        <div class="input-group">
            <span class="input-group-text app-input-icon"><i class="fa-solid fa-user"></i></span>
            <input type="text" class="form-control" id="name" name="name" placeholder="Juan Pérez" required autofocus>
        </div>
    </div>
    <div class="mb-3">
        <label for="email" class="form-label fw-medium">Correo electrónico</label>
        <div class="input-group">
            <span class="input-group-text app-input-icon"><i class="fa-solid fa-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" placeholder="tucorreo@ejemplo.com" required>
        </div>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label fw-medium">Contraseña</label>
        <div class="input-group">
            <span class="input-group-text app-input-icon"><i class="fa-solid fa-lock"></i></span>
            <input type="password" class="form-control" id="password" name="password" placeholder="Mínimo <?= (int) $min ?> caracteres" required minlength="<?= (int) $min ?>">
            <button type="button" class="btn btn-outline-secondary app-pwd-toggle" data-vf-toggle-password="#password" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                <i class="fa-regular fa-eye" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <div class="mb-3">
        <label for="password_confirm" class="form-label fw-medium">Confirmar contraseña</label>
        <div class="input-group">
            <span class="input-group-text app-input-icon"><i class="fa-solid fa-lock"></i></span>
            <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="Repite tu contraseña" minlength="<?= (int) $min ?>" required>
            <button type="button" class="btn btn-outline-secondary app-pwd-toggle" data-vf-toggle-password="#password_confirm" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                <i class="fa-regular fa-eye" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <div class="d-grid gap-2 mt-4">
        <button type="submit" class="btn btn-primary btn-lg auth-btn-pill">
            <i class="fa-solid fa-user-plus me-1"></i> Crear cuenta
        </button>
    </div>
</form>
<p class="text-center text-secondary mt-4 mb-0">
    ¿Ya tienes cuenta? <a href="/login" class="text-decoration-none fw-semibold">Inicia sesión</a>
</p>
