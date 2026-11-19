<?php

declare(strict_types=1);

namespace App\Modules\Presupuestos\Services;

use App\Core\Database\Connection;
use PDO;
use RuntimeException;
use Throwable;

/**
 * PresupuestoAdjuntoService
 *
 * Gestiona la carga, listado, servido seguro y eliminación de fichas PDF
 * asociadas exclusivamente a un presupuesto mediante presupuestos.id.
 */
class PresupuestoAdjuntoService
{
    public const MAX_BYTES = 10485760; // 10 MB

    private PDO $pdo;
    private string $storageBase;

    public function __construct(?PDO $pdo = null, ?string $storageBase = null)
    {
        $this->pdo = $pdo ?? Connection::getPdo();
        $this->storageBase = $storageBase ?? (dirname(__DIR__, 3) . '/storage/presupuestos_adjuntos');
    }

    /**
     * Lista todos los adjuntos PDF pertenecientes al presupuesto indicado por número.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPorPresupuestoNumero(string $numero): array
    {
        $presupuestoId = $this->resolverPresupuestoId($numero);
        if ($presupuestoId === null) {
            return [];
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT `id`, `presupuesto_id`, `nombre_original`, `nombre_archivo`, `ruta_relativa`,
                       `mime_type`, `tamanio_bytes`, `subido_por`, `created_at`
                FROM `presupuestos_adjuntos`
                WHERE `presupuesto_id` = :pid
                ORDER BY `created_at` DESC, `id` DESC
            ");
            $stmt->execute(['pid' => $presupuestoId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return array_map(fn(array $r): array => $this->formatRow($r), $rows ?: []);
        } catch (Throwable) {
            // Si la migración aún no se ejecutó en un entorno, no romper la pantalla del editor
            return [];
        }
    }

    /**
     * Valida, almacena en storage/presupuestos_adjuntos/{presupuesto_id}/ y registra en MySQL un PDF.
     *
     * @param array<string, mixed> $file Elemento de $_FILES['archivo']
     * @return array<string, mixed> Registro formateado del adjunto creado
     */
    public function subirPdf(string $numero, array $file, ?string $usuario = null): array
    {
        $presupuestoId = $this->resolverPresupuestoId($numero);
        if ($presupuestoId === null) {
            throw new RuntimeException('El presupuesto no posee un ID interno guardado todavía.');
        }

        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            $msg = match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo PDF supera el tamaño máximo permitido por el servidor.',
                UPLOAD_ERR_PARTIAL => 'El archivo se subió de forma incompleta. Intente nuevamente.',
                UPLOAD_ERR_NO_FILE => 'Debe seleccionar un archivo PDF para subir.',
                default => 'Error al recibir el archivo adjunto (código ' . $err . ').',
            };
            throw new RuntimeException($msg);
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            throw new RuntimeException('Archivo temporal de subida inválido.');
        }

        $size = (int)($file['size'] ?? filesize($tmpPath));
        if ($size <= 0) {
            throw new RuntimeException('El archivo PDF está vacío.');
        }
        if ($size > self::MAX_BYTES) {
            throw new RuntimeException('El archivo PDF supera el límite permitido de 10 MB.');
        }

        $origNameRaw = basename((string)($file['name'] ?? 'ficha.pdf'));
        $origName = preg_replace('/[\x00-\x1F\x7F]/', '', $origNameRaw) ?: 'ficha.pdf';
        if (mb_strlen($origName, 'UTF-8') > 200) {
            $origName = mb_substr($origName, 0, 196, 'UTF-8') . '.pdf';
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            throw new RuntimeException('Solo se permiten archivos con extensión .pdf.');
        }

        // Validación real de tipo MIME y cabecera binaria %PDF-
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($tmpPath);
            if ($mime !== 'application/pdf') {
                throw new RuntimeException('El archivo seleccionado no es un documento PDF válido.');
            }
        }
        $fh = @fopen($tmpPath, 'rb');
        $head = $fh ? (string)fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if (!str_starts_with($head, '%PDF-')) {
            throw new RuntimeException('El contenido del archivo no corresponde a una firma PDF válida.');
        }

        $this->ensureStorageProtected();

        $subDir = $this->storageBase . DIRECTORY_SEPARATOR . $presupuestoId;
        if (!is_dir($subDir) && !mkdir($subDir, 0755, true) && !is_dir($subDir)) {
            throw new RuntimeException('No se pudo preparar la carpeta de almacenamiento para adjuntos.');
        }

        $safeFilename = bin2hex(random_bytes(16)) . '.pdf';
        $destPath = $subDir . DIRECTORY_SEPARATOR . $safeFilename;
        $rutaRelativa = $presupuestoId . '/' . $safeFilename;

        $moved = is_uploaded_file($tmpPath)
            ? @move_uploaded_file($tmpPath, $destPath)
            : @copy($tmpPath, $destPath);

        if (!$moved || !is_file($destPath)) {
            throw new RuntimeException('No se pudo guardar físicamente la ficha PDF en el servidor.');
        }

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO `presupuestos_adjuntos`
                    (`presupuesto_id`, `nombre_original`, `nombre_archivo`, `ruta_relativa`, `mime_type`, `tamanio_bytes`, `subido_por`)
                VALUES
                    (:pid, :nom_orig, :nom_arch, :ruta, 'application/pdf', :tam, :user)
            ");
            $stmt->execute([
                'pid' => $presupuestoId,
                'nom_orig' => $origName,
                'nom_arch' => $safeFilename,
                'ruta' => $rutaRelativa,
                'tam' => $size,
                'user' => $usuario !== null && trim($usuario) !== '' ? trim($usuario) : null,
            ]);
            $newId = (int)$this->pdo->lastInsertId();

            $sel = $this->pdo->prepare("
                SELECT `id`, `presupuesto_id`, `nombre_original`, `nombre_archivo`, `ruta_relativa`,
                       `mime_type`, `tamanio_bytes`, `subido_por`, `created_at`
                FROM `presupuestos_adjuntos`
                WHERE `id` = :id
                LIMIT 1
            ");
            $sel->execute(['id' => $newId]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);

            return $row ? $this->formatRow($row) : [
                'id' => $newId,
                'presupuesto_id' => $presupuestoId,
                'nombre_original' => $origName,
                'tamanio_bytes' => $size,
                'tamanio_formateado' => $this->formatBytes($size),
                'subido_por' => $usuario,
                'created_at' => date('Y-m-d H:i:s'),
            ];
        } catch (Throwable $e) {
            @unlink($destPath);
            throw new RuntimeException('Error al registrar el adjunto en la base de datos: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Obtiene un adjunto verificando pertenencia estricta al presupuesto y ruta canónica segura.
     *
     * @return array{row: array<string, mixed>, path: string}|null
     */
    public function obtenerParaServir(string $numero, int $adjuntoId): ?array
    {
        if ($adjuntoId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT pa.*
            FROM `presupuestos_adjuntos` pa
            INNER JOIN `presupuestos` p ON p.`id` = pa.`presupuesto_id`
            WHERE pa.`id` = :aid AND p.`numero` = :numero
            LIMIT 1
        ");
        $stmt->execute([
            'aid' => $adjuntoId,
            'numero' => $numero,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $baseReal = realpath($this->storageBase);
        $rel = ltrim(str_replace(['\\', '..'], ['/', ''], (string)$row['ruta_relativa']), '/');
        $fullReal = realpath($this->storageBase . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));

        if ($baseReal === false || $fullReal === false || !str_starts_with($fullReal, $baseReal) || !is_file($fullReal)) {
            return null;
        }

        return [
            'row' => $row,
            'path' => $fullReal,
        ];
    }

    /**
     * Elimina un adjunto verificando pertenencia estricta al presupuesto.
     */
    public function eliminar(string $numero, int $adjuntoId): bool
    {
        if ($adjuntoId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            SELECT pa.`id`, pa.`ruta_relativa`
            FROM `presupuestos_adjuntos` pa
            INNER JOIN `presupuestos` p ON p.`id` = pa.`presupuesto_id`
            WHERE pa.`id` = :aid AND p.`numero` = :numero
            LIMIT 1
        ");
        $stmt->execute([
            'aid' => $adjuntoId,
            'numero' => $numero,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }

        $del = $this->pdo->prepare("DELETE FROM `presupuestos_adjuntos` WHERE `id` = :aid");
        $del->execute(['aid' => (int)$row['id']]);

        $baseReal = realpath($this->storageBase);
        $rel = ltrim(str_replace(['\\', '..'], ['/', ''], (string)$row['ruta_relativa']), '/');
        $fullReal = realpath($this->storageBase . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
        if ($baseReal !== false && $fullReal !== false && str_starts_with($fullReal, $baseReal) && is_file($fullReal)) {
            @unlink($fullReal);
        }

        return true;
    }

    private function resolverPresupuestoId(string $numero): ?int
    {
        $clean = trim($numero);
        if ($clean === '') {
            return null;
        }

        $stmt = $this->pdo->prepare("SELECT `id` FROM `presupuestos` WHERE `numero` = :numero LIMIT 1");
        $stmt->execute(['numero' => $clean]);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int)$id : null;
    }

    private function ensureStorageProtected(): void
    {
        if (!is_dir($this->storageBase) && !mkdir($this->storageBase, 0755, true) && !is_dir($this->storageBase)) {
            throw new RuntimeException('No se pudo inicializar el directorio de adjuntos.');
        }
        $htaccess = $this->storageBase . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "# Acceso HTTP directo denegado por seguridad\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRow(array $row): array
    {
        $bytes = (int)($row['tamanio_bytes'] ?? 0);
        return [
            'id' => (int)$row['id'],
            'presupuesto_id' => (int)$row['presupuesto_id'],
            'nombre_original' => (string)$row['nombre_original'],
            'mime_type' => (string)($row['mime_type'] ?? 'application/pdf'),
            'tamanio_bytes' => $bytes,
            'tamanio_formateado' => $this->formatBytes($bytes),
            'subido_por' => $row['subido_por'] !== null ? (string)$row['subido_por'] : null,
            'created_at' => (string)$row['created_at'],
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    }
}
