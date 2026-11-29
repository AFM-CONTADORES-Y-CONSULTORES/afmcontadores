<?php

const ARTICULOS_IMAGEN_MAX = 3670016;
const ARTICULOS_IMAGEN_DIMENSION_MAX = 2560;

function articulos_imagen_validar(array $archivo)
{
    $error = isset($archivo['error']) ? $archivo['error'] : UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK || !isset($archivo['tmp_name'], $archivo['size'])
        || !is_string($archivo['tmp_name']) || !is_uploaded_file($archivo['tmp_name'])) {
        return 'No se pudo recibir la imagen. Vuelve a seleccionarla (máximo 3.5 MB).';
    }
    if ($archivo['size'] > ARTICULOS_IMAGEN_MAX || filesize($archivo['tmp_name']) > ARTICULOS_IMAGEN_MAX) {
        return 'La imagen no debe superar 3.5 MB.';
    }
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    $medidas = @getimagesize($archivo['tmp_name']);
    if (!in_array($tipo, ['image/jpeg', 'image/png', 'image/webp'], true)
        || !$medidas || $medidas['mime'] !== $tipo) {
        return 'Selecciona una imagen JPG, PNG o WebP válida.';
    }
    if ($medidas[0] > ARTICULOS_IMAGEN_DIMENSION_MAX || $medidas[1] > ARTICULOS_IMAGEN_DIMENSION_MAX) {
        return 'La imagen no debe superar 2560 × 2560 píxeles.';
    }
    return null;
}

function articulos_imagen_guardar(array $archivo, $directorio)
{
    if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear el directorio de imágenes.');
    }
    $imagen = @imagecreatefromstring(file_get_contents($archivo['tmp_name']));
    if ($imagen === false) {
        throw new InvalidArgumentException('La imagen está dañada. Selecciona otra imagen.');
    }
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    $extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $nombre = bin2hex(random_bytes(16)) . '.' . $extensiones[$tipo];
    $ruta = $directorio . '/' . $nombre;
    try {
        imagealphablending($imagen, false);
        imagesavealpha($imagen, true);
        if ($tipo === 'image/jpeg') {
            $ok = imagejpeg($imagen, $ruta, 90);
        } elseif ($tipo === 'image/png') {
            $ok = imagepng($imagen, $ruta);
        } else {
            $ok = imagewebp($imagen, $ruta, 90);
        }
        if (!$ok) {
            throw new RuntimeException('No se pudo almacenar la imagen.');
        }
        chmod($ruta, 0644);
    } catch (Throwable $e) {
        if (is_file($ruta)) {
            unlink($ruta);
        }
        throw $e;
    } finally {
        imagedestroy($imagen);
    }
    return '/uploads/articulos/' . $nombre;
}

/** Solo elimina archivos propios que ya no aparecen en ningún artículo. */
function articulos_imagen_limpiar(PDO $pdo, $url, $directorio)
{
    if (!is_string($url) || !preg_match('~^/uploads/articulos/([a-f0-9]{32}\.(?:jpg|png|webp))$~D', $url, $coincidencia)) {
        return;
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM articulos WHERE imagen = ? OR contenido_md LIKE ?');
    $st->execute([$url, '%' . $url . '%']);
    $ruta = $directorio . '/' . $coincidencia[1];
    if ((int)$st->fetchColumn() === 0 && is_file($ruta) && !unlink($ruta)) {
        error_log('No se pudo limpiar la imagen de artículos: ' . $coincidencia[1]);
    }
}
