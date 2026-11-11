# Procedimiento de Instalación Limpia — Sistema_GestionV1

Este documento detalla el procedimiento oficial para desplegar **Sistema_GestionV1** en un hosting nuevo o compartido con una base de datos MySQL comenzando desde cero.

---

## Archivo Base Oficial
* **Ubicación:** `database/base/SistemaGestionV1_BASE_v1.sql` (y copia en raíz `dump_limpio_sistema_gestion_v1.sql`)
* **Contenido:**
  * Estructura completa de las 32 tablas con índices, claves foráneas y AUTO_INCREMENT inicializados.
  * Registro de las 33 migraciones existentes en `schema_migrations` con sus respectivos checksums SHA-256.
  * Empresa inicial ID 1 y configuración técnica/visual base.
  * Catálogo de 5 roles (`admin`, `ventas`, `taller`, `deposito`, `consulta`), 37 permisos y matriz RBAC.
  * Usuario administrador inicial (`admin` / `admin123`).
  * Cajas físicas (Caja 1 Mostrador) y categorías iniciales de tesorería del sistema.
  * **Cero datos operativos:** Sin clientes, sin presupuestos, sin artículos ni movimientos de stock o facturas.

---

## Pasos para la Instalación

### 1. Crear la Base de Datos MySQL vacía
Desde el panel de control del hosting (cPanel, Plesk, etc.):
* Ir a **Bases de datos MySQL**.
* Crear una nueva base de datos vacía (ejemplo: `muranopr_sistema`).
* Cotejamiento recomendado: `utf8mb4_unicode_ci` (o `utf8mb4_general_ci`).

### 2. Crear el Usuario MySQL y asignar Privilegios
* Crear un nuevo usuario MySQL con una contraseña segura (ejemplo: `muranopr_user`).
* En la sección **Añadir usuario a la base de datos**, seleccionar el usuario y la base creados.
* **IMPORTANTE:** Tildar **"Todos los privilegios" (ALL PRIVILEGES)** y guardar los cambios.

### 3. Importar `SistemaGestionV1_BASE_v1.sql`
* Abrir **phpMyAdmin** en el hosting.
* Seleccionar la base de datos vacía recién creada en la barra lateral izquierda.
* Ir a la pestaña superior **Importar**.
* Seleccionar el archivo `database/base/SistemaGestionV1_BASE_v1.sql` desde tu computadora.
* Hacer clic en **Importar** (o **Continuar**).
* Verificar que informe la creación exitosa de las 32 tablas.

### 4. Configurar `config/database_local.php`
En el proyecto local (o directamente en el servidor), crear el archivo `config/database_local.php` (o `config/database.local.php`):

```php
<?php

declare(strict_types=1);

return [
    'DB_HOST' => 'localhost',
    'DB_PORT' => 3306,
    'DB_NAME' => 'muranopr_sistema', // Nombre exacto asignado en cPanel
    'DB_USER' => 'muranopr_user',    // Usuario exacto asignado en cPanel
    'DB_PASS' => 'TuClaveSeguraAca', // Contraseña del usuario MySQL
];
```

*(Nota: Este archivo no se sube al repositorio Git, es de configuración local para cada entorno).*

### 5. Subir los Archivos al Hosting
* Mediante tu cliente FTP (FileZilla) o Administrador de Archivos:
  * Subir la carpeta del proyecto a la ubicación deseada (ejemplo: `public_html/Sistema_GestionV1/`).
  * Asegurarse de que el archivo `.htaccess` en la raíz del proyecto y `public/.htaccess` estén presentes.
  * Verificar permisos de escritura (`755` o `775`) en la carpeta `storage/` y sus subcarpetas:
    * `storage/logs/`
    * `storage/backups/`
    * `storage/originales/`
    * `storage/procesados/`
    * `storage/facturacion/`

### 6. Entrar al Sistema (Login)
* Ingresar desde el navegador web a la URL del sistema:
  * **URL:** `https://tudominio.com.ar/Sistema_GestionV1/`
* Credenciales iniciales del Administrador:
  * **Usuario:** `admin`
  * **Contraseña temporal:** `admin123`

### 7. Cambiar la Contraseña Inicial
* Una vez autenticado, dirigirse al módulo de **Usuarios** (`/usuarios`) o a la edición del perfil de usuario.
* Modificar la contraseña temporal por una contraseña definitiva y segura.

---

## Compatibilidad con Migraciones Futuras
Dado que `schema_migrations` contiene registradas las 33 migraciones iniciales con sus hashes criptográficos exactos, cuando en futuras versiones se agregue la migración `034_...php`, el módulo de **Actualizaciones** (`/actualizaciones`) detectará únicamente esa nueva migración como pendiente, permitiendo evolucionar el esquema sin intervención manual.
