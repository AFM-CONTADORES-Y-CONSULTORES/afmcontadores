<?php

function migrar_fecha_publicacion(PDO $pdo)
{
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $columnas = $pdo->query('PRAGMA table_info(articulos)')->fetchAll(PDO::FETCH_ASSOC);
        if (!in_array('publicado_en', array_column($columnas, 'name'), true)) {
            $pdo->exec('ALTER TABLE articulos ADD COLUMN publicado_en TEXT');
        }
        $pdo->exec('UPDATE articulos SET publicado_en = creado_en WHERE publicado = 1 AND publicado_en IS NULL');
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}
