<?php

declare(strict_types=1);

namespace Database\Importers;

use PDO;
use RuntimeException;

/**
 * EmpresaImporter
 *
 * Importa los datos de configuración de empresa desde `config/company.php` hacia:
 * - `empresas` (identidad comercial y fiscal)
 * - `empresa_configuracion` (parámetros visuales y de UI)
 */
class EmpresaImporter
{
    private PDO $pdo;
    private string $configPath;

    public function __construct(PDO $pdo, ?string $configPath = null)
    {
        $this->pdo = $pdo;
        $this->configPath = $configPath ?? (dirname(__DIR__, 2) . '/config/company.php');
    }

    /**
     * @return array{fuente: int, importados: int, coincidencias: int, diferencias: int, rechazados: int, transformaciones: array<string>}
     */
    public function import(): array
    {
        if (!file_exists($this->configPath)) {
            throw new RuntimeException("Archivo de configuración de empresa no encontrado: {$this->configPath}");
        }

        $cfg = include $this->configPath;
        if (!is_array($cfg)) {
            throw new RuntimeException("El archivo config/company.php no retorna un array válido.");
        }

        $stats = [
            'fuente' => 1,
            'importados' => 0,
            'coincidencias' => 0,
            'diferencias' => 0,
            'rechazados' => 0,
            'transformaciones' => [
                'Separación de identidad (empresas) vs UI (empresa_configuracion)',
                'Mapeo de theme.color_gold a empresa_configuracion.color_gold'
            ],
        ];

        // 1. Identidad comercial y fiscal -> empresas
        $condicionesCfg = isset($cfg['condiciones_comerciales']) && is_array($cfg['condiciones_comerciales'])
            ? $cfg['condiciones_comerciales']
            : [];
        $condicionesJson = !empty($condicionesCfg)
            ? json_encode($condicionesCfg, JSON_UNESCAPED_UNICODE)
            : null;

        $anticipoDefault = $condicionesCfg['anticipo'] ?? null;
        $saldoDefault = $condicionesCfg['saldo'] ?? null;
        $plazoDefault = $condicionesCfg['plazo_entrega'] ?? null;
        $validezDefault = $condicionesCfg['validez_oferta'] ?? ($condicionesCfg['validez'] ?? null);
        $clausulaDefault = $condicionesCfg['clausula_ajuste'] ?? null;
        $obsDefault = !empty($condicionesCfg['observaciones_default'])
            ? (is_array($condicionesCfg['observaciones_default']) ? implode("\n", $condicionesCfg['observaciones_default']) : (string)$condicionesCfg['observaciones_default'])
            : null;

        // Comprobar si existe empresa con ID 1 o por nombre de fantasía
        $stmtCheck = $this->pdo->query("SELECT id FROM empresas WHERE id = 1 LIMIT 1");
        $empresaId = $stmtCheck->fetchColumn();

        if ($empresaId !== false) {
            $sqlEmpresa = "UPDATE `empresas` SET
                `nombre_fantasia` = :nombre_fantasia,
                `nombre_corto` = :nombre_corto,
                `slogan` = :slogan,
                `razon_social` = :razon_social,
                `cuit` = :cuit,
                `condicion_iva` = :condicion_iva,
                `telefono` = :telefono,
                `email` = :email,
                `web` = :web,
                `direccion` = :direccion,
                `localidad` = :localidad,
                `provincia` = :provincia,
                `codigo_postal` = :codigo_postal,
                `pais` = :pais,
                `logo_path` = :logo_path,
                `moneda` = :moneda,
                `simbolo_moneda` = :simbolo_moneda,
                `condiciones_comerciales_default_json` = :condiciones_comerciales_default_json,
                `condicion_anticipo_default` = :condicion_anticipo_default,
                `condicion_saldo_default` = :condicion_saldo_default,
                `condicion_plazo_entrega_default` = :condicion_plazo_entrega_default,
                `condicion_validez_default` = :condicion_validez_default,
                `condicion_clausula_ajuste_default` = :condicion_clausula_ajuste_default,
                `condicion_observaciones_default` = :condicion_observaciones_default,
                `activo` = 1
            WHERE `id` = :id";

            $stmtEmp = $this->pdo->prepare($sqlEmpresa);
            $stmtEmp->execute([
                'id' => (int)$empresaId,
                'nombre_fantasia' => $cfg['nombre_comercial'] ?? 'Murano Proyectos',
                'nombre_corto' => $cfg['nombre_corto'] ?? 'Murano',
                'slogan' => $cfg['slogan'] ?? null,
                'razon_social' => $cfg['razon_social'] ?? null,
                'cuit' => $cfg['cuit'] ?? null,
                'condicion_iva' => 'Responsable Inscripto',
                'telefono' => $cfg['telefono'] ?? null,
                'email' => $cfg['email'] ?? null,
                'web' => $cfg['web'] ?? null,
                'direccion' => $cfg['direccion'] ?? null,
                'localidad' => $cfg['localidad'] ?? null,
                'provincia' => $cfg['provincia'] ?? null,
                'codigo_postal' => $cfg['codigo_postal'] ?? null,
                'pais' => 'Argentina',
                'logo_path' => $cfg['logo'] ?? null,
                'moneda' => $cfg['moneda'] ?? 'ARS',
                'simbolo_moneda' => $cfg['simbolo_moneda'] ?? '$',
                'condiciones_comerciales_default_json' => $condicionesJson,
                'condicion_anticipo_default' => $anticipoDefault,
                'condicion_saldo_default' => $saldoDefault,
                'condicion_plazo_entrega_default' => $plazoDefault,
                'condicion_validez_default' => $validezDefault,
                'condicion_clausula_ajuste_default' => $clausulaDefault,
                'condicion_observaciones_default' => $obsDefault,
            ]);
            $stats['coincidencias']++;
        } else {
            $sqlEmpresa = "INSERT INTO `empresas` (
                `id`,
                `nombre_fantasia`,
                `nombre_corto`,
                `slogan`,
                `razon_social`,
                `cuit`,
                `condicion_iva`,
                `telefono`,
                `email`,
                `web`,
                `direccion`,
                `localidad`,
                `provincia`,
                `codigo_postal`,
                `pais`,
                `logo_path`,
                `moneda`,
                `simbolo_moneda`,
                `condiciones_comerciales_default_json`,
                `condicion_anticipo_default`,
                `condicion_saldo_default`,
                `condicion_plazo_entrega_default`,
                `condicion_validez_default`,
                `condicion_clausula_ajuste_default`,
                `condicion_observaciones_default`,
                `activo`
            ) VALUES (
                1,
                :nombre_fantasia,
                :nombre_corto,
                :slogan,
                :razon_social,
                :cuit,
                :condicion_iva,
                :telefono,
                :email,
                :web,
                :direccion,
                :localidad,
                :provincia,
                :codigo_postal,
                :pais,
                :logo_path,
                :moneda,
                :simbolo_moneda,
                :condiciones_comerciales_default_json,
                :condicion_anticipo_default,
                :condicion_saldo_default,
                :condicion_plazo_entrega_default,
                :condicion_validez_default,
                :condicion_clausula_ajuste_default,
                :condicion_observaciones_default,
                1
            )";

            $stmtEmp = $this->pdo->prepare($sqlEmpresa);
            $stmtEmp->execute([
                'nombre_fantasia' => $cfg['nombre_comercial'] ?? 'Murano Proyectos',
                'nombre_corto' => $cfg['nombre_corto'] ?? 'Murano',
                'slogan' => $cfg['slogan'] ?? null,
                'razon_social' => $cfg['razon_social'] ?? null,
                'cuit' => $cfg['cuit'] ?? null,
                'condicion_iva' => 'Responsable Inscripto',
                'telefono' => $cfg['telefono'] ?? null,
                'email' => $cfg['email'] ?? null,
                'web' => $cfg['web'] ?? null,
                'direccion' => $cfg['direccion'] ?? null,
                'localidad' => $cfg['localidad'] ?? null,
                'provincia' => $cfg['provincia'] ?? null,
                'codigo_postal' => $cfg['codigo_postal'] ?? null,
                'pais' => 'Argentina',
                'logo_path' => $cfg['logo'] ?? null,
                'moneda' => $cfg['moneda'] ?? 'ARS',
                'simbolo_moneda' => $cfg['simbolo_moneda'] ?? '$',
                'condiciones_comerciales_default_json' => $condicionesJson,
                'condicion_anticipo_default' => $anticipoDefault,
                'condicion_saldo_default' => $saldoDefault,
                'condicion_plazo_entrega_default' => $plazoDefault,
                'condicion_validez_default' => $validezDefault,
                'condicion_clausula_ajuste_default' => $clausulaDefault,
                'condicion_observaciones_default' => $obsDefault,
            ]);
            $empresaId = 1;
            $stats['importados']++;
        }

