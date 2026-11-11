# ARQUITECTURA MODULAR DEFINITIVA - MURANOV2

## Principio Fundamental

> **TODO ARCHIVO ESPECÍFICO DE UN MÓDULO DEBE VIVIR DENTRO DE LA CARPETA DE ESE MÓDULO.**
> 
> Está estrictamente prohibido modificar otro módulo para implementar funcionalidad local.
> 
> Si un módulo necesita una modificación en `Core/`, debe detenerse e informar antes de realizarla.

---

## Estructura Física del Proyecto

```text
MuranoV2/
│
├── Core/
│   ├── Auth/
│   │   ├── SessionManager.php          # Inicialización y destrucción segura de sesiones PHP
│   │   └── Auth.php                    # Fachada transversal: login, logout, roles y protección
│   ├── Http/
│   │   ├── LoginController.php         # Controlador de login, logout y redirecciones
│   │   ├── ModuleAssetHandler.php      # Servidor seguro de assets estáticos de módulos
│   │   ├── ModuleLoader.php            # Descubrimiento dinámico de módulos
│   │   └── Router.php                  # Enrutador HTTP central con soporte de parámetros REST
│   ├── UI/
│   │   ├── Layout/
│   │   │   ├── app.php                 # Shell maestro global (HTML5, sidebar, header, main)
│   │   │   ├── header.php              # Header institucional (usuario activo y logout)
│   │   │   └── sidebar.php             # Menú de navegación lateral (filtrado por rol)
│   │   ├── Auth/
│   │   │   └── login.php               # Pantalla de inicio de sesión (/login)
│   │   ├── Components/                 # Componentes de UI verdaderamente transversales
│   │   └── Dashboard/
│   │       └── index.php               # Vista del panel de inicio / métricas globales
│   └── Support/
│
├── Modules/
│   ├── Clientes/                       # Padrón de clientes y snapshot histórico
│   ├── Facturacion/                    # Adjunto y gestión documental de facturas PDF
│   ├── Usuarios/                       # Administración de cuentas y roles (Admin)
│   │   ├── Controllers/UsuariosController.php
│   │   ├── Domain/Usuario.php
│   │   ├── Repositories/JsonUsuarioRepository.php
│   │   ├── Services/UsuarioService.php
│   │   ├── Views/ (index.php, formulario.php)
│   │   ├── Routes/web.php
│   │   └── Module.php
│   └── Presupuestos/
│       ├── Controllers/
│       │   ├── PresupuestosController.php  # Listado, filtros, búsqueda, orden decreciente
│       │   ├── PresupuestoController.php   # Ficha individual, edición, cobranza, preview
│       │   ├── ImportController.php        # Importación y staging de archivos WinProject
│       │   └── DiagnosticoController.php   # Diagnóstico técnico de parsing
│       │
│       ├── Domain/
│       │   ├── Presupuesto.php             # Entidad raíz del presupuesto
│       │   ├── Tipologia.php               # Ítems / aberturas
│       │   ├── Componente.php              # Desglose de componentes técnicos
│       │   ├── Cobro.php                   # Value Object de cobro financiero
│       │   ├── GestionOperativa.php        # Gestión de cobranzas del presupuesto confirmado
│       │   ├── CampoEditable.php           # Soporte de doble estado editado vs original
│       │   └── CondicionesComerciales.php  # Cláusulas contractuales importadas
│       │
│       ├── Repositories/
│       │   ├── PresupuestoRepositoryInterface.php
│       │   └── JsonPresupuestoRepository.php # Persistencia desacoplada en storage/procesados/
│       │
│       ├── Services/
│       │   └── WinProjectImportService.php # Orquestación de importación
│       │
│       ├── Integrations/
│       │   └── WinProject/
│       │       ├── WinProjectReader.php        # Lectura física de planillas Excel
│       │       ├── WinProjectParser.php        # Parsing semántico a entidades de dominio
│       │       └── WinProjectImageExtractor.php # Extracción de esquemas y planos
│       │
│       ├── Views/
│       │   ├── index.php                   # Vista del listado de presupuestos
│       │   ├── editor.php                  # Editor visual completo
│       │   ├── preview.php                 # Vista previa de impresión
│       │   └── importar.php                # Asistente de importación
│       │
│       ├── Assets/
│       │   ├── css/
│       │   │   └── presupuestos.css        # Estilos específicos del módulo Presupuestos
│       │   ├── js/
│       │   │   └── presupuestos.js         # JavaScript específico del módulo Presupuestos
│       │   └── img/
│       │
│       ├── Routes/
│       │   └── web.php                     # Mapeo y definición de rutas del módulo
│       │
│       ├── Tests/                          # Pruebas funcionales del módulo
│       │   ├── test_gestion_cobranza_simplificada.php
│       │   ├── test_sort_order.php
│       │   ├── verify_presupuestos_order.php
│       │   ├── verify_ui_render.php
│       │   ├── test_gestion_operativa.php
│       │   ├── test_http_operativa.php
│       │   └── test_refined_operativa.php
│       │
│       └── Module.php                      # Descriptor oficial del módulo
│
├── config/
│   └── app.php                             # Configuración institucional del sistema
│
├── public/
│   ├── index.php                           # Front Controller único de la aplicación
│   ├── .htaccess                           # Reglas mod_rewrite hacia Front Controller
│   └── assets/
│       ├── css/
│       │   ├── theme.css                   # Variables CSS y tokens de diseño
│       │   ├── app.css                     # Layout maestro global
│       │   └── components.css              # Botones, badges y componentes base
│       └── img/
│           └── logo-murano.png             # Logo corporativo oficial
│
├── storage/
│   ├── originales/                         # Planillas Excel originales de WinProject
│   ├── procesados/                         # JSONs de presupuestos, diagnósticos e imágenes
│   ├── cobranzas/                          # Registro y auditoría de pagos de presupuestos
│   ├── facturas/                           # Facturas adjuntas en formato PDF
│   ├── clientes/                           # Fichas de clientes en JSON
│   ├── usuarios/                           # Cuentas de usuarios y hashes Bcrypt en JSON
│   └── pdf/
│
├── docs/
│   └── arquitectura.md
├── vendor/
├── composer.json
└── composer.lock
```

