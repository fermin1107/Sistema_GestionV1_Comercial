<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;

/**
 * ClienteImporter
 *
 * Importa los clientes desde `storage/clientes/*.json` hacia la tabla `clientes`.
 * Preserva trazabilidad legacy ('json', legacy_id) y normaliza documentos respetando
 * la restricción documental de integridad (todos nulos o todos completos).
 */
class ClienteImporter
{
    private PDO $pdo;
    private string $storageDir;

    public function __construct(PDO $pdo, ?string $storageDir = null)
    {
        $this->pdo = $pdo;
        $this->storageDir = $storageDir ?? (dirname(__DIR__, 2) . '/storage/clientes');
    }

    /**
     * @return array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     */
    public function import(): array
    {
        $files = glob($this->storageDir . '/*.json');
        if ($files === false) {
            throw new RuntimeException("Error al escanear directorio de clientes: {$this->storageDir}");
        }

        $stats = [
            'fuente' => count($files),
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Sanitización de documento_normalizado (extracción exclusiva de dígitos numéricos)',
                'Preservación íntegra de documento_numero original (con guiones)',
                'Alineación con CHECK chk_clientes_documento_completo (cuarteto nulo o completo)',
                'Conversión de timestamps ISO 8601 a TIMESTAMP MySQL'
            ],
        ];

        $stmtCheck = $this->pdo->prepare("SELECT id FROM `clientes` WHERE `legacy_source` = 'json' AND `legacy_id` = :legacy_id LIMIT 1");

