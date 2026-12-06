<article class="art-detalle art-pagina">
    <?php if (!empty($vistaPrevia)): ?>
    <a class="art-volver" href="<?= h(articulos_url_gestion($contexto)) ?>"><?= articulos_icono('volver') ?> Volver a
        gestión</a>
    <p class="art-aviso">Vista
        previa<?= !(int)$articulo['publicado'] ? ' de borrador: este artículo todavía no es público' : '' ?>. <a
            href="/admin/articulos/editar.php?<?= h(http_build_query(array_merge($contexto, ['id' => $articulo['articulo_id']]))) ?>">Editar
            artículo</a></p>
    <?php else: ?>
    <a class="art-volver" href="/"><?= articulos_icono('volver') ?> Página principal</a>
    <?php endif; ?>
    <h1><?= h($articulo['titulo']) ?></h1>
    <?php $fechaDetalle = !empty($articulo['publicado_en']) ? $articulo['publicado_en'] : (!empty($articulo['creado_en']) ? $articulo['creado_en'] : ''); ?>
    <div class="art-metadatos">
        <?php if ((int)$articulo['publicado'] === 1 && $fechaDetalle !== ''): ?><span><?= articulos_icono('calendario') ?><time
                datetime="<?= h(str_replace(' ', 'T', $fechaDetalle) . 'Z') ?>"><?= h(fecha_es($fechaDetalle)) ?></time></span><?php else: ?><span>Borrador
            sin publicar</span><?php endif; ?>
        <span><?= articulos_icono('autor') ?><?= h($articulo['autor']) ?></span>
        <span><?= articulos_icono('reloj') ?><?= (int)$articulo['minutos_lectura'] ?>
            <?= (int)$articulo['minutos_lectura'] === 1 ? 'minuto' : 'minutos' ?> de lectura</span>
    </div>
    <div class="art-detalle-columnas">
        <div class="art-contenido">
            <?= ($articulo['contenido_html'] !== '' || $articulo['contenido_md'] === '')
                ? $articulo['contenido_html']
                : articulos_renderizar($articulo['contenido_md']) ?>
        </div>
        <?php if ($relacionadas): ?>
        <aside class="art-relacionadas" aria-labelledby="relacionadas-titulo">
            <h2 id="relacionadas-titulo">Publicaciones relacionadas</h2>
            <?php foreach ($relacionadas as $relacionada): ?>
            <a href="<?= !empty($vistaPrevia)
                ? h('/admin/articulos/vista-previa.php?' . http_build_query(array_merge($contexto, ['id' => $relacionada['articulo_id']])))
                : '/articulo.php?slug=' . rawurlencode($relacionada['slug']) ?>">
                <?php $fechaRelacionada = !empty($relacionada['publicado_en']) ? $relacionada['publicado_en'] : (!empty($relacionada['creado_en']) ? $relacionada['creado_en'] : ''); ?>
                <span
                    class="art-fecha-relacionada"><?= articulos_icono('calendario-relacionada') ?><?= h(fecha_es($fechaRelacionada)) ?></span>
                <h3><?= h($relacionada['titulo']) ?></h3>
                <span><?= (int)$relacionada['minutos_lectura'] ?> min de lectura</span>
            </a>
            <?php endforeach; ?>
        </aside>
        <?php endif; ?>
    </div>
</article>