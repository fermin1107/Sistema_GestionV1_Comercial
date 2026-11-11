# Registro Histórico Exhaustivo de Cambios &bull; MuranoV2_Hosting

Este documento recopila el detalle completo de todos los archivos creados, modificados y ajustados en la copia independiente **`MuranoV2_Hosting`** para garantizar su funcionamiento pleno tanto en la raíz de un entorno local (`localhost:8000`) como en subdirectorios de hosting compartido (ej: `https://muranoproyectos.com.ar/MuranoV2_Hosting/public/`).

> **Regla de oro de seguridad:** La carpeta original `MuranoV2` se mantiene 100% inalterada (`master` limpio). Todos los cambios aquí descriptos pertenecen únicamente a `MuranoV2_Hosting`.

---

## 1. Archivos Nuevos Creados

### `Core/Support/Url.php`
- **Función**: Gestor centralizado y agnóstico de rutas y URLs de la aplicación.
- **Capacidades**:
  - `Url::basePath()`: Obtiene la ruta base del entorno. Si se ejecuta en desarrollo local (`localhost:8000` o `cli-server`), asume automáticamente la raíz (`''`). En hosting, toma `config/app.php['app']['base_url']` o deduce por `$_SERVER['SCRIPT_NAME']`. Permite desarrollar en local y subir por FTP sin cambiar configuraciones a mano.
  - `Url::to(string $path)`: Resuelve enlaces absolutos con el prefijo base correspondiente.
  - `Url::asset(string $path)`: Resuelve rutas de estáticos (CSS, JS, imágenes).
  - `Url::redirect(string $path, int $status = 302)`: Emite cabecera `Location` con la URL base calculada y finaliza el script (`exit`).

### `Core/Support/helpers.php`
- **Función**: Provee funciones globales de acceso rápido en cualquier archivo PHP o vista:
  - `url(string $path = '')`: Invoca `Url::to($path)`.
  - `asset(string $path)`: Invoca `Url::asset($path)`.
  - `redirect(string $path)`: Invoca `Url::redirect($path)`.

### `.htaccess` (En la raíz del proyecto)
- **Función**: Redirección RewriteEngine hacia `public/` para servidores Apache donde el DocumentRoot apunta a la carpeta raíz del proyecto y no a `/public/`.

---

## 2. Modificaciones en el Núcleo (Core & Configuración)

### `config/app.php`
- Definición de `'base_url' => '/MuranoV2_Hosting/public'` para adaptarse a la estructura del hosting.
- Seteo de `'environment' => 'production'`.

### `composer.json`
- Incorporación de `"files": ["Core/Support/helpers.php"]` en la sección `"autoload"`.
- Regenerado el autoloader de Composer (`composer dump-autoload`).

### `public/index.php`
- **Manejo inteligente de errores:** En modo producción (`environment === 'production'`), desactiva `display_errors` y silencia warnings de extensiones de seguridad del servidor (como *snuffleupagus* / WAFs) para evitar que se impriman textos molestos en la cabecera.
- **Captura global de errores (try/catch):** Bloque principal que atrapa cualquier excepción fatal no controlada e imprime un informe limpio en caso de fallo crítico en lugar de un error 500 genérico.
- **Normalización de URI:** Elimina el prefijo `basePath()` de la `REQUEST_URI` antes de pasarla al enrutador y al control de autenticación.

### `Core/Http/Router.php`
- En el método `dispatch()`, normaliza la ruta solicitada eliminando `Url::basePath()` antes de evaluar las expresiones regulares de las rutas registradas.

### `Core/Http/ModuleAssetHandler.php`
- En el método `url()`, envuelve la ruta calculada con `url(...)` para servir assets de módulos respetando la carpeta base.

### `Core/Auth/Auth.php`
- En `Auth::requireLogin()`, reemplazado el hardcoded `header('Location: /login')` por `redirect('/login')`.

### `Core/Http/LoginController.php`
- Reemplazadas las redirecciones duras `header('Location: /')` y `header('Location: /login')` por `redirect('/')` y `redirect('/login')`.
- En las respuestas JSON de login y logout, actualizados los campos de retorno a `url('/')` y `url('/login')`.

---

