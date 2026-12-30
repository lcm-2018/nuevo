class PasoDocumentos {
    constructor(url, word) {
        this.url = url;
        this.word = word;
        this.$cuerpo = $('#cuerpoDocumentos');
        this.$vacio = $('#vacioDocumentos');
        this.$resumen = $('#resumenDocumentos');
        this.$aviso = $('#avisoDocumentosLectura');
        this.$guardar = $('#btnGuardarDocumentos');

        this.idExpediente = 0;
        this.puedeEditar = false;
        this.alGuardar = null;

        new DobleClicFila(this.$cuerpo.closest('table'));
        this.$cuerpo.on('change', '.interruptor-aplica', () => this.actualizarResumen());
        this.$guardar.on('click', () => this.guardar());
        this.$cuerpo.on('click', '.btnAbrirWord', (e) => {
            const $boton = $(e.currentTarget);
            this.abrirWord($boton.data('tipo'), Number($boton.data('documento')), String($boton.data('nombre')));
        });
    }

    abrirWord(tipo, idDocumento, nombre) {
        this.word.abrir({ id: this.idExpediente, tipo, id_documento: idDocumento }, nombre, () => this.cargar(this.idExpediente, this.alGuardar));
    }

    botonWord(tipo, idDocumento, nombre, puedeEditar) {
        return $('<button>', {
            type: 'button',
            class: 'btn btn-outline-sofia btn-sm btnAbrirWord',
            'data-tipo': tipo,
            'data-documento': idDocumento,
            'data-nombre': nombre,
            'data-principal': 1,
            title: puedeEditar ? 'Abrir y editar el documento (o doble clic en la fila)' : 'Ver el documento (o doble clic en la fila)',
        }).append($('<i>', { class: `fas ${puedeEditar ? 'fa-pen' : 'fa-eye'} me-1` })).append($('<span>', { text: puedeEditar ? 'Abrir y editar' : 'Ver' }));
    }

    async cargar(idExpediente, alGuardar) {
        this.idExpediente = idExpediente;
        this.alGuardar = alGuardar || null;
        try {
            const res = await peticiones.enviar(this.url, 'documentos', { id: idExpediente });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.puedeEditar = Boolean(res.datos.puedeEditar);
            this.pintarDocumentos(res.datos.documentos);
            this.$aviso.toggleClass('d-none', this.puedeEditar);
            this.$guardar.toggleClass('d-none', !this.puedeEditar);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    insignia(clase, texto, icono) {
        return $('<span>', { class: `badge ${clase}` }).append($('<i>', { class: `fas ${icono} me-1` })).append($('<span>', { text: texto }));
    }

    pintarDocumentos(documentos) {
        this.$cuerpo.empty();
        this.$vacio.toggleClass('d-none', documentos.length > 0);

        documentos.forEach((d) => {
            const obligatorio = d.tipo === 'OBLIGATORIO';
            const $nombre = $('<td>')
                .append($('<div>', { class: 'fw-semibold' }).append($('<span>', { text: d.nombre })).append(d.es_copia ? this.insignia('bg-primary-subtle text-primary-emphasis ms-2', 'Copia del expediente', 'fa-copy') : null))
                .append(d.regla ? $('<div>', { class: 'cfg-secundario text-wrap', text: d.regla }) : null);

            let $aplica;
            if (obligatorio) {
                $aplica = $('<span>', { class: 'badge bg-secondary-subtle text-secondary-emphasis', text: 'Siempre' });
            } else {
                const $interruptor = $('<input>', { type: 'checkbox', class: 'form-check-input interruptor-aplica', 'data-id': d.id_documento, 'data-word': d.tiene_word ? 1 : 0 })
                    .prop('checked', d.aplica === true)
                    .prop('disabled', !this.puedeEditar);
                $aplica = $('<div>', { class: 'form-check form-switch d-inline-block mb-0' }).append($interruptor);
                if (d.aplica === null) $aplica = $('<div>').append($aplica).append($('<div>', { class: 'cfg-secundario', text: 'Sin definir' }));
            }

            this.$cuerpo.append(
                $('<tr>', { 'data-obligatorio': obligatorio ? 1 : 0, 'data-word': d.tiene_word ? 1 : 0, 'data-definido': obligatorio || d.aplica !== null ? 1 : 0 })
                    .append($('<td>', { text: d.fase }))
                    .append($nombre)
                    .append($('<td>', { class: 'text-center' }).append($('<span>', {
                        class: `badge ${obligatorio ? 'bg-primary-subtle text-primary-emphasis' : 'bg-info-subtle text-info-emphasis'}`,
                        text: obligatorio ? 'Obligatorio' : 'Condicional',
                    })))
                    .append($('<td>', { class: 'text-center', text: d.variables }))
                    .append($('<td>', { class: 'text-center' }).append(d.tiene_word
                        ? this.insignia('bg-success-subtle text-success-emphasis', 'Cargado', 'fa-check-circle')
                        : this.insignia('bg-warning-subtle text-warning-emphasis', 'Pendiente', 'fa-exclamation-triangle')))
                    .append($('<td>', { class: 'text-center' }).append($aplica))
                    .append($('<td>', { class: 'text-center text-nowrap' }).append(d.tiene_word ? this.botonWord('DOCUMENTO', d.id_documento, d.nombre, this.puedeEditar) : $('<span>', { class: 'text-muted small', text: 'Sin Word' })))
            );
        });
        this.actualizarResumen();
    }

    actualizarResumen() {
        const $filas = this.$cuerpo.children('tr');
        let obligatorios = 0;
        let condicionales = 0;
        let aplican = 0;
        let sinDefinir = 0;
        let sinWord = 0;

        $filas.each((indice, fila) => {
            const $fila = $(fila);
            const obligatorio = Number($fila.data('obligatorio')) === 1;
            const tieneWord = Number($fila.data('word')) === 1;
            if (obligatorio) {
                obligatorios++;
                if (!tieneWord) sinWord++;
                return;
            }
            condicionales++;
            const $interruptor = $fila.find('.interruptor-aplica');
            if ($interruptor.prop('checked')) {
                aplican++;
                if (!tieneWord) sinWord++;
            } else if (Number($fila.data('definido')) === 0) {
                sinDefinir++;
            }
        });

        this.$resumen.empty()
            .append(this.insignia('bg-primary-subtle text-primary-emphasis', `${obligatorios} obligatorios`, 'fa-asterisk'))
            .append(this.insignia('bg-info-subtle text-info-emphasis', `${aplican} de ${condicionales} condicionales aplican`, 'fa-check'));
        if (sinDefinir > 0) this.$resumen.append(this.insignia('bg-warning-subtle text-warning-emphasis', `${sinDefinir} sin definir`, 'fa-question-circle'));
        if (sinWord > 0) this.$resumen.append(this.insignia('bg-warning-subtle text-warning-emphasis', `${sinWord} sin documento`, 'fa-exclamation-triangle'));
    }

    async guardar() {
        const aplican = this.$cuerpo.find('.interruptor-aplica:checked').map((indice, campo) => Number($(campo).data('id'))).get();

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'guardarDocumentos', { id: this.idExpediente, aplican });
            if (res.success) {
                notificador.exito(res.mensaje);
                await this.cargar(this.idExpediente, this.alGuardar);
                if (typeof this.alGuardar === 'function') this.alGuardar();
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$guardar.prop('disabled', false);
        }
    }
}
