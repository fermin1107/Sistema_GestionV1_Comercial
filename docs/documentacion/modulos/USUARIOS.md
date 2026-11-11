# MÓDULO USUARIOS Y SISTEMA DE AUTENTICACIÓN — MURANOV2

## 1. Responsabilidad del Módulo

El módulo **Usuarios** (`Modules/Usuarios/`) y la infraestructura transversal de **Auth** (`Core/Auth/`) preparan a MuranoV2 para su operación real en hosting garantizando:
- Gestión segura de cuentas de usuario internas (identificador, nombre, usuario, hash de contraseña, rol, estado activo, fechas de creación y actualización).
- Autenticación segura de sesiones HTTP con protección contra fijación de sesión y cookies seguras.
- Control de acceso basado en roles (**admin** y **operador**) tanto a nivel de interfaz de usuario como de endpoints en backend.
- Protección global de rutas operativas en el Front Controller.
- Reglas estrictas de integridad comercial y documental para operaciones de borrado.

---

## 2. Capa Compartida de Autenticación (`Core/Auth/`)

Como la autenticación es infraestructura transversal común, reside en `Core/Auth/` sin contener lógica de negocio específica de clientes ni presupuestos:

### 2.1 `SessionManager` (`Core\Auth\SessionManager`)
- **Nombre de Sesión**: `MURANO_SESSID` (aislado de otras aplicaciones en el mismo servidor).
- **Parámetros de Cookie**: `lifetime = 0` (expira al cerrar navegador), `path = /`, `domain = ''`, `httponly = true`, `samesite = 'Lax'`, `secure = HTTPS` (detectado dinámicamente).
- **Prevención de Fijación de Sesión**: Ejecuta `session_regenerate_id(true)` de forma obligatoria tras un inicio de sesión exitoso.
- **Destrucción Segura**: Borrado total del arreglo `$_SESSION`, invalidación de la cookie del cliente en el pasado y ejecución de `session_destroy()`.

### 2.2 `Auth` (`Core\Auth\Auth`)
Fachada estática para control de autenticación y autorización:
- `Auth::startSession()`: Inicializa la sesión PHP segura.
- `Auth::login(Usuario $usuario)`: Establece la sesión activa y regenera el ID.
- `Auth::logout()`: Destruye completamente la sesión activa.
- `Auth::check(): bool`: Retorna si existe un usuario autenticado.
- `Auth::user(): ?Usuario`: Retorna la instancia del usuario en sesión.
- `Auth::id(): ?string`: Retorna el ID del usuario en sesión.
- `Auth::role(): ?string`: Retorna `'admin'` o `'operador'`.
- `Auth::isAdmin(): bool`: Comprueba si el rol es estrictamente `'admin'`.
- `Auth::requireLogin()`: Bloquea accesos anónimos redirigiendo a `/login` (o enviando HTTP 401 para peticiones JSON).
- `Auth::requireRole(string ...$roles)`: Exige uno de los roles permitidos. Si el usuario carece de permiso, bloquea de inmediato con **HTTP 403 Forbidden**.

---

## 3. Matriz de Roles y Permisos

| Capacidad / Recurso | Administrador (`admin`) | Operador (`operador`) | Comportamiento si no autorizado |
|---|---|---|---|
| Acceso a Inicio / Dashboard | SÍ | SÍ | Redirección a `/login` si no autenticado |
| Acceso a Clientes (ver, crear, editar, activar/desactivar) | SÍ | SÍ | Permitido |
| Eliminar Cliente físicamente | SÍ (solo sin historial) | **NO** | Botón oculto; endpoint responde **HTTP 403** |
| Acceso a Presupuestos (ver, crear, editar borradores, cobrar) | SÍ | SÍ | Permitido |
| Eliminar Presupuesto Borrador | SÍ | **NO** | Botón oculto; endpoint responde **HTTP 403** |
| Eliminar Presupuesto Confirmado | **BLOQUEADO** (solo anular) | **NO** | Bloqueado por regla de negocio (HTTP 422) |
| Anular / Archivar Presupuesto Confirmado | SÍ | **NO** | Botón oculto; endpoint responde **HTTP 403** |
| Acceso a Facturación | SÍ | SÍ | Permitido |
| Acceso a Módulo Usuarios (`/usuarios`) | SÍ | **NO** | Oculto en sidebar; endpoint responde **HTTP 403** |
| Configuración Administrativa | SÍ | **NO** | Reservado para Administrador |

