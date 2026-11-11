<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use Throwable;
use RuntimeException;

/**
 * OperacionesImporter
 *
 * Coordinador de importación de la FASE B: Stock + Ventas JSON -> MySQL.
 * Ejecuta cada dominio con transacción atómica garantizada y genera métricas de paridad.
 */
class OperacionesImporter
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{
     *   Stock: array{
     *     items: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *     movimientos: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     *   },
     *   Ventas: array{
     *     ventas: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *     items: array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>},
     *     numerador: array{counter_json: int, max_ticket_ventas: int, ultimo_ticket_final: int}
     *   }
     * }
     */
    public function importAll(): array
    {
        $results = [];

        // 1. Dominio Stock (items y movimientos)
        $this->pdo->beginTransaction();
        try {
            $stockImporter = new StockImporter($this->pdo);
            $results['Stock'] = $stockImporter->import();
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new RuntimeException("Error fatal importando dominio Stock: " . $e->getMessage(), 0, $e);
        }

        // 2. Dominio Ventas (ventas, items y numerador)
        $this->pdo->beginTransaction();
        try {
            $ventaImporter = new VentaImporter($this->pdo);
            $results['Ventas'] = $ventaImporter->import();
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new RuntimeException("Error fatal importando dominio Ventas: " . $e->getMessage(), 0, $e);
        }

        return $results;
    }
}
