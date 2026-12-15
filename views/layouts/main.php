<?php
use App\Core\Auth;
use App\Core\Brand;
use App\Core\View;

$currentUser = Auth::user();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$appName = Brand::name();

// Aviso de actualización: solo para el rol `admin` del sistema. Se come
// cualquier error (BD a medio migrar, lock ilegible) porque un banner no puede
// tumbar la pantalla que el usuario ha pedido. La comprobación es de solo
// lectura: no aplica nada.
$avisoActualizacion = null;
if (($currentUser['role_name'] ?? '') === 'admin') {
    try {
        $vfUpdater = new \App\Services\Updater(\App\Core\Config::all(), dirname(__DIR__, 2));
        $vfEstado = $vfUpdater->estado();
        if ($vfEstado['puede_actualizar']) {
            $avisoActualizacion = $vfEstado;
        }
    } catch (\Throwable $e) {
        $avisoActualizacion = null;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= View::escape($pageDescription ?? 'VanillaForms — sistema de formularios web simple y rápido.') ?>">
    <meta property="og:title" content="<?= isset($pageTitle) ? View::escape($pageTitle) . ' — ' : '' ?><?= View::escape($appName) ?>">
    <meta property="og:description" content="<?= View::escape($pageDescription ?? 'VanillaForms — sistema de formularios web simple y rápido.') ?>">
    <meta property="og:type" content="website">
    <title><?= isset($pageTitle) ? View::escape($pageTitle) . ' — ' : '' ?><?= View::escape($appName) ?></title>
    <?= View::favicon() ?>
    <link rel="stylesheet" href="<?= View::asset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= View::asset('css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= View::asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= View::asset('css/theme-gf.css') ?>">
    <?= View::brandStyle() ?>
</head>
<?php // `data-csrf` es el token global del panel: `app.js` lo lee para mandarlo
      // en `X-CSRF-Token` en los POST que se hacen por fetch SIN formulario
      // (un `FormData` de un formulario ya lleva su `_token`). Vive en `<body>`
      // y no en cada tarjeta porque el token es de la SESIÓN, no de la vista:
      // duplicarlo por pantalla era una forma de que se quedara viejo en un
      // trozo y pareciera un fallo de CSRF que no existe. Las páginas públicas
      // del fill no pasan por este layout (`View::render(..., null)`). ?>
<body data-csrf="<?= View::escape(\App\Core\Csrf::token()) ?>">
<div class="app-shell">
    <?php // La navegación es una sidebar. En `lg+` es una columna fija; por
          // debajo se comporta como cajón (`offcanvas-lg`) que abre desde la
          // barra fina de móvil. El plegado lo hace Bootstrap, no hay JS propio:
          // al pulsar un enlace la página navega y el cajón se recarga cerrado. ?>
    <aside class="app-sidebar offcanvas-lg offcanvas-start" id="appSidebar" tabindex="-1" aria-label="Navegación principal">
        <div class="app-sidebar-inner d-flex flex-column">
            <div class="offcanvas-header app-sidebar-close">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Cerrar la navegación"></button>
            </div>
            <a class="app-sidebar-brand app-navbar" href="/">
                <?= View::brandLogo('app-logo') ?>
                <span class="app-sidebar-label fw-bold"><?= View::escape($appName) ?></span>
            </a>
            <?php
            $vfAdminItems = array_filter(
                \App\Core\AdminNavigation::adminItems(),
                static fn (array $item): bool => $currentUser && \App\Core\Auth::can($item['permission'])
            );
            $vfSettingsItems = array_filter(
                \App\Core\AdminNavigation::settingsItems(),
                static fn (array $item): bool => $currentUser && \App\Core\Auth::can($item['permission'])
            );
            $vfAdminActive = \App\Core\AdminNavigation::adminActiveKey($currentPath);
            $vfSettingsActive = \App\Core\AdminNavigation::settingsActiveKey($currentPath);
            ?>
            <ul class="nav flex-column app-sidebar-nav">
                <?php // Cada enlace se enseña solo si su destino le va a dejar pasar.
                      // El caso que motivó el gate: `approver` tiene `dashboard.view`
                      // y `forms.review`, pero NO `forms.create`, así que un botón
                      // «Nuevo formulario» para él es un 403
                      // con toda la pinta de un botón que funciona. ?>
                <?php if ($currentUser && \App\Core\Auth::can('dashboard.view')): ?>
                <li class="nav-item"><a class="nav-link <?= $currentPath === '/dashboard' || $currentPath === '/' ? 'active' : '' ?>" href="/dashboard"><i class="fa-solid fa-gauge" aria-hidden="true"></i><span class="app-sidebar-label">Dashboard</span></a></li>
                <?php endif; ?>
                <?php // F3 — La bandeja solo aparece a quien puede aprobar. Sin este
                      // gate en la vista, el enlace y un 403: la navegación
                      // prometería una pantalla que el usuario no puede abrir. ?>
                <?php if ($currentUser && \App\Core\Auth::can('forms.review')): ?>
                <li class="nav-item"><a class="nav-link <?= $currentPath === '/review' ? 'active' : '' ?>" href="/review"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i><span class="app-sidebar-label">Revisión</span></a></li>
                <?php endif; ?>
                <?php if ($vfAdminItems !== []): ?>
                <li class="nav-item app-sidebar-group">
                    <details<?= $vfAdminActive !== null ? ' open' : '' ?>>
                        <summary class="app-sidebar-group-toggle<?= $vfAdminActive !== null ? ' active' : '' ?>">
                            <i class="fa-solid fa-user-gear" aria-hidden="true"></i>
                            <span class="app-sidebar-label">Administración</span>
                            <i class="fa-solid fa-chevron-down app-sidebar-group-caret" aria-hidden="true"></i>
                        </summary>
                        <ul class="list-unstyled app-sidebar-subnav">
                            <?php foreach ($vfAdminItems as $vfKey => $vfItem): ?>
                            <li>
                                <a class="app-sidebar-sublink <?= $vfAdminActive === $vfKey ? 'active' : '' ?>" href="<?= View::escape($vfItem['path']) ?>" title="<?= View::escape($vfItem['label']) ?>"<?= $vfAdminActive === $vfKey ? ' aria-current="page"' : '' ?>>
                                    <i class="fa-solid <?= View::escape($vfItem['icon']) ?>" aria-hidden="true"></i>
                                    <span><?= View::escape($vfItem['label']) ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                </li>
                <?php endif; ?>
                <?php if ($vfSettingsItems !== []): ?>
                <li class="nav-item app-sidebar-group">
                    <details<?= $vfSettingsActive !== null ? ' open' : '' ?>>
                        <summary class="app-sidebar-group-toggle<?= $vfSettingsActive !== null ? ' active' : '' ?>">
                            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                            <span class="app-sidebar-label">Ajustes de la instancia</span>
                            <i class="fa-solid fa-chevron-down app-sidebar-group-caret" aria-hidden="true"></i>
                        </summary>
                        <ul class="list-unstyled app-sidebar-subnav">
                            <?php foreach (\App\Core\AdminNavigation::settingsGroups() as $vfGroup): ?>
                                <?php
                                $vfGroupKeys = array_values(array_filter(
                                    $vfGroup['keys'],
                                    static fn (string $key): bool => isset($vfSettingsItems[$key])
                                ));
                                ?>
                                <?php if ($vfGroupKeys === []) { continue; } ?>
                                <?php if ($vfGroup['title'] !== ''): ?>
                                <li class="app-sidebar-subgroup-title"><?= View::escape($vfGroup['title']) ?></li>
                                <?php endif; ?>
                                <?php foreach ($vfGroupKeys as $vfKey): $vfItem = $vfSettingsItems[$vfKey]; ?>
                                <li>
                                    <a class="app-sidebar-sublink <?= $vfSettingsActive === $vfKey ? 'active' : '' ?>" href="<?= View::escape($vfItem['path']) ?>" title="<?= View::escape($vfItem['label']) ?>"<?= $vfSettingsActive === $vfKey ? ' aria-current="page"' : '' ?>>
                                        <i class="fa-solid <?= View::escape($vfItem['icon']) ?>" aria-hidden="true"></i>
                                        <span><?= View::escape($vfItem['label']) ?></span>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                </li>
                <?php endif; ?>
            </ul>
            <?php if ($currentUser && \App\Core\Auth::can('forms.create')): ?>
            <div class="app-sidebar-cta">
                <a href="/dashboard" class="btn btn-light app-btn-create w-100">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i><span class="app-sidebar-label">Nuevo formulario</span>
                </a>
            </div>
            <?php endif; ?>
            <?php // El usuario vive abajo y a TODO el ancho de la barra. No es un
                  // desplegable flotante (`.dropdown`): es un colapsable que se
                  // abre HACIA ARRIBA —el panel va ANTES del botón, que queda
                  // pegado al borde inferior— y lo gobierna Bootstrap con
                  // `data-bs-toggle="collapse"`, sin JS propio. Así el bloque
                  // comparte el degradado de la barra en vez de salirse a una
                  // caja blanca por encima del borde. ?>
            <div class="app-sidebar-user mt-auto">
                <div class="collapse app-sidebar-user-menu" id="sidebarUserMenu">
                    <ul class="list-unstyled m-0">
                        <li><span class="app-sidebar-user-email"><?= View::escape($currentUser['email'] ?? '') ?></span></li>
                        <li><a class="app-sidebar-user-link" href="/account/brand"><i class="fa-solid fa-palette" aria-hidden="true"></i>Mi marca y colores</a></li>
                        <li><a class="app-sidebar-user-link" href="/account/password"><i class="fa-solid fa-user-shield" aria-hidden="true"></i>Seguridad de mi cuenta</a></li>
                        <li>
                            <form method="post" action="/logout" class="m-0">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="app-sidebar-user-link app-sidebar-user-danger"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>Cerrar sesión</button>
                            </form>
                        </li>
                    </ul>
                </div>
                <button type="button" class="app-sidebar-user-btn" data-bs-toggle="collapse" data-bs-target="#sidebarUserMenu" aria-expanded="false" aria-controls="sidebarUserMenu">
                    <span class="app-avatar"><?= View::escape(strtoupper(substr($currentUser['name'] ?? 'U', 0, 1))) ?></span>
                    <span class="app-sidebar-label app-sidebar-user-name">
                        <span class="app-sidebar-user-text"><?= View::escape($currentUser['name'] ?? '') ?></span>
                        <span class="badge text-bg-light app-role-badge"><?= View::escape($currentUser['role_name'] ?? '') ?></span>
                    </span>
                    <i class="fa-solid fa-chevron-up app-sidebar-user-caret" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </aside>

    <div class="app-content d-flex flex-column min-vh-100">
        <?php
        $headerInitials = '';
        if ($currentUser !== null) {
            $hParts = preg_split('/\s+/', trim((string) ($currentUser['name'] ?? ''))) ?: [];
            foreach (array_slice($hParts, 0, 2) as $hp) {
                if ($hp !== '') {
                    $headerInitials .= mb_strtoupper(mb_substr($hp, 0, 1));
                }
            }
            if ($headerInitials === '') {
                $headerInitials = 'U';
            }
        }
        ?>
        <header class="app-topbar app-navbar gf-app-topbar sticky-top">
            <div class="gf-app-topbar-left">
                <button class="app-topbar-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Abrir la navegación">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <a class="app-topbar-brand d-lg-none" href="/">
                    <?= View::brandLogo('app-logo') ?>
                    <span class="fw-bold"><?= View::escape($appName) ?></span>
                </a>
                <nav class="gf-app-topnav d-none d-lg-flex" aria-label="Accesos rápidos">
                    <a href="/" class="gf-app-topnav-link">
                        <i class="fa-solid fa-house me-1" aria-hidden="true"></i>Inicio
                    </a>
                    <a href="/dashboard" class="gf-app-topnav-link<?= $currentPath === '/dashboard' ? ' is-active' : '' ?>">
                        <i class="fa-solid fa-table-cells-large me-1" aria-hidden="true"></i>Mis formularios
                    </a>
                    <?php if ($currentUser && \App\Core\Auth::can('forms.review')): ?>
                    <a href="/review" class="gf-app-topnav-link<?= $currentPath === '/review' ? ' is-active' : '' ?>">
                        <i class="fa-solid fa-clipboard-check me-1" aria-hidden="true"></i>Revisión
                    </a>
                    <?php endif; ?>
                </nav>
            </div>

            <div class="gf-app-topbar-right">
                <?php if ($currentUser !== null): ?>
                <div class="dropdown">
                    <button type="button" class="gf-app-profile-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Perfil de <?= View::escape((string) ($currentUser['name'] ?? '')) ?>">
                        <span class="gf-app-profile-avatar" aria-hidden="true"><?= View::escape($headerInitials) ?></span>
                        <span class="gf-app-profile-name d-none d-sm-inline"><?= View::escape((string) ($currentUser['name'] ?? '')) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end gf-app-profile-menu">
                        <li class="gf-app-profile-head">
                            <div class="fw-semibold small"><?= View::escape((string) ($currentUser['name'] ?? '')) ?></div>
                            <div class="text-muted" style="font-size:.78rem;"><?= View::escape((string) ($currentUser['email'] ?? '')) ?></div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/"><i class="fa-solid fa-house me-2"></i>Página de inicio</a></li>
                        <li><a class="dropdown-item" href="/dashboard"><i class="fa-solid fa-table-cells-large me-2"></i>Mis formularios</a></li>
                        <li><a class="dropdown-item" href="/account/brand"><i class="fa-solid fa-palette me-2"></i>Mi marca y colores</a></li>
                        <li><a class="dropdown-item" href="/account/password"><i class="fa-solid fa-user-shield me-2"></i>Seguridad de mi cuenta</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="/logout" class="m-0">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar sesión
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </header>

<main class="container-fluid py-4 main-container flex-grow-1">
    <?php if ($avisoActualizacion !== null): ?>
        <div class="alert alert-info app-alert d-flex flex-wrap align-items-center gap-2" role="status">
            <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>
            <span>
                Hay una actualización pendiente
                <?php if ($avisoActualizacion['app_pendiente']): ?>
                    (<?= View::escape($avisoActualizacion['app_version_instalada']) ?>
                    → <?= View::escape($avisoActualizacion['app_version_actual']) ?>)
                <?php endif; ?>.
            </span>
            <a href="/update.php" class="btn btn-outline-primary ms-auto app-form-cta">Revisar actualización</a>
        </div>
    <?php endif; ?>
    <?php if (\App\Core\Session::hasFlash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show app-alert" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i><?= View::escape(\App\Core\Session::getFlash('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (\App\Core\Session::hasFlash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show app-alert" role="alert">
            <i class="fa-solid fa-circle-xmark me-1"></i><?= View::escape(\App\Core\Session::getFlash('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="text-center text-muted small py-4 app-footer">
    <span class="mx-2">© <?= date('Y') ?> <?= View::escape($appName) ?></span>
</footer>
    </div>
</div>

<?php // F0.4-tres — el diálogo de confirmación del panel. UNO, aquí, y no uno en
      // cada vista: `confirm()` del navegador no se puede estilar ni traducir y
      // además es el prompt feo que hay que sustituir; este es un `role="dialog"`
      // de Bootstrap, con trampa de foco, `Esc`, vuelta del foco al botón y el
      // texto puesto por `textContent` (`app.js`).
      //
      // Va como hijo DIRECTO de `<body>` y no dentro de `<main>`: Bootstrap lleva
      // el `.modal` a `display: none`, así que cualquier contenedor con `display`
      // distinto lo deja invisible para siempre (lo pasó con `#addFieldModal`).
      // Los dos botones de «cerrar» usan `data-bs-dismiss` y los ata Bootstrap:
      // el JS solo decide si se envía, y pone el foco en «Cancelar» al abrir. ?>
<div class="modal fade" id="vfConfirm" tabindex="-1" aria-labelledby="vfConfirmTitle" aria-describedby="vfConfirmText" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content app-confirm">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold mb-0" id="vfConfirmTitle">
                    <i class="fa-solid fa-circle-exclamation text-warning me-2" aria-hidden="true"></i>Confirmar la acción
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar sin continuar"></button>
            </div>
            <div class="modal-body py-2">
                <p class="mb-0" id="vfConfirmText"></p>
                <div class="d-none mt-3" id="vfConfirmReasonBox">
                    <label for="vfConfirmReason" class="form-label">Motivo <span class="text-muted fw-normal">(opcional)</span></label>
                    <textarea class="form-control" id="vfConfirmReason" rows="3" maxlength="1000" placeholder="Explica qué debe corregir el dueño antes de reenviarlo."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" id="vfConfirmCancel" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="vfConfirmOk">Sí, continuar</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= View::asset('js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= View::asset('js/app.js') ?>"></script>
<script src="<?= View::asset('js/theme-gf.js') ?>" defer></script>
</body>
</html>