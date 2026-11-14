<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';

if (usuario_actual()) {
    redirigir('/admin/');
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
            redirigir('/admin/');
        }

        if ($r === 'bloqueado') {
            $restante = login_bloqueo_restante($correo);
            $minutos = max(1, (int)ceil($restante / 60));
            http_response_code(429);
            if ($restante > 0) {
                header('Retry-After: ' . $restante);
            }
            $error = 'Demasiados intentos. Inténtalo de nuevo en ' . $minutos . ' min.';
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    }
}

cabecera('Acceso', '', true);
?>
<h1>Acceso</h1>
<?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
<form method="post" autocomplete="off">
  <?= csrf_campo() ?>
  <label for="correo">Correo</label>
  <input type="email" id="correo" name="correo" required autofocus value="<?= h($correo) ?>">
  <label for="password">Contraseña</label>
  <input type="password" id="password" name="password" required>
  <button type="submit">Entrar</button>
</form>
<?php pie();
