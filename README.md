# AFM Contadores — sitio web

PHP 7.4 · SQLite (PDO) · Apache con .htaccess · sin `intl`.
Local y servidor comparten la misma jerarquía: `app/`, `data/`, `config.php` y `public_html/` cuelgan de la misma raíz.

## Arranque local (Docker)

```bash
cp config.example.php config.php
chmod 777 data public_html/uploads # solo en local

# Dependencias (PHPMailer, Parsedown) -> app/vendor
docker run --rm -v "$PWD":/app -w /app composer:2 install

docker compose up -d --build                # http://localhost:8080  ·  correos: http://localhost:8025

# Crear base y administrador (como www-data, para que Apache pueda escribir)
docker compose exec -u www-data web php tools/instalar-cli.php 'María García' admin@afmcontadores.com 'una-contraseña-de-12+'
```

Panel: http://localhost:8080/admin/login.php

## Revisar compatibilidad con PHP 7.4

```bash
docker run --rm -v "$PWD":/app -w /app php:7.4-cli sh -c \
  'find . -name "*.php" -not -path "./app/vendor/*" -exec php -l {} \;'
```

## Qué se sube al hosting (/home/afmcontadores)

| Repo                                                                   | Servidor       |
| ---------------------------------------------------------------------- | -------------- |
| `app/` (con `vendor/`, instalado con `--no-dev --optimize-autoloader`) | `/app`         |
| `public_html/` (sin tocar `uploads/` ni `index.html` de relleno)       | `/public_html` |
| `config.php` de producción, creado a mano                              | `/config.php`  |

No se suben: `Dockerfile`, `docker-compose.yml`, `docker/`, `composer.*`, `config.example.php`, `data/`, `tools/`, `.gitignore`.

`tools/instalar.php` y `tools/check.php` se suben a `public_html` solo para usarlos una vez y se borran.

## Reglas del proyecto

- Nada de `match`, `str_contains`, argumentos nombrados, `?->`, tipos union, enums ni `readonly`.
- SQLite del hosting = 3.7.17: sin UPSERT, `RETURNING`, JSON ni ventanas. Usar PDO y consultas preparadas.
- Sin `intl`: el formato de moneda va en el navegador (`Intl.NumberFormat('es-MX')`).
- Cambiar valores de PHP con `.user.ini`, nunca con `php_value` en `.htaccess`.
- Probar en el hosting cada funcionalidad nueva antes de darla por buena.
