# MÓDULO CLIENTES — MURANOV2

## 1. Responsabilidad del Módulo

El módulo **Clientes** (`Modules/Clientes/`) centraliza el padrón de clientes y contactos comerciales de MuranoV2:
- Registro y mantenimiento de clientes (Razón social, CUIT/DNI, teléfonos, correos electrónicos, domicilios y contactos).
- Validación estricta de unicidad fiscal de CUIT/DNI y formato de correo electrónico.
- Administración del estado operativo (activo / inactivo).

---

## 2. Servicios Públicos y Desacoplamiento

Para garantizar la independencia modular y evitar accesos directos al almacenamiento (`storage/clientes/`), el módulo expone servicios especializados:

### 2.1 `ClienteQueryService` (Consulta Desacoplada de Solo Lectura)
Ubicación: `App\Modules\Clientes\Services\ClienteQueryService`

Utilizado por módulos externos (como **Presupuestos**) para buscar y obtener clientes sin acoplarse al repositorio ni a la persistencia interna:
- `buscar(string $texto): array`: Búsqueda predictiva por coincidencia parcial en nombre, CUIT/DNI, teléfono o email.
- `obtenerPorId(string $id): ?array`: Obtiene los datos del cliente en array asociativo plano (incluyendo alias normalizado `nombre`).

### 2.2 `ClienteService` (Lógica de Negocio y Validaciones)
Ubicación: `App\Modules\Clientes\Services\ClienteService`

- `crearCliente(array $datos): array`: Valida obligatoriedad de nombre/razón social, normalización y formato de email, y unicidad fiscal de CUIT/DNI.
- `actualizarCliente(string $id, array $datos): array`: Modifica datos de contacto y comerciales.
- `cambiarEstado(string $id, bool $activo): bool`: Activa o desactiva clientes en el sistema.

---

## 3. Integración con Presupuestos

### 3.1 Alta Rápida desde Presupuesto Manual
Desde la pantalla de alta de Presupuesto Manual (`/presupuestos/nuevo`), se permite la creación ágil de clientes sin abandonar el flujo comercial:
```text
Crear cliente rápido (Modal)
         ↓
Validar con ClienteService (Reglas de Clientes)
         ↓
Guardar en storage/clientes/
         ↓
Retornar cliente_id y datos normalizados
         ↓
Seleccionar automáticamente en Presupuesto y precargar Snapshot
```

### 3.2 Vínculo Vivo vs. Snapshot Histórico
Todo Presupuesto Manual almacena:
1. **`cliente_id`**: Vínculo al registro vivo en Clientes.
2. **Snapshot de Datos al Emitir**: Copia inmutable de nombre, CUIT/DNI, dirección, teléfono, email y contacto.

> **Principio de Documento Histórico:**
> Si un cliente cambia su domicilio o teléfono en el módulo Clientes, los presupuestos previamente emitidos **no cambian retroactivamente**, preservando el valor legal y fiscal del presupuesto.
