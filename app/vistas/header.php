<?php ?>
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
    <link rel="stylesheet" href="/assets/css/style.css?v=20261113-isr3">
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
            <label for="menu-toggle" class="menu-btn" aria-label="Abrir menú">
                <span></span>
                <span></span>
                <span></span>
            </label>
            <nav>
                <a href="/#inicio" data-text="Inicio">Inicio</a>
                <a href="/#servicios" data-text="Servicios">Servicios</a>
                <a href="/#calculadora-isr" data-text="Calculadora ISR">Calculadora ISR</a>
                <a href="/#novedades" data-text="Novedades">Novedades</a>
                <a href="/#nosotros" data-text="Nosotros">Nosotros</a>
                <a href="/#contacto" data-text="Contacto">Contacto</a>
            </nav>
        </div>
    </header>
    <main class="contenedor">