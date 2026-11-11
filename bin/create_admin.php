<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Modules\Usuarios\Domain\Usuario;
use App\Modules\Usuarios\Repositories\MySqlUsuarioRepository;
use App\Modules\Usuarios\Services\UsuarioService;

echo "=======================================================\n";
echo " MURANO V2 - CREACIÓN / BOOTSTRAP DE USUARIO ADMIN\n";
echo "=======================================================\n\n";

$repo = new MySqlUsuarioRepository();
$service = new UsuarioService($repo);

// Leer argumentos de CLI si se suministraron: php create_admin.php [usuario] [password] [nombre]
$argvUser = $argv[1] ?? null;
$argvPass = $argv[2] ?? null;
$argvNombre = $argv[3] ?? null;

if ($argvUser === null || $argvPass === null) {
    if (PHP_SAPI === 'cli') {
        echo "Modo interactivo:\n";
        echo "Usuario [admin]: ";
        $lineUser = trim((string)fgets(STDIN));
        $usuario = $lineUser !== '' ? $lineUser : 'admin';

        echo "Contraseña inicial: ";
        $linePass = trim((string)fgets(STDIN));
        $password = $linePass;

        echo "Nombre completo [Administrador General]: ";
        $lineNombre = trim((string)fgets(STDIN));
        $nombre = $lineNombre !== '' ? $lineNombre : 'Administrador General';
    } else {
        echo "Error: Este script debe ser ejecutado desde la línea de comandos (CLI).\n";
        exit(1);
    }
} else {
    $usuario = $argvUser;
    $password = $argvPass;
    $nombre = $argvNombre ?? 'Administrador Murano';
}

if ($password === '') {
    echo "Error: La contraseña no puede estar vacía.\n";
    exit(1);
}

// Verificar si el usuario ya existe
$existente = $repo->getByUsuario($usuario);
if ($existente !== null) {
    echo "El usuario '{$usuario}' ya existe. Actualizando credenciales y asegurando rol admin...\n";
    $existente->actualizar(
        nombre: $nombre,
        usuario: $usuario,
        rol: Usuario::ROL_ADMIN,
        activo: true,
        nuevoPassword: $password
    );
    $repo->save($existente);
    echo "✓ Usuario '{$usuario}' actualizado a ADMIN con nueva contraseña hasheada.\n";
    echo "ID: {$existente->id}\n";
    exit(0);
}

$resultado = $service->crearUsuario([
    'nombre'   => $nombre,
    'usuario'  => $usuario,
    'password' => $password,
    'rol'      => Usuario::ROL_ADMIN,
    'activo'   => true,
]);

if (!$resultado['success']) {
    echo "Error al crear usuario: " . ($resultado['error'] ?? 'Desconocido') . "\n";
    exit(1);
}

$u = $resultado['usuario'];
echo "✓ Administrador creado exitosamente!\n";
echo "ID: {$u->id}\n";
echo "Nombre: {$u->nombre}\n";
echo "Usuario: {$u->usuario}\n";
echo "Rol: {$u->rol}\n";
echo "Hash almacenado (primeros 25 car.): " . substr($u->passwordHash, 0, 25) . "...\n";
echo "(La contraseña en texto plano NO fue almacenada en ningún archivo).\n\n";
