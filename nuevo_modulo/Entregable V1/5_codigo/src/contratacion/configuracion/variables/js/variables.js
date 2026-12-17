class VariablesPantalla {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/variables/controller/VariablesController.php';
        this.$modal = $('#modalVariable');
        this.$form = $('#formVariable');
        this.$id = $('#idVariable');
        this.$tag = $('#tagVariable');
        this.$descripcion = $('#descripcionVariable');
        this.$categoria = $('#categoriaVariable');
        this.$origen = $('#origenVariable');
        this.$grupoAutomatica = $('#grupoReglaAutomatica');
        this.$reglaAutomatica = $('#reglaAutomatica');
        this.$grupoCalculada = $('#grupoReglaCalculada');
        this.$reglaCalculada = $('#reglaCalculada');
        this.$fuente = $('#fuenteCalculada');
        this.$grupoOpciones = $('#grupoOpciones');
        this.$ambito = $('#ambitoVariable');
        this.$grupoAmbito = $('#grupoAmbito');
        this.$opciones = $('#opcionesVariable');
        this.$tipoDato = $('#tipoDatoVariable');
        this.$grupoTipoDato = $('#grupoTipoDato');
        this.$filtroCategoria = $('#filtroCategoria');
        this.$titulo = $('#tituloModalVariable');
        this.$guardar = $('#btnGuardarVariable');
        this.categorias = [];

        this.tabla = new TablaConfiguracion({
            selector: '#tablaVariables',
            url: this.url,
            buscador: '#buscarVariable',
            filtroEstado: '#filtroEstadoVariable',
            filtros: [{ selector: '#filtroCategoria', campo: 'categoria_valor' }],
            conteo: '#conteoVariables',
            porPagina: 50,
            columnas: [
                { data: 'id', visible: false },
                { data: 'tag' },
                { data: 'descripcion' },
                { data: 'categoria', className: 'text-center' },
                { data: 'tipo', className: 'text-center' },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
        this.cargarCategorias();
        this.cargarReglas();
    }

    registrarEventos() {
        $('#btnNuevaVariable').on('click', () => this.abrirModal());
        this.$modal.on('shown.bs.modal', () => this.$tag.trigger('focus'));
        this.$origen.on('change', () => this.mostrarOrigen());
        this.$categoria.on('change', () => this.mostrarOrigen());
        this.$tipoDato.on('change', () => this.mostrarOrigen());
        this.$tag.on('input', () => this.$tag.val(this.$tag.val().toUpperCase().replace(/[{}]/g, '').replace(/\s+/g, '_')));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        $('#tablaVariables')
            .on('click', '.btnEditarVariable', (e) => this.editar(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnEstadoVariable', (e) => {
                const $boton = $(e.currentTarget);
                this.cambiarEstado(Number($boton.data('id')), Number($boton.data('estado')));
            });
    }

    recargarTabla() {
        this.tabla.recargar();
    }

    async cargarCategorias() {
        try {
            const res = await peticiones.enviar(this.url, 'categorias');
            if (!res.success) return;
            this.categorias = res.datos;
            this.llenarCategorias(this.$filtroCategoria, this.categorias);
            this.llenarCategorias(this.$categoria, this.categorias.filter((c) => Number(c.estado) === 1));
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async cargarReglas() {
        try {
            const res = await peticiones.enviar(this.url, 'reglas');
            if (!res.success) return;
            this.llenarOpciones(this.$reglaAutomatica, Object.entries(res.datos.automaticas));
            this.llenarOpciones(this.$reglaCalculada, Object.entries(res.datos.calculadas));
            this.llenarOpciones(this.$fuente, res.datos.manuales.map((v) => [v.tag, `${v.tag} - ${v.descripcion}`]));
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    llenarOpciones($select, opciones) {
        $select.find('option:not(:first)').remove();
        opciones.forEach(([valor, texto]) => $select.append($('<option>', { value: valor, text: texto })));
        selects.refrescar($select);
    }

    mostrarOrigen() {
        const origen = this.$origen.val();
        this.$grupoAutomatica.toggleClass('d-none', origen !== 'AUTOMATICA');
        this.$grupoCalculada.toggleClass('d-none', origen !== 'CALCULADA');
        const esFormulario = origen === 'MANUAL' && $.trim(this.$categoria.find('option:selected').text()).toLowerCase() === 'formulario';
        this.$grupoTipoDato.toggleClass('d-none', !esFormulario);
        this.$grupoOpciones.toggleClass('d-none', origen !== 'MANUAL' || (esFormulario && this.$tipoDato.val() !== 'TEXTO'));
        this.$grupoAmbito.toggleClass('d-none', origen !== 'MANUAL');
    }

    llenarCategorias($select, categorias) {
        $select.find('option:not(:first)').remove();
        categorias.forEach((c) => $select.append($('<option>', {
            value: String(c.id),
            text: Number(c.estado) === 1 ? c.nombre : `${c.nombre} (inactiva)`,
        })));
        selects.refrescar($select);
    }

    abrirModal(variable = null) {
        const actual = variable ? String(variable.id_categoria) : '';
        this.llenarCategorias(this.$categoria, this.categorias.filter((c) => Number(c.estado) === 1 || String(c.id) === actual));
        this.$form.trigger('reset');
        this.$id.val('0');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$titulo.html(variable ? '<i class="fas fa-pencil-alt me-2"></i>Editar Variable' : '<i class="fas fa-plus-circle me-2"></i>Nueva Variable');
        const preferida = variable ? actual : (this.$filtroCategoria.val() || '');
        this.$categoria.val(this.$categoria.find(`option[value="${preferida}"]`).length ? preferida : '').trigger('change');
        this.$origen.val('MANUAL').trigger('change');
        this.$reglaAutomatica.val('').trigger('change');
        this.$reglaCalculada.val('').trigger('change');
        this.$fuente.val('').trigger('change');
        this.$opciones.val('');
        this.$tipoDato.val('TEXTO').trigger('change');
        this.$ambito.val('CONTRATO').trigger('change');
        if (variable) {
            this.$id.val(variable.id);
            this.$tag.val(variable.tag);
            this.$descripcion.val(variable.descripcion);
            this.$origen.val(variable.origen).trigger('change');
            this.$ambito.val(variable.ambito || 'CONTRATO').trigger('change');
            if (variable.origen === 'AUTOMATICA') this.$reglaAutomatica.val(variable.regla).trigger('change');
            if (variable.origen === 'CALCULADA') {
                this.$reglaCalculada.val(variable.regla).trigger('change');
                this.$fuente.val(variable.tag_origen).trigger('change');
            }
            this.$opciones.val((variable.opciones || '').split('|').join('\n'));
            this.$tipoDato.val(variable.tipo_dato || 'TEXTO').trigger('change');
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
        const tag = $.trim(this.$tag.val());
        if (tag === '') return this.marcarInvalido(this.$tag, '¡El nombre de la variable es obligatorio!');
        if (!/^[A-Z][A-Z0-9_]*$/.test(tag)) return this.marcarInvalido(this.$tag, '¡Use mayúsculas, números y guion bajo, iniciando con letra (ej. NUMERO_CDP)!');
        if ($.trim(this.$descripcion.val()) === '') return this.marcarInvalido(this.$descripcion, '¡La descripción es obligatoria!');
        if (this.$categoria.val() === '') return this.marcarInvalido(this.$categoria, '¡Seleccione la categoría!');
        if (this.$origen.val() === 'AUTOMATICA' && this.$reglaAutomatica.val() === '') return this.marcarInvalido(this.$reglaAutomatica, '¡Seleccione el valor que toma la variable!');
        if (this.$origen.val() === 'CALCULADA' && this.$reglaCalculada.val() === '') return this.marcarInvalido(this.$reglaCalculada, '¡Seleccione la regla de cálculo!');
        if (this.$origen.val() === 'CALCULADA' && this.$fuente.val() === '') return this.marcarInvalido(this.$fuente, '¡Seleccione la variable de la que se calcula!');
        return true;
    }

    async guardar() {
        if (!this.validarFormulario()) return;

        const datos = {
            id: Number(this.$id.val()),
            tag: $.trim(this.$tag.val()),
            descripcion: $.trim(this.$descripcion.val()),
            id_categoria: Number(this.$categoria.val()),
            origen: this.$origen.val(),
            regla: this.$origen.val() === 'AUTOMATICA' ? this.$reglaAutomatica.val() : (this.$origen.val() === 'CALCULADA' ? this.$reglaCalculada.val() : ''),
            tag_origen: this.$origen.val() === 'CALCULADA' ? this.$fuente.val() : '',
            opciones: this.$origen.val() === 'MANUAL' && this.$tipoDato.val() === 'TEXTO' ? this.$opciones.val() : '',
            tipo_dato: this.$origen.val() === 'MANUAL' ? this.$tipoDato.val() : 'TEXTO',
            ambito: this.$origen.val() === 'MANUAL' ? this.$ambito.val() : 'CONTRATO',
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
                notificador.advertencia('La variable está inactiva. Actívela para poder editarla.');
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
            estado === 1 ? '¿Desea activar la variable?' : '¿Desea inactivar la variable?',
            estado === 1 ? 'La variable quedará disponible nuevamente.' : 'Las plantillas que la usen la marcarán como no reconocida.'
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

$(() => new VariablesPantalla());
