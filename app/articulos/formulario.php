<?php
require_once __DIR__ . '/servicio.php';

// El endpoint define $articulo (null al crear) antes de cargar este controlador.
$editando = $articulo !== null;
$contexto = articulos_contexto($_GET + ['estado' => $editando && !(int)$articulo['publicado'] ? 'borradores' : 'publicados']);
$valores = $editando ? $articulo : ['titulo' => '', 'resumen' => '', 'contenido_md' => '', 'imagen' => null, 'publicado' => 0];
$errores = [];
$quitarImagen = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    articulos_confirmar_post($contexto);
    $quitarImagen = articulos_texto($_POST, 'quitar_imagen') === '1';
    try {
        $resultado = articulos_guardar(db(), $_POST, isset($_FILES['imagen']) && is_array($_FILES['imagen']) ? $_FILES['imagen'] : [],
            usuario_actual(), ROOT_PATH . '/public_html/uploads/articulos', $editando ? $articulo['articulo_id'] : null);
        if (!$resultado['errores']) {
            $mensaje = $editando ? 'Los cambios se guardaron correctamente.' : 'El borrador se guardó correctamente.';
            if (articulos_texto($_POST, 'accion') === 'publicar') {
                $mensaje = 'El artículo se publicó exitosamente.';
            }
            articulos_flash($mensaje);
            if (!$editando || (!(int)$articulo['publicado'] && $resultado['publicado'])) {
                $contexto = articulos_contexto(['estado' => $resultado['publicado'] ? 'publicados' : 'borradores']);
            }
            redirigir(articulos_url_gestion($contexto));
        }
        $errores = $resultado['errores'];
        $valores = array_merge($valores, $resultado['datos']);
    } catch (OutOfBoundsException $e) {
        articulos_error_http(404, $e->getMessage(), $contexto);
    } catch (InvalidArgumentException $e) {
        articulos_error_http(400, $e->getMessage(), $contexto);
    } catch (Throwable $e) {
        error_log('Guardar artículo: ' . $e->getMessage());
        $errores['general'] = 'No se pudo guardar el artículo. Tus datos siguen en el formulario; vuelve a intentarlo.';
        $valores = array_merge($valores, articulos_validar($_POST, false)['datos']);
        http_response_code(500);
    }
    if ($errores && http_response_code() !== 500) {
        http_response_code(422);
    }
}
$tituloPagina = $editando ? 'Editar artículo' : 'Crear artículo';
$contenidoInicial = articulos_renderizar($valores['contenido_md']);
cabecera($tituloPagina, '', true, articulos_recursos(true));
require APP_PATH . '/vistas/articulos/formulario.php';
pie();
