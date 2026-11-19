<?php
require dirname(__DIR__, 3) . '/app/bootstrap.php';
requerir_login();
require APP_PATH . '/articulos/web.php';
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    articulos_error_http(405, 'Método no permitido.', articulos_contexto($_GET));
}
$articulo = null;
require APP_PATH . '/articulos/formulario.php';
