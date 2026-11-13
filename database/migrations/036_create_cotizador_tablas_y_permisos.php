<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 036: Estructura, Tablas Independientes y Permisos del Módulo Cotizador (MuranoV2).
 *
 * Implementa:
 * 1. Tabla `cotizador_tarifas`: Catálogo independiente de coeficientes, precios unitarios variables y modelos.
 *    - Líneas de aluminio (Herrero, Módena, A30) con coeficientes B y A precargados y precio_unitario (precio_kg) editable.
 *    - Vidrios y espejos por m² con tarifas editables.
 *    - Mosquiteros: perfil por ml y tela por m².
 *    - Mamparas: modelos estandarizados a precio fijo.
 *    - Servicios: flete, colocación y desmontaje.
 * 2. Tabla `cotizador_numerador`: Correlativo comercial atómico e independiente para cotizaciones (COT-00001).
 * 3. Tabla `cotizaciones`: Encabezado de cotizaciones, estados, cliente, usuario, totales y snapshot_tarifas inmutable.
 * 4. Tabla `cotizacion_items`: Desglose de ítems cotizados con medidas (mm y m), desglose de cálculo y subtotales.
 * 5. Catálogo de Permisos RBAC para el módulo Cotizador y asignación a roles `admin` y `ventas`.
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Módulo Cotizador - Estructura, Tarifas y Permisos';
    }

    public function getDescription(): string
    {
        return 'Crea las tablas independientes para cotizador_tarifas, cotizador_numerador, cotizaciones, cotizacion_items y permisos RBAC del Cotizador.';
    }

    public function getImpact(): string
    {
        return 'Bajo';
    }

    /**
     * @return array<int, string>
     */
    public function getChanges(): array
    {
        return [
            'Crear tabla cotizador_tarifas con coeficientes B/A independientes y precios editables',
            'Crear tabla cotizador_numerador para correlatividad exclusiva de cotizaciones',
            'Crear tabla cotizaciones con soporte de estados, snapshot inmutable y enlace a presupuestos',
            'Crear tabla cotizacion_items con desglose por ítem cotizado',
            'Registrar los 5 permisos RBAC del módulo cotizador y vincular con roles admin y ventas',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            'No modifica tablas existentes de presupuestos, ventas, stock ni articulos.',
            'Numeración totalmente desacoplada de presupuestos_numerador.',
            'Idempotente: emplea CREATE TABLE IF NOT EXISTS e INSERT IGNORE.',
        ];
    }

    public function up(PDO $pdo): void
    {
        // 1. TABLA DE TARIFAS INDEPENDIENTES
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cotizador_tarifas` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `categoria` ENUM('aluminio', 'vidrio', 'espejo', 'mosquitero', 'mampara', 'servicio') NOT NULL,
            `codigo` VARCHAR(50) NOT NULL,
            `nombre` VARCHAR(150) NOT NULL,
            `descripcion` VARCHAR(255) NULL,
            `precio_unitario` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `coeficiente_b` DECIMAL(8,4) NULL DEFAULT NULL,
            `coeficiente_a` DECIMAL(8,4) NULL DEFAULT NULL,
            `unidad_medida` VARCHAR(20) NOT NULL DEFAULT 'u',
            `parametros_json` LONGTEXT NULL,
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            `orden` INT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cot_tarifa` (`empresa_id`, `categoria`, `codigo`),
            KEY `idx_cot_tarifa_cat` (`categoria`, `activo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 2. TABLA DE NUMERACIÓN EXCLUSIVA DE COTIZACIONES
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cotizador_numerador` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `ultimo_numero` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cot_numerador_empresa` (`empresa_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("INSERT IGNORE INTO `cotizador_numerador` (`id`, `empresa_id`, `ultimo_numero`) VALUES (1, 1, 0)");

        // 3. TABLA DE COTIZACIONES
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cotizaciones` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `empresa_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
            `numero` VARCHAR(50) NOT NULL,
            `cliente_id` BIGINT UNSIGNED NULL,
            `cliente_nombre` VARCHAR(150) NOT NULL,
            `cliente_telefono` VARCHAR(50) NULL,
            `cliente_email` VARCHAR(150) NULL,
            `cliente_direccion` VARCHAR(255) NULL,
            `cliente_cuit_dni` VARCHAR(30) NULL,
            `usuario_id` BIGINT UNSIGNED NULL,
            `usuario_nombre` VARCHAR(100) NOT NULL,
            `estado` ENUM('borrador', 'guardada', 'enviada', 'convertida', 'anulada') NOT NULL DEFAULT 'borrador',
            `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `descuento_porcentaje` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `descuento_monto` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `observaciones` TEXT NULL,
            `validez_dias` INT UNSIGNED NOT NULL DEFAULT 7,
            `token_publico` VARCHAR(64) NOT NULL,
            `snapshot_tarifas_json` LONGTEXT NULL,
            `presupuesto_id` VARCHAR(50) NULL,
            `convertido_el` DATETIME NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_cotizaciones_numero` (`numero`),
            UNIQUE KEY `uq_cotizaciones_token` (`token_publico`),
            KEY `idx_cotizaciones_cliente` (`cliente_id`),
            KEY `idx_cotizaciones_estado` (`estado`),
            KEY `idx_cotizaciones_fecha` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 4. TABLA DE ÍTEMS DE COTIZACIÓN
        $pdo->exec("CREATE TABLE IF NOT EXISTS `cotizacion_items` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `cotizacion_id` BIGINT UNSIGNED NOT NULL,
            `tipo_producto` ENUM('ventana', 'vidrio', 'espejo', 'mosquitero', 'mampara', 'servicio') NOT NULL,
            `descripcion` VARCHAR(255) NOT NULL,
            `cantidad` INT UNSIGNED NOT NULL DEFAULT 1,
            `ancho_mm` INT UNSIGNED NULL,
            `alto_mm` INT UNSIGNED NULL,
            `ancho_m` DECIMAL(8,4) NULL,
            `alto_m` DECIMAL(8,4) NULL,
            `precio_unitario` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `parametros_calculo_json` LONGTEXT NULL,
            `orden` INT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_cot_items_cotizacion` (`cotizacion_id`),
            CONSTRAINT `fk_cot_items_cotizacion` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 5. SIEMBRA DE TARIFAS BASE (COEFICIENTES INDEPENDIENTES Y PRECIOS EDITABLES EN $0.00)
        $tarifas = [
            // Aluminio (Coeficientes B y A fijos e independientes, precio_unitario es el precio_kg editable en mostrador)
            ['cat' => 'aluminio', 'cod' => 'herrero', 'nom' => 'Línea Herrero', 'desc' => 'Aluminio estándar liviano. Coef: B 3.20 kg/m | A 4.40 kg/m', 'pu' => 0.00, 'cb' => 3.2000, 'ca' => 4.4000, 'u' => 'kg', 'ord' => 1],
            ['cat' => 'aluminio', 'cod' => 'modena',  'nom' => 'Línea Módena',  'desc' => 'Aluminio de media prestación. Coef: B 4.40 kg/m | A 6.50 kg/m', 'pu' => 0.00, 'cb' => 4.4000, 'ca' => 6.5000, 'u' => 'kg', 'ord' => 2],
            ['cat' => 'aluminio', 'cod' => 'a30',     'nom' => 'Línea A30',     'desc' => 'Aluminio de alta prestación. Coef: B 6.50 kg/m | A 8.20 kg/m', 'pu' => 0.00, 'cb' => 6.5000, 'ca' => 8.2000, 'u' => 'kg', 'ord' => 3],

            // Vidrios (Precio por m² configurable)
            ['cat' => 'vidrio', 'cod' => 'float_4',     'nom' => 'Float 4 mm',       'desc' => 'Vidrio simple incoloro 4 mm', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 10],
            ['cat' => 'vidrio', 'cod' => 'float_5',     'nom' => 'Float 5 mm',       'desc' => 'Vidrio simple incoloro 5 mm', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 11],
            ['cat' => 'vidrio', 'cod' => 'laminado_33', 'nom' => 'Laminado 3+3 mm',  'desc' => 'Vidrio de seguridad laminado', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 12],
            ['cat' => 'vidrio', 'cod' => 'laminado_44', 'nom' => 'Laminado 4+4 mm',  'desc' => 'Vidrio de seguridad laminado', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 13],
            ['cat' => 'vidrio', 'cod' => 'laminado_55', 'nom' => 'Laminado 5+5 mm',  'desc' => 'Vidrio de seguridad laminado alta resistencia', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 14],
            ['cat' => 'vidrio', 'cod' => 'templado_6',  'nom' => 'Templado 6 mm',    'desc' => 'Vidrio templado de seguridad', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 15],
            ['cat' => 'vidrio', 'cod' => 'templado_8',  'nom' => 'Templado 8 mm',    'desc' => 'Vidrio templado de seguridad', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 16],
            ['cat' => 'vidrio', 'cod' => 'templado_10', 'nom' => 'Templado 10 mm',   'desc' => 'Vidrio templado de seguridad para frentes y puertas', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 17],
            ['cat' => 'vidrio', 'cod' => 'dvh_standard','nom' => 'DVH Standard (4/9/4)', 'desc' => 'Doble Vidriado Hermético con cámara de aire', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 18],

            // Espejos (Precio por m² y adicionales de terminación)
            ['cat' => 'espejo', 'cod' => 'espejo_4',       'nom' => 'Espejo 4 mm',       'desc' => 'Cristal espejado de 4 mm 1ra calidad', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 20],
            ['cat' => 'espejo', 'cod' => 'espejo_6',       'nom' => 'Espejo 6 mm',       'desc' => 'Cristal espejado de 6 mm para grandes dimensiones', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 21],
            ['cat' => 'espejo', 'cod' => 'espejo_pulido',  'nom' => 'Pulido de bordes', 'desc' => 'Canto pulido a máquina por metro lineal', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'ml', 'ord' => 22],
            ['cat' => 'espejo', 'cod' => 'espejo_biselado','nom' => 'Biselado',         'desc' => 'Bisel decorativo perimetral por metro lineal', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'ml', 'ord' => 23],

            // Mosquiteros (Perfil por ml y tela por m²)
            ['cat' => 'mosquitero', 'cod' => 'perfil_mosquitero', 'nom' => 'Perfil mosquitero perimetral', 'desc' => 'Perfil perimetral de aluminio por metro lineal', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'ml', 'ord' => 30],
            ['cat' => 'mosquitero', 'cod' => 'tela_mosquitera',   'nom' => 'Tela mosquitera',              'desc' => 'Tela de fibra de vidrio / aluminio por metro cuadrado', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 31],

            // Mamparas (Modelos estandarizados a precio fijo)
            ['cat' => 'mampara', 'cod' => 'mampara_rebatible', 'nom' => 'Mampara Rebatible', 'desc' => 'Mampara rebatible de 1 hoja con perfiles de ajuste', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'u', 'ord' => 40],
            ['cat' => 'mampara', 'cod' => 'mampara_fija',      'nom' => 'Mampara Fija',      'desc' => 'Paño fijo de cristal templado', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'u', 'ord' => 41],
            ['cat' => 'mampara', 'cod' => 'mampara_corrediza', 'nom' => 'Mampara Corrediza', 'desc' => 'Sistema corredizo de 2 hojas (fijo + móvil)', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'u', 'ord' => 42],

            // Servicios opcionales
            ['cat' => 'servicio', 'cod' => 'flete',      'nom' => 'Flete / Transporte',  'desc' => 'Envío y entrega de materiales en obra o domicilio', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'servicio', 'ord' => 50],
            ['cat' => 'servicio', 'cod' => 'colocacion', 'nom' => 'Colocación en Obra',  'desc' => 'Instalación y sellado profesional de carpinterías', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'servicio', 'ord' => 51],
            ['cat' => 'servicio', 'cod' => 'desmontaje', 'nom' => 'Desmontaje de Aberturas', 'desc' => 'Retiro de aberturas o cristales preexistentes', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'servicio', 'ord' => 52],
        ];

        $stmtTar = $pdo->prepare("INSERT IGNORE INTO `cotizador_tarifas` 
            (`empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `orden`) 
            VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($tarifas as $t) {
            $stmtTar->execute([
                $t['cat'],
                $t['cod'],
                $t['nom'],
                $t['desc'],
                $t['pu'],
                $t['cb'],
                $t['ca'],
                $t['u'],
                $t['ord'],
            ]);
        }

        // 6. CATÁLOGO DE PERMISOS RBAC PARA EL MÓDULO COTIZADOR
        $permisos = [
            ['codigo' => 'cotizador.ver',       'modulo' => 'cotizador', 'desc' => 'Ver pantalla de mostrador y consultar cotizaciones'],
            ['codigo' => 'cotizador.crear',     'modulo' => 'cotizador', 'desc' => 'Calcular, generar y guardar cotizaciones en mostrador'],
            ['codigo' => 'cotizador.editar',    'modulo' => 'cotizador', 'desc' => 'Editar o modificar cotizaciones existentes'],
            ['codigo' => 'cotizador.precios',   'modulo' => 'cotizador', 'desc' => 'Administrar tarifas comerciales y precios de líneas'],
            ['codigo' => 'cotizador.convertir', 'modulo' => 'cotizador', 'desc' => 'Convertir cotizaciones formalmente a Presupuestos'],
        ];

        $stmtPerm = $pdo->prepare("INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`) VALUES (?, ?, ?)");
        foreach ($permisos as $p) {
            $stmtPerm->execute([$p['codigo'], $p['modulo'], $p['desc']]);
        }

        // 7. ASIGNACIÓN DE PERMISOS A ROLES
        $adminRolId = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'admin' LIMIT 1")->fetchColumn();
        if ($adminRolId !== false) {
            $pdo->exec("INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
                SELECT {$adminRolId}, id FROM `permisos` WHERE `modulo` = 'cotizador'");
        }

        $ventasRolId = $pdo->query("SELECT id FROM `roles` WHERE `codigo` = 'ventas' LIMIT 1")->fetchColumn();
        if ($ventasRolId !== false) {
            $stmtVentas = $pdo->prepare("INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
                SELECT ?, id FROM `permisos` WHERE `codigo` IN ('cotizador.ver', 'cotizador.crear', 'cotizador.editar', 'cotizador.convertir')");
            $stmtVentas->execute([(int)$ventasRolId]);
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `cotizacion_items`");
        $pdo->exec("DROP TABLE IF EXISTS `cotizaciones`");
        $pdo->exec("DROP TABLE IF EXISTS `cotizador_numerador`");
        $pdo->exec("DROP TABLE IF EXISTS `cotizador_tarifas`");
        $pdo->exec("DELETE FROM `rol_permisos` WHERE `permiso_id` IN (SELECT id FROM `permisos` WHERE `modulo` = 'cotizador')");
        $pdo->exec("DELETE FROM `permisos` WHERE `modulo` = 'cotizador'");
    }
};
