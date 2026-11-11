<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Database\Connection;
use PDO;

/**
 * Seeder inicial para registrar la empresa base en la base de datos a partir de config/company.php.
 */
class EmpresaSeeder
{
    public function run(?PDO $pdo = null): void
    {
        $pdo = $pdo ?? Connection::getPdo();

        $count = (int)$pdo->query("SELECT COUNT(*) FROM empresas")->fetchColumn();
        if ($count > 0) {
            // Ya existe al menos una empresa registrada
            return;
        }

        $companyConfigFile = dirname(__DIR__, 2) . '/config/company.php';
        $company = file_exists($companyConfigFile) ? (require $companyConfigFile) : [];

        $nombreFantasia = $company['nombre_comercial'] ?? $company['nombre_corto'] ?? 'Sistema de Gestión';
        $razonSocial = $company['razon_social'] ?? $nombreFantasia;
        $cuit = $company['cuit'] ?? '';
        $direccion = $company['direccion'] ?? '';
        $localidad = $company['localidad'] ?? '';
        $provincia = $company['provincia'] ?? '';
        $codigoPostal = $company['codigo_postal'] ?? '';
        $telefono = $company['telefono'] ?? '';
        $email = $company['email'] ?? '';
        $web = $company['web'] ?? '';
        $logo = $company['logo'] ?? '';
        $logoLogin = $company['logo_login'] ?? '';
        $favicon = $company['favicon'] ?? '';
        $moneda = $company['moneda'] ?? 'ARS';
        $simboloMoneda = $company['simbolo_moneda'] ?? '$';
        $colorPrimario = $company['theme']['color_primario'] ?? '#d97706';
        $colorSecundario = $company['theme']['color_primario_hover'] ?? '#b45309';
        $colorAccent = $company['theme']['color_accent'] ?? '#f59e0b';
        $sidebarBg = $company['theme']['sidebar_bg'] ?? '#14171a';
        $condicionesJson = !empty($company['condiciones_comerciales']) ? json_encode($company['condiciones_comerciales'], JSON_UNESCAPED_UNICODE) : null;

        $stmt = $pdo->prepare("INSERT INTO empresas (
            nombre_fantasia, razon_social, cuit, direccion, localidad, provincia, codigo_postal,
            telefono, email, web, logo_path, moneda, simbolo_moneda,
            condiciones_comerciales_default_json, activo
        ) VALUES (
            :nombre_fantasia, :razon_social, :cuit, :direccion, :localidad, :provincia, :codigo_postal,
            :telefono, :email, :web, :logo_path, :moneda, :simbolo_moneda,
            :condiciones_comerciales_json, 1
        )");

        $stmt->execute([
            ':nombre_fantasia' => $nombreFantasia,
            ':razon_social' => $razonSocial,
            ':cuit' => $cuit,
            ':direccion' => $direccion,
            ':localidad' => $localidad,
            ':provincia' => $provincia,
            ':codigo_postal' => $codigoPostal,
            ':telefono' => $telefono,
            ':email' => $email,
            ':web' => $web,
            ':logo_path' => $logo,
            ':moneda' => $moneda,
            ':simbolo_moneda' => $simboloMoneda,
            ':condiciones_comerciales_json' => $condicionesJson,
        ]);

        $empresaId = (int)$pdo->lastInsertId();

        $stmtCfg = $pdo->prepare("INSERT INTO empresa_configuracion (
            empresa_id, logo_login_path, favicon_path,
            color_primario, color_secundario, color_accent, color_gold, sidebar_bg
        ) VALUES (
            :empresa_id, :logo_login_path, :favicon_path,
            :color_primario, :color_secundario, :color_accent, :color_gold, :sidebar_bg
        ) ON DUPLICATE KEY UPDATE
            logo_login_path = VALUES(logo_login_path),
            favicon_path = VALUES(favicon_path),
            color_primario = VALUES(color_primario),
            color_secundario = VALUES(color_secundario),
            color_accent = VALUES(color_accent),
            color_gold = VALUES(color_gold),
            sidebar_bg = VALUES(sidebar_bg)");

        $stmtCfg->execute([
            ':empresa_id' => $empresaId,
            ':logo_login_path' => $logoLogin,
            ':favicon_path' => $favicon,
            ':color_primario' => $colorPrimario,
            ':color_secundario' => $colorSecundario,
            ':color_accent' => $colorAccent,
            ':color_gold' => $company['theme']['color_gold'] ?? '#fbbf24',
            ':sidebar_bg' => $sidebarBg,
        ]);
    }
}
