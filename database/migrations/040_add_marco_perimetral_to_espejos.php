<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 040: Incorporación de la tarifa comercial 'Marco perimetral' para Espejos.
 *
 * Añade el concepto 'espejo_marco' (Marco perimetral) en cotizador_tarifas con unidad de medida 'ml',
 * permitiendo configurar su precio por metro lineal por empresa de forma dinámica.
 * Es totalmente idempotente y no altera cotizaciones ni tarifas existentes.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Cotizador - Marco perimetral para Espejos';
    }

    public function getDescription(): string
    {
        return 'Agrega el concepto comercial Marco perimetral (unidad ML) a la categoría espejos en cotizador_tarifas.';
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
            'Verificar si existe la tarifa con código espejo_marco para cada empresa.',
            'Insertar tarifa espejo_marco con unidad ml, estado activo y precio editable si no existe.',
            'Preservar inmutabilidad de cotizaciones históricas y tarifas de otras categorías.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'Operación idempotente: no duplica registros si ya existen.',
            'No altera cotizaciones existentes ni registros de otras familias.',
            'Compatible con empresa_id = 1 (WAMP) y empresa_id = 2 (Murano Proyectos).',
        ];
    }

    public function up(PDO $pdo): void
    {
        // 1. Obtener empresas válidas
        $empresasIds = [];
        try {
            $stmtEmp = $pdo->query("SELECT DISTINCT `id` FROM `empresas`");
            $empresasIds = $stmtEmp->fetchAll(PDO::FETCH_COLUMN);
        } catch (\Throwable $e) {
            $empresasIds = [];
        }

        try {
            $stmtTar = $pdo->query("SELECT DISTINCT `empresa_id` FROM `cotizador_tarifas`");
            $tarIds = $stmtTar->fetchAll(PDO::FETCH_COLUMN);
            $empresasIds = array_values(array_unique(array_merge($empresasIds, $tarIds)));
        } catch (\Throwable $e) {
            // Ignorar
        }

        if (empty($empresasIds)) {
            $empresasIds = [1, 2];
        }

        // 2. Insertar tarifa espejo_marco de forma idempotente
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM `cotizador_tarifas` WHERE `empresa_id` = ? AND `categoria` = 'espejo' AND `codigo` = 'espejo_marco'");
        $stmtInsert = $pdo->prepare("INSERT INTO `cotizador_tarifas` (
            `empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `unidad_medida`, `activo`, `orden`, `created_at`, `updated_at`
        ) VALUES (
            ?, 'espejo', 'espejo_marco', 'Marco perimetral', 'Marco perimetral para espejos', 8500.00, 'ml', 1, 24, NOW(), NOW()
        )");

        foreach ($empresasIds as $empId) {
            $empId = (int)$empId;
            if ($empId <= 0) {
                continue;
            }

            $stmtCheck->execute([$empId]);
            if ((int)$stmtCheck->fetchColumn() === 0) {
                $stmtInsert->execute([$empId]);
            }
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DELETE FROM `cotizador_tarifas` WHERE `categoria` = 'espejo' AND `codigo` = 'espejo_marco'");
    }
};

