<?php
// SOLO PARA LOCAL. Crea la base y el usuario administrador.
if (PHP_SAPI !== 'cli') {
    exit('Solo CLI');
}
if ($argc < 4) {
    fwrite(STDERR, "Uso: php tools/instalar-cli.php NOMBRE CORREO 'CONTRASEÑA'\n");
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

list(, $nombre, $c, $p) = $argv;
$nombre = trim($nombre);
if ($nombre === '' || strlen($nombre) > 100) {
    fwrite(STDERR, "Nombre inválido (1-100 caracteres)\n");
    exit(1);
}
if (!filter_var($c, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Correo inválido\n");
    exit(1);
}
if (strlen($p) < 12) {
    fwrite(STDERR, "La contraseña debe tener al menos 12 caracteres\n");
    exit(1);
}

$dir = dirname(cfg('db_path'));
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$pdo = db();
$pdo->exec(file_get_contents(APP_PATH . '/schema.sql'));
if ((int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) {
    echo "Ya existe un usuario. No se hizo nada.\n";
    exit(0);
}
$pdo->prepare('INSERT INTO usuarios (nombre, correo, password_hash) VALUES (?, ?, ?)')
    ->execute([$nombre, $c, password_hash($p, PASSWORD_DEFAULT)]);
@chmod(cfg('db_path'), 0666);
echo "Listo. Usuario '$nombre' creado en " . cfg('db_path') . "\n";
