<?php

declare(strict_types=1);

use App\Core\Database;

/**
 * Migración 0022: historial completo de revisiones (T8).
 *
 * Las columnas forms.review_requested_at/reviewed_at/reviewed_by se conservan
 * como proyección rápida; la tabla form_reviews es la fuente del historial.
 */
return static function (Database $db): void {
    $existe = $db->fetch(
        "SELECT COUNT(*) AS c FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'form_reviews'"
    );
    if (((int) ($existe['c'] ?? 0)) === 0) {
        $db->query(
            "CREATE TABLE form_reviews (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                form_id INT UNSIGNED NOT NULL,
                action ENUM('submitted','approved','returned','invalidated') NOT NULL,
                actor_id INT UNSIGNED DEFAULT NULL,
                reason TEXT DEFAULT NULL,
                created_at DATETIME NOT NULL,
                CONSTRAINT fk_form_reviews_form FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE,
                CONSTRAINT fk_form_reviews_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
                KEY idx_form_reviews_form_created (form_id, created_at, id)
            ) ENGINE=InnoDB"
        );
        echo "  [DDL] form_reviews creada\n";
    }

    // Backfill idempotente: submitted desde review_requested_at, approved desde reviewed_at/reviewed_by
    // No hay datos históricos de devoluciones ni invalidaciones.
    $db->execute(
        "INSERT INTO form_reviews (form_id, action, actor_id, reason, created_at)
         SELECT f.id, 'submitted', f.user_id, NULL, f.review_requested_at
         FROM forms f
         WHERE f.review_requested_at IS NOT NULL
           AND NOT EXISTS (SELECT 1 FROM form_reviews fr WHERE fr.form_id = f.id AND fr.action = 'submitted')"
    );

    $db->execute(
        "INSERT INTO form_reviews (form_id, action, actor_id, reason, created_at)
         SELECT f.id, 'approved', f.reviewed_by, NULL, f.reviewed_at
         FROM forms f
         WHERE f.reviewed_at IS NOT NULL AND f.reviewed_by IS NOT NULL
           AND NOT EXISTS (SELECT 1 FROM form_reviews fr WHERE fr.form_id = f.id AND fr.action = 'approved')"
    );
};
