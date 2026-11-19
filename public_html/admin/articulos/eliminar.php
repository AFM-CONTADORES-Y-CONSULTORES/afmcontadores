<?php
require dirname(__DIR__, 3) . '/app/bootstrap.php';
requerir_login();
require APP_PATH . '/articulos/web.php';
require APP_PATH . '/articulos/servicio.php';
$contexto = articulos_contexto($_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET);
articulos_confirmar_post($contexto);
$id = articulos_id(isset($_POST['id']) ? $_POST['id'] : null);
if (!$id) {
    articulos_error_http(400, 'Identificador de artículo no válido.', $contexto);
}
try {
    articulos_retirar(db(), $id, ROOT_PATH . '/public_html/uploads/articulos');
} catch (OutOfBoundsException $e) {
    articulos_error_http(404, $e->getMessage(), $contexto);
} catch (Throwable $e) {
    error_log('Eliminar artículo: ' . $e->getMessage());
    articulos_error_http(500, 'No se pudo eliminar el artículo. Vuelve a intentarlo.', $contexto);
}
articulos_flash('El artículo se eliminó correctamente.');
redirigir(articulos_url_gestion($contexto));
