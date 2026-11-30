<section class="art-pagina">
    <a class="art-volver" href="<?= h(articulos_url_gestion($contexto)) ?>"><?= articulos_icono('volver') ?> Volver a
        gestión</a>
    <h1><?= h($tituloPagina) ?></h1>
    <form class="art-formulario" method="post" enctype="multipart/form-data" novalidate data-articulo-formulario>
        <?= csrf_campo() ?>
        <?php if ($errores): ?>
        <div class="art-errores" role="alert" tabindex="-1" data-errores>
            <p>No se guardaron los cambios. Revisa lo siguiente:</p>
            <ul><?php foreach ($errores as $campo => $error): ?><li><?php if ($campo !== 'general'): ?><a
                        href="#<?= h($campo) ?>"><?= h($error) ?></a><?php else: ?><?= h($error) ?><?php endif; ?></li>
                <?php endforeach; ?></ul>
            <?php if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE): ?><p>Vuelve a
                seleccionar la imagen antes de enviar.</p><?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="art-campo">
            <label class="art-etiqueta-titulo" for="titulo">Título del artículo <span
                    aria-hidden="true">*</span></label>
            <input id="titulo" name="titulo" maxlength="<?= ARTICULOS_TITULO_MAX ?>" required
                value="<?= h($valores['titulo']) ?>" aria-describedby="titulo-ayuda titulo-error"
                <?= isset($errores['titulo']) ? 'aria-invalid="true"' : '' ?>>
            <span id="titulo-ayuda" class="art-ayuda" data-contador="titulo"
                data-max="<?= ARTICULOS_TITULO_MAX ?>"><?= mb_strlen($valores['titulo'], 'UTF-8') ?> / <?= ARTICULOS_TITULO_MAX ?> caracteres (máximo 2 renglones en la tarjeta)</span>
            <span id="titulo-error"
                class="art-error"><?= h(isset($errores['titulo']) ? $errores['titulo'] : '') ?></span>
        </div>
        <div class="art-campo">
            <label for="resumen">Resumen (opcional)</label>
            <textarea id="resumen" name="resumen" rows="3" maxlength="<?= ARTICULOS_RESUMEN_MAX ?>"
                aria-describedby="resumen-ayuda resumen-error"
                <?= isset($errores['resumen']) ? 'aria-invalid="true"' : '' ?>><?= h($valores['resumen']) ?></textarea>
            <span id="resumen-ayuda" class="art-ayuda" data-contador="resumen"
                data-max="<?= ARTICULOS_RESUMEN_MAX ?>"><?= mb_strlen($valores['resumen'], 'UTF-8') ?> / <?= ARTICULOS_RESUMEN_MAX ?> caracteres (máximo 3 renglones en la tarjeta)</span>
            <span id="resumen-error"
                class="art-error"><?= h(isset($errores['resumen']) ? $errores['resumen'] : '') ?></span>
        </div>
        <div class="art-campo">
            <label for="imagen">Imagen destacada <span class="art-ayuda">(obligatoria al publicar)</span></label>
            <div class="art-imagen-campo">
                <img data-imagen-previa src="<?= h($valores['imagen'] && !$quitarImagen ? $valores['imagen'] : '') ?>"
                    alt="Vista previa de la imagen destacada"
                    <?= !$valores['imagen'] || $quitarImagen ? 'hidden' : '' ?>>
                <div>
                    <p class="art-ayuda">JPG, PNG o WebP. Máximo 3.5 MB y 2560 × 2560 px. Recomendado: 1200 × 630 px.
                    </p>
                    <label class="art-boton art-boton-suave art-subir" for="imagen"><?= articulos_icono('subir') ?>
                        Subir imagen</label>
                    <span class="art-ayuda" data-nombre-imagen></span>
                    <input class="art-solo-lector" type="file" id="imagen" name="imagen"
                        accept="image/jpeg,image/png,image/webp" aria-describedby="imagen-error"
                        <?= isset($errores['imagen']) ? 'aria-invalid="true"' : '' ?>>
                    <button class="art-quitar-imagen" type="button" data-quitar-imagen>Eliminar</button>
                    <input type="hidden" name="quitar_imagen" value="<?= $quitarImagen ? '1' : '0' ?>">
                </div>
            </div>
            <span id="imagen-error"
                class="art-error"><?= h(isset($errores['imagen']) ? $errores['imagen'] : '') ?></span>
        </div>
        <div class="art-campo art-editor">
            <label for="contenido_md">Contenido del artículo <span aria-hidden="true">*</span></label>
            <textarea id="contenido_md" name="contenido_md" rows="14" maxlength="100000" data-contenido-md
                aria-describedby="contenido_md-error"
                <?= isset($errores['contenido_md']) ? 'aria-invalid="true"' : '' ?>><?= h($valores['contenido_md']) ?></textarea>
            <div data-editor-grupo hidden>
                <div id="art-editor-barra" aria-label="Formato del contenido">
                    <button class="ql-bold" type="button"
                        aria-label="Negrita"><?= articulos_icono('negrita') ?></button>
                    <button class="ql-italic" type="button"
                        aria-label="Cursiva"><?= articulos_icono('cursiva') ?></button>
                    <button class="ql-header" value="2" type="button" aria-label="Encabezado nivel 2">H2</button>
                    <button class="ql-list" value="bullet" type="button"
                        aria-label="Lista"><?= articulos_icono('lista') ?></button>
                    <button class="ql-blockquote" type="button"
                        aria-label="Cita"><?= articulos_icono('cita') ?></button>
                    <button class="ql-link" type="button" aria-label="Enlace"><?= articulos_icono('enlace') ?></button>
                    <button type="button" data-insertar-imagen
                        aria-label="Insertar imagen mediante URL"><?= articulos_icono('subir') ?></button>
                </div>
                <div data-editor></div>
            </div>
            <template data-contenido-inicial><?= $contenidoInicial ?></template>
            <span id="contenido_md-error"
                class="art-error"><?= h(isset($errores['contenido_md']) ? $errores['contenido_md'] : '') ?></span>
        </div>
        <div class="art-formulario-acciones">
            <a class="art-descartar"
                href="<?= h(articulos_url_gestion($contexto)) ?>"><?= articulos_icono('descartar') ?>
                Descartar<?= !$editando ? ' borrador' : '' ?></a>
            <div>
                <?php if (!(int)$valores['publicado']): ?>
                <button class="art-boton art-boton-borrador" name="accion"
                    value="borrador"><?= articulos_icono('borrador') ?> Guardar borrador</button>
                <button class="art-boton" name="accion" value="publicar"><?= articulos_icono('publicar') ?> Publicar
                    artículo</button>
                <?php else: ?>
                <button class="art-boton" name="accion" value="guardar">Guardar cambios</button>
                <?php endif; ?>
            </div>
        </div>
    </form>
</section>
<dialog class="art-dialogo" data-imagen-interior aria-labelledby="imagen-interior-titulo">
    <form>
        <h2 id="imagen-interior-titulo">Insertar imagen</h2>
        <label for="imagen-url">URL de la imagen</label>
        <input id="imagen-url" required placeholder="https://…">
        <p class="art-error" role="alert"></p>
        <div class="art-dialogo-acciones"><button class="art-boton art-boton-suave" type="button"
                data-cancelar-imagen>Cancelar</button><button class="art-boton">Insertar</button></div>
    </form>
</dialog>