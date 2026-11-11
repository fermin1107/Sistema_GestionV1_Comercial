<?php

declare(strict_types=1);

namespace App\Modules\Configuracion\Controllers;

use App\Core\Auth\Auth;
use App\Core\Security\Csrf;
use App\Modules\Configuracion\Services\ConfiguracionService;

/**
 * Controlador de Configuración del Sistema (Empresa y Condiciones Comerciales White-Label).
 * Requiere rol 'admin'.
 */
class ConfiguracionController
{
    private ConfiguracionService $service;

    public function __construct(?ConfiguracionService $service = null)
    {
        $this->service = $service ?? new ConfiguracionService();
    }

    /**
     * GET /configuracion
     */
    public function index(): void
    {
        Auth::requirePermission('configuracion.ver');

        $companyData = $this->service->obtenerConfiguracion();
        $mensajeExito = $_SESSION['flash_config_success'] ?? null;
        unset($_SESSION['flash_config_success']);

        $this->renderView('index', [
            'cfg'          => $companyData,
            'mensajeExito' => $mensajeExito,
        ], 'Configuración &bull; ' . company('nombre_comercial', 'Sistema'));
    }

    /**
     * POST /configuracion
     */
    public function guardar(): void
    {
        Csrf::validateRequest();
        Auth::requirePermission('configuracion.editar');

        $input = $this->obtenerDatosPeticion();

        // Procesar subida segura de imágenes (Logos y Favicon)
        $uploadsDir = dirname(__DIR__, 3) . '/public/uploads/logos';

        $subirArchivo = function (string $campoKey, bool $esFavicon = false) use ($uploadsDir): ?string {
            if (!isset($_FILES[$campoKey]) || !is_array($_FILES[$campoKey])) {
                return null;
            }
            $file = $_FILES[$campoKey];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                return null;
            }
            $tmpPath = (string)($file['tmp_name'] ?? '');
            if (!is_uploaded_file($tmpPath)) {
                return null;
            }
            if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > 5242880) { // Máx 5MB
                return null;
            }

