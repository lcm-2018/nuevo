class TiposServicioPantalla {
    constructor(url) {
        this.url = url;
        this.$modal = $('#modalTiposServicio');
        this.$cuerpo = $('#cuerpoTiposServicio');
        this.$vacio = $('#vacioTiposServicio');
        this.$form = $('#formTipoServicio');
        this.$id = $('#idTipoServicio');
        this.$codigo = $('#codigoTipoServicio');
        this.$nombre = $('#nombreTipoServicio');
        this.$guardar = $('#btnGuardarTipoServicio');
        this.$nuevo = $('#btnNuevoTipoServicio');

        this.alCambiar = null;
        this.huboCambios = false;

        this.registrarEventos();
    }

    registrarEventos() {
        new DobleClicFila(this.$cuerpo.closest('table'));
        this.$nuevo.on('click', () => this.abrirFormulario(null));
        $('#btnCancelarTipoServicio').on('click', () => this.cerrarFormulario());
        this.$codigo.on('input', () => this.$codigo.val(this.$codigo.val().toUpperCase().replace(/\s+/g, '')));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        this.$cuerpo
            .on('click', '.btnEditarTipoServicio', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoTipoServicio', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
        this.$modal.on('hidden.bs.modal', () => {
            this.cerrarFormulario();
            if (this.huboCambios && typeof this.alCambiar === 'function') this.alCambiar();
            this.huboCambios = false;
        });
    }

    abrir(alCambiar) {
        this.alCambiar = alCambiar || null;
        this.huboCambios = false;
        this.cerrarFormulario();
        this.$modal.modal('show');
        this.cargar();
    }

    async cargar() {
        try {
            const res = await peticiones.enviar(this.url, 'listar');
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.$nuevo.toggleClass('d-none', !res.datos.puedeCrear);
            this.pintar(res.datos.tipos, res.datos.puedeModificar);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    pintar(tipos, puedeModificar) {
        this.$cuerpo.empty();
        this.$vacio.toggleClass('d-none', tipos.length > 0);

        tipos.forEach((t) => {
            const activo = Number(t.estado) === 1;
            const $acciones = $('<div>', { class: 'text-center text-nowrap cfg-acciones' });

            if (puedeModificar) {
                $acciones.append(
                    $('<button>', { type: 'button', class: 'btn btn-editar me-1 btnEditarTipoServicio', 'data-id': t.id, 'data-principal': activo ? 1 : 0, title: activo ? 'Editar (o doble clic en la fila)' : 'Inactivo: actívelo para editar', disabled: !activo })
                        .append($('<span>', { class: 'fas fa-pencil-alt' }))
                );
                $acciones.append(
                    $('<button>', { type: 'button', class: 'btn btn-estado btnEstadoTipoServicio', 'data-id': t.id, 'data-estado': activo ? 0 : 1, title: activo ? 'Inactivar' : 'Activar' })
                        .append($('<span>', { class: `fas ${activo ? 'fa-toggle-on text-success' : 'fa-toggle-off text-secondary'} fa-lg` }))
                );
            } else {
                $acciones.append($('<span>', { class: 'text-muted small', text: '—' }));
            }

            this.$cuerpo.append(
                $('<tr>')
                    .append($('<td>').append($('<span>', { class: 'badge-codigo', text: t.codigo })))
                    .append($('<td>', { class: 'fw-semibold', text: t.nombre }))
                    .append($('<td>', { class: 'text-center', text: t.perfiles }))
                    .append($('<td>', { class: 'text-center' }).append(
                        $('<span>', { class: `cfg-estado ${activo ? 'activo' : 'inactivo'}` })
                            .append($('<i>', { class: 'fas fa-circle' }))
                            .append($('<span>', { text: activo ? 'Activo' : 'Inactivo' }))
                    ))
                    .append($('<td>').append($acciones))
            );
        });
    }

    abrirFormulario(tipo) {
        this.$form.trigger('reset').find('.is-invalid').removeClass('is-invalid');
        this.$id.val(tipo ? tipo.id : '0');
        if (tipo) {
            this.$codigo.val(tipo.codigo);
            this.$nombre.val(tipo.nombre);
        }
        this.$form.removeClass('d-none');
        this.$codigo.trigger('focus');
    }

    cerrarFormulario() {
        this.$form.addClass('d-none').trigger('reset');
        this.$id.val('0');
    }

    marcarInvalido($campo, mensaje) {
        $campo.addClass('is-invalid').trigger('focus');
        notificador.advertencia(mensaje);
        return false;
    }

    validarFormulario() {
        this.$form.find('.is-invalid').removeClass('is-invalid');
        if ($.trim(this.$codigo.val()) === '') return this.marcarInvalido(this.$codigo, '¡El código es obligatorio!');
        if ($.trim(this.$nombre.val()) === '') return this.marcarInvalido(this.$nombre, '¡El nombre es obligatorio!');
        return true;
    }

    async guardar() {
        if (!this.validarFormulario()) return;

        const datos = { id: Number(this.$id.val()), codigo: $.trim(this.$codigo.val()), nombre: $.trim(this.$nombre.val()) };

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, datos.id > 0 ? 'actualizar' : 'guardar', datos);
            if (res.success) {
                this.huboCambios = true;
                this.cerrarFormulario();
                this.cargar();
                notificador.exito(res.mensaje);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$guardar.prop('disabled', false);
        }
    }

    async editar(id) {
        try {
            const res = await peticiones.enviar(this.url, 'obtener', { id });
            if (res.success && Number(res.datos.estado) !== 1) {
                notificador.advertencia('El tipo de servicio está inactivo. Actívelo para poder editarlo.');
            } else if (res.success) {
                this.abrirFormulario(res.datos);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async cambiarEstado(id, estado) {
        const confirmado = await notificador.confirmar(
            estado === 1 ? '¿Desea activar el tipo de servicio?' : '¿Desea inactivar el tipo de servicio?',
            estado === 1 ? 'Quedará disponible para los perfiles.' : 'Dejará de ofrecerse en perfiles nuevos; los perfiles que ya lo usan lo conservan.'
        );
        if (!confirmado) return;

        try {
            const res = await peticiones.enviar(this.url, 'cambiarEstado', { id, estado });
            if (res.success) {
                this.huboCambios = true;
                this.cargar();
                notificador.exito(res.mensaje);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }
}
