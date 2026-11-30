<section class="art-pagina">
    <a class="art-volver" href="/admin/"><?= articulos_icono('volver') ?> Volver al panel</a>
    <div class="art-encabezado">
        <h1>Gestión de artículos</h1>
        <a class="art-boton"
            href="/admin/articulos/crear.php?<?= h(http_build_query($contexto)) ?>"><?= articulos_icono('crear') ?>
            Crear artículo</a>
    </div>
    <?php if ($mensaje !== ''): ?><p class="art-aviso" role="status"><?= h($mensaje) ?></p><?php endif; ?>
    <div class="art-filtros">
        <nav class="art-pestanas" aria-label="Estado de los artículos">
            <?php foreach ($contadores as $estado => $cantidad): ?>
            <a href="<?= h(articulos_url_gestion(array_merge($contexto, ['estado' => $estado, 'pagina' => 1]))) ?>"
                <?= $contexto['estado'] === $estado ? 'aria-current="page"' : '' ?>>
                <?= $estado === 'publicados' ? 'Publicados' : 'Borradores' ?><span><?= $cantidad ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <form class="art-busqueda" method="get">
            <input type="hidden" name="estado" value="<?= h($contexto['estado']) ?>">
            <label class="art-solo-lector" for="buscar">Buscar artículo</label>
            <div class="art-buscar-campo">
                <?= articulos_icono('buscar') ?>
                <input id="buscar" name="q" type="search" placeholder="Buscar artículo" maxlength="180"
                    value="<?= h($contexto['q']) ?>">
            </div>
            <label class="art-solo-lector" for="orden">Ordenar artículos</label>
            <select id="orden" name="orden">
                <?php foreach (['recientes' => 'Más recientes', 'antiguos' => 'Más antiguos', 'titulo' => 'Título A–Z'] as $valor => $etiqueta): ?>
                <option value="<?= $valor ?>" <?= $contexto['orden'] === $valor ? 'selected' : '' ?>><?= $etiqueta ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button class="art-boton art-boton-suave" type="submit">Buscar</button>
        </form>
    </div>
    <div class="art-tabla-contenedor">
        <div class="art-tabla-scroll">
            <table class="art-tabla">
                <caption class="art-solo-lector">Artículos <?= h($contexto['estado']) ?></caption>
                <thead>
                    <tr>
                        <th scope="col">Artículo / contenido</th>
                        <th scope="col">Autor</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resultado['articulos'] as $articulo): ?>
                    <tr>
                        <td><strong><?= h($articulo['titulo']) ?></strong><?php if ($articulo['resumen'] !== ''): ?><p>
                                <?= h($articulo['resumen']) ?></p><?php endif; ?></td>
                        <td><?= h($articulo['autor']) ?></td>
                        <td><span>Modificado</span><br><time
                                datetime="<?= h(str_replace(' ', 'T', $articulo['actualizado_en']) . 'Z') ?>"><?= h(fecha_es($articulo['actualizado_en'])) ?></time>
                        </td>
                        <td>
                            <div class="art-acciones-fila">
                                <a class="art-accion"
                                    href="/admin/articulos/editar.php?<?= h(http_build_query(array_merge($contexto, ['id' => $articulo['articulo_id']]))) ?>"
                                    aria-label="Editar <?= h($articulo['titulo']) ?>"><?= articulos_icono('editar') ?></a>
                                <a class="art-accion"
                                    href="/admin/articulos/vista-previa.php?<?= h(http_build_query(array_merge($contexto, ['id' => $articulo['articulo_id']]))) ?>"
                                    aria-label="Vista previa de <?= h($articulo['titulo']) ?>"><?= articulos_icono('ver') ?></a>
                                <button class="art-accion" type="button"
                                    data-eliminar-id="<?= $articulo['articulo_id'] ?>"
                                    data-eliminar-titulo="<?= h($articulo['titulo']) ?>"
                                    aria-label="Eliminar <?= h($articulo['titulo']) ?>"><?= articulos_icono('eliminar') ?></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$resultado['articulos']): ?><tr>
                        <td colspan="4" class="art-vacio">
                            <?= $contexto['q'] !== '' ? 'No hay artículos que coincidan con tu búsqueda.' : 'Todavía no hay artículos en esta sección.' ?>
                        </td>
                    </tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="art-paginacion">
            <p>Mostrando <strong><?= $resultado['total'] ? ($resultado['pagina'] - 1) * 10 + 1 : 0 ?></strong> a
                <strong><?= min($resultado['pagina'] * 10, $resultado['total']) ?></strong> de
                <strong><?= $resultado['total'] ?></strong> artículos</p>
            <nav aria-label="Paginación">
                <?php if ($resultado['pagina'] > 1): ?><a aria-label="Página anterior"
                    href="<?= h(articulos_url_gestion(array_merge($contexto, ['pagina' => $resultado['pagina'] - 1]))) ?>"><?= articulos_icono('anterior') ?></a><?php endif; ?>
                <?php for ($pagina = max(1, $resultado['pagina'] - 2); $pagina <= min($resultado['paginas'], $resultado['pagina'] + 2); $pagina++): ?>
                <a href="<?= h(articulos_url_gestion(array_merge($contexto, ['pagina' => $pagina]))) ?>"
                    <?= $pagina === $resultado['pagina'] ? 'aria-current="page"' : '' ?>><?= $pagina ?></a>
                <?php endfor; ?>
                <?php if ($resultado['pagina'] < $resultado['paginas']): ?><a aria-label="Página siguiente"
                    href="<?= h(articulos_url_gestion(array_merge($contexto, ['pagina' => $resultado['pagina'] + 1]))) ?>"><?= articulos_icono('siguiente') ?></a><?php endif; ?>
            </nav>
        </div>
    </div>
</section>
<dialog class="art-dialogo" data-confirmar-eliminacion aria-labelledby="eliminar-titulo"
    aria-describedby="eliminar-descripcion">
    <form method="post" action="/admin/articulos/eliminar.php">
        <?= csrf_campo() ?>
        <?php foreach ($contexto as $campo => $valor): ?><input type="hidden" name="<?= h($campo) ?>"
            value="<?= h($valor) ?>"><?php endforeach; ?>
        <input type="hidden" name="id" value="">
        <h2 id="eliminar-titulo">Eliminar artículo</h2>
        <p id="eliminar-descripcion">¿Quieres eliminar «<strong data-titulo-eliminacion></strong>»? Esta acción es
            permanente.</p>
        <div class="art-dialogo-acciones">
            <button class="art-boton art-boton-suave" type="button" data-cancelar-eliminacion
                autofocus>Cancelar</button>
            <button class="art-boton art-boton-peligro" type="submit">Eliminar</button>
        </div>
    </form>
</dialog>