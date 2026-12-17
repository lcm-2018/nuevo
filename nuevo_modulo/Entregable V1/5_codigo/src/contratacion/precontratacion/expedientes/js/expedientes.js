class ExpedientesPantalla {
    constructor(anulacion, modal) {
        this.url = $('#host').val() + '/src/contratacion/precontratacion/expedientes/controller/ExpedientesController.php';
        this.anulacion = anulacion;
        this.modal = modal;
        this.$filtroEstado = $('#filtroEstadoExpediente');

        this.tabla = new TablaConfiguracion({
            selector: '#tablaExpedientes',
            url: this.url,
            buscador: '#buscarExpediente',
            filtroEstado: '#filtroEstadoExpediente',
            conteo: '#conteoExpedientes',
            orden: [[0, 'desc']],
            columnas: [
                { data: 'id', visible: false },
                { data: 'codigo', type: 'html' },
                { data: 'esquema' },
                { data: 'modalidad' },
                { data: 'perfil' },
                { data: 'estado', className: 'text-center' },
                { data: 'creacion', orderable: false },
                { data: 'modificacion', orderable: false },
                { data: 'botones', orderable: false, searchable: false },
            ],
        });
        this.registrarEventos();
        this.cargarEstados();
    }

    registrarEventos() {
        $('#btnNuevoExpediente').on('click', () => this.abrirExpediente(0));
        $('#tablaExpedientes')
            .on('click', '.btnAbrirExpediente', (e) => this.abrirExpediente(Number($(e.currentTarget).data('id'))))
            .on('click', '.btnAnularExpediente', (e) => this.anular(Number($(e.currentTarget).data('id'))));
    }

    abrirExpediente(id) {
        this.modal.abrir(id, () => this.tabla.recargar());
    }

    async cargarEstados() {
        try {
            const res = await peticiones.enviar(this.url, 'catalogos');
            if (!res.success) return;
            Object.entries(res.datos.estados).forEach(([valor, texto]) => this.$filtroEstado.append($('<option>', { value: valor, text: texto })));
            selects.refrescar(this.$filtroEstado);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async anular(id) {
        try {
            const res = await peticiones.enviar(this.url, 'obtener', { id });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.anulacion.abrir(id, res.datos.codigo, () => this.tabla.recargar());
        } catch (error) {
            notificador.excepcion(error);
        }
    }
}

$(() => {
    const url = $('#host').val() + '/src/contratacion/precontratacion/expedientes/controller/ExpedientesController.php';
    const anulacion = new AnulacionExpediente(url);
    new ExpedientesPantalla(anulacion, new ExpedienteModal(url, anulacion, new PasoDocumentos(url, new WordExpediente(url)), new PasoCarga(url), new PasoEmision(url, new WordGenerado(url))));
});
