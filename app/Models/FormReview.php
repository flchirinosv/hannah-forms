<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/**
 * Historial de revisión de un formulario (T8).
 *
 * `forms.review_requested_at`/`reviewed_at`/`reviewed_by` siguen existiendo como
 * proyección rápida, pero la fuente del historial es esta tabla: un formulario
 * puede enviarse, devolverse, reenviarse y perder su aprobación por una edición,
 * y esos pasos no caben en tres columnas.
 */
class FormReview
{
    public const ACTIONS = ['submitted', 'approved', 'returned', 'invalidated'];

    public const REASON_MAX = 1000;

    private static function db(): Database
    {
        return Database::getInstance(Config::db());
    }

    /**
     * Registra un evento del historial.
     *
     * El actor <= 0 se guarda como NULL para no romper la FK cuando la acción
     * viene de un proceso sin usuario. El motivo se recorta y se limita aquí,
     * no solo en el controlador, porque también se puede llamar desde código.
     */
    public static function record(int $formId, string $action, ?int $actorId = null, ?string $reason = null): void
    {
        if (!in_array($action, self::ACTIONS, true)) {
            throw new \InvalidArgumentException('Acción de revisión desconocida: ' . $action);
        }

        $reason = trim((string) $reason);
        if ($reason === '') {
            $reason = null;
        } else {
            $reason = mb_substr($reason, 0, self::REASON_MAX);
        }

        self::db()->execute(
            'INSERT INTO form_reviews (form_id, action, actor_id, reason, created_at)
             VALUES (:form_id, :action, :actor_id, :reason, UTC_TIMESTAMP())',
            [
                'form_id'  => $formId,
                'action'   => $action,
                'actor_id' => $actorId !== null && $actorId > 0 ? $actorId : null,
                'reason'   => $reason,
            ]
        );
    }

    /**
     * Todos los eventos del formulario, del más antiguo al más reciente.
     *
     * `actor_name` queda NULL si el usuario ya no existe (la FK es SET NULL) o
     * si el evento no tiene actor; la vista decide cómo nombrarlo.
     *
     * @return array<int,array{action:string,reason:?string,created_at:string,actor_id:?int,actor_name:?string}>
     */
    public static function forForm(int $formId): array
    {
        $rows = self::db()->fetchAll(
            'SELECT fr.action, fr.reason, fr.created_at, fr.actor_id, u.name AS actor_name
             FROM form_reviews fr
             LEFT JOIN users u ON u.id = fr.actor_id
             WHERE fr.form_id = :id
             ORDER BY fr.created_at ASC, fr.id ASC',
            ['id' => $formId]
        );

        return array_map(static function (array $row): array {
            return [
                'action'     => (string) $row['action'],
                'reason'     => $row['reason'] === null ? null : (string) $row['reason'],
                'created_at' => (string) $row['created_at'],
                'actor_id'   => $row['actor_id'] === null ? null : (int) $row['actor_id'],
                'actor_name' => $row['actor_name'] === null ? null : (string) $row['actor_name'],
            ];
        }, $rows);
    }
}
