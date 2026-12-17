class ZonasPantalla {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/zonas/controller/ZonasController.php';
        this.$modal = $('#modalZona');
        this.$form = $('#formZona');
        this.$id = $('#idZona');
        this.$codigo = $('#codigoZona');
        this.$descripcion = $('#descripcionZona');
        this.$titulo = $('#tituloModalZona');
        this.$guardar = $('#btnGuardarZona');

        this.tabla = new TablaConfiguracion({
            selector: '#tablaZonas',
            url: this.url,
            buscador: '#buscarZona',
            filtroEstado: '#filtroEstadoZona',
            conteo: '#conteoZonas',
            columnas: [
                { data: 'id', visible: false },
                { data: 'codigo', type: 'html' },
                { data: 'descripcion' },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
    }

    registrarEventos() {
        $('#btnNuevaZona').on('click', () => this.abrirModal());
        this.$codigo.on('input', () => this.$codigo.val(this.$codigo.val().toUpperCase().replace(/\s+/g, '')));
        this.$modal.on('shown.bs.modal', () => this.$codigo.trigger('focus'));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        $('#tablaZonas')
            .on('click', '.btnEditarZona', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoZona', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
    }

    recargarTabla() {
        this.tabla.recargar();
    }

    limpiarFormulario() {
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
    }

    abrirModal(zona = null) {
        this.limpiarFormulario();
        this.$titulo.html(zona ? '<i class="fas fa-pencil-alt me-2"></i>Editar Zona' : '<i class="fas fa-plus-circle me-2"></i>Nueva Zona');
        if (zona) {
            this.$id.val(zona.id);
            this.$codigo.val(zona.codigo);
            this.$descripcion.val(zona.descripcion);
        }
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
        if (!this.validarCampo(this.$codigo, '¡El código es obligatorio!')) return;
        if (!this.validarCampo(this.$descripcion, '¡La descripción es obligatoria!')) return;

        const datos = {
            id: Number(this.$id.val()),
            codigo: $.trim(this.$codigo.val()),
            descripcion: $.trim(this.$descripcion.val()),
        };
        const accion = datos.id > 0 ? 'actualizar' : 'guardar';

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, accion, datos);
            if (res.success) {
                this.$modal.modal('hide');
                this.recargarTabla();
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
                notificador.advertencia('La zona está inactiva. Actívela para poder editarla.');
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
            estado === 1 ? '¿Desea activar la zona?' : '¿Desea inactivar la zona?',
            estado === 1 ? 'La zona quedará disponible nuevamente.' : 'La zona dejará de estar disponible.'
        );
        if (!confirmado) return;

        try {
            const res = await peticiones.enviar(this.url, 'cambiarEstado', { id, estado });
            if (res.success) {
                this.recargarTabla();
                notificador.exito(res.mensaje);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }
}

$(() => new ZonasPantalla());
