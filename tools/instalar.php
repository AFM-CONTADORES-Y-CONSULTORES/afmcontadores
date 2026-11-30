<?php
/**
 * instalar.php — Instalador de UN SOLO USO (compatible con PHP 7.4 y 8.x)
 *
 * Qué hace:
 *   1. Crea la carpeta  /home/TU_USUARIO/data/  (fuera de public_html).
 *   2. Crea la base SQLite  data/sitio.sqlite  ejecutando app/schema.sql.
 *   3. Crea el usuario administrador con la contraseña cifrada (password_hash).
 *   4. Se borra a sí mismo.
 *
 * USO
 *   1. Sube app/schema.sql al servidor (en /home/TU_USUARIO/app/schema.sql).
 *   2. Edita INSTALL_TOKEN y sube este archivo a public_html.
 *   3. Abre  https://tudominio.com/instalar.php?t=TU_TOKEN
 *   4. Llena el formulario. Al terminar, confirma que el archivo ya no existe.
 *
 * Si ya existe un usuario, el script se niega a continuar (no sobrescribe nada).
 * No lo dejes en el servidor ni lo agregues a public_html del repositorio.
 */

const INSTALL_TOKEN = 'CAMBIA-ESTE-TOKEN';   // cadena larga y aleatoria

ob_start();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

if (INSTALL_TOKEN === 'CAMBIA-ESTE-TOKEN') {
    http_response_code(403);
    exit('Edita INSTALL_TOKEN dentro de instalar.php antes de usarlo.');
}
$token = isset($_GET['t']) ? (string)$_GET['t'] : '';
if (!hash_equals(INSTALL_TOKEN, $token)) {
    http_response_code(404);
    exit('Not found');
}

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'secure'   => $https,
    'samesite' => 'Strict',
]);
session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Rutas (relativas al document root, igual que en el hosting)
$docroot = rtrim(isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : __DIR__, '/');
$root    = dirname($docroot);
$dataDir = $root . '/data';
$dbFile  = $dataDir . '/sitio.sqlite';
$schema  = $root . '/app/schema.sql';

$errors  = [];
$done    = false;
$deleted = false;
$yaInstalado = false;

// Comprobaciones previas
if (!$https) {
    $errors[] = 'Estás entrando por HTTP. Usa HTTPS para que la contraseña no viaje sin cifrar.';
}
if (!extension_loaded('pdo_sqlite')) {
    $errors[] = 'La extensión pdo_sqlite no está disponible.';
}
if (!is_file($schema)) {
    $errors[] = 'No se encontró ' . $schema . '. Sube app/schema.sql al servidor.';
}

