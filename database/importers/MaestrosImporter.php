<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use Throwable;
use RuntimeException;

/**
 * MaestrosImporter
 *
 * Coordinador de importación de la FASE A: Maestros JSON/Config -> MySQL.
 * Ejecuta cada dominio con transacción atómica garantizada y genera métricas de paridad.
 */
class MaestrosImporter
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<string, array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}>
     */
    public function importAll(): array
    {
        $results = [];

        $importers = [
            'Empresa' => new EmpresaImporter($this->pdo),
            'Categorias' => new CategoriaImporter($this->pdo),
            'Usuarios' => new UsuarioImporter($this->pdo),
            'Clientes' => new ClienteImporter($this->pdo),
            'Articulos' => new ArticuloImporter($this->pdo),
        ];

        foreach ($importers as $domain => $importer) {
            $this->pdo->beginTransaction();
            try {
                $stats = $importer->import();
                $this->pdo->commit();
                $results[$domain] = $stats;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw new RuntimeException("Error fatal importando dominio {$domain}: " . $e->getMessage(), 0, $e);
            }
        }

        return $results;
    }
}
