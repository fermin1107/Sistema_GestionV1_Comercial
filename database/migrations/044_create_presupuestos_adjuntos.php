<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 044: Tabla independiente para adjuntos PDF por presupuesto.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Presupuestos - Tabla presupuestos_adjuntos para fichas PDF';
    }

    public function getDescription(): string
    {
        return 'Crea la tabla independiente presupuestos_adjuntos vinculada por clave foránea a presupuestos.id con ON DELETE RESTRICT para almacenar fichas PDF asociadas a cada presupuesto.';
    }

    public function getImpact(): string
    {
        return 'Bajo';
    }

    /**
     * @return array<int, string>
     */
    public function getChanges(): array
    {
        return [
            'Crear tabla `presupuestos_adjuntos` con PRIMARY KEY inline y motor InnoDB.',
            'Asociar `presupuestos_adjuntos.presupuesto_id` con `presupuestos.id` mediante FK `fk_pa_presupuesto` (ON DELETE RESTRICT ON UPDATE CASCADE).',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Tabla 100% nueva e independiente; no modifica ninguna tabla existente.',
            'ON DELETE RESTRICT impide eliminación física accidental de borradores con adjuntos.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `presupuestos_adjuntos` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `presupuesto_id` BIGINT(20) UNSIGNED NOT NULL,
                `nombre_original` VARCHAR(255) NOT NULL,
                `nombre_archivo` VARCHAR(255) NOT NULL,
                `ruta_relativa` VARCHAR(500) NOT NULL,
                `mime_type` VARCHAR(100) NOT NULL DEFAULT 'application/pdf',
                `tamanio_bytes` BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                `subido_por` VARCHAR(150) DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_pa_presupuesto` (`presupuesto_id`),
                CONSTRAINT `fk_pa_presupuesto`
                    FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `presupuestos_adjuntos`");
    }
};
