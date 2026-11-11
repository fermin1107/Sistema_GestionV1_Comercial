# Principios Arquitectónicos — Sistema_GestionV1

## 1. Principio de Inmutabilidad de Documentos Transaccionales (Snapshot Pattern)

> **REGLA FUNDAMENTAL:**
> Los documentos transaccionales deben conservar snapshots históricos de todos los datos que afecten su contenido comercial.
> Un presupuesto, venta, factura o remito emitido o guardado **NUNCA debe recalcularse ni alterarse retroactivamente utilizando datos maestros actuales**.

### Separación Conceptual: Catálogo Maestro vs. Documento Transaccional

1. **Datos Maestros (Catálogo / Padrón):**
   - Entidades: `articulos`, `listas_precios`, `clientes`, `empresas`.
   - Propósito: Sirven **únicamente para inicializar y sugerir valores al momento de crear un nuevo documento**.
   - Naturaleza: Mutables a lo largo del tiempo (cambian precios, descripciones, domicilios, razones sociales, condiciones comerciales).

2. **Documentos Transaccionales (Históricos Legales / Comerciales):**
   - Entidades: `presupuestos`, `presupuesto_items`, `ventas`, `venta_items`, `facturas`, `factura_items`, `remitos`.
   - Naturaleza: **Inmutables en su contenido comercial.**
   - Regla de diseño SQL:
     $$\text{Maestro actual} \centernot\longrightarrow \text{Histórico}$$

### Reglas Específicas de Persistencia SQL

1. **Precios y Descripciones de Artículos:**
   - La tabla de ítems (`presupuesto_items`, `venta_items`) almacena de forma independiente:
     - `articulo_id` (FK informativa/trazabilidad).
     - `codigo_historico` (VARCHAR).
     - `descripcion_historica` (VARCHAR / TEXT).
     - `precio_unitario_historico` (DECIMAL(15,2)).
     - `alicuota_iva_historica` (DECIMAL(5,2)).
   - Si el artículo cambia de precio o de nombre en el catálogo, el ítem transaccional conserva intactos sus valores originales.

2. **Condiciones Comerciales de la Empresa:**
   - Si la empresa modifica sus condiciones comerciales por defecto (anticipo, plazo de entrega, validez de oferta, cláusulas de ajuste):
     - Los nuevos presupuestos tomarán los nuevos valores.
     - Los presupuestos ya guardados mantienen el snapshot de las condiciones vigentes al momento de su emisión (almacenadas en `condiciones_snapshot_json` o campos específicos del documento).

3. **Datos de Identidad y Fiscales de la Empresa Emisora:**
   - Si la empresa cambia su razón social, CUIT, domicilio o teléfono en la tabla `empresas`:
     - Los documentos históricos conservan la cabecera fiscal con la que fueron emitidos legalmente.

4. **Datos del Cliente:**
   - Si el cliente actualiza su razón social, CUIT o condición de IVA en el padrón de `clientes`:
     - Los documentos ya emitidos conservan el snapshot de los datos del cliente con los que se confeccionó el comprobante.

---

## 2. Precisión Numérica Monetaria (DECIMAL)

- Todo importe monetario (precios, costos, descuentos, totales, impuestos) se almacena utilizando `DECIMAL(15,2)`.
- Queda terminantemente prohibido el uso de `FLOAT`, `DOUBLE` o `VARCHAR` para representar valores monetarios en la base de datos.

---

## 3. Desacoplamiento de Persistencia (Arquitectura Repository)

```text
Controladores / UI
        ↓
Servicios de Aplicación / Dominio
        ↓
Contratos (Repository Interfaces)
        ↓
Implementaciones SQL (SqlRepository)
        ↓
PDO / MySQL (utf8mb4_unicode_ci)
```

- Los controladores y vistas no ejecutan sentencias SQL ni conocen PDO directamente.
- Todo acceso a base de datos se realiza a través de repositorios desacoplados.

---

## 4. Marco Fiscal y Ámbito de Aplicación: Mercado Argentino

> **ORIENTACIÓN FISCAL Y COMERCIAL:**
> `Sistema_GestionV1` está **orientado comercial y fiscalmente a la República Argentina**.
> La instalación objetivo del sistema opera bajo la normativa impositiva, comercial y laboral argentina.

### Precisiones de Diseño:

1. **Entidad `empresas` (Instalación Objetivo):**
   - Utiliza de forma nativa campos fiscales y tributarios argentinos:
     - `cuit` (Clave Única de Identificación Tributaria).
     - `condicion_iva` (Responsable Inscripto, Monotributo, Exento, etc.).
     - `iibb` (Ingresos Brutos / Convenio Multilateral).
     - `inicio_actividades` (Fecha formal de inicio ante el fisco).
   - El soporte White-Label permite instalar el sistema en diferentes empresas, pero su lógica de facturación y fiscalidad está diseñada para el marco regulatorio argentino.

2. **Entidad `clientes` (Alcance de su Flexibilidad):**
   - La flexibilidad de campos documentales en `clientes` (`documento_tipo`, `documento_numero`, `documento_normalizado`, `documento_pais_codigo`, `pais_codigo` y restricciones `CHECK` asociadas) **se conserva intacta** porque ya está implementada y otorga solidez técnica a nivel motor.
   - **No obstante, esto no implica que el producto deba diseñarse ni complejizarse como un sistema fiscal internacional multi-país.**
   - En la práctica operativa de `Sistema_GestionV1`, los tipos habituales de documentos serán `CUIT`, `DNI`, `CUIL` y `Pasaporte`, y la condición fiscal por defecto responderá a la estructura tributaria local (IVA, percepciones, retenciones).
