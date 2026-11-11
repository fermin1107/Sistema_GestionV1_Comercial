<?php

declare(strict_types=1);

namespace App\Core\Company;

use App\Core\Database\Connection;
use PDO;
use Throwable;

/**
 * CompanyManager
 *
 * Gestión centralizada de identidad y datos comerciales para Multi-Instalación (White-Label).
 *
 * Prioridad de resolución:
 * 1. Base de datos MySQL (tabla `empresas`, registro con `activo = 1`).
 * 2. Fallback a archivo local `config/company.php` si la base aún no tiene empresas registradas.
 *
 * Desacopla por completo el código de cualquier marca o razón social específica.
 */
class CompanyManager
{
    private static ?array $cachedData = null;
    private static string $currentSource = 'NONE';

    /**
     * Obtiene un valor de configuración de empresa mediante notación por puntos o la colección completa.
     */
    public static function get(?string $key = null, mixed $default = null, bool $reload = false): mixed
    {
        if (self::$cachedData === null || $reload) {
            self::$cachedData = self::loadData();
        }

        if ($key === null) {
            return self::$cachedData;
        }

        $segments = explode('.', $key);
        $current = self::$cachedData;

        foreach ($segments as $segment) {
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];
            } else {
                return $default;
            }
        }

        if (($current === '' || $current === null) && $default !== null) {
            return $default;
        }

        return $current;
    }

    /**
     * Retorna el origen de los datos activos actuales ('MYSQL' o 'FALLBACK: config/company.php').
     */
    public static function getSource(): string
    {
        if (self::$cachedData === null) {
            self::$cachedData = self::loadData();
        }
        return self::$currentSource;
    }

    /**
     * Carga los datos combinando Base de Datos y archivo de configuración de contingencia.
     */
    public static function loadData(): array
    {
        $fileData = self::loadFromFile();
        $dbData = self::loadFromDatabase($fileData);
        if (!empty($dbData)) {
            self::$currentSource = 'MYSQL';
            return array_replace_recursive($fileData, $dbData);
        }

        self::$currentSource = 'FALLBACK: config/company.php';
        return $fileData;
    }

    /**
     * Consulta exclusivamente el registro activo en la tabla SQL `empresas`
     * combinado con `empresa_configuracion` para branding/UI visual (sin fallback).
     */
    public static function loadFromDatabase(?array $fileData = null): ?array
    {
        try {
            if (!Connection::ping()) {
                return null;
            }

            if ($fileData === null) {
                $fileData = self::loadFromFile();
            }

            $pdo = Connection::getPdo();
            $stmt = $pdo->query("SELECT * FROM `empresas` WHERE `activo` = 1 ORDER BY `id` ASC LIMIT 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return null;
            }

            // Consultar datos visuales desde empresa_configuracion (fuente autoritativa para UI/Branding)
            $cfgStmt = $pdo->prepare("SELECT * FROM `empresa_configuracion` WHERE `empresa_id` = :empresa_id LIMIT 1");
            $cfgStmt->execute(['empresa_id' => $row['id']]);
            $cfgRow = $cfgStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            // 1. Logo corporativo principal (Única fuente de verdad: empresas.logo_path)
            $rawLogoCorp = trim((string)($row['logo_path'] ?? ''));
            $defaultLogo = (string)($fileData['logo_path'] ?? ($fileData['logo'] ?? ''));
            $logoCorporativo = ($rawLogoCorp !== '') ? $rawLogoCorp : $defaultLogo;

            // 2. Logo Login (Alternativa opcional en empresa_configuracion; si está vacío, hereda logo corporativo)
            $rawLogoLogin = trim((string)($cfgRow['logo_login_path'] ?? ''));
            $logoLoginFinal = ($rawLogoLogin !== '') ? $rawLogoLogin : $logoCorporativo;

            // 3. Favicon (empresa_configuracion; si está vacío, hereda logo corporativo o favicon del archivo)
            $rawFavicon = trim((string)($cfgRow['favicon_path'] ?? ''));
            if ($rawFavicon !== '') {
                $faviconFinal = $rawFavicon;
            } elseif ($logoCorporativo !== '') {
                $faviconFinal = $logoCorporativo;
            } else {
                $faviconFinal = (string)($fileData['favicon_path'] ?? ($fileData['favicon'] ?? ''));
            }

            // Valores visuales obtenidos desde empresa_configuracion
            $colorPrimario = (string)($cfgRow['color_primario'] ?? '#d97706');
            $colorSecundario = (string)($cfgRow['color_secundario'] ?? '#334155');
            $colorAccent = (string)($cfgRow['color_accent'] ?? '#f59e0b');
            $colorGold = (string)($cfgRow['color_gold'] ?? '#fbbf24');
            $sidebarBg = (string)($cfgRow['sidebar_bg'] ?? '#14171a');

            // Construir condiciones comerciales desde columnas normalizadas de empresas
            $observaciones = [];
            if (!empty($row['condicion_observaciones_default'])) {
                $lines = explode("\n", (string)$row['condicion_observaciones_default']);
                $observaciones = array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
            }

            $rawCond = $row['condiciones_comerciales_default_json'] ?? ($row['condiciones_comerciales_json'] ?? null);
            $condJsonDecoded = [];
            if (!empty($rawCond)) {
                $decoded = json_decode((string)$rawCond, true);
                if (is_array($decoded)) {
                    $condJsonDecoded = $decoded;
                }
            }

            if (empty($observaciones) && isset($condJsonDecoded['observaciones_default'])) {
                $obsRaw = $condJsonDecoded['observaciones_default'];
                $lines = is_array($obsRaw) ? $obsRaw : explode("\n", (string)$obsRaw);
                $observaciones = array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
            }

            $condAnticipo = (string)($row['condicion_anticipo_default'] ?? ($condJsonDecoded['anticipo'] ?? '60%'));
            $condSaldo = (string)($row['condicion_saldo_default'] ?? ($condJsonDecoded['saldo'] ?? '40%'));
            $condPlazo = (string)($row['condicion_plazo_entrega_default'] ?? ($condJsonDecoded['plazo_entrega'] ?? '45/60 DIAS'));
            $condValidez = (string)($row['condicion_validez_default'] ?? ($condJsonDecoded['validez_oferta'] ?? '15 días'));
            $condAjuste = (string)($row['condicion_clausula_ajuste_default'] ?? ($condJsonDecoded['clausula_ajuste'] ?? 'Índice C.A.C.'));

            $condiciones = [
                'anticipo' => $condAnticipo,
                'saldo' => $condSaldo,
                'plazo_entrega' => $condPlazo,
                'validez_oferta' => $condValidez,
                'clausula_ajuste' => $condAjuste,
                'observaciones_default' => $observaciones,
            ];

            $nombreCorto = (string)($row['nombre_corto'] ?: $row['nombre_fantasia']);
            $inicial = strtoupper(mb_substr($nombreCorto, 0, 1) ?: 'M');

            return [
                'id' => (int)$row['id'],
                // Identidad comercial y fiscal desde empresas
                'nombre_comercial' => (string)$row['nombre_fantasia'],
                'nombre_fantasia' => (string)$row['nombre_fantasia'],
                'nombre_corto' => $nombreCorto,
                'inicial' => $inicial,
                'slogan' => (string)($row['slogan'] ?? ''),
                'razon_social' => (string)($row['razon_social'] ?? ''),
                'cuit' => (string)($row['cuit'] ?? ''),
                'condicion_iva' => (string)($row['condicion_iva'] ?? ''),
                'iibb' => (string)($row['iibb'] ?? ''),
                'inicio_actividades' => (string)($row['inicio_actividades'] ?? ''),
                // Domicilio y contacto desde empresas
                'telefono' => (string)($row['telefono'] ?? ''),
                'email' => (string)($row['email'] ?? ''),
                'web' => (string)($row['web'] ?? ''),
                'direccion' => (string)($row['direccion'] ?? ''),
                'localidad' => (string)($row['localidad'] ?? ''),
                'provincia' => (string)($row['provincia'] ?? ''),
                'codigo_postal' => (string)($row['codigo_postal'] ?? ''),
                'pais' => (string)($row['pais'] ?? 'Argentina'),
                // Logo corporativo y moneda desde empresas (Única fuente de verdad)
                'logo_path' => $logoCorporativo,
                'logo' => $logoCorporativo,
                'moneda' => (string)($row['moneda'] ?? 'ARS'),
                'simbolo_moneda' => (string)($row['simbolo_moneda'] ?? '$'),

                // Branding visual y colores desde empresa_configuracion
                'logo_login_path' => $logoLoginFinal,
                'logo_login' => $logoLoginFinal,
                'favicon_path' => $faviconFinal,
                'favicon' => $faviconFinal,
                'theme' => [
                    'color_primario' => $colorPrimario,
                    'color_secundario' => $colorSecundario,
                    'color_primario_hover' => $colorSecundario,
                    'color_accent' => $colorAccent,
                    'color_gold' => $colorGold,
                    'sidebar_bg' => $sidebarBg,
                ],

                // Condiciones comerciales por defecto desde empresas
                'condicion_anticipo_default' => $condAnticipo,
                'condicion_saldo_default' => $condSaldo,
                'condicion_plazo_entrega_default' => $condPlazo,
                'condicion_validez_default' => $condValidez,
                'condicion_clausula_ajuste_default' => $condAjuste,
                'condicion_observaciones_default' => (string)($row['condicion_observaciones_default'] ?? implode("\n", $observaciones)),
                'condiciones_comerciales' => $condiciones,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Carga de respaldo desde config/company.php.
     */
    public static function loadFromFile(): array
    {
        $path = dirname(__DIR__, 2) . '/config/company.php';
        $data = file_exists($path) ? (require $path) : [];

        // Normalización de claves para que coincidan con la estructura esperada
        if (!isset($data['nombre_fantasia']) && isset($data['nombre_comercial'])) {
            $data['nombre_fantasia'] = $data['nombre_comercial'];
        }
        if (!isset($data['pais'])) {
            $data['pais'] = 'Argentina';
        }
        if (!isset($data['simbolo_moneda'])) {
            $data['simbolo_moneda'] = '$';
        }
        if (!isset($data['logo_path']) && isset($data['logo'])) {
            $data['logo_path'] = $data['logo'];
        }
        if (!isset($data['logo_login_path']) && isset($data['logo_login'])) {
            $data['logo_login_path'] = $data['logo_login'];
        }
        if (!isset($data['favicon_path']) && isset($data['favicon'])) {
            $data['favicon_path'] = $data['favicon'];
        }
        if (isset($data['theme']) && is_array($data['theme'])) {
            if (!isset($data['theme']['color_secundario']) && isset($data['theme']['color_primario_hover'])) {
                $data['theme']['color_secundario'] = $data['theme']['color_primario_hover'];
            }
        }

        return $data;
    }

    /**
     * Permite inyectar datos simulados en memoria para pruebas de aislamiento.
     */
    public static function setMockData(?array $mock, string $source = 'MOCK'): void
    {
        self::$cachedData = $mock;
        self::$currentSource = $source;
    }

    /**
     * Limpia la caché en memoria.
     */
    public static function reset(): void
    {
        self::$cachedData = null;
        self::$currentSource = 'NONE';
    }
}
