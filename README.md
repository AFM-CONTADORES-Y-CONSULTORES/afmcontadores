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

## Artículos

Desde el panel, entrar en **Gestión de artículos** para crear, consultar, editar
y eliminar publicaciones. El listado permite buscar, ordenar y consultar diez
artículos por página, separados en publicados y borradores.

- El título es obligatorio, con máximo de 180 caracteres; el resumen es opcional,
  con máximo de 500. El contenido admite hasta 100 000 caracteres.
- Para publicar se requiere contenido con texto e imagen destacada. Se admiten
  JPEG, PNG y WebP de hasta 3.5 MB y 2560 × 2560 px. Un borrador puede guardarse con
  título, sin contenido o imagen.
- El editor conserva Markdown como fuente y el servidor genera HTML seguro.
  Las imágenes interiores se insertan mediante URL HTTPS o una ruta del módulo.
- La edición conserva autor, slug, estado y fecha de primera publicación. La
  eliminación es permanente y requiere confirmación.
- Los artículos publicados aparecen en `/#novedades`; el detalle usa
  `/articulo.php?slug=...`. Los borradores solo tienen vista previa con sesión.
  La imagen destacada aparece en las tarjetas de Novedades y en la miniatura del
  formulario; no se añade al detalle público ni a la vista previa administrativa.
- Crear, editar y vista previa permiten volver a gestión conservando los filtros
  del listado. El detalle público mantiene el regreso a la página principal.

### Actualizar una base existente

La columna `publicado_en` distingue creación y primera publicación. Con Docker
activo y las imágenes locales disponibles, arrancar sin reconstruir:

```bash
docker compose up -d --no-build --pull never
docker compose exec -T --user www-data web php tools/migrar-articulos.php
```

Ejecutar la migración sin escrituras simultáneas y antes de consultar el módulo
con una base anterior. El comando crea un respaldo junto a la base, muestra su
ruta y aplica la migración idempotente. No ejecutar el instalador sobre una base
existente ni reemplazar `config.php`.

En hosting, ejecutar el mismo script mediante PHP CLI desde la raíz del sitio,
con el usuario que puede escribir la base y sin escrituras simultáneas. Si se
copia temporalmente `tools/migrar-articulos.php`, conservar su ubicación privada
fuera de `public_html` y retirarlo después. Mantener el respaldo fuera del acceso
web y verificar permisos de escritura en la base y `public_html/uploads`.

Ver [pruebas de artículos](tests/articulos/README.md) para los comandos locales,
los 16 criterios de aceptación y la revisión visual. Las pruebas no requieren
instalar dependencias de navegador ni crear otra imagen Docker.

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
