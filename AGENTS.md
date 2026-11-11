# Reglas de Autonomía y Directrices del Proyecto

## 1. Modo Autónomo y Modificaciones
- Tenés autorización completa y permanente para crear, modificar archivos y ejecutar comandos de terminal necesarios para resolver tareas.
- No solicitar confirmaciones intermedias en el chat.
- Diagnosticar, aplicar cambios y verificar directamente con las pruebas correspondientes antes de entregar el informe final.

## 2. Arquitectura White-Label
- El código fuente no debe depender de valores fijos o nombres de empresa hardcodeados.
- Toda configuración de identidad, colores corporativos y condiciones comerciales por defecto se gestiona a través de `config/company.php` y el helper `company()`.
- Respetar siempre la inmutabilidad de los presupuestos históricos existentes.
