<?php

const SITIO_CONTACTO_CORREO_DEFECTO   = 'contacto@afmcontadores.com';
const SITIO_CONTACTO_TELEFONO_DEFECTO = '+52 921 255 2550';

const ADMIN_NOMBRE_MAX         = 100;
const ADMIN_CORREO_MAX         = 150;
const ADMIN_TELEFONO_MAX       = 25;
const ADMIN_PASSWORD_MIN       = 12;
const ADMIN_PASSWORD_MAX       = 128;
const ADMIN_FOTO_MAX           = 3670016; // 3.5 MB
const ADMIN_FOTO_DIMENSION_MAX = 2560;

function sitio_config_asegurar_tabla(PDO $pdo)
{
    static $inicializados = [];
    $id = spl_object_id($pdo);
    if (isset($inicializados[$id])) {
        return;
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS sitio_config (clave TEXT PRIMARY KEY, valor TEXT NOT NULL, actualizado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    $inicializados[$id] = true;
}

function sitio_telefono_partes($telefono)
{
    $limpio = trim((string)$telefono);
    $digitos = preg_replace('/\D+/', '', $limpio);
    if (strlen($digitos) === 10) {
        $digitosIntl = '52' . $digitos;
        $local = $limpio;
        $intl = '+52 ' . $limpio;
    } elseif (strlen($digitos) === 12 && strpos($digitos, '52') === 0) {
        $digitosIntl = $digitos;
        $sinLada = trim((string)preg_replace('/^\+?52[\s\-]*/', '', $limpio));
        $local = $sinLada !== '' ? $sinLada : $limpio;
        $intl = $limpio;
    } else {
        $digitosIntl = $digitos;
        $local = $limpio;
        $intl = $limpio;
    }

    return [
        'valor'    => $limpio,
        'local'    => $local,
        'intl'     => $intl,
        'tel_href' => $digitosIntl !== '' ? 'tel:+' . $digitosIntl : '',
        'wa_href'  => $digitosIntl !== '' ? 'https://wa.me/' . $digitosIntl : '',
    ];
}

function sitio_contacto(PDO $pdo = null)
{
    $correo = SITIO_CONTACTO_CORREO_DEFECTO;
    $telefono = SITIO_CONTACTO_TELEFONO_DEFECTO;
    $actualizadoEn = null;

    try {
        if ($pdo === null && function_exists('db')) {
            $pdo = db();
        }
        if ($pdo instanceof PDO) {
            sitio_config_asegurar_tabla($pdo);
            $st = $pdo->query("SELECT clave, valor, actualizado_en FROM sitio_config WHERE clave IN ('contacto_correo', 'contacto_telefono')");
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                if ($fila['clave'] === 'contacto_correo' && trim($fila['valor']) !== '') {
                    $correo = trim($fila['valor']);
                } elseif ($fila['clave'] === 'contacto_telefono' && trim($fila['valor']) !== '') {
                    $telefono = trim($fila['valor']);
                }
                if ($fila['actualizado_en'] && ($actualizadoEn === null || $fila['actualizado_en'] > $actualizadoEn)) {
                    $actualizadoEn = $fila['actualizado_en'];
                }
            }
        }
    } catch (Throwable $e) {
        error_log('Leer sitio_config: ' . $e->getMessage());
    }

    $tel = sitio_telefono_partes($telefono);
    return [
        'correo'           => $correo,
        'telefono'         => $tel['valor'],
        'telefono_local'   => $tel['local'],
        'telefono_intl'    => $tel['intl'],
        'telefono_href'    => $tel['tel_href'],
        'whatsapp_href'    => $tel['wa_href'],
        'actualizado_en'   => $actualizadoEn,
    ];
}

function admin_obtener_usuario(PDO $pdo, $usuarioId)
{
    $st = $pdo->prepare('SELECT usuario_id, nombre, correo, foto, creado_en FROM usuarios WHERE usuario_id = ?');
    $st->execute([(int)$usuarioId]);
    $fila = $st->fetch(PDO::FETCH_ASSOC);
    return $fila ?: null;
}

function admin_inicial($nombre)
{
    $limpio = trim((string)$nombre);
    if ($limpio === '') {
        return 'A';
    }
    return mb_strtoupper(mb_substr($limpio, 0, 1, 'UTF-8'), 'UTF-8');
}

function admin_fecha_actualizacion($fechaSql)
{
    if (!$fechaSql) {
        return 'Sin cambios recientes';
    }
    try {
        $tz = new DateTimeZone(date_default_timezone_get());
        $d = new DateTime((string)$fechaSql, new DateTimeZone('UTC'));
        $d->setTimezone($tz);
        $hoy = new DateTime('now', $tz);
        $ayer = clone $hoy;
        $ayer->modify('-1 day');
        $hora = $d->format('h:i A');
        if ($d->format('Y-m-d') === $hoy->format('Y-m-d')) {
            return 'Hoy a las ' . $hora;
        }
        if ($d->format('Y-m-d') === $ayer->format('Y-m-d')) {
            return 'Ayer a las ' . $hora;
        }
        if (function_exists('fecha_es')) {
            return fecha_es($fechaSql) . ', ' . $hora;
        }
        return $d->format('d/m/Y h:i A');
    } catch (Exception $e) {
        return 'Sin cambios recientes';
    }
}

function admin_perfil_guardar(PDO $pdo, $usuarioId, array $entrada)
{
    $nombre   = isset($entrada['nombre']) && is_string($entrada['nombre']) ? $entrada['nombre'] : '';
    $correo   = isset($entrada['correo_contacto']) && is_string($entrada['correo_contacto']) ? $entrada['correo_contacto'] : '';
    $telefono = isset($entrada['telefono_contacto']) && is_string($entrada['telefono_contacto']) ? $entrada['telefono_contacto'] : '';

    $limpiar = function ($v) {
        if (!mb_check_encoding($v, 'UTF-8')) {
            return null;
        }
        return preg_replace('/^[\s\p{Z}\x{200B}\x{FEFF}]+|[\s\p{Z}\x{200B}\x{FEFF}]+$/u', '', $v);
    };

    $nombreLimpio   = $limpiar($nombre);
    $correoLimpio   = $limpiar($correo);
    $telefonoLimpio = $limpiar($telefono);

    $datos = [
        'nombre'            => $nombreLimpio !== null ? $nombreLimpio : '',
        'correo_contacto'   => $correoLimpio !== null ? $correoLimpio : '',
        'telefono_contacto' => $telefonoLimpio !== null ? $telefonoLimpio : '',
    ];
    $errores = [];

    if ($nombreLimpio === null || $datos['nombre'] === '') {
        $errores['nombre'] = 'Ingresa tu nombre completo.';
    } elseif (mb_strlen($datos['nombre'], 'UTF-8') > ADMIN_NOMBRE_MAX) {
        $errores['nombre'] = 'El nombre no debe superar ' . ADMIN_NOMBRE_MAX . ' caracteres.';
    }

    if ($correoLimpio === null || $datos['correo_contacto'] === ''
        || mb_strlen($datos['correo_contacto'], 'UTF-8') > ADMIN_CORREO_MAX
        || !filter_var($datos['correo_contacto'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo_contacto'] = 'Ingresa un correo electrónico válido.';
    }

    $digitosTel = preg_replace('/\D+/', '', $datos['telefono_contacto']);
    if ($telefonoLimpio === null || $datos['telefono_contacto'] === ''
        || mb_strlen($datos['telefono_contacto'], 'UTF-8') > ADMIN_TELEFONO_MAX
        || !preg_match('/^[0-9+\-\s()]+$/D', $datos['telefono_contacto'])
        || strlen($digitosTel) < 10 || strlen($digitosTel) > 15) {
        $errores['telefono_contacto'] = 'Ingresa un número de teléfono válido (10 a 15 dígitos).';
    }

    if ($errores) {
        return ['errores' => $errores, 'datos' => $datos];
    }

    sitio_config_asegurar_tabla($pdo);
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $st = $pdo->prepare('UPDATE usuarios SET nombre = ? WHERE usuario_id = ?');
        $st->execute([$datos['nombre'], (int)$usuarioId]);

        $cfg = $pdo->prepare('INSERT OR REPLACE INTO sitio_config (clave, valor, actualizado_en) VALUES (?, ?, CURRENT_TIMESTAMP)');
        $cfg->execute(['contacto_correo', $datos['correo_contacto']]);
        $cfg->execute(['contacto_telefono', $datos['telefono_contacto']]);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }

    return ['errores' => [], 'datos' => $datos];
}

function admin_foto_validar(array $archivo)
{
    $error = isset($archivo['error']) ? $archivo['error'] : UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return 'Selecciona una imagen para actualizar tu fotografía.';
    }
    if ($error !== UPLOAD_ERR_OK || !isset($archivo['tmp_name'], $archivo['size'])
        || !is_string($archivo['tmp_name']) || !is_uploaded_file($archivo['tmp_name'])) {
        return 'No se pudo recibir la fotografía. Vuelve a seleccionarla (máximo 3.5 MB).';
    }
    if ($archivo['size'] > ADMIN_FOTO_MAX || filesize($archivo['tmp_name']) > ADMIN_FOTO_MAX) {
        return 'La fotografía no debe superar 3.5 MB.';
    }
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    $medidas = @getimagesize($archivo['tmp_name']);
    if (!in_array($tipo, ['image/jpeg', 'image/png', 'image/webp'], true)
        || !$medidas || $medidas['mime'] !== $tipo) {
        return 'Selecciona una fotografía JPG, PNG o WebP válida.';
    }
    if ($medidas[0] > ADMIN_FOTO_DIMENSION_MAX || $medidas[1] > ADMIN_FOTO_DIMENSION_MAX) {
        return 'La fotografía no debe superar 2560 × 2560 píxeles.';
    }
    return null;
}

function admin_foto_borrar_archivo($url, $directorio)
{
    if (!is_string($url) || !preg_match('~^/uploads/perfil/([a-f0-9]{32}\.(?:jpg|png|webp))$~D', $url, $m)) {
        return;
    }
    $ruta = $directorio . '/' . $m[1];
    if (is_file($ruta) && !unlink($ruta)) {
        error_log('No se pudo eliminar foto de perfil anterior: ' . $m[1]);
    }
}

function admin_foto_actualizar(PDO $pdo, $usuarioId, array $archivo, $directorio)
{
    $error = admin_foto_validar($archivo);
    if ($error !== null) {
        return ['error' => $error];
    }
    if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear el directorio de fotografías.');
    }
    $imagen = @imagecreatefromstring(file_get_contents($archivo['tmp_name']));
    if ($imagen === false) {
        return ['error' => 'La imagen está dañada. Selecciona otra fotografía.'];
    }
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    $extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $extensiones[$tipo];
    $ruta = $directorio . '/' . $nombreArchivo;
    $urlNueva = '/uploads/perfil/' . $nombreArchivo;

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
            throw new RuntimeException('No se pudo almacenar la fotografía.');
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

    $anterior = null;
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $u = admin_obtener_usuario($pdo, $usuarioId);
        $anterior = $u ? $u['foto'] : null;
        $pdo->prepare('UPDATE usuarios SET foto = ? WHERE usuario_id = ?')->execute([$urlNueva, (int)$usuarioId]);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        admin_foto_borrar_archivo($urlNueva, $directorio);
        throw $e;
    }

    if ($anterior && $anterior !== $urlNueva) {
        admin_foto_borrar_archivo($anterior, $directorio);
    }
    return ['error' => null, 'foto' => $urlNueva];
}

