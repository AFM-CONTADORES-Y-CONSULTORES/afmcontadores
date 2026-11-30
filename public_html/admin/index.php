<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
requerir_login();

$pdo = db();
$uid = usuario_actual();
$usuario = admin_obtener_usuario($pdo, $uid);
if (!$usuario) {
    cerrar_sesion();
    redirigir('/admin/login.php');
}

$contacto = sitio_contacto($pdo);
$valoresPerfil = [
    'nombre'            => $usuario['nombre'],
    'correo_contacto'   => $contacto['correo'],
    'telefono_contacto' => $contacto['telefono'],
];

$erroresPerfil = [];
$erroresPassword = [];
$errorFoto = '';
$errorGeneral = '';

$mensaje = '';
if (!empty($_SESSION['admin_config_mensaje'])) {
    $mensaje = (string)$_SESSION['admin_config_mensaje'];
    unset($_SESSION['admin_config_mensaje']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        http_response_code(403);
        $errorGeneral = 'La sesión caducó. Recarga la página e inténtalo de nuevo.';
    } else {
        $accion = isset($_POST['accion']) && is_string($_POST['accion']) ? $_POST['accion'] : '';
        $dirFotos = ROOT_PATH . '/public_html/uploads/perfil';

        try {
            if ($accion === 'perfil') {
                $res = admin_perfil_guardar($pdo, $uid, $_POST);
                if (!$res['errores']) {
                    $_SESSION['admin_config_mensaje'] = 'La configuración se guardó correctamente.';
                    redirigir('/admin/');
                }
                $erroresPerfil = $res['errores'];
                $valoresPerfil = $res['datos'];
                http_response_code(422);
            } elseif ($accion === 'foto') {
                $archivo = isset($_FILES['foto']) && is_array($_FILES['foto']) ? $_FILES['foto'] : [];
                $res = admin_foto_actualizar($pdo, $uid, $archivo, $dirFotos);
                if ($res['error'] === null) {
                    $_SESSION['admin_config_mensaje'] = 'Tu fotografía de perfil se actualizó correctamente.';
                    redirigir('/admin/');
                }
                $errorFoto = $res['error'];
                http_response_code(422);
            } elseif ($accion === 'quitar_foto') {
                admin_foto_quitar($pdo, $uid, $dirFotos);
                $_SESSION['admin_config_mensaje'] = 'Se eliminó tu fotografía de perfil.';
                redirigir('/admin/');
            } elseif ($accion === 'password') {
                $res = admin_password_cambiar($pdo, $uid, $_POST);
                if (!$res['errores']) {
                    session_regenerate_id(true);
                    $_SESSION['admin_config_mensaje'] = 'Tu contraseña se actualizó correctamente.';
                    redirigir('/admin/');
                }
                $erroresPassword = $res['errores'];
                if (isset($erroresPassword['general'])) {
                    $errorGeneral = $erroresPassword['general'];
                }
                http_response_code(422);
            } else {
                http_response_code(400);
                $errorGeneral = 'Acción no válida.';
            }
        } catch (Throwable $e) {
            error_log('Configuración admin: ' . $e->getMessage());
            http_response_code(500);
            $errorGeneral = 'No se pudo completar la operación. Vuelve a intentarlo.';
        }
    }
}

$ultimaActualizacion = admin_fecha_actualizacion($contacto['actualizado_en']);
$recursos = [
    'css' => ['/assets/fonts/articulos.css?v=2', '/assets/css/admin-config.css?v=1'],
    'js'  => ['/assets/js/admin-config.js?v=1'],
];

cabecera('Configuración', '', true, $recursos);
require APP_PATH . '/vistas/admin/configuracion.php';
pie();
