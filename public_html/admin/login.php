<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';

if (usuario_actual()) {
    redirigir('/admin/');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        $error = 'La sesión caducó. Recarga la página e inténtalo de nuevo.';
    } else {
        $r = login_intentar(
            trim((string)(isset($_POST['correo']) ? $_POST['correo'] : '')),
            (string)(isset($_POST['password']) ? $_POST['password'] : '')
        );
        if ($r === 'ok') {
            redirigir('/admin/');
        }
        $error = ($r === 'bloqueado')
            ? 'Demasiados intentos. Espera 15 minutos.'
            : 'Correo o contraseña incorrectos.';
    }
}

cabecera('Acceso', '', true);
?>
<h1>Acceso</h1>
<?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
<form method="post" autocomplete="off">
  <?= csrf_campo() ?>
  <label for="correo">Correo</label>
  <input type="email" id="correo" name="correo" required autofocus>
  <label for="password">Contraseña</label>
  <input type="password" id="password" name="password" required>
  <button type="submit">Entrar</button>
</form>
<?php pie();
