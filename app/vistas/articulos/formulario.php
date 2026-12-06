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
                data-max="<?= ARTICULOS_TITULO_MAX ?>"><?= mb_strlen($valores['titulo'], 'UTF-8') ?> / <?= ARTICULOS_TITULO_MAX ?> caracteres</span>
            <span id="titulo-error"
                class="art-error"><?= h(isset($errores['titulo']) ? $errores['titulo'] : '') ?></span>
        </div>
        <div class="art-campo">
            <label for="resumen">Resumen (opcional)</label>
            <textarea id="resumen" name="resumen" rows="3" maxlength="<?= ARTICULOS_RESUMEN_MAX ?>"
                aria-describedby="resumen-ayuda resumen-error"
                <?= isset($errores['resumen']) ? 'aria-invalid="true"' : '' ?>><?= h($valores['resumen']) ?></textarea>
            <span id="resumen-ayuda" class="art-ayuda" data-contador="resumen"
                data-max="<?= ARTICULOS_RESUMEN_MAX ?>"><?= mb_strlen($valores['resumen'], 'UTF-8') ?> / <?= ARTICULOS_RESUMEN_MAX ?> caracteres</span>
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
                    <button type="button" data-insertar-tabla aria-label="Insertar tabla" title="Insertar tabla">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                            <line x1="3" y1="9" x2="21" y2="9"></line>
                            <line x1="3" y1="15" x2="21" y2="15"></line>
                            <line x1="9" y1="3" x2="9" y2="21"></line>
                            <line x1="15" y1="3" x2="15" y2="21"></line>
                        </svg>
                    </button>
                </div>
                <div class="art-tabla-controles" data-tabla-controles hidden aria-label="Acciones de tabla">
                    <span>Tabla (fila 1 = encabezado):</span>
                    <button type="button" data-tabla-accion="fila-arriba">+ Fila arriba</button>
                    <button type="button" data-tabla-accion="fila-abajo">+ Fila abajo</button>
                    <button type="button" data-tabla-accion="col-izq">+ Col. izq.</button>
                    <button type="button" data-tabla-accion="col-der">+ Col. der.</button>
                    <button type="button" data-tabla-accion="quitar-fila">Quitar fila</button>
                    <button type="button" data-tabla-accion="quitar-col">Quitar col.</button>
                    <button type="button" class="art-tabla-eliminar" data-tabla-accion="eliminar">Eliminar tabla</button>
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
<dialog class="art-dialogo" data-dialogo-tabla aria-labelledby="dialogo-tabla-titulo">
    <form>
        <h2 id="dialogo-tabla-titulo">Insertar tabla</h2>
        <p class="art-ayuda">La primera fila se mostrará como encabezado de la tabla.</p>
        <div class="art-dialogo-grid">
            <div>
                <label for="tabla-filas">Filas (2–20)</label>
                <input id="tabla-filas" type="number" min="2" max="20" value="3" required>
            </div>
            <div>
                <label for="tabla-columnas">Columnas (1–10)</label>
                <input id="tabla-columnas" type="number" min="1" max="10" value="3" required>
            </div>
        </div>
        <p class="art-error" role="alert"></p>
        <div class="art-dialogo-acciones">
            <button class="art-boton art-boton-suave" type="button" data-cancelar-tabla>Cancelar</button>
            <button class="art-boton">Insertar tabla</button>
        </div>
    </form>
</dialog>