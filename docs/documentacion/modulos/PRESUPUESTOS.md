# MÓDULO PRESUPUESTOS — MURANOV2

## 1. Responsabilidad y Arquitectura del Módulo

El módulo **Presupuestos** (`Modules/Presupuestos/`) es el núcleo de cotizaciones y proyectos comerciales de MuranoV2. Gestiona el ciclo completo desde la creación o importación, pasando por la edición técnica, hasta la confirmación formal y su posterior gestión financiera y operativa.

### Dos Orígenes, Un Solo Dominio

MuranoV2 cuenta con dos caminos para crear **exactamente el mismo modelo de dominio `Presupuesto`**:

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

#### Principio Fundamental: NO Duplicar el Dominio
- **NO existen:** `PresupuestoManual`, `ManualPresupuesto`, `ManualRepository` ni editores paralelos.
- **Se reutilizan estrictamente:**
  - `Domain/Presupuesto.php`
  - `Domain/Tipologia.php`
  - `Domain/Componente.php`
  - `Repositories/PresupuestoRepositoryInterface.php`
  - `Repositories/JsonPresupuestoRepository.php`
  - `Views/editor.php`
  - `Views/preview.php`
- **Diferenciación de Origen:**
  - `origen = 'winproject'` (importado desde planilla Excel WinProject).
  - `origen = 'manual'` (creado directamente desde MuranoV2 vía `/presupuestos/nuevo`).
- **Compatibilidad Histórica:** Los presupuestos WinProject conservan `cliente_id = null` y su estructura intacta.

---

## 2. Alta Manual de Presupuestos (`/presupuestos/nuevo`)

### 2.1 Datos Generales Iniciales
- **Ruta:** `GET /presupuestos/nuevo`
- **Formulario:**
  - Cliente (selector con autocompletado en vivo o botón de alta rápida)
  - Obra (nombre y dirección)
  - Etapa / Referencia
  - Fecha
  - Observaciones
- **Guardado Inicial:** Crea el `Presupuesto` con `estado = 'borrador'`, `origen = 'manual'` y número autogenerado no colisionante (prefijo `M-1001`, `M-1002`, etc.) y redirige automáticamente al editor `/presupuestos/{id}`.

### 2.2 Integración con Clientes (`cliente_id` + Snapshot)
- **`cliente_id`**: Vincula al cliente vivo registrado en `Modules/Clientes/`.
- **Snapshot Histórico**: Se almacena copia inmutable al momento de emitir el presupuesto:
  - `cliente.nombre`
  - `cliente.cuit_dni`
  - `cliente.telefono`
  - `cliente.email`
  - `cliente.direccion`
  - `cliente.contacto`
- **Desacoplamiento Estricto:** Presupuestos no accede directamente a `storage/clientes/`. Las consultas se realizan mediante el servicio público `ClienteQueryService` (`buscar()`, `obtenerPorId()`), y las altas rápidas a través de `ClienteService`.

---

## 3. Categorías Definitivas de Ítems en Presupuesto Manual

El catálogo de Murano comercializa carpinterías de aluminio, vidrios, premarcos, accesorios y servicios. Cada ítem manual posee una `categoria_item` tipificada:

| Categoría | Concepto | Campos Dinámicos Pertinentes | Esquema de Referencia | Desglose Base | Accesorios |
|---|---|---|---|---|---|
| **abertura** | Ventanas y puertas | Tipo, cantidad, ancho, alto, línea, color, vidrio, hojas, observaciones, campos custom, precio | Esquema vectorial (`ventana.svg` / `puerta.svg`) | SÍ (Carpintería + Vidrio) | SÍ (`[ + Agregar accesorio ]`) |
| **mosquitero** | Mosquiteros fijos, corredizos, enrollables | Tipo, cantidad, ancho, alto, color, precio unitario directo, observaciones, campos custom | Esquema de mosquitero (`mosquitero.svg`) | NO | SÍ |
| **vidrio** | Vidrios sueltos, laminados, DVH, templados | Tipo de vidrio, cantidad, ancho, alto, espesor / composición, precio unitario directo, observaciones, campos custom | Esquema técnico de vidrio (`vidrio.svg`) | NO | SÍ |
| **espejo** | Espejos a medida | Tipo / descripción, cantidad, ancho, alto, espesor, terminación / bisel, precio unitario directo, observaciones, campos custom | Esquema técnico de espejo (`espejo.svg`) | NO | SÍ |
| **premarco** | Premarcos independientes | Tipo / descripción, cantidad, ancho, alto, color, material / línea, precio unitario directo, observaciones, campos custom | Esquema técnico de premarco (`premarco.svg`) | NO | SÍ |
| **accesorio** | Manijas, cerraduras, fallebas | Descripción, cantidad, precio unitario directo, observaciones, campos custom (sin medidas) | Sin esquema (limpio) | NO | NO (sin subaccesorios) |
| **servicio** | Colocación, retiro, flete, medición | Descripción, cantidad, precio unitario directo, observaciones, campos custom (sin medidas) | Sin esquema (limpio) | NO | NO |

### 3.1 Premarco Independiente y como Accesorio
El premarco soporta ambos casos de uso:
1. **Accesorio de una abertura**: `Ventana ─── Premarco (como accesorio de tipología)`.
2. **Ítem independiente**: `Ítem #N: Premarco Aluminio Tubular` con cantidad, ancho, alto, color, línea/material, precio directo y accesorios propios (ej. grampas de amure).

