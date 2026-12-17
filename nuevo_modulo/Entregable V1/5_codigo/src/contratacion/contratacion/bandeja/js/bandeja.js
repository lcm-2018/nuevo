class BandejaPantalla {
    constructor(expediente) {
        this.expediente = expediente;
        this.url = $('#urlBandeja').val() || $('#host').val() + '/src/contratacion/contratacion/bandeja/controller/BandejaController.php';
        this.$descargar = $('#btnDescargarLote');
        this.$textoSeleccion = $('#textoSeleccion');
        this.$todos = $('#chkTodosContratos');
        this.$tabla = $('#tablaBandeja');
        this.$modalidad = $('#filtroModalidad');
        this.$perfil = $('#filtroPerfil');
        this.seleccion = new Set();
        this.$resumenDocs = $('#tablaResumenDocs tbody');
        this.$encabezadoDocs = $('#encabezadoResumenDocs');
        this.$vacioDocs = $('#vacioResumenDocs');
        this.$chipDoc = $('#chipFiltroDoc');
        this.$textoDoc = $('#textoFiltroDoc');
        this.filtroDoc = null;
        this.nombresEstado = {};

        const conAlertas = $('#tablaBandeja thead th.col-alertas').length > 0;
        const filtros = [
            { selector: '#filtroModalidad', campo: 'modalidad_valor' },
            { selector: '#filtroPerfil', campo: 'perfil_valor' },
        ];
        if ($('#filtroAlertas').length > 0) filtros.push({ selector: '#filtroAlertas', campo: 'alertas_valor' });
        const columnas = [
                { data: 'seleccion', orderable: false, searchable: false, className: 'text-center' },
                { data: 'expediente' },
                { data: 'contratista', className: 'col-contratista' },
                { data: 'perfil', className: 'col-perfil' },
                { data: 'valor', className: 'text-end' },
                { data: 'plazo', className: 'text-center col-plazo' },
                { data: 'avance', orderable: false, searchable: false },
                { data: 'etapa', className: 'text-center' },
                { data: 'ultima', className: 'col-ultima' },
                { data: 'acciones', orderable: false, searchable: false, className: 'text-center' },
        ];
        if (conAlertas) columnas.splice(7, 0, { data: 'alertas', orderable: false, searchable: false });

        this.tabla = new TablaConfiguracion({
            selector: '#tablaBandeja',
            url: this.url,
            buscador: '#buscarBandeja',
            filtroEstado: '#filtroEtapa',
            filtros,
            conteo: '#conteoBandeja',
            orden: [[1, 'desc']],
            columnas,
        });

        $.fn.dataTable.ext.search.push((settings, data, indice, fila) => {
            if (settings.nTable.id !== 'tablaBandeja' || !this.filtroDoc) return true;
            const documentos = fila.documentos || {};
            const { doc, estado } = this.filtroDoc;
            return String(documentos[doc]) === estado;
        });

        this.registrarEventos();
        this.cargarResumen();
    }

    registrarEventos() {
        this.tabla.tabla.on('draw', () => this.marcar());
        this.$tabla.on('change', '.chkContrato', (e) => {
            const id = Number($(e.currentTarget).val());
            if ($(e.currentTarget).prop('checked')) this.seleccion.add(id);
            else this.seleccion.delete(id);
            this.actualizarSeleccion();
        });
        this.$todos.on('change', () => {
            const marcado = this.$todos.prop('checked');
            this.$tabla.find('.chkContrato').each((indice, elemento) => {
                const id = Number($(elemento).val());
                $(elemento).prop('checked', marcado);
                if (marcado) this.seleccion.add(id);
                else this.seleccion.delete(id);
            });
            this.actualizarSeleccion();
        });
        this.$descargar.on('click', () => this.descargarLote());
        $('#chipAlertas').on('click', () => $('#filtroAlertas').val('1').trigger('change'));
        this.$resumenDocs.on('click', '.btnConteoDoc', (e) => {
            const $boton = $(e.currentTarget);
            this.filtroDoc = { doc: Number($boton.data('doc')), estado: String($boton.data('estado')) };
            this.$textoDoc.text(`${$boton.data('nombre')} · ${this.nombresEstado[this.filtroDoc.estado] || this.filtroDoc.estado}`);
            this.$chipDoc.removeClass('d-none');
            this.tabla.tabla.draw();
        });
        $('#btnQuitarFiltroDoc').on('click', () => {
            this.filtroDoc = null;
            this.$chipDoc.addClass('d-none');
            this.tabla.tabla.draw();
        });
        this.$tabla.on('click', '.btnAbrirContrato', (e) => {
            this.expediente.abrir($(e.currentTarget).data('id'), () => {
                this.tabla.recargar();
                this.cargarResumen();
            });
        });
    }

    marcar() {
        this.$tabla.find('.chkContrato').each((indice, elemento) => {
            $(elemento).prop('checked', this.seleccion.has(Number($(elemento).val())));
        });
        this.actualizarSeleccion();
    }

    actualizarSeleccion() {
        const visibles = this.$tabla.find('.chkContrato');
        const marcados = visibles.filter(':checked').length;
        this.$todos.prop('checked', visibles.length > 0 && marcados === visibles.length);
        this.$descargar.prop('disabled', this.seleccion.size === 0);
        this.$textoSeleccion.text(this.seleccion.size === 0 ? 'Ningún contrato seleccionado' : `${this.seleccion.size} contrato(s) seleccionado(s)`);
    }

    async cargarResumen() {
        try {
            const res = await peticiones.enviar(this.url, 'resumen');
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const datos = res.datos;
            $('#kpiActivos').text(datos.activos);
            $('#kpiExpedientes').text(datos.expedientes);
            $('#kpiDevueltos').text(datos.devueltos);
            $('#kpiFormalizados').text(datos.formalizados);
            $('#kpiAlertas').text(datos.con_alertas || 0);
            if (datos.liquidacion) {
                $('#kpiTerminadas').text(datos.liquidacion.terminadas);
                $('#kpiPendTerm').text(datos.liquidacion.pendiente_terminacion);
                $('#kpiLiquidacion').text(datos.liquidacion.en_liquidacion);
                $('#kpiLiquidadas').text(datos.liquidacion.liquidadas);
                $('#kpiListos').text(datos.liquidacion.listos);
            }
            this.pintarDocumentos(datos.estados, datos.documentos);
            this.llenar(this.$modalidad, datos.catalogos.modalidades.map((m) => [String(m.id), `${m.codigo} - ${m.nombre}`]));
            this.llenar(this.$perfil, datos.catalogos.perfiles.map((p) => [String(p.id), `${p.codigo} - ${p.nombre}`]));
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    pintarDocumentos(estados, documentos) {
        this.nombresEstado = {};
        estados.forEach((estado) => { this.nombresEstado[estado.codigo] = estado.nombre; });

        this.$encabezadoDocs.empty().append($('<th>', { text: 'Documento' }));
        estados.forEach((estado) => this.$encabezadoDocs.append($('<th>', { class: 'text-center', text: estado.nombre })));

        this.$resumenDocs.empty();
        this.$vacioDocs.toggleClass('d-none', documentos.length > 0);
        documentos.forEach((documento) => {
            const $fila = $('<tr>').append($('<td>', { class: 'fw-semibold', text: documento.nombre }));
            estados.forEach((estado) => {
                const cantidad = documento.conteos[estado.codigo] || 0;
                $fila.append($('<td>', { class: 'text-center' }).append($('<button>', {
                    type: 'button',
                    class: `btn btn-sm py-0 px-2 btnConteoDoc ${estado.clase}`,
                    disabled: cantidad === 0,
                    text: cantidad,
                    title: `${documento.nombre}: ${estado.nombre}`,
                    'data-doc': documento.id,
                    'data-estado': estado.codigo,
                    'data-nombre': documento.nombre,
                })));
            });
            this.$resumenDocs.append($fila);
        });
    }

    llenar($select, opciones) {
        $select.find('option:not(:first)').remove();
        opciones.forEach(([valor, texto]) => $select.append($('<option>', { value: valor, text: texto })));
        selects.refrescar($select);
    }

    async descargarLote() {
        this.$descargar.prop('disabled', true);
        try {
            const res = await peticiones.descargar(this.url, 'descargarLote', { ids: Array.from(this.seleccion) });
            if (!res.success) notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.actualizarSeleccion();
        }
    }
}

$(() => new BandejaPantalla(new ExpedienteContractualModal()));