---

## 4. Reglas de Integridad y Borrado Seguro

### 4.1 Eliminación de Clientes (`POST /clientes/{id}/eliminar`)
- **Permiso**: Exclusivo para rol `admin` (`Auth::requireRole('admin')`).
- **Validación de Historial**: Antes de permitir hard delete, se invoca `PresupuestoQueryService::tieneHistorialCliente($clienteId, $nombre, $cuit)`.
  - **Si posee presupuestos / historial comercial**: La eliminación física se rechaza con HTTP 422:
    > *"No se puede eliminar porque posee historial. Puede desactivarlo."*
    Se preservan intactos todos los snapshots históricos y la integridad referencial.
  - **Si NO posee historial**: Se permite la eliminación física del archivo JSON en `storage/clientes/`.
- **Desactivación**: Disponible tanto para admin como operador mediante `POST /clientes/{id}/estado`.

### 4.2 Eliminación de Presupuestos (`POST /presupuestos/{id}/eliminar`)
- **Permiso**: Exclusivo para rol `admin` (`Auth::requireRole('admin')`).
- **Diálogo de Confirmación en UI**:
  > *"Esta acción eliminará el presupuesto borrador. ¿Desea continuar?"*
- **Presupuesto BORRADOR**:
  - Se permite la eliminación física completa del archivo en `storage/procesados/` (y metadatos de cobranza en `storage/cobranzas/`).
- **Presupuesto CONFIRMADO**:
  - **Hard delete bloqueado**: La eliminación física se prohíbe rotundamente con HTTP 422.
  - **Acción permitida: Archivar / Anular (`POST /presupuestos/{id}/anular`)**:
    Cambia el estado documental a `anulado` sin destruir registros de cobranza, comprobantes de facturación, snapshots del cliente ni archivos originales importados de WinProject.

---

## 5. Persistencia y Almacenamiento Seguro

- **Ubicación**: `storage/usuarios/usuario_{id}.json`.
- **Almacenamiento de Contraseñas**: Nunca se guardan passwords en texto plano.
  - Generación de hash: `password_hash($password, PASSWORD_DEFAULT)` (algoritmo Bcrypt estándar de PHP con cost adaptativo).
  - Verificación: `password_verify($password, $this->passwordHash)`.
- **Protección del Último Administrador**:
  `UsuarioService` impide desactivar o eliminar la última cuenta activa con rol `admin` para evitar el bloqueo accidental del sistema.

---

## 6. Bootstrap Inicial de Administrador

Para desplegar MuranoV2 en nuevos entornos sin credenciales hardcodeadas:
1. **Comprobación Automática en Front Controller**:
   Si la carpeta `storage/usuarios/` se encuentra vacía, `UsuarioService::bootstrapInitialAdmin()` crea el usuario `admin` inicial con contraseña `admin1234` cifrada criptográficamente.
2. **Script CLI Dedicado**:
   Ejecutable desde consola:
   ```bash
   php bin/create_admin.php [usuario] [password] [nombre]
   ```
   Genera o actualiza el usuario administrador garantizando hashing inmediato y persistencia en disco.

---

## 7. Pruebas y Cobertura (100% PASS)

El módulo cuenta con dos suites de pruebas específicas:
1. `Modules/Usuarios/Tests/test_usuario_domain_and_service.php`: Pruebas de dominio, encriptación, validaciones y protección del último admin.
2. `Modules/Usuarios/Tests/test_auth_and_permissions.php`: Pruebas de integración HTTP sobre login, logout, protección global, denegación 403 a operadores, eliminación segura de borradores, bloqueo en confirmados y protección de clientes con historial.
