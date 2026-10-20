<?php
const LOGIN_MAX_INTENTOS = 5;
const LOGIN_VENTANA_SEG  = 900;

function ip_cliente()
{
    return isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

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

function login_bloqueado()
{
    $st = db()->prepare('SELECT COUNT(*) FROM login_intentos WHERE ip = ? AND hora > ?');
    $st->execute([ip_cliente(), time() - LOGIN_VENTANA_SEG]);
    return (int)$st->fetchColumn() >= LOGIN_MAX_INTENTOS;
}

function login_registrar_fallo()
{
    $pdo = db();
    $pdo->prepare('DELETE FROM login_intentos WHERE hora < ?')->execute([time() - 86400]);
    $pdo->prepare('INSERT INTO login_intentos (ip, hora) VALUES (?, ?)')->execute([ip_cliente(), time()]);
}

function login_intentar($correo, $password)
{
    if (login_bloqueado()) {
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
        login_registrar_fallo();
        return 'invalido';
    }
    iniciar_sesion();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$fila['usuario_id'];
    db()->prepare('DELETE FROM login_intentos WHERE ip = ?')->execute([ip_cliente()]);
    return 'ok';
}

function cerrar_sesion()
{
    iniciar_sesion();
    $_SESSION = [];
    session_destroy();
}
