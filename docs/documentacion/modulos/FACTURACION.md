# MÓDULO FACTURACIÓN — MURANOV2 (FASE V1)

## 1. Objetivo del Módulo

El objetivo de la **Fase 1 de Facturación** es proveer un mecanismo autocontenido, desacoplado y simple para:
- Mostrar de forma automática todos los presupuestos con estado documental **CONFIRMADO** que aún no tengan factura asociada (**PENDIENTES**).
- Permitir adjuntar el archivo PDF de la factura emitida externamente, registrando fecha y observación opcional.
- Transicionar automáticamente el presupuesto al grupo **FACTURADOS** al asociar la factura.
- Permitir la visualización, descarga, reemplazo y desvinculación (quitar factura) del comprobante.
- Mantener la separación estricta de responsabilidades entre el documento técnico-comercial (Presupuesto), el flujo financiero (Cobranza) y el registro fiscal/documental (Facturación).

Facturación V1 **NO** incluye ARCA, factura electrónica, CAE, cálculo fiscal, emisión de comprobantes ni numeración automática.

---

## 2. Regla Clave de Estados (Distinción Arquitectónica)

En MuranoV2 existen **tres conceptos y responsabilidades completamente independientes**:

```text
PRESUPUESTOS (Módulo Presupuestos)
└── Estado Documental:
    ├── BORRADOR
    └── CONFIRMADO

COBRANZA (Módulo Presupuestos / Gestión Operativa)
└── Estado Derivado:
    ├── SIN COBROS
    ├── PARCIAL
    └── COBRADO

FACTURACIÓN (Módulo Facturación)
└── Estado Derivado:
    ├── PENDIENTE  (No existe factura asociada)
    └── FACTURADO  (Existe factura asociada)
```

### Reglas de Interacción:
1. **Cobranza y Facturación son procesos independientes:**
   Un presupuesto puede estar `CONFIRMADO`, con cobranza `PARCIAL` o `COBRADO`, y estar `PENDIENTE` o `FACTURADO` en Facturación.
2. **Facturación NO modifica Presupuestos:**
   No se agregan campos como `facturado`, `estado_facturacion`, `factura`, `numero_factura` ni `archivo_factura` a la entidad `Presupuesto`.
3. **El estado de Facturación es derivado:**
   - Si no existe factura adjunta asociada al presupuesto `CONFIRMADO` $\rightarrow$ **PENDIENTE**.
   - Si existe factura adjunta asociada $\rightarrow$ **FACTURADO**.
4. **Un presupuesto NO desaparece de Presupuestos:**
   Al adjuntar una factura, el presupuesto sigue 100% disponible en Presupuestos para consulta, edición operativa, cobranza, preview e impresión. Únicamente se mueve internamente dentro del módulo Facturación de la pestaña *Pendientes* a *Facturados*.
5. **No existe "Enviar a Facturación":**
   En el momento en que cualquier presupuesto pasa a `CONFIRMADO`, aparece automáticamente en Facturación $\rightarrow$ Pendientes.

---

## 3. Estructura Física del Módulo

Siguiendo la arquitectura modular vertical de MuranoV2:

```text
Modules/Facturacion/
├── Assets/
│   ├── css/
│   │   └── facturacion.css       # Estilos específicos, diseño Murano V2 (dark, KPIs, tabs)
│   └── js/
│       └── facturacion.js        # Validaciones de subida, confirmación modal
├── Controllers/
│   └── FacturacionController.php # Control de vistas, uploads, streaming seguro de PDFs
├── Domain/
│   └── FacturaAdjunta.php        # Entidad de dominio FacturaAdjunta
├── Repositories/
│   ├── FacturaRepositoryInterface.php # Contrato de persistencia
│   └── JsonFacturaRepository.php      # Implementación desacoplada en storage/facturacion/
├── Routes/
│   └── web.php                   # Definición de rutas limpias del módulo
├── Services/
│   └── FacturacionService.php    # Lógica de negocio, derivación, validación de PDFs
├── Tests/
│   ├── test_facturacion_domain_and_service.php # Pruebas unitarias de dominio y servicios
│   ├── test_facturacion_http_routes.php        # Pruebas de integración HTTP
│   └── test_module_discovery.php               # Pruebas de descubrimiento dinámico
├── Views/
│   ├── detalle.php               # Ficha de presupuesto con formulario y visor de factura
│   └── index.php                 # Listado con KPIs, pestañas Pendientes/Facturados/Todos y búsqueda
└── Module.php                    # Descriptor modular, navegación activa en Operaciones
```

