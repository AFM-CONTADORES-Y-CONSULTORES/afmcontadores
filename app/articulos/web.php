<?php
require_once __DIR__ . '/repositorio.php';
require_once __DIR__ . '/validacion.php';
require_once __DIR__ . '/contenido.php';

function articulos_recursos($editor = false, $admin = false)
{
    $recursos = [
        'css' => ['/assets/fonts/articulos.css?v=2', '/assets/css/articulos.css?v=7'],
        'js' => [],
    ];
    if ($admin || $editor) {
        $recursos['js'][] = '/assets/js/articulos.js?v=2';
    }
    if ($editor) {
        array_unshift($recursos['css'], '/assets/vendor/quill/quill.snow.css');
        $recursos['js'] = array_merge([
            '/assets/vendor/quill/quill.js', '/assets/vendor/turndown/turndown.js',
        ], $recursos['js'], ['/assets/js/articulos-editor.js?v=1']);
    }
    return $recursos;
}

function articulos_texto(array $entrada, $clave, $defecto = '')
{
    return isset($entrada[$clave]) && is_string($entrada[$clave]) ? $entrada[$clave] : $defecto;
}

function articulos_id($valor)
{
    return is_string($valor) && preg_match('/^[1-9][0-9]*$/D', $valor)
        && filter_var($valor, FILTER_VALIDATE_INT) !== false ? (int)$valor : 0;
}

function articulos_contexto(array $entrada)
{
    $estado = articulos_texto($entrada, 'estado', 'publicados');
    $orden = articulos_texto($entrada, 'orden', 'recientes');
    return [
        'estado' => $estado === 'borradores' ? 'borradores' : 'publicados',
        'q' => mb_substr(trim(articulos_texto($entrada, 'q')), 0, 180, 'UTF-8'),
        'orden' => in_array($orden, ['recientes', 'antiguos', 'titulo'], true) ? $orden : 'recientes',
        'pagina' => max(1, articulos_id(isset($entrada['pagina']) ? $entrada['pagina'] : '1')),
    ];
}

function articulos_url_gestion(array $contexto = [])
{
    return '/admin/articulos/?' . http_build_query($contexto);
}

function articulos_icono($nombre)
{
    return '<img class="art-icono" src="/assets/img/articulos/' . h($nombre) . '.svg" alt="">';
}

function articulos_confirmar_post(array $contexto = [])
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        articulos_error_http(405, 'Esta operación requiere enviar el formulario.', $contexto);
    }
    if (!is_string($_POST['csrf'] ?? null) || !csrf_valido()) {
        articulos_error_http(403, 'La sesión caducó. Regresa al formulario y vuelve a intentarlo.', $contexto);
    }
}

function articulos_error_http($codigo, $mensaje, array $contexto = [])
{
    http_response_code($codigo);
    cabecera('Artículos', '', true, articulos_recursos());
    echo '<section class="art-pagina"><h1>Artículos</h1><p role="alert">' . h($mensaje)
        . '</p><a href="' . h(articulos_url_gestion($contexto)) . '">Volver a gestión</a></section>';
    pie();
    exit;
}

function articulos_flash($mensaje)
{
    iniciar_sesion();
    $_SESSION['articulos_mensaje'] = $mensaje;
}

function articulos_leer_flash()
{
    iniciar_sesion();
    $mensaje = isset($_SESSION['articulos_mensaje']) ? $_SESSION['articulos_mensaje'] : '';
    unset($_SESSION['articulos_mensaje']);
    return $mensaje;
}