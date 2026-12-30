class DatosEjecucionPantalla {
    constructor() {
        this.url = $('#urlDatosEjecucion').val();
        this.idContractual = 0;

        this.$seccion = $('#seccionDatosEjecucion');
        this.$vacio = $('#vacioDatosEjecucion');
        this.$resumen = $('#resumenDatosEjecucion');

        $('#modalExpedienteContractual').on('expediente:cargado', (e, datos, id) => this.alCargarExpediente(datos, id));
    }

    alCargarExpediente(datos, id) {
        this.idContractual = Number(id);
        this.$seccion.toggleClass('d-none', !datos.novedades);
        if (datos.novedades) this.cargar();
    }

    async cargar() {
        try {
            const res = await peticiones.enviar(this.url, 'obtener', { id: this.idContractual });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.pintar(res.datos.datos);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    pintar(d) {
        this.$vacio.toggleClass('d-none', d.registrado);
        this.$resumen.toggleClass('d-none', !d.registrado);
        if (!d.registrado) return;
        $('#datoFechaInicio').text(d.fecha_inicio_texto);
        $('#datoPlazo').text(d.plazo_texto);
        $('#datoFechaTerminacion').text(d.fecha_terminacion_texto);
        $('#datoCuotas').text(d.numero_cuotas);
        $('#datoValor').text(d.valor_texto);
        $('#datoActualizado').text(`Última modificación: ${d.actualizado}${d.usuario ? ' · ' + d.usuario : ''}`);
    }
}

$(() => new DatosEjecucionPantalla());
