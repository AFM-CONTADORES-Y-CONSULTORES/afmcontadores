'use strict';

(() => {
    const campo = document.querySelector('[data-contenido-md]');
    const contenedor = document.querySelector('[data-editor]');
    if (!campo || !contenedor || !window.Quill || !window.TurndownService) return;

    const normalizarHtmlInicial = html => {
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        tmp.querySelectorAll('table').forEach(tabla => {
            const tbody = tabla.querySelector('tbody') || document.createElement('tbody');
            const filas = [];
            tabla.querySelectorAll('tr').forEach(tr => {
                const nuevaFila = document.createElement('tr');
                tr.querySelectorAll('th, td').forEach(celda => {
                    const td = document.createElement('td');
                    td.innerHTML = celda.innerHTML;
                    nuevaFila.appendChild(td);
                });
                if (nuevaFila.children.length) filas.push(nuevaFila);
            });
            tabla.innerHTML = '';
            tbody.innerHTML = '';
            filas.forEach(fila => tbody.appendChild(fila));
            if (filas.length) tabla.appendChild(tbody);
        });
        return tmp.innerHTML;
    };

    const iconos = Array.from(document.querySelectorAll('#art-editor-barra button'))
        .map(boton => ({ boton, html: boton.innerHTML }));
    const editor = new Quill(contenedor, {
        theme: 'snow',
        formats: ['bold', 'italic', 'header', 'list', 'blockquote', 'link', 'image', 'table'],
        modules: {
            toolbar: '#art-editor-barra',
            table: true,
        },
        placeholder: 'Escribe el contenido del artículo…',
    });
    iconos.forEach(({ boton, html }) => { boton.innerHTML = html; });
    editor.root.setAttribute('aria-label', 'Contenido del artículo');
    editor.root.setAttribute('aria-describedby', 'contenido_md-error');
    editor.root.setAttribute('aria-multiline', 'true');
    if (campo.getAttribute('aria-invalid') === 'true') editor.root.setAttribute('aria-invalid', 'true');

    const plantillaInicial = document.querySelector('[data-contenido-inicial]');
    editor.clipboard.dangerouslyPasteHTML(normalizarHtmlInicial(plantillaInicial ? plantillaInicial.innerHTML : ''));

    const conversor = new TurndownService({ headingStyle: 'atx', bulletListMarker: '-', emDelimiter: '*' });
    conversor.addRule('table', {
        filter: 'table',
        replacement: (_content, node) => {
            const filas = Array.from(node.querySelectorAll('tr')).map(tr =>
                Array.from(tr.querySelectorAll('th, td')).map(celda =>
                    conversor.turndown(celda.innerHTML).replace(/\n+/g, ' ').replace(/\|/g, '\\|').trim()
                )
            ).filter(fila => fila.length > 0);
            if (!filas.length) return '';
            const cols = Math.max(...filas.map(f => f.length));
            const normalizadas = filas.map(f => {
                while (f.length < cols) f.push('');
                return '| ' + f.join(' | ') + ' |';
            });
            const separador = '| ' + new Array(cols).fill('---').join(' | ') + ' |';
            return '\n\n' + [normalizadas[0], separador, ...normalizadas.slice(1)].join('\n') + '\n\n';
        },
    });

    const sincronizar = () => { campo.value = conversor.turndown(editor.getSemanticHTML()); };
    editor.on('text-change', sincronizar);
    campo.form.addEventListener('submit', sincronizar);
    document.querySelectorAll('a[href="#contenido_md"]').forEach(enlace => {
        enlace.addEventListener('click', event => { event.preventDefault(); editor.focus(); });
    });
    campo.hidden = true;
    document.querySelector('[data-editor-grupo]').hidden = false;

    const moduloTabla = editor.getModule('table');
    const controlesTabla = document.querySelector('[data-tabla-controles]');
    const actualizarControlesTabla = () => {
        if (!controlesTabla || !moduloTabla) return;
        const [tablaActual] = moduloTabla.getTable();
        controlesTabla.hidden = !tablaActual;
    };
    editor.on('selection-change', actualizarControlesTabla);
    editor.on('text-change', actualizarControlesTabla);

    if (controlesTabla && moduloTabla) {
        const accionesTabla = {
            'fila-arriba': () => moduloTabla.insertRowAbove(),
            'fila-abajo': () => moduloTabla.insertRowBelow(),
            'col-izq': () => moduloTabla.insertColumnLeft(),
            'col-der': () => moduloTabla.insertColumnRight(),
            'quitar-fila': () => moduloTabla.deleteRow(),
            'quitar-col': () => moduloTabla.deleteColumn(),
            'eliminar': () => moduloTabla.deleteTable(),
        };
        controlesTabla.querySelectorAll('[data-tabla-accion]').forEach(boton => {
            boton.addEventListener('click', () => {
                const accion = accionesTabla[boton.dataset.tablaAccion];
                if (!accion) return;
                accion();
                sincronizar();
                actualizarControlesTabla();
            });
        });
    }

    const dialogoTabla = document.querySelector('[data-dialogo-tabla]');
    const botonInsertarTabla = document.querySelector('[data-insertar-tabla]');
    let indiceInsercionTabla = 0;
    if (dialogoTabla && botonInsertarTabla && moduloTabla) {
        botonInsertarTabla.addEventListener('click', () => {
            const sel = editor.getSelection(true);
            indiceInsercionTabla = sel ? sel.index : editor.getLength() - 1;
            dialogoTabla.querySelector('[role="alert"]').textContent = '';
            dialogoTabla.showModal();
            dialogoTabla.querySelector('#tabla-filas').focus();
        });
        dialogoTabla.querySelector('form').addEventListener('submit', event => {
            event.preventDefault();
            const filas = parseInt(dialogoTabla.querySelector('#tabla-filas').value, 10);
            const columnas = parseInt(dialogoTabla.querySelector('#tabla-columnas').value, 10);
            if (!Number.isInteger(filas) || filas < 2 || filas > 20 || !Number.isInteger(columnas) || columnas < 1 || columnas > 10) {
                dialogoTabla.querySelector('[role="alert"]').textContent = 'Usa entre 2 y 20 filas y entre 1 y 10 columnas.';
                return;
            }
            dialogoTabla.close();
            editor.focus();
            editor.setSelection(indiceInsercionTabla, 0, 'silent');
            moduloTabla.insertTable(filas, columnas);
            sincronizar();
            actualizarControlesTabla();
        });
        dialogoTabla.querySelector('[data-cancelar-tabla]').addEventListener('click', () => dialogoTabla.close());
    }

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
