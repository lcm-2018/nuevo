class FormularioContractual {
    constructor(url) {
        this.url = url;
        this.accionesPorDefecto = { url, obtener: 'formulario', guardar: 'guardarFormulario' };
        this.acciones = this.accionesPorDefecto;
        this.$modal = $('#modalFormularioDocumento');
        this.$form = $('#formFormularioDocumento');
        this.$titulo = $('#tituloFormularioDocumento');
        this.$subtitulo = $('#subtituloFormularioDocumento');
        this.$campos = $('#camposFormularioDocumento');
        this.$aviso = $('#avisoFormularioDocumento');
        this.$guardar = $('#btnGuardarFormularioDocumento');
        this.contexto = null;
        this.alCambiar = null;
        this.campos = [];

        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar(false);
        });
    }

    async abrir(contexto, nombre, alCambiar, acciones) {
        this.acciones = $.extend({}, this.accionesPorDefecto, acciones);
        this.contexto = $.extend({}, contexto);
        this.alCambiar = alCambiar;
        try {
            const res = await peticiones.enviar(this.acciones.url, this.acciones.obtener, this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.campos = res.datos.campos;
            this.$titulo.empty().append($('<i>', { class: 'fas fa-list-alt me-2' })).append($('<span>', { text: `Formulario: ${nombre}` }));
            this.$subtitulo.text(`Versión actual del documento: ${res.datos.documento.version > 0 ? `v${res.datos.documento.version}` : 'sin versión'}`);
            this.pintar(res.datos.editable);
            this.$modal.modal('show');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    pintar(editable) {
        this.$aviso.toggleClass('d-none', editable);
        this.$guardar.toggleClass('d-none', !editable);
        this.$campos.empty();

        this.campos.forEach((campo) => {
            const id = `campoFormulario_${campo.tag}`;
            const $etiqueta = $('<label>', { class: 'form-label', for: id })
                .append($('<span>', { text: campo.etiqueta }))
                .append($('<span>', { class: 'badge-codigo ms-2', text: `{{${campo.tag}}}` }));

            const $control = this.crearControl(campo, id, editable);
            const ancho = campo.tipo === 'TEXTO_LARGO' ? 'col-12' : 'col-12 col-md-6';
            this.$campos.append($('<div>', { class: ancho }).append($etiqueta).append($control));
        });

        this.$campos.find('select.js-select2').each((indice, elemento) => selects.iniciar($(elemento)));
        this.$campos.off('keydown.numero').on('keydown.numero', 'input[data-tipo="NUMERO"]', (e) => {
            if (['e', 'E', '+'].includes(e.key)) e.preventDefault();
        });
    }

    crearControl(campo, id, editable) {
        const atributos = { id, 'data-tag': campo.tag, disabled: !editable };

        if (campo.tipo === 'TEXTO_LARGO') {
            return $('<textarea>', $.extend({ class: 'form-control form-control-sm campoFormulario', rows: 4, maxlength: 4000 }, atributos)).val(campo.valor);
        }
        if (campo.tipo === 'FECHA') {
            return $('<input>', $.extend({ type: 'date', class: 'form-control form-control-sm campoFormulario' }, atributos)).val(campo.valor);
        }
        if (campo.tipo === 'NUMERO') {
            return $('<input>', $.extend({ type: 'number', step: 'any', inputmode: 'decimal', autocomplete: 'off', 'data-tipo': 'NUMERO', placeholder: 'Solo números', class: 'form-control form-control-sm campoFormulario' }, atributos)).val(campo.valor);
        }
        if (campo.opciones.length > 0) {
            const $select = $('<select>', $.extend({ class: 'form-select form-select-sm campoFormulario js-select2', 'data-limpiar': 'true', 'data-placeholder': 'Seleccione' }, atributos))
                .append($('<option>', { value: '', text: '' }));
            campo.opciones.forEach((opcion) => $select.append($('<option>', { value: opcion, text: opcion })));
            $select.val(campo.valor);
            return $select;
        }
        return $('<input>', $.extend({ type: 'text', maxlength: 500, class: 'form-control form-control-sm campoFormulario' }, atributos)).val(campo.valor);
    }

    valores() {
        const valores = {};
        this.$campos.find('.campoFormulario').each((indice, elemento) => {
            const $campo = $(elemento);
            valores[$campo.data('tag')] = $.trim($campo.val() || '');
        });
        return valores;
    }

    async guardar(regenerar) {
        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.acciones.url, this.acciones.guardar, $.extend({}, this.contexto, { valores: this.valores(), regenerar: regenerar ? 1 : 0 }));
            if (res.success) {
                this.$modal.modal('hide');
                notificador.exito(res.mensaje);
                if (this.alCambiar) this.alCambiar();
            } else if (res.datos && res.datos.confirmar) {
                const confirmado = await notificador.confirmar('Regenerar el documento', res.mensaje);
                if (confirmado) {
                    this.$guardar.prop('disabled', false);
                    await this.guardar(true);
                    return;
                }
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$guardar.prop('disabled', false);
        }
    }
}