## 3. Modificaciones en Layouts y Vistas Globales

### `Core/UI/Layout/app.php`
- Hojas de estilo maestras (`theme.css`, `app.css`, `components.css`) envueltas con `asset(...)`.
- Inyección de `$extraCss` y `$extraJs` adaptada con `url(...)`.

### `Core/UI/Layout/header.php`
- Formulario de logout (`/logout`) adaptado a `<?= url('/logout') ?>`.

### `Core/UI/Layout/sidebar.php`
- Enlaces de la marca y logo apuntan a `<?= url('/') ?>` e imagen a `<?= asset('assets/img/logo-murano.png') ?>`.
- Menú "Inicio" y enlaces dinámicos de módulos envueltos en `url(...)`.
- Acceso a diagnóstico técnico en el pie apunta a `<?= url('/presupuestos/diagnostico') ?>`.

### `Core/UI/Auth/login.php`
- Formulario de autenticación modificado a `action="<?= url('/login') ?>"`.
- Assets de estilos y logotipo envueltos con `asset(...)`.

### `Core/UI/Dashboard/index.php`
- Enlaces de tarjetas rápidas ("Abrir en Editor", "Vista previa") convertidos a `<?= url('/presupuestos/...') ?>`.
- Enlaces "Ingresar al módulo &rarr;" convertidos a `<?= url(...) ?>` para Presupuestos, Clientes, Facturación y Diagnóstico.

---

## 4. Modificaciones en Módulos de la Aplicación

### Módulo Presupuestos
- **`Controllers/PresupuestoController.php`**:
  - `$saveUrl`, `$restoreUrl`, `$confirmUrl`, `$previewUrl`, `$diagnosticUrl` adaptados con `url(...)`.
  - `$returnUrl` en `preview()` adaptado con `url('/presupuestos/' . urlencode($id))` (corrige el enlace del botón "Volver al Editor de Presupuesto").
  - Redirecciones en `eliminar()` y `anular()` adaptadas con `redirect('/presupuestos')` y `url('/presupuestos')`.
  - Corrección de sintaxis PHP en `renderNotFound()`.
- **`Controllers/PresupuestosController.php`**:
  - Redirección tras crear presupuesto adaptada con `redirect(...)`.
- **`Controllers/ImportController.php`**:
  - Redirección al cancelar staging adaptada con `redirect('/presupuestos')`.
- **`Controllers/DiagnosticoController.php`**:
  - Enlaces de diagnóstico adaptados con `url(...)`.
- **`Views/index.php`**:
  - Todos los botones y links adaptados con `url(...)`.
  - Función JS de botón **"Enviar por mail"**: fetch URL corregido para usar `baseUrl` dinámico (`url('/presupuestos')`).
- **`Views/preview.php`**:
  - Imágenes de esquemas/tipologías: `src` corregido a `<?= url('/presupuestos/' . urlencode($presupuesto->numero) . '?img=' . urlencode($t->drawing['archivo'])) ?>`.
  - Botón "Volver al Editor": recibe el `$returnUrl` con base dinámica corregida.
  - **Rediseño y Jerarquía Visual del Presupuesto (Vista Web y PDF)**:
    - **Cabecera Institucional Clásica y Limpia**: El logotipo se mantiene arriba con proporción real y debajo se ubica la dirección, teléfono, email y enlace activo a `www.muranoproyectos.com.ar` (eliminando el texto duplicado de la razón social bajo el logo).
    - **Código QR Institucional en el Pie**: El QR se reubicó en el pie de página junto a las leyendas legales y la firma de conformidad del cliente, logrando una cabecera más despejada y un cierre de documento tecnológico y profesional.
    - **Banner de Cliente y Obra compacto**: Altura y márgenes optimizados (`padding: 8px 14px`, fuentes más proporcionadas) para no devorar espacio vertical innecesario.
    - **Mayor protagonismo y visibilidad técnica**: Se amplió el ancho de la columna de planos/esquemas (`width: 150px`) y las miniaturas de tipologías a `145×95px` con borde nítido y sombra suave para que los detalles arquitectónicos se distingan con total claridad.
    - **Precios más discretos y equilibrados**: Tamaño de tipografía de *Precio Unitario* y *Subtotal* reducido (`11px` y `11.5px`) para que el documento no grite números y mantenga una estética ejecutiva de alta gama.
    - **Optimización de Impresión / Guardado en PDF (`@media print`)**: Compactación inteligente de márgenes, logo escalado con amplitud (hasta 320×75px) tanto en pantalla como en PDF, y eliminación de bloques blancos o saltos involuntarios.
