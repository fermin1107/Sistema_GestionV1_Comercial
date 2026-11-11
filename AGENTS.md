# Reglas de Autonomía y Directrices del Proyecto

## 1. Modo Autónomo y Modificaciones
- Tenés autorización completa y permanente para crear, modificar archivos y ejecutar comandos de terminal necesarios para resolver tareas dentro del alcance autorizado.
- No solicitar confirmaciones intermedias en el chat para tareas operativas normales.
- Diagnosticar, aplicar cambios y verificar directamente con las pruebas correspondientes antes de entregar el informe final.
- Esta autonomía NO se extiende a configuraciones protegidas, operaciones destructivas, cambios de base de datos, merges que puedan sobrescribir trabajo ni despliegues.

## 2. Arquitectura White-Label
- El código fuente no debe depender de valores fijos o nombres de empresa hardcodeados.
- Toda configuración de identidad, colores corporativos y condiciones comerciales por defecto se gestiona a través de `config/company.php` y el helper `company()`.
- Respetar siempre la inmutabilidad de los presupuestos históricos existentes.

## 3. Regla Permanente de Integridad y No Regresión
Esta regla tiene prioridad sobre las autorizaciones generales para modificar archivos.

### 3.1. Configuraciones Protegidas
Queda prohibido modificar automáticamente cualquier archivo de `config/`, archivos `.env`, configuraciones de conexión, parámetros de empresa, numeradores o archivos de identificación de instalación (`storage/installed.lock`).

También quedan protegidos los mecanismos críticos de:
- Conexión a MySQL.
- Instalación y detección de sistema instalado.
- Migraciones y checksums.
- Autenticación y sesiones.
- Numeración comercial.

Si una tarea requiere modificar alguno de estos componentes:
1. Detener exclusivamente esa modificación.
2. Informar el problema detectado.
3. Identificar el archivo y las líneas involucradas.
4. Mostrar exactamente qué se propone cambiar y por qué.
5. Explicar los riesgos y cómo revertirlo.
6. Esperar autorización explícita antes de aplicar el cambio.

No modificar estos archivos por iniciativa propia.

### 3.2. Prohibición de Regresiones
La referencia de funcionamiento es la rama:
`rescate/version-funcional-2026-11-11`

- No recuperar automáticamente código de ramas anteriores.
- No sobrescribir funcionalidades existentes con versiones antiguas.
- No realizar refactorizaciones generales durante correcciones puntuales.
- No alterar módulos ajenos al trabajo solicitado.
- Toda funcionalidad que ya opera correctamente debe continuar funcionando después de cada actualización.

### 3.3. Control de Cambios
Antes de modificar código:
- Identificar el commit base.
- Comprobar el estado de Git.
- Identificar los archivos que requiere la tarea.
- Respetar los cambios locales existentes.

Después de modificar:
- Informar los archivos modificados.
- Verificar que no se alteró ningún archivo protegido sin autorización.
- Ejecutar pruebas de la funcionalidad modificada y de sus dependencias.
- Comprobar que los assets originales (`Modules/<Modulo>/Assets/`) y públicos (`public/module-assets/<Modulo>/`) correspondientes estén actualizados.
- Mostrar las diferencias relevantes antes de publicar.

### 3.4. Bases de Datos
Nunca ejecutar automáticamente:
- Instalaciones limpias.
- Restauraciones de bases de datos.
- Eliminaciones o reinicializaciones de datos.
- Migraciones en producción.
- Cambios de conexión a otra base.

Toda modificación de estructura o datos debe informarse previamente y requerir autorización específica.

### 3.5. Publicación y Releases
- Cada actualización destinada a DonWeb debe entregarse mediante un ZIP incremental con los archivos necesarios y sus rutas originales.
- Mantener la estructura modular: recursos originales en `Modules/<Modulo>/Assets/` y públicos en `public/module-assets/<Modulo>/`.
- Nunca publicar automáticamente.
- No modificar configuraciones del hosting.

### 3.6. Objetivo General
Preservar siempre la última versión funcional validada. Ninguna mejora nueva debe provocar que MuranoV2 pierda una función que ya estaba operativa.
