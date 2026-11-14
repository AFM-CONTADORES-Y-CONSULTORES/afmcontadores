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

## Account-Lockout

El login bloquea temporalmente una cuenta y una IP tras varios intentos fallidos.

Configuración en `config.php` (los valores por defecto ya están en `config.example.php`):

```php
'login' => [
    'driver'      => 'auto',   // auto | apcu | sqlite
    'max_cuenta'  => 5,
    'max_ip'      => 5,
    'ventana_seg' => 900,      // ventana para contar fallos
    'bloqueo_seg' => 900,      // duración del bloqueo
],
```

- Motor principal: **APCu** (`apcu_inc`, `apcu_store` y TTL). La llave se deriva del correo normalizado y de la IP, nunca se guarda el correo en claro.
- Respaldo automático: si APCu no está disponible (o `driver = 'sqlite'`), se usan las tablas `login_intentos` y `login_bloqueos` de SQLite. No hace falta migrar la base existente.
- `driver = 'apcu'` también cae a SQLite si APCu no está habilitado, para no bloquear el acceso al panel.
- El contador de cuenta se limpia al iniciar sesión correctamente; el de IP no, para no poder resetear la protección con una cuenta válida.
- En el hosting, `.user.ini` **no puede** habilitar extensiones. Si APCu no está instalado, el sistema usa SQLite automáticamente.

Verificar APCu en local:

```bash
docker compose exec web php -m | grep apcu
docker compose exec web php -i | grep -E '^apc\.(enabled|shm_size)'
```

Probar el respaldo SQLite sin desinstalar APCu:

```php
// config.php
'login' => ['driver' => 'sqlite', /* ... */],
```

> APCu es una caché por pool/servidor: si algún día se despliega en varios servidores, los contadores no se comparten entre ellos y convendría usar el driver SQLite o un almacén compartido.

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
