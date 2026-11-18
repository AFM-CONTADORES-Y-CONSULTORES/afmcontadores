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

$pruebas = [];
$pruebas['obligatorios, Unicode y conservación de texto'] = function () {
    $resultado = articulos_validar(['titulo' => " \t\u{00A0}\u{200B}", 'contenido_md' => "\n ", 'resumen' => 'Conservar']);
    comprobar(isset($resultado['errores']['titulo'], $resultado['errores']['contenido_md']), 'Se aceptaron campos vacíos.');
    comprobar($resultado['datos']['resumen'] === 'Conservar', 'Se perdió el resumen.');
    $valido = articulos_validar(['titulo' => 'Declaración anual', 'contenido_md' => 'Contenido']);
    comprobar(!$valido['errores'] && $valido['datos']['resumen'] === '', 'El resumen debe ser opcional.');
};
$pruebas['límites y datos malformados sin asignación masiva'] = function () {
    $mal = articulos_validar(['titulo' => ['array'], 'contenido_md' => "\xff", 'resumen' => str_repeat('á', 501)]);
    comprobar(count($mal['errores']) === 3, 'Se aceptaron valores malformados.');
    $largo = articulos_validar(['titulo' => str_repeat('á', 181), 'contenido_md' => str_repeat('x', 100001)]);
    comprobar(isset($largo['errores']['titulo'], $largo['errores']['contenido_md']), 'No se aplicaron límites.');
    $limite = articulos_validar(['titulo' => str_repeat('á', 180), 'resumen' => str_repeat('é', 500), 'contenido_md' => str_repeat('x', 100000), 'usuario_id' => 99, 'publicado' => 1]);
    comprobar(!$limite['errores'], 'Se contaron bytes en lugar de caracteres.');
    comprobar(!isset($limite['datos']['usuario_id'], $limite['datos']['publicado']), 'Se admitieron campos del servidor.');
};
$pruebas['slugs legibles y títulos repetidos'] = function () {
    comprobar(articulos_slug_base('¡Declaración del AÑO 2026!') === 'declaracion-del-ano-2026', 'Slug incorrecto.');
    comprobar(articulos_slug_base('会計') === 'articulo', 'Falta alternativa de slug.');
    $pdo = base_prueba();
    $uno = articulos_insertar($pdo, datos_prueba('Título repetido'));
    $dos = articulos_insertar($pdo, datos_prueba('Título repetido'));
    comprobar($uno !== $dos, 'Se sobrescribió un artículo.');
    comprobar(articulos_obtener_por_id($pdo, $uno)['slug'] !== articulos_obtener_por_id($pdo, $dos)['slug'], 'Slug duplicado.');
};
$pruebas['Markdown conserva formato y bloquea HTML y protocolos peligrosos'] = function () {
    $html = articulos_renderizar("## Encabezado\n\n**Texto** y [SAT](https://www.sat.gob.mx)\n\n![Imagen](/uploads/prueba.png)\n\n<script>alert(1)</script>\n\n[Enlace](javascript:alert%281%29)");
    comprobar(strpos($html, '<h2>Encabezado</h2>') !== false && strpos($html, '<strong>Texto</strong>') !== false, 'Se perdió el formato.');
    comprobar(strpos($html, 'src="/uploads/prueba.png"') !== false, 'Se perdió la imagen.');
    comprobar(strpos($html, '<script>') === false && strpos($html, 'href="javascript:') === false, 'Se emitió contenido ejecutable.');
    comprobar(articulos_minutos_lectura(str_repeat('<p>palabra</p>', 400)) === 2, 'Lectura incorrecta entre párrafos.');
    comprobar(articulos_minutos_lectura('') === 1, 'El mínimo de lectura es un minuto.');
};
$pruebas['consulta pública excluye borradores, inexistentes y artículo actual'] = function () {
    $pdo = base_prueba();
    $id = articulos_insertar($pdo, datos_prueba('Publicado'));
    $borrador = articulos_insertar($pdo, datos_prueba('Borrador', 0));
    $slug = articulos_obtener_por_id($pdo, $id)['slug'];
    $slugBorrador = articulos_obtener_por_id($pdo, $borrador)['slug'];
    comprobar(articulos_obtener_publicado($pdo, $slug)['autor'] === 'María', 'Falta el autor.');
    comprobar(articulos_obtener_publicado($pdo, $slugBorrador) === null, 'Se expuso un borrador.');
    comprobar(articulos_obtener_publicado($pdo, 'inexistente') === null, 'Se encontró un artículo inexistente.');
    comprobar(count(articulos_listar_publicados($pdo)) === 1, 'Novedades incluye borradores.');
    comprobar(articulos_listar_publicados($pdo, 4, $id) === [], 'Relacionadas incluye el artículo actual.');
};
$pruebas['gestión filtra, busca literalmente y pagina con orden estable'] = function () {
    $pdo = base_prueba();
    $ids = [];
    for ($i = 1; $i <= 12; $i++) {
        $ids[] = articulos_insertar($pdo, datos_prueba('Artículo ' . $i));
    }
    articulos_insertar($pdo, datos_prueba('Descuento 10%_!', 0));
    $pdo->exec("UPDATE articulos SET creado_en = '2026-01-01 00:00:00'");
    $pagina = articulos_listar_gestion($pdo, 1, '', 2);
    comprobar($pagina['total'] === 12 && count($pagina['articulos']) === 2, 'Conteo o página incorrectos.');
    comprobar((int)$pagina['articulos'][0]['articulo_id'] === $ids[1], 'Falta desempate por ID.');
    comprobar(articulos_contar($pdo, 0, '%_!') === 1, 'Los comodines no se buscan literalmente.');
    comprobar(articulos_contar($pdo, 1, "' OR 1=1 --") === 0, 'Se interpretó SQL de la búsqueda.');
    $vacio = articulos_listar_gestion($pdo, 1, 'No existe', 99);
    comprobar($vacio['pagina'] === 1 && $vacio['total'] === 0 && !$vacio['articulos'], 'Estado vacío incorrecto.');
    comprobar(count(articulos_listar_gestion($pdo, null, '', 1, 500)['articulos']) === 13, 'El límite alteró el resultado.');
    comprobar(articulos_listar_gestion($pdo, null, '', 1, 500)['por_pagina'] === 50, 'No se limitó el tamaño de página.');
};
$pruebas['edición conserva autor, publicación, fecha y URL'] = function () {
    $pdo = base_prueba();
    foreach ([0, 1] as $estado) {
        $id = articulos_insertar($pdo, datos_prueba('Original ' . $estado, $estado));
        $antes = articulos_obtener_por_id($pdo, $id);
        $datos = datos_prueba('Corregido');
        $datos['usuario_id'] = 999;
        $datos['slug'] = 'inyectado';
        comprobar(articulos_actualizar($pdo, $id, $datos), 'No se actualizó.');
        $despues = articulos_obtener_por_id($pdo, $id);
        foreach (['usuario_id', 'publicado', 'creado_en', 'slug'] as $campo) {
            comprobar($antes[$campo] === $despues[$campo], 'Se modificó ' . $campo);
        }
        comprobar($despues['titulo'] === 'Corregido', 'No cambió el título.');
    }
    comprobar(!articulos_actualizar($pdo, 999, datos_prueba('Ausente')), 'Se actualizó un inexistente.');
};
$pruebas['eliminación retira enlaces, contador, relacionadas y última página'] = function () {
    $pdo = base_prueba();
    for ($i = 0; $i < 11; $i++) {
        $id = articulos_insertar($pdo, datos_prueba('Publicación ' . $i));
    }
    $slug = articulos_obtener_por_id($pdo, $id)['slug'];
    comprobar(articulos_eliminar($pdo, $id), 'No se eliminó.');
    comprobar(articulos_obtener_publicado($pdo, $slug) === null, 'El enlace sigue disponible.');
    $pagina = articulos_listar_gestion($pdo, 1, '', 2);
    comprobar($pagina['pagina'] === 1 && $pagina['total'] === 10, 'No se corrigió la última página.');
    foreach (articulos_listar_publicados($pdo, 50) as $fila) {
        comprobar((int)$fila['articulo_id'] !== $id, 'Se publicó una fila eliminada.');
        articulos_eliminar($pdo, $fila['articulo_id']);
    }
    comprobar(articulos_listar_gestion($pdo)['total'] === 0, 'El contador no llegó a cero.');
    comprobar(!articulos_eliminar($pdo, $id), 'La segunda eliminación debe informar ausencia.');
};
$pruebas['autor eliminado y errores de integridad'] = function () {
    $pdo = base_prueba();
    $id = articulos_insertar($pdo, datos_prueba('Artículo huérfano'));
    $pdo->exec('DELETE FROM usuarios WHERE usuario_id = 1');
    comprobar(articulos_obtener_por_id($pdo, $id)['autor'] === 'AFM Contadores y Consultores', 'Falta autor de respaldo.');
    try {
        articulos_insertar($pdo, datos_prueba('Autor inexistente'));
        throw new RuntimeException('Se omitió la restricción de autor.');
    } catch (PDOException $e) {
        comprobar((string)$e->getCode() === '23000', 'Se ocultó el error original.');
    }
};

$fallos = 0;
foreach ($pruebas as $nombre => $prueba) {
    try {
        $prueba();
        echo 'OK: ' . $nombre . PHP_EOL;
    } catch (Throwable $e) {
        $fallos++;
        fwrite(STDERR, 'ERROR: ' . $nombre . ': ' . $e->getMessage() . PHP_EOL);
    }
}
echo count($pruebas) . ' escenarios; ' . $fallos . ' fallos.' . PHP_EOL;
exit($fallos ? 1 : 0);
