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
        document.querySelector('[data-nombre-imagen]').textContent = archivo.name;
    });
    document.querySelector('[data-quitar-imagen]').addEventListener('click', () => {
        imagenArticulo.value = '';
        quitar.value = '1';
        document.querySelector('[data-nombre-imagen]').textContent = '';
        previa.hidden = true;
        previa.removeAttribute('src');
        if (urlTemporal) URL.revokeObjectURL(urlTemporal);
    });
}
const erroresArticulo = document.querySelector('[data-errores]');
if (erroresArticulo) erroresArticulo.focus();

const confirmacionArticulo = document.querySelector('[data-confirmar-eliminacion]');
if (confirmacionArticulo) {
    let origen;
    document.querySelectorAll('[data-eliminar-id]').forEach(boton => {
        boton.addEventListener('click', () => {
            origen = boton;
            confirmacionArticulo.querySelector('input[name="id"]').value = boton.dataset.eliminarId;
            confirmacionArticulo.querySelector('[data-titulo-eliminacion]').textContent = boton.dataset.eliminarTitulo;
            confirmacionArticulo.showModal();
        });
    });
    confirmacionArticulo.querySelector('[data-cancelar-eliminacion]').addEventListener('click', () => confirmacionArticulo.close());
    confirmacionArticulo.addEventListener('close', () => { if (origen) origen.focus(); });
}

document.querySelectorAll('[data-contador]').forEach(contador => {
    const campo = document.getElementById(contador.dataset.contador);
    const max = contador.dataset.max;
    if (!campo || !max) return;
    const sufijo = contador.textContent.replace(/^\d+\s*\/\s*\d+/, '');
    const actualizar = () => {
        contador.textContent = `${Array.from(campo.value).length} / ${max}${sufijo}`;
    };
    campo.addEventListener('input', actualizar);
    actualizar();
});
