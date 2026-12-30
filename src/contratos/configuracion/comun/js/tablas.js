class DobleClicFila {
    constructor($tabla) {
        this.interactivos = 'button, a, input, select, textarea, label, .select2';
        $tabla.on('dblclick', 'tbody tr', (e) => this.alDobleClic(e));
    }

    alDobleClic(e) {
        if ($(e.target).closest(this.interactivos).length > 0) return;

        const $boton = $(e.currentTarget).find('[data-principal="1"]:not(:disabled)').first();
        if ($boton.length === 0) return;

        window.getSelection().removeAllRanges();
        $boton.trigger('click');
    }
}

class TablaConfiguracion {
    constructor(opciones) {
        this.opciones = $.extend({
            buscador: null,
            filtroEstado: null,
            filtros: [],
            conteo: null,
            orden: [[1, 'asc']],
            porPagina: 25,
            alCargar: null,
            datos: {},
        }, opciones);

        this.distribucion = "t<'row cfg-pie align-items-center'<'col-12 col-md-4'l><'col-12 col-md-4 text-md-center'i><'col-12 col-md-4 d-flex justify-content-md-end'p>>";
        this.$tabla = $(this.opciones.selector);
        this.registrarFiltros();
        this.tabla = this.crear();
        this.registrarEventos();
    }

    registrarFiltros() {
        const id = this.$tabla.attr('id');
        const { filtroEstado, filtros } = this.opciones;
        $.fn.dataTable.ext.search.push((settings, data, indice, fila) => {
            if (settings.nTable.id !== id) return true;
            if (filtroEstado) {
                const estado = $(filtroEstado).val();
                if (estado !== '' && estado !== null && String(fila.estado_valor) !== String(estado)) return false;
            }
            return filtros.every(({ selector, campo }) => {
                const valor = $(selector).val();
                return valor === '' || valor === null || String(fila[campo]) === String(valor);
            });
        });
    }

    crear() {
        const tabla = this.$tabla.DataTable({
            dom: this.distribucion,
            language: dataTable_es,
            scrollX: true,
            ajax: peticiones.tabla(this.opciones.url, this.opciones.datos, this.opciones.alCargar),
            columns: this.opciones.columnas,
            order: this.opciones.orden,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todos']],
            pageLength: this.opciones.porPagina,
        });

        const $filas = $(tabla.table().container()).find('.dt-length select, .dataTables_length select');
        $filas.addClass('form-select-sm');
        selects.iniciar($filas, { width: '80px', dropdownAutoWidth: true });

        tabla.on('draw', () => {
            if (!this.opciones.conteo) return;
            const total = tabla.rows({ search: 'applied' }).count();
            $(this.opciones.conteo).text(`${total} ${total === 1 ? 'registro' : 'registros'}`);
        });

        return tabla;
    }

    registrarEventos() {
        const { buscador, filtroEstado, filtros } = this.opciones;
        new DobleClicFila(this.$tabla);
        if (buscador) $(buscador).on('input', (e) => this.tabla.search($(e.currentTarget).val()).draw());
        if (filtroEstado) $(filtroEstado).on('change', () => this.tabla.draw());
        filtros.forEach(({ selector }) => $(selector).on('change', () => this.tabla.draw()));
    }

    recargar() {
        this.tabla.ajax.reload(null, false);
    }
}
