<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Contrast;

/**
 * Configuración por formulario (`forms.settings`, JSON).
 *
 * Fuente única para: programación (schedule), cupo (quota), notificaciones
 * email (notify), webhook, mensaje de gracias (thanks), quiz, randomización,
 * embed, honeypot, tema (theme) e idioma (locale). Todos los consumidores
 * (FillController, Notifier, webhook, embed…) pasan por aquí para leer el
 * mismo esquema con defaults y sin claves desconocidas.
 *
 * normalize(): limpia/coeerciona contra un whitelist y aplica defaults.
 * validate():   devuelve el primer error de entrada como string (o null).
 * merge():      fusiona un PARCHE sobre lo que ya había, por bloques.
 */
final class FormSettings
{
    public const LOCALES = ['es', 'en'];

    /**
     * F4 — modos de acceso, en orden de apertura: cada uno es "todo lo anterior
     * más esto". La lista es pública porque la comparten la normalización (lo que
     * entra), el gate del fill (lo que sale) y las vistas.
     */
    public const ACCESS_PUBLIC    = 'public';
    public const ACCESS_EMAIL     = 'email';
    public const ACCESS_ALLOWLIST = 'allowlist';
    public const ACCESS_ROSTER    = 'roster';

    public const ACCESS_MODES = [
        self::ACCESS_PUBLIC,
        self::ACCESS_EMAIL,
        self::ACCESS_ALLOWLIST,
        self::ACCESS_ROSTER,
    ];

    /**
     * Columnas de `form_participants` que pueden ser la identidad del
     * participante, en el orden en que se ofrecen.
     *
     * Los tres son los que ya tienen columna propia en la tabla: `cedula` y
     * `correo` se rellenan a mano y `codigo` es la credencial generada que se
     * reparte por enlace. El identificador está **denormalizado** en
     * `identifier_value` precisamente para que la puerta del fill busque siempre
     * en la misma columna indexada.
     */
    public const ACCESS_IDENTIFIERS = ['cedula', 'correo', 'codigo'];

    /**
     * El fill pide identificación con estos tres.
     *
     * `roster` entró aquí **en el mismo commit** que su puerta en el
     * `FillController` (fase 4), y no un commit antes: un `roster` en
     * `ACCESS_MODES` pero fuera de esta lista se sirve **abierto**, y es el fallo
     * que no da ningún error ni en el log ni en la respuesta.
     *
     * Lo que sigue sin aparecer es el `<option>` en el selector de modos (fase 6),
     * así que hoy un formulario en `roster` solo se alcanza si alguien edita sus
     * ajustes a mano o viene de una fase anterior.
     */
    public const RESTRICTED_MODES = [
        self::ACCESS_EMAIL,
        self::ACCESS_ALLOWLIST,
        self::ACCESS_ROSTER,
    ];

    public static function defaults(): array
    {
        return [
            'theme'     => [
                'primary'        => null,
                'background'     => null,
                'gradient_start' => null,
                'gradient_end'   => null,
                'text'           => null,
                'font'           => null,
            ],
            'schedule'  => ['open_at' => null, 'close_at' => null],
            'quota'     => ['enabled' => false, 'max' => 0],
            'notify'    => [
                'enabled'      => false,
                'emails'       => [],
                'confirmation' => [
                    'enabled'  => false,
                    'subject'  => '',
                    'message'  => '',
                    'to_field' => null,
                ],
            ],
            'webhook'    => ['url' => '', 'allow_private_hosts' => false, 'kind' => 'generic', 'secret' => ''],
            'thanks'     => ['message' => '', 'redirect_url' => ''],
            'quiz'       => ['enabled' => false],
            'randomize'  => ['questions' => false],
            'embed'      => ['enabled' => false],
            'honeypot'   => ['enabled' => true],
            'anti_bot'   => ['enabled' => false],
            // F4 — acceso al formulario. `public` es el default porque es el
            // comportamiento histórico: poner esto en `email` o `allowlist` por
            // defecto cerraría de golpe todos los formularios ya publicados, y
            // una actualización no puede dejar de servir algo que ayer servía.
            // La lista de emails NO va aquí (está en `form_access_emails`): la
            // revoca un borrado en cascada de sus tokens, y eso es SQL, no un
            // array que reescribir entero en cada cambio.
            'access'     => ['mode' => self::ACCESS_PUBLIC, 'identifier' => 'cedula'],
            // F5 — avance automático entre páginas. OPT-IN por formulario, y no
            // por un motivo distinto del de las demás banderas: un salto de página
            // automático es la clase de detalle que molesta si aparece sin
            // pedirlo, y en un formulario de una sola pregunta la opción no hace
            // nada. Quien lo active lo hace porque su formulario encaja con ello.
            'advance'    => ['auto' => false],
            'locale'     => ['code' => 'es'],
        ];
    }

