<?php

declare(strict_types=1);

namespace App\Modules\Cotizador\Services;

use App\Core\Database\Connection;
use PDO;
use RuntimeException;

/**
 * CotizadorTarifasService
 *
 * Servicio de dominio para consulta, validación y persistencia de tarifas del Cotizador.
 * Completamente aislado de la tabla articulos y de Lista de Precios.
 */
class CotizadorTarifasService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    /**
     * Parsea los usos comerciales autorizados para una variante de vidrio.
     * Si no tiene configuración previa (NULL o clave ausente), devuelve por compatibilidad ambos usos.
     *
     * @param mixed $parametros JSON string, array decodificado o null
     * @return array<int, string> Lista de usos ('ventana', 'individual')
     */
    public static function parseUsosVidrio(mixed $parametros): array
    {
        if (empty($parametros)) {
            return ['ventana', 'individual'];
        }

        $decoded = is_array($parametros) ? $parametros : json_decode((string)$parametros, true);
        if (!is_array($decoded) || !isset($decoded['usos']) || !is_array($decoded['usos'])) {
            return ['ventana', 'individual'];
        }

        return $decoded['usos'];
    }

    /**
     * Comprueba si una variante de vidrio está habilitada para un uso comercial determinado.
     *
     * @param mixed $parametros
     * @param string $uso 'ventana' o 'individual'/'directa'
     * @return bool
     */
    public static function tieneUso(mixed $parametros, string $uso): bool
    {
        $usos = self::parseUsosVidrio($parametros);
        $uso = strtolower(trim($uso));

        if ($uso === 'individual' || $uso === 'directa' || $uso === 'vidrio') {
            return in_array('individual', $usos, true) || in_array('directa', $usos, true) || in_array('vidrio', $usos, true);
        }

        if ($uso === 'ventana' || $uso === 'ventanas') {
            return in_array('ventana', $usos, true) || in_array('ventanas', $usos, true);
        }

        return in_array($uso, $usos, true);
    }

    /**
     * Obtiene la configuración comercial general de aluminio (precio base, índice y precio final).
     *
     * @return array{precio_base: float, indice_aumento: float, precio_final: float}
     */
    public function getConfigAluminio(int $empresaId = 1): array
    {
        $stmt = $this->pdo->prepare("SELECT `clave`, `valor` FROM `cotizador_config` WHERE `empresa_id` = ?");
        $stmt->execute([$empresaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $precioBase = isset($rows['aluminio_precio_base']) ? (float)$rows['aluminio_precio_base'] : 0.0;
        $indiceAumento = isset($rows['aluminio_indice_aumento']) ? (float)$rows['aluminio_indice_aumento'] : 0.0;
        $precioFinal = round($precioBase * (1.0 + ($indiceAumento / 100.0)), 2);

        return [
            'precio_base'    => $precioBase,
            'indice_aumento' => $indiceAumento,
            'precio_final'   => $precioFinal,
        ];
    }

    /**
     * Guarda o actualiza un valor de configuración del Cotizador.
     */
    public function guardarConfigClave(string $clave, string $valor, int $empresaId = 1): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO `cotizador_config` (`empresa_id`, `clave`, `valor`) 
            VALUES (:empresa_id, :clave, :valor) 
            ON DUPLICATE KEY UPDATE `valor` = :valor_up");
        $stmt->execute([
            ':empresa_id' => $empresaId,
            ':clave'      => $clave,
            ':valor'      => $valor,
            ':valor_up'   => $valor,
        ]);
    }

    /**
     * Obtiene todas las tarifas agrupadas por categoría.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function getTarifasAgrupadas(int $empresaId = 1, bool $soloActivos = false): array
    {
        $sql = "SELECT * FROM `cotizador_tarifas` WHERE `empresa_id` = ?";
        if ($soloActivos) {
            $sql .= " AND `activo` = 1";
        }
        $sql .= " ORDER BY `orden` ASC, `id` ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$empresaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $agrupadas = [
            'aluminio'   => [],
            'vidrio'     => [],
            'espejo'     => [],
            'mosquitero' => [],
            'mampara'    => [],
            'servicio'   => [],
        ];

        foreach ($rows as $r) {
            $cat = (string)$r['categoria'];
            if (isset($agrupadas[$cat])) {
                $r['en_uso'] = $this->estaTarifaEnUso((int)$r['id'], $empresaId, (string)$r['codigo'], (string)$r['nombre']);
                $agrupadas[$cat][] = $r;
            }
        }

        return $agrupadas;
    }

    /**
     * Verifica si una tarifa o producto ya fue utilizado en alguna cotización histórica.
     */
    public function estaTarifaEnUso(int $id, int $empresaId = 1, ?string $codigo = null, ?string $nombre = null): bool
    {
        if ($codigo === null || $nombre === null) {
            $stmt = $this->pdo->prepare("SELECT `codigo`, `nombre` FROM `cotizador_tarifas` WHERE `id` = ? AND `empresa_id` = ?");
            $stmt->execute([$id, $empresaId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return false;
            }
            $codigo = (string)$row['codigo'];
            $nombre = (string)$row['nombre'];
        }

        $sql = "SELECT COUNT(*) FROM `cotizacion_items` ci 
                INNER JOIN `cotizaciones` c ON c.`id` = ci.`cotizacion_id` 
                WHERE c.`empresa_id` = :empresa_id 
                  AND (
                      ci.`parametros_calculo_json` LIKE :pattern1 
                      OR ci.`descripcion` LIKE :pattern2
                  )";
        $stmtCheck = $this->pdo->prepare($sql);
        $stmtCheck->execute([
            ':empresa_id' => $empresaId,
            ':pattern1'   => '%"' . $codigo . '"%',
            ':pattern2'   => '%' . $nombre . '%',
        ]);

        return ((int)$stmtCheck->fetchColumn()) > 0;
    }

    /**
     * Crea un nuevo registro de producto o tarifa en el catálogo del Cotizador.
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string, id?: int, tarifa?: array<string, mixed>}
     */
    public function crearTarifa(array $data, int $empresaId = 1): array
    {
        $categoria = strtolower(trim((string)($data['categoria'] ?? '')));
        $validCats = ['aluminio', 'vidrio', 'espejo', 'mosquitero', 'mampara', 'servicio'];
        if (!in_array($categoria, $validCats, true)) {
            return ['success' => false, 'message' => "Categoría '{$categoria}' no válida."];
        }

        $nombre = trim((string)($data['nombre'] ?? ''));
        if ($nombre === '') {
            return ['success' => false, 'message' => 'El nombre del producto o tarifa es obligatorio.'];
        }

        // Generar o sanitizar código único por empresa
        $rawCodigo = trim((string)($data['codigo'] ?? ''));
        if ($rawCodigo === '') {
            $rawCodigo = $nombre;
        }
        $codigoBase = preg_replace('/[^a-z0-9_]+/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $rawCodigo) ?: $rawCodigo));
        $codigoBase = trim((string)$codigoBase, '_');
        if ($codigoBase === '') {
            $codigoBase = $categoria . '_' . time();
        }

        $codigo = $codigoBase;
        $counter = 1;
        while ($this->existeCodigo($codigo, $empresaId)) {
            $codigo = $codigoBase . '_' . $counter;
            $counter++;
        }

        // Parsear precio unitario
        $precioUnitario = $this->parsearMonto($data['precio_unitario'] ?? '0');
        if ($precioUnitario < 0.0) {
            return ['success' => false, 'message' => 'El precio no puede ser negativo.'];
        }

        // Unidad de medida según categoría por defecto o especificada
        $unidad = trim((string)($data['unidad_medida'] ?? ''));
        if ($unidad === '') {
            $unidad = match ($categoria) {
                'aluminio'   => 'kg',
                'vidrio'     => 'm2',
                'espejo'     => 'm2',
                'mosquitero' => 'ml',
                'mampara'    => 'u',
                'servicio'   => 'servicio',
                default      => 'u',
            };
        }

        $descripcion = !empty($data['descripcion']) ? trim((string)$data['descripcion']) : null;

        // Si es categoría aluminio, el precio NO puede ser independiente: se fija al precio_final de cotizador_config
        if ($categoria === 'aluminio') {
            $configAlum = $this->getConfigAluminio($empresaId);
            $precioUnitario = (float)$configAlum['precio_final'];
        }

        // Coeficientes opcionales
        $coefB = isset($data['coeficiente_b']) && $data['coeficiente_b'] !== '' ? (float)str_replace(',', '.', (string)$data['coeficiente_b']) : null;
        $coefA = isset($data['coeficiente_a']) && $data['coeficiente_a'] !== '' ? (float)str_replace(',', '.', (string)$data['coeficiente_a']) : null;

        // Parámetros JSON adicionales (ej: imagen_tipologia para mamparas, subtipo para mosquiteros, etc.)
        $paramsArray = [];
        if (!empty($data['imagen_tipologia'])) {
            $paramsArray['imagen_tipologia'] = trim((string)$data['imagen_tipologia']);
        }
        if (!empty($data['espesor_mm'])) {
            $paramsArray['espesor_mm'] = trim((string)$data['espesor_mm']);
        }
        if (!empty($data['composicion'])) {
            $paramsArray['composicion'] = trim((string)$data['composicion']);
        }
        if (!empty($data['subtipo'])) {
            $paramsArray['subtipo'] = trim((string)$data['subtipo']);
        }

        // Usos comerciales para variantes de vidrio
        if ($categoria === 'vidrio') {
            $usos = [];
            if (!empty($data['uso_ventana'])) {
                $usos[] = 'ventana';
            }
            if (!empty($data['uso_individual']) || !empty($data['uso_directa'])) {
                $usos[] = 'individual';
            }

            if (!empty($data['has_usos']) && empty($usos)) {
                return [
                    'success' => false,
                    'message' => 'Debe seleccionar al menos un uso comercial para la variante de vidrio (Ventanas o Venta directa).',
                ];
            }

            if (empty($usos)) {
                $usos = ['ventana', 'individual'];
            }
            $paramsArray['usos'] = $usos;
        }

        $parametrosJson = !empty($paramsArray) ? json_encode($paramsArray, JSON_UNESCAPED_UNICODE) : null;

        // Calcular orden correlativo
        $stmtOrd = $this->pdo->prepare("SELECT COALESCE(MAX(`orden`), 0) + 10 FROM `cotizador_tarifas` WHERE `empresa_id` = ? AND `categoria` = ?");
        $stmtOrd->execute([$empresaId, $categoria]);
        $orden = (int)$stmtOrd->fetchColumn();

        $stmtIns = $this->pdo->prepare("INSERT INTO `cotizador_tarifas` 
            (`empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `parametros_json`, `activo`, `orden`) 
            VALUES (:empresa_id, :categoria, :codigo, :nombre, :descripcion, :precio, :coef_b, :coef_a, :unidad, :params, 1, :orden)");

        $stmtIns->execute([
            ':empresa_id'   => $empresaId,
            ':categoria'    => $categoria,
            ':codigo'       => $codigo,
            ':nombre'       => $nombre,
            ':descripcion'  => $descripcion,
            ':precio'       => $precioUnitario,
            ':coef_b'       => $coefB,
            ':coef_a'       => $coefA,
            ':unidad'       => $unidad,
            ':params'       => $parametrosJson,
            ':orden'        => $orden,
        ]);

        $newId = (int)$this->pdo->lastInsertId();

        return [
            'success' => true,
            'message' => "Producto / Tarifa '{$nombre}' agregado exitosamente al Cotizador.",
            'id'      => $newId,
        ];
    }

    /**
     * Actualiza una tarifa individual y sus parámetros.
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function actualizarTarifaIndividual(int $id, array $data, int $empresaId = 1): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `cotizador_tarifas` WHERE `id` = ? AND `empresa_id` = ?");
        $stmt->execute([$id, $empresaId]);
        $tarifa = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tarifa) {
            return ['success' => false, 'message' => "La tarifa solicitada no existe."];
        }

        $nombre = isset($data['nombre']) ? trim((string)$data['nombre']) : (string)$tarifa['nombre'];
        if ($nombre === '') {
            return ['success' => false, 'message' => 'El nombre no puede estar vacío.'];
        }

        $descripcion = isset($data['descripcion']) ? trim((string)$data['descripcion']) : $tarifa['descripcion'];

        $precioUnitario = isset($data['precio_unitario']) ? $this->parsearMonto($data['precio_unitario']) : (float)$tarifa['precio_unitario'];
        if ($precioUnitario < 0.0) {
            return ['success' => false, 'message' => 'El precio no puede ser negativo.'];
        }

        // Si es categoría aluminio, blindar para que NUNCA se fije un precio independiente
        if ((string)$tarifa['categoria'] === 'aluminio') {
            $configAlum = $this->getConfigAluminio($empresaId);
            $precioUnitario = (float)$configAlum['precio_final'];
        }

        $unidad = isset($data['unidad_medida']) && trim((string)$data['unidad_medida']) !== '' 
            ? trim((string)$data['unidad_medida']) 
            : (string)$tarifa['unidad_medida'];

        $activo = isset($data['activo']) ? (!empty($data['activo']) ? 1 : 0) : (int)$tarifa['activo'];

        // Coeficientes B y A
        $coefB = $tarifa['coeficiente_b'];
        if (array_key_exists('coeficiente_b', $data)) {
            $coefB = trim((string)$data['coeficiente_b']) !== '' ? (float)str_replace(',', '.', (string)$data['coeficiente_b']) : null;
        }

        $coefA = $tarifa['coeficiente_a'];
        if (array_key_exists('coeficiente_a', $data)) {
            $coefA = trim((string)$data['coeficiente_a']) !== '' ? (float)str_replace(',', '.', (string)$data['coeficiente_a']) : null;
        }

        // Parámetros JSON
        $paramsArray = [];
        if (!empty($tarifa['parametros_json'])) {
            $decoded = json_decode((string)$tarifa['parametros_json'], true);
            if (is_array($decoded)) {
                $paramsArray = $decoded;
            }
        }

        if (array_key_exists('imagen_tipologia', $data)) {
            $paramsArray['imagen_tipologia'] = trim((string)$data['imagen_tipologia']);
        }
        if (array_key_exists('espesor_mm', $data)) {
            $paramsArray['espesor_mm'] = trim((string)$data['espesor_mm']);
        }
        if (array_key_exists('composicion', $data)) {
            $paramsArray['composicion'] = trim((string)$data['composicion']);
        }
        if (array_key_exists('subtipo', $data)) {
            $paramsArray['subtipo'] = trim((string)$data['subtipo']);
        }

        // Usos comerciales para variantes de vidrio
        if ((string)$tarifa['categoria'] === 'vidrio') {
            if (!empty($data['has_usos']) || array_key_exists('uso_ventana', $data) || array_key_exists('uso_individual', $data) || array_key_exists('uso_directa', $data)) {
                $usos = [];
                if (!empty($data['uso_ventana'])) {
                    $usos[] = 'ventana';
                }
                if (!empty($data['uso_individual']) || !empty($data['uso_directa'])) {
                    $usos[] = 'individual';
                }

                if ($activo === 1 && empty($usos)) {
                    return [
                        'success' => false,
                        'message' => 'Una variante de vidrio activa debe tener al menos un uso comercial habilitado (Ventanas o Venta directa).',
                    ];
                }

                $paramsArray['usos'] = $usos;
            }
        }

        $parametrosJson = !empty($paramsArray) ? json_encode($paramsArray, JSON_UNESCAPED_UNICODE) : null;

        $stmtUp = $this->pdo->prepare("UPDATE `cotizador_tarifas` SET 
            `nombre` = :nombre,
            `descripcion` = :descripcion,
            `precio_unitario` = :precio,
            `unidad_medida` = :unidad,
            `coeficiente_b` = :coef_b,
            `coeficiente_a` = :coef_a,
            `parametros_json` = :params,
            `activo` = :activo
            WHERE `id` = :id AND `empresa_id` = :empresa_id");

        $stmtUp->execute([
            ':nombre'       => $nombre,
            ':descripcion'  => $descripcion,
            ':precio'       => $precioUnitario,
            ':unidad'       => $unidad,
            ':coef_b'       => $coefB,
            ':coef_a'       => $coefA,
            ':params'       => $parametrosJson,
            ':activo'       => $activo,
            ':id'           => $id,
            ':empresa_id'   => $empresaId,
        ]);

        return [
            'success' => true,
            'message' => "Tarifa '{$nombre}' actualizada exitosamente.",
        ];
    }

    /**
     * Elimina un producto/tarifa si nunca fue utilizado, o lo desactiva automáticamente
     * si ya posee cotizaciones históricas para garantizar la inmutabilidad de los datos.
     *
     * @return array{success: bool, deleted: bool, deactivated: bool, message: string}
     */
    public function eliminarOToggleTarifa(int $id, int $empresaId = 1): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `cotizador_tarifas` WHERE `id` = ? AND `empresa_id` = ?");
        $stmt->execute([$id, $empresaId]);
        $tarifa = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tarifa) {
            return [
                'success'     => false,
                'deleted'     => false,
                'deactivated' => false,
                'message'     => 'La tarifa no existe o no pertenece a la empresa actual.',
            ];
        }

        $enUso = $this->estaTarifaEnUso($id, $empresaId, (string)$tarifa['codigo'], (string)$tarifa['nombre']);

        if ($enUso) {
            // No se elimina: se desactiva para preservar la inmutabilidad histórica
            $stmtDesact = $this->pdo->prepare("UPDATE `cotizador_tarifas` SET `activo` = 0 WHERE `id` = ? AND `empresa_id` = ?");
            $stmtDesact->execute([$id, $empresaId]);

            return [
                'success'     => true,
                'deleted'     => false,
                'deactivated' => true,
                'message'     => "El producto '{$tarifa['nombre']}' ya fue utilizado en cotizaciones previas. Ha sido desactivado automáticamente para que no aparezca en nuevas cotizaciones, conservando intacto su historial.",
            ];
        }

        // Nunca fue utilizado: se elimina de forma limpia
        $stmtDel = $this->pdo->prepare("DELETE FROM `cotizador_tarifas` WHERE `id` = ? AND `empresa_id` = ?");
        $stmtDel->execute([$id, $empresaId]);

        return [
            'success'     => true,
            'deleted'     => true,
            'deactivated' => false,
            'message'     => "El producto '{$tarifa['nombre']}' no registra cotizaciones asociadas y fue eliminado definitivamente.",
        ];
    }

    /**
     * Alterna el estado activo / inactivo de una tarifa.
     *
     * @return array{success: bool, activo: int, message: string}
     */
    public function toggleActivo(int $id, int $empresaId = 1): array
    {
        $stmt = $this->pdo->prepare("SELECT `activo`, `nombre` FROM `cotizador_tarifas` WHERE `id` = ? AND `empresa_id` = ?");
        $stmt->execute([$id, $empresaId]);
        $tarifa = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tarifa) {
            return ['success' => false, 'activo' => 0, 'message' => 'Tarifa no encontrada.'];
        }

        $nuevoActivo = ((int)$tarifa['activo'] === 1) ? 0 : 1;
        $stmtUp = $this->pdo->prepare("UPDATE `cotizador_tarifas` SET `activo` = ? WHERE `id` = ? AND `empresa_id` = ?");
        $stmtUp->execute([$nuevoActivo, $id, $empresaId]);

        $estadoStr = $nuevoActivo === 1 ? 'activada' : 'desactivada';

        return [
            'success' => true,
            'activo'  => $nuevoActivo,
            'message' => "La tarifa '{$tarifa['nombre']}' fue {$estadoStr} correctamente.",
        ];
    }

    /**
     * Comprueba si un código ya está en uso dentro de la empresa.
     */
    private function existeCodigo(string $codigo, int $empresaId): bool
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `cotizador_tarifas` WHERE `codigo` = ? AND `empresa_id` = ?");
        $stmt->execute([$codigo, $empresaId]);
        return ((int)$stmt->fetchColumn()) > 0;
    }

    /**
     * Actualiza un lote de tarifas provenientes del formulario de configuración.
     *
     * @param array<string, mixed> $postData
     * @return array{success: bool, message: string, errors: array<string>}
     */
    public function guardarTarifas(array $postData, int $empresaId = 1): array
    {
        $tarifasInput = $postData['tarifas'] ?? [];
        if (!is_array($tarifasInput)) {
            $tarifasInput = [];
        }

        $this->pdo->beginTransaction();

        try {
            $errors = [];

            // 1. GESTIÓN UNIFICADA DE ALUMINIO CON ÍNDICE DE AUMENTO
            $precioFinalAluminio = null;
            if (array_key_exists('aluminio_precio_base', $postData)) {
                $rawBase = $postData['aluminio_precio_base'] ?? '0';
                $precioBase = $this->parsearMonto($rawBase);
                if ($precioBase < 0.0) {
                    $errors[] = "El precio base del aluminio no puede ser negativo.";
                }

                $rawIndice = $postData['aluminio_indice_aumento'] ?? '0';
                $indiceAumento = (float)str_replace(',', '.', trim((string)$rawIndice));
                if ($indiceAumento < 0.0) {
                    $indiceAumento = 0.0;
                }

                $precioFinalAluminio = round($precioBase * (1.0 + ($indiceAumento / 100.0)), 2);

                // Guardar en tabla cotizador_config
                $this->guardarConfigClave('aluminio_precio_base', (string)$precioBase, $empresaId);
                $this->guardarConfigClave('aluminio_indice_aumento', (string)$indiceAumento, $empresaId);

                // Actualizar todas las líneas de aluminio con el precio_final unificado
                $stmtUpAlum = $this->pdo->prepare("UPDATE `cotizador_tarifas` SET 
                    `precio_unitario` = :precio_final,
                    `parametros_json` = :params
                    WHERE `empresa_id` = :empresa_id AND `categoria` = 'aluminio'");

                $paramsJson = json_encode([
                    'precio_base'    => $precioBase,
                    'indice_aumento' => $indiceAumento,
                    'precio_final'   => $precioFinalAluminio,
                ], JSON_UNESCAPED_UNICODE);

                $stmtUpAlum->execute([
                    ':precio_final' => $precioFinalAluminio,
                    ':params'       => $paramsJson,
                    ':empresa_id'   => $empresaId,
                ]);
            }

            // 2. ACTUALIZACIÓN INDIVIDUAL DE TARIFAS (COEFICIENTES O PRECIOS POR LÍNEA)
            $stmtUpdate = $this->pdo->prepare("UPDATE `cotizador_tarifas` SET 
                `precio_unitario` = :precio,
                `coeficiente_b` = :coef_b,
                `coeficiente_a` = :coef_a,
                `activo` = :activo,
                `descripcion` = :descripcion
                WHERE `id` = :id AND `empresa_id` = :empresa_id");

            $stmtUpdateCoefAlum = $this->pdo->prepare("UPDATE `cotizador_tarifas` SET 
                `coeficiente_b` = :coef_b,
                `coeficiente_a` = :coef_a,
                `activo` = 1
                WHERE `id` = :id AND `empresa_id` = :empresa_id AND `categoria` = 'aluminio'");

            $stmtUpdateVidrio = $this->pdo->prepare("UPDATE `cotizador_tarifas` SET 
                `precio_unitario` = :precio,
                `activo` = :activo,
                `parametros_json` = :params,
                `descripcion` = :descripcion
                WHERE `id` = :id AND `empresa_id` = :empresa_id AND `categoria` = 'vidrio'");

            // Cargar tipos de categoría de los IDs recibidos
            $stmtGetCat = $this->pdo->prepare("SELECT `id`, `categoria`, `precio_unitario`, `parametros_json`, `nombre` FROM `cotizador_tarifas` WHERE `empresa_id` = ?");
            $stmtGetCat->execute([$empresaId]);
            $catMap = [];
            foreach ($stmtGetCat->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $catMap[(int)$row['id']] = $row;
            }

            foreach ($tarifasInput as $idStr => $data) {
                $id = (int)$idStr;
                if ($id <= 0 || !isset($catMap[$id])) {
                    continue;
                }

                $categoria = (string)$catMap[$id]['categoria'];

                // Si es aluminio: los coeficientes B y A se actualizan; el precio unitario se unifica con precioFinalAluminio
                if ($categoria === 'aluminio') {
                    $coefB = null;
                    $coefA = null;
                    if (isset($data['coeficiente_b']) && trim((string)$data['coeficiente_b']) !== '') {
                        $valB = (float)str_replace(',', '.', trim((string)$data['coeficiente_b']));
                        if ($valB < 0.0) {
                            $errors[] = "El coeficiente Base (B) para la línea ID #{$id} no puede ser negativo.";
                            continue;
                        }
                        $coefB = $valB;
                    }

                    if (isset($data['coeficiente_a']) && trim((string)$data['coeficiente_a']) !== '') {
                        $valA = (float)str_replace(',', '.', trim((string)$data['coeficiente_a']));
                        if ($valA < 0.0) {
                            $errors[] = "El coeficiente Altura (A) para la línea ID #{$id} no puede ser negativo.";
                            continue;
                        }
                        $coefA = $valA;
                    }

                    $stmtUpdateCoefAlum->execute([
                        ':coef_b'     => $coefB,
                        ':coef_a'     => $coefA,
                        ':id'         => $id,
                        ':empresa_id' => $empresaId,
                    ]);
                    continue;
                }

                // Parsear precio_unitario para las demás categorías
                $rawPrecio = $data['precio_unitario'] ?? '0';
                $precio = $this->parsearMonto($rawPrecio);
                if ($precio < 0.0) {
                    $errors[] = "El precio para el ítem ID #{$id} no puede ser negativo.";
                    continue;
                }

                $activo = !empty($data['activo']) ? 1 : 0;
                $descripcion = isset($data['descripcion']) ? trim((string)$data['descripcion']) : null;

                // Si es vidrio: actualizar usos comerciales si vienen especificados
                if ($categoria === 'vidrio') {
                    $paramsVidrio = [];
                    if (!empty($catMap[$id]['parametros_json'])) {
                        $dec = json_decode((string)$catMap[$id]['parametros_json'], true);
                        if (is_array($dec)) {
                            $paramsVidrio = $dec;
                        }
                    }

                    if (!empty($data['has_usos'])) {
                        $usos = [];
                        if (!empty($data['uso_ventana'])) {
                            $usos[] = 'ventana';
                        }
                        if (!empty($data['uso_individual']) || !empty($data['uso_directa'])) {
                            $usos[] = 'individual';
                        }
                        if ($activo === 1 && empty($usos)) {
                            $nomVidrio = (string)($catMap[$id]['nombre'] ?? "#{$id}");
                            $errors[] = "La variante de vidrio '{$nomVidrio}' está activa y debe tener al menos un uso comercial habilitado (Ventanas o Venta directa).";
                            continue;
                        }
                        $paramsVidrio['usos'] = $usos;
                    }

                    $paramsJsonVidrio = !empty($paramsVidrio) ? json_encode($paramsVidrio, JSON_UNESCAPED_UNICODE) : null;

                    $stmtUpdateVidrio->execute([
                        ':precio'       => $precio,
                        ':activo'       => $activo,
                        ':descripcion'  => $descripcion,
                        ':params'       => $paramsJsonVidrio,
                        ':id'           => $id,
                        ':empresa_id'   => $empresaId,
                    ]);
                    continue;
                }

                $stmtUpdate->execute([
                    ':precio'       => $precio,
                    ':coef_b'       => null,
                    ':coef_a'       => null,
                    ':activo'       => $activo,
                    ':descripcion'  => $descripcion,
                    ':id'           => $id,
                    ':empresa_id'   => $empresaId,
                ]);
            }

            if (!empty($errors)) {
                $this->pdo->rollBack();
                return [
                    'success' => false,
                    'message' => 'Existen inconsistencias en los datos ingresados.',
                    'errors'  => $errors,
                ];
            }

            $this->pdo->commit();
            return [
                'success' => true,
                'message' => 'Tarifas del Cotizador guardadas y actualizadas exitosamente.',
                'errors'  => [],
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'success' => false,
                'message' => 'Error al persistir las tarifas en la base de datos: ' . $e->getMessage(),
                'errors'  => [$e->getMessage()],
            ];
        }
    }

    /**
     * Limpia y parsea un importe monetario argentino a float estricto.
     */
    private function parsearMonto(mixed $val): float
    {
        if (is_numeric($val)) {
            return (float)$val;
        }
        if (!is_string($val)) {
            return 0.0;
        }
        $s = trim($val);
        if ($s === '') {
            return 0.0;
        }
        $s = preg_replace('/[^\d,.-]/', '', $s);
        if ($s === '') {
            return 0.0;
        }

        if (str_contains($s, '.') && str_contains($s, ',')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        } elseif (str_contains($s, '.')) {
            if (substr_count($s, '.') > 1 || preg_match('/^\d{1,3}\.\d{3}$/', $s)) {
                $s = str_replace('.', '', $s);
            }
        }

        return is_numeric($s) ? (float)$s : 0.0;
    }
}

