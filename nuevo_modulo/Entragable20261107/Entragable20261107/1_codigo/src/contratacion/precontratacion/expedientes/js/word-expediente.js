class WordExpediente {
    constructor(url) {
        this.url = url;
        this.$modal = $('#modalWordExpediente');
        this.$titulo = $('#tituloWordExpediente');
        this.$origen = $('#origenWordExpediente');
        this.$aviso = $('#avisoWordLectura');
        this.$ayuda = $('#ayudaWordExpediente');
        this.$info = $('#infoWordExpediente');
        this.$avisoCambios = $('#avisoCambiosWord');
        this.$guardar = $('#btnGuardarWord');
        this.$restaurar = $('#btnRestaurarWord');

        this.editor = new EditorWord($('#editorWordExpediente'), { alEditar: () => this.marcarCambios(true) });

        this.contexto = {};
        this.puedeEditar = false;
        this.cambios = false;
        this.alCambiar = null;

        this.registrarEventos();
    }

    registrarEventos() {
        this.$guardar.on('click', () => this.guardar());
        this.$restaurar.on('click', () => this.restaurar());
        this.$modal
            .on('hide.bs.modal', (e) => this.alCerrar(e))
            .on('hidden.bs.modal', () => this.limpiar());
    }

    abrir(contexto, nombre, alCambiar) {
        this.contexto = $.extend({}, contexto);
        this.alCambiar = alCambiar || null;
        this.$titulo.html('<i class="fas fa-file-word me-2"></i>').append($('<span>', { text: nombre }));
        this.$origen.text('');
        this.marcarCambios(false);
        this.$modal.modal('show');
        this.cargar();
    }

    async cargar() {
        try {
            const res = await peticiones.enviar(this.url, 'contenidoWord', this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                this.$modal.modal('hide');
                return;
            }
            this.puedeEditar = Boolean(res.datos.puedeEditar);
            this.$origen.text(res.datos.es_copia ? 'Copia propia del expediente' : 'Versión de la configuración (sin cambios propios)');
            this.pintarInfo(res.datos);
            this.$aviso.toggleClass('d-none', this.puedeEditar);
            this.$ayuda.toggleClass('d-none', !this.puedeEditar);
            this.$guardar.toggleClass('d-none', !this.puedeEditar);
            this.$restaurar.toggleClass('d-none', !this.puedeEditar || !res.datos.es_copia);
            await this.editor.mostrar(res.datos.contenido);
            this.editor.habilitar(this.puedeEditar);
            this.marcarCambios(false);
        } catch (error) {
            notificador.excepcion(error);
            this.$modal.modal('hide');
        }
    }

    titulo(texto) {
        return $('<div>', { class: 'titulo-info-word', text: texto });
    }

    dato(etiqueta, valor) {
        return $('<div>', { class: 'dato-info-word' })
            .append($('<span>', { class: 'text-muted', text: `${etiqueta}: ` }))
            .append($('<span>', { class: 'fw-semibold', text: valor }));
    }

    pintarInfo(datos) {
        const $campos = $('<div>', { class: 'd-flex flex-column gap-2' });
        datos.variables.forEach((variable) => {
            $campos.append(
                $('<div>')
                    .append($('<span>', { class: 'etiqueta-variable', text: `{{${variable.tag}}}` }))
                    .append(variable.descripcion ? $('<div>', { class: 'cfg-secundario', text: variable.descripcion }) : null)
            );
        });

        this.$info.empty()
            .append(this.titulo('Resumen del documento'))
            .append(this.dato('Documento', datos.nombre))
            .append(this.dato('Versión', datos.es_copia ? 'Copia propia del expediente' : 'Configuración (sin cambios propios)'))
            .append(this.dato('Expediente', datos.expediente))
            .append(this.dato('Vigencia fiscal', datos.vigencia))
            .append(this.titulo(`Campos que vincula (${datos.variables.length})`))
            .append(datos.variables.length > 0
                ? $campos
                : $('<div>', { class: 'cfg-secundario', text: 'Este documento aún no tiene campos asignados en la configuración.' }));
    }

    marcarCambios(hayCambios) {
        this.cambios = hayCambios;
        this.$avisoCambios.toggleClass('d-none', !hayCambios);
        this.$guardar.prop('disabled', !this.puedeEditar || !hayCambios);
    }

    notificarCambio() {
        if (typeof this.alCambiar === 'function') this.alCambiar();
    }

    async guardar() {
        const cambios = this.editor.cambiosTexto();
        if (cambios.length === 0) {
            this.marcarCambios(false);
            return;
        }

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'guardarTextoWord', $.extend({}, this.contexto, { cambios }));
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                this.$guardar.prop('disabled', false);
                return;
            }
            this.marcarCambios(false);
            await this.cargar();
            this.notificarCambio();
            if (res.datos.resultado.omitidos > 0) {
                notificador.advertencia(res.mensaje);
            } else {
                notificador.exito(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
            this.$guardar.prop('disabled', false);
        }
    }

    async restaurar() {
        const confirmado = await notificador.confirmar('¿Restaurar la versión de la configuración?', 'Se descartará la copia propia de este expediente y se perderán sus cambios.');
        if (!confirmado) return;

        try {
            const res = await peticiones.enviar(this.url, 'restaurarWord', this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.marcarCambios(false);
            await this.cargar();
            this.notificarCambio();
            notificador.exito(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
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
        this.contexto = {};
        this.$restaurar.addClass('d-none');
    }
}
