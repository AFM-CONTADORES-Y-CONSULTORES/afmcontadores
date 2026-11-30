<?php
/**
 * check.php — Diagnóstico TEMPORAL de hosting (compatible con PHP 7.4 y 8.x)
 *
 * USO (por FileZilla / SFTP):
 *   1. Edita CHECK_TOKEN (cadena larga aleatoria) y, si quieres probar envío real de correo,
 *      completa SMTP_PASS y MAIL_TO.
 *   2. Sube este archivo por FileZilla dentro de /home/afmcontadores/public_html/check.php
 *   3. Abre en tu navegador (NO envía correo; solo prueba conexión SMTP y entorno):
 *        https://afmcontadores.com/check.php?t=TU_TOKEN
 *   4. Para enviar un correo real de prueba (requiere tener subido /home/afmcontadores/app/vendor/):
 *        https://afmcontadores.com/check.php?t=TU_TOKEN&enviar=1
 *   5. Al terminar, haz clic en "Borrar este archivo ahora" y confirma en FileZilla que desapareció.
 *
 * IMPORTANTE: nunca dejes este archivo en el servidor ni guardes contraseñas reales en Git.
 */

// ===================== CONFIGURACIÓN (edita una copia antes de subir) =====================
const CHECK_TOKEN = 'CAMBIA-ESTE-TOKEN-LARGO';   // ej. 24+ caracteres aleatorios

// MySQL (déjalo vacío para omitir la prueba)
const DB_HOST = 'localhost';
const DB_NAME = '';
const DB_USER = '';
const DB_PASS = '';

// SMTP (usa el servidor saliente de cPanel -> Connect Devices, NUNCA una dirección con @)
const SMTP_HOST = 'mail.afmcontadores.com';
const SMTP_PORT = 465;                           // 465 (SSL/SMTPS) o 587 (STARTTLS)
const SMTP_USER = 'test@afmcontadores.com';      // cuenta de correo del dominio
const SMTP_PASS = '';                            // pega aquí la contraseña SOLO antes de subir
const MAIL_TO   = 'test@afmcontadores.com';      // buzón donde revisarás el correo de prueba
// ==========================================================================================

ob_start();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

if (CHECK_TOKEN === 'CAMBIA-ESTE-TOKEN-LARGO' || strlen(CHECK_TOKEN) < 12) {
    http_response_code(403);
    exit('Edita CHECK_TOKEN dentro de check.php (mínimo 12 caracteres) antes de usarlo.');
}
$token = isset($_GET['t']) ? (string)$_GET['t'] : '';
if (!hash_equals(CHECK_TOKEN, $token)) {
    http_response_code(404);
    exit('Not found');
}

// Autoeliminación
if (isset($_GET['borrar'])) {
    $ok = @unlink(__FILE__);
    exit($ok ? 'check.php eliminado correctamente.' : 'No se pudo eliminar. Bórralo manualmente por FileZilla.');
}

// ------------------------------- utilidades -------------------------------------
$R = [];
function add($group, $status, $label, $detail = '')
{
    global $R;
    $R[$group][] = [$status, $label, $detail];
}
function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function iniv($k)
{
    $v = ini_get($k);
    return ($v === false || $v === '') ? '(vacío)' : $v;
}
function can_write($dir)
{
    if (!is_dir($dir)) {
        return 'no existe';
    }
    $f = $dir . '/.chk_' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($f, 'x') === false) {
        return false;
    }
    $ok = (@file_get_contents($f) === 'x');
    @unlink($f);
    return $ok;
}
function rrmdir($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $p = $dir . '/' . $f;
        is_dir($p) ? rrmdir($p) : @unlink($p);
    }
    @rmdir($dir);
}
function http_get($url)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_USERAGENT      => 'check.php',
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return [$code, (string)$body, $err];
}
function bytes_ini($val)
{
    $val = trim((string)$val);
    if ($val === '') {
        return 0;
    }
    $unit = strtolower(substr($val, -1));
    $num  = (float)$val;
    if ($unit === 'g') {
        return (int)($num * 1024 * 1024 * 1024);
    }
    if ($unit === 'm') {
        return (int)($num * 1024 * 1024);
    }
    if ($unit === 'k') {
        return (int)($num * 1024);
    }
    return (int)$num;
}
function smtp_probe($host, $port)
{
    $ssl = ((int)$port === 465);
    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 8);
    if (!$fp) {
        return ['fail', 'No se pudo conectar a ' . $host . ':' . $port, $errstr . ' (código ' . $errno . ')'];
    }
    stream_set_timeout($fp, 8);
    $banner = trim((string)fgets($fp, 512));
    fwrite($fp, "EHLO check.local\r\n");
    $caps = '';
    while (($line = fgets($fp, 512)) !== false) {
        $caps .= $line;
        if (substr($line, 3, 1) === ' ') {
            break;
        }
    }
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
    if (strpos($banner, '220') !== 0) {
        return ['warn', 'Conectó, pero la respuesta no es la esperada', $banner];
    }
    $detail = $banner;
    if (!$ssl) {
        $detail .= ' | STARTTLS: ' . (stripos($caps, 'STARTTLS') !== false ? 'disponible' : 'NO disponible');
    }
    return ['ok', 'Conexión SMTP a ' . $host . ':' . $port, $detail];
}

