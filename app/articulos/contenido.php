<?php

function articulos_slug_base($titulo)
{
    $texto = strtr(mb_strtolower($titulo, 'UTF-8'), [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u', 'ñ' => 'n', 'ç' => 'c',
    ]);
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $texto), '-');
    $slug = rtrim(substr($slug, 0, 150), '-');
    return $slug !== '' ? $slug : 'articulo';
}

/** El HTML se genera en servidor; nunca se acepta contenido_html del formulario. */
function articulos_renderizar($markdown)
{
    $parsedown = new ArticulosParsedown();
    $parsedown->setSafeMode(true);
    return $parsedown->text($markdown);
}

function articulos_minutos_lectura($html)
{
    $separado = preg_replace('/<(?:br\b[^>]*|\/(?:p|h[1-6]|li|blockquote|div))>/i', ' ', $html);
    $texto = html_entity_decode(strip_tags($separado), ENT_QUOTES, 'UTF-8');
    preg_match_all('/[\p{L}\p{N}]+(?:[\x{2019}\x{0027}-][\p{L}\p{N}]+)*/u', $texto, $palabras);
    return max(1, (int)ceil(count($palabras[0]) / 200));
}

function articulos_resumen_visible(array $articulo, $max = null)
{
    $limite = $max !== null ? max(1, (int)$max) : (defined('ARTICULOS_RESUMEN_MAX') ? ARTICULOS_RESUMEN_MAX : 140);
    $resumen = isset($articulo['resumen']) ? trim((string)$articulo['resumen']) : '';
    if ($resumen !== '') {
        return $resumen;
    }
    $html = isset($articulo['contenido_html']) ? (string)$articulo['contenido_html'] : '';
    if ($html === '' && !empty($articulo['contenido_md'])) {
        $html = articulos_renderizar($articulo['contenido_md']);
    }
    if ($html === '') {
        return '';
    }
    $separado = preg_replace('/<(?:br\b[^>]*|\/(?:p|h[1-6]|li|blockquote|div))>/i', ' ', $html);
    $texto = html_entity_decode(strip_tags($separado), ENT_QUOTES, 'UTF-8');
    $texto = trim((string)preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', ' ', $texto));
    if ($texto === '' || mb_strlen($texto, 'UTF-8') <= $limite) {
        return $texto;
    }
    $recorte = mb_substr($texto, 0, max(1, $limite - 1), 'UTF-8');
    $espacio = mb_strrpos($recorte, ' ', 0, 'UTF-8');
    if ($espacio !== false && $espacio >= (int)($limite * 0.6)) {
        $recorte = mb_substr($recorte, 0, $espacio, 'UTF-8');
    }
    return rtrim($recorte, " \t\n\r\0\x0B.,;:") . '…';
}

/** Restringe imágenes incluso cuando Markdown se envía fuera del editor visual. */
class ArticulosParsedown extends Parsedown
{
    protected function inlineImage($excerpt)
    {
        $imagen = parent::inlineImage($excerpt);
        if ($imagen === null) {
            return null;
        }
        $url = $imagen['element']['attributes']['src'];
        $https = filter_var($url, FILTER_VALIDATE_URL) && strtolower((string)parse_url($url, PHP_URL_SCHEME)) === 'https';
        $local = preg_match('~^/uploads/articulos/[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $url);
        if (!$https && !$local) {
            $imagen['element'] = ['name' => 'span', 'text' => $imagen['element']['attributes']['alt']];
        }
        return $imagen;
    }
}