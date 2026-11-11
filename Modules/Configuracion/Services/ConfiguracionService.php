<?php

declare(strict_types=1);

namespace App\Modules\Configuracion\Services;

use App\Core\Company\CompanyManager;
use App\Core\Database\Connection;
use PDO;
use Throwable;

/**
 * Servicio de persistencia y actualización de la configuración de empresa (White-Label).
 * Administra la lectura y escritura atómica sobre MySQL (`empresas` y `empresa_configuracion`),
 * manteniendo config/company.php exclusivamente como fallback de contingencia.
 */
class ConfiguracionService
{
    private string $companyFilePath;

    public function __construct(?string $companyFilePath = null)
    {
        $this->companyFilePath = $companyFilePath ?? (dirname(__DIR__, 3) . '/config/company.php');
    }

    /**
     * Obtiene la configuración activa del sistema.
     * Fuente primaria: MySQL (`empresas` + `empresa_configuracion`).
     * Fallback: config/company.php solo si la base de datos no tiene una empresa configurada.
     *
     * @return array<string, mixed>
     */
    public function obtenerConfiguracion(): array
    {
        // 1. MySQL como fuente principal
        $dbData = CompanyManager::loadFromDatabase();
        if (!empty($dbData)) {
            return $dbData;
        }

        // 2. Fallback temporal de emergencia a archivo local
        if (file_exists($this->companyFilePath)) {
            return require $this->companyFilePath;
        }

        return [];
    }

