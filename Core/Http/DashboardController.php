<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Modules\Presupuestos\Repositories\MySqlPresupuestoRepository;

/**
 * DashboardController
 *
 * Controlador del panel general de MuranoV2.
 * Carga información liviana del estado actual y renderiza el Dashboard principal.
 */
class DashboardController
{
    public function index(): void
    {
        $company = company();

        $repo = new MySqlPresupuestoRepository();
        $presupuestosRecientes = $repo->search(null, 'todos');
        $ultimoPresupuesto = $presupuestosRecientes[0] ?? null;

        $presupuestoNumero = $ultimoPresupuesto ? $ultimoPresupuesto->numero : null;
        $presupuestoEstado = $ultimoPresupuesto ? $ultimoPresupuesto->estado : null;
        $presupuestoCliente = $ultimoPresupuesto ? ($ultimoPresupuesto->cliente['nombre'] ?? 'Sin especificar') : null;
        $presupuestoObra = $ultimoPresupuesto ? ($ultimoPresupuesto->obra['nombre'] ?? 'Sin especificar') : null;
        $presupuestoTotal = $ultimoPresupuesto ? ($ultimoPresupuesto->totales['total_calculado'] ?? null) : null;
        $presupuestoCantItems = $ultimoPresupuesto ? count($ultimoPresupuesto->tipologias) : 0;

        $kpis = null;
        $desglose = null;
        $evolucion = null;
        if (\App\Core\Auth\Auth::isAdmin()) {
            try {
                $periodo = isset($_GET['periodo']) && is_string($_GET['periodo']) ? trim($_GET['periodo']) : 'todo';
                $desde = isset($_GET['desde']) && is_string($_GET['desde']) ? trim($_GET['desde']) : null;
                $hasta = isset($_GET['hasta']) && is_string($_GET['hasta']) ? trim($_GET['hasta']) : null;

                $allowedPeriodos = ['hoy', '7dias', 'mes', 'mes_anterior', 'anio', 'todo', 'personalizado'];
                if (!in_array($periodo, $allowedPeriodos, true)) {
                    $periodo = 'todo';
                }

                $statsService = new \App\Modules\Estadisticas\Services\EstadisticasService();
                $kpis = $statsService->getKpisGlobales($periodo, $desde, $hasta);
                $desglose = $statsService->getDesgloseModulos($periodo, $desde, $hasta);
                $evolucion = $statsService->getEvolucionMensual(6);
            } catch (\Throwable) {
                $kpis = null;
                $desglose = null;
                $evolucion = null;
            }
        }

        $pageTitle = 'Inicio &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'inicio';

        ob_start();
        require dirname(__DIR__) . '/UI/Dashboard/index.php';
        $content = ob_get_clean();

        require dirname(__DIR__) . '/UI/Layout/app.php';
    }
}
