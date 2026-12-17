class EsquemasPantalla {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/esquemas/controller/EsquemasController.php';

        this.$modal = $('#modalEsquema');
        this.$form = $('#formEsquema');
        this.$id = $('#idEsquema');
        this.$codigo = $('#codigoEsquema');
        this.$grupoCodigo = $('#grupoCodigoEsquema');
        this.$avisoCodigo = $('#avisoCodigoEsquema');
        this.$nombre = $('#nombreEsquema');
        this.$descripcion = $('#descripcionEsquema');
        this.$titulo = $('#tituloModalEsquema');
        this.$guardar = $('#btnGuardarEsquema');

        this.$modalDuplicar = $('#modalDuplicar');
        this.$formDuplicar = $('#formDuplicar');
        this.$idOrigen = $('#idOrigenDuplicar');
        this.$origen = $('#origenDuplicar');
        this.$vigenciaDuplicar = $('#vigenciaDuplicar');
        this.$nombreDuplicar = $('#nombreDuplicar');
        this.$botonDuplicar = $('#btnDuplicarEsquema');

        this.vigenciaActual = 0;

        this.tabla = new TablaConfiguracion({
            selector: '#tablaEsquemas',
            url: this.url,
            buscador: '#buscarEsquema',
            filtroEstado: '#filtroEstadoEsquema',
            conteo: '#conteoEsquemas',
            orden: [[1, 'asc']],
            columnas: [
                { data: 'id', visible: false },
                { data: 'codigo', type: 'html' },
                { data: 'nombre' },
                { data: 'modalidades', className: 'text-center' },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
        this.cargarCatalogos();
    }

    registrarEventos() {
        $('#btnNuevoEsquema').on('click', () => this.abrirModal());
        this.$modal.on('shown.bs.modal', () => this.$nombre.trigger('focus'));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        this.$formDuplicar.on('submit', (e) => {
            e.preventDefault();
            this.duplicar();
        });
        $('#tablaEsquemas')
            .on('click', '.btnEditarEsquema', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnDuplicarEsquema', (e) => this.abrirDuplicar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoEsquema', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
    }

    recargarTabla() {
        this.tabla.recargar();
    }

    async cargarCatalogos() {
        try {
            const res = await peticiones.enviar(this.url, 'catalogos');
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const { vigencias, vigencia } = res.datos;
            this.vigenciaActual = vigencia;
            this.$vigenciaDuplicar.empty();
            vigencias.forEach((v) => this.$vigenciaDuplicar.append($('<option>', { value: v.id, text: v.anio })));
            selects.refrescar(this.$vigenciaDuplicar);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    marcarInvalido($campo, mensaje) {
        $campo.addClass('is-invalid').trigger('focus');
        notificador.advertencia(mensaje);
        return false;
    }

    validar($nombre, $form) {
        $form.find('.is-invalid').removeClass('is-invalid');
        if ($.trim($nombre.val()) === '') return this.marcarInvalido($nombre, '¡El nombre es obligatorio!');
        return true;
    }

    abrirModal(esquema = null) {
        this.$form.trigger('reset');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$id.val(esquema ? esquema.id : '0');
        this.$titulo.html(esquema ? '<i class="fas fa-pencil-alt me-2"></i>Editar Esquema' : '<i class="fas fa-plus-circle me-2"></i>Nuevo Esquema');
        this.$grupoCodigo.toggleClass('d-none', !esquema);
        this.$avisoCodigo.toggleClass('d-none', Boolean(esquema));
        if (esquema) {
            this.$codigo.val(esquema.codigo);
            this.$nombre.val(esquema.nombre);
            this.$descripcion.val(esquema.descripcion || '');
        }
        this.$modal.modal('show');
    }

    async guardar() {
        if (!this.validar(this.$nombre, this.$form)) return;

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

    async obtener(id) {
        const res = await peticiones.enviar(this.url, 'obtener', { id });
        if (!res.success) {
            notificador.advertencia(res.mensaje);
            return null;
        }
        return res.datos;
    }

    async editar(id) {
        try {
            const esquema = await this.obtener(id);
            if (!esquema) return;
            if (Number(esquema.estado) !== 1) {
                notificador.advertencia('El esquema está inactivo. Actívelo para poder editarlo.');
                return;
            }
            this.abrirModal(esquema);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async abrirDuplicar(id) {
        try {
            const esquema = await this.obtener(id);
            if (!esquema) return;
            this.$formDuplicar.trigger('reset');
            this.$formDuplicar.find('.is-invalid').removeClass('is-invalid');
            this.$idOrigen.val(esquema.id);
            this.$origen.text(`${esquema.codigo} - ${esquema.nombre} · Vigencia ${esquema.vigencia}`);
            this.$vigenciaDuplicar.val(String(this.vigenciaActual)).trigger('change');
            this.$nombreDuplicar.val(`${esquema.nombre} (copia)`.slice(0, 150));
            this.$modalDuplicar.modal('show');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async duplicar() {
        if (!this.$vigenciaDuplicar.val()) {
            this.marcarInvalido(this.$vigenciaDuplicar, '¡Seleccione la vigencia destino!');
            return;
        }
        if (!this.validar(this.$nombreDuplicar, this.$formDuplicar)) return;

        const datos = {
            id: Number(this.$idOrigen.val()),
            id_vigencia: Number(this.$vigenciaDuplicar.val()),
            nombre: $.trim(this.$nombreDuplicar.val()),
        };

        this.$botonDuplicar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'duplicar', datos);
            if (res.success) {
                this.$modalDuplicar.modal('hide');
                this.recargarTabla();
                notificador.exito(res.mensaje);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$botonDuplicar.prop('disabled', false);
        }
    }

    async cambiarEstado(id, estado) {
        const confirmado = await notificador.confirmar(
            estado === 1 ? '¿Desea activar el esquema?' : '¿Desea inactivar el esquema?',
            estado === 1 ? 'El esquema y sus modalidades quedarán disponibles nuevamente.' : 'Sus modalidades dejarán de estar disponibles para configurar.'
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

$(() => new EsquemasPantalla());
