<section class="cfg-pagina">
    <a class="cfg-volver" href="/">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 12H5"></path>
            <path d="M12 19l-7-7 7-7"></path>
        </svg>
        <span>Página principal</span>
    </a>

    <h1 class="cfg-titulo">Configuración</h1>

    <?php if ($mensaje !== ''): ?>
    <p class="cfg-aviso" role="status"><?= h($mensaje) ?></p>
    <?php endif; ?>

    <?php if ($errorGeneral !== ''): ?>
    <p class="cfg-alerta-error" role="alert"><?= h($errorGeneral) ?></p>
    <?php endif; ?>

    <div class="cfg-grid">
        <aside class="cfg-card cfg-card-perfil" aria-label="Perfil del administrador">
            <div class="cfg-avatar" aria-hidden="true">
                <?php if (!empty($usuario['foto'])): ?>
                <img class="cfg-avatar-img" src="<?= h($usuario['foto']) ?>" alt="Fotografía de <?= h($usuario['nombre']) ?>">
                <?php else: ?>
                <span><?= h(admin_inicial($usuario['nombre'])) ?></span>
                <?php endif; ?>
            </div>

            <p class="cfg-nombre-perfil"><?= h($usuario['nombre']) ?></p>

            <div class="cfg-foto-acciones">
                <form class="cfg-foto-form" method="post" enctype="multipart/form-data">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="foto">
                    <label class="cfg-btn-foto" for="foto-perfil">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                            <circle cx="12" cy="13" r="4"></circle>
                        </svg>
                        <span data-etiqueta-foto>Cambiar Fotografía</span>
                    </label>
                    <input class="cfg-solo-lector" type="file" id="foto-perfil" name="foto"
                        accept="image/jpeg,image/png,image/webp">
                </form>

                <form method="post" data-borrar-foto-form>
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="quitar_foto">
                    <button class="cfg-btn-borrar-foto" type="submit" aria-label="Eliminar fotografía"
                        title="Eliminar fotografía" <?= empty($usuario['foto']) ? 'disabled' : '' ?>>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                            <path d="M10 11v6"></path>
                            <path d="M14 11v6"></path>
                            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                        </svg>
                    </button>
                </form>
            </div>

            <?php if ($errorFoto !== ''): ?>
            <p class="cfg-error" role="alert"><?= h($errorFoto) ?></p>
            <?php else: ?>
            <p class="cfg-foto-ayuda">JPG, PNG o WebP (máx. 3.5 MB).</p>
            <?php endif; ?>

            <div class="cfg-perfil-enlaces">
                <a class="cfg-enlace-panel" href="/admin/articulos/">Gestión de artículos</a>
                <form class="cfg-logout-form" method="post" action="/admin/logout.php">
                    <?= csrf_campo() ?>
                    <button class="cfg-btn-logout" type="submit">Cerrar sesión</button>
                </form>
            </div>
        </aside>

        <div class="cfg-columna-derecha">
            <section class="cfg-card" aria-labelledby="cfg-info-titulo">
                <h2 id="cfg-info-titulo">Información personal</h2>

                <form method="post" novalidate>
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="perfil">

                    <div class="cfg-campo">
                        <label for="nombre">Nombre Completo <span class="cfg-requerido" aria-hidden="true">*</span></label>
                        <div class="cfg-input-grupo<?= isset($erroresPerfil['nombre']) ? ' es-invalido' : '' ?>">
                            <span class="cfg-input-icono" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </span>
                            <input type="text" id="nombre" name="nombre" maxlength="<?= ADMIN_NOMBRE_MAX ?>" required
                                value="<?= h($valoresPerfil['nombre']) ?>" aria-describedby="nombre-error"
                                <?= isset($erroresPerfil['nombre']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                        <span id="nombre-error" class="cfg-error"><?= h(isset($erroresPerfil['nombre']) ? $erroresPerfil['nombre'] : '') ?></span>
                    </div>

                    <div class="cfg-campo">
                        <label for="correo_contacto">Correo Electrónico</label>
                        <div class="cfg-input-grupo<?= isset($erroresPerfil['correo_contacto']) ? ' es-invalido' : '' ?>">
                            <span class="cfg-input-icono" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                            </span>
                            <input type="email" id="correo_contacto" name="correo_contacto" maxlength="<?= ADMIN_CORREO_MAX ?>"
                                required value="<?= h($valoresPerfil['correo_contacto']) ?>"
                                aria-describedby="correo-ayuda correo-error"
                                <?= isset($erroresPerfil['correo_contacto']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                        <span id="correo-ayuda" class="cfg-ayuda">Se muestra en la página de inicio y el pie de página (no cambia tu correo de inicio de sesión).</span>
                        <span id="correo-error" class="cfg-error"><?= h(isset($erroresPerfil['correo_contacto']) ? $erroresPerfil['correo_contacto'] : '') ?></span>
                    </div>

                    <div class="cfg-campo">
                        <label for="telefono_contacto">Teléfono</label>
                        <div class="cfg-input-grupo<?= isset($erroresPerfil['telefono_contacto']) ? ' es-invalido' : '' ?>">
                            <span class="cfg-input-icono" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                            </span>
                            <input type="tel" id="telefono_contacto" name="telefono_contacto"
                                maxlength="<?= ADMIN_TELEFONO_MAX ?>" required
                                value="<?= h($valoresPerfil['telefono_contacto']) ?>"
                                aria-describedby="telefono-ayuda telefono-error"
                                <?= isset($erroresPerfil['telefono_contacto']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                        <span id="telefono-ayuda" class="cfg-ayuda">Actualiza el número de teléfono y WhatsApp visibles en el sitio.</span>
                        <span id="telefono-error" class="cfg-error"><?= h(isset($erroresPerfil['telefono_contacto']) ? $erroresPerfil['telefono_contacto'] : '') ?></span>
                    </div>

                    <div class="cfg-card-pie">
                        <span class="cfg-actualizacion">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <span>Última actualización: <?= h($ultimaActualizacion) ?></span>
                        </span>

                        <div class="cfg-acciones">
                            <a class="cfg-btn-descartar" href="/admin/">Descartar</a>
                            <button class="cfg-btn-guardar" type="submit">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                    <polyline points="7 3 7 8 15 8"></polyline>
                                </svg>
                                <span>Guardar</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="cfg-card" aria-labelledby="cfg-pass-titulo">
                <h2 id="cfg-pass-titulo">Cambiar contraseña</h2>
                <p class="cfg-card-desc">Actualiza la contraseña con la que inicias sesión en este panel (mínimo <?= ADMIN_PASSWORD_MIN ?> caracteres).</p>

                <form method="post" autocomplete="off" novalidate>
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="password">

                    <div class="cfg-campo">
                        <label for="password_actual">Contraseña actual <span class="cfg-requerido" aria-hidden="true">*</span></label>
                        <div class="cfg-input-grupo<?= isset($erroresPassword['password_actual']) ? ' es-invalido' : '' ?>">
                            <span class="cfg-input-icono" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                            <input type="password" id="password_actual" name="password_actual" required
                                autocomplete="current-password" aria-describedby="password-actual-error"
                                <?= isset($erroresPassword['password_actual']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                        <span id="password-actual-error" class="cfg-error"><?= h(isset($erroresPassword['password_actual']) ? $erroresPassword['password_actual'] : '') ?></span>
                    </div>

                    <div class="cfg-campo">
                        <label for="password_nueva">Nueva contraseña <span class="cfg-requerido" aria-hidden="true">*</span></label>
                        <div class="cfg-input-grupo<?= isset($erroresPassword['password_nueva']) ? ' es-invalido' : '' ?>">
                            <span class="cfg-input-icono" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                            <input type="password" id="password_nueva" name="password_nueva" required
                                minlength="<?= ADMIN_PASSWORD_MIN ?>" maxlength="<?= ADMIN_PASSWORD_MAX ?>"
                                autocomplete="new-password" aria-describedby="password-nueva-error"
                                <?= isset($erroresPassword['password_nueva']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                        <span id="password-nueva-error" class="cfg-error"><?= h(isset($erroresPassword['password_nueva']) ? $erroresPassword['password_nueva'] : '') ?></span>
                    </div>

                    <div class="cfg-campo">
                        <label for="password_confirmar">Confirmar nueva contraseña <span class="cfg-requerido" aria-hidden="true">*</span></label>
                        <div class="cfg-input-grupo<?= isset($erroresPassword['password_confirmar']) ? ' es-invalido' : '' ?>">
                            <span class="cfg-input-icono" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                            <input type="password" id="password_confirmar" name="password_confirmar" required
                                minlength="<?= ADMIN_PASSWORD_MIN ?>" maxlength="<?= ADMIN_PASSWORD_MAX ?>"
                                autocomplete="new-password" aria-describedby="password-confirmar-error"
                                <?= isset($erroresPassword['password_confirmar']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                        <span id="password-confirmar-error" class="cfg-error"><?= h(isset($erroresPassword['password_confirmar']) ? $erroresPassword['password_confirmar'] : '') ?></span>
                    </div>

                    <div class="cfg-card-pie cfg-card-pie-derecha">
                        <button class="cfg-btn-guardar" type="submit">Actualizar contraseña</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</section>
