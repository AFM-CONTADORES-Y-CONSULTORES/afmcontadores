<?php
$novedades = articulos_listar_publicados(db(), 50);
$adminAutenticado = function_exists('usuario_actual')
    && (session_status() === PHP_SESSION_ACTIVE || isset($_COOKIE['afm_sess']))
    && usuario_actual() !== null;
?>
<section id="novedades" class="art-novedades" aria-labelledby="novedades-titulo">
    <div class="contenedor">
        <div class="art-novedades-encabezado">
            <div class="art-novedades-titulos">
                <h2 id="novedades-titulo">Novedades</h2>
                <p class="art-novedades-subtitulo">Artículos, normativas vigentes y guías prácticas publicadas por
                    nuestros expertos contables.</p>
            </div>
            <?php if ($adminAutenticado): ?>
            <a class="art-gestionar-link" href="/admin/articulos/">
                <span>Gestionar artículos</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9"></path>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"></path>
                </svg>
            </a>
            <?php endif; ?>
        </div>
        <?php if ($novedades): ?>
        <div class="art-tarjetas" tabindex="0" role="region" aria-label="Artículos publicados; desplaza para ver más">
            <?php foreach ($novedades as $articulo): ?>
            <?php require APP_PATH . '/vistas/articulos/tarjeta.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php else: ?><p class="art-vacio">Pronto compartiremos nuevas publicaciones.</p><?php endif; ?>
    </div>
</section>