$docroot = rtrim(isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : __DIR__, '/');
$parent  = dirname($docroot);
$https   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

// ------------------------------ 1. Entorno PHP ----------------------------------
$g = '1. Entorno PHP';
add($g, version_compare(PHP_VERSION, '7.4.0', '>=') ? 'ok' : 'fail', 'Versión de PHP', PHP_VERSION . ' (' . PHP_SAPI . ')');
add($g, $https ? 'ok' : 'warn', 'Conexión HTTPS', $https ? 'La página se sirve por HTTPS' : 'Estás entrando por HTTP; usa HTTPS');
add($g, 'info', 'Document root', $docroot);
add($g, 'info', 'Carpeta superior (fuera de public_html)', $parent);
add($g, 'info', 'Usuario del proceso', function_exists('get_current_user') ? get_current_user() : '?');
add($g, 'info', 'memory_limit', iniv('memory_limit'));
$upMax   = iniv('upload_max_filesize');
$postMax = iniv('post_max_size');
$upOk    = bytes_ini($upMax) >= 3670016 && bytes_ini($postMax) >= 5 * 1024 * 1024;
add(
    $g,
    $upOk ? 'ok' : 'warn',
    'upload_max_filesize / post_max_size',
    $upMax . ' / ' . $postMax . ($upOk ? ' (soporta imágenes de 3.5 MB)' : ' — menor a 3.5 MB: verifica .user.ini o el límite del hosting')
);
add($g, 'info', 'user_ini.filename', iniv('user_ini.filename') . ' (cache TTL: ' . iniv('user_ini.cache_ttl') . ' s)');
add($g, 'info', 'max_execution_time', iniv('max_execution_time') . ' s');
add($g, date_default_timezone_get() === 'UTC' ? 'warn' : 'ok', 'Zona horaria', date_default_timezone_get() . (date_default_timezone_get() === 'UTC' ? ' — configura America/Mexico_City' : ''));
add($g, 'info', 'allow_url_fopen', iniv('allow_url_fopen') === '' || !ini_get('allow_url_fopen') ? 'Off (usa cURL para peticiones externas)' : 'On');
add($g, ini_get('display_errors') && strtolower((string)ini_get('display_errors')) !== 'off' ? 'warn' : 'ok', 'display_errors', iniv('display_errors') . ' (en producción debe estar Off)');
add($g, 'info', 'session.cookie_secure / httponly / use_strict_mode', iniv('session.cookie_secure') . ' / ' . iniv('session.cookie_httponly') . ' / ' . iniv('session.use_strict_mode'));
if (extension_loaded('i360')) {
    add($g, 'info', 'Imunify360 Proactive Defense', 'Activo: si un script se corta sin error, consulta sus logs');
}

// ------------------------------ 2. Extensiones ----------------------------------
$g = '2. Extensiones';
$required = ['pdo', 'pdo_mysql', 'pdo_sqlite', 'mbstring', 'openssl', 'curl', 'fileinfo', 'gd', 'json', 'dom', 'xml', 'iconv', 'ctype', 'zip'];
foreach ($required as $ext) {
    add($g, extension_loaded($ext) ? 'ok' : 'fail', $ext, extension_loaded($ext) ? 'cargada' : 'NO cargada');
}
$optional = [
    'intl'         => 'formato de moneda en PHP (no hace falta si usas Intl.NumberFormat en JS)',
    'sodium'       => 'criptografía moderna (no la necesitan PHPMailer ni Parsedown)',
    'Zend OPcache' => 'caché de código: mejora el rendimiento',
];
foreach ($optional as $ext => $why) {
    add($g, extension_loaded($ext) ? 'ok' : 'warn', $ext . ' (opcional)', extension_loaded($ext) ? 'cargada' : 'no cargada — ' . $why);
}
add($g, function_exists('imagewebp') ? 'ok' : 'warn', 'GD con soporte WebP', function_exists('imagewebp') ? 'sí' : 'no');