function admin_foto_quitar(PDO $pdo, $usuarioId, $directorio)
{
    $anterior = null;
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $u = admin_obtener_usuario($pdo, $usuarioId);
        $anterior = $u ? $u['foto'] : null;
        $pdo->prepare('UPDATE usuarios SET foto = NULL WHERE usuario_id = ?')->execute([(int)$usuarioId]);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }

    if ($anterior) {
        admin_foto_borrar_archivo($anterior, $directorio);
    }
}

function admin_password_cambiar(PDO $pdo, $usuarioId, array $entrada)
{
    $actual    = isset($entrada['password_actual']) && is_string($entrada['password_actual']) ? $entrada['password_actual'] : '';
    $nueva     = isset($entrada['password_nueva']) && is_string($entrada['password_nueva']) ? $entrada['password_nueva'] : '';
    $confirmar = isset($entrada['password_confirmar']) && is_string($entrada['password_confirmar']) ? $entrada['password_confirmar'] : '';

    $errores = [];
    $st = $pdo->prepare('SELECT correo, password_hash FROM usuarios WHERE usuario_id = ?');
    $st->execute([(int)$usuarioId]);
    $usuario = $st->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) {
        return ['errores' => ['general' => 'No se encontró la cuenta de administrador.']];
    }

    if ($actual === '' || !password_verify($actual, $usuario['password_hash'])) {
        $errores['password_actual'] = 'La contraseña actual es incorrecta.';
    }
    if (strlen($nueva) < ADMIN_PASSWORD_MIN) {
        $errores['password_nueva'] = 'La nueva contraseña debe tener al menos ' . ADMIN_PASSWORD_MIN . ' caracteres.';
    } elseif (strlen($nueva) > ADMIN_PASSWORD_MAX) {
        $errores['password_nueva'] = 'La nueva contraseña no debe superar ' . ADMIN_PASSWORD_MAX . ' caracteres.';
    } elseif (strcasecmp($usuario['correo'], $nueva) === 0) {
        $errores['password_nueva'] = 'La nueva contraseña no puede ser igual a tu correo de acceso.';
    } elseif (password_verify($nueva, $usuario['password_hash'])) {
        $errores['password_nueva'] = 'La nueva contraseña debe ser diferente a la actual.';
    }
    if ($nueva !== $confirmar) {
        $errores['password_confirmar'] = 'Las contraseñas nuevas no coinciden.';
    }

    if ($errores) {
        return ['errores' => $errores];
    }

    $hash = password_hash($nueva, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE usuario_id = ?')->execute([$hash, (int)$usuarioId]);
    return ['errores' => []];
}
