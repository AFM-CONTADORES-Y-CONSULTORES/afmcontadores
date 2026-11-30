'use strict';

(() => {
    const inputFoto = document.getElementById('foto-perfil');
    if (inputFoto && inputFoto.form) {
        inputFoto.addEventListener('change', () => {
            if (!inputFoto.files || !inputFoto.files[0]) return;
            const etiqueta = document.querySelector('[data-etiqueta-foto]');
            if (etiqueta) etiqueta.textContent = 'Subiendo…';
            inputFoto.form.submit();
        });
    }

    const formBorrarFoto = document.querySelector('[data-borrar-foto-form]');
    if (formBorrarFoto) {
        formBorrarFoto.addEventListener('submit', event => {
            if (!window.confirm('¿Quieres eliminar tu fotografía de perfil?')) {
                event.preventDefault();
            }
        });
    }
})();