// -------------------------- 3. Carpetas y permisos ------------------------------
$g = '3. Carpetas y permisos';
$w = can_write($parent);
if ($w === true) {
    add($g, 'ok', 'Escribir fuera de public_html', $parent . ' — ideal para config.php y data/');
} else {
    add($g, 'warn', 'Escribir fuera de public_html', $parent . ' — ' . ($w === false ? 'sin permiso de escritura' : 'no existe'));
}
$td = $parent . '/.chk_dir_' . bin2hex(random_bytes(3));
if (@mkdir($td, 0750)) {
    @rmdir($td);
    add($g, 'ok', 'Crear carpetas fuera de public_html', 'permitido (podrás crear data/)');
} else {
    add($g, 'warn', 'Crear carpetas fuera de public_html', 'no permitido');
}
$wd = can_write($docroot);
add($g, $wd === true ? 'ok' : 'fail', 'Escribir en public_html (para subir imágenes)', $wd === true ? 'permitido' : 'sin permiso');
$ws = can_write(__DIR__);
add($g, $ws === true ? 'ok' : 'warn', 'Escribir en la carpeta de este script', __DIR__);

// ------------------- 4. Estado actual del proyecto en servidor ------------------
$g = '4. Estado del proyecto en este servidor';
$appBootstrap = $parent . '/app/bootstrap.php';
$appAutoload  = $parent . '/app/vendor/autoload.php';
$prodConfig   = $parent . '/config.php';
$prodDb       = $parent . '/data/sitio.sqlite';
$uploadsDir   = $docroot . '/uploads';

add($g, is_file($appBootstrap) ? 'ok' : 'info', 'app/bootstrap.php', is_file($appBootstrap) ? 'presente' : 'aún no subido');
add($g, is_file($appAutoload) ? 'ok' : 'info', 'app/vendor/autoload.php', is_file($appAutoload) ? 'presente (PHPMailer/Parsedown listos)' : 'aún no subido');
add($g, is_file($prodConfig) ? 'ok' : 'info', 'config.php (fuera de public_html)', is_file($prodConfig) ? 'presente' : 'aún no creado');
add($g, is_dir($uploadsDir) && can_write($uploadsDir) === true ? 'ok' : 'info', 'public_html/uploads/', is_dir($uploadsDir) ? (can_write($uploadsDir) === true ? 'existe y es escribible' : 'existe pero SIN permiso de escritura') : 'aún no creada');

if (is_file($prodDb) && extension_loaded('pdo_sqlite')) {
    try {
        $pdoProd = new PDO('sqlite:' . $prodDb);
        $pdoProd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $cols = $pdoProd->query('PRAGMA table_info(articulos)')->fetchAll(PDO::FETCH_ASSOC);
        $colNames = array_column($cols, 'name');
        $tienePub = in_array('publicado_en', $colNames, true);
        $nUsr = (int)$pdoProd->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
        $nArt = (int)$pdoProd->query('SELECT COUNT(*) FROM articulos')->fetchColumn();
        add(
            $g,
            $tienePub ? 'ok' : 'warn',
            'data/sitio.sqlite existente',
            'Usuarios: ' . $nUsr . ' · Artículos: ' . $nArt . ' · columna publicado_en: ' . ($tienePub ? 'SÍ' : 'FALTA (requiere migración)')
        );
    } catch (Throwable $e) {
        add($g, 'warn', 'data/sitio.sqlite existente', 'No se pudo inspeccionar: ' . $e->getMessage());
    }
    $pdoProd = null;
} else {
    add($g, 'info', 'data/sitio.sqlite', 'no existe todavía (instalación desde cero)');
}

