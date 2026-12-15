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
    <title><?= View::escape($appName) ?> — Formularios en línea</title>
    <?= View::favicon() ?>
    <link rel="stylesheet" href="<?= View::asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= View::asset('css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= View::asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= View::asset('css/landing.css') ?>">
    <?= View::brandStyle() ?>
</head>
<body class="vf-landing-body">
    <?= $content ?>
    <script src="<?= View::asset('js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= View::asset('js/landing.js') ?>" defer></script>
</body>
</html>
