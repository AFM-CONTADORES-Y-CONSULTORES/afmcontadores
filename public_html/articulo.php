<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_PATH . '/articulos/web.php';
$slug = articulos_texto($_GET, 'slug');
$articulo = strlen($slug) <= 200 ? articulos_obtener_publicado(db(), $slug) : null;
if (!$articulo) {
    http_response_code(404);
    cabecera('Artículo no disponible', '', true, articulos_recursos());
    echo '<section class="art-pagina"><h1>Artículo no disponible</h1><p>El artículo que buscas ya no está disponible o no existe.</p><a class="art-volver" href="/">Página principal</a></section>';
    pie();
    exit;
}
$relacionadas = articulos_listar_publicados(db(), 4, $articulo['articulo_id']);
cabecera($articulo['titulo'], articulos_resumen_visible($articulo), false, articulos_recursos());
require APP_PATH . '/vistas/articulos/detalle.php';
pie();