    /**
     * Normaliza un arreglo crudo (JSON de BD o del builder) contra el esquema.
     */
    public static function normalize(array $raw): array
    {
        $out = self::defaults();

        if (isset($raw['theme']) && is_array($raw['theme'])) {
            foreach (['primary', 'background', 'gradient_start', 'gradient_end', 'text', 'font'] as $k) {
                if (array_key_exists($k, $raw['theme'])) {
                    $v = $raw['theme'][$k];
                    if (!is_string($v)) {
                        $out['theme'][$k] = null;
                        continue;
                    }
                    $v = trim($v);
                    // Los cinco colores se guardan en la forma canónica
                    // `#rrggbb` (el predicado y la expansión son los de
                    // `Contrast`, los mismos que usa `Brand`). Un valor que no
                    // sea hex se conserva tal cual para que `validate()` pueda
                    // señalar CUÁL es el campo malo: si aquí se borrara a null,
                    // la validación no vería nada y el error se perdería.
                    $out['theme'][$k] = in_array($k, ['primary', 'background', 'gradient_start', 'gradient_end', 'text'], true)
                        ? (Contrast::normalizeHex($v) ?? self::short($v, 40))
                        : self::short($v, 40);
                }
            }
            // La tipografía es una lista CERRADA (`fonts()`), no texto libre:
            // va directa a un `font-family` de un <style> del fill público, y
            // con el catálogo el valor que sale es siempre uno de esos nombres
            // y el archivo que este mismo mapa sirve. Un valor que no esté en
            // el catálogo (o una fila vieja de cuando era texto libre) se
            // descarta aquí, al normalizar: es la puerta por la que pasa todo
            // lo que llega del builder o de un POST de settings.
            if ($out['theme']['font'] !== null && !array_key_exists((string) $out['theme']['font'], self::fonts())) {
                $out['theme']['font'] = null;
            }
        }

        if (isset($raw['schedule']) && is_array($raw['schedule'])) {
            foreach (['open_at', 'close_at'] as $k) {
                if (array_key_exists($k, $raw['schedule'])) {
                    $v = $raw['schedule'][$k];
                    $out['schedule'][$k] = is_string($v) ? self::short(trim($v), 40) : null;
                }
            }
        }

        if (isset($raw['quota']) && is_array($raw['quota'])) {
            $out['quota']['enabled'] = (bool) ($raw['quota']['enabled'] ?? false);
            $out['quota']['max'] = max(0, min(1000000, (int) ($raw['quota']['max'] ?? 0)));
        }

        if (isset($raw['notify']) && is_array($raw['notify'])) {
            $n = $raw['notify'];
            $out['notify']['enabled'] = (bool) ($n['enabled'] ?? false);
            if (isset($n['emails']) && is_array($n['emails'])) {
                $emails = [];
                foreach ($n['emails'] as $e) {
                    if (!is_string($e)) {
                        continue;
                    }
                    $e = trim($e);
                    if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) && count($emails) < 10) {
                        $emails[] = $e;
                    }
                }
                $out['notify']['emails'] = array_values(array_unique($emails));
            }
            if (isset($n['confirmation']) && is_array($n['confirmation'])) {
                $c = $n['confirmation'];
                $out['notify']['confirmation']['enabled'] = (bool) ($c['enabled'] ?? false);
                $out['notify']['confirmation']['subject'] = is_string($c['subject'] ?? null)
                    ? self::short(trim($c['subject']), 190) : '';
                $out['notify']['confirmation']['message'] = is_string($c['message'] ?? null)
                    ? self::short(trim($c['message']), 2000) : '';
                $out['notify']['confirmation']['to_field'] = is_string($c['to_field'] ?? null)
                    ? self::short(trim($c['to_field']), 190) : null;
            }
        }

        if (isset($raw['webhook']) && is_array($raw['webhook'])) {
            $w = $raw['webhook']['url'] ?? '';
            $out['webhook']['url'] = is_string($w) ? self::short(trim($w), 500) : '';
            // SSRF: el destino se valida y se bloquean las IP privadas/reservadas
            // (loopback, RFC1918, 169.254.169.254 de la metadata…). Esta bandera
            // es el opt-in explícito para apuntar a un servicio de la red local
            // propia. OJO: la clave tiene que estar aquí o normalize() la
            // borraría y el opt-in nunca llegaría a Webhook.
            $out['webhook']['allow_private_hosts'] = !empty($raw['webhook']['allow_private_hosts']);
            // B1 — tipo de destino: 'generic' (payload JSON crudo) o 'slack'
            // (mensaje de la API de incoming-webhooks de Slack).
            $kind = $raw['webhook']['kind'] ?? 'generic';
            $out['webhook']['kind'] = in_array($kind, ['generic', 'slack'], true) ? $kind : 'generic';
            // B1 — secreto opcional: si se fija, el POST viaja firmado (HMAC-SHA256
            // del body) en `X-VanillaForms-Signature` para que el receptor pueda
            // verificar que la petición es de esta instancia.
            $secret = $raw['webhook']['secret'] ?? '';
            $out['webhook']['secret'] = is_string($secret) ? self::short(trim($secret), 190) : '';
        }

        if (isset($raw['thanks']) && is_array($raw['thanks'])) {
            $t = $raw['thanks'];
            $out['thanks']['message'] = is_string($t['message'] ?? null)
                ? self::short(trim($t['message']), 2000) : '';
            $out['thanks']['redirect_url'] = is_string($t['redirect_url'] ?? null)
                ? self::short(trim($t['redirect_url']), 500) : '';
        }

        foreach (['quiz', 'randomize', 'embed', 'honeypot', 'anti_bot'] as $k) {
            if (isset($raw[$k]) && is_array($raw[$k])) {
                $out[$k]['enabled'] = (bool) ($raw[$k]['enabled'] ?? false);
            }
        }
        if (isset($raw['randomize']) && is_array($raw['randomize'])) {
            $out['randomize']['questions'] = (bool) ($raw['randomize']['questions'] ?? false);
        }

        // F5 — el avance automático es una clave y no un `enabled` del foreach de
        // arriba, porque su nombre de bloque (`auto`) describe lo que hace y no
        // si el bloque está activo: se lee `[advance][auto]`, no
        // `[advance][enabled]`.
        if (isset($raw['advance']) && is_array($raw['advance'])) {
            $out['advance']['auto'] = (bool) ($raw['advance']['auto'] ?? false);
        }

        // F4 — el MODO de acceso se normaliza contra la lista blanca. Cualquier
        // valor desconocido cae en `public`, que es el default histórico: una
        // fila corrupta deja de pedir identificación en vez de dejar el
        // formulario cerrado para siempre (y se ve al instante, no de forma
        // silenciosa para el visitante).
        if (isset($raw['access']) && is_array($raw['access']) && isset($raw['access']['mode'])) {
            $mode = (string) $raw['access']['mode'];
            $out['access']['mode'] = in_array($mode, self::ACCESS_MODES, true) ? $mode : self::ACCESS_PUBLIC;
        }

        // El identificador se lee junto al modo pero se guarda SIEMPRE, incluso en
        // `public`: es el valor por defecto al que se vuelve, y borrarlo en cada
        // cambio de modo haría que «cambiar a público y volver» perdiera la
        // elección. Un valor desconocido cae en `cedula` por el mismo motivo que
        // el modo cae en `public`.
        if (isset($raw['access']) && is_array($raw['access']) && isset($raw['access']['identifier'])) {
            $identificador = (string) $raw['access']['identifier'];
            $out['access']['identifier'] = in_array($identificador, self::ACCESS_IDENTIFIERS, true)
                ? $identificador
                : 'cedula';
        }

        if (isset($raw['locale']) && is_array($raw['locale']) && isset($raw['locale']['code'])) {
            $code = (string) $raw['locale']['code'];
            $out['locale']['code'] = in_array($code, self::LOCALES, true) ? $code : 'es';
        }

        return $out;
    }

    /**
     * Fusiona un PARCHE sobre los ajustes que ya había, por bloques de primer
     * nivel, y devuelve el resultado normalizado.
     *
     * Existe porque hay DOS puertas que escriben `forms.settings` y ninguna de
     * las dos se traga el array entero:
     *
     *  - el builder, con la estructura y la pestaña de ajustes abiertos, y
     *  - la ficha del formulario (`POST /forms/{id}/settings`), que solo trae
     *    los bloques operativos: acceso, agenda, cupo, avisos, webhook, gracias,
     *    revisión e idioma.
     *
     * `normalize()` arranca siempre de `defaults()`, así que guardar un
     * subconjunto con `Form::saveSettings()` PONDRÍA EN DEFAULT todo lo demás: el
     * color del tema volvería al de fábrica al cambiar el cupo. Con este
     * `array_replace_recursive` el parche solo pisa lo que trae.
     *
     * El parche se RECORTA a `$allowed` antes de fusionar, y no después: es la
     * puerta, no una comprobación de TResultado. Un bloque que no esté en la
     * lista no se guarda aunque venga en el POST.
     *
     * @param array<string> $allowed bloques que esta puerta puede escribir
     */
    public static function merge(array $current, array $patch, array $allowed = []): array
    {
        $recortado = [];
        foreach ($patch as $bloque => $valor) {
            if (!is_array($valor)) {
                continue;
            }
            if ($allowed !== [] && !in_array((string) $bloque, $allowed, true)) {
                continue;
            }
            $recortado[$bloque] = $valor;
        }

        $base = is_array($current) ? $current : [];
        foreach ($recortado as $bloque => $valor) {
            $previo = $base[$bloque] ?? null;
            $base[$bloque] = is_array($previo)
                ? array_replace_recursive($previo, $valor)
                : $valor;
        }

        return self::normalize($base);
    }

    /** Bloques que escribe la ficha del formulario (`/forms/{id}`). */
    public const DASHBOARD_BLOCKS = [
        'access', 'schedule', 'quota', 'notify', 'webhook', 'thanks', 'locale',
    ];

    /**
     * Bloques que escribe el constructor. Los operativos se editan en la ficha
     * del formulario, así que la lista es la complemento de `DASHBOARD_BLOCKS`
     * y entre las dos cubren `defaults()`: lo que se guarda es siempre el
     * conjunto completo, solo que repartido en dos POST.
     */
    public const BUILDER_BLOCKS = [
        'theme', 'quiz', 'randomize', 'advance', 'embed', 'honeypot', 'anti_bot',
    ];

    /**
     * Los mismos bloques, pero traducidos desde campos planos de un formulario
     * HTML (`access_mode`, `open_at`…). Un POST de navegador manda
     * `notify[confirmation][to_field]`, así que los nombres del DOM son los del
     * esquema: no hace falta un mapa de sinónimos y cada anidamiento es el que
     * lee `normalize()`.
     *
     * Solo se traduce lo que VIENE en el POST: una casilla sin marcar no es un
     * «vacío» que apagaría el bloque, es una clave que no existe. Por eso el
     * `<input type=checkbox>` del constructor es un `hidden` con el mismo
     * `name` delante — sin él, desmarcar una casilla no enviaría nada y el
     * ajuste se quedaría como estaba en vez de apagarse.
     */
    public static function fromDashboardPost(array $post): array
    {
        $enviado = static function (string $key) use ($post): bool {
            return array_key_exists($key, $post);
        };

        $patch = [];

        // --- acceso ---
        // El identificador viaja aunque el modo no cambie: el `<select>` del
        // identificador se manda siempre junto al del modo, y separarlos con dos
        // `if` pondría el segundo en el parche con una condición que no depende
        // del primero. Se decide con `$enviado`, no con «si no viene, no lo toques»:
        // es el mismo criterio del resto del parche.
        if ($enviado('access_mode') || $enviado('access_identifier')) {
            $patch['access'] = array_filter([
                'mode'       => $enviado('access_mode') ? (string) ($post['access_mode'] ?? '') : null,
                'identifier' => $enviado('access_identifier') ? (string) ($post['access_identifier'] ?? '') : null,
            ], static fn($v): bool => $v !== null);
        }

        // --- programación y cupo ---
        // El `datetime-local` del navegador manda `2026-11-01T09:00` y lo
        // guardado lleva espacio. Se traduce aquí y no en `normalize()` porque
        // es un formato de TRANSPORTE (el `T` es del input), no del esquema.
        $reloj = static function (string $v): string {
            return trim(str_replace('T', ' ', $v));
        };

        $schedule = [];
        if ($enviado('open_at')) {
            $schedule['open_at'] = $reloj((string) ($post['open_at'] ?? ''));
        }
        if ($enviado('close_at')) {
            $schedule['close_at'] = $reloj((string) ($post['close_at'] ?? ''));
        }
        if ($schedule !== []) {
            $patch['schedule'] = $schedule;
        }

        $quota = [];
        if ($enviado('quota_enabled')) {
            $quota['enabled'] = (string) ($post['quota_enabled'] ?? '') === '1';
        }
        if ($enviado('quota_max')) {
            $quota['max'] = trim((string) ($post['quota_max'] ?? '')) === ''
                ? 0
                : (int) $post['quota_max'];
        }
        if ($quota !== []) {
            $patch['quota'] = $quota;
        }

        // --- avisos y confirmación ---
        $notify = [];
        if ($enviado('notify_enabled')) {
            $notify['enabled'] = (string) ($post['notify_enabled'] ?? '') === '1';
        }
        if ($enviado('notify_emails')) {
            // El campo es un texto con comas; `normalize()` es quien descarta los
            // que no son correos válidos y corta a los 10 primeros.
            $partes = preg_split('/[,;\s]+/', (string) ($post['notify_emails'] ?? '')) ?: [];
            $notify['emails'] = array_values(array_filter(
                array_map('trim', $partes),
                static fn(string $e): bool => $e !== ''
            ));
        }
        if ($enviado('confirm_enabled')) {
            $notify['confirmation'] = [
                'enabled' => (string) ($post['confirm_enabled'] ?? '') === '1',
            ];
        }
        if ($enviado('confirm_to_field')) {
            $notify['confirmation']['to_field'] = trim((string) ($post['confirm_to_field'] ?? ''));
        }
        if ($enviado('confirm_subject')) {
            $notify['confirmation']['subject'] = (string) ($post['confirm_subject'] ?? '');
        }
        if ($enviado('confirm_message')) {
            $notify['confirmation']['message'] = (string) ($post['confirm_message'] ?? '');
        }
        if ($notify !== []) {
            $patch['notify'] = $notify;
        }

        // --- webhook ---
        $webhook = [];
        if ($enviado('webhook_url')) {
            $webhook['url'] = trim((string) ($post['webhook_url'] ?? ''));
        }
        if ($enviado('webhook_kind')) {
            $webhook['kind'] = (string) ($post['webhook_kind'] ?? '');
        }
        if ($enviado('webhook_secret')) {
            $webhook['secret'] = (string) ($post['webhook_secret'] ?? '');
        }
        if ($enviado('webhook_allow_private')) {
            $webhook['allow_private_hosts'] = (string) ($post['webhook_allow_private'] ?? '') === '1';
        }
        if ($webhook !== []) {
            $patch['webhook'] = $webhook;
        }

        // --- final ---
        $thanks = [];
        if ($enviado('thanks_message')) {
            $thanks['message'] = (string) ($post['thanks_message'] ?? '');
        }
        if ($enviado('thanks_redirect')) {
            $thanks['redirect_url'] = trim((string) ($post['thanks_redirect'] ?? ''));
        }
        if ($thanks !== []) {
            $patch['thanks'] = $thanks;
        }

        // --- idioma ---
        if ($enviado('locale')) {
            $patch['locale'] = ['code' => (string) ($post['locale'] ?? '')];
        }

        return $patch;
    }

    /**
     * Valida la entrada (antigua al normalize) y devuelve un mensaje de error
     * o null si todo es válido. Se usa en el builder para responder 422.
     */
    public static function validate(array $raw): ?string
    {
        $n = self::normalize($raw);

        foreach (['open_at', 'close_at'] as $k) {
            $v = $n['schedule'][$k];
            if ($v !== null && $v !== '' && preg_match(
                '/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}(:\d{2})?)?$/',
                $v
            ) !== 1) {
                return 'La fecha programada "' . $k . '" no tiene un formato válido (YYYY-MM-DD o con hora).';
            }
        }
        if ($n['schedule']['open_at'] !== null && $n['schedule']['close_at'] !== null
            && $n['schedule']['open_at'] !== '' && $n['schedule']['close_at'] !== ''
            && strtotime((string) $n['schedule']['open_at']) > strtotime((string) $n['schedule']['close_at'])) {
            return 'La fecha de apertura no puede ser posterior a la de cierre.';
        }

        if ($n['quota']['enabled'] && $n['quota']['max'] < 1) {
            return 'El cupo máximo debe ser un número mayor que cero.';
        }

        // F4 — el modo crudo se mira a propósito, igual que la tipografía: si
        // solo se mirase el normalizado, un modo inválido se habría convertido
        // en `public` y el que lo escribió se quedaría sin saber que su
        // formulario acaba de quedar abierto para todo el mundo.
        $rawMode = $raw['access']['mode'] ?? null;
        if (is_string($rawMode) && $rawMode !== '' && !in_array($rawMode, self::ACCESS_MODES, true)) {
            return 'El modo de acceso debe ser "public", "email", "allowlist" o "roster".';
        }

        // El identificador se mira CRUDO y no el normalizado, por la misma razón
        // que el resto de `validate()`: `normalize()` convierte un valor
        // desconocido en `cedula`, así que mirar el normalizado no distinguiría
        // «el dueño eligió cédula» de «el dueño mandó basura».
        $rawIdentifier = $raw['access']['identifier'] ?? null;
        if (is_string($rawIdentifier) && $rawIdentifier !== ''
            && !in_array($rawIdentifier, self::ACCESS_IDENTIFIERS, true)) {
            return 'El identificador del participante debe ser "cedula", "correo" o "codigo".';
        }

        if ($n['notify']['enabled'] && $n['notify']['emails'] === []) {
            return 'Activa al menos un correo para notificar.';
        }

        foreach (['url'] as $k) {
            $u = $n['webhook'][$k];
            if ($u !== '' && self::invalidUrl($u)) {
                return 'La URL del webhook no es válida (debe ser http/https).';
            }
        }
        if (!in_array($n['webhook']['kind'], ['generic', 'slack'], true)) {
            return 'El tipo de webhook debe ser "generic" o "slack".';
        }

        $r = $n['thanks']['redirect_url'];
        if ($r !== '' && self::invalidUrl($r)) {
            return 'La URL de redirección no es válida (debe ser http/https).';
        }

        foreach (['primary', 'background', 'gradient_start', 'gradient_end', 'text'] as $k) {
            $c = $n['theme'][$k];
            if ($c !== null && $c !== '' && !Contrast::isHex($c)) {
                return 'El color de tema "' . $k . '" no es un hex válido (#RRGGBB).';
            }
        }

        // Se mira el valor CRUDO y no el normalizado: `normalize()` ya lo dejó en
        // null cuando no está en el catálogo, así que comprobar `$n` nunca
        // detectaría nada y quien elige la tipografía se quedaría sin aviso de
        // que su valor se descartó en silencio. Se aplica el mismo `trim()`
        // para que lo que se valida sea exactamente lo que se guarda.
        $rawFont = $raw['theme']['font'] ?? null;
        if (is_string($rawFont) && trim($rawFont) !== '' && !array_key_exists(trim($rawFont), self::fonts())) {
            return 'Elige una tipografía del catálogo.';
        }

        return null;
    }

    /**
     * Catálogo cerrado de tipografías auto-hospedadas, `familia => archivo`.
     *
     * Cuatro familias variables (una sola fuente cubre 400–700) con subconjunto
     * latin, bajo SIL OFL 1.1, en `public/assets/fonts/` (ver `FUENTES.md`).
     * Se sirven desde esta instalación, así que lo que elige el editor se ve
     * igual en cualquier equipo y no depende de las fuentes del visitante.
     *
     * Es la UNICA puerta de `theme.font`: un valor que no sea una clave de este
     * mapa no se guarda y no emite su `@font-face`, en `normalize()` (lo que
     * entra) y en `themeCss()` (lo que sale, para las filas ya guardadas de
     * cuando era texto libre). Añadir una familia es subir el archivo y añadir
     * aquí su fila.
     *
     * @return array<string, string>
     */
    public static function fonts(): array
    {
        return [
            'Inter'          => 'inter-latin-var.woff2',
            'Source Sans 3'  => 'source-sans-3-latin-var.woff2',
            'Source Serif 4' => 'source-serif-4-latin-var.woff2',
            'Lora'           => 'lora-latin-var.woff2',
        ];
    }

    /**
     * Aplica un tema CSS por formulario (variables) si está definido.
     *
     * La tipografía solo se emite si la familia está en `fonts()`: es la puerta
     * de salida, y no por redundancia — esta función lee de `forms.settings`,
     * así que puede recibir una fila guardada antes de que existiera el
     * catálogo. Como el nombre de familia y el archivo salen del mapa (no del
     * texto de la fila), la inyección de CSS que motivaba el filtro ya no tiene
     * un punto de entrada. Lo que sale de aquí está en el fill público de
     * cualquiera, sin sesión.
     *
     * @param array<string, mixed> $settings settings normalizados
     * @return string CSS a incluir en <style> de la página pública
     */
    public static function themeCss(array $settings): string
    {
        $theme = $settings['theme'] ?? [];
        $vars = [];

        // Cada color se REVALIDA al salir (no basta con `validate()`, que solo
        // corre al guardar): esta función lee de `forms.settings`, así que puede
        // recibir una fila escrita a mano o guardada cuando la validación era
        // más laxa, y esto acaba dentro de un `<style>` del fill público. El
        // predicado y la normalización son los de `Contrast` (los mismos que
        // `Brand`), así que un valor de 8 dígitos o basura no se emite y cae al
        // default, en vez de producir CSS inválido en silencio. Mismo criterio
        // que la fuente: el catálogo/el hex es la puerta de salida.
        $primary = self::colorHex($theme['primary'] ?? null);
        if ($primary !== null) {
            $vars[] = '--vf-primary:' . $primary;
        }
        $background = self::colorHex($theme['background'] ?? null);
        if ($background !== null) {
            $vars[] = '--vf-background:' . $background;
        }
        // Extremos del degradado (`.vf-header::before`, `.vf-progress-bar`,
        // `.vf-submit` en la página pública). Cada extremo cae al anterior si no
        // se elige: `start` al color principal y `end` al violeta por defecto de
        // `app.css`, así que un tema que solo toca el primario sigue viéndose
        // coherente en vez de quedarse sin degradado.
        $gradStart = self::colorHex($theme['gradient_start'] ?? null);
        $gradEnd = self::colorHex($theme['gradient_end'] ?? null);
        if ($gradStart !== null) {
            $vars[] = '--vf-grad-start:' . $gradStart;
        }
        if ($gradEnd !== null) {
            $vars[] = '--vf-grad-end:' . $gradEnd;
        }
        // Color del TEXTO sobre el degradado. Si el editor no lo elige, se
        // calcula por luminancia del extremo de arranque (o del primario, si
        // tampoco lo hay): blanco sobre fondos oscuros, tinta oscura sobre
        // claros. Eso evita el blanco-sobre-amarillo ilegible sin obligar a
        // nadie a saber de contraste.
        $text = self::colorHex($theme['text'] ?? null);
        if ($text === null) {
            $base = $gradStart ?? $primary;
            if ($base !== null) {
                $text = Contrast::inkFor($base);
            }
        }
        if ($text !== null) {
            $vars[] = '--vf-on-grad:' . $text;
        }
        // @font-face + variable. Sin comillas: una familia con espacios es CSS
        // válido (`font-family:Source Serif 4`) y el htmlspecialchars de abajo
        // no las convertiría en &quot; dentro del <style>.
        $fonts = '';
        $font = isset($theme['font']) ? (string) $theme['font'] : '';
        if ($font !== '' && array_key_exists($font, self::fonts())) {
            $file = self::fonts()[$font];
            $fonts = '@font-face{font-family:' . $font . ';'
                . 'src:url(/assets/fonts/' . $file . ') format("woff2");'
                . 'font-weight:400 700;font-display:swap;}';
            $vars[] = '--vf-font:' . $font;
        }
        if ($vars === []) {
            return '';
        }
        return $fonts . ':root{' . implode(';', array_map('htmlspecialchars', $vars)) . ';}';
    }

    /**
     * Emite únicamente la tipografía elegida para el formulario (`@font-face` +
     * `--vf-font`), ignorando cualquier color o degradado antiguo guardado en
     * `forms.settings`: los colores y el logo se heredan siempre de la marca de
     * la cuenta propietaria (`Brand`).
     *
     * @param array<string, mixed> $settings settings normalizados
     */
    public static function fontCss(array $settings): string
    {
        $theme = $settings['theme'] ?? [];
        $font = isset($theme['font']) ? (string) $theme['font'] : '';
        if ($font === '' || !array_key_exists($font, self::fonts())) {
            return '';
        }

        $file = self::fonts()[$font];
        return '@font-face{font-family:' . $font . ';'
            . 'src:url(/assets/fonts/' . $file . ') format("woff2");'
            . 'font-weight:400 700;font-display:swap;}'
            . ':root{--vf-font:' . htmlspecialchars($font) . ';}';
    }

    /**
     * Devuelve un color de tema en `#rrggbb`, o `null` si no es un hex válido.
     *
     * Es la puerta de SALIDA de `themeCss()`: el valor acaba en un `<style>` del
     * fill público, así que una fila guardada a mano o con un formato que ya no
     * se acepta no se emite (cae al default del `:root`). No lanza ni avisa,
     * porque en el render no hay a quién avisar.
     */
    private static function colorHex(mixed $value): ?string
    {
        return is_string($value) ? Contrast::normalizeHex($value) : null;
    }

    private static function short(string $s, int $max): string
    {
        return mb_strlen($s) > $max ? mb_substr($s, 0, $max) : $s;
    }

    private static function invalidUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return true;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return !in_array($scheme, ['http', 'https'], true);
    }
}