- **`Views/editor.php`**:
  - Configuración de `window.MuranoPresupuesto` con rutas dinámicas vía `url(...)`.
  - Esquemas de tipologías y formularios adaptados con `url(...)`.
- **`Views/nuevo.php`**:
  - Formulario de alta y llamadas AJAX de búsqueda rápida de clientes (`api/clientes`, `api/clientes/rapido`) adaptadas con `url(...)`.
- **`Views/importar.php`**:
  - Enlaces y formularios de carga de archivos adaptados con `url(...)`.
- **`Assets/js/presupuestos.js`**:
  - Acciones de anular y eliminar adaptadas para respetar la ruta base de la aplicación.

### Módulo Clientes
- **`Controllers/ClientesController.php`**:
  - Redirecciones de operaciones adaptadas con `redirect(...)` y `url(...)`.
- **`Views/index.php`, `Views/detalle.php`, `Views/formulario.php`**:
  - Filtros, enlaces a fichas de clientes y acciones adaptados con `url(...)`.
  - **`Views/formulario.php`**: Formulario `$actionUrl` (alta/edición) y botón "Cancelar" envueltos con `url(...)` dinámico para resolver correctamente en subdirectorios de hosting.

### Módulo Usuarios
- **`Controllers/UsuariosController.php`**:
  - Redirecciones de alta, edición, estado y borrado adaptadas con `redirect('/usuarios')` y `url('/usuarios')`.
  - Corrección de sintaxis PHP en `renderNotFound()`.
- **`Views/index.php` y `Views/formulario.php`**:
  - Enlaces de "+ Nuevo Usuario", filtros de estado y formularios adaptados con `url(...)`.
  - **`Views/formulario.php`**: Atributo `action` del formulario de alta/edición envuelto con `url(...)`.

### Módulo Facturación
- **`Controllers/FacturacionController.php`**:
  - Redirecciones al adjuntar, reemplazar o quitar facturas adaptadas con `redirect(...)` y `url(...)`.
- **`Views/index.php` y `Views/detalle.php`**:
  - Pestañas de estado (`pendientes`, `facturados`, `todos`), enlaces de descarga y formularios adaptados con `url(...)`.

---

## 5. Módulos Nuevos Incorporados

### `Modules/Articulos` (Catálogo & Lista de Precios de Aberturas)
- **Controlador**: `Modules/Articulos/Controllers/ArticulosController.php`.
- **Vistas**: 
  - `Modules/Articulos/Views/index.php`: Panel corporativo con métricas en tiempo real, buscador en vivo, filtros por tipología y línea de carpintería, tabla detallada con badges de stock y precios formateados en ARS.
  - `Modules/Articulos/Views/formulario.php`: Formulario de alta y edición con cálculo automático de márgenes y precios de venta.
- **Persistencia**: `storage/articulos/articulos.json` con catálogo inicial precargado (Línea Modena, A30 New, Perfilería y Accesorios).
- **Enrutamiento**: Registrado en `public/index.php` con rutas `/articulos`, `/articulos/nuevo`, `/articulos/{id}/editar`, `/articulos/{id}/eliminar`, etc.

### `Modules/Etiquetas` (Impresión de Etiquetas Húsares H34165 A4)
- **Controlador**: `Modules/Etiquetas/Controllers/EtiquetasController.php`.
- **Vistas**:
  - `Modules/Etiquetas/Views/index.php`: Selector dinámico de etiquetas por presupuesto y artículos, visualizador previo interactivo y botón de impresión optimizado para hojas A4 adhesivas Húsares H34165 (16 etiquetas por hoja, 105 x 37 mm).
- **Enrutamiento**: Registrado en `public/index.php` bajo `/etiquetas`.

---

## 6. Rediseño Corporativo del Sidebar & Estética Visual

