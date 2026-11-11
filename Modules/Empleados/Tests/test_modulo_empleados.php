<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use App\Core\Auth\Auth;
use App\Core\Database\Connection;
use App\Core\Http\ModuleLoader;
use App\Core\Http\Router;
use App\Modules\Empleados\Services\EmpleadoService;

echo "=== TEST: VERIFICACIÓN DEL MÓDULO EMPLEADOS V1 ===" . PHP_EOL . PHP_EOL;

$pdo = Connection::getPdo();
$service = new EmpleadoService();

// 1. Descubrimiento vía ModuleLoader
echo "1. Probando descubrimiento en ModuleLoader..." . PHP_EOL;
$loader = new ModuleLoader();
$discovered = $loader->getDiscoveredModules();
assert(isset($discovered['Empleados']), "ModuleLoader debe descubrir dinámicamente Empleados");
echo "   [OK] Empleados descubierto correctamente por ModuleLoader." . PHP_EOL;

$nav = $loader->getNavigation();
assert(isset($nav['empleados']), "La navegación de Empleados debe estar registrada");
assert($nav['empleados']['url'] === '/empleados', "La URL debe ser /empleados");
assert($nav['empleados']['badge'] === 'Activo', "El badge debe ser Activo");
echo "   [OK] Navegación registrada y sin badge PRÓX." . PHP_EOL;

// 2. Registro de rutas en Router
echo "2. Probando registro de rutas en Router..." . PHP_EOL;
$router = new Router();
$loader->registerRoutes($router);
echo "   [OK] Rutas de Empleados registradas sin excepciones." . PHP_EOL;

// 3. Crear empleado de prueba
echo "3. Probando creación de empleado..." . PHP_EOL;
$empId = $service->crearEmpleado([
    'nombre'            => 'Empleado Test Automatizado',
    'puesto'            => 'Taller y Montaje',
    'sueldo_referencia' => 900000.00,
    'telefono'          => '11 5555-1234',
    'fecha_ingreso'     => date('Y-m-d'),
]);
assert($empId > 0, "El ID del empleado debe ser mayor a 0");
echo "   [OK] Empleado creado con ID {$empId}." . PHP_EOL;

// 4. Actualizar empleado
echo "4. Probando actualización de empleado..." . PHP_EOL;
$service->actualizarEmpleado($empId, [
    'nombre'            => 'Empleado Test Modificado',
    'puesto'            => 'Taller General',
    'sueldo_referencia' => 950000.00,
    'telefono'          => '11 5555-9999',
]);
$ficha = $service->obtenerFichaEmpleado($empId);
assert($ficha['empleado']->nombre === 'Empleado Test Modificado', "El nombre debe estar actualizado");
assert($ficha['empleado']->puesto === 'Taller General', "El puesto debe estar actualizado");
assert($ficha['empleado']->sueldoReferencia === 950000.00, "El sueldo debe ser 950000.00");
echo "   [OK] Empleado actualizado con éxito." . PHP_EOL;

// 5. Registrar adelanto
echo "5. Probando registro de adelanto..." . PHP_EOL;
$movAdelantoId = $service->registrarAdelanto($empId, date('Y-m-d'), 120000.00, 'Adelanto de prueba quincena', 'Marcelo');
assert($movAdelantoId > 0, "El movimiento de adelanto debe generarse con ID > 0");
echo "   [OK] Adelanto de $120.000 registrado (ID: {$movAdelantoId})." . PHP_EOL;

// 6. Probar validación de no importes negativos
echo "6. Probando validación anti-negativos en adelantos..." . PHP_EOL;
$rechazoNegativo = false;
try {
    $service->registrarAdelanto($empId, date('Y-m-d'), -5000.00);
} catch (InvalidArgumentException $e) {
    $rechazoNegativo = true;
}
assert($rechazoNegativo, "Debe rechazar adelantos negativos");
echo "   [OK] Adelantos negativos rechazados correctamente." . PHP_EOL;

// 7. Registrar tardanza
echo "7. Probando registro de tardanza..." . PHP_EOL;
$movTardanzaId = $service->registrarTardanza($empId, date('Y-m-d'), 35, 'Demora colectivo', 'Marcelo');
assert($movTardanzaId > 0, "El movimiento de tardanza debe generarse con ID > 0");
echo "   [OK] Tardanza de 35 minutos registrada (ID: {$movTardanzaId})." . PHP_EOL;

// 8. Verificar cálculos de ficha y saldo
echo "8. Verificando cálculo de métricas y saldo..." . PHP_EOL;
$fichaActualizada = $service->obtenerFichaEmpleado($empId);
assert($fichaActualizada['metricas']['adelantos_mes'] === 120000.00, "Adelantos del mes debe ser 120000.00");
assert($fichaActualizada['metricas']['tardanzas_mes'] === 1, "Tardanzas del mes debe ser 1");
assert($fichaActualizada['metricas']['minutos_tardanzas_mes'] === 35, "Minutos debe ser 35");
// Saldo = 950000 - 120000 = 830000
assert($fichaActualizada['saldo'] === 830000.00, "Saldo debe ser 830000.00");
echo "   [OK] Saldo calculado exactamente: 950.000 - 120.000 = $830.000." . PHP_EOL;

// 9. Verificar saldo negativo si adelanto > sueldo
echo "9. Verificando saldo negativo..." . PHP_EOL;
$service->registrarAdelanto($empId, date('Y-m-d'), 900000.00, 'Adelanto extraordinario', 'Marcelo');
$fichaConSaldoNegativo = $service->obtenerFichaEmpleado($empId);
// Total adelantos = 120000 + 900000 = 1020000. Saldo = 950000 - 1020000 = -70000
assert($fichaConSaldoNegativo['saldo'] === -70000.00, "El saldo negativo debe permitirse (-70000)");
echo "   [OK] Saldo negativo permitido correctamente: -$70.000." . PHP_EOL;

// 10. Desactivar y reactivar
echo "10. Probando toggle de estado activo/inactivo..." . PHP_EOL;
$service->cambiarEstado($empId, false);
$empInactivo = $service->obtenerFichaEmpleado($empId)['empleado'];
assert($empInactivo->activo === false, "El empleado debe estar inactivo");
$service->cambiarEstado($empId, true);
$empActivo = $service->obtenerFichaEmpleado($empId)['empleado'];
assert($empActivo->activo === true, "El empleado debe estar activo");
echo "   [OK] Cambio de estado activo/inactivo verificado." . PHP_EOL;

// 11. Eliminar empleado y verificar CASCADE
echo "11. Probando eliminación definitiva y ON DELETE CASCADE..." . PHP_EOL;
$service->eliminarEmpleado($empId);
assert($service->obtenerFichaEmpleado($empId) === null, "El empleado debe estar eliminado");
$movsHuerfanos = (int)$pdo->query("SELECT COUNT(*) FROM `empleado_movimientos` WHERE `empleado_id` = {$empId}")->fetchColumn();
assert($movsHuerfanos === 0, "Los movimientos asociados deben haberse eliminado en cascada");
echo "   [OK] Empleado y movimientos asociados eliminados en cascada (0 huérfanos)." . PHP_EOL;

echo PHP_EOL . "=== TODAS LAS PRUEBAS PASARON EXITOSAMENTE (11/11) ===" . PHP_EOL;
