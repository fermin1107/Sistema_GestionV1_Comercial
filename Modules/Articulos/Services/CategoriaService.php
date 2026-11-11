<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Services;

use App\Modules\Articulos\Domain\CategoriaArticulo;
use App\Modules\Articulos\Repositories\CategoriaRepositoryInterface;
use App\Modules\Articulos\Repositories\MySqlCategoriaRepository;

class CategoriaService
{
    private CategoriaRepositoryInterface $repository;

    public function __construct(?CategoriaRepositoryInterface $repository = null)
    {
        $this->repository = $repository ?? new MySqlCategoriaRepository();
    }

    public function getRepository(): CategoriaRepositoryInterface
    {
        return $this->repository;
    }

    /**
     * @return array<int, CategoriaArticulo>
     */
    public function listar(bool $soloActivas = false): array
    {
        return $this->repository->getAll($soloActivas);
    }

    public function obtenerPorId(string $id): ?CategoriaArticulo
    {
        return $this->repository->getById($id);
    }

    public function obtenerPorNombre(string $nombre): ?CategoriaArticulo
    {
        return $this->repository->getByNombre($nombre);
    }

    /**
     * Obtiene una categoría por nombre (case-insensitive) o la crea si no existe.
     */
    public function obtenerOCrear(string $nombre): CategoriaArticulo
    {
        $limpio = trim($nombre);
        if ($limpio === '') {
            $limpio = 'General';
        }

        $existente = $this->repository->getByNombre($limpio);
        if ($existente !== null) {
            return $existente;
        }

        $nueva = CategoriaArticulo::crear($limpio, true);
        $this->repository->save($nueva);
        return $nueva;
    }

    /**
     * @return array{ok: bool, mensaje: string, categoria?: CategoriaArticulo}
     */
    public function crear(string $nombre, bool $activo = true): array
    {
        $limpio = trim($nombre);
        if ($limpio === '') {
            return ['ok' => false, 'mensaje' => 'El nombre de la categoría es obligatorio.'];
        }

        $existente = $this->repository->getByNombre($limpio);
        if ($existente !== null) {
            return ['ok' => false, 'mensaje' => "Ya existe una categoría con el nombre '{$limpio}'."];
        }

        $categoria = CategoriaArticulo::crear($limpio, $activo);
        $ok = $this->repository->save($categoria);

        if (!$ok) {
            return ['ok' => false, 'mensaje' => 'Error al guardar el archivo de la categoría.'];
        }

        return [
            'ok'        => true,
            'mensaje'   => "Categoría '{$categoria->nombre}' creada exitosamente.",
            'categoria' => $categoria,
        ];
    }

    /**
     * @return array{ok: bool, mensaje: string, categoria?: CategoriaArticulo}
     */
    public function actualizar(string $id, string $nombre, bool $activo): array
    {
        $cat = $this->repository->getById($id);
        if ($cat === null) {
            return ['ok' => false, 'mensaje' => 'La categoría no existe.'];
        }

        $limpio = trim($nombre);
        if ($limpio === '') {
            return ['ok' => false, 'mensaje' => 'El nombre no puede estar vacío.'];
        }

        $existente = $this->repository->getByNombre($limpio);
        if ($existente !== null && $existente->id !== $cat->id) {
            return ['ok' => false, 'mensaje' => "Ya existe otra categoría con el nombre '{$limpio}'."];
        }

        $cat->nombre = $limpio;
        $cat->activo = $activo;
        $cat->updatedAt = date('Y-m-d H:i:s');

        $ok = $this->repository->save($cat);
        if (!$ok) {
            return ['ok' => false, 'mensaje' => 'Error al actualizar la categoría.'];
        }

        return [
            'ok'        => true,
            'mensaje'   => "Categoría '{$cat->nombre}' actualizada exitosamente.",
            'categoria' => $cat,
        ];
    }

    /**
     * @return array{ok: bool, mensaje: string, nuevoEstado?: bool}
     */
    public function toggleEstado(string $id): array
    {
        $cat = $this->repository->getById($id);
        if ($cat === null) {
            return ['ok' => false, 'mensaje' => 'Categoría no encontrada.'];
        }

        $cat->activo = !$cat->activo;
        $cat->updatedAt = date('Y-m-d H:i:s');
        $this->repository->save($cat);

        return [
            'ok'          => true,
            'mensaje'     => "Categoría '{$cat->nombre}' ahora está " . ($cat->activo ? 'activa' : 'inactiva') . '.',
            'nuevoEstado' => $cat->activo,
        ];
    }

    /**
     * Cuenta cuántos artículos del catálogo maestro están asociados a una categoría.
     * La comprobación evalúa estrictamente: categoriaId == categoria.id.
     */
    public function contarArticulosEnCategoria(string $id, ?string $nombre = null): int
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return 0;
        }

        try {
            $pdo = \App\Core\Database\Connection::getPdo();
            if (ctype_digit($cleanId)) {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM `articulos` WHERE `categoria_id` = :id');
                $stmt->execute(['id' => (int)$cleanId]);
                return (int)$stmt->fetchColumn();
            }

            // Si es un ID legacy (cat_...), resolver primero su ID numérico
            $stmt = $pdo->prepare('SELECT `id` FROM `categorias` WHERE `legacy_id` = :leg LIMIT 1');
            $stmt->execute(['leg' => $cleanId]);
            $catNumId = $stmt->fetchColumn();
            if ($catNumId !== false) {
                $stmt2 = $pdo->prepare('SELECT COUNT(*) FROM `articulos` WHERE `categoria_id` = :id');
                $stmt2->execute(['id' => (int)$catNumId]);
                return (int)$stmt2->fetchColumn();
            }
        } catch (\Throwable $e) {
            // Silencioso
        }

        return 0;
    }

    /**
     * @return array{ok: bool, mensaje: string, cantidad_articulos?: int}
     */
    public function eliminar(string $id): array
    {
        $cat = $this->repository->getById($id);
        if ($cat === null) {
            return ['ok' => false, 'mensaje' => 'Categoría no encontrada.'];
        }

        $cantidadArticulos = $this->contarArticulosEnCategoria($cat->id, $cat->nombre);
        if ($cantidadArticulos > 0) {
            $artTexto = $cantidadArticulos === 1 ? '1 artículo' : "{$cantidadArticulos} artículos";
            return [
                'ok'                 => false,
                'mensaje'            => "No se puede eliminar esta categoría.\nEstá utilizada por {$artTexto}.\nReasigná esos artículos o desactivá la categoría.",
                'cantidad_articulos' => $cantidadArticulos,
            ];
        }

        $ok = $this->repository->delete($cat->id);
        if (!$ok) {
            return ['ok' => false, 'mensaje' => 'No se pudo eliminar la categoría del almacenamiento.'];
        }

        return [
            'ok'      => true,
            'mensaje' => "Categoría '{$cat->nombre}' eliminada exitosamente.",
        ];
    }

    /**
     * @return array<int, string>
     */
    public function obtenerNombres(bool $soloActivas = false): array
    {
        $cats = $this->listar($soloActivas);
        $nombres = array_map(fn(CategoriaArticulo $c) => $c->nombre, $cats);
        sort($nombres);
        return array_values(array_unique($nombres));
    }
}