// ------------------------------- 5. SQLite --------------------------------------
$g = '5. SQLite (PDO)';
if (!extension_loaded('pdo_sqlite')) {
    add($g, 'fail', 'pdo_sqlite', 'no disponible');
} else {
    $dbDir  = ($w === true) ? $parent : sys_get_temp_dir();
    $dbFile = $dbDir . '/.chk_' . bin2hex(random_bytes(4)) . '.sqlite';
    $pdo = null;
    $st = null;
    try {
        $pdo = new PDO('sqlite:' . $dbFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $ver = $pdo->query('SELECT sqlite_version()')->fetchColumn();
        $old = version_compare($ver, '3.24.0', '<');
        add($g, $old ? 'warn' : 'ok', 'Versión de SQLite', $ver . ($old ? ' — sin UPSERT, RETURNING ni JSON; usa INSERT OR REPLACE y lastInsertId()' : ''));
        $pdo->exec('CREATE TABLE t (id INTEGER PRIMARY KEY AUTOINCREMENT, v TEXT)');
        $st = $pdo->prepare('INSERT INTO t (v) VALUES (?)');
        $st->execute(['áéí ñ ¿?']);
        $v = $pdo->query('SELECT v FROM t WHERE id = ' . (int)$pdo->lastInsertId())->fetchColumn();
        add($g, $v === 'áéí ñ ¿?' ? 'ok' : 'fail', 'Escritura y lectura (UTF-8)', $v === 'áéí ñ ¿?' ? 'correcto' : 'el texto no coincide');
        $pdo->exec('PRAGMA foreign_keys = ON');
        $fk = $pdo->query('PRAGMA foreign_keys')->fetchColumn();
        add($g, (string)$fk === '1' ? 'ok' : 'warn', 'Llaves foráneas', (string)$fk === '1' ? 'activables con PRAGMA' : 'no se pudieron activar');
        add($g, 'info', 'Archivo de prueba creado en', dirname($dbFile) . ' (ya eliminado)');
    } catch (Throwable $e) {
        add($g, 'fail', 'Prueba de SQLite', $e->getMessage());
    }
    $st = null;
    $pdo = null;
    @unlink($dbFile);
}

// ------------------------------- 6. MySQL ---------------------------------------
$g = '6. MySQL (PDO)';
if (DB_NAME === '') {
    add($g, 'info', 'Omitida', 'Completa DB_NAME, DB_USER y DB_PASS en el script para probarla');
} elseif (!extension_loaded('pdo_mysql')) {
    add($g, 'fail', 'pdo_mysql', 'no disponible');
} else {
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        add($g, 'ok', 'Conexión', 'MySQL ' . $pdo->query('SELECT VERSION()')->fetchColumn());
    } catch (Throwable $e) {
        add($g, 'fail', 'Conexión', $e->getMessage());
    }
}

// ------------------------------- 7. SMTP ----------------------------------------
$g = '7. Correo (SMTP)';
if (SMTP_HOST === '') {
    add($g, 'info', 'Omitida', 'Completa SMTP_HOST, SMTP_USER, SMTP_PASS y MAIL_TO para probarla');
} else {
    $p = smtp_probe(SMTP_HOST, SMTP_PORT);
    add($g, $p[0], $p[1], $p[2]);
    if ($p[0] === 'fail') {
        add($g, 'info', 'Nota', 'Si el error habla del certificado, prueba con el nombre de host que figura en el certificado del servidor (se verifica igual que lo hará PHPMailer)');
    }

    if (isset($_GET['enviar']) && $_GET['enviar'] === '1') {
        $autoload = is_file($appAutoload) ? $appAutoload : (__DIR__ . '/vendor/autoload.php');
        if (MAIL_TO === '' || SMTP_USER === '' || SMTP_PASS === '') {
            add($g, 'warn', 'Envío real de correo', 'Faltan SMTP_USER, SMTP_PASS o MAIL_TO en la configuración de check.php');
        } elseif (!is_file($autoload)) {
            add($g, 'warn', 'Envío real de correo', 'No se encontró app/vendor/autoload.php (fuera de public_html) ni vendor/autoload.php. Sube app/vendor/ primero y reintenta.');
        } else {
            require_once $autoload;
            if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                add($g, 'warn', 'Envío real de correo', 'PHPMailer no está disponible en autoload.php');
            } else {
                try {
                    $m = new \PHPMailer\PHPMailer\PHPMailer(true);
                    $m->isSMTP();
                    $m->Host       = SMTP_HOST;
                    $m->SMTPAuth   = true;
                    $m->Username   = SMTP_USER;
                    $m->Password   = SMTP_PASS;
                    $m->Port       = SMTP_PORT;
                    $m->SMTPSecure = ((int)SMTP_PORT === 465)
                        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $m->CharSet    = 'UTF-8';
                    $m->setFrom(SMTP_USER, 'Prueba check.php');
                    $m->addAddress(MAIL_TO);
                    $m->Subject = 'Prueba de correo desde check.php (AFM Contadores)';
                    $m->Body    = "Si lees esto, PHPMailer por SMTP funciona correctamente.\nFecha servidor: " . date('Y-m-d H:i:s');
                    $m->send();
                    add($g, 'ok', 'Correo real enviado', 'Revisa la bandeja de ' . MAIL_TO . ' (y carpeta de spam). Autoload usado: ' . $autoload);
                } catch (Throwable $e) {
                    add($g, 'fail', 'Envío real de correo', $e->getMessage());
                }
            }
        }
    } else {
        add($g, 'info', 'Envío real de correo', 'No se envió ningún correo (solo se probó la conexión). Agrega &enviar=1 a la URL para enviar uno real con PHPMailer.');
    }
}

