<?php

declare(strict_types=1);

namespace App\Modules\Estadisticas\Controllers;

use App\Core\Auth\Auth;
use App\Modules\Estadisticas\Services\EstadisticasService;

/**
 * EstadisticasController
 *
 * Controlador del panel general de Estadísticas consolidadas para Administradores.
 * Módulo de SOLO LECTURA con validación estricta de permisos en el servidor.
 */
class EstadisticasController
{
    private EstadisticasService $service;

    public function __construct(?EstadisticasService $service = null)
    {
        $this->service = $service ?? new EstadisticasService();
    }

    /**
     * GET /estadisticas
     * Pantalla principal de estadísticas consolidadas.
     */
    public function index(): void
    {
        // 1. Verificación estricta de autenticación y rol Administrador en el servidor
        Auth::requireRole('admin');

        // 2. Parámetros de filtrado por período
        $periodo = isset($_GET['periodo']) && is_string($_GET['periodo']) ? trim($_GET['periodo']) : 'todo';
        $desde = isset($_GET['desde']) && is_string($_GET['desde']) ? trim($_GET['desde']) : null;
        $hasta = isset($_GET['hasta']) && is_string($_GET['hasta']) ? trim($_GET['hasta']) : null;

        $allowedPeriodos = ['hoy', '7dias', 'mes', 'mes_anterior', 'anio', 'todo', 'personalizado'];
        if (!in_array($periodo, $allowedPeriodos, true)) {
            $periodo = 'todo';
        }

        // 3. Obtención de métricas consolidadas (solo lectura)
        $kpis = $this->service->getKpisGlobales($periodo, $desde, $hasta);
        $desglose = $this->service->getDesgloseModulos($periodo, $desde, $hasta);
        $evolucion = $this->service->getEvolucionMensual(6);

        $pageTitle = 'Estadísticas &bull; ' . company('nombre_comercial', 'Sistema de Gestión');
        $activeNav = 'estadisticas';

        // 4. Renderizado con Layout oficial MuranoV2
        ob_start();
        require dirname(__DIR__) . '/Views/index.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * GET /estadisticas/api/resumen
     * Endpoint JSON para consulta asíncrona de métricas.
     */
    public function apiResumen(): void
    {
        Auth::requireRole('admin');

        $periodo = isset($_GET['periodo']) && is_string($_GET['periodo']) ? trim($_GET['periodo']) : 'todo';
        $desde = isset($_GET['desde']) && is_string($_GET['desde']) ? trim($_GET['desde']) : null;
        $hasta = isset($_GET['hasta']) && is_string($_GET['hasta']) ? trim($_GET['hasta']) : null;

        $kpis = $this->service->getKpisGlobales($periodo, $desde, $hasta);
        $desglose = $this->service->getDesgloseModulos($periodo, $desde, $hasta);
        $evolucion = $this->service->getEvolucionMensual(6);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'        => true,
            'kpis'      => $kpis,
            'desglose'  => $desglose,
            'evolucion' => $evolucion,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
