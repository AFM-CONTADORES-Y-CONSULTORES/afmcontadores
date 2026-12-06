<?php

/**
 * Este módulo recibe PDO explícitamente para poder probarlo sin config.php ni datos reales.
 * Las escrituras reciben datos ya validados y HTML generado por el servicio.
 */
function articulos_columnas($conContenido = false)
{
    $columnas = 'a.articulo_id, a.usuario_id, a.titulo, a.slug, a.resumen, '
        . 'a.minutos_lectura, a.imagen, a.publicado, a.publicado_en, a.creado_en, a.actualizado_en, '
        . "COALESCE(u.nombre, 'AFM Contadores y Consultores') AS autor";
    return $columnas . ($conContenido ? ', a.contenido_md, a.contenido_html' : '');
}

function articulos_filtros($publicado, $busqueda = '')
{
    if ($publicado !== null && $publicado !== 0 && $publicado !== 1) {
        throw new InvalidArgumentException('Estado de publicación no válido.');
    }
    $condiciones = [];
    $parametros = [];
    if ($publicado !== null) {
        $condiciones[] = 'a.publicado = :publicado';
        $parametros['publicado'] = $publicado;
    }
    if ($busqueda !== '') {
        $condiciones[] = "(a.titulo LIKE :titulo ESCAPE '!' OR a.resumen LIKE :resumen ESCAPE '!')";
        $literal = '%' . strtr($busqueda, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $parametros['titulo'] = $literal;
        $parametros['resumen'] = $literal;
    }
    return [
        'sql' => $condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '',
        'parametros' => $parametros,
    ];
}

function articulos_contar(PDO $pdo, $publicado = null, $busqueda = '')
{
    $filtro = articulos_filtros($publicado, $busqueda);
    $st = $pdo->prepare('SELECT COUNT(*) FROM articulos a' . $filtro['sql']);
    $st->execute($filtro['parametros']);
    return (int)$st->fetchColumn();
}

/** Normaliza páginas fuera de rango, incluso después de eliminar la última fila. */
function articulos_listar_gestion(PDO $pdo, $publicado = null, $busqueda = '', $pagina = 1, $porPagina = 10, $orden = 'recientes')
{
    $ordenes = [
        'recientes' => 'COALESCE(a.publicado_en, a.creado_en) DESC, a.articulo_id DESC',
        'antiguos' => 'COALESCE(a.publicado_en, a.creado_en) ASC, a.articulo_id ASC',
        'titulo' => 'a.titulo COLLATE NOCASE ASC, a.articulo_id ASC',
    ];
    $ordenSql = isset($ordenes[$orden]) ? $ordenes[$orden] : $ordenes['recientes'];
    $porPagina = max(1, min(50, (int)$porPagina));
    $total = articulos_contar($pdo, $publicado, $busqueda);
    $paginas = max(1, (int)ceil($total / $porPagina));
    $pagina = max(1, min($paginas, (int)$pagina));
    $filtro = articulos_filtros($publicado, $busqueda);
    $sql = 'SELECT ' . articulos_columnas() . ' FROM articulos a '
        . 'LEFT JOIN usuarios u ON u.usuario_id = a.usuario_id' . $filtro['sql']
        . ' ORDER BY ' . $ordenSql . ' LIMIT :limite OFFSET :offset';
    $st = $pdo->prepare($sql);
    foreach ($filtro['parametros'] as $nombre => $valor) {
        $st->bindValue(':' . $nombre, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $st->bindValue(':limite', $porPagina, PDO::PARAM_INT);
    $st->bindValue(':offset', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
    $st->execute();

    return [
        'articulos' => $st->fetchAll(PDO::FETCH_ASSOC),
        'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas, 'por_pagina' => $porPagina,
    ];
}

/** Para Novedades y relacionadas: el estado publicado no es controlable por el visitante. */
function articulos_listar_publicados(PDO $pdo, $limite = 4, $excluirId = 0)
{
    $st = $pdo->prepare('SELECT ' . articulos_columnas()
        . ", CASE WHEN a.resumen = '' THEN a.contenido_html ELSE '' END AS contenido_html"
        . ", CASE WHEN a.resumen = '' AND a.contenido_html = '' THEN a.contenido_md ELSE '' END AS contenido_md"
        . ' FROM articulos a '
        . 'LEFT JOIN usuarios u ON u.usuario_id = a.usuario_id '
        . 'WHERE a.publicado = 1 AND a.articulo_id <> :excluir '
        . 'ORDER BY COALESCE(a.publicado_en, a.creado_en) DESC, a.articulo_id DESC LIMIT :limite');
    $st->bindValue(':excluir', (int)$excluirId, PDO::PARAM_INT);
    $st->bindValue(':limite', max(1, min(50, (int)$limite)), PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function articulos_obtener_por_id(PDO $pdo, $id)
{
    $st = $pdo->prepare('SELECT ' . articulos_columnas(true) . ' FROM articulos a '
        . 'LEFT JOIN usuarios u ON u.usuario_id = a.usuario_id WHERE a.articulo_id = :id');
    $st->execute(['id' => (int)$id]);
    $articulo = $st->fetch(PDO::FETCH_ASSOC);
    return $articulo ?: null;
}

function articulos_obtener_publicado(PDO $pdo, $slug)
{
    $st = $pdo->prepare('SELECT ' . articulos_columnas(true) . ' FROM articulos a '
        . 'LEFT JOIN usuarios u ON u.usuario_id = a.usuario_id WHERE a.slug = :slug AND a.publicado = 1');
    $st->execute(['slug' => $slug]);
    $articulo = $st->fetch(PDO::FETCH_ASSOC);
    return $articulo ?: null;
}

/** La restricción UNIQUE resuelve también colisiones entre dos peticiones simultáneas. */
function articulos_insertar(PDO $pdo, array $datos)
{
    $base = articulos_slug_base($datos['titulo']);
    $esPublicado = !empty($datos['publicado']) ? 1 : 0;
    $sql = 'INSERT INTO articulos '
        . '(usuario_id, titulo, slug, resumen, minutos_lectura, contenido_md, contenido_html, imagen, publicado, publicado_en) '
        . 'VALUES (:usuario_id, :titulo, :slug, :resumen, :minutos_lectura, :contenido_md, :contenido_html, :imagen, :publicado, '
        . ($esPublicado === 1 ? 'CURRENT_TIMESTAMP' : 'NULL') . ')';
    $parametros = [];
    foreach (['usuario_id', 'titulo', 'resumen', 'minutos_lectura', 'contenido_md', 'contenido_html', 'imagen'] as $campo) {
        $parametros[$campo] = $datos[$campo];
    }
    $parametros['publicado'] = $esPublicado;
    $slug = $base;
    for ($intento = 0; $intento < 5; $intento++) {
        $parametros['slug'] = $slug;
        try {
            // PDO SQLite puede invalidar la sentencia después de una restricción fallida.
            $st = $pdo->prepare($sql);
            $st->execute($parametros);
            return (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            // No ocultar errores de FK, almacenamiento u otras restricciones.
            if ((string)$e->getCode() !== '23000') {
                throw $e;
            }
            $existe = $pdo->prepare('SELECT articulo_id FROM articulos WHERE slug = ?');
            $existe->execute([$slug]);
            if (!$existe->fetchColumn() || $intento === 4) {
                throw $e;
            }
            $slug = $base . '-' . bin2hex(random_bytes(4));
        }
    }
}

/** Edición conserva autor, URL, fecha de creación y estado de publicación. */
function articulos_actualizar(PDO $pdo, $id, array $datos)
{
    $st = $pdo->prepare('UPDATE articulos SET titulo = :titulo, resumen = :resumen, '
        . 'minutos_lectura = :minutos_lectura, contenido_md = :contenido_md, '
        . 'contenido_html = :contenido_html, imagen = :imagen WHERE articulo_id = :id');
    $parametros = ['id' => (int)$id];
    foreach (['titulo', 'resumen', 'minutos_lectura', 'contenido_md', 'contenido_html', 'imagen'] as $campo) {
        $parametros[$campo] = $datos[$campo];
    }
    $st->execute($parametros);
    return $st->rowCount() > 0;
}

function articulos_eliminar(PDO $pdo, $id)
{
    $st = $pdo->prepare('DELETE FROM articulos WHERE articulo_id = :id');
    $st->execute(['id' => (int)$id]);
    return $st->rowCount() > 0;
}

/** Solo la primera publicación fija la fecha; guardar cambios no altera el estado. */
function articulos_publicar(PDO $pdo, $id)
{
    $st = $pdo->prepare('UPDATE articulos SET publicado = 1, publicado_en = CURRENT_TIMESTAMP '
        . 'WHERE articulo_id = :id AND publicado = 0');
    $st->execute(['id' => (int)$id]);
    return $st->rowCount() > 0;
}