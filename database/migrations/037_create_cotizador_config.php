<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 037: Configuración Comercial de Aluminio para el Cotizador (MuranoV2).
 *
 * Implementa:
 * 1. Tabla `cotizador_config`: almacenamiento clave-valor por empresa para parámetros generales
 *    del Cotizador (precio base de aluminio, índice de aumento porcentual, etc.).
 * 2. Precarga de valores iniciales (precio_base = 0.00, indice_aumento = 0.00).
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Cotizador - Configuración Comercial de Aluminio con Índice de Aumento';
    }

    public function getDescription(): string
    {
        return 'Crea la tabla cotizador_config para almacenar el precio base único de aluminio y el índice de aumento porcentual independiente.';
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
            'Crear tabla cotizador_config para parámetros comerciales del Cotizador',
            'Poblar valores iniciales de precio base e índice de aumento para empresas activas',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Totalmente independiente y no altera tablas del Core ni ListaPrecios.',
            'Idempotente: emplea CREATE TABLE IF NOT EXISTS e INSERT IGNORE.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cotizador_config` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `clave` VARCHAR(50) NOT NULL,
            `valor` LONGTEXT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_cotizador_config_empresa_clave` (`empresa_id`, `clave`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Poblar valores por defecto para empresas existentes
        $stmtEmpresas = $pdo->query("SELECT `id` FROM `empresas`");
        $empIds = $stmtEmpresas->fetchAll(PDO::FETCH_COLUMN);

        $stmtIns = $pdo->prepare("INSERT IGNORE INTO `cotizador_config` (`empresa_id`, `clave`, `valor`) VALUES (?, ?, ?)");
        foreach ($empIds as $empId) {
            $stmtIns->execute([(int)$empId, 'aluminio_precio_base', '0.00']);
            $stmtIns->execute([(int)$empId, 'aluminio_indice_aumento', '0.00']);
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `cotizador_config`");
    }
};
