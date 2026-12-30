class EditorWord {
    constructor($contenedor, opciones = {}) {
        this.$contenedor = $contenedor;
        this.opciones = $.extend({ botonSeleccion: null, alEditar: null }, opciones);
        this.$documento = $('<div>', { class: 'editor-word-documento' }).appendTo($contenedor);
        this.editable = true;
        this.originales = [];
        this.rango = null;
        this.$boton = null;

        this.$documento
            .on('keydown', 'p[contenteditable]', (e) => {
                if (e.key === 'Enter') e.preventDefault();
            })
            .on('paste', 'p[contenteditable]', (e) => {
                const portapapeles = (e.originalEvent || e).clipboardData;
                if (!portapapeles) return;
                e.preventDefault();
                document.execCommand('insertText', false, portapapeles.getData('text/plain').replace(/[\r\n\t]+/g, ' '));
            })
            .on('input', 'p[contenteditable]', () => this.notificarEdicion())
            .on('mouseup keyup', () => setTimeout(() => this.recordarRango(), 0))
            .on('scroll', () => this.ocultarBoton());
        if (this.opciones.botonSeleccion) this.iniciarBoton();
    }

    get modificado() {
        return this.cambiosTexto().length > 0;
    }

    habilitar(editable) {
        this.editable = editable;
        this.aplicarEdicion();
        if (!editable) this.ocultarBoton();
    }

    async mostrar(base64) {
        if (typeof docx === 'undefined' || typeof JSZip === 'undefined') {
            throw new Error('No se cargó el visor de Word (assets/js/docx-preview.min.js y jszip.min.js).');
        }

        const binario = atob(base64);
        const bytes = new Uint8Array(binario.length);
        for (let i = 0; i < binario.length; i++) bytes[i] = binario.charCodeAt(i);

        this.vaciar();
        peticiones.bloquear();
        try {
            await docx.renderAsync(bytes, this.$documento[0], null, {
                className: 'docx',
                inWrapper: true,
                ignoreWidth: false,
                ignoreHeight: false,
                ignoreFonts: false,
                breakPages: true,
                renderHeaders: true,
                renderFooters: true,
                renderFootnotes: true,
                useBase64URL: true,
            });
        } finally {
            peticiones.desbloquear();
        }

        const vistos = new Map();
        this.originales = this.$documento.find('article p').toArray().map((parrafo) => {
            const original = parrafo.textContent;
            const ordinal = vistos.get(original) || 0;
            vistos.set(original, ordinal + 1);
            return { parrafo, original, ordinal };
        });
        this.aplicarEdicion();
    }

    aplicarEdicion() {
        this.$contenedor.toggleClass('editable', this.editable && this.originales.length > 0);
        this.originales.forEach(({ parrafo }) => {
            if (this.editable) {
                parrafo.setAttribute('contenteditable', 'true');
                parrafo.setAttribute('spellcheck', 'false');
            } else {
                parrafo.removeAttribute('contenteditable');
            }
        });
    }

    vaciar() {
        this.ocultarBoton();
        this.originales = [];
        this.rango = null;
        this.$documento.empty();
        this.$contenedor.removeClass('editable');
    }

    tieneDocumento() {
        return this.originales.length > 0 || this.$documento.children().length > 0;
    }

    notificarEdicion() {
        if (typeof this.opciones.alEditar === 'function') this.opciones.alEditar();
    }

    cambiosTexto() {
        return this.originales
            .map(({ parrafo, original, ordinal }) => ({ original, ordinal, nuevo: parrafo.textContent.replace(/ /g, ' ') }))
            .filter((cambio) => cambio.nuevo !== cambio.original.replace(/ /g, ' '));
    }

    normalizar(texto) {
        return $.trim(String(texto || '').replace(/[\s ]+/g, ' '));
    }

    dentroDelDocumento(nodo) {
        return Boolean(nodo) && $.contains(this.$documento[0], nodo);
    }

    recordarRango() {
        const seleccion = window.getSelection();
        if (seleccion && seleccion.rangeCount > 0 && this.dentroDelDocumento(seleccion.anchorNode)) {
            this.rango = seleccion.getRangeAt(0).cloneRange();
        }
        this.mostrarBoton();
    }

    textoSeleccionado() {
        const seleccion = window.getSelection();
        if (!seleccion || seleccion.rangeCount === 0 || !this.dentroDelDocumento(seleccion.anchorNode) || !this.dentroDelDocumento(seleccion.focusNode)) return '';
        return this.normalizar(seleccion.toString());
    }

    parrafos() {
        return this.$documento.find('p').toArray().map((parrafo) => parrafo.textContent);
    }

    contar(texto) {
        const buscado = this.normalizar(texto);
        if (buscado === '') return 0;
        const patron = new RegExp(buscado.split(' ').map((parte) => parte.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('[\\s\\u00A0]+'), 'g');
        return this.parrafos().reduce((total, parrafo) => total + (parrafo.match(patron) || []).length, 0);
    }

    literales() {
        const tags = new Set();
        this.parrafos().forEach((parrafo) => {
            (parrafo.match(/\{\{\s*([A-Za-z][A-Za-z0-9_]*)\s*\}\}/g) || [])
                .forEach((marcador) => tags.add(marcador.replace(/[{}\s]/g, '').toUpperCase()));
        });
        return [...tags];
    }

    iniciarBoton() {
        const { texto, alPulsar } = this.opciones.botonSeleccion;
        this.$boton = $('<button>', { type: 'button', class: 'btn btn-sofia btn-sm shadow boton-seleccion d-none' })
            .append($('<i>', { class: 'fas fa-plus me-1' }))
            .append(document.createTextNode(texto))
            .on('mousedown', (e) => e.preventDefault())
            .on('click', () => {
                const seleccionado = this.textoSeleccionado();
                this.ocultarBoton();
                if (seleccionado !== '') alPulsar(seleccionado);
            })
            .appendTo(this.$contenedor);
    }

    mostrarBoton() {
        if (!this.$boton) return;
        const seleccion = window.getSelection();
        if (!this.editable || this.textoSeleccionado() === '') {
            this.ocultarBoton();
            return;
        }

        const rango = seleccion.getRangeAt(0).getBoundingClientRect();
        const base = this.$contenedor[0].getBoundingClientRect();
        this.$boton
            .css({
                top: Math.min(Math.max(rango.bottom - base.top + 6, 0), Math.max(base.height - 40, 0)),
                left: Math.min(Math.max(rango.left - base.left, 0), Math.max(base.width - 140, 0)),
            })
            .removeClass('d-none');
    }

    ocultarBoton() {
        if (this.$boton) this.$boton.addClass('d-none');
    }
}