    /**
     * Actualiza y persiste los datos de empresa y configuración visual en MySQL
     * en una única transacción atómica.
     *
     * Separación estricta de responsabilidades:
     * - Datos institucionales, fiscales y comerciales -> tabla `empresas`
     * - Branding visual, logos de acceso y paleta de color -> tabla `empresa_configuracion`
     *
     * En caso de fallo en cualquiera de las tablas se realiza ROLLBACK completo.
     * No escribe config/company.php como persistencia normal.
     *
     * @param array<string, mixed> $datos
     * @return bool
     */
    public function guardarConfiguracion(array $datos): bool
    {
        try {
            if (!Connection::ping()) {
                return false;
            }

            $pdo = Connection::getPdo();

            // Obtener la empresa activa preexistente
            $stmtEmpresa = $pdo->query("SELECT * FROM `empresas` WHERE `activo` = 1 ORDER BY `id` ASC LIMIT 1");
            $empresaActual = $stmtEmpresa->fetch(PDO::FETCH_ASSOC);

            if (!$empresaActual) {
                return false;
            }

            $empresaId = (int)$empresaActual['id'];

            // Obtener configuración visual actual para preservar valores no enviados
            $stmtCfg = $pdo->prepare("SELECT * FROM `empresa_configuracion` WHERE `empresa_id` = :empresa_id LIMIT 1");
            $stmtCfg->execute(['empresa_id' => $empresaId]);
            $cfgActual = $stmtCfg->fetch(PDO::FETCH_ASSOC) ?: [];

            // =========================================================================
            // A. PREPARACIÓN DE DATOS DE EMPRESA (TABLA `empresas`)
            // =========================================================================
            $nombreFantasia = isset($datos['nombre_comercial'])
                ? trim((string)$datos['nombre_comercial'])
                : (isset($datos['nombre_fantasia']) ? trim((string)$datos['nombre_fantasia']) : (string)$empresaActual['nombre_fantasia']);

            $nombreCorto = isset($datos['nombre_corto'])
                ? trim((string)$datos['nombre_corto'])
                : (string)$empresaActual['nombre_corto'];

            $slogan = isset($datos['slogan'])
                ? trim((string)$datos['slogan'])
                : (string)($empresaActual['slogan'] ?? '');

            $razonSocial = isset($datos['razon_social'])
                ? trim((string)$datos['razon_social'])
                : (string)($empresaActual['razon_social'] ?? '');

            $cuit = isset($datos['cuit'])
                ? trim((string)$datos['cuit'])
                : (string)($empresaActual['cuit'] ?? '');

            $condicionIva = isset($datos['condicion_iva'])
                ? trim((string)$datos['condicion_iva'])
                : (string)($empresaActual['condicion_iva'] ?? 'Responsable Inscripto');

            $iibb = isset($datos['iibb'])
                ? trim((string)$datos['iibb'])
                : (string)($empresaActual['iibb'] ?? '');

            $inicioActividades = isset($datos['inicio_actividades'])
                ? trim((string)$datos['inicio_actividades'])
                : (string)($empresaActual['inicio_actividades'] ?? '');

            // Contacto y Domicilio
            $direccion = isset($datos['direccion'])
                ? trim((string)$datos['direccion'])
                : (string)($empresaActual['direccion'] ?? '');

            $localidad = isset($datos['localidad'])
                ? trim((string)$datos['localidad'])
                : (string)($empresaActual['localidad'] ?? '');

            $provincia = isset($datos['provincia'])
                ? trim((string)$datos['provincia'])
                : (string)($empresaActual['provincia'] ?? '');

            $codigoPostal = isset($datos['codigo_postal'])
                ? trim((string)$datos['codigo_postal'])
                : (string)($empresaActual['codigo_postal'] ?? '');

            $telefono = isset($datos['telefono'])
                ? trim((string)$datos['telefono'])
                : (string)($empresaActual['telefono'] ?? '');

            $email = isset($datos['email'])
                ? trim((string)$datos['email'])
                : (string)($empresaActual['email'] ?? '');

            $web = isset($datos['web'])
                ? trim((string)$datos['web'])
                : (string)($empresaActual['web'] ?? '');

            // Moneda
            $moneda = isset($datos['moneda'])
                ? trim((string)$datos['moneda'])
                : (string)($empresaActual['moneda'] ?? 'ARS');

            $simboloMoneda = isset($datos['simbolo_moneda'])
                ? trim((string)$datos['simbolo_moneda'])
                : (string)($empresaActual['simbolo_moneda'] ?? '$');

            // Logo Corporativo de Empresa
            $logoPath = (string)($empresaActual['logo_path'] ?? '');
            if (!empty($datos['eliminar_logo'])) {
                $logoPath = '';
            } elseif (isset($datos['logo_path']) && trim((string)$datos['logo_path']) !== '') {
                $logoPath = trim((string)$datos['logo_path']);
            } elseif (isset($datos['logo']) && trim((string)$datos['logo']) !== '') {
                $logoPath = trim((string)$datos['logo']);
            }

            // Condiciones Comerciales por Defecto
            $condAnticipo = isset($datos['condiciones_comerciales']['anticipo'])
                ? trim((string)$datos['condiciones_comerciales']['anticipo'])
                : (isset($datos['condicion_anticipo_default']) ? trim((string)$datos['condicion_anticipo_default']) : (string)($empresaActual['condicion_anticipo_default'] ?? '60%'));

            $condSaldo = isset($datos['condiciones_comerciales']['saldo'])
                ? trim((string)$datos['condiciones_comerciales']['saldo'])
                : (isset($datos['condicion_saldo_default']) ? trim((string)$datos['condicion_saldo_default']) : (string)($empresaActual['condicion_saldo_default'] ?? '40%'));

            $condPlazo = isset($datos['condiciones_comerciales']['plazo_entrega'])
                ? trim((string)$datos['condiciones_comerciales']['plazo_entrega'])
                : (isset($datos['condicion_plazo_entrega_default']) ? trim((string)$datos['condicion_plazo_entrega_default']) : (string)($empresaActual['condicion_plazo_entrega_default'] ?? '45/60 DIAS'));

            $condValidez = isset($datos['condiciones_comerciales']['validez_oferta'])
                ? trim((string)$datos['condiciones_comerciales']['validez_oferta'])
                : (isset($datos['condicion_validez_default']) ? trim((string)$datos['condicion_validez_default']) : (string)($empresaActual['condicion_validez_default'] ?? '15 días'));

            $condAjuste = isset($datos['condiciones_comerciales']['clausula_ajuste'])
                ? trim((string)$datos['condiciones_comerciales']['clausula_ajuste'])
                : (isset($datos['condicion_clausula_ajuste_default']) ? trim((string)$datos['condicion_clausula_ajuste_default']) : (string)($empresaActual['condicion_clausula_ajuste_default'] ?? 'Índice C.A.C.'));

            // Observaciones
            $obsLines = [];
            if (isset($datos['condiciones_comerciales']['observaciones_default'])) {
                $rawObs = $datos['condiciones_comerciales']['observaciones_default'];
                $lines = is_array($rawObs) ? $rawObs : explode("\n", (string)$rawObs);
                $obsLines = array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
            } elseif (isset($datos['condicion_observaciones_default'])) {
                $rawObs = $datos['condicion_observaciones_default'];
                $lines = is_array($rawObs) ? $rawObs : explode("\n", (string)$rawObs);
                $obsLines = array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
            } elseif (!empty($empresaActual['condicion_observaciones_default'])) {
                $lines = explode("\n", (string)$empresaActual['condicion_observaciones_default']);
                $obsLines = array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
            }
            $condObservacionesTexto = implode("\n", $obsLines);

            $condicionesJson = json_encode([
                'anticipo' => $condAnticipo,
                'saldo' => $condSaldo,
                'plazo_entrega' => $condPlazo,
                'validez_oferta' => $condValidez,
                'clausula_ajuste' => $condAjuste,
                'observaciones_default' => $obsLines,
            ], JSON_UNESCAPED_UNICODE);

            // =========================================================================
            // B. PREPARACIÓN DE DATOS VISUALES (TABLA `empresa_configuracion`)
            // =========================================================================
            $logoLogin = (string)($cfgActual['logo_login_path'] ?? '');
            if (!empty($datos['eliminar_logo_login'])) {
                $logoLogin = '';
            } elseif (isset($datos['logo_login_path']) && trim((string)$datos['logo_login_path']) !== '') {
                $logoLogin = trim((string)$datos['logo_login_path']);
            } elseif (isset($datos['logo_login']) && trim((string)$datos['logo_login']) !== '') {
                $logoLogin = trim((string)$datos['logo_login']);
            }

            $favicon = (string)($cfgActual['favicon_path'] ?? '');
            if (!empty($datos['eliminar_favicon'])) {
                $favicon = '';
            } elseif (isset($datos['favicon_path']) && trim((string)$datos['favicon_path']) !== '') {
                $favicon = trim((string)$datos['favicon_path']);
            } elseif (isset($datos['favicon']) && trim((string)$datos['favicon']) !== '') {
                $favicon = trim((string)$datos['favicon']);
            }

            $colorPrimario = $datos['theme']['color_primario'] ?? ($datos['color_primario'] ?? ($cfgActual['color_primario'] ?? '#d97706'));
            $colorPrimario = self::sanitizarHexColor((string)$colorPrimario, '#d97706');

            $colorSecundario = $datos['theme']['color_secundario']
                ?? ($datos['theme']['color_primario_hover']
                ?? ($datos['color_secundario']
                ?? ($datos['color_primario_hover']
                ?? ($cfgActual['color_secundario'] ?? '#334155'))));
            $colorSecundario = self::sanitizarHexColor((string)$colorSecundario, '#334155');

            $colorAccent = $datos['theme']['color_accent'] ?? ($datos['color_accent'] ?? ($cfgActual['color_accent'] ?? '#f59e0b'));
            $colorAccent = self::sanitizarHexColor((string)$colorAccent, '#f59e0b');

            $colorGold = $datos['theme']['color_gold'] ?? ($datos['color_gold'] ?? ($cfgActual['color_gold'] ?? '#fbbf24'));
            $colorGold = self::sanitizarHexColor((string)$colorGold, '#fbbf24');

            $sidebarBg = $datos['theme']['sidebar_bg'] ?? ($datos['sidebar_bg'] ?? ($cfgActual['sidebar_bg'] ?? '#14171a'));
            $sidebarBg = self::sanitizarHexColor((string)$sidebarBg, '#14171a');

            // =========================================================================
            // C. EJECUCIÓN TRANSACCIONAL ATÓMICA
            // =========================================================================
            Connection::beginTransaction();

            try {
                // 1. Persistir datos institucionales y comerciales en `empresas`
                $sqlEmpresa = "UPDATE `empresas` SET
                    `nombre_fantasia` = :nombre_fantasia,
                    `nombre_corto` = :nombre_corto,
                    `slogan` = :slogan,
                    `razon_social` = :razon_social,
                    `cuit` = :cuit,
                    `condicion_iva` = :condicion_iva,
                    `iibb` = :iibb,
                    `inicio_actividades` = :inicio_actividades,
                    `direccion` = :direccion,
                    `localidad` = :localidad,
                    `provincia` = :provincia,
                    `codigo_postal` = :codigo_postal,
                    `telefono` = :telefono,
                    `email` = :email,
                    `web` = :web,
                    `logo_path` = :logo_path,
                    `moneda` = :moneda,
                    `simbolo_moneda` = :simbolo_moneda,
                    `condicion_anticipo_default` = :condicion_anticipo,
                    `condicion_saldo_default` = :condicion_saldo,
                    `condicion_plazo_entrega_default` = :condicion_plazo,
                    `condicion_validez_default` = :condicion_validez,
                    `condicion_clausula_ajuste_default` = :condicion_ajuste,
                    `condicion_observaciones_default` = :condicion_observaciones,
                    `condiciones_comerciales_default_json` = :condiciones_json,
                    `updated_at` = NOW()
                WHERE `id` = :id";

                $stmtUpdEmpresa = $pdo->prepare($sqlEmpresa);
                $stmtUpdEmpresa->execute([
                    'id' => $empresaId,
                    'nombre_fantasia' => $nombreFantasia,
                    'nombre_corto' => $nombreCorto,
                    'slogan' => $slogan,
                    'razon_social' => $razonSocial,
                    'cuit' => $cuit,
                    'condicion_iva' => $condicionIva,
                    'iibb' => $iibb,
                    'inicio_actividades' => $inicioActividades,
                    'direccion' => $direccion,
                    'localidad' => $localidad,
                    'provincia' => $provincia,
                    'codigo_postal' => $codigoPostal,
                    'telefono' => $telefono,
                    'email' => $email,
                    'web' => $web,
                    'logo_path' => $logoPath,
                    'moneda' => $moneda,
                    'simbolo_moneda' => $simboloMoneda,
                    'condicion_anticipo' => $condAnticipo,
                    'condicion_saldo' => $condSaldo,
                    'condicion_plazo' => $condPlazo,
                    'condicion_validez' => $condValidez,
                    'condicion_ajuste' => $condAjuste,
                    'condicion_observaciones' => $condObservacionesTexto,
                    'condiciones_json' => $condicionesJson,
                ]);

                // 2. Persistir configuración visual en `empresa_configuracion`
                $sqlCfg = "INSERT INTO `empresa_configuracion` (
                    `empresa_id`, `logo_login_path`, `favicon_path`,
                    `color_primario`, `color_secundario`, `color_accent`, `color_gold`, `sidebar_bg`,
                    `created_at`, `updated_at`
                ) VALUES (
                    :empresa_id, :logo_login_path, :favicon_path,
                    :color_primario, :color_secundario, :color_accent, :color_gold, :sidebar_bg,
                    NOW(), NOW()
                ) ON DUPLICATE KEY UPDATE
                    `logo_login_path` = VALUES(`logo_login_path`),
                    `favicon_path` = VALUES(`favicon_path`),
                    `color_primario` = VALUES(`color_primario`),
                    `color_secundario` = VALUES(`color_secundario`),
                    `color_accent` = VALUES(`color_accent`),
                    `color_gold` = VALUES(`color_gold`),
                    `sidebar_bg` = VALUES(`sidebar_bg`),
                    `updated_at` = NOW()";

                $stmtUpdCfg = $pdo->prepare($sqlCfg);
                $stmtUpdCfg->execute([
                    'empresa_id' => $empresaId,
                    'logo_login_path' => $logoLogin,
                    'favicon_path' => $favicon,
                    'color_primario' => $colorPrimario,
                    'color_secundario' => $colorSecundario,
                    'color_accent' => $colorAccent,
                    'color_gold' => $colorGold,
                    'sidebar_bg' => $sidebarBg,
                ]);

                // COMMIT
                Connection::commit();

                // Limpiar caché en memoria del CompanyManager
                CompanyManager::reset();
                if (function_exists('company')) {
                    company(reload: true);
                }

                return true;
            } catch (Throwable $e) {
                Connection::rollBack();
                return false;
            }
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Sanitiza y normaliza códigos hexadecimales de color (ej. #d97706, #d97706ff -> #d97706, #fff -> #ffffff).
     */
    public static function sanitizarHexColor(?string $color, string $default): string
    {
        if ($color === null) {
            return $default;
        }
        $c = trim($color);
        if ($c === '') {
            return $default;
        }
        // Soporta #rrggbbaa (8 dígitos) -> extrae #rrggbb
        if (preg_match('/^#?([a-fA-F0-9]{6})([a-fA-F0-9]{2})?$/', $c, $m)) {
            return '#' . strtolower($m[1]);
        }
        // Soporta #rgb (3 dígitos) -> expande a #rrggbb
        if (preg_match('/^#?([a-fA-F0-9]{3})$/', $c, $m)) {
            return '#' . strtolower($m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2]);
        }
        return $default;
    }
}
