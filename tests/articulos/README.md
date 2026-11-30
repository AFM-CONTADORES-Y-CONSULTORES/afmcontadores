# Pruebas de artículos

## Suites PHP

Desde la raíz, con Docker activo, la imagen local `afmcontadores-web:latest` y las
dependencias Composer en `app/vendor`:

```bash
docker run --rm --pull never --network none --read-only \
  --tmpfs /tmp:mode=1777 \
  -v "$PWD":/var/www:ro -w /var/www \
  --entrypoint sh afmcontadores-web:latest \
  -c 'php tests/articulos/base.php && php tests/articulos/servicio.php && php tests/articulos/migracion.php && php tests/articulos/vistas.php'
```

Las cuatro suites usan SQLite en memoria y archivos temporales; no cargan
`config.php`, la sesión ni la base del sitio. No requieren PHPUnit ni paquetes
adicionales. El proceso debe terminar con código cero y sin fallos.

| Suite | Cobertura |
| --- | --- |
| `base.php` | Validación, Unicode, límites, contenido seguro, slugs, consultas públicas, filtros, paginación, metadatos, eliminación e integridad. |
| `servicio.php` | Borradores, validación sin escrituras, IDs ausentes, referencias de imágenes, edición y retiro público. |
| `migracion.php` | Esquema anterior, migración repetida, primera publicación y conservación de su fecha al editar. |
| `vistas.php` | Imagen destacada, enlaces públicos y administrativos, conservación de filtros, redirecciones del controlador y retorno tras errores; las peticiones se simulan en procesos PHP independientes. |

Las pruebas del servicio no simulan una subida HTTP real. La validación completa
de archivos y las interacciones del editor se comprueban en navegador.

Comprobar sintaxis con la misma imagen local y Node.js:

```bash
docker run --rm --pull never --network none --read-only \
  -v "$PWD":/var/www:ro -w /var/www \
  --entrypoint sh afmcontadores-web:latest \
  -c 'find app public_html tools tests/articulos -name "*.php" -not -path "app/vendor/*" -exec php -l {} \;'

node --check public_html/assets/js/articulos.js
node --check public_html/assets/js/articulos-editor.js
git diff --check
```

Cada archivo PHP debe indicar que no tiene errores de sintaxis.

## Aceptación manual

Arrancar el sitio y aplicar la migración según el README principal. Usar el
administrador local existente y artículos creados expresamente para esta prueba;
eliminar solo esos artículos. No ejecutar fixtures que borren la base del sitio.

Historias: [crear](https://trello.com/c/O6ftZnC8),
[consultar](https://trello.com/c/eCgy8NTh),
[editar](https://trello.com/c/iBeYSss7) y
[eliminar](https://trello.com/c/cyH1oBWh).

| Criterio | Acción y resultado esperado |
| --- | --- |
| C1 | Publicar con título, texto e imagen válidos: aparece una vez en gestión y Novedades, asociado al administrador. |
| C2 | Publicar sin título, contenido o imagen; probar título y contenido con espacios: se bloquea y se señalan los campos. |
| C3 | Probar límites y archivos falsos, mayores de 3.5 MB o de 2560 px: se rechazan sin guardar; se conserva el texto. |
| C4 | Publicar: se muestra confirmación y recargar el resultado no duplica el artículo. |
| Q1 | En Novedades, comprobar imagen, título, resumen cuando exista, autor, fecha y enlace de lectura. |
| Q2 | Abrir el detalle: comprobar título, autor, fecha, minutos y contenido con negrita, cursiva, H2, lista, cita, enlace e imagen. La imagen destacada solo aparece en las tarjetas de Novedades y en la miniatura del formulario; no se añade al detalle ni a la vista previa administrativa. |
| Q3 | Seleccionar «Página principal»: vuelve al inicio. |
| Q4 | Consultar un slug inexistente o eliminado: responde 404, informa indisponibilidad y ofrece volver al inicio. |
| E1 | Editar desde gestión: precarga título, resumen, imagen y contenido. |
| E2 | Guardar cambios válidos: confirma y conserva estado, autor, slug y primera fecha pública. |
| E3 | Vaciar título o contenido de una publicación, incluidos espacios: rechaza sin alterar lo guardado y conserva la entrada del formulario. |
| E4 | Modificar texto e imagen y descartar: vuelve a gestión y mantiene la versión anterior. |
| D1 | Solicitar eliminación: muestra el título y las acciones Cancelar y Eliminar. |
| D2 | Cancelar: cierra el diálogo sin cambios; Escape también cancela y devuelve el foco al botón de origen. |
| D3 | Confirmar: retira la fila, actualiza contador y paginación y muestra confirmación; comprobar también la última fila de la última página. |
| D4 | Verificar el artículo eliminado: desaparece de Novedades y relacionadas; el enlace anterior devuelve 404. |

Comprobar además borradores sin exposición pública, publicación posterior,
reemplazo de imagen y edición sin imagen nueva. Las imágenes anteriores deben
mantenerse si falla la validación o se descartan cambios.

Desde un listado con búsqueda, orden y página seleccionados, abrir crear, editar
y vista previa: «Volver a gestión» y «Descartar» deben conservar ese listado.
Desde vista previa, editar y las publicaciones relacionadas permanecen en el
recorrido administrativo. Gestión ofrece «Volver al panel»; el detalle público
conserva «Página principal» hacia Home.

Al crear un artículo o publicar por primera vez un borrador, el resultado abre la
pestaña correspondiente, página 1, sin búsqueda y ordenado por más recientes.
Al editar una publicación o guardar un borrador existente, conserva los filtros
de origen; si el nuevo título ya no coincide con la búsqueda, puede salir de ella.

## Acceso y regresión

- Sin sesión, las rutas administrativas redirigen al login.
- Con sesión, GET en `eliminar.php` responde 405. Un POST sin CSRF, con token
  incorrecto o con `csrf[]` responde 403, sin advertencias PHP ni modificaciones.
- Los cambios de autor, slug o estado enviados fuera de las acciones admitidas
  no deben permitir alterar esos metadatos.
- Login, logout, anclas y calculadora conservan su funcionamiento. Probar contacto
  con datos de prueba y revisar Mailpit en `http://localhost:8025`.
- Revisar consola y red: sin errores JavaScript ni recursos locales faltantes.

## Revisión visual

Comparar a 1512 px con [Figma](https://www.figma.com/design/369fCZE1EfUjmLCuVMfJc9/AFM-Contadores):
gestión `210:16`, formulario `226:1757`, Novedades `273:1128` y detalle `150:920`.
Revisar también 768 y 375 px, teclado, foco, errores y confirmación.

Comprobar Merriweather en títulos, Montserrat en la interfaz y Plus Jakarta Sans
en la tabla, además de iconos, colores y geometría. Adjuntar capturas a la PR;
documentar las diferencias preexistentes de cabecera y pie sin modificarlos.

Las suites PHP no certifican por sí solas los 16 criterios ni la fidelidad visual.
Registrar la versión de SQLite usada: probar con SQLite moderno no certifica la
versión 3.7.17 del hosting. La comprobación en hosting debe indicarse por separado.
