<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use Throwable;
use RuntimeException;

/**
 * DocumentosImporter
 *
 * Coordinador de importación de la FASE C: Presupuestos + Cobros + Facturación JSON -> MySQL.
 * Ejecuta cada dominio con transacción atómica garantizada y genera métricas de paridad completas.
 */
class DocumentosImporter
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{
     *   Presupuestos: array{
     *     presupuestos: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *     tipologias: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *     componentes: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *     cobros: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *     numerador: array{valor_inicial: int, max_manual_importado: int, valor_final: int}
     *   },
     *   Facturas: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     * }
     */
    public function importAll(): array
    {
        $results = [];

        // 1. Dominio Presupuestos (cabeceras, tipologías, componentes, cobros y numerador)
        try {
            $presupuestoImporter = new PresupuestoImporter($this->pdo);
            $results['Presupuestos'] = $presupuestoImporter->import();
        } catch (Throwable $e) {
            throw new RuntimeException("Error fatal importando dominio Presupuestos: " . $e->getMessage(), 0, $e);
        }

        // 2. Dominio Facturación (comprobantes_fiscales)
        $this->pdo->beginTransaction();
        try {
            $facturaImporter = new FacturaImporter($this->pdo);
            $results['Facturas'] = $facturaImporter->import();
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new RuntimeException("Error fatal importando dominio Facturas: " . $e->getMessage(), 0, $e);
        }

        return $results;
    }
}
