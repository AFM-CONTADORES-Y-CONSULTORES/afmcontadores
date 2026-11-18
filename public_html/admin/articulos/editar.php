<?php
require dirname(__DIR__, 3) . '/app/bootstrap.php';
requerir_login();
require APP_PATH . '/articulos/web.php';
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    articulos_error_http(405, 'Método no permitido.');
}
$id = articulos_id(isset($_GET['id']) ? $_GET['id'] : null);
$articulo = $id ? articulos_obtener_por_id(db(), $id) : null;
if (!$articulo) {
    articulos_error_http(404, 'El artículo ya no está disponible.');
}
require APP_PATH . '/articulos/formulario.php';
