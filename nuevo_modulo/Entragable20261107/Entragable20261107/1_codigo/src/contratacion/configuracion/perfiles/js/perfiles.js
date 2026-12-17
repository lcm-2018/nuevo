class PerfilesPantalla {
    constructor(tipos) {
        this.tiposServicio = tipos;
        this.url = $('#host').val() + '/src/contratacion/configuracion/perfiles/controller/PerfilesController.php';
        this.$modal = $('#modalPerfil');
        this.$form = $('#formPerfil');
        this.$id = $('#idPerfil');
        this.$codigo = $('#codigoPerfil');
        this.$grupoCodigo = $('#grupoCodigoPerfil');
        this.$grupoNombre = $('#grupoNombrePerfil');
        this.$avisoCodigo = $('#avisoCodigoPerfil');
        this.$nombre = $('#nombrePerfil');
        this.$tipo = $('#tipoPerfil');
        this.$filtroTipo = $('#filtroTipoPerfil');
        this.$unspsc = $('#unspscPerfil');
        this.$objeto = $('#objetoPerfil');
        this.$titulo = $('#tituloModalPerfil');
        this.$guardar = $('#btnGuardarPerfil');

        this.tabla = new TablaConfiguracion({
            selector: '#tablaPerfiles',
            url: this.url,
            buscador: '#buscarPerfil',
            filtroEstado: '#filtroEstadoPerfil',
            filtros: [{ selector: '#filtroTipoPerfil', campo: 'tipo_valor' }],
            conteo: '#conteoPerfiles',
            columnas: [
                { data: 'id', visible: false },
                { data: 'codigo', type: 'html' },
                { data: 'nombre' },
                { data: 'tipo' },
                { data: 'unspsc' },
                { data: 'objeto' },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
        this.iniciarBuscadorUnspsc();
        this.cargarCatalogos();
    }

    iniciarBuscadorUnspsc() {
        selects.iniciar(this.$unspsc, {
            minimumInputLength: 3,
            allowClear: true,
            language: {
                inputTooShort: () => 'Escriba al menos 3 caracteres para buscar',
                searching: () => 'Buscando...',
                noResults: () => 'No se encontraron códigos UNSPSC',
                errorLoading: () => 'No fue posible cargar los resultados',
            },
            ajax: {
                delay: 300,
                data: (params) => ({ termino: params.term }),
                transport: (params, exito, fallo) => {
                    peticiones.enviar(this.url, 'buscarUnspsc', params.data, false)
                        .then((res) => exito(res))
                        .catch((error) => fallo(error));
                    return { abort: () => {} };
                },
                processResults: (res) => ({ results: res.success ? res.datos : [] }),
            },
        });
    }

    fijarTipo(idTipo, nombre) {
        const valor = String(idTipo);
        if (this.$tipo.find(`option[value="${valor}"]`).length === 0) {
            this.$tipo.append($('<option>', { value: valor, text: `${nombre} (inactivo)` }));
        }
        this.$tipo.val(valor).trigger('change');
    }

    fijarUnspsc(codigo, descripcion) {
        this.$unspsc.empty().append($('<option>', { value: '', text: '' }));
        if (codigo) {
            this.$unspsc.append($('<option>', { value: codigo, text: `${codigo} - ${descripcion}`, selected: true }));
        }
        this.$unspsc.trigger('change');
    }

    registrarEventos() {
        $('#btnNuevoPerfil').on('click', () => this.abrirModal());
        $('#btnTiposServicio').on('click', () => this.tiposServicio.abrir(() => {
            this.cargarCatalogos();
            this.recargarTabla();
        }));
        this.$modal.on('shown.bs.modal', () => this.$nombre.trigger('focus'));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        $('#tablaPerfiles')
            .on('click', '.btnEditarPerfil', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoPerfil', (e) => {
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
            const tipos = res.datos.tipos.map((t) => [String(t.id), t.nombre]);
            const tiposFiltro = res.datos.tiposFiltro.map((t) => [String(t.id), t.nombre]);
            this.llenarSelect(this.$filtroTipo, tiposFiltro, 'Todos');
            this.llenarSelect(this.$tipo, tipos, '');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    limpiarFormulario() {
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$tipo.val('').trigger('change');
        this.fijarUnspsc('', '');
    }

    abrirModal(perfil = null) {
        this.limpiarFormulario();
        this.$titulo.html(perfil ? '<i class="fas fa-pencil-alt me-2"></i>Editar Perfil' : '<i class="fas fa-plus-circle me-2"></i>Nuevo Perfil');
        this.$grupoCodigo.toggleClass('d-none', !perfil);
        this.$grupoNombre.toggleClass('col-md-8', !perfil).toggleClass('col-md-5', Boolean(perfil));
        this.$avisoCodigo.toggleClass('d-none', Boolean(perfil));
        if (perfil) {
            this.$id.val(perfil.id);
            this.$codigo.val(perfil.codigo);
            this.$nombre.val(perfil.nombre);
            this.fijarTipo(perfil.id_tipo_servicio, perfil.tipo_nombre);
            this.fijarUnspsc(perfil.codigo_unspsc, perfil.descripcion_unspsc);
            this.$objeto.val(perfil.objeto);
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
        if ($.trim(this.$nombre.val()) === '') return this.marcarInvalido(this.$nombre, '¡El nombre del perfil es obligatorio!');
        if (this.$tipo.val() === '') return this.marcarInvalido(this.$tipo, '¡Seleccione el tipo de servicio!');
        if (!this.$unspsc.val()) return this.marcarInvalido(this.$unspsc, '¡Seleccione el código UNSPSC!');
        return true;
    }

    async guardar() {
        if (!this.validarFormulario()) return;

        const datos = {
            id: Number(this.$id.val()),
            nombre: $.trim(this.$nombre.val()),
            id_tipo_servicio: Number(this.$tipo.val()),
            codigo_unspsc: this.$unspsc.val(),
            objeto: $.trim(this.$objeto.val()),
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
                notificador.advertencia('El perfil está inactivo. Actívelo para poder editarlo.');
            } else if (res.success) {
                this.abrirModal(res.datos);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async textoInactivar(id) {
        const uso = await peticiones.enviar(this.url, 'uso', { id });
        const expedientes = uso.success ? Number(uso.datos.expedientes) : 0;
        if (expedientes === 0) return 'El perfil dejará de estar disponible para nuevos expedientes.';
        return `Está en uso en ${expedientes} ${expedientes === 1 ? 'expediente' : 'expedientes'}: seguirán funcionando, pero el perfil ya no se ofrecerá para expedientes nuevos.`;
    }

    async cambiarEstado(id, estado) {
        let detalle = 'El perfil quedará disponible nuevamente.';
        try {
            if (estado === 0) detalle = await this.textoInactivar(id);
        } catch (error) {
            notificador.excepcion(error);
            return;
        }

        const confirmado = await notificador.confirmar(estado === 1 ? '¿Desea activar el perfil?' : '¿Desea inactivar el perfil?', detalle);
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

$(() => new PerfilesPantalla(new TiposServicioPantalla($('#host').val() + '/src/contratacion/configuracion/tiposservicio/controller/TiposServicioController.php')));
