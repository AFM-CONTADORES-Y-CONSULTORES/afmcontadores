'use strict';

const ordenArticulos = document.querySelector('.art-busqueda select');
if (ordenArticulos) {
    ordenArticulos.addEventListener('change', () => ordenArticulos.form.requestSubmit());
}

const imagenArticulo = document.querySelector('input[name="imagen"]');
if (imagenArticulo) {
    const previa = document.querySelector('[data-imagen-previa]');
    const quitar = document.querySelector('input[name="quitar_imagen"]');
    let urlTemporal;
    imagenArticulo.addEventListener('change', () => {
        if (urlTemporal) URL.revokeObjectURL(urlTemporal);
        const archivo = imagenArticulo.files[0];
        if (!archivo) return;
        urlTemporal = URL.createObjectURL(archivo);
        previa.src = urlTemporal;
        previa.hidden = false;
        quitar.value = '0';
    });
    document.querySelector('[data-quitar-imagen]').addEventListener('click', () => {
        imagenArticulo.value = '';
        quitar.value = '1';
        previa.hidden = true;
        previa.removeAttribute('src');
        if (urlTemporal) URL.revokeObjectURL(urlTemporal);
    });
}
const erroresArticulo = document.querySelector('[data-errores]');
if (erroresArticulo) erroresArticulo.focus();
