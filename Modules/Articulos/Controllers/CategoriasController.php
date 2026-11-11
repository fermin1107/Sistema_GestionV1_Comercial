<?php

declare(strict_types=1);

namespace App\Modules\Articulos\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Articulos\Services\CategoriaService;

class CategoriasController
{
    private CategoriaService $categoriaService;

    public function __construct(?CategoriaService $categoriaService = null)
    {
        $this->categoriaService = $categoriaService ?? new CategoriaService();
    }

    public function index(): void
    {
        Auth::requirePermission('articulos.ver');
        $categorias = $this->categoriaService->listar();
        $flashSuccess = $_SESSION['flash_articulos_success'] ?? null;
        $flashError   = $_SESSION['flash_articulos_error'] ?? null;
        unset($_SESSION['flash_articulos_success'], $_SESSION['flash_articulos_error']);

        $conteos = [];
        foreach ($categorias as $c) {
            $conteos[$c->id] = $this->categoriaService->contarArticulosEnCategoria($c->id, $c->nombre);
        }

        $viewData = [
            'categorias'   => $categorias,
            'conteos'      => $conteos,
            'flashSuccess' => $flashSuccess,
            'flashError'   => $flashError,
            'activeNav'    => 'articulos',
            'title'        => 'Categorías de Artículos · ' . (string)company('nombre_comercial', 'Murano'),
        ];

        extract($viewData);
        ob_start();
        require dirname(__DIR__) . '/Views/categorias.php';
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    public function guardar(): void
    {
        Auth::requirePermission('articulos.editar');
        Csrf::validateRequest();
        $id = isset($_POST['id']) && trim((string)$_POST['id']) !== '' ? trim((string)$_POST['id']) : null;
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $activo = isset($_POST['activo']) ? (bool)$_POST['activo'] : true;

        if ($id !== null) {
            $res = $this->categoriaService->actualizar($id, $nombre, $activo);
        } else {
            $res = $this->categoriaService->crear($nombre, $activo);
        }

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($res['ok'] ? 200 : 422);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($res['ok']) {
            $_SESSION['flash_articulos_success'] = $res['mensaje'];
        } else {
            $_SESSION['flash_articulos_error'] = $res['mensaje'];
        }

        header('Location: ' . url('/articulos/categorias'));
        exit;
    }

    public function toggleEstado(string $id): void
    {
        Auth::requirePermission('articulos.editar');
        Csrf::validateRequest();
        $res = $this->categoriaService->toggleEstado($id);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($res['ok'] ? 200 : 422);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($res['ok']) {
            $_SESSION['flash_articulos_success'] = $res['mensaje'];
        } else {
            $_SESSION['flash_articulos_error'] = $res['mensaje'];
        }

        header('Location: ' . url('/articulos/categorias'));
        exit;
    }

    public function eliminar(?string $id = null): void
    {
        Auth::requireRole('admin');
        Csrf::validateRequest();
        if (!Auth::isAdmin()) {
            if ($this->esperaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['ok' => false, 'mensaje' => 'Solo administradores pueden eliminar categorías.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['flash_articulos_error'] = 'Solo administradores pueden eliminar categorías.';
            header('Location: ' . url('/articulos/categorias'));
            exit;
        }

        $id = $id ?? (string)($_POST['id'] ?? '');
        $id = trim($id);
        if ($id === '') {
            if ($this->esperaJson()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['ok' => false, 'mensaje' => 'ID de categoría no especificado.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $_SESSION['flash_articulos_error'] = 'ID de categoría no especificado.';
            header('Location: ' . url('/articulos/categorias'));
            exit;
        }

        $res = $this->categoriaService->eliminar($id);

        if ($this->esperaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(200);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($res['ok']) {
            $_SESSION['flash_articulos_success'] = $res['mensaje'];
        } else {
            $_SESSION['flash_articulos_error'] = $res['mensaje'];
        }

        header('Location: ' . url('/articulos/categorias'));
        exit;
    }

    private function esperaJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xReq = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($accept, 'application/json') || strtolower($xReq) === 'xmlhttprequest';
    }
}