        // 2. Configuración Visual -> empresa_configuracion
        $sqlCfg = "INSERT INTO `empresa_configuracion` (
            `empresa_id`,
            `logo_login_path`,
            `favicon_path`,
            `color_primario`,
            `color_secundario`,
            `color_accent`,
            `color_gold`,
            `sidebar_bg`
        ) VALUES (
            :empresa_id,
            :logo_login_path,
            :favicon_path,
            :color_primario,
            :color_secundario,
            :color_accent,
            :color_gold,
            :sidebar_bg
        ) ON DUPLICATE KEY UPDATE
            `logo_login_path` = VALUES(`logo_login_path`),
            `favicon_path` = VALUES(`favicon_path`),
            `color_primario` = VALUES(`color_primario`),
            `color_secundario` = VALUES(`color_secundario`),
            `color_accent` = VALUES(`color_accent`),
            `color_gold` = VALUES(`color_gold`),
            `sidebar_bg` = VALUES(`sidebar_bg`)";

        $stmtCfg = $this->pdo->prepare($sqlCfg);
        $stmtCfg->execute([
            'empresa_id' => (int)$empresaId,
            'logo_login_path' => $cfg['logo_login'] ?? null,
            'favicon_path' => $cfg['favicon'] ?? null,
            'color_primario' => $cfg['theme']['color_primario'] ?? '#d97706',
            'color_secundario' => $cfg['theme']['color_secundario'] ?? ($cfg['theme']['color_primario_hover'] ?? '#334155'),
            'color_accent' => $cfg['theme']['color_accent'] ?? '#f59e0b',
            'color_gold' => $cfg['theme']['color_gold'] ?? '#fbbf24',
            'sidebar_bg' => $cfg['theme']['sidebar_bg'] ?? '#14171a',
        ]);

        return $stats;
    }
}
