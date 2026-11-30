<?php
$adminAutenticado = (session_status() === PHP_SESSION_ACTIVE || isset($_COOKIE['afm_sess']))
    && usuario_actual() !== null;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titulo) ?> | <?= h(cfg('sitio.nombre', 'Sitio')) ?></title>
    <?php if ($descripcion !== ''): ?>
    <meta name="description" content="<?= h($descripcion) ?>"><?php endif; ?>
    <?php if ($noindex): ?>
    <meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/style.css?v=20261129-3">
    <?php foreach (isset($recursos['css']) ? $recursos['css'] : [] as $hoja): ?>
    <link rel="stylesheet" href="<?= h($hoja) ?>">
    <?php endforeach; ?>
    <?php foreach (isset($recursos['js']) ? $recursos['js'] : [] as $script): ?>
    <script src="<?= h($script) ?>" defer></script>
    <?php endforeach; ?>
</head>

<body>
    <header class="site-header">
        <div class="contenedor">
            <a href="/" class="site-logo">
                <img src="/assets/img/logo-completo.svg" alt="<?= h(cfg('sitio.nombre', 'Sitio')) ?>">
            </a>
            <input type="checkbox" id="menu-toggle" class="menu-toggle">
            <nav>
                <a href="/#inicio" data-text="Inicio">Inicio</a>
                <a href="/#servicios" data-text="Servicios">Servicios</a>
                <a href="/#calculadora-isr" data-text="Calculadora ISR">Calculadora ISR</a>
                <a href="/#novedades" data-text="Novedades">Novedades</a>
                <a href="/#nosotros" data-text="Nosotros">Nosotros</a>
                <a href="/#contacto" data-text="Contacto">Contacto</a>
            </nav>
            <div class="header-acciones">
                <?php if ($adminAutenticado): ?>
                <a href="/admin/" class="header-perfil" aria-label="Panel de administración"
                    title="Panel de administración">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </a>
                <?php endif; ?>
                <label for="menu-toggle" class="menu-btn" aria-label="Abrir menú">
                    <span></span>
                    <span></span>
                    <span></span>
                </label>
            </div>
        </div>
    </header>
    <main class="contenedor">