<?php
require dirname(__DIR__, 3) . '/app/bootstrap.php';
requerir_login();
require APP_PATH . '/articulos/web.php';

$contexto = articulos_contexto($_GET);
$publicado = $contexto['estado'] === 'publicados' ? 1 : 0;
$resultado = articulos_listar_gestion(db(), $publicado, $contexto['q'], $contexto['pagina'], 10, $contexto['orden']);
$contexto['pagina'] = $resultado['pagina'];
$contadores = [
    'publicados' => articulos_contar(db(), 1),
    'borradores' => articulos_contar(db(), 0),
];
$mensaje = articulos_leer_flash();
cabecera('Gestión de artículos', '', true, articulos_recursos(false, true));
require APP_PATH . '/vistas/articulos/gestion.php';
pie();