        $sqlInsert = "INSERT INTO `clientes` (
            `legacy_source`,
            `legacy_id`,
            `nombre_razon_social`,
            `nombre_fantasia`,
            `documento_pais_codigo`,
            `documento_tipo`,
            `documento_numero`,
            `documento_normalizado`,
            `condicion_fiscal`,
            `contacto`,
            `telefono`,
            `email`,
            `direccion`,
            `localidad`,
            `provincia`,
            `codigo_postal`,
            `pais_codigo`,
            `observaciones`,
            `activo`,
            `created_at`,
            `updated_at`
        ) VALUES (
            'json',
            :legacy_id,
            :nombre_razon_social,
            :nombre_fantasia,
            :documento_pais_codigo,
            :documento_tipo,
            :documento_numero,
            :documento_normalizado,
            :condicion_fiscal,
            :contacto,
            :telefono,
            :email,
            :direccion,
            :localidad,
            :provincia,
            :codigo_postal,
            :pais_codigo,
            :observaciones,
            :activo,
            :created_at,
            :updated_at
        )";
        $stmtInsert = $this->pdo->prepare($sqlInsert);

        $sqlUpdate = "UPDATE `clientes` SET
            `nombre_razon_social` = :nombre_razon_social,
            `nombre_fantasia` = :nombre_fantasia,
            `documento_pais_codigo` = :documento_pais_codigo,
            `documento_tipo` = :documento_tipo,
            `documento_numero` = :documento_numero,
            `documento_normalizado` = :documento_normalizado,
            `condicion_fiscal` = :condicion_fiscal,
            `contacto` = :contacto,
            `telefono` = :telefono,
            `email` = :email,
            `direccion` = :direccion,
            `localidad` = :localidad,
            `provincia` = :provincia,
            `codigo_postal` = :codigo_postal,
            `pais_codigo` = :pais_codigo,
            `observaciones` = :observaciones,
            `activo` = :activo,
            `updated_at` = :updated_at
        WHERE `id` = :id";
        $stmtUpdate = $this->pdo->prepare($sqlUpdate);

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                $stats['rechazados']++;
                continue;
            }

            $cli = json_decode($content, true);
            if (!is_array($cli) || empty($cli['id']) || empty($cli['nombre_razon_social'])) {
                $stats['rechazados']++;
                continue;
            }

            $legacyId = (string)$cli['id'];
            $nombreRazonSocial = trim((string)$cli['nombre_razon_social']);
            $nombreFantasia = !empty($cli['nombre_fantasia']) ? trim((string)$cli['nombre_fantasia']) : null;

            // Procesamiento de documento fiscal / tributario
            $rawDoc = !empty($cli['cuit_dni']) ? trim((string)$cli['cuit_dni']) : null;
            $docPais = null;
            $docTipo = null;
            $docNum = null;
            $docNorm = null;

            if ($rawDoc !== null && $rawDoc !== '') {
                $digits = preg_replace('/\D/', '', $rawDoc);
                if ($digits !== '') {
                    $docPais = 'AR';
                    $docTipo = strlen($digits) > 8 ? 'CUIT' : 'DNI';
                    $docNum = $rawDoc;
                    $docNorm = $digits;
                }
            }

            $condicionFiscal = !empty($cli['condicion_fiscal']) ? trim((string)$cli['condicion_fiscal'])
                : (!empty($cli['condicion_iva']) ? trim((string)$cli['condicion_iva']) : null);
            $contacto = !empty($cli['contacto']) ? trim((string)$cli['contacto']) : null;
            $telefono = !empty($cli['telefono']) ? trim((string)$cli['telefono']) : null;
            $email = !empty($cli['email']) ? trim((string)$cli['email']) : null;
            $direccion = !empty($cli['direccion']) ? trim((string)$cli['direccion']) : null;
            $localidad = !empty($cli['localidad']) ? trim((string)$cli['localidad']) : null;
            $provincia = !empty($cli['provincia']) ? trim((string)$cli['provincia']) : null;
            $codigoPostal = !empty($cli['codigo_postal']) ? trim((string)$cli['codigo_postal']) : null;
            $paisCodigo = !empty($cli['pais_codigo']) ? trim((string)$cli['pais_codigo']) : ($docPais ?? null);
            $observaciones = !empty($cli['observaciones']) ? trim((string)$cli['observaciones']) : null;
            $activo = (isset($cli['activo']) && ($cli['activo'] === 0 || $cli['activo'] === false || $cli['activo'] === '0')) ? 0 : 1;

            $createdAt = !empty($cli['creado_en']) ? date('Y-m-d H:i:s', strtotime((string)$cli['creado_en'])) : date('Y-m-d H:i:s');
            $updatedAt = !empty($cli['actualizado_en']) ? date('Y-m-d H:i:s', strtotime((string)$cli['actualizado_en'])) : date('Y-m-d H:i:s');

            $stmtCheck->execute(['legacy_id' => $legacyId]);
            $existingId = $stmtCheck->fetchColumn();

            if ($existingId !== false) {
                $stmtUpdate->execute([
                    'id' => (int)$existingId,
                    'nombre_razon_social' => $nombreRazonSocial,
                    'nombre_fantasia' => $nombreFantasia,
                    'documento_pais_codigo' => $docPais,
                    'documento_tipo' => $docTipo,
                    'documento_numero' => $docNum,
                    'documento_normalizado' => $docNorm,
                    'condicion_fiscal' => $condicionFiscal,
                    'contacto' => $contacto,
                    'telefono' => $telefono,
                    'email' => $email,
                    'direccion' => $direccion,
                    'localidad' => $localidad,
                    'provincia' => $provincia,
                    'codigo_postal' => $codigoPostal,
                    'pais_codigo' => $paisCodigo,
                    'observaciones' => $observaciones,
                    'activo' => $activo,
                    'updated_at' => $updatedAt,
                ]);
                $stats['coincidencias']++;
            } else {
                $stmtInsert->execute([
                    'legacy_id' => $legacyId,
                    'nombre_razon_social' => $nombreRazonSocial,
                    'nombre_fantasia' => $nombreFantasia,
                    'documento_pais_codigo' => $docPais,
                    'documento_tipo' => $docTipo,
                    'documento_numero' => $docNum,
                    'documento_normalizado' => $docNorm,
                    'condicion_fiscal' => $condicionFiscal,
                    'contacto' => $contacto,
                    'telefono' => $telefono,
                    'email' => $email,
                    'direccion' => $direccion,
                    'localidad' => $localidad,
                    'provincia' => $provincia,
                    'codigo_postal' => $codigoPostal,
                    'pais_codigo' => $paisCodigo,
                    'observaciones' => $observaciones,
                    'activo' => $activo,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ]);
                $stats['importados']++;
            }
        }

        return $stats;
    }
}