---

## Convenciones de Desarrollo para Nuevos Módulos

Cuando nazcan futuros módulos (`Modules/Clientes/`, `Modules/Cotizador/`, `Modules/Facturacion/`, `Modules/Stock/`, etc.), deberán replicar exactamente esta estructura:

1. **`Controllers/`**: Manejo de peticiones HTTP, validación y respuesta. Los archivos en `public/` son únicamente wrappers de 3 líneas.
2. **`Domain/`**: Modelos de dominio puros y lógica de negocio, independientes de frameworks o persistencia.
3. **`Repositories/`**: Interfaces e implementaciones de persistencia.
4. **`Services/`**: Orquestación y casos de uso complejos.
5. **`Views/`**: Plantillas HTML/PHP exclusivas del módulo.
6. **`Assets/`**: CSS, JS e imágenes del módulo, servidos mediante `ModuleAssetHandler::url('Modulo', '...')`.
7. **`Routes/web.php`**: Declaración de rutas soportadas (tanto legacy como REST).
8. **`Tests/`**: Pruebas automáticas de verificación del módulo.
9. **`Module.php`**: Descriptor que expone id, nombre, navegación, rutas y assets.
10. **`Integrations/`**: Únicamente si el módulo interactúa con herramientas externas específicas (ej. WinProject en Presupuestos).

---

## Capa Transversal de Autenticación, Roles y Eliminación Segura

### 1. Autenticación Centralizada (`Core/Auth/`)
- La autenticación es transversal y neutral: no posee dependencias directas sobre la lógica comercial de `Presupuestos` o `Clientes`.
- `SessionManager` configura cookies `MURANO_SESSID` con directivas `HttpOnly`, `SameSite=Lax` y regeneración estricta de ID (`session_regenerate_id(true)`) al autenticar para mitigar Session Fixation.
- `Auth::requireLogin()` protege globalmente todas las rutas operativas en `public/index.php`. Rutas públicas exentas: `/login`, `/assets`, `/module-assets`.

### 2. Control de Acceso Basado en Roles (RBAC Mínimo)
- **Roles Definidos**: `admin` y `operador`.
- En UI: La navegación lateral y las acciones administrativas (botones de eliminar) se filtran de forma reactiva según `Auth::isAdmin()`.
- En Backend (Obligatorio): Todo endpoint con impacto administrativo ejecuta `Auth::requireRole('admin')`. Si un usuario con rol `operador` invoca directamente la ruta, recibe inmediatamente un **HTTP 403 Forbidden**.

### 3. Reglas de Integridad Referencial y Borrado
- **Clientes**:
  - Solo `admin` puede intentar la eliminación.
  - Si el cliente posee presupuestos o historial comercial en `storage/procesados/`, el hard delete se rechaza con **HTTP 422** (*"No se puede eliminar porque posee historial. Puede desactivarlo."*).
  - Si no tiene historial, se ejecuta la eliminación física.
- **Presupuestos**:
  - Solo `admin` puede eliminar o anular, requiriendo confirmación previa explícita en interfaz.
  - En estado **BORRADOR**: Se permite hard delete (borrado físico del JSON).
  - En estado **CONFIRMADO**: El hard delete está estrictamente bloqueado con **HTTP 422**. Se habilita la acción **Anular / Archivar**, que cambia el estado documental sin romper registros de cobranzas, comprobantes de facturación ni snapshots del cliente.

