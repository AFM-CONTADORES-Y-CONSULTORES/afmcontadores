<?php ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?> | <?= h(cfg('sitio.nombre', 'Sitio')) ?></title>
<?php if ($descripcion !== ''): ?><meta name="description" content="<?= h($descripcion) ?>"><?php endif; ?>
<?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="contenedor header-content">

    <!-- Logotipo -->
    <a class="marca" href="/" aria-label="AFM - Inicio">
      <img
        src="/assets/img/afm-logo.png"
        alt="AFM Contadores y Consultores"
        class="header-logo"
      >
    </a>

    <!-- Navegación -->
    <nav class="site-nav" aria-label="Navegación principal">

      <a
        href="/#inicio"
        class="<?= $titulo === 'Inicio' ? 'nav-active' : '' ?>"
      >
        Inicio
      </a>

      <a href="/#servicios">Servicios</a>
      <a href="/#novedades">Novedades</a>
      <a href="/#nosotros">Nosotros</a>
      <a href="/#contacto">Contacto</a>

    </nav>

    <!-- Acceso al administrador -->
    <a
      class="header-user"
      href="/admin/login.php"
      aria-label="Acceso al administrador"
    >
      <img
        src="/assets/img/user-icon.svg"
        alt=""
      >
    </a>

  </div>
</header>
<main class="contenedor">
