<?php

declare(strict_types=1);

namespace App\Modules\Cotizador\Services;

use App\Core\Database\Connection;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Servicio canónico de gestión y persistencia de coeficientes Base (B) y Altura (A)
 * por Tipología y Línea de Aluminio para el Cotizador de Mostrador.
 */
class CotizadorCoeficientesService
{
    private PDO $pdo;

    /**
     * Catálogo oficial inmutable de las 11 tipologías de aberturas de aluminio.
     */
    public const CATALOGO_TIPOLOGIAS = [
        'banderola' => [
            'codigo' => 'banderola',
            'nombre' => 'Banderola',
            'imagen' => 'assets/img/tipologias/Banderola.png',
            'icono'  => 'ventana',
        ],
        'corrediza' => [
            'codigo' => 'corrediza',
            'nombre' => 'Corrediza',
            'imagen' => 'assets/img/tipologias/Corrediza.png',
            'icono'  => 'ventana',
        ],
        'guillotina' => [
            'codigo' => 'guillotina',
            'nombre' => 'Guillotina',
            'imagen' => 'assets/img/tipologias/Guillotina.png',
            'icono'  => 'ventana',
        ],
        'oscilobatiente' => [
            'codigo' => 'oscilobatiente',
            'nombre' => 'Oscilobatiente',
            'imagen' => 'assets/img/tipologias/Oscilobatiente.png',
            'icono'  => 'ventana',
        ],
        'pano_fijo' => [
            'codigo' => 'pano_fijo',
            'nombre' => 'Paño Fijo',
            'imagen' => 'assets/img/tipologias/Paño Fijo.png',
            'icono'  => 'ventana',
        ],
        'postigon' => [
            'codigo' => 'postigon',
            'nombre' => 'Postigón',
            'imagen' => 'assets/img/tipologias/Postigón.png',
            'icono'  => 'ventana',
        ],
        'proyectante' => [
            'codigo' => 'proyectante',
            'nombre' => 'Proyectante',
            'imagen' => 'assets/img/tipologias/Proyectante.png',
            'icono'  => 'ventana',
        ],
        'puerta_1_hoja' => [
            'codigo' => 'puerta_1_hoja',
            'nombre' => 'Puerta 1 hoja',
            'imagen' => null,
            'icono'  => 'puerta',
        ],
        'puerta_2_hojas' => [
            'codigo' => 'puerta_2_hojas',
            'nombre' => 'Puerta 2 hojas',
            'imagen' => null,
            'icono'  => 'puerta',
        ],
        'rebatible_1_hoja' => [
            'codigo' => 'rebatible_1_hoja',
            'nombre' => 'Rebatible 1 hoja',
            'imagen' => null,
            'icono'  => 'ventana',
        ],
        'rebatible_2_hojas' => [
            'codigo' => 'rebatible_2_hojas',
            'nombre' => 'Rebatible 2 hojas',
            'imagen' => null,
            'icono'  => 'ventana',
        ],
    ];

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    /**
     * Retorna el catálogo oficial de tipologías con sus nombres e imágenes asociadas.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getCatalogoTipologias(): array
    {
        return self::CATALOGO_TIPOLOGIAS;
    }

    /**
     * Obtiene las líneas de aluminio activas para la empresa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLineasAluminio(int $empresaId): array
    {
        $stmt = $this->pdo->prepare("SELECT `id`, `codigo`, `nombre`, `orden`, `activo`
                                     FROM `cotizador_tarifas`
                                     WHERE `empresa_id` = ? AND `categoria` = 'aluminio'
                                     ORDER BY `orden` ASC, `id` ASC");
        $stmt->execute([$empresaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [
                ['codigo' => 'herrero', 'nombre' => 'Línea Herrero', 'orden' => 1, 'activo' => 1],
                ['codigo' => 'modena',  'nombre' => 'Línea Módena',  'orden' => 2, 'activo' => 1],
                ['codigo' => 'a30',     'nombre' => 'Línea A30',     'orden' => 3, 'activo' => 1],
            ];
        }

        return $rows;
    }

    /**
     * Obtiene la matriz completa de coeficientes por tipología y línea para la empresa.
     * Indexada como $matriz[tipologia_codigo][linea_codigo].
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public function getMatrizCoeficientes(int $empresaId): array
    {
        $this->asegurarEstructuraEmpresa($empresaId);

        $stmt = $this->pdo->prepare("SELECT `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`
                                     FROM `cotizador_coeficientes_tipologia`
                                     WHERE `empresa_id` = ?");
        $stmt->execute([$empresaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $matriz = [];
        foreach ($rows as $r) {
            $tip = strtolower((string)$r['tipologia_codigo']);
            $lin = strtolower((string)$r['linea_codigo']);

            $cB = $r['coeficiente_base'] !== null ? (float)$r['coeficiente_base'] : null;
            $cA = $r['coeficiente_altura'] !== null ? (float)$r['coeficiente_altura'] : null;
            $activo = (int)$r['activo'] === 1;

            $estado = 'pendiente';
            if (!$activo) {
                $estado = 'desactivada';
            } elseif ($cB !== null && $cA !== null && $cB > 0.0 && $cA > 0.0) {
                $estado = 'valida';
            } elseif ($cB !== null || $cA !== null) {
                $estado = 'incompleta';
            }

            $matriz[$tip][$lin] = [
                'tipologia_codigo'   => $tip,
                'linea_codigo'       => $lin,
                'coeficiente_base'   => $cB,
                'coeficiente_altura' => $cA,
                'coef_b'             => $cB,
                'coef_a'             => $cA,
                'activo'             => $activo ? 1 : 0,
                'estado'             => $estado,
            ];
        }

        return $matriz;
    }

    /**
     * Obtiene los coeficientes de una tipología específica para todas sus líneas.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getCoeficientesTipologia(string $tipologiaCodigo, int $empresaId): array
    {
        $tipologiaCodigo = strtolower(trim($tipologiaCodigo));
        $matriz = $this->getMatrizCoeficientes($empresaId);
        return $matriz[$tipologiaCodigo] ?? [];
    }

    /**
     * Obtiene los coeficientes de un par específico tipología + línea.
     */
    public function obtenerCoeficientes(string $tipologiaCodigo, string $lineaCodigo, int $empresaId): ?array
    {
        $tipologiaCodigo = strtolower(trim($tipologiaCodigo));
        $lineaCodigo = strtolower(trim($lineaCodigo));

        $stmt = $this->pdo->prepare("SELECT `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`
                                     FROM `cotizador_coeficientes_tipologia`
                                     WHERE `empresa_id` = ? AND `tipologia_codigo` = ? AND `linea_codigo` = ?");
        $stmt->execute([$empresaId, $tipologiaCodigo, $lineaCodigo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $cB = $row['coeficiente_base'] !== null ? (float)$row['coeficiente_base'] : null;
        $cA = $row['coeficiente_altura'] !== null ? (float)$row['coeficiente_altura'] : null;
        $activo = (int)$row['activo'] === 1;

        $estado = 'pendiente';
        if (!$activo) {
            $estado = 'desactivada';
        } elseif ($cB !== null && $cA !== null && $cB > 0.0 && $cA > 0.0) {
            $estado = 'valida';
        } elseif ($cB !== null || $cA !== null) {
            $estado = 'incompleta';
        }

        return [
            'tipologia_codigo'   => $tipologiaCodigo,
            'linea_codigo'       => $lineaCodigo,
            'coeficiente_base'   => $cB,
            'coeficiente_altura' => $cA,
            'coef_b'             => $cB,
            'coef_a'             => $cA,
            'activo'             => $activo ? 1 : 0,
            'estado'             => $estado,
        ];
    }

    /**
     * Guarda transaccionalmente los coeficientes de las líneas de una tipología.
     *
     * @param string $tipologiaCodigo
     * @param array<string, array{coeficiente_base: mixed, coeficiente_altura: mixed, activo?: mixed}> $lineasData
     * @param int $empresaId
     * @return array{success: bool, message: string, errors?: array<string>}
     */
    public function guardarCoeficientesTipologia(string $tipologiaCodigo, array $lineasData, int $empresaId): array
    {
        $tipologiaCodigo = strtolower(trim($tipologiaCodigo));

        if (!isset(self::CATALOGO_TIPOLOGIAS[$tipologiaCodigo])) {
            return [
                'success' => false,
                'message' => "La tipología '{$tipologiaCodigo}' no pertenece al catálogo oficial.",
            ];
        }

        $errors = [];
        $datosValidados = [];

        foreach ($lineasData as $lineaCod => $vals) {
            $lineaCod = strtolower(trim((string)$lineaCod));

            $valB = $vals['coeficiente_base'] ?? ($vals['coef_b'] ?? null);
            $valA = $vals['coeficiente_altura'] ?? ($vals['coef_a'] ?? null);
            $activo = isset($vals['activo']) ? (int)(bool)$vals['activo'] : 1;

            $parsedB = $this->parsearCoeficiente($valB);
            $parsedA = $this->parsearCoeficiente($valA);

            if ($parsedB !== null && ($parsedB < 0 || !is_finite($parsedB))) {
                $errors[] = "El coeficiente Base de la línea '{$lineaCod}' debe ser un número positivo.";
            }

            if ($parsedA !== null && ($parsedA < 0 || !is_finite($parsedA))) {
                $errors[] = "El coeficiente Altura de la línea '{$lineaCod}' debe ser un número positivo.";
            }

            $datosValidados[$lineaCod] = [
                'coef_b' => $parsedB !== null ? round($parsedB, 4) : null,
                'coef_a' => $parsedA !== null ? round($parsedA, 4) : null,
                'activo' => $activo,
            ];
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Se encontraron errores de validación en los coeficientes.',
                'errors'  => $errors,
            ];
        }

        try {
            $this->pdo->beginTransaction();

            $stmtUpsert = $this->pdo->prepare("INSERT INTO `cotizador_coeficientes_tipologia` (
                `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`
            ) VALUES (
                :empresa_id, :tipologia_codigo, :linea_codigo, :coef_base, :coef_altura, :activo
            ) ON DUPLICATE KEY UPDATE
                `coeficiente_base` = VALUES(`coeficiente_base`),
                `coeficiente_altura` = VALUES(`coeficiente_altura`),
                `activo` = VALUES(`activo`),
                `updated_at` = CURRENT_TIMESTAMP");

            foreach ($datosValidados as $lineaCod => $d) {
                $stmtUpsert->execute([
                    ':empresa_id'        => $empresaId,
                    ':tipologia_codigo'  => $tipologiaCodigo,
                    ':linea_codigo'      => $lineaCod,
                    ':coef_base'         => $d['coef_b'],
                    ':coef_altura'       => $d['coef_a'],
                    ':activo'            => $d['activo'],
                ]);
            }

            $this->pdo->commit();

            $nombreTip = self::CATALOGO_TIPOLOGIAS[$tipologiaCodigo]['nombre'] ?? $tipologiaCodigo;
            return [
                'success' => true,
                'message' => "Coeficientes de la tipología '{$nombreTip}' guardados exitosamente.",
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'success' => false,
                'message' => 'Error al guardar los coeficientes en la base de datos: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Asegura que existan las 33 filas (11 tipologías × líneas activas) en la base de datos
     * para la empresa indicada, sembrando registros pendientes sin alterar valores existentes.
     */
    public function asegurarEstructuraEmpresa(int $empresaId): void
    {
        $lineas = $this->getLineasAluminio($empresaId);
        $tipologias = array_keys(self::CATALOGO_TIPOLOGIAS);

        $stmtCheck = $this->pdo->prepare("SELECT 1 FROM `cotizador_coeficientes_tipologia`
                                          WHERE `empresa_id` = ? AND `tipologia_codigo` = ? AND `linea_codigo` = ?");

        $stmtInsert = $this->pdo->prepare("INSERT INTO `cotizador_coeficientes_tipologia` (
            `empresa_id`, `tipologia_codigo`, `linea_codigo`, `coeficiente_base`, `coeficiente_altura`, `activo`
        ) VALUES (?, ?, ?, NULL, NULL, 1)");

        foreach ($tipologias as $tipCod) {
            foreach ($lineas as $lin) {
                $linCod = strtolower((string)$lin['codigo']);
                $stmtCheck->execute([$empresaId, $tipCod, $linCod]);
                if (!$stmtCheck->fetchColumn()) {
                    $stmtInsert->execute([$empresaId, $tipCod, $linCod]);
                }
            }
        }
    }

    /**
     * Sanitiza y castea un coeficiente numérico, permitiendo null para estados pendientes.
     */
    private function parsearCoeficiente(mixed $val): ?float
    {
        if ($val === null || $val === '') {
            return null;
        }

        if (is_numeric($val)) {
            $floatVal = (float)$val;
            return $floatVal > 0.0 ? $floatVal : null;
        }

        if (is_string($val)) {
            $clean = str_replace([' ', '$'], '', $val);
            $clean = str_replace(',', '.', $clean);
            if (is_numeric($clean)) {
                $floatVal = (float)$clean;
                return $floatVal > 0.0 ? $floatVal : null;
            }
        }

        return null;
    }
}

