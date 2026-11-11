<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Repositories;

use App\Modules\Presupuestos\Domain\Presupuesto;

/**
 * Contrato de persistencia para Presupuestos en MuranoV2.
 * Desacopla la lógica de negocio y la interfaz de usuario del mecanismo de almacenamiento
 * (actualmente JSON en storage/procesados/, futuramente Base de Datos SQL/NoSQL).
 */
interface PresupuestoRepositoryInterface
{
    /**
     * Obtiene un presupuesto por su identificador/número.
     */
    public function getById(string $id): ?Presupuesto;

    /**
     * Guarda el estado actual del presupuesto.
     */
    public function save(Presupuesto $presupuesto): bool;

    /**
     * Restaura los valores originales importados desde Excel.
     */
    public function restoreImported(string $id): ?Presupuesto;

    /**
     * Genera el siguiente número oficial correlativo del sistema.
     */
    public function generarSiguienteNumero(): string;

    /**
     * Genera el siguiente número/ID correlativo sin colisiones para alta manual.
     */
    public function generarSiguienteNumeroManual(): string;

    /**
     * Busca un presupuesto por su origen y clave externa legacy (ej. winproject / 335).
     */
    public function findByLegacy(string $source, string $id): ?Presupuesto;

    /**
     * Elimina físicamente el presupuesto del almacenamiento.
     */
    public function delete(string $id): bool;

    /**
     * Retorna todos los presupuestos ordenados de forma descendente.
     *
     * @return array<int, Presupuesto>
     */
    public function getAll(): array;

    /**
     * Búsqueda y filtrado de presupuestos.
     *
     * @return array<int, Presupuesto>
     */
    public function search(?string $search = null, string $filtro = 'todos'): array;
}
