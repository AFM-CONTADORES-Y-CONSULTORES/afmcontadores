<?php
require __DIR__ . '/soporte.php';
require dirname(__DIR__, 2) . '/app/articulos/web.php';

function h($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function fecha_es($fecha)
{
    return $fecha;
}

function csrf_campo()
{
    return '<input type="hidden" name="csrf" value="prueba">';
}

function iniciar_sesion() {}
function cabecera($titulo, $descripcion = '', $noindex = false, array $recursos = []) {}
function pie() {}
function usuario_actual() { return 1; }
function csrf_valido() { return isset($_POST['csrf']) && $_POST['csrf'] === 'prueba'; }
function db() { return $GLOBALS['pdo_prueba']; }

function redirigir($url)
{
    echo 'REDIRECT ' . $url;
    exit;
}

function peticion_prueba($caso)
{
    $proceso = proc_open([PHP_BINARY, __FILE__, $caso], [
        0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
    ], $pipes);
    comprobar(is_resource($proceso), 'No se pudo iniciar la petición de prueba.');
    fclose($pipes[0]);
    $salida = stream_get_contents($pipes[1]);
    $errores = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    comprobar(proc_close($proceso) === 0 && $errores === '', 'Falló la petición ' . $caso . ': ' . $errores);
    return $salida;
}

function vista_prueba($nombre, array $datos)
{
    extract($datos, EXTR_SKIP);
    ob_start();
    try {
        require dirname(__DIR__, 2) . '/app/vistas/articulos/' . $nombre . '.php';
        return ob_get_clean();
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    }
}

function comprobar_enlace($html, $ruta, array $parametros = [])
{
    preg_match_all('/<a\b[^>]*\bhref="([^"]+)"/u', $html, $enlaces);
    foreach ($enlaces[1] as $enlace) {
        $url = html_entity_decode($enlace, ENT_QUOTES, 'UTF-8');
        if (parse_url($url, PHP_URL_PATH) !== $ruta) {
            continue;
        }
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        $esperado = array_map('strval', $parametros);
        ksort($query);
        ksort($esperado);
        if ($query === $esperado) {
            return;
        }
    }
    throw new RuntimeException('Falta enlace a ' . $ruta . ' con el contexto esperado.');
}

$articulo = array_merge(datos_prueba('Declaración & "ISR"'), [
    'articulo_id' => 1, 'slug' => 'declaracion-isr', 'autor' => 'Administración',
    'imagen' => '/uploads/articulos/' . str_repeat('a', 32) . '.jpg',
    'publicado_en' => '2026-11-18 12:00:00', 'actualizado_en' => '2026-11-18 12:00:00',
]);
$contexto = articulos_contexto(['estado' => 'borradores', 'q' => 'IVA & ISR', 'orden' => 'titulo', 'pagina' => '2']);
$datos = ['articulo' => $articulo, 'relacionadas' => [array_merge($articulo, ['articulo_id' => 2])], 'contexto' => $contexto];

// Los controladores terminan la petición con exit: cada caso corre en otro proceso
// y recibe una base en memoria, sin cargar bootstrap ni la configuración del sitio.
if (isset($argv[1])) {
    define('APP_PATH', dirname(__DIR__, 2) . '/app');
    define('ROOT_PATH', dirname(__DIR__, 2));
    $GLOBALS['pdo_prueba'] = base_prueba();
    $_SESSION = [];
    $_FILES = [];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_GET = array_map('strval', $contexto);
    $_POST = ['csrf' => 'prueba', 'titulo' => 'Cambio de prueba', 'contenido_md' => 'Texto de prueba'];
    if ($argv[1] === 'error') {
        register_shutdown_function(function () { echo 'STATUS ' . http_response_code(); });
        articulos_error_http(404, 'Artículo retirado durante la edición.', $contexto);
    }
    if ($argv[1] === 'csrf') {
        register_shutdown_function(function () { echo 'STATUS ' . http_response_code(); });
        $_POST['csrf'] = ['prueba'];
        articulos_confirmar_post($contexto);
        throw new RuntimeException('Se aceptó un token mal formado.');
    }
    $articulo = null;
    $_POST['accion'] = 'borrador';
    if ($argv[1] !== 'crear') {
        $publicado = $argv[1] === 'editar' ? 1 : 0;
        $semilla = datos_prueba('Original', $publicado);
        $semilla['imagen'] = '/uploads/articulos/' . str_repeat('a', 32) . '.jpg';
        $id = articulos_insertar(db(), $semilla);
        $articulo = articulos_obtener_por_id(db(), $id);
        $_POST['accion'] = $argv[1] === 'editar' ? 'guardar' : ($argv[1] === 'publicar' ? 'publicar' : 'borrador');
        if ($argv[1] === 'directo') {
            $_GET = ['id' => (string)$id];
        }
    }
    require APP_PATH . '/articulos/formulario.php';
    throw new RuntimeException('El guardado no redirigió.');
}

$pruebas = [];

$pruebas['detalle y vista previa no añaden la imagen destacada'] = function () use ($datos, $articulo) {
    foreach ([false, true] as $previa) {
        $html = vista_prueba('detalle', $datos + ['vistaPrevia' => $previa]);
        comprobar(strpos($html, 'src="' . h($articulo['imagen']) . '"') === false, 'Se añadió la imagen destacada al artículo.');
        comprobar(strpos($html, articulos_renderizar($articulo['contenido_md'])) !== false, 'Se modificó el contenido.');
    }
};
$pruebas['la tarjeta de Novedades conserva la imagen destacada'] = function () use ($datos, $articulo) {
    $html = vista_prueba('tarjeta', $datos);
    comprobar(strpos($html, 'class="art-tarjeta-imagen"') !== false, 'Falta la imagen de la tarjeta.');
    comprobar(strpos($html, 'src="' . h($articulo['imagen']) . '"') !== false, 'La tarjeta no usa la imagen guardada.');
};
$pruebas['borrador sin imagen y contenido sin modificaciones'] = function () use ($datos, $articulo) {
    $borrador = array_merge($articulo, ['publicado' => 0, 'publicado_en' => null, 'imagen' => null]);
    $html = vista_prueba('detalle', array_merge($datos, ['articulo' => $borrador, 'vistaPrevia' => true]));
    comprobar(strpos($html, 'class="art-imagen-destacada"') === false, 'Se emite una imagen vacía.');
    comprobar(strpos($html, articulos_renderizar($borrador['contenido_md'])) !== false, 'Se modificó el contenido.');
};
$pruebas['detalle público conserva regreso y relacionadas públicas'] = function () use ($datos, $articulo) {
    $html = vista_prueba('detalle', $datos + ['vistaPrevia' => false]);
    comprobar_enlace($html, '/');
    comprobar_enlace($html, '/articulo.php', ['slug' => $articulo['slug']]);
};
$pruebas['vista previa conserva gestión, edición y relacionadas administrativas'] = function () use ($datos, $contexto) {
    $html = vista_prueba('detalle', $datos + ['vistaPrevia' => true]);
    comprobar_enlace($html, '/admin/articulos/', $contexto);
    comprobar_enlace($html, '/admin/articulos/editar.php', $contexto + ['id' => 1]);
    comprobar_enlace($html, '/admin/articulos/vista-previa.php', $contexto + ['id' => 2]);
};
$pruebas['formulario vuelve y descarta hacia el listado de origen'] = function () use ($datos, $articulo, $contexto) {
    foreach ([false, true] as $editando) {
        $html = vista_prueba('formulario', $datos + [
            'tituloPagina' => $editando ? 'Editar artículo' : 'Crear artículo',
            'valores' => $articulo, 'errores' => [], 'quitarImagen' => false,
            'editando' => $editando, 'contenidoInicial' => articulos_renderizar($articulo['contenido_md']),
        ]);
        comprobar_enlace($html, '/admin/articulos/', $contexto);
        comprobar(strpos($html, 'href="/"') === false, 'El formulario envía a Home.');
        preg_match_all('/<a\b[^>]*href="' . preg_quote(h(articulos_url_gestion($contexto)), '/') . '"/u', $html, $enlaces);
        comprobar(count($enlaces[0]) === 2, 'Regresar y descartar no comparten el destino de gestión.');
    }
};
$pruebas['gestión vuelve al panel y conserva contexto al crear o previsualizar'] = function () use ($datos, $articulo, $contexto) {
    $html = vista_prueba('gestion', $datos + [
        'mensaje' => '', 'contadores' => ['publicados' => 12, 'borradores' => 12],
        'resultado' => ['articulos' => [$articulo], 'total' => 12, 'pagina' => 2, 'paginas' => 2],
    ]);
    comprobar_enlace($html, '/admin/');
    comprobar_enlace($html, '/admin/articulos/crear.php', $contexto);
    comprobar_enlace($html, '/admin/articulos/editar.php', $contexto + ['id' => 1]);
    comprobar_enlace($html, '/admin/articulos/vista-previa.php', $contexto + ['id' => 1]);
};
$pruebas['guardado vuelve al contexto y creación o publicación muestran el resultado'] = function () use ($contexto) {
    $destinos = [
        'crear' => articulos_contexto(['estado' => 'borradores']),
        'editar' => $contexto,
        'borrador' => $contexto,
        'publicar' => articulos_contexto(['estado' => 'publicados']),
        'directo' => articulos_contexto(['estado' => 'borradores']),
    ];
    foreach ($destinos as $caso => $destino) {
        comprobar(peticion_prueba($caso) === 'REDIRECT ' . articulos_url_gestion($destino), 'Destino incorrecto después de ' . $caso);
    }
};
$pruebas['errores administrativos y CSRF conservan retorno y código HTTP'] = function () use ($contexto) {
    foreach (['error' => 404, 'csrf' => 403] as $caso => $codigo) {
        $html = peticion_prueba($caso);
        comprobar_enlace($html, '/admin/articulos/', $contexto);
        comprobar(substr($html, -strlen('STATUS ' . $codigo)) === 'STATUS ' . $codigo, 'Código HTTP incorrecto en ' . $caso);
    }
};

$fallos = 0;
foreach ($pruebas as $nombre => $prueba) {
    try {
        $prueba();
        echo 'OK: ' . $nombre . "\n";
    } catch (Throwable $e) {
        $fallos++;
        fwrite(STDERR, 'FALLO: ' . $nombre . ': ' . $e->getMessage() . "\n");
    }
}
echo count($pruebas) . ' escenarios; ' . $fallos . " fallos.\n";
exit($fallos ? 1 : 0);
