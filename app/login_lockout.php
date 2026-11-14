<?php
/**
 * Account-lockout: bloqueo temporal por intentos fallidos de inicio de sesión.
 *
 * Motor principal: APCu (caché de usuario de PHP).
 * Respaldo: SQLite, usando las tablas login_intentos y login_bloqueos.
 *
 * Cada fallo alimenta dos contadores independientes:
 *   - cuenta: hash del correo normalizado.
 *   - ip:     hash de la IP del cliente.
 * Si cualquiera alcanza su máximo, se crea una marca de bloqueo con TTL.
 */

function ip_cliente()
{
    return isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

function login_apcu_disponible()
{
    return function_exists('apcu_enabled') && apcu_enabled();
}

function login_driver()
{
    static $driver = null;
    if ($driver !== null) {
        return $driver;
    }

    $configurado = (string)cfg('login.driver', 'auto');
    if ($configurado === 'sqlite') {
        $driver = 'sqlite';
    } elseif (login_apcu_disponible()) {
        $driver = 'apcu';
    } else {
        $driver = 'sqlite';
    }
    return $driver;
}

function login_normalizar_correo($correo)
{
    $correo = mb_strtolower(trim((string)$correo));
    if (mb_strlen($correo) > 254) {
        $correo = mb_substr($correo, 0, 254);
    }
    return $correo;
}

function login_clave($tipo, $valor)
{
    return 'afm:login:' . $tipo . ':' . hash('sha256', $tipo . '|' . $valor);
}

function login_claves($correo)
{
    return [
        'cuenta' => login_clave('cuenta', login_normalizar_correo($correo)),
        'ip'     => login_clave('ip', ip_cliente()),
    ];
}

function login_max_cuenta()
{
    return max(1, (int)cfg('login.max_cuenta', 5));
}

function login_max_ip()
{
    return max(1, (int)cfg('login.max_ip', 5));
}

function login_ventana()
{
    return max(1, (int)cfg('login.ventana_seg', 900));
}

function login_bloqueo_seg()
{
    return max(1, (int)cfg('login.bloqueo_seg', 900));
}

// ---------- APCu ----------

function login_apcu_restante($clave)
{
    $ok = false;
    $expira = apcu_fetch($clave . ':lock', $ok);
    if (!$ok || !is_numeric($expira)) {
        return 0;
    }

    $restante = (int)$expira - time();
    return $restante > 0 ? $restante : 0;
}

function login_apcu_incrementar($clave, $max, $ventana, $bloqueo)
{
    $n = apcu_inc($clave, 1, $ok, $ventana);
    if ($n === false || !$ok) {
        return false;
    }

    if ($n >= $max) {
        $guardado = apcu_store($clave . ':lock', time() + $bloqueo, $bloqueo);
        if ($guardado) {
            apcu_delete($clave);
        }
        return $guardado;
    }
    return false;
}

function login_apcu_limpiar($clave)
{
    apcu_delete($clave);
    apcu_delete($clave . ':lock');
}

// ---------- SQLite ----------

function login_db_preparar()
{
    static $listo = false;
    if ($listo) {
        return;
    }

    db()->exec(
        'CREATE TABLE IF NOT EXISTS login_bloqueos (
            clave  TEXT PRIMARY KEY,
            expira INTEGER NOT NULL
        )'
    );
    db()->exec(
        'CREATE INDEX IF NOT EXISTS idx_login_bloqueos_expira
            ON login_bloqueos (expira)'
    );
    $listo = true;
}

function login_db_restante($clave)
{
    login_db_preparar();
    $st = db()->prepare('SELECT expira FROM login_bloqueos WHERE clave = ?');
    $st->execute([$clave]);
    $expira = $st->fetchColumn();
    if ($expira === false) {
        return 0;
    }

    $restante = (int)$expira - time();
    return $restante > 0 ? $restante : 0;
}

function login_db_incrementar($clave, $max, $ventana, $bloqueo)
{
    $pdo = db();
    login_db_preparar();
    $ahora = time();

    $pdo->prepare('INSERT INTO login_intentos (ip, hora) VALUES (?, ?)')
        ->execute([$clave, $ahora]);

    $st = $pdo->prepare('SELECT COUNT(*) FROM login_intentos WHERE ip = ? AND hora > ?');
    $st->execute([$clave, $ahora - $ventana]);
    $intentos = (int)$st->fetchColumn();

    if ($intentos >= $max) {
        $pdo->prepare('INSERT OR REPLACE INTO login_bloqueos (clave, expira) VALUES (?, ?)')
            ->execute([$clave, $ahora + $bloqueo]);
        $pdo->prepare('DELETE FROM login_intentos WHERE ip = ?')->execute([$clave]);
        return true;
    }
    return false;
}

function login_db_limpiar_vencidos($ventana)
{
    static $hecho = false;
    if ($hecho) {
        return;
    }
    $hecho = true;

    login_db_preparar();
    db()->prepare('DELETE FROM login_intentos WHERE hora < ?')->execute([time() - $ventana]);
    db()->prepare('DELETE FROM login_bloqueos WHERE expira < ?')->execute([time()]);
}

function login_db_limpiar($clave)
{
    login_db_preparar();
    db()->prepare('DELETE FROM login_intentos WHERE ip = ?')->execute([$clave]);
    db()->prepare('DELETE FROM login_bloqueos WHERE clave = ?')->execute([$clave]);
}

// ---------- API pública ----------

function login_bloqueado($correo)
{
    foreach (login_claves($correo) as $clave) {
        $restante = (login_driver() === 'apcu')
            ? login_apcu_restante($clave)
            : login_db_restante($clave);

        if ($restante > 0) {
            return true;
        }
    }
    return false;
}

function login_bloqueo_restante($correo)
{
    $max = 0;
    foreach (login_claves($correo) as $clave) {
        $restante = (login_driver() === 'apcu')
            ? login_apcu_restante($clave)
            : login_db_restante($clave);

        if ($restante > $max) {
            $max = $restante;
        }
    }
    return $max;
}

function login_registrar_fallo($correo)
{
    $claves = login_claves($correo);
    $maxCuenta = login_max_cuenta();
    $maxIp = login_max_ip();
    $ventana = login_ventana();
    $bloqueo = login_bloqueo_seg();

    if (login_driver() === 'apcu') {
        $cuenta = login_apcu_incrementar($claves['cuenta'], $maxCuenta, $ventana, $bloqueo);
        $ip = login_apcu_incrementar($claves['ip'], $maxIp, $ventana, $bloqueo);
        return $cuenta || $ip;
    }

    login_db_limpiar_vencidos($ventana);
    $cuenta = login_db_incrementar($claves['cuenta'], $maxCuenta, $ventana, $bloqueo);
    $ip = login_db_incrementar($claves['ip'], $maxIp, $ventana, $bloqueo);
    return $cuenta || $ip;
}

function login_limpiar_cuenta($correo)
{
    $clave = login_clave('cuenta', login_normalizar_correo($correo));
    if (login_driver() === 'apcu') {
        login_apcu_limpiar($clave);
        return;
    }
    login_db_limpiar($clave);
}
