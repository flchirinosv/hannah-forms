<?php
use App\Core\Auth;
use App\Core\Brand;
use App\Core\Csrf;
use App\Core\View;

$appName = Brand::name();
$regOpen = !empty($registrationEnabled);
$currentUser = is_array($user ?? null) ? $user : null;
$userInitials = '';
if ($currentUser !== null) {
    $parts = preg_split('/\s+/', trim((string) ($currentUser['name'] ?? ''))) ?: [];
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $userInitials .= mb_strtoupper(mb_substr($p, 0, 1));
        }
    }
    if ($userInitials === '') {
        $userInitials = 'U';
    }
}
$templateList = is_array($templates ?? null) ? array_slice($templates, 0, 3) : [];
?>
<header class="gf-navbar sticky-top" id="inicio">
    <div class="container-xl gf-navbar-inner">
        <a href="#inicio" class="gf-brand text-decoration-none">
            <span class="gf-brand-mark"><?= View::brandLogo('gf-brand-logo') ?></span>
            <span class="gf-brand-name"><?= View::escape($appName) ?></span>
        </a>

        <nav class="gf-nav-links d-none d-lg-flex" aria-label="Navegación principal">
            <a href="#creacion" class="gf-nav-link">Creación</a>
            <a href="#personalizacion" class="gf-nav-link">Personalización</a>
            <a href="#analisis" class="gf-nav-link">Análisis</a>
            <a href="#seguridad" class="gf-nav-link">Seguridad</a>
            <a href="#faqs" class="gf-nav-link">Preguntas frecuentes</a>
        </nav>

        <div class="gf-nav-actions">
            <?php if ($currentUser !== null): ?>
                <a href="/dashboard" class="btn gf-btn-outline d-none d-sm-inline-flex">Mis formularios</a>
                <div class="dropdown">
                    <button type="button" class="gf-profile-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Perfil de <?= View::escape((string) ($currentUser['name'] ?? '')) ?>">
                        <span class="gf-profile-avatar" aria-hidden="true"><?= View::escape($userInitials) ?></span>
                        <span class="gf-profile-name d-none d-md-inline"><?= View::escape((string) ($currentUser['name'] ?? '')) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end gf-profile-menu">
                        <li class="gf-profile-header">
                            <div class="gf-profile-full-name"><?= View::escape((string) ($currentUser['name'] ?? '')) ?></div>
                            <div class="gf-profile-email"><?= View::escape((string) ($currentUser['email'] ?? '')) ?></div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="/dashboard">
                                <i class="fa-solid fa-gauge me-2"></i>Mis formularios
                            </a>
                        </li>
                        <?php if (Auth::can('forms.review')): ?>
                        <li>
                            <a class="dropdown-item" href="/review">
                                <i class="fa-solid fa-clipboard-check me-2"></i>Revisión
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (Auth::can('admin.access')): ?>
                        <li>
                            <a class="dropdown-item" href="/admin">
                                <i class="fa-solid fa-user-gear me-2"></i>Administración
                            </a>
                        </li>
                        <?php endif; ?>
                        <li>
                            <a class="dropdown-item" href="/account/brand">
                                <i class="fa-solid fa-palette me-2"></i>Mi marca y colores
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="/account/password">
                                <i class="fa-solid fa-key me-2"></i>Cambiar contraseña
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="/logout" class="m-0">
                                <?= Csrf::field() ?>
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar sesión
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <?php if ($regOpen): ?>
                    <a href="/register" class="btn gf-btn-outline d-none d-sm-inline-flex">Crear cuenta</a>
                <?php else: ?>
                    <a href="#creacion" class="btn gf-btn-outline d-none d-sm-inline-flex">Explorar funciones</a>
                <?php endif; ?>
                <a href="/login" class="btn gf-btn-primary">Acceder</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main>
    <!-- Hero asimétrico (2 columnas) -->
    <section class="gf-hero">
        <div class="container-xl">
            <div class="row align-items-center g-5">
                <div class="col-lg-5">
                    <div class="gf-hero-eyebrow">
                        <span class="gf-product-badge" aria-hidden="true">
                            <i class="fa-solid fa-list-check"></i>
                        </span>
                        <span class="gf-eyebrow-text"><?= View::escape($appName) ?></span>
                    </div>

                    <h1 class="gf-hero-title">
                        Formularios en línea para obtener estadísticas rápidamente
                    </h1>

                    <p class="gf-hero-subtitle">
                        Crea y comparte formularios, encuestas y cuestionarios fácilmente desde tu propia instancia, y analiza las respuestas en tiempo real.
                    </p>

                    <div class="gf-hero-ctas">
                        <?php if ($currentUser !== null): ?>
                            <a href="/dashboard" class="btn gf-btn-primary gf-btn-lg">Ir a mis formularios</a>
                            <a href="#personalizacion" class="btn gf-btn-outline gf-btn-lg">Explorar funciones</a>
                        <?php else: ?>
                            <a href="/login" class="btn gf-btn-primary gf-btn-lg">Acceder</a>
                            <?php if ($regOpen): ?>
                                <a href="/register" class="btn gf-btn-outline gf-btn-lg">Crear una cuenta</a>
                            <?php else: ?>
                                <a href="#personalizacion" class="btn gf-btn-outline gf-btn-lg">Ver cómo funciona</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-7">
                    <!-- Maqueta en capas del producto (HTML/CSS puro) -->
                    <div class="gf-hero-stage" aria-hidden="true">
                        <div class="gf-stage-backdrop"></div>

                        <!-- Tarjeta principal del formulario -->
                        <div class="gf-mock-card gf-mock-form-main">
                            <div class="gf-mock-accent-bar"></div>
                            <div class="gf-mock-body">
                                <div class="gf-mock-form-title">Tu opinión importa</div>
                                <div class="gf-mock-form-desc">Ayúdanos a mejorar el servicio en menos de 2 minutos.</div>

                                <div class="gf-mock-question">
                                    <div class="gf-mock-q-label">¿Cómo calificarías tu experiencia general?</div>
                                    <div class="gf-mock-stars">
                                        <i class="fa-solid fa-star is-filled"></i>
                                        <i class="fa-solid fa-star is-filled"></i>
                                        <i class="fa-solid fa-star is-filled"></i>
                                        <i class="fa-solid fa-star is-filled"></i>
                                        <i class="fa-regular fa-star"></i>
                                    </div>
                                </div>

                                <div class="gf-mock-question">
                                    <div class="gf-mock-q-label">¿Recomendarías este servicio?</div>
                                    <div class="gf-mock-radio-list">
                                        <div class="gf-mock-radio is-checked"><span class="gf-dot"></span> Sí, definitivamente</div>
                                        <div class="gf-mock-radio"><span class="gf-dot"></span> Probablemente</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Popover flotante de tema/color -->
                        <div class="gf-mock-card gf-mock-theme-pop">
                            <div class="gf-mock-pop-title">
                                <i class="fa-solid fa-palette"></i> Tema
                            </div>
                            <div class="gf-swatch-row">
                                <span class="gf-swatch gf-sw-purple is-active"></span>
                                <span class="gf-swatch gf-sw-blue"></span>
                                <span class="gf-swatch gf-sw-green"></span>
                                <span class="gf-swatch gf-sw-amber"></span>
                                <span class="gf-swatch gf-sw-red"></span>
                            </div>
                        </div>

                        <!-- Tarjeta flotante de analítica (dona + barras) -->
                        <div class="gf-mock-card gf-mock-analytics-pop">
                            <div class="gf-mock-pop-head">
                                <span>Análisis</span>
                                <span class="gf-mock-pill-green">En vivo</span>
                            </div>
                            <div class="gf-mock-chart-row">
                                <div class="gf-donut"></div>
                                <div class="gf-donut-legend">
                                    <div><span class="gf-leg-dot gf-sw-green"></span> 50%</div>
                                    <div><span class="gf-leg-dot gf-sw-purple"></span> 25%</div>
                                    <div><span class="gf-leg-dot gf-sw-amber"></span> 25%</div>
                                </div>
                            </div>
                            <div class="gf-mini-bars">
                                <span class="gf-bar gf-bar-1"></span>
                                <span class="gf-bar gf-bar-2"></span>
                                <span class="gf-bar gf-bar-3"></span>
                                <span class="gf-bar gf-bar-4"></span>
                                <span class="gf-bar gf-bar-5"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Subnavegación flotante en píldora -->
    <div class="gf-subnav-wrap">
        <nav class="gf-subnav-pill" aria-label="Secciones de la página" data-gf-subnav>
            <a href="#creacion" class="gf-subnav-link is-active">Creación</a>
            <a href="#personalizacion" class="gf-subnav-link">Personalización</a>
            <a href="#analisis" class="gf-subnav-link">Análisis</a>
            <a href="#seguridad" class="gf-subnav-link">Seguridad</a>
            <a href="#faqs" class="gf-subnav-link">Preguntas frecuentes</a>
        </nav>
    </div>

    <!-- Sección 1: Creación -->
    <section class="gf-section" id="creacion">
        <div class="container-xl">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="gf-visual-canvas gf-canvas-lavender" aria-hidden="true">
                        <div class="gf-builder-mock">
                            <div class="gf-mock-card gf-builder-card">
                                <div class="gf-mock-accent-bar"></div>
                                <div class="gf-mock-body">
                                    <div class="gf-mock-form-title">Satisfacción del cliente</div>
                                    <div class="gf-mock-radio-list mt-3">
                                        <div class="gf-mock-radio is-checked"><span class="gf-dot"></span> Muy satisfecho</div>
                                        <div class="gf-mock-radio"><span class="gf-dot"></span> Satisfecho</div>
                                        <div class="gf-mock-radio"><span class="gf-dot"></span> Neutral</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Menú desplegable de tipos de pregunta -->
                            <div class="gf-mock-card gf-type-menu">
                                <div class="gf-type-item"><i class="fa-solid fa-minus"></i> Respuesta corta</div>
                                <div class="gf-type-item"><i class="fa-solid fa-align-left"></i> Párrafo</div>
                                <div class="gf-type-item is-selected"><i class="fa-regular fa-circle-dot"></i> Opción múltiple</div>
                                <div class="gf-type-item"><i class="fa-regular fa-square-check"></i> Casillas</div>
                                <div class="gf-type-item"><i class="fa-solid fa-caret-down"></i> Desplegable</div>
                                <div class="gf-type-item"><i class="fa-solid fa-cloud-arrow-up"></i> Subida de archivos</div>
                                <div class="gf-type-item"><i class="fa-solid fa-sliders"></i> Escala lineal / NPS</div>
                            </div>

                            <!-- Barra lateral flotante -->
                            <div class="gf-mock-card gf-float-rail">
                                <span class="gf-rail-btn is-primary"><i class="fa-solid fa-plus"></i></span>
                                <span class="gf-rail-btn"><i class="fa-solid fa-layer-group"></i></span>
                                <span class="gf-rail-btn"><i class="fa-solid fa-file-lines"></i></span>
                                <span class="gf-rail-btn"><i class="fa-solid fa-eye"></i></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <h2 class="gf-section-title">Crea formularios fáciles de usar de manera sencilla</h2>
                    <p class="gf-section-lead">
                        Construye encuestas y cuestionarios arrastrando y soltando preguntas, secciones y saltos de página. El constructor guarda tu borrador automáticamente para que pruebes el resultado en vista previa antes de publicar.
                    </p>
                    <ul class="gf-feature-checks">
                        <li><i class="fa-solid fa-check"></i> Más de una docena de tipos de campo, escalas y adjuntos seguros</li>
                        <li><i class="fa-solid fa-check"></i> Autoguardado en borrador y vista previa real sin alterar respuestas</li>
                        <li><i class="fa-solid fa-check"></i> Validaciones, campos obligatorios y modo cuestionario con puntaje</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección 2: Personalización (Pestañas verticales interactivas) -->
    <section class="gf-section gf-section-alt" id="personalizacion">
        <div class="container-xl">
            <div class="gf-section-header text-center">
                <h2 class="gf-section-title">Personaliza los formularios según tus necesidades</h2>
                <p class="gf-section-lead mx-auto">
                    Adapta la estructura, la lógica y la apariencia de cada formulario para que encaje con tu equipo y tu marca.
                </p>
            </div>

            <div class="row align-items-center g-5" data-gf-tabs="personalizacion">
                <div class="col-lg-6">
                    <div class="gf-tab-stage">
                        <!-- Panel 1: Plantillas -->
                        <div class="gf-tab-panel is-active" data-gf-panel="tpl" aria-hidden="false">
                            <div class="gf-visual-canvas gf-canvas-blue">
                                <div class="gf-tpl-stack">
                                    <?php
                                    $tplFallbacks = [
                                        ['title' => 'Encuesta de satisfacción', 'icon' => 'fa-face-smile', 'tone' => 'purple'],
                                        ['title' => 'Control de asistencia', 'icon' => 'fa-clipboard-check', 'tone' => 'blue'],
                                        ['title' => 'Inscripción a evento', 'icon' => 'fa-calendar-check', 'tone' => 'green'],
                                    ];
                                    for ($i = 0; $i < 3; $i++):
                                        $tplTitle = isset($templateList[$i]['title']) && is_string($templateList[$i]['title'])
                                            ? $templateList[$i]['title']
                                            : $tplFallbacks[$i]['title'];
                                        $tplIcon = $tplFallbacks[$i]['icon'];
                                        $tplTone = $tplFallbacks[$i]['tone'];
                                    ?>
                                        <div class="gf-mock-card gf-tpl-card gf-tpl-<?= View::escape($tplTone) ?>">
                                            <div class="gf-tpl-badge"><i class="fa-solid <?= View::escape($tplIcon) ?>"></i></div>
                                            <div>
                                                <div class="gf-tpl-title"><?= View::escape($tplTitle) ?></div>
                                                <div class="gf-tpl-lines"><span></span><span></span></div>
                                            </div>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 2: Lógica condicional -->
                        <div class="gf-tab-panel" data-gf-panel="logic" hidden>
                            <div class="gf-visual-canvas gf-canvas-lavender">
                                <div class="gf-mock-card gf-logic-card">
                                    <div class="gf-mock-accent-bar"></div>
                                    <div class="gf-mock-body">
                                        <div class="gf-logic-chip"><i class="fa-solid fa-code-branch"></i> Lógica condicional</div>
                                        <div class="gf-mock-q-label mt-2">¿Asistirás de forma presencial?</div>
                                        <div class="gf-logic-row">
                                            <span><i class="fa-regular fa-circle-dot text-primary"></i> Sí</span>
                                            <span class="gf-logic-target">Ir a Sección 2: Logística <i class="fa-solid fa-chevron-down"></i></span>
                                        </div>
                                        <div class="gf-logic-row">
                                            <span><i class="fa-regular fa-circle"></i> No</span>
                                            <span class="gf-logic-target">Ir a Envío final <i class="fa-solid fa-chevron-down"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 3: Marca -->
                        <div class="gf-tab-panel" data-gf-panel="brand" hidden>
                            <div class="gf-visual-canvas gf-canvas-peach">
                                <div class="gf-mock-card gf-brand-mock">
                                    <div class="gf-brand-banner">
                                        <span class="gf-brand-banner-title"><?= View::escape($appName) ?></span>
                                        <span class="gf-brand-banner-sub">Encuesta institucional</span>
                                    </div>
                                    <div class="gf-mock-body">
                                        <div class="gf-mock-pop-title">Color y fondo de marca</div>
                                        <div class="gf-swatch-row mt-2">
                                            <span class="gf-swatch gf-sw-blue is-active"></span>
                                            <span class="gf-swatch gf-sw-purple"></span>
                                            <span class="gf-swatch gf-sw-green"></span>
                                            <span class="gf-swatch gf-sw-amber"></span>
                                            <span class="gf-swatch gf-sw-red"></span>
                                        </div>
                                        <div class="gf-tpl-lines mt-3"><span></span><span></span></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 4: Responsivo / Embed -->
                        <div class="gf-tab-panel" data-gf-panel="mobile" hidden>
                            <div class="gf-visual-canvas gf-canvas-mint">
                                <div class="gf-devices-mock">
                                    <div class="gf-mock-card gf-device-desktop">
                                        <div class="gf-mock-accent-bar"></div>
                                        <div class="gf-mock-body">
                                            <div class="gf-mock-q-label">Formulario web / iframe</div>
                                            <div class="gf-tpl-lines mt-2"><span></span><span></span></div>
                                            <div class="gf-mock-submit-pill mt-3">Enviar</div>
                                        </div>
                                    </div>
                                    <div class="gf-mock-card gf-device-phone">
                                        <div class="gf-phone-notch"></div>
                                        <div class="gf-mock-accent-bar"></div>
                                        <div class="gf-mock-body">
                                            <div class="gf-tpl-lines"><span></span><span></span></div>
                                            <div class="gf-mock-submit-pill mt-3">Enviar</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="gf-vtabs" role="tablist" aria-label="Opciones de personalización">
                        <button type="button" class="gf-vtab is-active" role="tab" aria-selected="true" data-gf-tab="tpl">
                            <span class="gf-vtab-bar" aria-hidden="true"></span>
                            <span class="gf-vtab-content">
                                <span class="gf-vtab-title">Elige entre plantillas prediseñadas</span>
                                <span class="gf-vtab-desc">Arranca en segundos con plantillas listas para encuestas de satisfacción, control de asistencia, inscripción a eventos o cuestionarios de evaluación.</span>
                            </span>
                        </button>

                        <button type="button" class="gf-vtab" role="tab" aria-selected="false" data-gf-tab="logic">
                            <span class="gf-vtab-bar" aria-hidden="true"></span>
                            <span class="gf-vtab-content">
                                <span class="gf-vtab-title">Crea flujos condicionales y cuestionarios</span>
                                <span class="gf-vtab-desc">Muestra u oculta preguntas, secciones y páginas enteras según respuestas anteriores, con validación sincronizada en servidor y cliente.</span>
                            </span>
                        </button>

                        <button type="button" class="gf-vtab" role="tab" aria-selected="false" data-gf-tab="brand">
                            <span class="gf-vtab-bar" aria-hidden="true"></span>
                            <span class="gf-vtab-content">
                                <span class="gf-vtab-title">Refleja la identidad de tu marca</span>
                                <span class="gf-vtab-desc">Personaliza logo, favicon, colores primarios, degradados y fondos tanto a nivel de instancia como en cada formulario individual.</span>
                            </span>
                        </button>

                        <button type="button" class="gf-vtab" role="tab" aria-selected="false" data-gf-tab="mobile">
                            <span class="gf-vtab-bar" aria-hidden="true"></span>
                            <span class="gf-vtab-content">
                                <span class="gf-vtab-title">Responde desde cualquier dispositivo</span>
                                <span class="gf-vtab-desc">Comparte por enlace directo, código QR SVG o incrustado en tu sitio web mediante iframe, adaptado a escritorio y móvil.</span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección 3: Análisis y colaboración -->
    <section class="gf-section" id="analisis">
        <div class="container-xl">
            <div class="gf-section-header text-center">
                <h2 class="gf-section-title">Mejora la toma de decisiones con estadísticas basadas en datos</h2>
                <p class="gf-section-lead mx-auto">
                    Revisa gráficos automáticos al instante, exporta tus datos y coordina revisiones antes de publicar.
                </p>
            </div>

            <div class="row align-items-center g-5" data-gf-tabs="analisis">
                <div class="col-lg-5 order-2 order-lg-1">
                    <div class="gf-vtabs" role="tablist" aria-label="Funciones de análisis">
                        <button type="button" class="gf-vtab is-active" role="tab" aria-selected="true" data-gf-tab="charts">
                            <span class="gf-vtab-bar" aria-hidden="true"></span>
                            <span class="gf-vtab-content">
                                <span class="gf-vtab-title">Visualiza las respuestas en tiempo real</span>
                                <span class="gf-vtab-desc">Consulta totales, promedios, distribuciones por opción y evolución diaria con gráficos claros apenas llegan los envíos.</span>
                            </span>
                        </button>

                        <button type="button" class="gf-vtab" role="tab" aria-selected="false" data-gf-tab="export">
                            <span class="gf-vtab-bar" aria-hidden="true"></span>
                            <span class="gf-vtab-content">
                                <span class="gf-vtab-title">Exporta datos o integra con webhooks</span>
                                <span class="gf-vtab-desc">Descarga resultados en CSV o JSON con un clic, recibe alertas por correo y conecta webhooks automáticos con tus sistemas internos.</span>
                            </span>
                        </button>

                        <button type="button" class="gf-vtab" role="tab" aria-selected="false" data-gf-tab="team">
                            <span class="gf-vtab-bar" aria-hidden="true"></span>
                            <span class="gf-vtab-content">
                                <span class="gf-vtab-title">Gestiona participantes y aprobaciones en equipo</span>
                                <span class="gf-vtab-desc">Importa padrones de participantes con códigos personales, envía invitaciones y recordatorios, y aprueba formularios desde la bandeja de revisión.</span>
                            </span>
                        </button>
                    </div>
                </div>

                <div class="col-lg-7 order-1 order-lg-2">
                    <div class="gf-tab-stage">
                        <!-- Panel 1: Gráficos -->
                        <div class="gf-tab-panel is-active" data-gf-panel="charts" aria-hidden="false">
                            <div class="gf-visual-canvas gf-canvas-blue">
                                <div class="gf-mock-card gf-resp-card">
                                    <div class="gf-resp-header">
                                        <div>
                                            <div class="gf-resp-count">234 respuestas</div>
                                            <div class="gf-resp-sub">Actualización automática</div>
                                        </div>
                                        <span class="gf-mock-pill-green"><i class="fa-solid fa-circle-check"></i> Aceptando respuestas</span>
                                    </div>
                                    <div class="gf-resp-charts">
                                        <div class="gf-donut gf-donut-lg"></div>
                                        <div class="gf-bar-group">
                                            <div class="gf-hbar"><span>Excelente</span><div><i style="width: 78%"></i></div></div>
                                            <div class="gf-hbar"><span>Muy bueno</span><div><i style="width: 54%"></i></div></div>
                                            <div class="gf-hbar"><span>Bueno</span><div><i style="width: 28%"></i></div></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 2: Exportación y Webhooks -->
                        <div class="gf-tab-panel" data-gf-panel="export" hidden>
                            <div class="gf-visual-canvas gf-canvas-mint">
                                <div class="gf-mock-card gf-export-card">
                                    <div class="gf-mock-pop-head">
                                        <span>Exportación e integraciones</span>
                                        <span class="gf-mock-pill-blue">Activo</span>
                                    </div>
                                    <div class="gf-export-pills">
                                        <span class="gf-export-chip"><i class="fa-solid fa-file-csv"></i> Exportar CSV</span>
                                        <span class="gf-export-chip"><i class="fa-solid fa-file-code"></i> Exportar JSON</span>
                                        <span class="gf-export-chip"><i class="fa-solid fa-qrcode"></i> Código QR</span>
                                    </div>
                                    <div class="gf-webhook-row">
                                        <i class="fa-solid fa-plug text-primary"></i>
                                        <span>Webhook POST · Firma HMAC-SHA256</span>
                                        <span class="gf-mock-pill-green">200 OK</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Panel 3: Participantes y revisión -->
                        <div class="gf-tab-panel" data-gf-panel="team" hidden>
                            <div class="gf-visual-canvas gf-canvas-lavender">
                                <div class="gf-mock-card gf-share-card">
                                    <div class="gf-mock-q-label">Acceso y revisión del formulario</div>
                                    <div class="gf-share-row">
                                        <span class="gf-avatar gf-av-blue">AR</span>
                                        <div class="gf-share-info">
                                            <div>Equipo de revisión</div>
                                            <small>Permiso: forms.review · Aprobado</small>
                                        </div>
                                        <span class="gf-mock-pill-green">Listo</span>
                                    </div>
                                    <div class="gf-share-row">
                                        <span class="gf-avatar gf-av-purple">PD</span>
                                        <div class="gf-share-info">
                                            <div>Padrón de participantes</div>
                                            <small>Códigos personales + recordatorios</small>
                                        </div>
                                        <span class="gf-mock-pill-blue">Roster</span>
                                    </div>
                                    <div class="gf-share-footer">
                                        <span class="gf-mini-outline-btn"><i class="fa-solid fa-link"></i> Copiar enlace</span>
                                        <span class="gf-mock-submit-pill">Publicar</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección 4: Seguridad, cumplimiento y privacidad -->
    <section class="gf-section gf-section-alt" id="seguridad">
        <div class="container-xl">
            <div class="gf-section-header text-center">
                <h2 class="gf-section-title">Seguridad, control y privacidad por diseño</h2>
                <p class="gf-section-lead mx-auto">
                    Diseñado para operar en tu propia infraestructura con controles granulares sobre quién crea, aprueba, responde y consulta los datos.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <article class="gf-sec-card">
                        <div class="gf-sec-visual gf-canvas-lavender" aria-hidden="true">
                            <div class="gf-sec-icon-badge gf-badge-blue">
                                <i class="fa-solid fa-shield-halved"></i>
                            </div>
                        </div>
                        <h3 class="gf-sec-title">Seguridad de forma predeterminada</h3>
                        <p class="gf-sec-desc">
                            Protección CSRF, cabeceras CSP estrictas, honeypot, Cloudflare Turnstile y límites de tasa configurables para frenar envíos automatizados.
                        </p>
                    </article>
                </div>

                <div class="col-md-4">
                    <article class="gf-sec-card">
                        <div class="gf-sec-visual gf-canvas-blue" aria-hidden="true">
                            <div class="gf-sec-icon-badge gf-badge-indigo">
                                <i class="fa-solid fa-user-shield"></i>
                            </div>
                        </div>
                        <h3 class="gf-sec-title">Roles, permisos y máscara PII</h3>
                        <p class="gf-sec-desc">
                            Matriz RBAC con roles, grupos y permisos directos, registro de auditoría y enmascaramiento automático de datos personales para quienes no tienen permiso.
                        </p>
                    </article>
                </div>

                <div class="col-md-4">
                    <article class="gf-sec-card">
                        <div class="gf-sec-visual gf-canvas-peach" aria-hidden="true">
                            <div class="gf-sec-icon-badge gf-badge-amber">
                                <i class="fa-solid fa-key"></i>
                            </div>
                        </div>
                        <h3 class="gf-sec-title">Acceso controlado a cada encuesta</h3>
                        <p class="gf-sec-desc">
                            Elige entre enlace público, verificación por correo, lista permitida o padrón con códigos personales únicos y archivos adjuntos fuera del directorio público.
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección 5: Preguntas frecuentes (acordeón minimalista con Expandir todo) -->
    <section class="gf-section" id="faqs">
        <div class="container-xl gf-faq-container">
            <div class="gf-section-header text-center">
                <h2 class="gf-section-title">¿Quieres saber más sobre <?= View::escape($appName) ?>?</h2>
                <p class="gf-section-lead mx-auto">
                    Respuestas rápidas sobre cómo compartir formularios, editarlos y gestionar sus respuestas.
                </p>
            </div>

            <div class="gf-faq-toolbar">
                <button type="button" class="gf-faq-toggle-all" data-gf-faq-toggle-all aria-expanded="false">
                    Expandir todo
                </button>
            </div>

            <div class="gf-faq-list" data-gf-faq-list>
                <div class="gf-faq-item">
                    <button type="button" class="gf-faq-trigger" aria-expanded="false" aria-controls="faq-1" id="faq-btn-1">
                        <span>¿Cómo se pueden compartir los formularios?</span>
                        <i class="fa-solid fa-chevron-down gf-faq-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="gf-faq-panel" id="faq-1" role="region" aria-labelledby="faq-btn-1" hidden>
                        <p>
                            Cada formulario publicado genera un enlace público, un código QR en SVG y un código embebible para iframe. Si necesitas restringir el acceso, puedes activar verificación por correo, lista de correos permitidos o un padrón con códigos personales e invitaciones por email.
                        </p>
                    </div>
                </div>

                <div class="gf-faq-item">
                    <button type="button" class="gf-faq-trigger" aria-expanded="false" aria-controls="faq-2" id="faq-btn-2">
                        <span>¿Se pueden editar los formularios después de crearlos?</span>
                        <i class="fa-solid fa-chevron-down gf-faq-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="gf-faq-panel" id="faq-2" role="region" aria-labelledby="faq-btn-2" hidden>
                        <p>
                            Sí. El constructor guarda tus cambios en un borrador automático mientras editas, y puedes abrir una vista previa real sin afectar las respuestas. Al guardar los cambios definitivos, si tu instancia exige revisión previa, el formulario vuelve a borrador para enviarlo a aprobación antes de publicarse nuevamente.
                        </p>
                    </div>
                </div>

                <div class="gf-faq-item">
                    <button type="button" class="gf-faq-trigger" aria-expanded="false" aria-controls="faq-3" id="faq-btn-3">
                        <span>¿Cómo se analizan y exportan las respuestas recibidas?</span>
                        <i class="fa-solid fa-chevron-down gf-faq-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="gf-faq-panel" id="faq-3" role="region" aria-labelledby="faq-btn-3" hidden>
                        <p>
                            Desde el panel de cada formulario puedes ver gráficos agregados en tiempo real, inspeccionar respuestas individuales, descargar adjuntos de forma autenticada y exportar todo en formato CSV o JSON, además de enviar webhooks automáticamente.
                        </p>
                    </div>
                </div>

                <div class="gf-faq-item">
                    <button type="button" class="gf-faq-trigger" aria-expanded="false" aria-controls="faq-4" id="faq-btn-4">
                        <span>¿Quién puede acceder al panel y crear formularios?</span>
                        <i class="fa-solid fa-chevron-down gf-faq-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="gf-faq-panel" id="faq-4" role="region" aria-labelledby="faq-btn-4" hidden>
                        <p>
                            El acceso al panel requiere cuenta autenticada. Los administradores gestionan usuarios, roles (administrador, editor, aprobador o usuario) y permisos granulares desde el panel de administración, controlando quién puede crear, revisar, publicar o ver datos personales.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Banda final de conversión (CTA) -->
    <section class="gf-cta-band">
        <div class="container-xl text-center">
            <div class="gf-cta-icon">
                <?= View::brandLogo('gf-cta-logo') ?>
            </div>
            <h2 class="gf-cta-title">Obtén estadísticas rápidamente con <?= View::escape($appName) ?></h2>
            <p class="gf-cta-sub">Inicia sesión para crear, administrar y analizar tus formularios.</p>
            <div class="gf-cta-actions">
                <?php if ($currentUser !== null): ?>
                    <a href="/dashboard" class="btn gf-btn-primary gf-btn-lg">Ir a mis formularios</a>
                <?php else: ?>
                    <a href="/login" class="btn gf-btn-primary gf-btn-lg">Acceder</a>
                    <?php if ($regOpen): ?>
                        <a href="/register" class="btn gf-btn-outline gf-btn-lg">Crear cuenta</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<footer class="gf-footer">
    <div class="container-xl gf-footer-inner">
        <div class="gf-footer-brand">
            <span class="gf-footer-name"><?= View::escape($appName) ?></span>
            <span class="gf-footer-sep">·</span>
            <span>Formularios self-hosted</span>
        </div>
        <div class="gf-footer-links">
            <a href="#creacion">Creación</a>
            <a href="#personalizacion">Personalización</a>
            <a href="#analisis">Análisis</a>
            <a href="#seguridad">Seguridad</a>
            <a href="#faqs">Preguntas frecuentes</a>
            <a href="/login">Acceder</a>
        </div>
    </div>
</footer>