### 3.2 Regla del Desglose de Componentes
- El bloque **DESGLOSE DE LA ABERTURA** (Carpintería + Vidrio) aplica **ÚNICAMENTE** a `categoria_item = 'abertura'` y a presupuestos históricos provenientes de WinProject.
- Para las restantes categorías (`vidrio`, `espejo`, `mosquitero`, `premarco`, `accesorio`, `servicio`), **NO se crean componentes base artificiales**. El precio unitario pertenece directamente al ítem (`precio_unitario_base`).

### 3.3 Accesorios Contextuales
- El botón `[ + Agregar accesorio ]` está disponible para: `abertura`, `vidrio`, `espejo`, `mosquitero` y `premarco`.
- No se permiten subaccesorios para `accesorio` ni para `servicio`.
- Los accesorios suman su importe unitario (`cantidad_por_item × precio_unitario`) al precio unitario del ítem.

### 3.4 Observaciones por Ítem
- Cada ítem manual incluye un campo libre `observaciones` (textarea).
- Permite registrar especificaciones técnicas singulares (ej. *Pulido brillante en los cuatro lados*, *Medida a verificar en obra*, *Colocar del lado interior*).
- Persiste en almacenamiento y se renderiza en `preview.php` solo cuando contiene texto.

### 3.5 Campos Personalizados Dinámicos (`campos_custom`)
- Cada ítem manual dispone del botón `[ + Agregar campo personalizado ]`.
- Estructura JSON: `[{"nombre": "Terminación", "valor": "Pulido brillante"}, ...]`.
- Totalmente dinámico: permite agregar múltiples pares clave-valor, editarlos y eliminarlos.
- Los ítems históricos asumen `campos_custom = []`.

---

## 4. Editor Reutilizado y Dinámico (`editor.php`)

- **Botón `[ + Agregar ítem ]`**: Despliega un modal con las 7 categorías definitivas para incorporar nuevos ítems al presupuesto borrador.
- **Renderizado Contextual**: El editor adapta la grilla de campos según la categoría de cada ítem, ocultando datos irrelevantes (ej. no pide línea ni hojas para vidrios o espejos; no pide medidas para accesorios o servicios).
- **Cálculo Económico Directo**:
  - Para `abertura`: El precio unitario resulta de la sumatoria de componentes base (Carpintería + Vidrio) más accesorios.
  - Para no-aberturas: El precio unitario resulta de `precio_unitario_base + sum(accesorios_unitarios)`. Subtotal = `precio_unitario × cantidad`.
- **Limpieza de Handlers JavaScript**: El editor utiliza `addEventListener()` sin redundancias de `onclick` inline duplicados, y mantiene cache busting dinámico (`?v=<?= filemtime(...) ?>`).
- **Resumen Económico**: Muestra el total vigente calculado con IVA (+ IVA, IVA Incluido o Exento).

---

## 5. Preview y PDF Adaptado (`preview.php`)

- Reutiliza la vista formal de impresión y exportación A4.
- Adapta dinámicamente las filas de la tabla según la categoría:
  - **Abertura**: Datos técnicos, desglose de carpintería y vidrio, accesorios y esquema gráfico.
  - **Vidrio / Espejo / Mosquitero / Premarco**: Medidas y datos propios del ítem; NO muestra "Desglose de la abertura". Incluye accesorios si fueron definidos.
  - **Accesorio / Servicio**: Solo descripción, cantidad, unitario y subtotal; sin dimensiones vacías ni tablas innecesarias.
  - **Observaciones**: Se visualizan con tipografía diferenciada solo si tienen contenido.
  - **Campos personalizados**: Se renderizan como insignias (badges) clave-valor solo si tienen nombre y valor cargados.

### 5.1 Gestión Estructural de Assets y Nota Arquitectónica
- Todos los assets físicos del módulo (`Modules/Presupuestos/Assets/img/`) se referencian exclusivamente mediante `\App\Core\Http\ModuleAssetHandler::url('Presupuestos', 'img/...')`, generando URLs canónicas absolutas `/module-assets/Presupuestos/img/...`. Esto erradica colisiones de resolución relativa en rutas anidadas como `/presupuestos/{id}/preview`.
- **Nota Arquitectónica (Configuración V1)**: El asset `logo-murano.png` ubicado temporalmente en `Modules/Presupuestos/Assets/img/` es provisorio. En la futura fase **Configuración V1**, tanto el logo como los datos fiscales y corporativos pertenecerán a un módulo dedicado (`Configuracion`), y el módulo Presupuestos los consumirá mediante un servicio público desacoplado (`ConfiguracionQueryService`), sin acoplar la identidad institucional a las vistas de presupuestos.

---

## 6. Estados y Reglas de Ciclo de Vida

```text
ESTADO DOCUMENTAL (Exclusivo de Presupuesto.php):
├── BORRADOR      (Abierto a altas de ítems, edición técnica y cambios de precio)
└── CONFIRMADO    (Cerrado formalmente; bloqueo técnico de edición HTTP 403; habilita cobranza y facturación)

ESTADO DE COBRANZA (Derivado en GestionOperativa.php):
├── SIN COBROS    (Total cobrado = $ 0)
├── PARCIAL       (0 < Total cobrado < Total presupuesto)
└── COBRADO       (Total cobrado >= Total presupuesto)

ESTADO DE FACTURACIÓN (Propiedad del módulo Facturación):
├── PENDIENTE     (Presupuesto confirmado sin comprobante adjunto)
└── FACTURADO     (Presupuesto confirmado con factura PDF adjunta)
```

- **Facturación Automática**: Todo presupuesto manual **CONFIRMADO** aparece automáticamente en `Facturación -> Pendientes`. En estado **BORRADOR**, Facturación lo ignora.
- **Inmutabilidad Documental**: Al adjuntar o quitar una factura, el estado del presupuesto **sigue siendo CONFIRMADO**. Facturación no altera el estado del presupuesto.
