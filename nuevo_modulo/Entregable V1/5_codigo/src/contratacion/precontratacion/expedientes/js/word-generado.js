class WordGenerado {
    constructor(url) {
        this.url = url;
        this.$modal = $('#modalWordGenerado');
        this.$titulo = $('#tituloWordGenerado');
        this.$origen = $('#origenWordGenerado');
        this.$info = $('#infoWordGenerado');
        this.$aviso = $('#avisoWordGenerado');
        this.$textoAviso = $('#textoAvisoWordGenerado');
        this.$liberar = $('#btnLiberarWordGenerado');
        this.$ayuda = $('#ayudaWordGenerado');
        this.$grupoNota = $('#grupoNotaWordGenerado');
        this.$nota = $('#notaWordGenerado');
        this.$avisoCambios = $('#avisoCambiosWordGenerado');
        this.$guardar = $('#btnGuardarWordGenerado');
        this.$pestanaResumen = $('#pestanaResumenGenerado');
        this.$pestanaTraza = $('#pestanaTrazaGenerado');
        this.$recargarTraza = $('#btnRecargarTrazaGenerado');
        this.$listaTraza = $('#listaTrazaGenerado');
        this.$vacioTraza = $('#vacioTrazaGenerado');

        this.editor = new EditorWord($('#editorWordGenerado'), { alEditar: () => this.marcarCambios(true) });

        this.contexto = {};
        this.token = '';
        this.datos = null;
        this.versionVigente = 0;
        this.editable = false;
        this.reserva = false;
        this.cambios = false;
        this.huboCambios = false;
        this.alCambiar = null;
        this.temporizador = null;

        this.registrarEventos();
    }

    registrarEventos() {
        this.$guardar.on('click', () => this.guardar());
        this.$liberar.on('click', () => this.liberarAjena());
        this.$recargarTraza.on('click', () => this.cargarTrazabilidad());
        this.$pestanaTraza.on('shown.bs.tab', () => this.cargarTrazabilidad());
        this.$listaTraza.on('click', '.btnVerVersion', (e) => this.cargar(Number($(e.currentTarget).data('version'))));
        this.$listaTraza.on('click', '.btnVigenteVersion', () => this.cargar(0));
        this.$listaTraza.on('click', '.btnDescargarVersion', (e) => this.descargarVersion(Number($(e.currentTarget).data('version'))));
        this.$listaTraza.on('click', '.btnRestaurarVersion', (e) => this.restaurar(Number($(e.currentTarget).data('version'))));
        this.$listaTraza.on('click', '.btnDetalleVersion', (e) => {
            const $detalle = $(e.currentTarget).siblings('.detalle-version');
            const visible = $detalle.toggleClass('d-none').hasClass('d-none') === false;
            $(e.currentTarget).text(visible ? 'Ocultar detalle' : 'Ver detalle');
        });
        this.$modal
            .on('hide.bs.modal', (e) => this.alCerrar(e))
            .on('hidden.bs.modal', () => this.limpiar());
    }

    generarToken() {
        const bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
    }

    abrir(contexto, nombre, alCambiar) {
        this.contexto = $.extend({}, contexto);
        this.token = this.generarToken();
        this.alCambiar = alCambiar || null;
        this.huboCambios = false;
        this.reserva = false;
        this.$titulo.html('<i class="fas fa-file-word me-2"></i>').append($('<span>', { text: nombre }));
        this.$origen.text('');
        this.$nota.val('');
        this.marcarCambios(false);
        this.$modal.modal('show');
        this.cargar(0);
    }

    async cargar(version) {
        try {
            const res = await peticiones.enviar(this.url, 'contenidoGenerado', $.extend({}, this.contexto, { token: this.token, version }));
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                if (!this.datos) this.$modal.modal('hide');
                return;
            }
            this.datos = res.datos;
            if (res.datos.es_vigente) this.versionVigente = res.datos.version;
            this.editable = Boolean(res.datos.editable);
            this.reserva = this.reserva || this.editable;
            this.$origen.text(this.textoOrigen(res.datos));
            this.pintarInfo(res.datos);
            this.pintarAviso(res.datos);
            this.$ayuda.toggleClass('d-none', !this.editable);
            this.$grupoNota.toggleClass('d-none', !this.reserva);
            this.$guardar.toggleClass('d-none', !this.editable);
            await this.editor.mostrar(res.datos.contenido);
            this.editor.habilitar(this.editable);
            this.marcarCambios(false);
            this.iniciarRenovacion(res.datos.minutos);
            if (this.$pestanaTraza.hasClass('active')) this.cargarTrazabilidad();
        } catch (error) {
            notificador.excepcion(error);
            if (!this.datos) this.$modal.modal('hide');
        }
    }

    textoOrigen(datos) {
        const origenes = { EMISION: 'Versión emitida', CORRECCION: 'Regenerada por corrección de datos', EDICION: 'Editada manualmente' };
        return `Versión ${datos.version} · ${origenes[datos.origen] || datos.origen}${datos.es_vigente ? ' · vigente' : ''}`;
    }

    pintarAviso(datos) {
        const mostrar = !datos.editable && datos.motivo !== '';
        this.$aviso.toggleClass('d-none', !mostrar).toggleClass('d-flex', mostrar);
        this.$textoAviso.text(datos.motivo);
        this.$liberar.toggleClass('d-none', !(datos.bloqueo && datos.puede_liberar));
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
        const $faltantes = $('<div>', { class: 'd-flex flex-wrap gap-1' });
        datos.faltantes.forEach((tag) => $faltantes.append($('<span>', { class: 'etiqueta-variable', text: `{{${tag}}}` })));

        this.$info.empty()
            .append(this.titulo('Resumen del documento'))
            .append(this.dato('Documento', datos.nombre))
            .append(this.dato('Contrato', datos.contrato))
            .append(this.dato('Contratista', datos.contratista))
            .append(this.dato('Expediente', datos.expediente))
            .append(this.dato('Versión', String(datos.version)))
            .append(this.titulo(`Campos sin valor (${datos.faltantes.length})`))
            .append(datos.faltantes.length > 0 ? $faltantes : $('<div>', { class: 'cfg-secundario', text: 'El documento no tiene campos pendientes.' }));
    }

    marcarCambios(hayCambios) {
        this.cambios = hayCambios;
        this.$avisoCambios.toggleClass('d-none', !hayCambios);
        this.$guardar.prop('disabled', !this.editable || !hayCambios);
    }

    iniciarRenovacion(minutos) {
        this.detenerRenovacion();
        if (!this.reserva) return;
        const intervalo = Math.max(1, Math.floor(Number(minutos) / 2)) * 60 * 1000;
        this.temporizador = window.setInterval(() => this.renovar(), intervalo);
    }

    detenerRenovacion() {
        if (this.temporizador !== null) {
            window.clearInterval(this.temporizador);
            this.temporizador = null;
        }
    }

    async renovar() {
        try {
            const res = await peticiones.enviar(this.url, 'renovarGenerado', this.contexto, false);
            if (res.success) return;
            this.detenerRenovacion();
            this.reserva = false;
            this.editable = false;
            this.editor.habilitar(false);
            this.$guardar.addClass('d-none');
            this.$grupoNota.addClass('d-none');
            this.pintarAviso({ editable: false, motivo: 'Perdió la reserva del documento: cierre y vuelva a abrirlo para seguir editando.', bloqueo: null, puede_liberar: false });
            notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    leerNota() {
        const nota = $.trim(this.$nota.val());
        if (nota.length < 10 || nota.length > 500) {
            notificador.advertencia('La nota de la edición debe tener entre 10 y 500 caracteres.');
            this.$nota.trigger('focus');
            return null;
        }
        return nota;
    }

    async guardar() {
        const cambios = this.editor.cambiosTexto();
        if (cambios.length === 0) {
            this.marcarCambios(false);
            return;
        }
        const nota = this.leerNota();
        if (nota === null) return;

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'guardarGenerado', $.extend({}, this.contexto, { token: this.token, version_base: this.versionVigente, nota, cambios }));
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

    async cargarTrazabilidad() {
        this.$recargarTraza.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'trazabilidadGenerado', this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.pintarTrazabilidad(res.datos);
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$recargarTraza.prop('disabled', false);
        }
    }

    etiquetaAccion(version) {
        if (version.accion === 'RESTAURACION') return version.version_origen ? `Restauración de la v${version.version_origen}` : 'Restauración';
        if (version.accion === 'EDICION') return 'Edición manual';
        if (version.accion === 'CORRECCION') return 'Corrección de datos';
        return 'Emisión';
    }

    boton(clase, version, icono, texto) {
        return $('<button>', { type: 'button', class: `btn btn-outline-sofia btn-sm py-0 ${clase}`, 'data-version': version, title: texto })
            .append($('<i>', { class: `fas ${icono}` }));
    }

    pintarTrazabilidad(versiones) {
        this.$listaTraza.empty();
        this.$vacioTraza.toggleClass('d-none', versiones.length > 0);

        versiones.forEach((version) => {
            const $tarjeta = $('<div>', { class: `version-traza${version.vigente ? ' vigente' : ''}` });
            $tarjeta.append($('<div>', { class: 'd-flex justify-content-between gap-2' })
                .append($('<span>', { class: 'fw-semibold', text: `v${version.version} · ${this.etiquetaAccion(version)}` }))
                .append(version.vigente ? $('<span>', { class: 'badge bg-success-subtle text-success-emphasis', text: 'Vigente' }) : null));
            $tarjeta.append($('<div>', { class: 'cfg-secundario', text: `${version.usuario} · ${version.fecha}` }));
            if (version.nota) $tarjeta.append($('<div>', { class: 'small', text: version.nota }));

            const $acciones = $('<div>', { class: 'd-flex flex-wrap gap-1 mt-1' });
            $acciones.append(version.vigente ? this.boton('btnVigenteVersion', version.version, 'fa-eye', 'Ver la versión vigente') : this.boton('btnVerVersion', version.version, 'fa-eye', 'Ver esta versión'));
            $acciones.append(this.boton('btnDescargarVersion', version.version, 'fa-download', 'Descargar esta versión'));
            if (this.reserva && !version.vigente) $acciones.append(this.boton('btnRestaurarVersion', version.version, 'fa-undo', 'Restaurar esta versión como una nueva'));
            $tarjeta.append($acciones);

            if (version.detalle && Array.isArray(version.detalle.detalle) && version.detalle.detalle.length > 0) {
                const $detalle = $('<div>', { class: 'detalle-version d-none' });
                version.detalle.detalle.forEach((cambio) => {
                    $detalle
                        .append($('<div>', { class: 'antes', text: cambio.antes }))
                        .append($('<div>', { class: 'despues', text: cambio.despues }));
                });
                $tarjeta
                    .append($('<button>', { type: 'button', class: 'btn btn-link btn-sm p-0 mt-1 btnDetalleVersion', text: 'Ver detalle' }))
                    .append($detalle);
            }

            this.$listaTraza.append($tarjeta);
        });
    }

    async descargarVersion(version) {
        try {
            const res = await peticiones.descargar(this.url, 'descargarVersionGenerado', $.extend({}, this.contexto, { version }));
            if (!res.success) notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async restaurar(version) {
        const nota = this.leerNota();
        if (nota === null) return;
        const aceptado = await notificador.confirmar(`¿Restaurar la versión ${version}?`, 'Se creará una versión nueva con ese contenido; no se borra nada del historial.');
        if (!aceptado) return;

        try {
            const res = await peticiones.enviar(this.url, 'restaurarGenerado', $.extend({}, this.contexto, { token: this.token, version, version_base: this.versionVigente, nota }));
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.huboCambios = true;
            this.$nota.val('');
            await this.cargar(0);
            notificador.exito(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async liberarAjena() {
        const aceptado = await notificador.confirmar('¿Liberar la reserva?', 'La otra persona perderá la edición en curso y no podrá guardar sus cambios.');
        if (!aceptado) return;

        try {
            const res = await peticiones.enviar(this.url, 'forzarLiberarGenerado', this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            await this.cargar(0);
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

    async limpiar() {
        this.detenerRenovacion();
        const liberar = this.reserva;
        const contexto = $.extend({}, this.contexto, { token: this.token });
        const huboCambios = this.huboCambios;
        const alCambiar = this.alCambiar;

        this.editor.vaciar();
        this.$listaTraza.empty();
        this.$pestanaResumen.tab('show');
        this.$aviso.addClass('d-none').removeClass('d-flex');
        this.$grupoNota.addClass('d-none');
        this.$guardar.addClass('d-none');
        this.datos = null;
        this.reserva = false;
        this.editable = false;
        this.contexto = {};

        try {
            if (liberar) await peticiones.enviar(this.url, 'liberarGenerado', contexto);
        } catch (error) {
            notificador.excepcion(error);
        }
        if (huboCambios && typeof alCambiar === 'function') alCambiar();
    }
}