            $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));

            // Para logos: solo formatos raster seguros (PNG, JPG, WEBP). Se excluye SVG por seguridad (XSS/XXE).
            // Para favicon: se permite además ICO con verificación de firma binaria.
            $allowedExtensions = $esFavicon
                ? ['ico', 'png', 'jpg', 'jpeg', 'webp']
                : ['png', 'jpg', 'jpeg', 'webp'];

            if (!in_array($ext, $allowedExtensions, true)) {
                return null;
            }

            // Verificación profunda del contenido real del archivo
            if ($ext === 'ico') {
                $magic = @file_get_contents($tmpPath, false, null, 0, 4);
                if ($magic !== "\x00\x00\x01\x00") {
                    return null;
                }
            } else {
                $imgInfo = @getimagesize($tmpPath);
                if ($imgInfo === false) {
                    return null;
                }
                $allowedMimes = ['image/png', 'image/jpeg', 'image/webp'];
                if (!isset($imgInfo['mime']) || !in_array($imgInfo['mime'], $allowedMimes, true)) {
                    return null;
                }
            }

            if (!is_dir($uploadsDir)) {
                @mkdir($uploadsDir, 0775, true);
            }

            $nombreArchivo = ($esFavicon ? 'fav_' : 'logo_') . bin2hex(random_bytes(6)) . '.' . $ext;
            $destino = $uploadsDir . DIRECTORY_SEPARATOR . $nombreArchivo;
            if (@move_uploaded_file($tmpPath, $destino)) {
                return 'uploads/logos/' . $nombreArchivo;
            }
            return null;
        };

        $nuevoLogo = $subirArchivo('logo_archivo', false);
        $nuevoLogoLogin = $subirArchivo('logo_login_archivo', false);
        $nuevoFavicon = $subirArchivo('favicon_archivo', true);

        $datosActualizar = [
            'nombre_comercial' => $input['nombre_comercial'] ?? '',
            'nombre_corto'     => $input['nombre_corto'] ?? '',
            'inicial'          => $input['inicial'] ?? '',
            'razon_social'     => $input['razon_social'] ?? '',
            'cuit'             => $input['cuit'] ?? '',
            'slogan'           => $input['slogan'] ?? '',
            'direccion'        => $input['direccion'] ?? '',
            'localidad'        => $input['localidad'] ?? '',
            'provincia'        => $input['provincia'] ?? '',
            'codigo_postal'    => $input['codigo_postal'] ?? '',
            'telefono'         => $input['telefono'] ?? '',
            'email'            => $input['email'] ?? '',
            'web'              => $input['web'] ?? '',
            'moneda'           => $input['moneda'] ?? 'ARS',
            'simbolo_moneda'   => $input['simbolo_moneda'] ?? '$',
            'theme' => [
                'color_primario'       => !empty($input['color_primario']) ? $input['color_primario'] : '#d97706',
                'color_primario_hover' => !empty($input['color_primario_hover']) ? $input['color_primario_hover'] : '#b45309',
                'color_accent'         => !empty($input['color_accent']) ? $input['color_accent'] : '#f59e0b',
                'color_gold'           => !empty($input['color_gold']) ? $input['color_gold'] : '#fbbf24',
                'sidebar_bg'           => !empty($input['sidebar_bg']) ? $input['sidebar_bg'] : '#14171a',
            ],
            'condiciones_comerciales' => [
                'anticipo'              => $input['cond_anticipo'] ?? '60%',
                'saldo'                 => $input['cond_saldo'] ?? '40%',
                'plazo_entrega'         => $input['cond_plazo_entrega'] ?? '45/60 DIAS',
                'validez_oferta'        => $input['cond_validez_oferta'] ?? '15 días',
                'clausula_ajuste'       => $input['cond_clausula_ajuste'] ?? 'Índice C.A.C.',
                'observaciones_default' => $input['cond_observaciones_default'] ?? '',
            ],
        ];

        if ($nuevoLogo !== null) {
            $datosActualizar['logo_path'] = $nuevoLogo;
        } elseif (!empty($input['eliminar_logo'])) {
            $datosActualizar['eliminar_logo'] = true;
        }

        if ($nuevoLogoLogin !== null) {
            $datosActualizar['logo_login_path'] = $nuevoLogoLogin;
        } elseif (!empty($input['eliminar_logo_login'])) {
            $datosActualizar['eliminar_logo_login'] = true;
        }

        if ($nuevoFavicon !== null) {
            $datosActualizar['favicon_path'] = $nuevoFavicon;
        } elseif (!empty($input['eliminar_favicon'])) {
            $datosActualizar['eliminar_favicon'] = true;
        }

        $ok = $this->service->guardarConfiguracion($datosActualizar);

        if ($this->esperaRespuestaJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'Configuración de empresa actualizada correctamente.' : 'Error al guardar configuración.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($ok) {
            $_SESSION['flash_config_success'] = 'Configuración actualizada exitosamente.';
        }

        redirect('/configuracion');
    }

    /**
     * @param array<string, mixed> $viewData
     */
    private function renderView(string $viewName, array $viewData, string $title): void
    {
        $company = company();
        $pageTitle = $title;
        $activeNav = 'configuracion';
        $extraCss = [];
        $extraJs = [];

        extract($viewData);

        ob_start();
        $viewPath = dirname(__DIR__) . '/Views/' . $viewName . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vista '{$viewName}' no encontrada en el módulo Configuración.");
        }
        require $viewPath;
        $content = ob_get_clean();

        require dirname(__DIR__, 3) . '/Core/UI/Layout/app.php';
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerDatosPeticion(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $_POST;
    }

    private function esperaRespuestaJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $xReq = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return str_contains($accept, 'application/json') ||
               str_contains($contentType, 'application/json') ||
               strtolower($xReq) === 'xmlhttprequest';
    }
}
