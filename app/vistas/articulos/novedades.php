<?php $novedades = articulos_listar_publicados(db(), 50); ?>
<section id="novedades" class="art-novedades" aria-labelledby="novedades-titulo">
    <h2 id="novedades-titulo">Novedades</h2>
    <?php if ($novedades): ?>
    <div class="art-tarjetas" tabindex="0" role="region" aria-label="Artículos publicados; desplaza para ver más">
        <?php foreach ($novedades as $articulo): ?>
        <?php require APP_PATH . '/vistas/articulos/tarjeta.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php else: ?><p class="art-vacio">Pronto compartiremos nuevas publicaciones.</p><?php endif; ?>
</section>
