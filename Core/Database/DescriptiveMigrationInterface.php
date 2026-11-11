<?php

declare(strict_types=1);

namespace App\Core\Database;

/**
 * DescriptiveMigrationInterface
 *
 * Contrato opcional para migraciones versionadas que declaran metadatos descriptivos
 * y alcance de cambios para ser inspeccionados previamente por el panel web de Actualizaciones.
 */
interface DescriptiveMigrationInterface extends MigrationInterface
{
    /**
     * Título conciso del módulo o alcance del cambio.
     */
    public function getTitle(): string;

    /**
     * Descripción general del propósito y alcance de la migración.
     */
    public function getDescription(): string;

    /**
     * Nivel de impacto estimado sobre la base de datos: 'Bajo', 'Medio', 'Alto'.
     */
    public function getImpact(): string;

    /**
     * Lista de cambios principales detallados (creación de tablas, columnas, permisos, etc.).
     *
     * @return array<int, string>
     */
    public function getChanges(): array;

    /**
     * Notas explícitas sobre datos o tablas no afectados / garantías de seguridad.
     *
     * @return array<int, string>
     */
    public function getSafeNotes(): array;
}
