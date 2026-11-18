# Pruebas de la base de artículos

Desde la raíz del proyecto, con Docker Desktop activo y la imagen del proyecto construida:

```bash
docker compose run --rm --no-deps web php tests/articulos/base.php
```

La suite requiere Composer instalado en `app/vendor`, PHP 7.4, `mbstring` y `pdo_sqlite`. Usa exclusivamente SQLite en memoria y no carga `config.php`, la sesión ni la base real. No requiere PHPUnit ni paquetes adicionales.

Cubre validación, contenido seguro, slugs repetidos, consulta pública, búsqueda, paginación, conservación de metadatos al editar, eliminación y autores ausentes. Las pruebas HTTP, de archivos y de interfaz se incorporarán con sus respectivas pantallas y servicios; estos escenarios todavía no prueban las historias completas.

El repositorio de artículos recibe PDO y datos ya validados. Antes de usar una operación de escritura desde una ruta web, el servicio deberá validar entrada, generar HTML, resolver el autor desde la sesión y controlar la imagen; el endpoint deberá comprobar autenticación, método y CSRF. No llamar directamente al repositorio con `$_POST`.
