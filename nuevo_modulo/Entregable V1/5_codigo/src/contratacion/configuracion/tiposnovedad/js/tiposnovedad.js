class TiposNovedadPantalla {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/tiposnovedad/controller/TiposNovedadController.php';
        this.$modal = $('#modalTipo');
        this.$form = $('#formTipo');
        this.$id = $('#idTipo');
        this.$nombre = $('#nombreTipo');
        this.$descripcion = $('#descripcionTipo');
        this.$documento = $('#documentoTipo');
        this.$clase = $('#claseTipo');
        this.$grupoSolicita = $('#grupoSolicita');
        this.$prorroga = $('#prorrogaTipo');
        this.$adicion = $('#adicionTipo');
        this.$aviso = $('#avisoConNovedades');
        this.$titulo = $('#tituloModalTipo');
        this.$guardar = $('#btnGuardarTipo');

        this.tabla = new TablaConfiguracion({
            selector: '#tablaTipos',
            url: this.url,
            buscador: '#buscarTipo',
            filtroEstado: '#filtroEstadoTipo',
            conteo: '#conteoTipos',
            columnas: [
                { data: 'id', visible: false },
                { data: 'codigo', type: 'html' },
                { data: 'nombre' },
                { data: 'documento' },
                { data: 'pide', orderable: false, searchable: false },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
    }

    registrarEventos() {
        $('#btnNuevoTipo').on('click', () => this.abrirModal());
        this.$modal.on('shown.bs.modal', () => this.$nombre.trigger('focus'));
        this.$clase.on('change', () => this.mostrarSolicita());
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        $('#tablaTipos')
            .on('click', '.btnEditarTipo', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoTipo', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
    }

    limpiarFormulario() {
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$documento.prop('disabled', false);
        this.$clase.val('GENERAL').prop('disabled', false);
        this.mostrarSolicita();
        this.$prorroga.prop('disabled', false);
        this.$adicion.prop('disabled', false);
        this.$aviso.addClass('d-none');
    }

    mostrarSolicita() {
        const general = this.$clase.val() === 'GENERAL';
        this.$grupoSolicita.toggleClass('d-none', !general);
        if (!general) {
            this.$prorroga.prop('checked', false);
            this.$adicion.prop('checked', false);
        }
    }

    async cargarDocumentos(id) {
        const res = await peticiones.enviar(this.url, 'catalogos', { id });
        this.$documento.empty().append($('<option>', { value: '', text: '' }));
        if (res.success) {
            res.datos.documentos.forEach((doc) => {
                this.$documento.append($('<option>', { value: doc.id, text: doc.nombre }));
            });
        }
        return res.success ? res.datos.documentos.length : 0;
    }

    async abrirModal(tipo = null) {
        this.limpiarFormulario();
        this.$titulo
            .empty()
            .append($('<i>', { class: tipo ? 'fas fa-pencil-alt me-2' : 'fas fa-plus-circle me-2' }))
            .append($('<span>', { text: tipo ? 'Editar Tipo de Novedad' : 'Nuevo Tipo de Novedad' }));

        try {
            const cantidad = await this.cargarDocumentos(tipo ? Number(tipo.id) : 0);
            if (!tipo && cantidad === 0) {
                notificador.advertencia('No hay documentos de la Fase IV disponibles. Cree uno en Configuración › Documentos y vuelva a intentar.');
                return;
            }
        } catch (error) {
            notificador.excepcion(error);
            return;
        }

        if (tipo) {
            this.$id.val(tipo.id);
            this.$nombre.val(tipo.nombre);
            this.$descripcion.val(tipo.descripcion || '');
            this.$documento.val(String(tipo.id_documento));
            this.$clase.val(tipo.clase || 'GENERAL');
            this.mostrarSolicita();
            this.$prorroga.prop('checked', Number(tipo.pide_prorroga) === 1);
            this.$adicion.prop('checked', Number(tipo.pide_adicion) === 1);
            if (tipo.tiene_novedades) {
                this.$documento.prop('disabled', true);
                this.$clase.prop('disabled', true);
                this.$prorroga.prop('disabled', true);
                this.$adicion.prop('disabled', true);
                this.$aviso.removeClass('d-none');
            }
        }
        selects.refrescar(this.$documento);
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
        if (!this.validarCampo(this.$nombre, '¡El nombre es obligatorio!')) return;
        if (!this.validarCampo(this.$documento, '¡Seleccione el documento de la minuta!')) return;

        const datos = {
            id: Number(this.$id.val()),
            nombre: $.trim(this.$nombre.val()),
            descripcion: $.trim(this.$descripcion.val()),
            id_documento: Number(this.$documento.val()),
            clase: this.$clase.val(),
            pide_prorroga: this.$prorroga.is(':checked') ? 1 : 0,
            pide_adicion: this.$adicion.is(':checked') ? 1 : 0,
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
                notificador.advertencia('El tipo de novedad está inactivo. Actívelo para poder editarlo.');
            } else if (res.success) {
                await this.abrirModal(res.datos);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async cambiarEstado(id, estado) {
        const confirmado = await notificador.confirmar(
            estado === 1 ? '¿Desea activar el tipo de novedad?' : '¿Desea inactivar el tipo de novedad?',
            estado === 1 ? 'Volverá a estar disponible al radicar novedades.' : 'Dejará de ofrecerse al radicar novedades; las ya radicadas no cambian.'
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

$(() => new TiposNovedadPantalla());
