<?php

declare(strict_types=1);

namespace App\Modules\Estadisticas\Services;

use App\Core\Database\Connection;
use PDO;

/**
 * EstadisticasService
 *
 * Servicio de SOLO LECTURA para la consolidación de indicadores económicos y operativos.
 * RESTRICCIÓN ABSOLUTA: No ejecuta operaciones de escritura (INSERT, UPDATE, DELETE, ALTER, DROP, CREATE).
 * Únicamente ejecuta SELECT, COUNT, SUM y GROUP BY sobre las tablas existentes de MySQL.
 */
class EstadisticasService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    /**
     * Resuelve el rango de fechas [desde, hasta] a partir de un identificador de período.
     * Formato YYYY-MM-DD.
     *
     * @return array{desde: ?string, hasta: ?string, label: string}
     */
    public function resolverRangoFechas(string $periodo = 'todo', ?string $desde = null, ?string $hasta = null): array
    {
        $hoy = date('Y-m-d');

        switch ($periodo) {
            case 'hoy':
                return ['desde' => $hoy, 'hasta' => $hoy, 'label' => 'Hoy (' . date('d/m/Y') . ')'];

            case '7dias':
                $start = date('Y-m-d', strtotime('-6 days'));
                return ['desde' => $start, 'hasta' => $hoy, 'label' => 'Últimos 7 días'];

            case 'mes':
                $start = date('Y-m-01');
                $end = date('Y-m-t');
                return ['desde' => $start, 'hasta' => $end, 'label' => 'Este Mes (' . date('F Y') . ')'];

            case 'mes_anterior':
                $start = date('Y-m-01', strtotime('first day of last month'));
                $end = date('Y-m-t', strtotime('last day of last month'));
                return ['desde' => $start, 'hasta' => $end, 'label' => 'Mes Anterior'];

            case 'anio':
                $start = date('Y-01-01');
                $end = date('Y-12-31');
                return ['desde' => $start, 'hasta' => $end, 'label' => 'Este Año (' . date('Y') . ')'];

            case 'personalizado':
                $d = !empty($desde) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) ? $desde : null;
                $h = !empty($hasta) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) ? $hasta : $hoy;
                if ($d !== null) {
                    return ['desde' => $d, 'hasta' => $h, 'label' => 'Del ' . date('d/m/Y', strtotime($d)) . ' al ' . date('d/m/Y', strtotime($h))];
                }
                return ['desde' => null, 'hasta' => null, 'label' => 'Historial Completo'];

            case 'todo':
            default:
                return ['desde' => null, 'hasta' => null, 'label' => 'Historial Completo'];
        }
    }

    /**
     * Retorna los 6 indicadores KPI consolidados principales:
     * 1. Presupuestos (Confirmados / Borradores)
     * 2. Ventas (TPV mostrador)
     * 3. Facturación (Comprobantes fiscales emitidos)
     * 4. Caja (Ingresos, Egresos y Saldo Neto)
     * 5. Pendiente de Cobro (Presupuestos confirmados + Ventas no pagadas)
     * 6. Pendiente de Facturar (Presupuestos confirmados sin comprobante)
     *
     * @return array<string, mixed>
     */
    public function getKpisGlobales(string $periodo = 'todo', ?string $desde = null, ?string $hasta = null): array
    {
        $rango = $this->resolverRangoFechas($periodo, $desde, $hasta);
        $fechaDesde = $rango['desde'];
        $fechaHasta = $rango['hasta'];
        $periodoLabel = $rango['label'];

        $paramsP = [];
        $whereP = '';
        if ($fechaDesde !== null && $fechaHasta !== null) {
            $whereP = " WHERE (COALESCE(fecha_presupuesto, DATE(created_at)) BETWEEN :desde AND :hasta)";
            $paramsP = ['desde' => $fechaDesde, 'hasta' => $fechaHasta];
        }

        // 1. PRESUPUESTOS
        $sqlP = "SELECT
            COUNT(*) as total_count,
            COALESCE(SUM(CASE WHEN estado = 'confirmado' THEN total_calculado ELSE 0 END), 0) as monto_confirmados,
            COALESCE(SUM(CASE WHEN estado = 'confirmado' THEN 1 ELSE 0 END), 0) as cant_confirmados,
            COALESCE(SUM(CASE WHEN estado = 'borrador' THEN total_calculado ELSE 0 END), 0) as monto_borradores,
            COALESCE(SUM(CASE WHEN estado = 'borrador' THEN 1 ELSE 0 END), 0) as cant_borradores,
            COALESCE(SUM(CASE WHEN estado = 'anulado' THEN total_calculado ELSE 0 END), 0) as monto_anulados,
            COALESCE(SUM(CASE WHEN estado = 'anulado' THEN 1 ELSE 0 END), 0) as cant_anulados
        FROM presupuestos" . $whereP;
        $stmtP = $this->pdo->prepare($sqlP);
        $stmtP->execute($paramsP);
        $resP = $stmtP->fetch(PDO::FETCH_ASSOC) ?: [];

        // 2. VENTAS (TPV)
        $paramsV = [];
        $whereV = '';
        if ($fechaDesde !== null && $fechaHasta !== null) {
            $whereV = " WHERE (DATE(fecha) BETWEEN :desde AND :hasta)";
            $paramsV = ['desde' => $fechaDesde, 'hasta' => $fechaHasta];
        }

        $sqlV = "SELECT
            COUNT(*) as total_tickets,
            COALESCE(SUM(CASE WHEN estado = 'confirmada' THEN total ELSE 0 END), 0) as monto_confirmadas,
            COALESCE(SUM(CASE WHEN estado = 'confirmada' THEN 1 ELSE 0 END), 0) as cant_confirmadas,
            COALESCE(SUM(CASE WHEN estado = 'anulada' THEN total ELSE 0 END), 0) as monto_anuladas,
            COALESCE(SUM(CASE WHEN estado = 'anulada' THEN 1 ELSE 0 END), 0) as cant_anuladas,
            COALESCE(SUM(CASE WHEN estado = 'confirmada' AND estado_pago IN ('pendiente', 'parcial') THEN total ELSE 0 END), 0) as monto_pendientes_pago,
            COALESCE(SUM(CASE WHEN estado = 'confirmada' AND estado_pago IN ('pendiente', 'parcial') THEN 1 ELSE 0 END), 0) as cant_pendientes_pago
        FROM ventas" . $whereV;
        $stmtV = $this->pdo->prepare($sqlV);
        $stmtV->execute($paramsV);
        $resV = $stmtV->fetch(PDO::FETCH_ASSOC) ?: [];

        // 3. FACTURACIÓN
        $paramsF = [];
        $whereF = '';
        if ($fechaDesde !== null && $fechaHasta !== null) {
            $whereF = " WHERE (fecha_emision BETWEEN :desde AND :hasta)";
            $paramsF = ['desde' => $fechaDesde, 'hasta' => $fechaHasta];
        }

        $sqlF = "SELECT
            COUNT(*) as total_comprobantes,
            COALESCE(SUM(CASE WHEN estado_comercial = 'emitido' THEN total ELSE 0 END), 0) as monto_emitido,
            COALESCE(SUM(CASE WHEN estado_comercial = 'emitido' THEN 1 ELSE 0 END), 0) as cant_emitido,
            COALESCE(SUM(CASE WHEN estado_comercial = 'anulado' THEN total ELSE 0 END), 0) as monto_anulado,
            COALESCE(SUM(CASE WHEN estado_comercial = 'anulado' THEN 1 ELSE 0 END), 0) as cant_anulado
        FROM comprobantes_fiscales" . $whereF;
        $stmtF = $this->pdo->prepare($sqlF);
        $stmtF->execute($paramsF);
        $resF = $stmtF->fetch(PDO::FETCH_ASSOC) ?: [];

        // 4. CAJA
        $paramsC = [];
        $whereC = '';
        if ($fechaDesde !== null && $fechaHasta !== null) {
            $whereC = " WHERE (DATE(fecha_hora) BETWEEN :desde AND :hasta)";
            $paramsC = ['desde' => $fechaDesde, 'hasta' => $fechaHasta];
        }

        $sqlC = "SELECT
            COALESCE(SUM(CASE WHEN tipo = 'INGRESO' AND estado = 'valido' THEN importe ELSE 0 END), 0) as total_ingresos,
            COALESCE(SUM(CASE WHEN tipo = 'EGRESO' AND estado = 'valido' THEN importe ELSE 0 END), 0) as total_egresos,
            COALESCE(SUM(CASE WHEN estado = 'valido' THEN (CASE WHEN tipo = 'INGRESO' THEN importe ELSE -importe END) ELSE 0 END), 0) as saldo_neto,
            COALESCE(SUM(CASE WHEN estado = 'valido' THEN 1 ELSE 0 END), 0) as cant_movimientos_validos,
            COALESCE(SUM(CASE WHEN estado = 'reversado' THEN 1 ELSE 0 END), 0) as cant_movimientos_reversados
        FROM caja_movimientos" . $whereC;
        $stmtC = $this->pdo->prepare($sqlC);
        $stmtC->execute($paramsC);
        $resC = $stmtC->fetch(PDO::FETCH_ASSOC) ?: [];

        // 5. PENDIENTE DE COBRO
        // Presupuestos confirmados: total_calculado menos suma de cobros registrados
        $sqlCobrosP = "SELECT
            p.id,
            p.numero,
            p.total_calculado,
            COALESCE(SUM(c.importe), 0) as total_cobrado
        FROM presupuestos p
        LEFT JOIN presupuesto_cobros c ON c.presupuesto_id = p.id
        WHERE p.estado = 'confirmado'" .
        ($fechaDesde !== null && $fechaHasta !== null ? " AND (COALESCE(p.fecha_presupuesto, DATE(p.created_at)) BETWEEN :desde AND :hasta)" : "") . "
        GROUP BY p.id, p.numero, p.total_calculado";
        $stmtCobrosP = $this->pdo->prepare($sqlCobrosP);
        $stmtCobrosP->execute($paramsP);
        $rowsCobrosP = $stmtCobrosP->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $montoPendienteP = 0.0;
        $cantPendienteP = 0;
        foreach ($rowsCobrosP as $cp) {
            $saldo = (float)$cp['total_calculado'] - (float)$cp['total_cobrado'];
            if ($saldo > 0.01) {
                $montoPendienteP += $saldo;
                $cantPendienteP++;
            }
        }

        $montoPendienteV = (float)($resV['monto_pendientes_pago'] ?? 0.0);
        $cantPendienteV = (int)($resV['cant_pendientes_pago'] ?? 0);
        $montoPendienteTotal = $montoPendienteP + $montoPendienteV;
        $cantPendienteTotal = $cantPendienteP + $cantPendienteV;

        // 6. PENDIENTE DE FACTURAR
        // Presupuestos confirmados que no posean comprobante fiscal emitido
        $sqlFacturadosIds = "SELECT DISTINCT presupuesto_id FROM comprobantes_fiscales WHERE estado_comercial = 'emitido' AND presupuesto_id IS NOT NULL";
        $facturadosIds = $this->pdo->query($sqlFacturadosIds)->fetchAll(PDO::FETCH_COLUMN) ?: [];

        $sqlPendienteF = "SELECT id, numero, total_calculado FROM presupuestos WHERE estado = 'confirmado'" .
        ($fechaDesde !== null && $fechaHasta !== null ? " AND (COALESCE(fecha_presupuesto, DATE(created_at)) BETWEEN :desde AND :hasta)" : "");
        $stmtPendienteF = $this->pdo->prepare($sqlPendienteF);
        $stmtPendienteF->execute($paramsP);
        $rowsConfirmadosP = $stmtPendienteF->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $montoPendienteFacturar = 0.0;
        $cantPendienteFacturar = 0;
        foreach ($rowsConfirmadosP as $p) {
            if (!in_array($p['id'], $facturadosIds, false)) {
                $montoPendienteFacturar += (float)$p['total_calculado'];
                $cantPendienteFacturar++;
            }
        }

        return [
            'periodo' => [
                'clave' => $periodo,
                'label' => $periodoLabel,
                'desde' => $fechaDesde,
                'hasta' => $fechaHasta,
            ],
            'presupuestos' => [
                'monto'               => (float)($resP['monto_confirmados'] ?? 0.0),
                'cantidad'            => (int)($resP['cant_confirmados'] ?? 0),
                'borradores_monto'    => (float)($resP['monto_borradores'] ?? 0.0),
                'borradores_cantidad' => (int)($resP['cant_borradores'] ?? 0),
                'anulados_monto'      => (float)($resP['monto_anulados'] ?? 0.0),
                'anulados_cantidad'   => (int)($resP['cant_anulados'] ?? 0),
                'total_general_monto' => (float)($resP['monto_confirmados'] ?? 0.0) + (float)($resP['monto_borradores'] ?? 0.0),
            ],
            'ventas' => [
                'monto'               => (float)($resV['monto_confirmadas'] ?? 0.0),
                'cantidad'            => (int)($resV['cant_confirmadas'] ?? 0),
                'anuladas_monto'      => (float)($resV['monto_anuladas'] ?? 0.0),
                'anuladas_cantidad'   => (int)($resV['cant_anuladas'] ?? 0),
                'total_tickets'       => (int)($resV['total_tickets'] ?? 0),
            ],
            'facturacion' => [
                'monto'               => (float)($resF['monto_emitido'] ?? 0.0),
                'cantidad'            => (int)($resF['cant_emitido'] ?? 0),
                'anulado_monto'       => (float)($resF['monto_anulado'] ?? 0.0),
                'anulado_cantidad'    => (int)($resF['cant_anulado'] ?? 0),
            ],
            'caja' => [
                'ingresos'            => (float)($resC['total_ingresos'] ?? 0.0),
                'egresos'             => (float)($resC['total_egresos'] ?? 0.0),
                'saldo_neto'          => (float)($resC['saldo_neto'] ?? 0.0),
                'movimientos_validos' => (int)($resC['cant_movimientos_validos'] ?? 0),
                'movimientos_reversados' => (int)($resC['cant_movimientos_reversados'] ?? 0),
            ],
            'pendiente_cobro' => [
                'monto'               => $montoPendienteTotal,
                'cantidad'            => $cantPendienteTotal,
                'presupuestos_monto'  => $montoPendienteP,
                'presupuestos_cant'   => $cantPendienteP,
                'ventas_monto'        => $montoPendienteV,
                'ventas_cant'         => $cantPendienteV,
            ],
            'pendiente_facturar' => [
                'monto'               => $montoPendienteFacturar,
                'cantidad'            => $cantPendienteFacturar,
            ],
        ];
    }

    /**
     * Retorna el desglose analítico por módulo (tablas secundarias, distribuciones y medios de pago).
     *
     * @return array<string, mixed>
     */
    public function getDesgloseModulos(string $periodo = 'todo', ?string $desde = null, ?string $hasta = null): array
    {
        $rango = $this->resolverRangoFechas($periodo, $desde, $hasta);
        $fechaDesde = $rango['desde'];
        $fechaHasta = $rango['hasta'];

        // 1. VENTAS POR FORMA DE PAGO
        $paramsV = [];
        $whereV = " WHERE estado = 'confirmada'";
        if ($fechaDesde !== null && $fechaHasta !== null) {
            $whereV .= " AND (DATE(fecha) BETWEEN :desde AND :hasta)";
            $paramsV = ['desde' => $fechaDesde, 'hasta' => $fechaHasta];
        }
        $sqlVentasFP = "SELECT forma_pago, COUNT(*) as cantidad, SUM(total) as monto 
                        FROM ventas $whereV 
                        GROUP BY forma_pago 
                        ORDER BY monto DESC";
        $stmtVentasFP = $this->pdo->prepare($sqlVentasFP);
        $stmtVentasFP->execute($paramsV);
        $ventasPorFormaPago = $stmtVentasFP->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 2. CAJA POR MEDIO DE PAGO
        $paramsC = [];
        $whereC = " WHERE estado = 'valido'";
        if ($fechaDesde !== null && $fechaHasta !== null) {
            $whereC .= " AND (DATE(fecha_hora) BETWEEN :desde AND :hasta)";
            $paramsC = ['desde' => $fechaDesde, 'hasta' => $fechaHasta];
        }
        $sqlCajaMedio = "SELECT 
            medio_pago,
            SUM(CASE WHEN tipo = 'INGRESO' THEN importe ELSE 0 END) as ingresos,
            SUM(CASE WHEN tipo = 'EGRESO' THEN importe ELSE 0 END) as egresos,
            SUM(CASE WHEN tipo = 'INGRESO' THEN importe ELSE -importe END) as neto,
            COUNT(*) as operaciones
        FROM caja_movimientos $whereC
        GROUP BY medio_pago
        ORDER BY neto DESC";
        $stmtCajaMedio = $this->pdo->prepare($sqlCajaMedio);
        $stmtCajaMedio->execute($paramsC);
        $cajaPorMedio = $stmtCajaMedio->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 3. CAJA POR ORIGEN DE MOVIMIENTO
        $sqlCajaOrigen = "SELECT 
            origen_tipo,
            SUM(CASE WHEN tipo = 'INGRESO' THEN importe ELSE 0 END) as ingresos,
            SUM(CASE WHEN tipo = 'EGRESO' THEN importe ELSE 0 END) as egresos,
            COUNT(*) as operaciones
        FROM caja_movimientos $whereC
        GROUP BY origen_tipo
        ORDER BY operaciones DESC";
        $stmtCajaOrigen = $this->pdo->prepare($sqlCajaOrigen);
        $stmtCajaOrigen->execute($paramsC);
        $cajaPorOrigen = $stmtCajaOrigen->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 4. PRESUPUESTOS: ESTADO DE COBROS Y SALDOS
        $paramsP = [];
        $whereP = "";
        if ($fechaDesde !== null && $fechaHasta !== null) {
            $whereP = " WHERE (COALESCE(p.fecha_presupuesto, DATE(p.created_at)) BETWEEN :desde AND :hasta)";
            $paramsP = ['desde' => $fechaDesde, 'hasta' => $fechaHasta];
        }
        $sqlPresupuestosList = "SELECT 
            p.id,
            p.numero,
            p.estado,
            p.cliente_nombre,
            p.obra_nombre,
            p.total_calculado,
            COALESCE(p.fecha_presupuesto, DATE(p.created_at)) as fecha,
            COALESCE(SUM(c.importe), 0) as cobrado
        FROM presupuestos p
        LEFT JOIN presupuesto_cobros c ON c.presupuesto_id = p.id
        $whereP
        GROUP BY p.id, p.numero, p.estado, p.cliente_nombre, p.obra_nombre, p.total_calculado, fecha
        ORDER BY p.id DESC";
        $stmtPList = $this->pdo->prepare($sqlPresupuestosList);
        $stmtPList->execute($paramsP);
        $presupuestosDetalle = $stmtPList->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 5. ESTADO DE SESIÓN DE CAJA ACTUAL
        $sqlSesion = "SELECT id, caja_id, estado, fecha_apertura, saldo_inicial, total_ingresos_efectivo, total_egresos_efectivo, usuario_apertura 
                      FROM caja_sesiones 
                      WHERE estado = 'abierta' 
                      ORDER BY id DESC LIMIT 1";
        $sesionAbierta = $this->pdo->query($sqlSesion)->fetch(PDO::FETCH_ASSOC) ?: null;

        return [
            'ventas_por_forma_pago' => $ventasPorFormaPago,
            'caja_por_medio'        => $cajaPorMedio,
            'caja_por_origen'       => $cajaPorOrigen,
            'presupuestos_detalle'  => $presupuestosDetalle,
            'sesion_caja_abierta'   => $sesionAbierta,
        ];
    }

    /**
     * Retorna la evolución mensual de los últimos 6 meses para gráficos de tendencia.
     * Agrupa de forma segura por YYYY-MM.
     *
     * @return array<int, array{
     *     mes_key: string,
     *     mes_label: string,
     *     presupuestos_monto: float,
     *     ventas_monto: float,
     *     caja_ingresos: float
     * }>
     */
    public function getEvolucionMensual(int $meses = 6): array
    {
        // Generar lista de los últimos N meses cronológicos
        $mesesLista = [];
        for ($i = $meses - 1; $i >= 0; $i--) {
            $time = strtotime("-$i months");
            $key = date('Y-m', $time);
            $nombreMes = $this->nombreMesEspanol((int)date('m', $time));
            $mesesLista[$key] = [
                'mes_key'            => $key,
                'mes_label'          => $nombreMes . ' ' . date('y', $time),
                'presupuestos_monto' => 0.0,
                'ventas_monto'       => 0.0,
                'caja_ingresos'      => 0.0,
            ];
        }

        $mesMinimo = array_key_first($mesesLista) . '-01';

        // 1. Presupuestos confirmados por mes
        $sqlP = "SELECT DATE_FORMAT(COALESCE(fecha_presupuesto, created_at), '%Y-%m') as mes_key,
                        SUM(total_calculado) as monto
                 FROM presupuestos
                 WHERE estado = 'confirmado' 
                   AND COALESCE(fecha_presupuesto, created_at) >= :minFecha
                 GROUP BY mes_key";
        $stmtP = $this->pdo->prepare($sqlP);
        $stmtP->execute(['minFecha' => $mesMinimo]);
        foreach ($stmtP->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $mk = (string)$row['mes_key'];
            if (isset($mesesLista[$mk])) {
                $mesesLista[$mk]['presupuestos_monto'] = (float)$row['monto'];
            }
        }

        // 2. Ventas confirmadas por mes
        $sqlV = "SELECT DATE_FORMAT(fecha, '%Y-%m') as mes_key,
                        SUM(total) as monto
                 FROM ventas
                 WHERE estado = 'confirmada' 
                   AND fecha >= :minFecha
                 GROUP BY mes_key";
        $stmtV = $this->pdo->prepare($sqlV);
        $stmtV->execute(['minFecha' => $mesMinimo]);
        foreach ($stmtV->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $mk = (string)$row['mes_key'];
            if (isset($mesesLista[$mk])) {
                $mesesLista[$mk]['ventas_monto'] = (float)$row['monto'];
            }
        }

        // 3. Caja ingresos válidos por mes
        $sqlC = "SELECT DATE_FORMAT(fecha_hora, '%Y-%m') as mes_key,
                        SUM(importe) as monto
                 FROM caja_movimientos
                 WHERE tipo = 'INGRESO' 
                   AND estado = 'valido' 
                   AND fecha_hora >= :minFecha
                 GROUP BY mes_key";
        $stmtC = $this->pdo->prepare($sqlC);
        $stmtC->execute(['minFecha' => $mesMinimo]);
        foreach ($stmtC->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $mk = (string)$row['mes_key'];
            if (isset($mesesLista[$mk])) {
                $mesesLista[$mk]['caja_ingresos'] = (float)$row['monto'];
            }
        }

        return array_values($mesesLista);
    }

    private function nombreMesEspanol(int $mesNum): string
    {
        $meses = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'
        ];
        return $meses[$mesNum] ?? 'Mes';
    }
}
