class CategoriasPantalla {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/categorias/controller/CategoriasController.php';
        this.$modal = $('#modalCategoria');
        this.$form = $('#formCategoria');
        this.$id = $('#idCategoria');
        this.$nombre = $('#nombreCategoria');
        this.$descripcion = $('#descripcionCategoria');
        this.$titulo = $('#tituloModalCategoria');
        this.$guardar = $('#btnGuardarCategoria');

        this.tabla = new TablaConfiguracion({
            selector: '#tablaCategorias',
            url: this.url,
            buscador: '#buscarCategoria',
            filtroEstado: '#filtroEstadoCategoria',
            conteo: '#conteoCategorias',
            columnas: [
                { data: 'id', visible: false },
                { data: 'nombre' },
                { data: 'descripcion' },
                { data: 'variables', className: 'text-center', orderable: false, searchable: false },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
    }

    registrarEventos() {
        $('#btnNuevaCategoria').on('click', () => this.abrirModal());
        this.$modal.on('shown.bs.modal', () => this.$nombre.trigger('focus'));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        $('#tablaCategorias')
            .on('click', '.btnEditarCategoria', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoCategoria', (e) => {
                const $boton = $(e.currentTarget);
                const fila = this.tabla.tabla.row($boton.closest('tr')).data() || {};
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')), Number(fila.variables_activas || 0));
            });
    }

    recargarTabla() {
        this.tabla.recargar();
    }

    abrirModal(categoria = null) {
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$titulo.html(categoria ? '<i class="fas fa-pencil-alt me-2"></i>Editar Categoría' : '<i class="fas fa-plus-circle me-2"></i>Nueva Categoría');
        if (categoria) {
            this.$id.val(categoria.id);
            this.$nombre.val(categoria.nombre);
            this.$descripcion.val(categoria.descripcion || '');
        }
        this.$modal.modal('show');
    }

    async guardar() {
        this.$form.find('.is-invalid').removeClass('is-invalid');
        if ($.trim(this.$nombre.val()) === '') {
            this.$nombre.addClass('is-invalid').trigger('focus');
            notificador.advertencia('¡El nombre es obligatorio!');
            return;
        }

        const datos = {
            id: Number(this.$id.val()),
            nombre: $.trim(this.$nombre.val()),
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
                notificador.advertencia('La categoría está inactiva. Actívela para poder editarla.');
            } else if (res.success) {
                this.abrirModal(res.datos);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async cambiarEstado(id, estado, variablesActivas) {
        let texto = 'La categoría quedará disponible nuevamente.';
        if (estado === 0) {
            texto = variablesActivas > 0
                ? `Tiene ${variablesActivas} variable(s) activa(s). Conservarán la categoría, pero ya no se podrá elegir para variables nuevas.`
                : 'La categoría dejará de ofrecerse para variables nuevas.';
        }

        const confirmado = await notificador.confirmar(
            estado === 1 ? '¿Desea activar la categoría?' : '¿Desea inactivar la categoría?',
            texto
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

$(() => new CategoriasPantalla());
