<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Services;

use App\Modules\Presupuestos\Domain\Presupuesto;
use App\Modules\Presupuestos\Repositories\PresupuestoRepositoryInterface;
use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;

/**
 * PresupuestoQueryService
 *
 * Punto de integración limpio y de solo lectura para consultas de otros módulos (ej. Facturación).
 * Desacopla a los consumidores externos de los detalles internos de persistencia y dominio.
 */
class PresupuestoQueryService
{
    private PresupuestoRepositoryInterface $repo;

    public function __construct(?PresupuestoRepositoryInterface $repo = null)
    {
        $this->repo = $repo ?? new MySqlPresupuestoRepository();
    }

    /**
     * Retorna el repositorio configurado.
     */
    public function getRepository(): PresupuestoRepositoryInterface
    {
        return $this->repo;
    }

    /**
     * Retorna un resumen simplificado de solo lectura para un presupuesto dado.
     *
     * @return array{id: string, numero: string, cliente: string, obra: string, fecha: string, total: float, estado: string}|null
     */
    public function obtenerResumen(string $id): ?array
    {
        $p = $this->repo->getById($id);
        if ($p === null) {
            return null;
        }

        return $this->mapearResumen($p);
    }

    /**
     * Retorna todos los presupuestos con estado documental CONFIRMADO.
     *
     * @return array<int, array{id: string, numero: string, cliente: string, obra: string, fecha: string, total: float, estado: string}>
     */
    public function obtenerConfirmados(): array
    {
        $confirmados = [];
        $todos = method_exists($this->repo, 'search')
            ? $this->repo->search(null, 'confirmados')
            : $this->repo->getAll();

        foreach ($todos as $p) {
            if (strtolower(trim((string)$p->estado)) === 'confirmado') {
                $confirmados[] = $this->mapearResumen($p);
            }
        }

        // Ordenar numéricamente decreciente (#95298, #95292, etc.)
        usort($confirmados, function (array $a, array $b): int {
            $numA = is_numeric($a['numero']) ? (int)$a['numero'] : (int)preg_replace('/[^0-9]/', '', (string)$a['numero']);
            $numB = is_numeric($b['numero']) ? (int)$b['numero'] : (int)preg_replace('/[^0-9]/', '', (string)$b['numero']);
            if ($numA !== $numB) {
                return $numB <=> $numA;
            }
            return strcmp((string)$b['numero'], (string)$a['numero']);
        });

        return $confirmados;
    }

    public function esConfirmado(string $id): bool
    {
        $p = $this->repo->getById($id);
        if ($p === null) {
            return false;
        }
        return strtolower(trim((string)$p->estado)) === 'confirmado';
    }

    /**
     * Comprueba de forma desacoplada si existe algún presupuesto histórico vinculado a un cliente
     * (por su ID único, CUIT/DNI o coincidencia de Nombre/Razón Social).
     */
    public function tieneHistorialCliente(string $clienteId, ?string $nombreCliente = null, ?string $cuitCliente = null): bool
    {
        $cleanId = trim($clienteId);
        $cleanNombre = $nombreCliente !== null && trim($nombreCliente) !== '' ? mb_strtolower(trim($nombreCliente)) : null;
        $cleanCuit = $cuitCliente !== null && trim($cuitCliente) !== '' ? preg_replace('/[^0-9]/', '', $cuitCliente) : null;

        $todos = $this->repo->getAll();
        foreach ($todos as $p) {
            // 1. Por ID directo de cliente
            if (!empty($p->clienteId) && (string)$p->clienteId === $cleanId) {
                return true;
            }
            if (!empty($p->cliente['id']) && (string)$p->cliente['id'] === $cleanId) {
                return true;
            }

            // 2. Por CUIT/DNI
            if ($cleanCuit !== null && $cleanCuit !== '' && !empty($p->cliente['cuit_dni'])) {
                $pCuit = preg_replace('/[^0-9]/', '', (string)$p->cliente['cuit_dni']);
                if ($pCuit !== '' && $pCuit === $cleanCuit) {
                    return true;
                }
            }

            // 3. Por Nombre / Razón Social
            if ($cleanNombre !== null && !empty($p->cliente['nombre'])) {
                $pNombre = mb_strtolower(trim((string)$p->cliente['nombre']));
                if ($pNombre !== '' && $pNombre === $cleanNombre) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Normaliza cualquier representación de fecha (serial numérico de Excel, ISO-8601 o YYYY-MM-DD)
     * a un formato legible por humanos 'DD/MM/YYYY'.
     */
    public static function normalizarFechaVisible(?string $rawFecha, ?string $fechaNorm = null, ?string $fechaAlta = null): string
    {
        // 1. Si fechaNormalizada tiene formato 'YYYY-MM-DD'
        if ($fechaNorm !== null && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($fechaNorm), $m)) {
            return "{$m[3]}/{$m[2]}/{$m[1]}";
        }

        // 2. Si rawFecha es un serial numérico de Excel (ej: 46034 -> 12/01/2026, 46032 -> 10/01/2026)
        if ($rawFecha !== null && is_numeric(trim($rawFecha))) {
            $serial = (int)trim($rawFecha);
            if ($serial > 10000 && $serial < 100000) {
                $timestamp = ($serial - 25569) * 86400;
                return gmdate('d/m/Y', $timestamp);
            }
        }

        // 3. Si rawFecha contiene formato de fecha reconocible
        if ($rawFecha !== null && trim($rawFecha) !== '') {
            $trimmed = trim($rawFecha);
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $trimmed, $m)) {
                $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
                return "{$day}/{$month}/{$m[3]}";
            }
            if (preg_match('/^(\d{4})[\/\-](\d{2})[\/\-](\d{2})$/', $trimmed, $m)) {
                return "{$m[3]}/{$m[2]}/{$m[1]}";
            }
        }

        // 4. Si fechaAlta está en formato ISO-8601 o timestamp
        if ($fechaAlta !== null && trim($fechaAlta) !== '') {
            $t = strtotime($fechaAlta);
            if ($t !== false) {
                return date('d/m/Y', $t);
            }
        }

        return date('d/m/Y');
    }

    /**
     * @return array{id: string, numero: string, cliente: string, obra: string, fecha: string, total: float, estado: string}
     */
    private function mapearResumen(Presupuesto $p): array
    {
        $clienteNombre = $p->cliente['nombre'] ?? ($p->cliente['razon_social'] ?? 'Sin especificar');
        $obraNombre = $p->obra['nombre'] ?? ($p->obra['direccion_completa'] ?? 'Sin especificar');
        $fecha = self::normalizarFechaVisible($p->fechaOriginal, $p->fechaNormalizada, $p->fechaAlta);

        $estadoDoc = strtoupper(trim((string)$p->estado));
        if ($estadoDoc !== 'CONFIRMADO') {
            $estadoDoc = 'BORRADOR';
        }

        return [
            'id'      => (string)$p->numero,
            'numero'  => (string)$p->numero,
            'cliente' => (string)$clienteNombre,
            'obra'    => (string)$obraNombre,
            'fecha'   => (string)$fecha,
            'total'   => (float)$p->getTotalPresupuesto(),
            'estado'  => $estadoDoc,
        ];
    }
}
