'use strict';

(() => {
    const campo = document.querySelector('[data-contenido-md]');
    const contenedor = document.querySelector('[data-editor]');
    if (!campo || !contenedor || !window.Quill || !window.TurndownService) return;

    const iconos = Array.from(document.querySelectorAll('#art-editor-barra button'))
        .map(boton => ({ boton, html: boton.innerHTML }));
    const editor = new Quill(contenedor, {
        theme: 'snow',
        formats: ['bold', 'italic', 'header', 'list', 'blockquote', 'link', 'image'],
        modules: { toolbar: '#art-editor-barra' },
        placeholder: 'Escribe el contenido del artículo…',
    });
    iconos.forEach(({ boton, html }) => { boton.innerHTML = html; });
    editor.root.setAttribute('aria-label', 'Contenido del artículo');
    editor.root.setAttribute('aria-describedby', 'contenido_md-error');
    editor.root.setAttribute('aria-multiline', 'true');
    if (campo.getAttribute('aria-invalid') === 'true') editor.root.setAttribute('aria-invalid', 'true');
    editor.clipboard.dangerouslyPasteHTML(document.querySelector('[data-contenido-inicial]').innerHTML);
    const conversor = new TurndownService({ headingStyle: 'atx', bulletListMarker: '-', emDelimiter: '*' });
    const sincronizar = () => { campo.value = conversor.turndown(editor.getSemanticHTML()); };
    editor.on('text-change', sincronizar);
    campo.form.addEventListener('submit', sincronizar);
    document.querySelectorAll('a[href="#contenido_md"]').forEach(enlace => {
        enlace.addEventListener('click', event => { event.preventDefault(); editor.focus(); });
    });
    campo.hidden = true;
    document.querySelector('[data-editor-grupo]').hidden = false;

    const dialogo = document.querySelector('[data-imagen-interior]');
    document.querySelector('[data-insertar-imagen]').addEventListener('click', () => {
        dialogo.showModal();
        dialogo.querySelector('input').focus();
    });
    dialogo.querySelector('form').addEventListener('submit', event => {
        event.preventDefault();
        const url = dialogo.querySelector('input').value.trim();
        if (!/^https:\/\/[^\s]+$/i.test(url) && !/^\/uploads\/articulos\/[a-f0-9]{32}\.(jpg|png|webp)$/.test(url)) {
            dialogo.querySelector('[role="alert"]').textContent = 'Usa una URL HTTPS o una imagen del módulo.';
            return;
        }
        const seleccion = editor.getSelection(true);
        editor.insertEmbed(seleccion.index, 'image', url, 'user');
        dialogo.close();
        editor.setSelection(seleccion.index + 1);
    });
    dialogo.querySelector('[data-cancelar-imagen]').addEventListener('click', () => dialogo.close());
})();
