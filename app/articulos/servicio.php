<?php
require_once __DIR__ . '/repositorio.php';
require_once __DIR__ . '/validacion.php';
require_once __DIR__ . '/contenido.php';
require_once __DIR__ . '/imagenes.php';

function articulos_guardar(PDO $pdo, array $entrada, array $archivo, $usuarioId, $directorio, $id = null)
{
    $accion = isset($entrada['accion']) && is_string($entrada['accion']) ? $entrada['accion'] : '';
    if (!in_array($accion, ['borrador', 'publicar', 'guardar'], true)) {
        throw new InvalidArgumentException('Acción no válida.');
    }
    $validacion = articulos_validar($entrada, false);
    $datos = $validacion['datos'];
    $errores = $validacion['errores'];
    $errorImagen = articulos_imagen_validar($archivo);
    if ($errorImagen !== null) {
        $errores['imagen'] = $errorImagen;
    }
    $html = articulos_renderizar($datos['contenido_md']);
    $nuevaImagen = null;
    $anterior = null;
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        if ($id !== null) {
            $anterior = articulos_obtener_por_id($pdo, $id);
            if (!$anterior) {
                throw new OutOfBoundsException('El artículo ya no está disponible.');
            }
        }
        if (($id === null && $accion === 'guardar') || ($anterior && $anterior['publicado'] && $accion !== 'guardar')
            || ($anterior && !$anterior['publicado'] && $accion === 'guardar')) {
            throw new InvalidArgumentException('La acción no corresponde al estado del artículo.');
        }
        $publicar = $accion === 'publicar' || ($anterior && (int)$anterior['publicado'] === 1);
        $imagen = $anterior ? $anterior['imagen'] : null;
        if (isset($entrada['quitar_imagen']) && $entrada['quitar_imagen'] === '1') {
            $imagen = null;
        }
        $hayArchivo = isset($archivo['error']) && $archivo['error'] === UPLOAD_ERR_OK;
        if ($publicar) {
            $texto = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
            if (preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', '', $texto) === '') {
                $errores['contenido_md'] = 'Contenido: escribe texto antes de publicar.';
            }
            if (!$imagen && !$hayArchivo) {
                $errores['imagen'] = 'Selecciona una imagen destacada antes de publicar.';
            }
        }
        if ($errores) {
            $pdo->exec('ROLLBACK');
            return ['datos' => $datos, 'errores' => $errores];
        }
        if ($hayArchivo) {
            try {
                $nuevaImagen = articulos_imagen_guardar($archivo, $directorio);
            } catch (InvalidArgumentException $e) {
                $pdo->exec('ROLLBACK');
                return ['datos' => $datos, 'errores' => ['imagen' => $e->getMessage()]];
            }
            $imagen = $nuevaImagen;
        }
        $datos += [
            'contenido_html' => $html, 'minutos_lectura' => articulos_minutos_lectura($html),
            'imagen' => $imagen, 'usuario_id' => $usuarioId, 'publicado' => $publicar ? 1 : 0,
        ];
        if ($id === null) {
            $id = articulos_insertar($pdo, $datos);
        } else {
            articulos_actualizar($pdo, $id, $datos);
            if ($accion === 'publicar') {
                articulos_publicar($pdo, $id);
            }
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        if ($nuevaImagen !== null) {
            articulos_imagen_limpiar($pdo, $nuevaImagen, $directorio);
        }
        throw $e;
    }
    if ($anterior && $anterior['imagen'] !== $imagen) {
        articulos_imagen_limpiar($pdo, $anterior['imagen'], $directorio);
    }
    return ['id' => $id, 'publicado' => $publicar, 'errores' => []];
}

function articulos_retirar(PDO $pdo, $id, $directorio)
{
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $articulo = articulos_obtener_por_id($pdo, $id);
        if (!$articulo) {
            throw new OutOfBoundsException('El artículo ya no está disponible.');
        }
        articulos_eliminar($pdo, $id);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
    articulos_imagen_limpiar($pdo, $articulo['imagen'], $directorio);
}
