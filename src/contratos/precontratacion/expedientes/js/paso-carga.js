class PasoCarga {
    constructor(url) {
        this.url = url;
        this.$cuerpo = $('#cuerpoHojasExcel');
        this.$descargar = $('#btnDescargarExcel');
        this.$sinDecidir = $('#avisoExcelSinDecidir');
        this.$sinVariables = $('#avisoExcelSinVariables');

        this.idExpediente = 0;
        this.carga = new CargaExcel(url);

        this.$descargar.on('click', () => this.descargar());
    }

    async cargar(idExpediente) {
        this.idExpediente = idExpediente;
        this.carga.abrir(idExpediente);
        try {
            const res = await peticiones.enviar(this.url, 'hojasExcel', { id: idExpediente });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const datos = res.datos;
            const origenes = [{ nombre: 'Variables Generales', variables: datos.contrato.variables, detalle: datos.contrato.detalle, derivadas: datos.contrato.derivadas }]
                .concat(datos.documentos.filter((documento) => documento.variables > 0 || documento.derivadas.length > 0));
            this.pintarOrigenes(origenes);
            this.pintarAvisos(datos.sin_decidir, datos.sin_variables);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    pintarOrigenes(origenes) {
        this.$cuerpo.empty();
        origenes.forEach((origen) => {
            const $detalle = $('<tr>', { class: 'detalle-hoja d-none' }).append(
                $('<td>', { colspan: 2, class: 'bg-light' }).append(this.listaVariables(origen.detalle)).append(this.derivadas(origen.derivadas))
            );
            const $fila = $('<tr>', { class: 'fila-hoja', role: 'button' })
                .append($('<td>', { class: 'fw-semibold' })
                    .append($('<i>', { class: 'fas fa-chevron-right fa-xs me-2 text-muted icono-hoja' }))
                    .append($('<span>', { text: origen.nombre })))
                .append($('<td>', { class: 'text-center', text: origen.variables }));
            $fila.on('click', () => {
                $detalle.toggleClass('d-none');
                const cerrado = $detalle.hasClass('d-none');
                $fila.find('.icono-hoja').toggleClass('fa-chevron-right', cerrado).toggleClass('fa-chevron-down', !cerrado);
            });
            this.$cuerpo.append($fila).append($detalle);
        });
    }

    listaVariables(variables) {
        const $lista = $('<div>', { class: 'row g-2 py-1' });
        variables.forEach((variable) => {
            $lista.append($('<div>', { class: 'col-md-6 col-xl-4' }).append($('<div>', { class: 'border rounded bg-white px-2 py-1 h-100' })
                .append($('<span>', { class: 'badge-codigo', text: variable.tag }))
                .append($('<span>', { class: 'badge bg-secondary-subtle text-secondary-emphasis ms-2', text: variable.categoria }))
                .append(variable.fija ? $('<span>', { class: 'badge bg-primary-subtle text-primary-emphasis ms-1', text: 'Fija' }) : null)
                .append(variable.lista ? $('<span>', { class: 'badge bg-info-subtle text-info-emphasis ms-1', text: 'Lista' }) : null)
                .append($('<div>', { class: 'cfg-secundario', text: variable.desde && variable.desde.length > 0 ? `${variable.descripcion} · de ${variable.desde.join(', ')}` : variable.descripcion }))));
        });
        return $lista;
    }

    derivadas(derivadas) {
        if (!derivadas || derivadas.length === 0) return null;
        return $('<div>', { class: 'cfg-secundario pb-1' })
            .append($('<i>', { class: 'fas fa-magic me-1' }))
            .append($('<span>', { text: 'No se digitan (las completa el sistema): ' + derivadas.map((d) => `${d.tag} (${d.etiqueta})`).join(', ') }));
    }

    pintarAvisos(sinDecidir, sinVariables) {
        this.$sinDecidir.toggleClass('d-none', sinDecidir === 0).text(
            `${sinDecidir} documento(s) condicional(es) sin decidir en el paso 2 no se incluyeron en el Excel.`
        );
        this.$sinVariables.toggleClass('d-none', sinVariables.length === 0).text(
            `Sin variables asignadas (no aportan columnas): ${sinVariables.join(', ')}.`
        );
    }

    async descargar() {
        this.$descargar.prop('disabled', true);
        try {
            const res = await peticiones.descargar(this.url, 'descargarExcel', { id: this.idExpediente });
            if (!res.success) notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$descargar.prop('disabled', false);
        }
    }
}