### `Core/UI/Layout/sidebar.php` y `public/assets/css/app.css`
- **Fondo Arquitectónico Fundido**: Imagen de arquitectura y vidrio corporativo (`public/assets/img/sidebar-bg-architecture.jpg`) con degradado carbón profundo que garantiza lectura perfecta y contraste óptimo.
- **Líneas Divisorias de 1px**: Cada botón de navegación incorpora una línea divisoria de 1px (`border-bottom: 1px solid rgba(255, 255, 255, 0.08)`) y separadores claros de sección (`border-top: 1px solid rgba(255, 255, 255, 0.5)`).
- **Identidad de Marca Murano**:
  - Logo oficial `public/assets/img/logo-murano.png` integrado de forma nítida.
  - Subtítulo corporativo refinado `PROYECTOS` y texto de sección de alto contraste.
  - Acentos ámbar/naranja noble (`#d97706` / `#f59e0b`) en ítems activos y micro-animaciones.
  - Badges informativos limpios (`PRÓX.` y `DEV`) sin sobrecarga visual.
- **Control de Caché de Estilos**:
  - Inclusión de versión anti-caché `?v=20261006_5` en `Core/UI/Layout/app.php` para actualización instantánea en navegadores cliente.

---

## 8. Arquitectura Definitiva Unificada: Artículos, Lista de Precios, Stock y Ventas

### 8.1 Maestro Único de Artículos (`Modules/Articulos`)
- **Principio**: Fuente maestra única de verdad para la identidad técnica de todos los conceptos de MuranoV2 (`id`, `codigo`, `descripcion`, `tipo_articulo`, `unidad`, `linea`, `largo`, `peso`, `vendible`, `controla_stock`, `activo`).
- **Separación de responsabilidades**: La identidad técnica pertenece a `Articulos`, las tarifas comerciales pertenecen a `ListaPrecios`, y las existencias físicas a `Stock` (Pañol).
- **Regla estricta para Servicios**: Todo concepto con `tipo_articulo === 'servicio'` tiene garantizado `controla_stock = false` a nivel de modelo de dominio, factory y persistencia.
- **Modal de Nuevo Artículo / Edición**: Ajustado con contenedor Flexbox confinado (`overflow: hidden`, `#formArticulo` con `min-height: 0; flex: 1`), cabecera fija, cuerpo con scroll vertical independiente (`overflow-y: auto`), y pie con botones `Cancelar` y `Guardar artículo` siempre visibles y accesibles en cualquier resolución.

### 8.2 Módulo Comercial Lista de Precios (`Modules/ListaPrecios`)
- Administra tarifas comerciales (`precio_publico`, `precio_empresa`) vinculadas al `articulo_id` maestro.
- Sincronización transparente sin duplicación de identidad.

### 8.3 Módulo Pañol / Stock (`Modules/Stock`)
- Control de inventario físico en tiempo real por depósito/ubicación.
- Edición directa de `stock_actual` en modal con generación auditada automática de registros en Kardex.
- Métricas e indicadores visuales de stock bajo y crítico.
- Sanitización de números en punto flotante (`formatearCantidad` para evitar decimales espurios como `24.002000000000002`).

### 8.4 Módulo Ventas / TPV Mostrador (`Modules/Ventas`)
- **Punto de Venta Mostrador (TPV)**:
  - Búsqueda instantánea de productos con información de existencias en tiempo real y soporte para lector de código de barras.
  - Soporte para servicios sin stock físico (`Servicio / Ilimitado`) que ingresan al ticket sin validar existencias en pañol.
  - Búsqueda predictiva con autocompletado en tiempo real de clientes registrados desde `Modules/Clientes`.
  - Selector de **Condición frente al IVA** (*Consumidor Final, Responsable Inscripto, Monotributo, Exento, No Responsable*) y **Alícuota IVA** (*21%, 10.5%, 0%*).
  - Chip con datos fiscales del cliente seleccionado (Nombre, CUIT).
  - Desglose y discriminación en tiempo real en el resumen de venta: **Subtotal**, **Descuento**, **Neto Gravado**, **IVA** y **Total**.
  - Soporte de múltiples formas de pago (*Efectivo, Transferencia, Débito, Crédito, Mercado Pago*) y estados (*Pagado, Pendiente*).
  - Ítems manuales o eventuales sin afectación de inventario.
  - Descuento atómico de existencias físicas en Stock (Pañol) con generación de egreso en Kardex.