---

## 4. Rutas del Módulo

Registradas en `Modules/Facturacion/Routes/web.php` y descubiertas automáticamente por `Core\Http\ModuleLoader`:

| Verbo | Ruta | Acción | Descripción |
|---|---|---|---|
| `GET` | `/facturacion` | `FacturacionController@index` | Pantalla principal con KPIs, pestañas y buscador |
| `GET` | `/facturacion/{presupuesto_id}` | `FacturacionController@detalle` | Ficha de presupuesto y gestión de factura |
| `POST` | `/facturacion/{presupuesto_id}/adjuntar` | `FacturacionController@adjuntar` | Adjuntar archivo PDF de factura inicial |
| `GET` | `/facturacion/{presupuesto_id}/archivo` | `FacturacionController@servirArchivo` | Visualización en línea controlada del PDF |
| `GET` | `/facturacion/{presupuesto_id}/archivo?descargar=1` | `FacturacionController@servirArchivo` | Descarga forzada del PDF con headers binarios |
| `POST` | `/facturacion/{presupuesto_id}/reemplazar` | `FacturacionController@reemplazar` | Reemplazar archivo PDF y actualizar observación |
| `POST` | `/facturacion/{presupuesto_id}/quitar` | `FacturacionController@quitar` | Eliminar factura física y revertir a PENDIENTE |

---

## 5. Integración Bidireccional Limpia con el Módulo Presupuestos

Para cumplir con el desacoplamiento estricto, la comunicación entre Presupuestos y Facturación se realiza exclusivamente mediante servicios públicos de consulta de solo lectura, sin acceder directamente a repositorios ni a archivos JSON ajenos.

### A. Consulta de Presupuestos hacia Facturación (`FacturacionQueryService`)
El módulo Facturación expone el servicio público de consulta:
`App\Modules\Facturacion\Services\FacturacionQueryService`
- `tieneFactura(string $presupuestoId): bool`: Comprueba si existe comprobante adjunto.
- `obtenerEstado(string $presupuestoId): string`: Retorna `'facturado'` o `'pendiente'`.

> **Regla Clave de Integración:**
> **Presupuestos muestra el estado de Facturación únicamente como información consultada al módulo Facturación. No es propietario ni persiste ese estado.**

En el listado `/presupuestos`, para cada presupuesto `CONFIRMADO` se muestra debajo de `Cobranza:` una etiqueta discreta:
`Facturación: Pendiente` o `Facturación: Facturado`.
Para presupuestos `BORRADORES` no se muestra ningún estado de Facturación.

### B. Consulta de Facturación hacia Presupuestos (`PresupuestoQueryService`)
El módulo Presupuestos expone el servicio público de consulta:
`App\Modules\Presupuestos\Services\PresupuestoQueryService`
- `obtenerConfirmados(): array`: Retorna la lista de presupuestos con estado documental `CONFIRMADO`, proyectando únicamente: `id`, `numero`, `cliente`, `obra`, `fecha`, `total` y `estado`.
- `obtenerResumen(string $id): ?array`: Retorna el resumen simplificado de un presupuesto dado.
- `esConfirmado(string $id): bool`: Valida de forma rápida si el presupuesto existe y se encuentra en estado `CONFIRMADO`.

### C. Integración Universal con Presupuestos Manuales y WinProject
Facturación no implementa lógica especial ni caminos condicionales para presupuestos manuales. Ambos orígenes convergen en el mismo dominio `Presupuesto`:
- Un presupuesto manual en estado `BORRADOR` es automáticamente ignorado por Facturación.
- Al pasar a `CONFIRMADO`, `PresupuestoQueryService::obtenerConfirmados()` lo incluye automáticamente con su número (ej. `M-1001`), cliente (desde el snapshot) y total presupuestado.
- Facturación adjunta, visualiza, descarga y quita facturas exactamente igual que con cualquier presupuesto WinProject.
- Al adjuntar factura, el estado derivado en Facturación pasa a `FACTURADO`; al quitarla vuelve a `PENDIENTE`.
- En todo momento, el documento original en Presupuestos permanece inmutable en estado `CONFIRMADO` y con su cobranza intacta.
- `normalizarFechaVisible(?string $rawFecha, ?string $fechaNorm, ?string $fechaAlta): string`: Convierte seriales numéricos de Excel (ej: `46034` $\rightarrow$ `12/01/2026`, `46032` $\rightarrow$ `10/01/2026`) y formatos ISO a fechas legibles `DD/MM/YYYY`, asegurando que Facturación nunca reciba ni muestre seriales numéricos sin formato.

