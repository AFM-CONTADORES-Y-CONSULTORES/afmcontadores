'use strict';

const ordenArticulos = document.querySelector('.art-busqueda select');
if (ordenArticulos) {
    ordenArticulos.addEventListener('change', () => ordenArticulos.form.requestSubmit());
}