// ----------------------- 8. .htaccess y mod_rewrite ------------------------------
$g = '8. .htaccess y mod_rewrite';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
if (!function_exists('curl_init')) {
    add($g, 'warn', 'Prueba omitida', 'cURL no está disponible');
} elseif (!preg_match('/^[A-Za-z0-9.\-:]+$/', $host)) {
    add($g, 'warn', 'Prueba omitida', 'No se pudo determinar el host');
} else {
    $name   = '__rw_' . bin2hex(random_bytes(3));
    $dir    = __DIR__ . '/' . $name;
    $marker = 'RW_OK_' . bin2hex(random_bytes(4));
    if (!@mkdir($dir . '/priv', 0755, true)) {
        add($g, 'warn', 'Prueba omitida', 'No se pudo crear una carpeta temporal junto a check.php');
    } else {
        file_put_contents($dir . '/.htaccess', "RewriteEngine On\nRewriteRule ^ping$ probe.php [L]\n");
        file_put_contents($dir . '/probe.php', '<?php echo "' . $marker . '";');
        file_put_contents($dir . '/priv/.htaccess', "Require all denied\n");
        file_put_contents($dir . '/priv/secret.txt', 'secreto');

        $base = ($https ? 'https' : 'http') . '://' . $host . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/' . $name;

        list($c1, $b1, $e1) = http_get($base . '/ping');
        if (strpos($b1, $marker) !== false) {
            add($g, 'ok', 'mod_rewrite y .htaccess', 'Las reglas de reescritura funcionan');
        } elseif ($e1 !== '') {
            add($g, 'warn', 'mod_rewrite y .htaccess', 'No se pudo hacer la petición al propio sitio: ' . $e1);
        } elseif ($c1 === 500) {
            add($g, 'fail', 'mod_rewrite y .htaccess', 'Error 500: el servidor no permite esas directivas en .htaccess');
        } elseif ($c1 === 404) {
            add($g, 'fail', 'mod_rewrite y .htaccess', '404: mod_rewrite desactivado o .htaccess ignorado');
        } else {
            add($g, 'warn', 'mod_rewrite y .htaccess', 'Respuesta HTTP inesperada: ' . $c1);
        }

        list($c2, $b2, $e2) = http_get($base . '/priv/secret.txt');
        if ($e2 !== '') {
            add($g, 'warn', 'Protección con .htaccess (Require all denied)', 'No se pudo comprobar: ' . $e2);
        } elseif ($c2 === 403) {
            add($g, 'ok', 'Protección con .htaccess (Require all denied)', 'Funciona: puedes bloquear carpetas sensibles');
        } elseif ($c2 === 200 && strpos($b2, 'secreto') !== false) {
            add($g, 'fail', 'Protección con .htaccess (Require all denied)', 'NO protege la carpeta: guarda config y base de datos FUERA de public_html');
        } else {
            add($g, 'warn', 'Protección con .htaccess (Require all denied)', 'Respuesta HTTP inesperada: ' . $c2);
        }
        rrmdir($dir);
    }
}

