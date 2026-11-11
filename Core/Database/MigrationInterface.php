<?php

declare(strict_types=1);

namespace App\Core\Database;

use PDO;

/**
 * Contrato base para migraciones versionadas en Sistema_GestionV1.
 */
interface MigrationInterface
{
    /**
     * Aplica la migración hacia adelante.
     */
    public function up(PDO $pdo): void;

    /**
     * Revierte la migración (rollback).
     */
    public function down(PDO $pdo): void;
}
