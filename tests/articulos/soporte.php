<?php
// Ejecutar con PHP 7.4 y extensiones mbstring/pdo_sqlite. Nunca abre la BD del sitio.
error_reporting(E_ALL);
set_error_handler(function ($nivel, $mensaje, $archivo, $linea) {
    throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
});

$raiz = dirname(__DIR__, 2);
require $raiz . '/app/vendor/autoload.php';
require $raiz . '/app/articulos/validacion.php';
require $raiz . '/app/articulos/contenido.php';
require $raiz . '/app/articulos/repositorio.php';

function comprobar($condicion, $mensaje)
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function base_prueba()
{
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(file_get_contents(dirname(__DIR__, 2) . '/app/schema.sql'));
    $pdo->exec("INSERT INTO usuarios (nombre, correo, password_hash) VALUES ('María', 'pruebas@example.test', 'no-es-una-cuenta-real')");
    return $pdo;
}

function datos_prueba($titulo, $publicado = 1)
{
    $md = "## Información\n\nContenido de prueba con **formato**.";
    $html = articulos_renderizar($md);
    return [
        'usuario_id' => 1, 'titulo' => $titulo, 'resumen' => 'Resumen de prueba',
        'contenido_md' => $md, 'contenido_html' => $html,
        'minutos_lectura' => articulos_minutos_lectura($html),
        'imagen' => null, 'publicado' => $publicado,
    ];
}

