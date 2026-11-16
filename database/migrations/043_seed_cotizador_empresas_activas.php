<?php

declare(strict_types=1);

use App\Core\Database\DescriptiveMigrationInterface;

/**
 * Migración 043: Inicialización idempotente del Cotizador para empresas activas.
 *
 * Corrige el desfase histórico de las migraciones 036 y 037 (que sembraron
 * tarifas base y numerador únicamente para empresa_id = 1) asegurando que toda
 * empresa activa disponga de:
 * - Las 26 tarifas plantilla predeterminadas de 036 + espejo_marco de 040 (sin sobrescribir existentes).
 * - La configuración base en `cotizador_config` (`aluminio_precio_base`, `aluminio_indice_aumento`).
 * - Su registro inicial en `cotizador_numerador` (sin reiniciar correlativos existentes).
 */
return new class implements DescriptiveMigrationInterface {
    public function getTitle(): string
    {
        return 'Cotizador - Inicialización idempotente para empresas activas';
    }

    public function getDescription(): string
    {
        return 'Siembra tarifas plantilla, configuración base y numerador del Cotizador para toda empresa activa que carezca de ellos, sin sobrescribir datos existentes.';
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
            'Detectar empresas activas desde la tabla `empresas` sin identificadores fijos.',
            'Insertar con INSERT IGNORE las tarifas plantilla predeterminadas en `cotizador_tarifas` para cada empresa activa.',
            'Insertar con INSERT IGNORE la configuración inicial en `cotizador_config` para cada empresa activa.',
            'Crear el registro inicial en `cotizador_numerador` (ultimo_numero = 0) solo si la empresa no posee correlativo.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getSafeNotes(): array
    {
        return [
            '100% idempotente: no sobrescribe precios comerciales, configuraciones ni numeradores existentes.',
            'No copia tarifas comerciales particulares de otra empresa; utiliza exclusivamente la plantilla base oficial de las migraciones 036, 037 y 040.',
            'Preserva cotizaciones, presupuestos, ventas y movimientos financieros históricos.',
        ];
    }

    public function up(PDO $pdo): void
    {
        $empIds = $pdo->query("SELECT `id` FROM `empresas` WHERE `activo` = 1 ORDER BY `id` ASC")
            ->fetchAll(PDO::FETCH_COLUMN);

        if (empty($empIds)) {
            $empIds = $pdo->query("SELECT `id` FROM `empresas` ORDER BY `id` ASC")
                ->fetchAll(PDO::FETCH_COLUMN);
        }

        if (empty($empIds)) {
            return;
        }

        // Plantilla oficial predeterminada (migraciones 036 y 040), sin precios comerciales particulares
        $tarifasPlantilla = [
            // Aluminio
            ['cat' => 'aluminio', 'cod' => 'herrero', 'nom' => 'Línea Herrero', 'desc' => 'Aluminio estándar liviano. Coef: B 3.20 kg/m | A 4.40 kg/m', 'pu' => 0.00, 'cb' => 3.2000, 'ca' => 4.4000, 'u' => 'kg', 'ord' => 1],
            ['cat' => 'aluminio', 'cod' => 'modena',  'nom' => 'Línea Módena',  'desc' => 'Aluminio de media prestación. Coef: B 4.40 kg/m | A 6.50 kg/m', 'pu' => 0.00, 'cb' => 4.4000, 'ca' => 6.5000, 'u' => 'kg', 'ord' => 2],
            ['cat' => 'aluminio', 'cod' => 'a30',     'nom' => 'Línea A30',     'desc' => 'Aluminio de alta prestación. Coef: B 6.50 kg/m | A 8.20 kg/m', 'pu' => 0.00, 'cb' => 6.5000, 'ca' => 8.2000, 'u' => 'kg', 'ord' => 3],

            // Vidrios
            ['cat' => 'vidrio', 'cod' => 'float_4',      'nom' => 'Float 4 mm',            'desc' => 'Vidrio simple incoloro 4 mm', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 10],
            ['cat' => 'vidrio', 'cod' => 'float_5',      'nom' => 'Float 5 mm',            'desc' => 'Vidrio simple incoloro 5 mm', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 11],
            ['cat' => 'vidrio', 'cod' => 'laminado_33',  'nom' => 'Laminado 3+3 mm',       'desc' => 'Vidrio de seguridad laminado', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 12],
            ['cat' => 'vidrio', 'cod' => 'laminado_44',  'nom' => 'Laminado 4+4 mm',       'desc' => 'Vidrio de seguridad laminado', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 13],
            ['cat' => 'vidrio', 'cod' => 'laminado_55',  'nom' => 'Laminado 5+5 mm',       'desc' => 'Vidrio de seguridad laminado alta resistencia', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 14],
            ['cat' => 'vidrio', 'cod' => 'templado_6',   'nom' => 'Templado 6 mm',         'desc' => 'Vidrio templado de seguridad', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 15],
            ['cat' => 'vidrio', 'cod' => 'templado_8',   'nom' => 'Templado 8 mm',         'desc' => 'Vidrio templado de seguridad', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 16],
            ['cat' => 'vidrio', 'cod' => 'templado_10',  'nom' => 'Templado 10 mm',        'desc' => 'Vidrio templado de seguridad para frentes y puertas', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 17],
            ['cat' => 'vidrio', 'cod' => 'dvh_standard', 'nom' => 'DVH Standard (4/9/4)',  'desc' => 'Doble Vidriado Hermético con cámara de aire', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 18],

            // Espejos
            ['cat' => 'espejo', 'cod' => 'espejo_4',        'nom' => 'Espejo 4 mm',       'desc' => 'Cristal espejado de 4 mm 1ra calidad', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 20],
            ['cat' => 'espejo', 'cod' => 'espejo_6',        'nom' => 'Espejo 6 mm',       'desc' => 'Cristal espejado de 6 mm para grandes dimensiones', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 21],
            ['cat' => 'espejo', 'cod' => 'espejo_pulido',   'nom' => 'Pulido de bordes',  'desc' => 'Canto pulido a máquina por metro lineal', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'ml', 'ord' => 22],
            ['cat' => 'espejo', 'cod' => 'espejo_biselado', 'nom' => 'Biselado',          'desc' => 'Bisel decorativo perimetral por metro lineal', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'ml', 'ord' => 23],
            ['cat' => 'espejo', 'cod' => 'espejo_marco',    'nom' => 'Marco perimetral',  'desc' => 'Marco perimetral para espejos', 'pu' => 8500.00, 'cb' => null, 'ca' => null, 'u' => 'ml', 'ord' => 24],

            // Mosquiteros
            ['cat' => 'mosquitero', 'cod' => 'perfil_mosquitero', 'nom' => 'Perfil mosquitero perimetral', 'desc' => 'Perfil perimetral de aluminio por metro lineal', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'ml', 'ord' => 30],
            ['cat' => 'mosquitero', 'cod' => 'tela_mosquitera',   'nom' => 'Tela mosquitera',              'desc' => 'Tela de fibra de vidrio / aluminio por metro cuadrado', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'm2', 'ord' => 31],

            // Mamparas
            ['cat' => 'mampara', 'cod' => 'mampara_rebatible', 'nom' => 'Mampara Rebatible', 'desc' => 'Mampara rebatible de 1 hoja con perfiles de ajuste', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'u', 'ord' => 40],
            ['cat' => 'mampara', 'cod' => 'mampara_fija',      'nom' => 'Mampara Fija',      'desc' => 'Paño fijo de cristal templado', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'u', 'ord' => 41],
            ['cat' => 'mampara', 'cod' => 'mampara_corrediza', 'nom' => 'Mampara Corrediza', 'desc' => 'Sistema corredizo de 2 hojas (fijo + móvil)', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'u', 'ord' => 42],

            // Servicios
            ['cat' => 'servicio', 'cod' => 'flete',      'nom' => 'Flete / Transporte',      'desc' => 'Envío y entrega de materiales en obra o domicilio', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'servicio', 'ord' => 50],
            ['cat' => 'servicio', 'cod' => 'colocacion', 'nom' => 'Colocación en Obra',      'desc' => 'Instalación y sellado profesional de carpinterías', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'servicio', 'ord' => 51],
            ['cat' => 'servicio', 'cod' => 'desmontaje', 'nom' => 'Desmontaje de Aberturas', 'desc' => 'Retiro de aberturas o cristales preexistentes', 'pu' => 0.00, 'cb' => null, 'ca' => null, 'u' => 'servicio', 'ord' => 52],
        ];

        $stmtTar = $pdo->prepare("INSERT IGNORE INTO `cotizador_tarifas`
            (`empresa_id`, `categoria`, `codigo`, `nombre`, `descripcion`, `precio_unitario`, `coeficiente_b`, `coeficiente_a`, `unidad_medida`, `orden`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmtCfg = $pdo->prepare("INSERT IGNORE INTO `cotizador_config`
            (`empresa_id`, `clave`, `valor`)
            VALUES (?, ?, ?)");

        $stmtCheckNum = $pdo->prepare("SELECT COUNT(*) FROM `cotizador_numerador` WHERE `empresa_id` = ?");
        $stmtInsNum = $pdo->prepare("INSERT IGNORE INTO `cotizador_numerador` (`empresa_id`, `ultimo_numero`) VALUES (?, 0)");

        foreach ($empIds as $rawId) {
            $empresaId = (int)$rawId;
            if ($empresaId <= 0) {
                continue;
            }

            foreach ($tarifasPlantilla as $t) {
                $stmtTar->execute([
                    $empresaId,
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

            $stmtCfg->execute([$empresaId, 'aluminio_precio_base', '0.00']);
            $stmtCfg->execute([$empresaId, 'aluminio_indice_aumento', '0.00']);

            $stmtCheckNum->execute([$empresaId]);
            if ((int)$stmtCheckNum->fetchColumn() === 0) {
                $stmtInsNum->execute([$empresaId]);
            }
        }
    }

    public function down(PDO $pdo): void
    {
        // Migración de siembra idempotente: no elimina tarifas ni numeradores comerciales en rollback.
    }
};