- **Historial de Ventas**:
  - Corrección de firma en `JsonVentaRepository::search` y `VentaService::listarVentas` para resolver error 500 y soportar filtros combinados.
  - Visualización de ticket, cliente, condición fiscal, CUIT, detalle de productos, medio de pago, estado y total.
  - Modal de anulación de ventas rediseñado con fondo atenuado (`backdrop-filter`), centrado fijo (`position: fixed`) y soporte de cierre por tecla Escape o clic externo.
  - Anulación compensatoria segura con reintegro de existencias físicas mediante movimiento auditado de INGRESO en Kardex.
- **Comprobante de Venta (Ticket Imprimible)**:
  - Cabecera corporativa White-Label respetando identidad y CUIT de la empresa vía `company()`.
  - Detalle discriminado de cliente, CUIT, condición de IVA, productos, subtotales, neto gravado e IVA liquidado.

---

## 9. Homogeneización Visual Total: Artículos, Lista de Precios y Stock (Pañol)

### 9.1 Orden de Columnas Común
- Se homogeneizó el inicio de las tablas en los tres módulos bajo el estándar:
  `FOTO | CÓDIGO | ARTÍCULO / DESCRIPCIÓN`
- **Miniaturas de Foto**: Tamaño unificado de 34×34px con bordes suaves (`border-radius: 6px`) y fallback icónico SVG por categoría cuando el artículo no posee imagen propia.
- **Descripción en una sola línea**: Textos formateados con `white-space: nowrap`, `overflow: hidden`, `text-overflow: ellipsis` para garantizar limpieza visual y densidad compacta (46–52px por fila).
- **Depuración de redundancias**: En Artículos se removió la columna `CLASIFICACIÓN` al estar ya implícita en la cabecera de categoría.

### 9.2 Encabezados de Categoría Unificados en Acordeón
- Interfaz común tipo acordeón con fondo gris suave (`#E3E6E9`, hover `#D9DDE1`) y borde inferior `#D0D5DA`:
  - Flecha chevron interactiva a la izquierda (`transform: rotate(0deg)` / `rotate(-90deg)`).
  - Título en mayúsculas, negrita y color `#101820`.
  - Contador numérico de artículos tipo píldora a la derecha (`rgba(0, 0, 0, 0.05)`, borde `#D0D5DA`).

### 9.3 Barra Homogénea de Filtros y Búsqueda
- Componente `.homo-filter-bar` idéntico en Artículos, Lista de Precios y Stock:
  - Buscador con lupa integrada y altura fija de 38px.
  - Selectores desplegables estilizados con chevron SVG embebido y altura de 38px.
  - Botones alineados de "Filtrar" y "Limpiar".

### 9.4 Breadcrumb Modular Unificado (`.breadcrumb-murano`)
- Estilo estandarizado:
  - `display: inline-flex`, altura compacta (min 34px), padding `7px 12px`, fondo blanco, borde `#D9E0E7`, radio de 8px y sombra sutil.
  - Separación de 24px respecto al bloque de título (`margin-bottom: 24px;`).
  - Jerarquía coherente:
    - `🏠 Inicio / Artículos`
    - `🏠 Inicio / Lista de Precios`
    - `🏠 Inicio / Pañol / Stock`

---

## 10. Optimización de Carga CSS y Eliminación de FOUC (Flash of Unstyled Content)

- **Diagnóstico**: En `/precios`, las declaraciones de estilos de tablas compactas, filtros y cabeceras de categorías se encontraban en un bloque `<style>` tardío inyectado al final del `<body>`, provocando un parpadeo visual antes de renderizarse.
- **Resolución**:
  - Consolidación de todas las reglas críticas en las hojas de estilo externas (`lista-precios.css`, `stock.css`, `components.css`).
  - Eliminación de bloques `<style>` tardíos al pie de las vistas.
  - Versionado con cache-buster (`?v=3`) en los controladores para garantizar que el navegador enlace y descargue los estilos directamente dentro del `<head>` antes de iniciar el renderizado del DOM.


