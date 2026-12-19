<?php
use App\Core\Brand;
use App\Core\View;

$appName = Brand::name();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceder — <?= View::escape($appName) ?></title>
    <?= View::favicon() ?>
    <link rel="stylesheet" href="<?= View::asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= View::asset('css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= View::asset('css/app.css') ?>">
    <?= View::brandStyle() ?>
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <a href="/" class="d-inline-block mb-3 text-decoration-none" aria-label="Volver al inicio">
                        <?= View::brandLogo('app-logo-lg') ?>
                    </a>
                    <h1 class="h4 fw-semibold mb-1" style="color:#202124;"><?= View::escape($appName) ?></h1>
                    <p class="text-secondary small mb-0">Inicia sesión para gestionar tus formularios</p>
                </div>

                <?php if (\App\Core\Session::hasFlash('success')): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= View::escape(\App\Core\Session::getFlash('success')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (\App\Core\Session::hasFlash('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= View::escape(\App\Core\Session::getFlash('error')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?= $content ?>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="/" class="auth-back-link">
                <i class="fa-solid fa-arrow-left"></i> Volver al inicio
            </a>
        </div>
    </div>

<script src="<?= View::asset('js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= View::asset('js/theme-gf.js') ?>" defer></script>
</body>
</html>
