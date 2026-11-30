<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
requerir_login();

cabecera('Panel', '', true);
?>
<h1>Panel de administración</h1>
<p><a href="/admin/articulos/">Gestión de artículos</a></p>
<form method="post" action="/admin/logout.php">
    <?= csrf_campo() ?>
    <button type="submit">Cerrar sesión</button>
</form>
<?php pie();