class EditorDocumentoContractual {
    constructor(url) {
        this.url = url;
        this.accionesPorDefecto = { url, contenido: 'contenidoDocumento', editar: 'editarDocumento' };
        this.acciones = this.accionesPorDefecto;
        this.$modal = $('#modalEditorDocumento');
        this.$titulo = $('#tituloEditorDocumento');
        this.$origen = $('#origenEditorDocumento');
        this.$aviso = $('#avisoEditorDocumento');
        this.$textoAviso = $('#textoAvisoEditorDocumento');
        this.$ayuda = $('#ayudaEditorDocumento');
        this.$grupoNota = $('#grupoNotaEditorDocumento');
        this.$nota = $('#notaEditorDocumento');
        this.$avisoCambios = $('#avisoCambiosEditorDocumento');
        this.$guardar = $('#btnGuardarEditorDocumento');

        this.editor = new EditorWord($('#editorWordContractual'), { alEditar: () => this.marcarCambios(true) });

        this.contexto = {};
        this.datos = null;
        this.cambios = false;
        this.huboCambios = false;
        this.alCambiar = null;

        this.$guardar.on('click', () => this.guardar());
        this.$modal
            .on('hide.bs.modal', (e) => this.alCerrar(e))
            .on('hidden.bs.modal', () => this.limpiar());
    }

    abrir(contexto, nombre, alCambiar, acciones) {
        this.acciones = $.extend({}, this.accionesPorDefecto, acciones);
        this.contexto = $.extend({}, contexto);
        this.alCambiar = alCambiar || null;
        this.huboCambios = false;
        this.$titulo.html('<i class="fas fa-file-word me-2"></i>').append($('<span>', { text: nombre }));
        this.$origen.text('');
        this.$nota.val('');
        this.marcarCambios(false);
        this.$modal.modal('show');
        this.cargar(contexto.version || 0);
    }

    async cargar(version) {
        try {
            const res = await peticiones.enviar(this.acciones.url, this.acciones.contenido, $.extend({}, this.contexto, { version }));
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                if (!this.datos) this.$modal.modal('hide');
                return;
            }
            this.datos = res.datos;
            const origen = res.datos.origen === 'GENERADO' ? 'Generada o editada en línea' : 'Cargada';
            this.$origen.text(`Versión ${res.datos.version} · ${origen}${res.datos.es_vigente ? ' · vigente' : ' · solo consulta'}`);
            const motivo = this.motivoSoloLectura(res.datos);
            this.$aviso.toggleClass('d-none', motivo === '');
            this.$textoAviso.text(motivo);
            this.$ayuda.toggleClass('d-none', !res.datos.editable);
            this.$grupoNota.toggleClass('d-none', !res.datos.editable);
            this.$guardar.toggleClass('d-none', !res.datos.editable);
            await this.editor.mostrar(res.datos.contenido);
            this.editor.habilitar(Boolean(res.datos.editable));
            this.marcarCambios(false);
        } catch (error) {
            notificador.excepcion(error);
            if (!this.datos) this.$modal.modal('hide');
        }
    }

    motivoSoloLectura(datos) {
        if (datos.editable) return '';
        return datos.es_vigente ? 'El documento no se puede editar en este momento (etapa del contrato o estado final del documento).' : 'Es una versión anterior: solo se puede consultar.';
    }

    marcarCambios(hayCambios) {
        this.cambios = hayCambios;
        this.$avisoCambios.toggleClass('d-none', !hayCambios);
        this.$guardar.prop('disabled', !(this.datos && this.datos.editable) || !hayCambios);
    }

    async guardar() {
        const cambios = this.editor.cambiosTexto();
        if (cambios.length === 0) {
            this.marcarCambios(false);
            return;
        }
        const nota = $.trim(this.$nota.val());
        if (nota.length < 10 || nota.length > 500) {
            notificador.advertencia('La nota de la edición debe tener entre 10 y 500 caracteres.');
            this.$nota.trigger('focus');
            return;
        }

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.acciones.url, this.acciones.editar, $.extend({}, this.contexto, { version_base: this.datos.vigente, nota, cambios }));
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                this.$guardar.prop('disabled', false);
                return;
            }
            this.huboCambios = true;
            this.marcarCambios(false);
            this.$nota.val('');
            await this.cargar(0);
            if (res.datos.omitidos > 0) notificador.advertencia(res.mensaje);
            else notificador.exito(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
            this.$guardar.prop('disabled', false);
        }
    }

    async alCerrar(e) {
        if (!this.cambios) return;
        e.preventDefault();
        const salir = await notificador.confirmar('Hay cambios sin guardar', '¿Desea cerrar sin guardar los cambios del documento?');
        if (salir) {
            this.marcarCambios(false);
            this.$modal.modal('hide');
        }
    }

    limpiar() {
        this.editor.vaciar();
        this.$aviso.addClass('d-none');
        this.$grupoNota.addClass('d-none');
        this.$guardar.addClass('d-none');
        this.datos = null;
        this.contexto = {};
        this.acciones = this.accionesPorDefecto;
        if (this.huboCambios && typeof this.alCambiar === 'function') this.alCambiar();
        this.huboCambios = false;
    }
}
