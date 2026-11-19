<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_PATH . '/migraciones/articulos-publicado-en.php';

$ruta = cfg('db_path');
if (!is_file($ruta)) {
    fwrite(STDERR, "No existe la base de datos. Ejecuta el instalador primero.\n");
    exit(1);
}
// VACUUM INTO no está disponible en SQLite 3.7.17; la copia exige detener escrituras.
$respaldo = $ruta . '.antes-articulos-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
$pdo = db();
$pdo->exec('BEGIN IMMEDIATE');
try {
    if (!copy($ruta, $respaldo)) {
        throw new RuntimeException('No se pudo respaldar la base.');
    }
    chmod($respaldo, 0600);
} finally {
    $pdo->exec('ROLLBACK');
}
migrar_fecha_publicacion($pdo);
echo "Migración aplicada. Respaldo: " . $respaldo . "\n";
