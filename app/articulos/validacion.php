<?php

const ARTICULOS_TITULO_MAX = 180;
const ARTICULOS_RESUMEN_MAX = 500;
const ARTICULOS_CONTENIDO_MAX = 100000;

/** Solo admite los campos editables; autor, slug y publicación se deciden en servidor. */
function articulos_validar(array $entrada, $requiereContenido = true)
{
    $datos = [];
    $errores = [];
    $reglas = [
        'titulo' => ['Título', ARTICULOS_TITULO_MAX, true],
        'resumen' => ['Resumen', ARTICULOS_RESUMEN_MAX, false],
        'contenido_md' => ['Contenido', ARTICULOS_CONTENIDO_MAX, $requiereContenido],
    ];

    foreach ($reglas as $campo => $regla) {
        $valor = isset($entrada[$campo]) ? $entrada[$campo] : '';
        $datos[$campo] = is_string($valor) ? $valor : '';
        if (!is_string($valor) || !mb_check_encoding($valor, 'UTF-8')) {
            $errores[$campo] = $regla[0] . ': ingresa texto válido.';
            continue;
        }

        // Incluye espacios Unicode y caracteres invisibles habituales al copiar texto.
        $datos[$campo] = preg_replace('/^[\s\p{Z}\x{200B}\x{FEFF}]+|[\s\p{Z}\x{200B}\x{FEFF}]+$/u', '', $valor);
        if ($regla[2] && $datos[$campo] === '') {
            $errores[$campo] = $regla[0] . ': este campo es obligatorio.';
        } elseif (mb_strlen($datos[$campo], 'UTF-8') > $regla[1]) {
            $errores[$campo] = $regla[0] . ': el máximo es ' . $regla[1] . ' caracteres.';
        }
    }

    return ['datos' => $datos, 'errores' => $errores];
}
