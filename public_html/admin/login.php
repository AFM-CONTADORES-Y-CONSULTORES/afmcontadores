<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';

if (usuario_actual()) {
    redirigir('/');
}

$error = '';
$correo = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim((string)(isset($_POST['correo']) ? $_POST['correo'] : ''));
    if (!csrf_valido()) {
        $error = 'La sesión caducó. Recarga la página e inténtalo de nuevo.';
    } else {
        $r = login_intentar(
            $correo,
            (string)(isset($_POST['password']) ? $_POST['password'] : '')
        );
        if ($r === 'ok') {
            redirigir('/');
        }
        $error = ($r === 'bloqueado')
            ? 'Demasiados intentos. Espera 15 minutos.'
            : 'Correo o contraseña incorrectos.';
    }
}

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow');
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Iniciar sesión | <?= h(cfg('sitio.nombre', 'Sitio')) ?></title>
    <link rel="stylesheet" href="/assets/css/login.css?v=2">
</head>

<body>
    <main class="login-layout">
        <section class="login-visual" aria-label="Información institucional">
            <a class="login-logo-blanco" href="/" aria-label="Ir a la página principal de <?= h(cfg('sitio.nombre', 'AFM Contadores')) ?>">
                <img src="/assets/img/logo-blanco.svg" alt="<?= h(cfg('sitio.nombre', 'AFM Contadores y Consultores')) ?>">
            </a>

            <div class="login-visual-texto">
                <h1>Respaldo fiscal y tributario.</h1>
                <p>Accede a tu balance general, estados de cuenta y cumplimiento ante el SAT con información transparente,
                    actualizada y a tu alcance en todo momento.</p>
            </div>
        </section>

        <section class="login-panel" aria-label="Formulario de inicio de sesión">
            <div class="login-caja">
                <a class="login-logo-color" href="/" aria-label="Ir a la página principal">
                    <img src="/assets/img/logo-completo.svg" alt="<?= h(cfg('sitio.nombre', 'AFM Contadores y Consultores')) ?>">
                </a>

                <p class="login-subtitulo">Inicia sesión en tu cuenta</p>

                <?php if ($error !== ''): ?>
                <div class="login-error" role="alert"><?= h($error) ?></div>
                <?php endif; ?>

                <form class="login-form" method="post" autocomplete="off">
                    <?= csrf_campo() ?>

                    <div class="login-campo">
                        <label class="login-solo-lector" for="correo">Correo electrónico</label>
                        <input type="email" id="correo" name="correo" placeholder="Correo electrónico"
                            value="<?= h($correo) ?>" autocomplete="username" required autofocus>
                    </div>

                    <div class="login-campo">
                        <label class="login-solo-lector" for="password">Contraseña</label>
                        <input type="password" id="password" name="password" placeholder="Contraseña"
                            autocomplete="current-password" required>
                    </div>

                    <button class="login-boton" type="submit">Iniciar Sesión</button>
                </form>
            </div>
        </section>
    </main>
</body>

</html>