// ------------------------------- 9. Sesiones ------------------------------------
$g = '9. Sesiones';
$sp = session_save_path();
if (@session_start()) {
    $_SESSION['chk'] = 1;
    session_write_close();
    add($g, 'ok', 'session_start()', 'Funciona. save_path: ' . ($sp === '' ? '(por defecto)' : $sp));
} else {
    add($g, 'fail', 'session_start()', 'No se pudo iniciar la sesión (save_path: ' . $sp . ')');
}

// ------------------------------- Salida HTML ------------------------------------
$icons = ['ok' => '✔', 'warn' => '▲', 'fail' => '✖', 'info' => '•'];
$count = ['ok' => 0, 'warn' => 0, 'fail' => 0, 'info' => 0];
foreach ($R as $rows) {
    foreach ($rows as $row) {
        $count[$row[0]]++;
    }
}
$tq = urlencode($token);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Diagnóstico del hosting</title>
    <style>
    :root {
        --bg: #fff;
        --fg: #1c1c1c;
        --mut: #666;
        --line: #ddd;
        --ok: #1a7f37;
        --warn: #9a6700;
        --fail: #cf222e;
        --card: #f6f8fa
    }

    @media (prefers-color-scheme:dark) {
        :root {
            --bg: #14161a;
            --fg: #e6e6e6;
            --mut: #9aa0a6;
            --line: #2c3036;
            --ok: #3fb950;
            --warn: #d29922;
            --fail: #f85149;
            --card: #1b1e23
        }
    }

    body {
        margin: 0;
        padding: 1.5rem;
        background: var(--bg);
        color: var(--fg);
        font: 15px/1.5 system-ui, Segoe UI, Roboto, sans-serif
    }

    main {
        max-width: 900px;
        margin: 0 auto
    }

    h1 {
        font-size: 1.4rem;
        margin: 0 0 .25rem
    }

    h2 {
        font-size: 1.05rem;
        margin: 1.8rem 0 .5rem
    }

    .banner {
        background: var(--card);
        border: 1px solid var(--fail);
        border-radius: 8px;
        padding: .8rem 1rem;
        margin: 1rem 0
    }

    .sum span {
        display: inline-block;
        margin-right: 1rem;
        font-weight: 600
    }

    .actions {
        margin-top: .5rem;
        display: flex;
        gap: 1rem;
        flex-wrap: wrap
    }

    table {
        width: 100%;
        border-collapse: collapse;
        display: block;
        overflow-x: auto
    }

    td {
        padding: .45rem .6rem;
        border-bottom: 1px solid var(--line);
        vertical-align: top
    }

    td.i {
        width: 1.5rem;
        font-weight: 700
    }

    td.l {
        white-space: nowrap;
        font-weight: 600
    }

    td.d {
        color: var(--mut);
        word-break: break-word
    }

    .ok {
        color: var(--ok)
    }

    .warn {
        color: var(--warn)
    }

    .fail {
        color: var(--fail)
    }

    .info {
        color: var(--mut)
    }

    a {
        color: inherit
    }
    </style>
</head>

<body>
    <main>
        <h1>Diagnóstico del hosting</h1>
        <div class="sum">
            <span class="ok">✔ <?= $count['ok'] ?> correctas</span>
            <span class="warn">▲ <?= $count['warn'] ?> avisos</span>
            <span class="fail">✖ <?= $count['fail'] ?> fallos</span>
        </div>
        <div class="banner">
            <strong>Borra este archivo al terminar.</strong> Muestra información interna del servidor.
            <div class="actions">
                <a href="?t=<?= h($tq) ?>&amp;enviar=1"
                    onclick="return confirm('¿Enviar un correo real de prueba a <?= h(MAIL_TO) ?>?')">Probar envío real
                    de correo (&amp;enviar=1)</a>
                <a href="?t=<?= h($tq) ?>&amp;borrar=1"
                    onclick="return confirm('¿Eliminar check.php del servidor?')">Borrar este archivo ahora</a>
            </div>
        </div>
        <?php foreach ($R as $group => $rows): ?>
        <h2><?= h($group) ?></h2>
        <table>
            <?php foreach ($rows as $row): ?>
            <tr>
                <td class="i <?= h($row[0]) ?>"><?= $icons[$row[0]] ?></td>
                <td class="l"><?= h($row[1]) ?></td>
                <td class="d"><?= h($row[2]) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endforeach; ?>
    </main>
</body>

</html>