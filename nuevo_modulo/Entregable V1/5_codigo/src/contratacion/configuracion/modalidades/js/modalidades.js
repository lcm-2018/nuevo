class ModalidadesPantalla {
    constructor(paqueteDocumental) {
        this.url = $('#host').val() + '/src/contratacion/configuracion/modalidades/controller/ModalidadesController.php';
        this.claveEsquema = 'modalidades.esquema';
        this.paqueteDocumental = paqueteDocumental;

        this.$modal = $('#modalModalidad');
        this.$form = $('#formModalidad');
        this.$id = $('#idModalidad');
        this.$codigo = $('#codigoModalidad');
        this.$grupoCodigo = $('#grupoCodigoModalidad');
        this.$grupoNombre = $('#grupoNombreModalidad');
        this.$avisoCodigo = $('#avisoCodigoModalidad');
        this.$nombre = $('#nombreModalidad');
        this.$aplicaLimite = $('#aplicaLimiteCuantia');
        this.$camposCuantia = $('#camposCuantia');
        this.$cuantiaMinima = $('#cuantiaMinima');
        this.$cuantiaMaxima = $('#cuantiaMaxima');
        this.$guardar = $('#btnGuardarModalidad');
        this.$filtroEsquema = $('#filtroEsquema');
        this.$filtroEstado = $('#filtroEstado');
        this.$filtroModalidad = $('#filtroModalidad');

        this.listarConEsquema = peticiones.tabla(this.url, () => this.conEsquema(), (filas) => this.poblarFiltroModalidad(filas));

        this.registrarFiltro();
        this.tabla = this.crearTabla();
        this.registrarEventos();
        this.cargarEsquemas();
    }

    esquemaActual() {
        return Number(this.$filtroEsquema.val() || 0);
    }

    conEsquema(datos = {}) {
        return $.extend({}, datos, { id_esquema: this.esquemaActual() });
    }

    leerPreferencia(clave) {
        try {
            return localStorage.getItem(clave) || '';
        } catch (e) {
            return '';
        }
    }

    guardarPreferencia(clave, valor) {
        try {
            localStorage.setItem(clave, valor);
        } catch (e) {
        }
    }

    registrarFiltro() {
        $.fn.dataTable.ext.search.push((settings, data, indice, fila) => {
            if (settings.nTable.id !== 'tablaModalidades') return true;
            const estado = this.$filtroEstado.val();
            const modalidad = this.$filtroModalidad.val();
            if (estado !== '' && String(fila.estado_valor) !== estado) return false;
            if (modalidad !== '' && fila.nombre_plano !== modalidad) return false;
            return true;
        });
    }

    crearTabla() {
        const tabla = $('#tablaModalidades').DataTable({
            dom: "t<'row cfg-pie align-items-center'<'col-12 col-md-4'l><'col-12 col-md-4 text-md-center'i><'col-12 col-md-4 d-flex justify-content-md-end'p>>",
            language: dataTable_es,
            scrollX: true,
            ajax: (data, callback) => {
                this.cargarFilas(data, callback);
            },
            columns: [
                { data: 'id', visible: false },
                { data: 'codigo' },
                { data: 'nombre' },
                { data: 'cuantia' },
                { data: 'estado', className: 'text-center' },
                { data: 'docs', orderable: false, searchable: false },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
            order: [[1, 'asc']],
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todos']],
            pageLength: 25,
        });

        const $filas = $(tabla.table().container()).find('.dt-length select, .dataTables_length select');
        $filas.addClass('form-select-sm');
        selects.iniciar($filas, { width: '80px', dropdownAutoWidth: true });

        tabla.on('draw', () => {
            const total = tabla.rows({ search: 'applied' }).count();
            $('#badgeRegistros').text(`${total} ${total === 1 ? 'registro' : 'registros'}`);
        });

        return tabla;
    }

    registrarEventos() {
        new DobleClicFila($('#tablaModalidades'));
        $('#btnNuevaModalidad').on('click', () => this.abrirModal());
        this.$aplicaLimite.on('change', () => this.mostrarCamposCuantia());
        $('#buscarModalidad').on('input', (e) => this.tabla.search($(e.currentTarget).val()).draw());
        this.$filtroEstado.add(this.$filtroModalidad).on('change', () => this.tabla.draw());
        this.$filtroEsquema.on('change', () => {
            this.guardarPreferencia(this.claveEsquema, this.$filtroEsquema.val());
            this.$filtroModalidad.val('');
            selects.refrescar(this.$filtroModalidad);
            this.refrescar();
        });
        this.$modal.on('shown.bs.modal', () => this.$nombre.trigger('focus'));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });

        $('#tablaModalidades')
            .on('click', '.btnEditarModalidad', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnDocsModalidad', (e) => {
                this.paqueteDocumental.abrir($(e.currentTarget).data('id'), this.esquemaActual(), () => this.refrescar());
            })
            .on('click', '.btnEstadoModalidad', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
    }

    poblarFiltroModalidad(filas) {
        const seleccion = this.$filtroModalidad.val();
        const nombres = [...new Set(filas.map((f) => f.nombre_plano))].sort((a, b) => a.localeCompare(b));
        this.$filtroModalidad.find('option:not(:first)').remove();
        nombres.forEach((nombre) => this.$filtroModalidad.append($('<option>', { value: nombre, text: nombre })));
        this.$filtroModalidad.val(nombres.includes(seleccion) ? seleccion : '');
        selects.refrescar(this.$filtroModalidad);
    }

    cargarFilas(data, callback) {
        if (this.esquemaActual() <= 0) {
            callback({ data: [] });
            this.poblarFiltroModalidad([]);
            return;
        }
        this.listarConEsquema(data, callback);
    }

    pintarResumen(resumen) {
        $('#kpiActivas').text(resumen.activas);
        $('#kpiInactivas').text(resumen.inactivas);
    }

    async cargarResumen() {
        if (this.esquemaActual() <= 0) {
            this.pintarResumen({ activas: 0, inactivas: 0, total: 0 });
            return;
        }
        try {
            const res = await peticiones.enviar(this.url, 'resumen', this.conEsquema());
            if (res.success) this.pintarResumen(res.datos);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    refrescar() {
        this.tabla.ajax.reload(null, false);
        this.cargarResumen();
    }

    async cargarEsquemas() {
        let esquemas = [];
        try {
            const res = await peticiones.enviar(this.url, 'esquemas');
            esquemas = res.success ? res.datos : [];
        } catch (error) {
            notificador.excepcion(error);
        }

        this.$filtroEsquema.empty();
        esquemas.forEach((e) => this.$filtroEsquema.append($('<option>', { value: e.id, text: `${e.codigo} - ${e.nombre}` })));

        const guardado = this.leerPreferencia(this.claveEsquema);
        this.$filtroEsquema.val(esquemas.some((e) => String(e.id) === guardado) ? guardado : (esquemas[0] ? String(esquemas[0].id) : ''));
        selects.refrescar(this.$filtroEsquema);

        const hayEsquemas = esquemas.length > 0;
        $('#avisoSinEsquemas').toggleClass('d-none', hayEsquemas);
        $('#btnNuevaModalidad').prop('disabled', !hayEsquemas);
        this.$filtroModalidad.val('');
        selects.refrescar(this.$filtroModalidad);
        this.refrescar();
    }

    mostrarCamposCuantia() {
        const aplica = this.$aplicaLimite.is(':checked');
        this.$camposCuantia.toggleClass('d-none', !aplica);
        this.$cuantiaMinima.add(this.$cuantiaMaxima).prop('disabled', !aplica);
    }

    limpiarFormulario() {
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.mostrarCamposCuantia();
    }

    abrirModal(modalidad = null) {
        if (this.esquemaActual() <= 0) {
            notificador.advertencia('Seleccione un esquema antes de continuar.');
            return;
        }
        this.limpiarFormulario();
        $('#tituloModalModalidad').html(modalidad
            ? '<i class="fas fa-pencil-alt me-2"></i>Editar Modalidad de Contratación'
            : '<i class="fas fa-plus-circle me-2"></i>Nueva Modalidad de Contratación');
        $('#contextoModalModalidad').text(
            `Esquema: ${this.$filtroEsquema.find('option:selected').text()} · Vigencia ${$('#vigenciaActual').val()}`
        );
        this.$grupoCodigo.toggleClass('d-none', !modalidad);
        this.$grupoNombre.toggleClass('col-md-8', Boolean(modalidad));
        this.$avisoCodigo.toggleClass('d-none', Boolean(modalidad));
        if (modalidad) {
            this.$id.val(modalidad.id);
            this.$codigo.val(modalidad.codigo);
            this.$nombre.val(modalidad.nombre);
            this.$aplicaLimite.prop('checked', Number(modalidad.aplica_limite_cuantia) === 1);
            this.$cuantiaMinima.val(modalidad.cuantia_minima ?? '');
            this.$cuantiaMaxima.val(modalidad.cuantia_maxima ?? '');
            this.mostrarCamposCuantia();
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
        if ($.trim(this.$nombre.val()) === '') return this.marcarInvalido(this.$nombre, '¡El nombre de la modalidad es obligatorio!');
        if (this.$aplicaLimite.is(':checked') && $.trim(this.$cuantiaMinima.val()) === '' && $.trim(this.$cuantiaMaxima.val()) === '') {
            return this.marcarInvalido(this.$cuantiaMinima, '¡Si aplica límite de cuantía debe diligenciar el mínimo o el máximo!');
        }
        return true;
    }

    async guardar() {
        if (!this.validarFormulario()) return;

        const datos = this.conEsquema({
            id: Number(this.$id.val()),
            nombre: $.trim(this.$nombre.val()),
            aplica_limite_cuantia: this.$aplicaLimite.is(':checked'),
            cuantia_minima: $.trim(this.$cuantiaMinima.val()),
            cuantia_maxima: $.trim(this.$cuantiaMaxima.val()),
        });
        const accion = datos.id > 0 ? 'actualizar' : 'guardar';

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, accion, datos);
            if (res.success) {
                this.$modal.modal('hide');
                this.refrescar();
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
            const res = await peticiones.enviar(this.url, 'obtener', this.conEsquema({ id }));
            if (res.success && Number(res.datos.estado) !== 1) {
                notificador.advertencia('La modalidad está inactiva. Actívela para poder editarla.');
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
            estado === 1 ? '¿Desea activar la modalidad?' : '¿Desea inactivar la modalidad?',
            estado === 1 ? 'La modalidad quedará disponible nuevamente.' : 'La modalidad dejará de estar disponible para nuevos procesos.'
        );
        if (!confirmado) return;

        try {
            const res = await peticiones.enviar(this.url, 'cambiarEstado', this.conEsquema({ id, estado }));
            if (res.success) {
                this.refrescar();
                notificador.exito(res.mensaje);
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        }
    }
}

$(() => new ModalidadesPantalla(new PaqueteDocumental(new ExtractorVariables())));
