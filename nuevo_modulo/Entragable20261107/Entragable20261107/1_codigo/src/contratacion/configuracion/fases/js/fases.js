class FasesPantalla {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/fases/controller/FasesController.php';
        this.$modal = $('#modalFase');
        this.$form = $('#formFase');
        this.$id = $('#idFase');
        this.$codigo = $('#codigoFase');
        this.$orden = $('#ordenFase');
        this.$nombre = $('#nombreFase');
        this.$titulo = $('#tituloModalFase');
        this.$guardar = $('#btnGuardarFase');

        this.tabla = new TablaConfiguracion({
            selector: '#tablaFases',
            url: this.url,
            buscador: '#buscarFase',
            filtroEstado: '#filtroEstadoFase',
            conteo: '#conteoFases',
            columnas: [
                { data: 'id', visible: false },
                { data: 'orden', className: 'text-center' },
                { data: 'codigo', type: 'html' },
                { data: 'nombre' },
                { data: 'documentos', className: 'text-center' },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
    }

    registrarEventos() {
        $('#btnNuevaFase').on('click', () => this.abrirModal());
        this.$modal.on('shown.bs.modal', () => this.$codigo.trigger('focus'));
        this.$codigo.on('input', () => this.$codigo.val(this.$codigo.val().toUpperCase().replace(/\s+/g, '')));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        $('#tablaFases')
            .on('click', '.btnEditarFase', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoFase', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
    }

    recargarTabla() {
        this.tabla.recargar();
    }

    abrirModal(fase = null) {
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$titulo.html(fase ? '<i class="fas fa-pencil-alt me-2"></i>Editar Fase' : '<i class="fas fa-plus-circle me-2"></i>Nueva Fase');
        if (fase) {
            this.$id.val(fase.id);
            this.$codigo.val(fase.codigo);
            this.$orden.val(fase.orden);
            this.$nombre.val(fase.nombre);
        }
        this.$modal.modal('show');
    }

    marcarInvalido($campo, mensaje) {
        $campo.addClass('is-invalid').trigger('focus');
        notificador.advertencia(mensaje);
        return false;
    }

    validarFormulario() {
        this.$form.find('.is-invalid').removeClass('is-invalid');
        if ($.trim(this.$codigo.val()) === '') return this.marcarInvalido(this.$codigo, '¡El código es obligatorio!');
        const orden = Number(this.$orden.val());
        if (!Number.isInteger(orden) || orden < 1) return this.marcarInvalido(this.$orden, '¡El orden debe ser un número mayor a 0!');
        if ($.trim(this.$nombre.val()) === '') return this.marcarInvalido(this.$nombre, '¡El nombre es obligatorio!');
        return true;
    }

    async guardar() {
        if (!this.validarFormulario()) return;

        const datos = {
            id: Number(this.$id.val()),
            codigo: $.trim(this.$codigo.val()),
            orden: Number(this.$orden.val()),
            nombre: $.trim(this.$nombre.val()),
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
                notificador.advertencia('La fase está inactiva. Actívela para poder editarla.');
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
            estado === 1 ? '¿Desea activar la fase?' : '¿Desea inactivar la fase?',
            estado === 1 ? 'La fase quedará disponible nuevamente.' : 'La fase y sus documentos dejarán de ofrecerse en nuevos paquetes.'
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

$(() => new FasesPantalla());
