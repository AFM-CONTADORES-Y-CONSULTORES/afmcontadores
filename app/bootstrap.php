<?php

define('APP_PATH', __DIR__);
define('ROOT_PATH', dirname(__DIR__));

$configFile = ROOT_PATH . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Falta config.php. Copia config.example.php a config.php.');
}
$GLOBALS['config'] = require $configFile;

$autoload = APP_PATH . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
}

function cfg($clave, $defecto = null)
{
    $v = $GLOBALS['config'];
    foreach (explode('.', $clave) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) {
            return $defecto;
        }
        $v = $v[$k];
    }
    return $v;
}

date_default_timezone_set(cfg('timezone', 'America/Mexico_City'));
mb_internal_encoding('UTF-8');

error_reporting(E_ALL);
ini_set('display_errors', cfg('debug', false) ? '1' : '0');
ini_set('log_errors', '1');

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ---------- utilidades ----------
function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirigir($ruta)
{
    header('Location: ' . $ruta);
    exit;
}

function fecha_es($fechaSql)
{
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
              'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    try {
        $d = new DateTime((string)$fechaSql, new DateTimeZone('UTC'));   // SQLite guarda en UTC
        $d->setTimezone(new DateTimeZone(date_default_timezone_get()));
    } catch (Exception $e) {
        return '';
    }
    return $d->format('j') . ' de ' . $meses[(int)$d->format('n') - 1] . ' de ' . $d->format('Y');
}

// ---------- sesión y CSRF (se inicia solo cuando hace falta) ----------
function iniciar_sesion()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('afm_sess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token()
{
    iniciar_sesion();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo()
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_valido()
{
    iniciar_sesion();
    $t = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

// ---------- base de datos (SQLite por PDO) ----------
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . cfg('db_path'));
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }
    return $pdo;
}

// ---------- vistas ----------
function cabecera($titulo, $descripcion = '', $noindex = false, array $recursos = [])
{
    if ($noindex && !headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow');
    }
    require APP_PATH . '/vistas/header.php';
}

function pie()
{
    require APP_PATH . '/vistas/footer.php';
}

function no_encontrado()
{
    http_response_code(404);
    cabecera('Página no encontrada', '', true);
    echo '<h1>Página no encontrada</h1><p><a href="/">Volver al inicio</a></p>';
    pie();
    exit;
}

// ---------- correo y anti-spam de contacto ----------
const CONTACTO_MAX_ENVIOS  = 5;
const CONTACTO_VENTANA_SEG = 3600;

function contacto_asegurar_tabla(PDO $pdo)
{
    static $listo = false;
    if ($listo) {
        return;
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS contacto_intentos (id INTEGER PRIMARY KEY AUTOINCREMENT, ip TEXT NOT NULL, hora INTEGER NOT NULL)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_contacto_intentos_ip ON contacto_intentos (ip, hora)');
    $listo = true;
}

function contacto_bloqueado()
{
    $pdo = db();
    contacto_asegurar_tabla($pdo);
    $st = $pdo->prepare('SELECT COUNT(*) FROM contacto_intentos WHERE ip = ? AND hora > ?');
    $st->execute([ip_cliente(), time() - CONTACTO_VENTANA_SEG]);
    return (int)$st->fetchColumn() >= CONTACTO_MAX_ENVIOS;
}

function contacto_registrar_envio()
{
    $pdo = db();
    contacto_asegurar_tabla($pdo);
    $pdo->prepare('DELETE FROM contacto_intentos WHERE hora < ?')->execute([time() - 86400]);
    $pdo->prepare('INSERT INTO contacto_intentos (ip, hora) VALUES (?, ?)')->execute([ip_cliente(), time()]);
}

function enviar_correo_contacto(array $datos)
{
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $host = (string)cfg('smtp.host', 'localhost');
    $port = (int)cfg('smtp.port', 465);
    $user = (string)cfg('smtp.user', '');
    $pass = (string)cfg('smtp.pass', '');
    $from = (string)cfg('smtp.from', '');
    $to   = (string)cfg('smtp.to', '');

    if ($from === '') {
        $from = 'no-responder@afmcontadores.com';
    }
    if ($to === '') {
        $to = 'contacto@afmcontadores.com';
    }

    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = $port;

    if ($user !== '') {
        $mail->SMTPAuth   = true;
        $mail->Username   = $user;
        $mail->Password   = $pass;
        $mail->SMTPSecure = ($port === 465)
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    } else {
        $mail->SMTPAuth    = false;
        $mail->SMTPSecure  = '';
        $mail->SMTPAutoTLS = false;
    }

    $mail->setFrom($from, (string)cfg('sitio.nombre', 'AFM Contadores'));
    $mail->addAddress($to);
    $mail->addReplyTo($datos['correo'], $datos['nombre']);

    $mail->Subject = 'Nueva consulta web: ' . $datos['servicio_nombre'] . ' — ' . $datos['nombre'];
    $telefonoTxt   = ($datos['telefono'] !== '') ? $datos['telefono'] : 'No proporcionado';

    $mail->Body = "Se ha recibido una nueva consulta desde el sitio web de AFM Contadores:\n\n"
        . "Nombre: " . $datos['nombre'] . "\n"
        . "Correo: " . $datos['correo'] . "\n"
        . "Teléfono: " . $telefonoTxt . "\n"
        . "Servicio de interés: " . $datos['servicio_nombre'] . "\n\n"
        . "Mensaje:\n" . $datos['mensaje'] . "\n";

    $mail->send();
}

require APP_PATH . '/auth.php';
require APP_PATH . '/configuracion.php';