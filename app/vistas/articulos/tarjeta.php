<?php $resumenTarjeta = articulos_resumen_visible($articulo); ?>
<article class="art-tarjeta">
    <?php if ($articulo['imagen']): ?><img class="art-tarjeta-imagen" src="<?= h($articulo['imagen']) ?>"
        alt="<?= h($articulo['titulo']) ?>" loading="lazy"><?php endif; ?>
    <div class="art-tarjeta-cuerpo">
        <div class="art-tarjeta-metadatos"><span><?= articulos_icono('calendario-tarjeta') ?>
                <?= h(fecha_es($articulo['publicado_en'])) ?></span><span
                aria-hidden="true">·</span><span><?= h($articulo['autor']) ?></span></div>
        <h3><?= h($articulo['titulo']) ?></h3>
        <?php if ($resumenTarjeta !== ''): ?><p><?= h($resumenTarjeta) ?></p><?php endif; ?>
    </div>
    <a class="art-leer" href="/articulo.php?slug=<?= rawurlencode($articulo['slug']) ?>">Leer artículo
        <?= articulos_icono('leer') ?></a>
</article>