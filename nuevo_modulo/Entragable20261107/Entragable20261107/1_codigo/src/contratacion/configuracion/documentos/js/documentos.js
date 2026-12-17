class DocumentosPantalla {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/documentos/controller/DocumentosController.php';
        this.$modal = $('#modalDocumento');
        this.$form = $('#formDocumento');
        this.$id = $('#idDocumento');
        this.$filtroFase = $('#filtroFase');
        this.$fase = $('#faseDocumento');
        this.$orden = $('#ordenDocumento');
        this.$nombre = $('#nombreDocumento');
        this.$responsable = $('#responsableDocumento');
        this.$caracter = $('#caracterDocumento');
        this.$descripcion = $('#descripcionDocumento');
        this.$titulo = $('#tituloModalDocumento');
        this.$guardar = $('#btnGuardarDocumento');

        this.tabla = new TablaConfiguracion({
            selector: '#tablaDocumentos',
            url: this.url,
            buscador: '#buscarDocumento',
            filtroEstado: '#filtroEstadoDocumento',
            filtros: [{ selector: '#filtroFase', campo: 'id_fase' }],
            conteo: '#conteoDocumentos',
            orden: [],
            porPagina: 50,
            columnas: [
                { data: 'id', visible: false },
                { data: 'fase', orderable: false },
                { data: 'orden', className: 'text-center', orderable: false },
                { data: 'nombre', orderable: false },
                { data: 'responsable', orderable: false },
                { data: 'caracter', className: 'text-center', orderable: false },
                { data: 'uso', className: 'text-center', orderable: false, searchable: false },
                { data: 'estado', className: 'text-center', orderable: false },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
        this.cargarCatalogos();
    }

    registrarEventos() {
        $('#btnNuevoDocumento').on('click', () => this.abrirModal());
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        $('#tablaDocumentos')
            .on('click', '.btnUsosDocumento', (e) => this.verUsos(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEditarDocumento', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoDocumento', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
    }

    recargarTabla() {
        this.tabla.recargar();
    }

    llenarSelect($select, opciones, textoVacio) {
        $select.empty().append($('<option>', { value: '', text: textoVacio }));
        opciones.forEach(([valor, texto]) => $select.append($('<option>', { value: valor, text: texto })));
        selects.refrescar($select);
    }

    async cargarCatalogos() {
        try {
            const res = await peticiones.enviar(this.url, 'catalogos');
            if (!res.success) return;
            const fases = res.datos.fases.map((f) => [String(f.id), `FASE ${f.codigo} - ${f.nombre}`]);
            this.llenarSelect(this.$filtroFase, fases, 'Todas las fases');
            this.llenarSelect(this.$fase, fases, '');
            this.llenarSelect(this.$caracter, Object.entries(res.datos.caracteres), 'Sin definir');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    abrirModal(documento = null) {
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$titulo.html(documento ? '<i class="fas fa-pencil-alt me-2"></i>Editar Documento' : '<i class="fas fa-plus-circle me-2"></i>Nuevo Documento');
        this.$fase.val(documento ? String(documento.id_fase) : (this.$filtroFase.val() || '')).trigger('change');
        this.$caracter.val(documento && documento.caracter ? documento.caracter : '').trigger('change');
        if (documento) {
            this.$id.val(documento.id);
            this.$orden.val(documento.orden);
            this.$nombre.val(documento.nombre);
            this.$responsable.val(documento.responsable || '');
            this.$descripcion.val(documento.descripcion || '');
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
        if (this.$fase.val() === '') return this.marcarInvalido(this.$fase, '¡Seleccione la fase!');
        const orden = Number(this.$orden.val());
        if (!Number.isInteger(orden) || orden < 1) return this.marcarInvalido(this.$orden, '¡El orden debe ser un número mayor a 0!');
        if ($.trim(this.$nombre.val()) === '') return this.marcarInvalido(this.$nombre, '¡El nombre es obligatorio!');
        return true;
    }

    async guardar() {
        if (!this.validarFormulario()) return;

        const datos = {
            id: Number(this.$id.val()),
            id_fase: Number(this.$fase.val()),
            orden: Number(this.$orden.val()),
            nombre: $.trim(this.$nombre.val()),
            responsable: $.trim(this.$responsable.val()),
            caracter: this.$caracter.val(),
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
                notificador.advertencia('El documento está inactivo. Actívelo para poder editarlo.');
            } else if (res.success) {
                this.abrirModal(res.datos);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async consultarUsos(id) {
        const res = await peticiones.enviar(this.url, 'usos', { id });
        if (!res.success) {
            notificador.advertencia(res.mensaje);
            return null;
        }
        return res.datos;
    }

    async verUsos(id) {
        try {
            const datos = await this.consultarUsos(id);
            if (!datos) return;
            $('#documentoUsos').text(datos.documento);
            $('#notaUsos').text(`Modalidades activas de la vigencia ${datos.vigencia} (con esquema activo) que exigen este documento en su paquete.`);
            $('#cuerpoUsos').empty().append(datos.usos.map((uso) => $('<tr>')
                .append($('<td>', { text: uso.esquema }))
                .append($('<td>')
                    .append($('<div>', { class: 'fw-semibold', text: uso.modalidad }))
                    .append(uso.regla ? $('<div>', { class: 'cfg-secundario text-wrap', text: uso.regla }) : null))
                .append($('<td>', { class: 'text-center' }).append($('<span>', {
                    class: `badge rounded-pill ${uso.tipo === 'Obligatorio' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis'}`,
                    text: uso.tipo,
                })))));
            $('#modalUsosDocumento').modal('show');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async textoInactivar(id) {
        const datos = await this.consultarUsos(id);
        if (!datos || datos.usos.length === 0) return 'El documento dejará de ofrecerse para nuevos paquetes.';
        const lista = datos.usos.slice(0, 5).map((uso) => `• ${uso.modalidad} (${uso.esquema})`).join('\n');
        const resto = datos.usos.length > 5 ? `\n… y ${datos.usos.length - 5} más.` : '';
        return `Lo exigen ${datos.usos.length} modalidad(es) activa(s) de la vigencia ${datos.vigencia}:\n${lista}${resto}\n\n`
            + 'Seguirá en esos paquetes (marcado como inactivo) y dejará de ofrecerse para nuevos.';
    }

    async cambiarEstado(id, estado) {
        let texto = 'El documento quedará disponible nuevamente.';
        try {
            if (estado === 0) texto = await this.textoInactivar(id);
        } catch (error) {
            notificador.excepcion(error);
            return;
        }

        const confirmado = await notificador.confirmar(
            estado === 1 ? '¿Desea activar el documento?' : '¿Desea inactivar el documento?',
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

$(() => new DocumentosPantalla());
