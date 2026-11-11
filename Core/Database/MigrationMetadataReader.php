<?php

declare(strict_types=1);

namespace App\Core\Database;

use Throwable;

/**
 * MigrationMetadataReader
 *
 * Inspector seguro de metadatos de archivos de migración.
 * Permite al panel de Actualizaciones conocer previamente qué va a cambiar cada migración.
 */
class MigrationMetadataReader
{
    /**
     * Extrae de forma segura los metadatos declarados en un archivo de migración.
     *
     * @param string $filePath Ruta absoluta al archivo .php de la migración
     * @param string $migrationName Nombre identificador (ej. 027_create_empleados_y_movimientos)
     * @return array{
     *     title: string,
     *     description: string,
     *     impact: string,
     *     impact_color: string,
     *     changes: array<int, string>,
     *     safe_notes: array<int, string>,
     *     is_descriptive: bool
     * }
     */
    public static function read(string $filePath, string $migrationName): array
    {
        $defaultTitle = self::humanizeName($migrationName);
        $defaultDescription = 'Actualización técnica de esquema versionada.';
        $defaultImpact = 'Bajo';
        $defaultChanges = [];
        $defaultSafeNotes = [];
        $isDescriptive = false;

        if (!file_exists($filePath) || !is_file($filePath)) {
            return [
                'title'          => $defaultTitle,
                'description'    => $defaultDescription,
                'impact'         => $defaultImpact,
                'impact_color'   => self::getImpactColor($defaultImpact),
                'changes'        => $defaultChanges,
                'safe_notes'     => $defaultSafeNotes,
                'is_descriptive' => false,
            ];
        }

        try {
            // Evaluamos la instancia retornada por el archivo (no ejecuta sentencias SQL)
            $instance = require $filePath;

            if ($instance instanceof MigrationInterface) {
                if (method_exists($instance, 'getTitle')) {
                    $defaultTitle = trim((string)$instance->getTitle());
                    $isDescriptive = true;
                }
                if (method_exists($instance, 'getDescription')) {
                    $defaultDescription = trim((string)$instance->getDescription());
                    $isDescriptive = true;
                }
                if (method_exists($instance, 'getImpact')) {
                    $defaultImpact = trim((string)$instance->getImpact());
                    $isDescriptive = true;
                }
                if (method_exists($instance, 'getChanges')) {
                    $rawChanges = $instance->getChanges();
                    if (is_array($rawChanges)) {
                        $defaultChanges = array_values(array_filter(array_map('trim', array_map('strval', $rawChanges))));
                        $isDescriptive = true;
                    }
                }
                if (method_exists($instance, 'getSafeNotes')) {
                    $rawNotes = $instance->getSafeNotes();
                    if (is_array($rawNotes)) {
                        $defaultSafeNotes = array_values(array_filter(array_map('trim', array_map('strval', $rawNotes))));
                    }
                }
            }
        } catch (Throwable) {
            // En caso de error de sintaxis o excepción en el require, no bloqueamos la ejecución
        }

        return [
            'title'          => $defaultTitle,
            'description'    => $defaultDescription,
            'impact'         => $defaultImpact,
            'impact_color'   => self::getImpactColor($defaultImpact),
            'changes'        => $defaultChanges,
            'safe_notes'     => $defaultSafeNotes,
            'is_descriptive' => $isDescriptive,
        ];
    }

    private static function humanizeName(string $name): string
    {
        $clean = preg_replace('/^\d+[_]/', '', $name) ?? $name;
        $words = str_replace('_', ' ', $clean);
        return mb_convert_case($words, MB_CASE_TITLE, 'UTF-8');
    }

    private static function getImpactColor(string $impact): string
    {
        return match (mb_strtolower(trim($impact))) {
            'alto'   => '#dc2626', // rojo
            'medio'  => '#d97706', // ámbar
            default  => '#059669', // verde esmeralda (Bajo)
        };
    }
}
