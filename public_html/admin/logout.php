<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    cerrar_sesion();
}
redirigir('/admin/login.php');
