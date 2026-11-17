<?php

declare(strict_types=1);

namespace Tests\Unit;

/**
 * En móvil, los botones del CONTENIDO que llevan icono se quedan solo con el
 * icono.
 *
 * ## Por qué un test de CSS
 *
 * La regla vive en `public/assets/css/app.css` y hay dos frentes que se pueden
 * romper en silencio: que la media query desaparezca (y el texto vuelva a
 * mostrarse) o que se caiga el `:not(.w-100)`, que es lo que deja legibles los
 * botones de ancho completo («Eliminar», «Guardar ajustes»): un botón a ancho
 * completo con un único icono en el centro no se distingue de uno roto.
 *
 * La sidebar NO entra en la regla: no vive dentro de `.app-content`, que es
 * justamente lo que se corrigió (se estaba ocultando el texto del menú en vez
 * del de los botones del contenido).
 *
 * Sin BD: solo lee el CSS.
 */
class ContentButtonsMobileTest
{
    private static function css(): string
    {
        $bruto = (string) file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/app.css');

        // Sin comentarios: aquí se miden declaraciones y hay selectores citados
        // en los comentarios que no deben confundirse con la regla.
        return (string) preg_replace('#/\*.*?\*/#s', '', $bruto);
    }

    public function testEnMovilElTextoDeLosBotonesDelContenidoConIconoSeColapsa(): void
    {
        assertSame(
            1,
            preg_match(
                '#@media\s*\(max-width:\s*991\.98px\)\s*\{\s*@supports selector\(:has\(\*\)\)\s*\{\s*\.app-content \.btn:has\(i\[class\*="fa-"\]\):not\(\.w-100\)[^{]*\{[^}]*font-size:\s*0#s',
                self::css()
            ),
            'en móvil, los botones del contenido con icono colapsan su texto'
        );

        assertSame(
            1,
            preg_match(
                '#\.app-content \.btn:has\(i\[class\*="fa-"\]\):not\(\.w-100\) i\[class\*="fa-"\][^{]*\{[^}]*font-size:\s*1rem#s',
                self::css()
            ),
            'el icono recupera su tamaño (si no, `font-size: 0` lo encogía también)'
        );
    }

    public function testLosBotonesDeAnchoCompletoConservanSuTexto(): void
    {
        // El `:not(.w-100)` es la mitad de la regla: sin él, «Eliminar» o
        // «Guardar ajustes» quedan como botones enormes con un icono suelto.
        assertTrue(
            str_contains(
                self::css(),
                ':has(i[class*="fa-"]):not(.w-100)'
            ),
            'los botones a ancho completo quedan fuera de la regla'
        );
    }

    public function testLaReglaNoTocaLaSidebar(): void
    {
        assertSame(
            0,
            preg_match('/\.app-sidebar[^{]*\{[^}]*font-size:\s*0/', self::css()),
            'ninguna regla colapsa el texto de la sidebar'
        );
    }

    public function testLaNavegacionDeAjustesViveSoloEnLaSidebar(): void
    {
        // La fila de píldoras se retiró: repetía en cada sección la navegación
        // que ya está en la sidebar. Si volviera el CSS sin el partial (o al
        // revés), quedaría una superficie muerta que ningún test de PHP notaría.
        assertFalse(
            str_contains(self::css(), '.app-settings-nav'),
            'no queda CSS de la sub-navegación horizontal de ajustes'
        );
        assertFalse(
            is_file(dirname(__DIR__, 2) . '/views/admin/_settings_subnav.php'),
            'el partial de la sub-navegación de ajustes se ha eliminado'
        );

        $layout = (string) file_get_contents(dirname(__DIR__, 2) . '/views/layouts/main.php');
        assertTrue(
            str_contains($layout, 'app-sidebar-sublink')
                && str_contains($layout, 'AdminNavigation::settingsGroups()'),
            'la sidebar sigue pintando todos los destinos de ajustes'
        );
    }

    public function testLasSeccionesDeAjustesNoRepitenLaNavegacion(): void
    {
        $vistas = glob(dirname(__DIR__, 2) . '/views/admin/settings/*.php') ?: [];
        $vistas[] = dirname(__DIR__, 2) . '/views/admin/settings.php';

        // Guard anti-vacío: el resumen y las once secciones.
        assertTrue(count($vistas) >= 12, 'se recorren el resumen y todas las secciones');

        foreach ($vistas as $vista) {
            $html = (string) file_get_contents($vista);
            assertFalse(
                str_contains($html, '_settings_subnav') || str_contains($html, 'app-settings-nav'),
                'la vista ' . basename($vista) . ' no repite la navegación de la sidebar'
            );
        }
    }

    public function testElColapsoVaBajoSupportsYNoPierdeNiInsigniasNiLoQueDebe(): void
    {
        $css = self::css();

        // El bloque entero va bajo `@supports selector(:has(*))`: sin `:has()`
        // no hay forma de decir «botón que contiene un icono», y la
        // degradación es que el texto se quede (nunca un botón vacío).
        assertSame(
            1,
            preg_match('#@supports selector\(:has\(\*\)\)#', $css),
            'el colapso va guardado bajo @supports selector(:has(*))'
        );

        // Las insignias de grupos se reponen a su tamaño: no son texto del
        // botón, y `font-size: 0` las dejaría invisibles y con ellas la
        // pertenencia de la fila.
        assertSame(
            1,
            preg_match(
                '#\.app-content \.btn:has\(i\[class\*="fa-"\]\) \.badge\s*\{[^}]*font-size:\s*0\.7rem#s',
                $css
            ),
            'las insignias dentro de un botón colapsado siguen legibles'
        );

        // Los botones de crear de /admin llevan además `app-btn-mobile-icon`,
        // que los colapsa con una regla propia. Ya no son `w-100` (van a ancho
        // de contenido, alineados a la derecha como el resto de CTA del panel),
        // así que ahora también los alcanzaría la regla general; el marcador se
        // conserva para que el colapso no dependa de la alineación del botón.
        assertSame(
            1,
            preg_match(
                '#\.app-content \.btn\.app-btn-mobile-icon:has\(i\[class\*="fa-"\]\)\s*\{[^}]*font-size:\s*0#s',
                $css
            ),
            'los botones marcados con app-btn-mobile-icon también colapsan'
        );

        foreach (['groups' => true, 'roles' => true] as $vista => $_) {
            $contenido = (string) file_get_contents(dirname(__DIR__, 2) . "/views/admin/{$vista}.php");
            assertTrue(
                str_contains($contenido, 'app-btn-mobile-icon'),
                "el botón de crear de /admin/{$vista} lleva app-btn-mobile-icon"
            );
        }

        // La puerta de acciones de cada fila es un único botón `⋯` con icono (si
        // no, la regla de «solo icono» no lo alcanzaría) y mantiene su gancho.
        $users = (string) file_get_contents(dirname(__DIR__, 2) . '/views/admin/users.php');
        assertTrue(
            str_contains($users, 'app-row-menu-btn') && str_contains($users, 'fa-ellipsis'),
            'el menú de acciones de la fila de /admin trae icono'
        );
    }
}