// ¿Ya hay un usuario?
if (is_file($dbFile) && extension_loaded('pdo_sqlite')) {
    try {
        $pdo = new PDO('sqlite:' . $dbFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $n = (int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
        $yaInstalado = ($n > 0);
    } catch (Throwable $e) {
        $yaInstalado = false;   // la tabla aún no existe
    }
    $pdo = null;
}

$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$csrfOk = ($method === 'POST')
    && hash_equals($_SESSION['csrf'], (string)(isset($_POST['csrf']) ? $_POST['csrf'] : ''));

// Acción: borrar este archivo
if ($method === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'borrar' && $csrfOk) {
    $deleted = @unlink(__FILE__);
    if ($deleted) {
        exit('instalar.php eliminado correctamente.');
    }
    $errors[] = 'No se pudo eliminar el archivo. Bórralo manualmente por FTP.';
}

// Acción: instalar
if ($method === 'POST' && !isset($_POST['accion']) && !$yaInstalado && !$errors) {
    $nombre  = trim((string)(isset($_POST['nombre']) ? $_POST['nombre'] : ''));
    $c  = trim((string)(isset($_POST['correo']) ? $_POST['correo'] : ''));
    $p1 = (string)(isset($_POST['pass1']) ? $_POST['pass1'] : '');
    $p2 = (string)(isset($_POST['pass2']) ? $_POST['pass2'] : '');

    if (!$csrfOk) {
        $errors[] = 'La sesión no es válida. Recarga la página e inténtalo de nuevo.';
    }
    if ($nombre === '' || strlen($nombre) > 100) {
        $errors[] = 'Escribe tu nombre (máximo 100 caracteres).';
    }
    if (!filter_var($c, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'El correo no es válido.';
    }
    if (strlen($p1) < 12) {
        $errors[] = 'La contraseña debe tener al menos 12 caracteres.';
    }
    if ($p1 !== $p2) {
        $errors[] = 'Las contraseñas no coinciden.';
    }
    if ($c !== '' && strcasecmp($c, $p1) === 0) {
        $errors[] = 'La contraseña no puede ser igual al correo.';
    }

    if (!$errors) {
        try {
            if (!is_dir($dataDir) && !@mkdir($dataDir, 0750, true)) {
                throw new RuntimeException('No se pudo crear la carpeta ' . $dataDir);
            }
            $sql = file_get_contents($schema);
            if ($sql === false || trim($sql) === '') {
                throw new RuntimeException('No se pudo leer schema.sql');
            }
            $pdo = new PDO('sqlite:' . $dbFile);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec($sql);

            $st = $pdo->prepare('INSERT INTO usuarios (nombre, correo, password_hash) VALUES (?, ?, ?)');
            $st->execute([$nombre, $c, password_hash($p1, PASSWORD_DEFAULT)]);
            $st  = null;
            $pdo = null;

            @chmod($dbFile, 0640);
            $done = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(16));

            // Autoeliminación
            $deleted = @unlink(__FILE__);
        } catch (Throwable $e) {
            $errors[] = 'Error durante la instalación: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Instalación</title>
    <style>
    body {
        margin: 0;
        padding: 1.5rem;
        background: #fff;
        color: #1c1c1c;
        font: 15px/1.5 system-ui, Segoe UI, Roboto, sans-serif
    }

    main {
        max-width: 520px;
        margin: 0 auto
    }

    h1 {
        font-size: 1.4rem;
        margin: 0 0 1rem
    }

    label {
        display: block;
        margin: .9rem 0 .25rem;
        font-weight: 600
    }

    input[type=text],
    input[type=email],
    input[type=password] {
        width: 100%;
        box-sizing: border-box;
        padding: .55rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        background: #f6f8fa;
        color: #1c1c1c;
        font: inherit
    }

    button {
        margin-top: 1.2rem;
        padding: .6rem 1.1rem;
        border: 0;
        border-radius: 6px;
        background: #1c1c1c;
        color: #fff;
        font: inherit;
        font-weight: 600;
        cursor: pointer
    }

    .box {
        background: #f6f8fa;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: .8rem 1rem;
        margin: 1rem 0
    }

    .err {
        border-color: #cf222e
    }

    .ok {
        border-color: #1a7f37
    }

    .err p,
    .ok p {
        margin: .2rem 0
    }

    small {
        color: #666
    }

    code {
        background: #f6f8fa;
        padding: .1rem .3rem;
        border-radius: 4px
    }
    </style>
</head>

<body>
    <main>
        <h1>Instalación del sitio</h1>

        <?php if ($errors): ?>
        <div class="box err">
            <?php foreach ($errors as $e): ?>
            <p>✖ <?= h($e) ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($done): ?>
        <div class="box ok">
            <p><strong>✔ Instalación completa.</strong></p>
            <p>Base de datos: <code><?= h($dbFile) ?></code></p>
            <p>Usuario administrador creado.</p>
            <p>
                <?php if ($deleted): ?>
                El instalador se eliminó solo. Confirma por FTP que <code>instalar.php</code> ya no está en
                <code>public_html</code>.
                <?php else: ?>
                <strong>No se pudo eliminar el instalador automáticamente. Bórralo ahora por FTP.</strong>
                <?php endif; ?>
            </p>
        </div>

        <?php elseif ($yaInstalado): ?>
        <div class="box err">
            <p><strong>Ya existe un usuario en la base de datos.</strong> Este script no sobrescribe nada.</p>
            <p>Bórralo ahora:</p>
        </div>
        <form method="post" action="?t=<?= h(urlencode($token)) ?>"
            onsubmit="return confirm('¿Eliminar instalar.php del servidor?')">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="accion" value="borrar">
            <button type="submit">Borrar este archivo</button>
        </form>

        <?php elseif (!$errors || $method === 'POST'): ?>
        <p><small>Crea la base de datos y el usuario administrador. La contraseña se guarda cifrada y no se muestra
                después.</small></p>
        <form method="post" action="?t=<?= h(urlencode($token)) ?>" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" required maxlength="100"
                value="<?= h(isset($_POST['nombre']) ? $_POST['nombre'] : '') ?>">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" required
                value="<?= h(isset($_POST['correo']) ? $_POST['correo'] : '') ?>">
            <label for="pass1">Contraseña (mínimo 12 caracteres)</label>
            <input type="password" id="pass1" name="pass1" required minlength="12">
            <label for="pass2">Repite la contraseña</label>
            <input type="password" id="pass2" name="pass2" required minlength="12">
            <button type="submit">Instalar</button>
        </form>
        <?php endif; ?>

    </main>
</body>

</html>