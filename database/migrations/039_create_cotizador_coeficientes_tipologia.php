<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 039: Creación de la matriz de coeficientes B/A por Tipología y Línea de Carpintería.
 *
 * Desacopla los coeficientes Base (B) y Altura (A) por tipología de abertura (11 tipologías)
 * y línea de perfilería (Herrero, Módena, A30), manteniendo el precio por kg de aluminio
 * global y único para la empresa.
 *
 * Migra los coeficientes históricos vigentes de cada empresa a la tipología 'corrediza'
 * y deja las 10 tipologías restantes en estado pendiente (NULL).
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Cotizador - Matriz de Coeficientes por Tipología y Línea';
    }

    public function getDescription(): string
    {
        return 'Crea la tabla cotizador_coeficientes_tipologia para soportar 33 combinaciones de cálculo (11 tipologías × 3 líneas) y migra valores históricos a Corrediza.';
    }

    public function getImpact(): string
    {
        return 'Medio';
    }

    /**
     * @return array<int, string>
     */
    public function getChanges(): array
    {
        return [
            'Crear tabla cotizador_coeficientes_tipologia con índice UNIQUE (empresa_id, tipologia_codigo, linea_codigo)',
            'Migrar coeficientes vigentes de cotizador_tarifas a la tipología corrediza para cada empresa',
            'Inicializar las restantes 10 tipologías en estado pendiente (NULL) para cada línea',
            'Preservar inmutabilidad de cotizaciones, precios de aluminio y datos históricos',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'No modifica cotizaciones anteriores ni tablas existentes de presupuestos.',
            'Idempotente: emplea CREATE TABLE IF NOT EXISTS e INSERT IGNORE / ON DUPLICATE KEY.',
            'Detecta dinámicamente las empresas existentes (compatible con WAMP empresa 1 y DonWeb empresa 2).',
        ];
    }

    public function up(PDO $pdo): void
    {
        // 1. CREAR TABLA DEDICADA DE COEFICIENTES POR TIPOLOGÍA
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cotizador_coeficientes_tipologia` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL,
            `tipologia_codigo` VARCHAR(64) NOT NULL,
            `linea_codigo` VARCHAR(64) NOT NULL,
            `coeficiente_base` DECIMAL(12,4) NULL DEFAULT NULL,
            `coeficiente_altura` DECIMAL(12,4) NULL DEFAULT NULL,
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cot_tipologia_linea` (`empresa_id`, `tipologia_codigo`, `linea_codigo`),
            KEY `idx_cot_tipologia_empresa` (`empresa_id`, `activo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 2. CATÁLOGO OFICIAL DE LAS 11 TIPOLOGÍAS
        $tipologias = [
            'banderola',
            'corrediza',
            'guillotina',
            'oscilobatiente',
            'pano_fijo',
            'postigon',
            'proyectante',
            'puerta_1_hoja',
            'puerta_2_hojas',
            'rebatible_1_hoja',
            'rebatible_2_hojas',
        ];

        // 3. IDENTIFICAR TODAS LAS EMPRESAS VÁLIDAS EN EL SISTEMA
        $empresasIds = [];
        try {
            $stmtEmp = $pdo->query("SELECT DISTINCT `id` FROM `empresas`");
            $empresasIds = $stmtEmp->fetchAll(PDO::FETCH_COLUMN);
        } catch (\Throwable $e) {
            $empresasIds = [];
        }

        if (empty($empresasIds)) {
            // Fallback sobre cotizador_tarifas
            $stmtTar = $pdo->query("SELECT DISTINCT `empresa_id` FROM `cotizador_tarifas`");
            $empresasIds = $stmtTar->fetchAll(PDO::FETCH_COLUMN);
        }

        if (empty($empresasIds)) {
            $empresasIds = [1, 2];
        }

        // 4. MIGRAR VALORES VIGENTES DE ALUMINIO A 'corrediza' Y SEMBRAR PENDIENTES
        $stmtInsert = $pdo->prepare("INSERT INTO `cotizador_coeficientes_tipologia` (
            `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`
        ) VALUES (
            :empresa_id, :tipologia_codigo, :linea_codigo, :coef_base, :coef_altura, 1
        ) ON DUPLICATE KEY UPDATE
            `updated_at` = CURRENT_TIMESTAMP");

        foreach ($empresasIds as $empId) {
            $empId = (int)$empId;
            if ($empId <= 0) {
                continue;
            }

            // Obtener tarifas de aluminio vigentes para esta empresa
            $stmtAlum = $pdo->prepare("SELECT `codigo`, `coeficiente_b`, `coeficiente_a` 
                                       FROM `cotizador_tarifas` 
                                       WHERE `empresa_id` = ? AND `categoria` = 'aluminio'");
            $stmtAlum->execute([$empId]);
            $lineasAluminio = $stmtAlum->fetchAll(PDO::FETCH_ASSOC);

            // Si la empresa no tiene tarifas en cotizador_tarifas, proveer las 3 líneas estándar
            if (empty($lineasAluminio)) {
                $lineasAluminio = [
                    ['codigo' => 'herrero', 'coeficiente_b' => 3.2000, 'coeficiente_a' => 4.4000],
                    ['codigo' => 'modena',  'coeficiente_b' => 4.4000, 'coeficiente_a' => 6.5000],
                    ['codigo' => 'a30',     'coeficiente_b' => 6.5000, 'coeficiente_a' => 8.2000],
                ];
            }

            foreach ($tipologias as $tipCod) {
                foreach ($lineasAluminio as $lin) {
                    $linCod = strtolower((string)$lin['codigo']);
                    
                    // La tipología 'corrediza' hereda los coeficientes actualmente en uso
                    if ($tipCod === 'corrediza') {
                        $coefB = isset($lin['coeficiente_b']) && $lin['coeficiente_b'] !== null ? (float)$lin['coeficiente_b'] : null;
                        $coefA = isset($lin['coeficiente_a']) && $lin['coeficiente_a'] !== null ? (float)$lin['coeficiente_a'] : null;
                    } else {
                        // Las 10 restantes permanecen en estado pendiente (NULL)
                        $coefB = null;
                        $coefA = null;
                    }

                    $stmtInsert->execute([
                        ':empresa_id'        => $empId,
                        ':tipologia_codigo'  => $tipCod,
                        ':linea_codigo'      => $linCod,
                        ':coef_base'         => $coefB,
                        ':coef_altura'       => $coefA,
                    ]);
                }
            }
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `cotizador_coeficientes_tipologia`");
    }
};

