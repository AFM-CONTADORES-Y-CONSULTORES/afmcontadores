<?php ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?> | <?= h(cfg('sitio.nombre', 'Sitio')) ?></title>
<?php if ($descripcion !== ''): ?><meta name="description" content="<?= h($descripcion) ?>"><?php endif; ?>
<?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="contenedor">
    <a class="marca" href="/"><?= h(cfg('sitio.nombre', 'Sitio')) ?></a>
    <nav>
      <a href="/">Inicio</a>
    </nav>
  </div>
</header>
<main class="contenedor">