---

## 6. Modelo de Dominio V1

`App\Modules\Facturacion\Domain\FacturaAdjunta`

### Campos:
- `id`: Identificador único (`fac_...`).
- `presupuestoId`: Identificador del presupuesto asociado (clave foránea lógica).
- `archivo`: Nombre seguro del archivo PDF almacenado en disco (`factura.pdf`).
- `nombreOriginal`: Nombre original del archivo cargado por el usuario.
- `fechaAdjuntado`: Fecha y hora de vinculación (`Y-m-d H:i:s`).
- `observacion`: Texto aclaratorio opcional (ej. "Factura A 0001-00045892").
- `creadoEn`: Timestamp ISO-8601.
- `actualizadoEn`: Timestamp ISO-8601.

> **Evolución Futura Documentada:**
> V1 utiliza exactamente una factura adjunta por presupuesto. En una fase futura, si el negocio requiere pagos parciales facturados individualmente o múltiples comprobantes por presupuesto, el modelo y repositorio podrán evolucionar a una colección 1-a-N sin modificar la vista ni el contrato de Presupuestos.

---

## 7. Persistencia y Almacenamiento en Disco

La persistencia de datos y comprobantes se realiza de manera autocontenida bajo el directorio de almacenamiento privado:

```text
storage/facturacion/{presupuesto_id}/
├── factura.json   # Metadatos del comprobante (FacturaAdjunta)
└── factura.pdf    # Archivo binario original
```

### Principios:
- Los datos del presupuesto (`cliente`, `obra`, `total`) **no** se duplican en `factura.json`; se obtienen dinámicamente mediante `PresupuestoQueryService`.
- Al quitar la factura, tanto `factura.pdf` como `factura.json` son eliminados físicamente y el directorio se limpia.

---

## 8. Seguridad de Archivos y Streaming Controlado

Los archivos PDF se almacenan en `storage/facturacion/`, fuera del document root público `public/`.
- **Acceso Restringido:** No existe acceso directo vía URL física (`http://host/storage/...` bloqueado).
- **Validación Estricta de Subida:**
  - Tamaño máximo razonable (15 MB).
  - Extensión permitida: `.pdf`.
  - Content-Type MIME permitido: `application/pdf`, `application/x-pdf`.
  - **Magic Bytes:** Inspección física de los primeros 4 bytes del archivo (`%PDF`). Se rechazan archivos renombrados maliciosos.
- **Prevención de Directory Traversal:**
  - El parámetro `presupuesto_id` es sanitizado estrictamente con expresiones regulares `[a-zA-Z0-9_\-]`.
  - La resolución de ruta utiliza `realpath()`, verificando que la ruta resultante comience estrictamente dentro del subdirectorio canónico correspondiente.
  - Se envían cabeceras seguras: `X-Content-Type-Options: nosniff`, `Cache-Control: private`.

---

## 9. Pruebas y Validación (Suite de Tests)

Se implementaron tres baterías completas de pruebas automatizadas:

1. `test_facturacion_domain_and_service.php`:
   - Creación, serialización y deserialización de `FacturaAdjunta`.
   - Persistencia, verificación y eliminación en `JsonFacturaRepository`.
   - Prevención de Directory Traversal en repositorio.
   - Integración con `PresupuestoQueryService` (exclusión de borradores).
   - Rechazo de archivos `.txt` y archivos falsos sin cabecera `%PDF`.
   - Subida y vinculación de PDF válido.
   - Transición automática PENDIENTE $\rightarrow$ FACTURADO.
   - Reemplazo seguro de archivo.
   - Quitar factura y retorno automático a PENDIENTE.
   - Verificación de no alteración del estado documental `CONFIRMADO` ni de la cobranza en Presupuestos.
   - Cálculo de métricas e importes de KPIs.

2. `test_facturacion_http_routes.php`:
   - Verificación de Front Controller y rutas limpias (`/facturacion`, `/facturacion/{id}`, `/archivo`, `/adjuntar`, `/reemplazar`, `/quitar`).
   - Códigos de estado HTTP (200, 302, 404, 422).
   - Descarga con cabeceras `Content-Disposition: attachment` e `inline`.
   - Bloqueo de ataques Directory Traversal vía HTTP.
   - Entrega de assets modulares (`/module-assets/Facturacion/...`).

3. `test_module_discovery.php`:
   - Descubrimiento dinámico de `ModuleLoader` sin modificar `public/index.php`.
   - Activación automática en el menú de navegación del sidebar (Sección *Operaciones*, badge *Activo*).
