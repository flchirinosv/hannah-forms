<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\Database;
use App\Models\Field;
use App\Models\Form;
use App\Models\Submission;
use App\Models\User;

/**
 * Tests de integración de Form. Usa base de datos real y se auto-limpia.
 */
class FormTest
{
    /** @var int|null */
    private $formId = null;

    /** @var int|null */
    private $userId = null;

    public function setUp(): void
    {
        self::cleanupResiduals();

        $this->userId = User::create('Form Test', 'formtest-' . bin2hex(random_bytes(4)) . '@test.local', 'password', 2);
        $this->formId = Form::create((int) $this->userId, 'Mi formulario de prueba');
    }

    public function testPageIncluyeConteoDeSubmissions(): void
    {
        Submission::create((int) $this->formId, '127.0.0.1');
        Submission::create((int) $this->formId, '127.0.0.1');

        $page = Form::page((int) $this->userId, false);
        assertSame(1, count($page['items']), 'debería existir 1 formulario para el usuario');
        assertSame('2', (string) ($page['items'][0]['submissions_count'] ?? '0'), 'submissions_count debería ser 2');
    }

    public function testPageEnAlcanceDeTodosTraePropietarioYConteo(): void
    {
        Submission::create((int) $this->formId, '127.0.0.1');

        $page = Form::page(0, true);
        $mio = null;
        foreach ($page['items'] as $fila) {
            if ((int) $fila['id'] === (int) $this->formId) {
                $mio = $fila;
            }
        }
        assertNotNull($mio, 'el formulario creado debería salir en el alcance de todos');
        assertArrayHasKey('submissions_count', $mio);
        assertArrayHasKey('owner_name', $mio, '/admin/forms pinta el propietario de cada tarjeta');
    }

    public function testByFormOrdenaSeccionYSusHijos(): void
    {
        $sectionId = Field::create((int) $this->formId, 'section', 'Datos personales', position: 0);
        $childA = Field::create((int) $this->formId, 'text', 'WhatsApp', position: 0, parentId: $sectionId);
        $childB = Field::create((int) $this->formId, 'text', 'Correo', position: 1, parentId: $sectionId);
        $rootC = Field::create((int) $this->formId, 'radio', 'Sexo', position: 5, options: [['value' => 'M'], ['value' => 'F']]);

        $ordered = Field::byForm((int) $this->formId);
        assertSame(
            [$sectionId, $childA, $childB, $rootC],
            array_map(static fn($f) => $f['id'], $ordered),
            'orden de lectura: sección y luego sus hijos; el resto por posición'
        );

        $childRow = $ordered[1];
        assertSame($sectionId, $childRow['parent_id'], 'el hijo debe decodificar su parent_id');
        assertSame(0, $childRow['position'], 'la posición se resetea por padre');
    }

    public function testLogicRoundTripPorSetLogicYUpdate(): void
    {
        $sourceId = Field::create((int) $this->formId, 'select', 'Estado', options: [['value' => 'Activo'], ['value' => 'Inactivo']]);
        $targetId = Field::create((int) $this->formId, 'text', 'Comentario solo si Activo');

        Field::setLogic($targetId, ['operator' => 'all', 'rules' => [['field_id' => $sourceId, 'op' => 'contains', 'value' => 'Activ']]]);

        $byId = [];
        foreach (Field::byForm((int) $this->formId) as $f) {
            $byId[$f['id']] = $f;
        }
        $decoded = $byId[$targetId]['logic'];
        assertTrue(is_array($decoded), 'setLogic debe persistir y decodificarse');
        assertEquals('contains', $decoded['rules'][0]['op']);
        assertSame($sourceId, (int) $decoded['rules'][0]['field_id'], 'la regla debe apuntar al campo fuente resuelto');

        Field::updateField(
            $targetId,
            'text',
            'Comentario solo si Activo',
            logic: ['operator' => 'any', 'rules' => [
                ['field_id' => $sourceId, 'op' => 'eq', 'value' => 'Activo'],
                ['field_id' => $sourceId, 'op' => 'filled', 'value' => ''],
            ]]
        );
        $reloaded = Field::byForm((int) $this->formId);
        $updated = null;
        foreach ($reloaded as $f) {
            if ($f['id'] === $targetId) {
                $updated = $f;
            }
        }
        assertNotNull($updated);
        assertEquals('any', $updated['logic']['operator']);
        assertSame(2, count($updated['logic']['rules']));
    }

    public function testNormalizarSlugQuitaMayusculasYEspacios(): void
    {
        assertSame('encuesta-norte-2026', Form::normalizeSlug('  Encuesta Norte 2026!! '));
    }

    public function testActualizarSlugCambiaLaUrlPublica(): void
    {
        $form = Form::find((int) $this->formId, false);
        Form::update(
            (int) $this->formId,
            (string) $form['title'],
            (string) $form['description'],
            (string) $form['status'],
            '  Nueva URL pública!! '
        );
        assertSame('nueva-url-p-blica', (string) Form::find((int) $this->formId, false)['slug']);

        Form::update(
            (int) $this->formId,
            (string) $form['title'],
            (string) $form['description'],
            (string) $form['status'],
            'nueva-url-p-blica'
        );
        assertSame('nueva-url-p-blica', (string) Form::find((int) $this->formId, false)['slug']);
    }

    public function testActualizarSinSlugNoLoToca(): void
    {
        $antes = (string) Form::find((int) $this->formId, false)['slug'];
        Form::update((int) $this->formId, 'Otro título', 'Otra descripción');
        $form = Form::find((int) $this->formId, false);
        assertSame('Otro título', (string) $form['title']);
        assertSame($antes, (string) $form['slug']);
    }

    public function testUnSlugDuplicadoSeRechaza(): void
    {
        $otroId = Form::create((int) $this->userId, 'Otro formulario');
        try {
            Form::update((int) $this->formId, 'Mi formulario de prueba', '', 'draft', 'otro-formulario');
            fail('un slug ya usado no puede guardarse');
        } catch (\RuntimeException $e) {
            assertTrue(str_contains($e->getMessage(), 'Ya existe otro formulario'));
        }
        assertSame('otro-formulario', (string) Form::find($otroId, false)['slug']);
    }

    public function testUnSlugVacioSeRechaza(): void
    {
        try {
            Form::update((int) $this->formId, 'Mi formulario de prueba', '', 'draft', '!!!');
            fail('un slug sin caracteres válidos no puede guardarse');
        } catch (\InvalidArgumentException $e) {
            assertTrue(str_contains($e->getMessage(), 'entre 1 y 190'));
        }
    }

    public function tearDown(): void
    {
        if ($this->userId !== null) {
            Database::getInstance(Config::db())->execute('DELETE FROM users WHERE id = :id', ['id' => $this->userId]);
        }
        $this->userId = null;
        $this->formId = null;
    }

    private static function cleanupResiduals(): void
    {
        $db = Database::getInstance(Config::db());
        foreach ($db->fetchAll("SELECT id FROM users WHERE email LIKE '%@test.local'") as $u) {
            $db->execute('DELETE FROM users WHERE id = :id', ['id' => (int) $u['id']]);
        }
        $db->execute("DELETE FROM forms WHERE title LIKE 'Mi formulario de prueba%'");
    }
}