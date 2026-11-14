<?php
function usuario_actual()
{
    iniciar_sesion();
    return isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null;
}

function requerir_login()
{
    if (!usuario_actual()) {
        redirigir('/admin/login.php');
    }
}

function login_intentar($correo, $password)
{
    if (login_bloqueado($correo)) {
        return 'bloqueado';
    }

    $st = db()->prepare('SELECT usuario_id, password_hash FROM usuarios WHERE correo = ?');
    $st->execute([$correo]);
    $fila = $st->fetch();

    if ($fila) {
        $ok = password_verify($password, $fila['password_hash']);
    } else {
        password_hash($password, PASSWORD_DEFAULT);
        $ok = false;
    }

    if (!$ok) {
        $bloqueadoAhora = login_registrar_fallo($correo);
        return $bloqueadoAhora ? 'bloqueado' : 'invalido';
    }

    iniciar_sesion();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$fila['usuario_id'];
    login_limpiar_cuenta($correo);
    return 'ok';
}

function cerrar_sesion()
{
    iniciar_sesion();
    $_SESSION = [];
    session_destroy();
}
