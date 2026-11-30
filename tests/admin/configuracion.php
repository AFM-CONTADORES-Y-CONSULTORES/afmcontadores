<?php
error_reporting(E_ALL);
set_error_handler(function ($nivel, $mensaje, $archivo, $linea) {
    throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
});

$raiz = dirname(__DIR__, 2);
require $raiz . '/app/configuracion.php';

function comprobar($condicion, $mensaje)
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function base_config_prueba()
{
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(file_get_contents(dirname(__DIR__, 2) . '/app/schema.sql'));
    $hash = password_hash('ContrasenaInicial123', PASSWORD_DEFAULT);
    $st = $pdo->prepare('INSERT INTO usuarios (nombre, correo, password_hash) VALUES (?, ?, ?)');
    $st->execute(['David Flores Chalas', 'login-admin@afmcontadores.com', $hash]);
    return $pdo;
}

$pruebas = [];

$pruebas['valores por defecto y cálculo de inicial'] = function () {
    $pdo = base_config_prueba();
    $contacto = sitio_contacto($pdo);
    comprobar($contacto['correo'] === 'contacto@afmcontadores.com', 'Correo por defecto incorrecto.');
    comprobar($contacto['telefono_href'] === 'tel:+529212552550', 'Href tel por defecto incorrecto.');
    comprobar($contacto['whatsapp_href'] === 'https://wa.me/529212552550', 'Href WhatsApp por defecto incorrecto.');
    comprobar(admin_inicial('  álvaro Pérez') === 'Á', 'Inicial Unicode incorrecta.');
    comprobar(admin_inicial('') === 'A', 'Inicial vacía incorrecta.');
};

$pruebas['guardar perfil actualiza nombre y contacto público sin alterar correo de acceso'] = function () {
    $pdo = base_config_prueba();
    $mal = admin_perfil_guardar($pdo, 1, [
        'nombre'            => '   ',
        'correo_contacto'   => 'no-es-correo',
        'telefono_contacto' => '123',
    ]);
    comprobar(count($mal['errores']) === 3, 'No rechazó datos inválidos.');

    $ok = admin_perfil_guardar($pdo, 1, [
        'nombre'            => 'Erick Daniel Martínez',
        'correo_contacto'   => 'atencion@afmcontadores.com',
        'telefono_contacto' => '921 111 2233',
    ]);
    comprobar(!$ok['errores'], 'Rechazó datos válidos.');

    $usuario = admin_obtener_usuario($pdo, 1);
    comprobar($usuario['nombre'] === 'Erick Daniel Martínez', 'No actualizó el nombre.');
    comprobar($usuario['correo'] === 'login-admin@afmcontadores.com', 'Modificó el correo de acceso.');

    $contacto = sitio_contacto($pdo);
    comprobar($contacto['correo'] === 'atencion@afmcontadores.com', 'No guardó correo público.');
    comprobar($contacto['telefono_local'] === '921 111 2233', 'Teléfono local incorrecto.');
    comprobar($contacto['telefono_intl'] === '+52 921 111 2233', 'Teléfono internacional incorrecto.');
    comprobar($contacto['telefono_href'] === 'tel:+529211112233', 'Href tel incorrecto.');
    comprobar($contacto['whatsapp_href'] === 'https://wa.me/529211112233', 'Href WhatsApp incorrecto.');
    comprobar($contacto['actualizado_en'] !== null, 'Falta fecha de actualización.');
};

$pruebas['cambio de contraseña valida actual, longitud y coincidencia'] = function () {
    $pdo = base_config_prueba();
    $malActual = admin_password_cambiar($pdo, 1, [
        'password_actual'    => 'Incorrecta1234',
        'password_nueva'     => 'NuevaClaveSegura2026',
        'password_confirmar' => 'NuevaClaveSegura2026',
    ]);
    comprobar(isset($malActual['errores']['password_actual']), 'Aceptó contraseña actual incorrecta.');

    $corta = admin_password_cambiar($pdo, 1, [
        'password_actual'    => 'ContrasenaInicial123',
        'password_nueva'     => 'corta',
        'password_confirmar' => 'otra',
    ]);
    comprobar(isset($corta['errores']['password_nueva'], $corta['errores']['password_confirmar']), 'Aceptó contraseña corta o distinta.');

    $igual = admin_password_cambiar($pdo, 1, [
        'password_actual'    => 'ContrasenaInicial123',
        'password_nueva'     => 'ContrasenaInicial123',
        'password_confirmar' => 'ContrasenaInicial123',
    ]);
    comprobar(isset($igual['errores']['password_nueva']), 'Permitió repetir la misma contraseña.');

    $ok = admin_password_cambiar($pdo, 1, [
        'password_actual'    => 'ContrasenaInicial123',
        'password_nueva'     => 'NuevaClaveSegura2026',
        'password_confirmar' => 'NuevaClaveSegura2026',
    ]);
    comprobar(!$ok['errores'], 'No permitió un cambio de contraseña válido.');

    $hashNuevo = $pdo->query('SELECT password_hash FROM usuarios WHERE usuario_id = 1')->fetchColumn();
    comprobar(password_verify('NuevaClaveSegura2026', $hashNuevo), 'El nuevo hash no verifica.');
    comprobar(!password_verify('ContrasenaInicial123', $hashNuevo), 'El hash anterior siguió activo.');
};

$pruebas['quitar foto limpia columna y archivo propio'] = function () {
    $pdo = base_config_prueba();
    $dir = sys_get_temp_dir() . '/afm-perfil-' . bin2hex(random_bytes(4));
    mkdir($dir);
    $archivo = str_repeat('b', 32) . '.png';
    file_put_contents($dir . '/' . $archivo, 'img');
    $pdo->prepare('UPDATE usuarios SET foto = ? WHERE usuario_id = 1')->execute(['/uploads/perfil/' . $archivo]);

    admin_foto_quitar($pdo, 1, $dir);
    comprobar(admin_obtener_usuario($pdo, 1)['foto'] === null, 'No limpió la columna foto.');
    comprobar(!is_file($dir . '/' . $archivo), 'No eliminó el archivo anterior.');
    rmdir($dir);
};

$fallos = 0;
foreach ($pruebas as $nombre => $prueba) {
    try {
        $prueba();
        echo 'OK: ' . $nombre . PHP_EOL;
    } catch (Throwable $e) {
        $fallos++;
        fwrite(STDERR, 'ERROR: ' . $nombre . ': ' . $e->getMessage() . PHP_EOL);
    }
}
echo count($pruebas) . ' escenarios; ' . $fallos . ' fallos.' . PHP_EOL;
exit($fallos ? 1 : 0);
