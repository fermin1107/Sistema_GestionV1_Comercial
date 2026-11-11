<?php

declare(strict_types=1);

namespace App\Modules\Caja\Repositories;

use App\Core\Database\Connection;
use App\Modules\Caja\Domain\Caja;
use App\Modules\Caja\Domain\CajaCategoria;
use App\Modules\Caja\Domain\CajaMovimiento;
use App\Modules\Caja\Domain\CajaSesion;
use PDO;

class MySqlCajaRepository implements CajaRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    public function getCajaById(int $id, int $empresaId): ?Caja
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `cajas` WHERE `id` = :id AND `empresa_id` = :empresa_id LIMIT 1');
        $stmt->execute(['id' => $id, 'empresa_id' => $empresaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateCaja($row) : null;
    }

    public function getDefaultCaja(int $empresaId): ?Caja
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `cajas` WHERE `empresa_id` = :empresa_id AND `activo` = 1 ORDER BY `id` ASC LIMIT 1');
        $stmt->execute(['empresa_id' => $empresaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $this->hydrateCaja($row);
        }

        // Auto-inicialización resiliente de Caja Principal si la tabla aún no tiene caja para esta empresa
        if ($empresaId > 0) {
            try {
                return $this->crearCajaDefault($empresaId);
            } catch (\Throwable) {
                return null;
            }
        }
        return null;
    }

    public function crearCajaDefault(int $empresaId): Caja
    {
        $nombre = 'Caja Principal Mostrador';
        $descripcion = 'Caja principal de cobranzas y pagos en mostrador';
        $stmt = $this->pdo->prepare('
            INSERT INTO `cajas` (`empresa_id`, `nombre`, `descripcion`, `activo`, `created_at`, `updated_at`)
            VALUES (:empresa_id, :nombre, :descripcion, 1, NOW(), NOW())
        ');
        $stmt->execute([
            'empresa_id'  => $empresaId,
            'nombre'      => $nombre,
            'descripcion' => $descripcion,
        ]);
        $id = (int)$this->pdo->lastInsertId();

        $this->inicializarCategoriasDefault($empresaId);

        return new Caja(
            id: $id,
            empresaId: $empresaId,
            nombre: $nombre,
            descripcion: $descripcion,
            activo: true,
            createdAt: date('Y-m-d H:i:s'),
            updatedAt: date('Y-m-d H:i:s')
        );
    }

    public function inicializarCategoriasDefault(int $empresaId): void
    {
        $check = $this->pdo->prepare('SELECT COUNT(*) FROM `caja_categorias` WHERE `empresa_id` = :empresa_id');
        $check->execute(['empresa_id' => $empresaId]);
        if ((int)$check->fetchColumn() > 0) {
            return;
        }

        $categorias = [
            ['nombre' => 'Venta',               'tipo' => 'INGRESO', 'es_sistema' => 1],
            ['nombre' => 'Cobro cliente',       'tipo' => 'INGRESO', 'es_sistema' => 0],
            ['nombre' => 'Cobro presupuesto',   'tipo' => 'INGRESO', 'es_sistema' => 1],
            ['nombre' => 'Otros ingresos',      'tipo' => 'INGRESO', 'es_sistema' => 0],
            ['nombre' => 'Flete',               'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Insumos',             'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Viáticos',            'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Vale empleado',       'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Retiro',              'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Proveedores',         'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Gastos varios',       'tipo' => 'EGRESO',  'es_sistema' => 0],
            ['nombre' => 'Reverso / Anulación', 'tipo' => 'EGRESO',  'es_sistema' => 1],
        ];

        $stmt = $this->pdo->prepare('
            INSERT IGNORE INTO `caja_categorias` (`empresa_id`, `nombre`, `tipo`, `es_sistema`, `activo`)
            VALUES (:empresa_id, :nombre, :tipo, :es_sistema, 1)
        ');

        foreach ($categorias as $cat) {
            $stmt->execute([
                'empresa_id' => $empresaId,
                'nombre'     => $cat['nombre'],
                'tipo'       => $cat['tipo'],
                'es_sistema' => $cat['es_sistema'],
            ]);
        }
    }

    public function getSesionAbierta(int $cajaId, int $empresaId): ?CajaSesion
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM `caja_sesiones` 
             WHERE `caja_id` = :caja_id AND `empresa_id` = :empresa_id AND `estado` = :estado 
             ORDER BY `id` DESC LIMIT 1'
        );
        $stmt->execute([
            'caja_id'    => $cajaId,
            'empresa_id' => $empresaId,
            'estado'     => CajaSesion::ESTADO_ABIERTA,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateSesion($row) : null;
    }

    public function bloquearSesionAbierta(int $cajaId, int $empresaId): ?CajaSesion
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM `caja_sesiones` 
             WHERE `caja_id` = :caja_id AND `empresa_id` = :empresa_id AND `estado` = :estado 
             ORDER BY `id` DESC LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([
            'caja_id'    => $cajaId,
            'empresa_id' => $empresaId,
            'estado'     => CajaSesion::ESTADO_ABIERTA,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateSesion($row) : null;
    }

    public function getSesionById(int $id, int $empresaId): ?CajaSesion
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `caja_sesiones` WHERE `id` = :id AND `empresa_id` = :empresa_id LIMIT 1');
        $stmt->execute(['id' => $id, 'empresa_id' => $empresaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateSesion($row) : null;
    }

    public function saveSesion(CajaSesion $sesion): int
    {
        if ($sesion->id > 0) {
            $stmt = $this->pdo->prepare(
                'UPDATE `caja_sesiones` SET
                    `estado`                  = :estado,
                    `fecha_cierre`            = :fecha_cierre,
                    `usuario_cierre_id`       = :usuario_cierre_id,
                    `usuario_cierre`          = :usuario_cierre,
                    `efectivo_teorico`        = :efectivo_teorico,
                    `efectivo_contado`        = :efectivo_contado,
                    `diferencia`              = :diferencia,
                    `total_ingresos_efectivo` = :total_ingresos_efectivo,
                    `total_egresos_efectivo`  = :total_egresos_efectivo,
                    `total_otros_medios`      = :total_otros_medios,
                    `observaciones_cierre`    = :observaciones_cierre
                 WHERE `id` = :id AND `empresa_id` = :empresa_id'
            );
            $stmt->execute([
                'id'                      => $sesion->id,
                'empresa_id'              => $sesion->empresaId,
                'estado'                  => $sesion->estado,
                'fecha_cierre'            => $sesion->fechaCierre,
                'usuario_cierre_id'       => $sesion->usuarioCierreId,
                'usuario_cierre'          => $sesion->usuarioCierre,
                'efectivo_teorico'        => $sesion->efectivoTeorico,
                'efectivo_contado'        => $sesion->efectivoContado,
                'diferencia'              => $sesion->diferencia,
                'total_ingresos_efectivo' => $sesion->totalIngresosEfectivo,
                'total_egresos_efectivo'  => $sesion->totalEgresosEfectivo,
                'total_otros_medios'      => $sesion->totalOtrosMedios,
                'observaciones_cierre'    => $sesion->observacionesCierre,
            ]);
            return $sesion->id;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO `caja_sesiones` (
                `empresa_id`, `caja_id`, `estado`, `fecha_apertura`,
                `usuario_apertura_id`, `usuario_apertura`, `saldo_inicial`,
                `observaciones_apertura`, `total_ingresos_efectivo`,
                `total_egresos_efectivo`, `total_otros_medios`
            ) VALUES (
                :empresa_id, :caja_id, :estado, :fecha_apertura,
                :usuario_apertura_id, :usuario_apertura, :saldo_inicial,
                :observaciones_apertura, 0.00, 0.00, 0.00
            )'
        );
        $stmt->execute([
            'empresa_id'             => $sesion->empresaId,
            'caja_id'                => $sesion->cajaId,
            'estado'                 => $sesion->estado,
            'fecha_apertura'         => $sesion->fechaApertura,
            'usuario_apertura_id'    => $sesion->usuarioAperturaId,
            'usuario_apertura'       => $sesion->usuarioApertura,
            'saldo_inicial'          => $sesion->saldoInicial,
            'observaciones_apertura' => $sesion->observacionesApertura,
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $sesion->id = $id;
        return $id;
    }

    public function saveMovimiento(CajaMovimiento $movimiento): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO `caja_movimientos` (
                `empresa_id`, `sesion_id`, `fecha_hora`, `tipo`, `importe`,
                `detalle`, `medio_pago`, `categoria_id`, `origen_tipo`,
                `origen_id`, `linea_origen`, `usuario_id`, `usuario`,
                `observaciones`, `movimiento_reversado_id`, `estado`
            ) VALUES (
                :empresa_id, :sesion_id, :fecha_hora, :tipo, :importe,
                :detalle, :medio_pago, :categoria_id, :origen_tipo,
                :origen_id, :linea_origen, :usuario_id, :usuario,
                :observaciones, :movimiento_reversado_id, :estado
            )'
        );
        $stmt->execute([
            'empresa_id'              => $movimiento->empresaId,
            'sesion_id'               => $movimiento->sesionId,
            'fecha_hora'              => $movimiento->fechaHora,
            'tipo'                    => $movimiento->tipo,
            'importe'                 => $movimiento->importe,
            'detalle'                 => $movimiento->detalle,
            'medio_pago'              => $movimiento->medioPago,
            'categoria_id'            => $movimiento->categoriaId,
            'origen_tipo'             => $movimiento->origenTipo,
            'origen_id'               => $movimiento->origenId,
            'linea_origen'            => $movimiento->lineaOrigen,
            'usuario_id'              => $movimiento->usuarioId,
            'usuario'                 => $movimiento->usuario,
            'observaciones'           => $movimiento->observaciones,
            'movimiento_reversado_id' => $movimiento->movimientoReversadoId,
            'estado'                  => $movimiento->estado,
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $movimiento->id = $id;
        return $id;
    }

    public function getMovimientoById(int $id, int $empresaId): ?CajaMovimiento
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, c.nombre AS categoria_nombre
             FROM `caja_movimientos` m
             LEFT JOIN `caja_categorias` c ON m.categoria_id = c.id
             WHERE m.id = :id AND m.empresa_id = :empresa_id LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'empresa_id' => $empresaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateMovimiento($row) : null;
    }

    public function updateMovimientoEstado(int $id, string $estado, int $empresaId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE `caja_movimientos` SET `estado` = :estado WHERE `id` = :id AND `empresa_id` = :empresa_id'
        );
        return $stmt->execute([
            'estado'     => $estado,
            'id'         => $id,
            'empresa_id' => $empresaId,
        ]);
    }

    public function getMovimientoPorOrigen(string $origenTipo, string $origenId, int $lineaOrigen, int $empresaId): ?CajaMovimiento
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, c.nombre AS categoria_nombre
             FROM `caja_movimientos` m
             LEFT JOIN `caja_categorias` c ON m.categoria_id = c.id
             WHERE m.origen_tipo = :origen_tipo
               AND m.origen_id = :origen_id
               AND m.linea_origen = :linea_origen
               AND m.empresa_id = :empresa_id
             LIMIT 1'
        );
        $stmt->execute([
            'origen_tipo'  => $origenTipo,
            'origen_id'    => $origenId,
            'linea_origen' => $lineaOrigen,
            'empresa_id'   => $empresaId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateMovimiento($row) : null;
    }

    public function getMovimientosBySesion(int $sesionId, int $empresaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, c.nombre AS categoria_nombre
             FROM `caja_movimientos` m
             LEFT JOIN `caja_categorias` c ON m.categoria_id = c.id
             WHERE m.sesion_id = :sesion_id AND m.empresa_id = :empresa_id
             ORDER BY m.fecha_hora DESC, m.id DESC'
        );
        $stmt->execute(['sesion_id' => $sesionId, 'empresa_id' => $empresaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $resultado = [];
        foreach ($rows as $row) {
            $resultado[] = $this->hydrateMovimiento($row);
        }
        return $resultado;
    }

    public function buscarMovimientos(array $filtros, int $empresaId, int $limit = 50, int $offset = 0): array
    {
        [$sqlWhere, $params] = $this->construirWhereMovimientos($filtros, $empresaId);

        $sql = "SELECT m.*, c.nombre AS categoria_nombre
                FROM `caja_movimientos` m
                LEFT JOIN `caja_categorias` c ON m.categoria_id = c.id
                {$sqlWhere}
                ORDER BY m.fecha_hora DESC, m.id DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $resultado = [];
        foreach ($rows as $row) {
            $resultado[] = $this->hydrateMovimiento($row);
        }
        return $resultado;
    }

    public function contarMovimientos(array $filtros, int $empresaId): int
    {
        [$sqlWhere, $params] = $this->construirWhereMovimientos($filtros, $empresaId);
        $sql = "SELECT COUNT(*) FROM `caja_movimientos` m {$sqlWhere}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function construirWhereMovimientos(array $filtros, int $empresaId): array
    {
        $where = ['m.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];

        if (!empty($filtros['sesion_id'])) {
            $where[] = 'm.sesion_id = :sesion_id';
            $params['sesion_id'] = (int)$filtros['sesion_id'];
        }
        if (!empty($filtros['tipo'])) {
            $where[] = 'm.tipo = :tipo';
            $params['tipo'] = (string)$filtros['tipo'];
        }
        if (!empty($filtros['medio_pago'])) {
            $where[] = 'm.medio_pago = :medio_pago';
            $params['medio_pago'] = (string)$filtros['medio_pago'];
        }
        if (!empty($filtros['categoria_id'])) {
            $where[] = 'm.categoria_id = :categoria_id';
            $params['categoria_id'] = (int)$filtros['categoria_id'];
        }
        if (!empty($filtros['estado'])) {
            $where[] = 'm.estado = :estado';
            $params['estado'] = (string)$filtros['estado'];
        }
        if (!empty($filtros['fecha_desde'])) {
            $where[] = 'DATE(m.fecha_hora) >= :fecha_desde';
            $params['fecha_desde'] = (string)$filtros['fecha_desde'];
        }
        if (!empty($filtros['fecha_hasta'])) {
            $where[] = 'DATE(m.fecha_hora) <= :fecha_hasta';
            $params['fecha_hasta'] = (string)$filtros['fecha_hasta'];
        }
        if (!empty($filtros['q'])) {
            $where[] = '(m.detalle LIKE :q OR m.observaciones LIKE :q OR m.usuario LIKE :q)';
            $params['q'] = '%' . trim((string)$filtros['q']) . '%';
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    public function buscarCierres(array $filtros, int $empresaId, int $limit = 50, int $offset = 0): array
    {
        [$sqlWhere, $params] = $this->construirWhereCierres($filtros, $empresaId);

        $sql = "SELECT s.*
                FROM `caja_sesiones` s
                {$sqlWhere}
                ORDER BY s.fecha_apertura DESC, s.id DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $resultado = [];
        foreach ($rows as $row) {
            $resultado[] = $this->hydrateSesion($row);
        }
        return $resultado;
    }

    public function contarCierres(array $filtros, int $empresaId): int
    {
        [$sqlWhere, $params] = $this->construirWhereCierres($filtros, $empresaId);
        $sql = "SELECT COUNT(*) FROM `caja_sesiones` s {$sqlWhere}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function construirWhereCierres(array $filtros, int $empresaId): array
    {
        $where = ['s.empresa_id = :empresa_id'];
        $params = ['empresa_id' => $empresaId];

        if (!empty($filtros['caja_id'])) {
            $where[] = 's.caja_id = :caja_id';
            $params['caja_id'] = (int)$filtros['caja_id'];
        }
        if (!empty($filtros['estado'])) {
            $where[] = 's.estado = :estado';
            $params['estado'] = (string)$filtros['estado'];
        }
        if (!empty($filtros['fecha_desde'])) {
            $where[] = 'DATE(s.fecha_apertura) >= :fecha_desde';
            $params['fecha_desde'] = (string)$filtros['fecha_desde'];
        }
        if (!empty($filtros['fecha_hasta'])) {
            $where[] = 'DATE(s.fecha_apertura) <= :fecha_hasta';
            $params['fecha_hasta'] = (string)$filtros['fecha_hasta'];
        }
        if (!empty($filtros['usuario'])) {
            $where[] = '(s.usuario_apertura LIKE :usuario OR s.usuario_cierre LIKE :usuario)';
            $params['usuario'] = '%' . trim((string)$filtros['usuario']) . '%';
        }
        if (isset($filtros['con_diferencia']) && $filtros['con_diferencia'] !== '') {
            if ($filtros['con_diferencia'] === 'si') {
                $where[] = 's.diferencia != 0 AND s.diferencia IS NOT NULL';
            } elseif ($filtros['con_diferencia'] === 'no') {
                $where[] = 's.diferencia = 0';
            }
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    public function getCategorias(int $empresaId, ?string $tipo = null): array
    {
        $sql = 'SELECT * FROM `caja_categorias` WHERE `empresa_id` = :empresa_id AND `activo` = 1';
        $params = ['empresa_id' => $empresaId];
        if ($tipo !== null) {
            $sql .= ' AND `tipo` = :tipo';
            $params['tipo'] = $tipo;
        }
        $sql .= ' ORDER BY `nombre` ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $resultado = [];
        foreach ($rows as $r) {
            $resultado[] = new CajaCategoria(
                id: (int)$r['id'],
                empresaId: (int)$r['empresa_id'],
                nombre: (string)$r['nombre'],
                tipo: (string)$r['tipo'],
                esSistema: (bool)$r['es_sistema'],
                activo: (bool)$r['activo'],
                createdAt: (string)$r['created_at']
            );
        }
        return $resultado;
    }

    public function getCategoriaById(int $id, int $empresaId): ?CajaCategoria
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `caja_categorias` WHERE `id` = :id AND `empresa_id` = :empresa_id LIMIT 1');
        $stmt->execute(['id' => $id, 'empresa_id' => $empresaId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            return null;
        }
        return new CajaCategoria(
            id: (int)$r['id'],
            empresaId: (int)$r['empresa_id'],
            nombre: (string)$r['nombre'],
            tipo: (string)$r['tipo'],
            esSistema: (bool)$r['es_sistema'],
            activo: (bool)$r['activo'],
            createdAt: (string)$r['created_at']
        );
    }

    public function calcularTotalesSesion(int $sesionId, int $empresaId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT tipo, medio_pago, SUM(importe) AS total
             FROM `caja_movimientos`
             WHERE `sesion_id` = :sesion_id AND `empresa_id` = :empresa_id
             GROUP BY tipo, medio_pago"
        );
        $stmt->execute([
            'sesion_id'  => $sesionId,
            'empresa_id' => $empresaId,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $ingresosEfectivo = 0.0;
        $egresosEfectivo = 0.0;
        $porMedio = [
            'efectivo'      => 0.0,
            'transferencia' => 0.0,
            'mercadopago'   => 0.0,
            'debito'        => 0.0,
            'credito'       => 0.0,
            'cheque'        => 0.0,
            'otro'          => 0.0,
        ];
        $totalOtrosMedios = 0.0;

        foreach ($rows as $r) {
            $tipo = (string)$r['tipo'];
            $medio = (string)$r['medio_pago'];
            $monto = (float)$r['total'];

            if ($medio === 'efectivo') {
                if ($tipo === 'INGRESO') {
                    $ingresosEfectivo += $monto;
                    $porMedio['efectivo'] += $monto;
                } else {
                    $egresosEfectivo += $monto;
                    $porMedio['efectivo'] -= $monto;
                }
            } else {
                if ($tipo === 'INGRESO') {
                    $porMedio[$medio] = ($porMedio[$medio] ?? 0.0) + $monto;
                    $totalOtrosMedios += $monto;
                } else {
                    $porMedio[$medio] = ($porMedio[$medio] ?? 0.0) - $monto;
                    $totalOtrosMedios -= $monto;
                }
            }
        }

        return [
            'ingresos_efectivo'  => round($ingresosEfectivo, 2),
            'egresos_efectivo'   => round($egresosEfectivo, 2),
            'total_otros_medios' => round($totalOtrosMedios, 2),
            'por_medio'          => array_map(fn($v) => round((float)$v, 2), $porMedio),
        ];
    }

    private function hydrateCaja(array $row): Caja
    {
        return new Caja(
            id: (int)$row['id'],
            empresaId: (int)$row['empresa_id'],
            nombre: (string)$row['nombre'],
            descripcion: $row['descripcion'] !== null ? (string)$row['descripcion'] : null,
            activo: (bool)$row['activo'],
            createdAt: (string)($row['created_at'] ?? ''),
            updatedAt: (string)($row['updated_at'] ?? '')
        );
    }

    private function hydrateSesion(array $row): CajaSesion
    {
        return new CajaSesion(
            id: (int)$row['id'],
            empresaId: (int)$row['empresa_id'],
            cajaId: (int)$row['caja_id'],
            estado: (string)$row['estado'],
            fechaApertura: (string)$row['fecha_apertura'],
            usuarioAperturaId: $row['usuario_apertura_id'] !== null ? (int)$row['usuario_apertura_id'] : null,
            usuarioApertura: (string)($row['usuario_apertura'] ?? 'sistema'),
            saldoInicial: (float)($row['saldo_inicial'] ?? 0.0),
            observacionesApertura: $row['observaciones_apertura'] !== null ? (string)$row['observaciones_apertura'] : null,
            fechaCierre: $row['fecha_cierre'] !== null ? (string)$row['fecha_cierre'] : null,
            usuarioCierreId: $row['usuario_cierre_id'] !== null ? (int)$row['usuario_cierre_id'] : null,
            usuarioCierre: $row['usuario_cierre'] !== null ? (string)$row['usuario_cierre'] : null,
            efectivoTeorico: $row['efectivo_teorico'] !== null ? (float)$row['efectivo_teorico'] : null,
            efectivoContado: $row['efectivo_contado'] !== null ? (float)$row['efectivo_contado'] : null,
            diferencia: $row['diferencia'] !== null ? (float)$row['diferencia'] : null,
            totalIngresosEfectivo: (float)($row['total_ingresos_efectivo'] ?? 0.0),
            totalEgresosEfectivo: (float)($row['total_egresos_efectivo'] ?? 0.0),
            totalOtrosMedios: (float)($row['total_otros_medios'] ?? 0.0),
            observacionesCierre: $row['observaciones_cierre'] !== null ? (string)$row['observaciones_cierre'] : null,
            createdAt: (string)($row['created_at'] ?? ''),
            updatedAt: (string)($row['updated_at'] ?? '')
        );
    }

    private function hydrateMovimiento(array $row): CajaMovimiento
    {
        return new CajaMovimiento(
            id: (int)$row['id'],
            empresaId: (int)$row['empresa_id'],
            sesionId: (int)$row['sesion_id'],
            fechaHora: (string)$row['fecha_hora'],
            tipo: (string)$row['tipo'],
            importe: (float)$row['importe'],
            detalle: (string)$row['detalle'],
            medioPago: (string)$row['medio_pago'],
            categoriaId: $row['categoria_id'] !== null ? (int)$row['categoria_id'] : null,
            categoriaNombre: isset($row['categoria_nombre']) ? (string)$row['categoria_nombre'] : null,
            origenTipo: (string)($row['origen_tipo'] ?? 'manual'),
            origenId: $row['origen_id'] !== null ? (string)$row['origen_id'] : null,
            lineaOrigen: (int)($row['linea_origen'] ?? 1),
            usuarioId: $row['usuario_id'] !== null ? (int)$row['usuario_id'] : null,
            usuario: (string)($row['usuario'] ?? 'sistema'),
            observaciones: $row['observaciones'] !== null ? (string)$row['observaciones'] : null,
            movimientoReversadoId: $row['movimiento_reversado_id'] !== null ? (int)$row['movimiento_reversado_id'] : null,
            estado: (string)($row['estado'] ?? CajaMovimiento::ESTADO_VALIDO),
            createdAt: (string)($row['created_at'] ?? '')
        );
    }
}
