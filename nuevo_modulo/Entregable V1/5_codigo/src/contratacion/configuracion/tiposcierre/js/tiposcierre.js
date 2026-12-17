class TiposCierrePantalla {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/tiposcierre/controller/TiposCierreController.php';
        this.$modal = $('#modalCierre');
        this.$form = $('#formCierre');
        this.$id = $('#idCierre');
        this.$clase = $('#claseCierre');
        this.$aviso = $('#avisoClaseCierre');
        this.$nombre = $('#nombreCierre');
        this.$titulo = $('#tituloModalCierre');
        this.$guardar = $('#btnGuardarCierre');

        this.tabla = new TablaConfiguracion({
            selector: '#tablaCierres',
            url: this.url,
            buscador: '#buscarCierre',
            filtroEstado: '#filtroEstadoCierre',
            filtros: [{ selector: '#filtroClaseCierre', campo: 'clase_valor' }],
            conteo: '#conteoCierres',
            columnas: [
                { data: 'id', visible: false },
                { data: 'codigo', type: 'html' },
                { data: 'clase' },
                { data: 'nombre' },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
    }

    registrarEventos() {
        $('#btnNuevoCierre').on('click', () => this.abrirModal());
        this.$modal.on('shown.bs.modal', () => this.$nombre.trigger('focus'));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        $('#tablaCierres')
            .on('click', '.btnEditarCierre', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoCierre', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
    }

    limpiarFormulario() {
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$clase.val('').prop('disabled', false);
        this.$aviso.addClass('d-none');
    }

    abrirModal(tipo = null) {
        this.limpiarFormulario();
        this.$titulo
            .empty()
            .append($('<i>', { class: tipo ? 'fas fa-pencil-alt me-2' : 'fas fa-plus-circle me-2' }))
            .append($('<span>', { text: tipo ? 'Editar Tipo de Cierre' : 'Nuevo Tipo de Cierre' }));

        if (tipo) {
            this.$id.val(tipo.id);
            this.$clase.val(tipo.clase).prop('disabled', true);
            this.$aviso.removeClass('d-none');
            this.$nombre.val(tipo.nombre);
        }
        selects.refrescar(this.$clase);
        this.$modal.modal('show');
    }

    validarCampo($campo, mensaje) {
        if ($.trim($campo.val()) === '') {
            $campo.addClass('is-invalid').trigger('focus');
            notificador.advertencia(mensaje);
            return false;
        }
        return true;
    }

    async guardar() {
        this.$form.find('.is-invalid').removeClass('is-invalid');
        if (!this.validarCampo(this.$clase, '¡Seleccione la clase!')) return;
        if (!this.validarCampo(this.$nombre, '¡El nombre es obligatorio!')) return;

        const datos = {
            id: Number(this.$id.val()),
            clase: this.$clase.val(),
            nombre: $.trim(this.$nombre.val()),
        };
        const accion = datos.id > 0 ? 'actualizar' : 'guardar';

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, accion, datos);
            if (res.success) {
                this.$modal.modal('hide');
                this.tabla.recargar();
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
                notificador.advertencia('El tipo de cierre está inactivo. Actívelo para poder editarlo.');
            } else if (res.success) {
                this.abrirModal(res.datos);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async cambiarEstado(id, estado) {
        const confirmado = await notificador.confirmar(
            estado === 1 ? '¿Desea activar el tipo de cierre?' : '¿Desea inactivar el tipo de cierre?',
            estado === 1 ? 'Volverá a ofrecerse al radicar terminaciones y liquidaciones.' : 'Dejará de ofrecerse al radicar; las novedades ya radicadas conservan su tipo.'
        );
        if (!confirmado) return;

        try {
            const res = await peticiones.enviar(this.url, 'cambiarEstado', { id, estado });
            if (res.success) {
                this.tabla.recargar();
                notificador.exito(res.mensaje);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }
}

$(() => new TiposCierrePantalla());
