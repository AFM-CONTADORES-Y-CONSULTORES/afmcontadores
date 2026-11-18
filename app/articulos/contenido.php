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
    $parsedown = new Parsedown();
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
