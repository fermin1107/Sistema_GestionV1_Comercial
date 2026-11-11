<?php

declare(strict_types=1);

namespace App\Modules\Clientes\Repositories;

use App\Core\Database\Connection;
use App\Modules\Clientes\Domain\Cliente;
use PDO;
use RuntimeException;

/**
 * MySqlClienteRepository
 *
 * Implementación de persistencia basada en MySQL para el módulo Clientes.
 * Fuente de verdad runtime: tabla `clientes`.
 * 
 * Reglas de integridad:
 * - Cumple CHECK `chk_clientes_documento_completo`: los 4 campos de documento son todos NULL o todos NOT NULL.
 * - Cumple CHECK `chk_clientes_legacy_completo`: `legacy_source` y `legacy_id` son ambos NULL o ambos NOT NULL.
 * - Registros nuevos desde UI MySQL quedan con `legacy_source = NULL` y `legacy_id = NULL`.
 * - Registros importados previamente mantienen `legacy_source = 'json'` y `legacy_id = 'cli_...'`.
 */
class MySqlClienteRepository implements ClienteRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
    }

    /**
     * @return array<int, Cliente>
     */
    public function getAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM `clientes` ORDER BY `nombre_razon_social` ASC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    public function getById(string $id): ?Cliente
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return null;
        }

        if (ctype_digit($cleanId)) {
            $stmt = $this->pdo->prepare('SELECT * FROM `clientes` WHERE `id` = :id OR `legacy_id` = :legacy_id LIMIT 1');
            $stmt->execute(['id' => (int)$cleanId, 'legacy_id' => $cleanId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM `clientes` WHERE `legacy_id` = :legacy_id LIMIT 1');
            $stmt->execute(['legacy_id' => $cleanId]);
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function getByCuitDni(string $cuitDni): ?Cliente
    {
        $clean = trim($cuitDni);
        if ($clean === '') {
            return null;
        }
        $digits = (string)preg_replace('/\D/', '', $clean);
        if ($digits === '') {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM `clientes` WHERE `documento_normalizado` = :digits OR `documento_numero` = :clean LIMIT 1');
        $stmt->execute(['digits' => $digits, 'clean' => $clean]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function getByNombre(string $nombre): ?Cliente
    {
        $target = trim($nombre);
        if ($target === '') {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM `clientes` WHERE LOWER(TRIM(`nombre_razon_social`)) = LOWER(:nombre) LIMIT 1');
        $stmt->execute(['nombre' => $target]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function save(Cliente $cliente): void
    {
        $nombreRazonSocial = trim($cliente->nombreRazonSocial);
        if ($nombreRazonSocial === '') {
            throw new RuntimeException('El nombre o razón social es obligatorio.');
        }

        // Mapeo y validación estricta de documentos según CHECK `chk_clientes_documento_completo`
        $rawDoc = $cliente->cuitDni !== null ? trim($cliente->cuitDni) : '';
        $docDigits = preg_replace('/\D/', '', $rawDoc);

        $docPais = null;
        $docTipo = null;
        $docNumero = null;
        $docNormalizado = null;

        if ($docDigits !== '') {
            $docPais = 'AR';
            $docTipo = strlen($docDigits) > 8 ? 'CUIT' : 'DNI';
            $docNumero = $rawDoc;
            $docNormalizado = $docDigits;
        }

        $nombreFantasia = $this->nullIfEmpty($cliente->nombreFantasia);
        $condicionFiscal = $this->nullIfEmpty($cliente->condicionFiscal);
        $contacto = $this->nullIfEmpty($cliente->contacto);
        $telefono = $this->nullIfEmpty($cliente->telefono);
        $email = $this->nullIfEmpty($cliente->email);
        $direccion = $this->nullIfEmpty($cliente->direccion);
        $localidad = $this->nullIfEmpty($cliente->localidad);
        $provincia = $this->nullIfEmpty($cliente->provincia);
        $codigoPostal = $this->nullIfEmpty($cliente->codigoPostal);
        $paisCodigo = $this->nullIfEmpty($cliente->paisCodigo);
        $observaciones = $this->nullIfEmpty($cliente->observaciones);
        $activo = $cliente->activo ? 1 : 0;

        // Comprobar si el cliente ya existe en MySQL por PK id o por legacy_id
        $existingId = null;
        if ($cliente->id !== '' && ctype_digit($cliente->id)) {
            $checkStmt = $this->pdo->prepare('SELECT `id` FROM `clientes` WHERE `id` = :id LIMIT 1');
            $checkStmt->execute(['id' => (int)$cliente->id]);
            $existingId = $checkStmt->fetchColumn() ?: null;
        } elseif ($cliente->id !== '') {
            $checkStmt = $this->pdo->prepare('SELECT `id` FROM `clientes` WHERE `legacy_id` = :legacy_id LIMIT 1');
            $checkStmt->execute(['legacy_id' => $cliente->id]);
            $existingId = $checkStmt->fetchColumn() ?: null;
        }

        if ($existingId !== null) {
            // UPDATE: Respeta rigurosamente inmutabilidad de legacy_source y legacy_id
            $sql = 'UPDATE `clientes` SET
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
                `updated_at` = NOW()
            WHERE `id` = :id';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'id'                     => (int)$existingId,
                'nombre_razon_social'    => $nombreRazonSocial,
                'nombre_fantasia'        => $nombreFantasia,
                'documento_pais_codigo'  => $docPais,
                'documento_tipo'         => $docTipo,
                'documento_numero'       => $docNumero,
                'documento_normalizado'  => $docNormalizado,
                'condicion_fiscal'       => $condicionFiscal,
                'contacto'               => $contacto,
                'telefono'               => $telefono,
                'email'                  => $email,
                'direccion'              => $direccion,
                'localidad'              => $localidad,
                'provincia'              => $provincia,
                'codigo_postal'          => $codigoPostal,
                'pais_codigo'            => $paisCodigo,
                'observaciones'          => $observaciones,
                'activo'                 => $activo,
            ]);

            $cliente->id = (string)$existingId;
            $cliente->actualizadoEn = date('Y-m-d H:i:s');
        } else {
            // INSERT: Clientes nuevos quedan con legacy_source = NULL y legacy_id = NULL
            $sql = 'INSERT INTO `clientes` (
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
                NULL,
                NULL,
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
                NOW(),
                NOW()
            )';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'nombre_razon_social'    => $nombreRazonSocial,
                'nombre_fantasia'        => $nombreFantasia,
                'documento_pais_codigo'  => $docPais,
                'documento_tipo'         => $docTipo,
                'documento_numero'       => $docNumero,
                'documento_normalizado'  => $docNormalizado,
                'condicion_fiscal'       => $condicionFiscal,
                'contacto'               => $contacto,
                'telefono'               => $telefono,
                'email'                  => $email,
                'direccion'              => $direccion,
                'localidad'              => $localidad,
                'provincia'              => $provincia,
                'codigo_postal'          => $codigoPostal,
                'pais_codigo'            => $paisCodigo,
                'observaciones'          => $observaciones,
                'activo'                 => $activo,
            ]);

            $newId = (string)$this->pdo->lastInsertId();
            $cliente->id = $newId;
            $cliente->legacySource = null;
            $cliente->legacyId = null;
            $cliente->creadoEn = date('Y-m-d H:i:s');
            $cliente->actualizadoEn = date('Y-m-d H:i:s');
        }
    }

    /**
     * @return array<int, Cliente>
     */
    public function search(string $term, ?bool $soloActivos = null): array
    {
        $cleanTerm = trim($term);
        $termDigits = (string)preg_replace('/\D/', '', $cleanTerm);

        $conditions = [];
        $params = [];

        if ($soloActivos !== null) {
            $conditions[] = '`activo` = :activo';
            $params['activo'] = $soloActivos ? 1 : 0;
        }

        if ($cleanTerm !== '') {
            $likeTerm = '%' . $cleanTerm . '%';
            $searchConds = [
                '`nombre_razon_social` LIKE :term_nombre',
                '`contacto` LIKE :term_contacto',
                '`email` LIKE :term_email',
                '`documento_numero` LIKE :term_doc_num',
                'CAST(`id` AS CHAR) LIKE :term_id',
                '`legacy_id` LIKE :term_legacy_id',
            ];
            $params['term_nombre'] = $likeTerm;
            $params['term_contacto'] = $likeTerm;
            $params['term_email'] = $likeTerm;
            $params['term_doc_num'] = $likeTerm;
            $params['term_id'] = $likeTerm;
            $params['term_legacy_id'] = $likeTerm;

            if ($termDigits !== '') {
                $searchConds[] = '`documento_normalizado` LIKE :term_digits';
                $params['term_digits'] = '%' . $termDigits . '%';
            }

            $conditions[] = '(' . implode(' OR ', $searchConds) . ')';
        }

        $sql = 'SELECT * FROM `clientes`';
        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY `nombre_razon_social` ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    public function delete(string $id): bool
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return false;
        }

        if (ctype_digit($cleanId)) {
            $stmt = $this->pdo->prepare('DELETE FROM `clientes` WHERE `id` = :id');
            $stmt->execute(['id' => (int)$cleanId]);
        } else {
            $stmt = $this->pdo->prepare('DELETE FROM `clientes` WHERE `legacy_id` = :legacy_id');
            $stmt->execute(['legacy_id' => $cleanId]);
        }

        return $stmt->rowCount() > 0;
    }

    private function hydrate(array $row): Cliente
    {
        return new Cliente(
            id: (string)$row['id'],
            nombreRazonSocial: (string)$row['nombre_razon_social'],
            cuitDni: $row['documento_numero'] ?? ($row['documento_normalizado'] ?? null),
            telefono: $row['telefono'] ?? null,
            email: $row['email'] ?? null,
            direccion: $row['direccion'] ?? null,
            contacto: $row['contacto'] ?? null,
            observaciones: $row['observaciones'] ?? null,
            activo: (bool)$row['activo'],
            creadoEn: (string)$row['created_at'],
            actualizadoEn: (string)$row['updated_at'],
            condicionFiscal: $row['condicion_fiscal'] ?? null,
            nombreFantasia: $row['nombre_fantasia'] ?? null,
            localidad: $row['localidad'] ?? null,
            provincia: $row['provincia'] ?? null,
            codigoPostal: $row['codigo_postal'] ?? null,
            paisCodigo: $row['pais_codigo'] ?? null,
            legacySource: $row['legacy_source'] ?? null,
            legacyId: $row['legacy_id'] ?? null,
        );
    }

    private function nullIfEmpty(?string $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $trimmed = trim($val);
        return $trimmed === '' ? null : $trimmed;
    }
}
