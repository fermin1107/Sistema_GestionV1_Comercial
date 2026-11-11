# ESTADO GENERAL DEL PROYECTO — MURANOV2

## Resumen de Módulos del Sistema

| Módulo | Sección | Estado | Descripción |
|---|---|---|---|
| **Presupuestos** | Comercial | **IMPLEMENTADO** | Gestión completa de presupuestos con dos orígenes (WinProject y Alta Manual), un solo dominio (`Presupuesto`), ítems multivariables (aberturas, mosquiteros, vidrios, espejos, accesorios, servicios), edición técnica, reversión de ítems y gestión de cobranzas. |
| **Clientes** | Comercial | **IMPLEMENTADO** | Padrón centralizado de clientes, servicio público `ClienteQueryService`, alta rápida integrada a presupuestos con snapshot histórico, validaciones fiscales (CUIT/DNI único) y contacto. |
| **Facturación** | Operaciones | **IMPLEMENTADO (V1)** | Detección automática universal de presupuestos confirmados pendientes (manuales y WinProject), adjuntado/reemplazo de factura PDF, visualización/descarga segura y transición a Facturados. |
| **Cotizador** | Comercial | En Planificación | Generación de cotizaciones rápidas basadas en reglas paramétricas. |
| **Precios / Productos** | Catálogo | En Planificación | Gestión de listas de precios y catálogo de perfiles, vidrios y accesorios. |
| **Documentos** | Operaciones | En Planificación | Repositorio documental centralizado del sistema. |
| **Pañol / Stock** | Operaciones | En Planificación | Control de stock físico e inventario de producción. |
| **Usuarios** | Sistema | **IMPLEMENTADO** | Gestión de usuarios, roles (`admin` y `operador`), autenticación segura (`Core/Auth/`), protección global de rutas, control de acceso HTTP 403 y reglas de borrado seguro. |
| **Configuración** | Sistema | En Planificación | Parámetros generales y ajustes reservados para Administrador. |

---

## Regla Arquitectónica: Dos Orígenes, Un Solo Dominio

MuranoV2 dispone de dos caminos para crear exactamente la misma entidad `Presupuesto`:

```text
Importar WinProject ───┐
                       ├─→ PRESUPUESTO (Único Dominio Central)
Alta Manual ───────────┘
                            ↓
                         BORRADOR
                            ↓
                          EDITAR
                            ↓
                         PREVIEW
                            ↓
                        CONFIRMADO
                         /       \
                        /         \
                 COBRANZA       FACTURACIÓN
```

- **UN SOLO DOMINIO:**
  - Se reutiliza estrictamente `Presupuesto.php`, `Tipologia.php`, `Componente.php`, `PresupuestoRepositoryInterface.php`, `JsonPresupuestoRepository.php`, `editor.php` y `preview.php`.
  - No existen clases paralelas como `PresupuestoManual`, `ManualPresupuesto` o `ManualRepository`.
- **DOS ORÍGENES:**
  - `origen = 'winproject'` (importado desde Excel WinProject).
  - `origen = 'manual'` (generado desde `/presupuestos/nuevo`).
- **CATEGORÍAS DE ÍTEMS MANUALES:**
  - MuranoV2 vende aberturas pero también mosquiteros, vidrios, espejos, accesorios y servicios. Cada ítem manual define su `categoria_item` y adapta sus campos requeridos y esquemas visuales.

---

## Regla Arquitectónica de Estados en MuranoV2

```text
PRESUPUESTOS (Documento técnico-comercial)
└── Estado Documental:
    ├── BORRADOR      (En edición; no visible en Facturación)
    └── CONFIRMADO    (Cerrado; bloqueado técnicamente; visible en Facturación y Cobranza)

COBRANZA (Flujo financiero en Presupuestos)
└── Estado Derivado:
    ├── SIN COBROS    (Total cobrado = $ 0)
    ├── PARCIAL       (0 < Total cobrado < Total presupuesto)
    └── COBRADO       (Total cobrado >= Total presupuesto)

FACTURACIÓN (Registro fiscal/documental)
└── Estado Derivado:
    ├── PENDIENTE     (Presupuesto confirmado sin comprobante adjunto)
    └── FACTURADO     (Presupuesto confirmado con comprobante PDF adjunto)
```

Son tres conceptos y responsabilidades completamente desacoplados. Facturación no modifica el estado del presupuesto ni viceversa.

---

## Autenticación, Roles y Reglas de Eliminación Segura

MuranoV2 implementa control de acceso en capas (`Core/Auth/`) y el módulo `Modules/Usuarios/`:

1. **Protección Global**:
   - Todas las rutas operativas requieren sesión autenticada (`/login`, `/assets`, `/module-assets` son las únicas excepciones).
   - Prevención de Session Fixation (`session_regenerate_id(true)`) y cookies seguras (`MURANO_SESSID`).
2. **Roles de Usuario**:
   - **Administrador (`admin`)**: Acceso total al sistema, módulo Usuarios, configuración administrativa, eliminación de clientes sin historial, eliminación de presupuestos borradores y anulación de confirmados.
   - **Operador (`operador`)**: Gestión de clientes, presupuestos y facturación operativa. Restringido de administrar usuarios o configuraciones (responde **HTTP 403 Forbidden**).
3. **Reglas de Borrado Seguro**:
   - **Clientes**: Exclusivo para Administrador. Si el cliente posee historial comercial o presupuestos, el borrado físico está bloqueado (*"No se puede eliminar porque posee historial. Puede desactivarlo."*). Si no posee historial, se permite la eliminación física.
   - **Presupuestos**: Exclusivo para Administrador con confirmación explícita. Los presupuestos en estado **BORRADOR** permiten hard delete. Los presupuestos **CONFIRMADOS** bloquean el hard delete y ofrecen la acción **Anular / Archivar**, protegiendo cobranzas, auditoría, facturación y clientes.

