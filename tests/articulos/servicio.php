<?php
require __DIR__ . '/soporte.php';
require dirname(__DIR__, 2) . '/app/articulos/servicio.php';
$pdo = base_prueba();
$directorio = sys_get_temp_dir() . '/afm-imagenes-' . bin2hex(random_bytes(4));
$entrada = ['titulo' => 'Borrador', 'contenido_md' => '', 'accion' => 'borrador'];
$r = articulos_guardar($pdo, $entrada, [], 1, $directorio);
comprobar(!$r['errores'] && !$r['publicado'], 'No guardó borrador sin contenido.');
$id = $r['id'];
$r = articulos_guardar($pdo, array_merge($entrada, ['accion' => 'publicar']), [], 1, $directorio, $id);
comprobar(isset($r['errores']['contenido_md'], $r['errores']['imagen']), 'Publicó sin contenido o imagen.');
comprobar(articulos_obtener_por_id($pdo, $id)['publicado'] == 0, 'Validación alteró estado.');
$r = articulos_guardar($pdo, array_merge($entrada, ['contenido_md' => '**Texto**', 'titulo' => '']), [], 1, $directorio, $id);
comprobar(isset($r['errores']['titulo']) && $r['datos']['contenido_md'] === '**Texto**', 'No conservó texto.');
comprobar(articulos_obtener_por_id($pdo, $id)['titulo'] === 'Borrador', 'Error guardó cambios.');
try {
    articulos_guardar($pdo, $entrada, [], 1, $directorio, 999);
    throw new RuntimeException('Editó ID inexistente.');
} catch (OutOfBoundsException $e) {}
$nombre = str_repeat('a', 32) . '.png';
mkdir($directorio);
file_put_contents($directorio . '/' . $nombre, 'archivo de prueba');
$datos = datos_prueba('Con imagen');
$datos['imagen'] = '/uploads/articulos/' . $nombre;
$id = articulos_insertar($pdo, $datos);
articulos_imagen_limpiar($pdo, $datos['imagen'], $directorio);
comprobar(is_file($directorio . '/' . $nombre), 'Borró imagen referenciada.');
articulos_eliminar($pdo, $id);
articulos_imagen_limpiar($pdo, $datos['imagen'], $directorio);
comprobar(!is_file($directorio . '/' . $nombre), 'No limpió imagen sin referencias.');
rmdir($directorio);
$html = articulos_renderizar('![X](data:image/png;base64,aaaa) ![Y](http://example.test/x.png)');
comprobar(strpos($html, '<img') === false, 'Emitió imágenes no permitidas.');
echo "OK: borradores, validación sin escrituras, IDs ausentes, imágenes y limpieza\n";
$pdo = base_prueba();
$datos = datos_prueba('Publicado');
$datos['imagen'] = '/uploads/articulos/' . str_repeat('b', 32) . '.png';
$id = articulos_insertar($pdo, $datos);
$anterior = articulos_obtener_por_id($pdo, $id);
$r = articulos_guardar($pdo, ['titulo' => 'Título corregido', 'contenido_md' => 'Texto corregido', 'accion' => 'guardar'], [], 1, $directorio, $id);
$actual = articulos_obtener_por_id($pdo, $id);
comprobar(!$r['errores'] && $actual['titulo'] === 'Título corregido', 'No guardó edición.');
foreach (['publicado', 'publicado_en', 'creado_en', 'slug', 'usuario_id', 'imagen'] as $campo) {
    comprobar($anterior[$campo] === $actual[$campo], 'Edición cambió ' . $campo);
}
$r = articulos_guardar($pdo, ['titulo' => ' \t', 'contenido_md' => 'Contenido', 'accion' => 'guardar', 'quitar_imagen' => '1'], [], 1, $directorio, $id);
comprobar(isset($r['errores']['imagen']), 'Permitió retirar imagen de publicación.');
comprobar(articulos_obtener_por_id($pdo, $id)['imagen'] === $anterior['imagen'], 'Error alteró imagen.');
echo "OK: edición conserva metadatos e imagen y rechaza retirar la imagen requerida\n";
articulos_retirar($pdo, $id, $directorio);
comprobar(articulos_obtener_publicado($pdo, $anterior['slug']) === null, 'Eliminación dejó enlace público.');
comprobar(articulos_contar($pdo, 1) === 0, 'Eliminación dejó contador.');
try {
    articulos_retirar($pdo, $id, $directorio);
    throw new RuntimeException('Eliminó dos veces el mismo artículo.');
} catch (OutOfBoundsException $e) {}
echo "OK: retiro público y eliminación repetida controlada\n";
