<?php
require dirname(__DIR__, 3) . '/app/bootstrap.php';
requerir_login();
require APP_PATH . '/articulos/web.php';
header('Cache-Control: private, no-store');
$id = articulos_id(isset($_GET['id']) ? $_GET['id'] : null);
$articulo = $id ? articulos_obtener_por_id(db(), $id) : null;
if (!$articulo) {
    articulos_error_http(404, 'El artículo ya no está disponible.');
}
$vistaPrevia = true;
$relacionadas = articulos_listar_publicados(db(), 4, $id);
cabecera('Vista previa: ' . $articulo['titulo'], '', true, articulos_recursos());
require APP_PATH . '/vistas/articulos/detalle.php';
pie();
