class HistorialEventos {
    constructor($lista, $vacio) {
        this.$lista = $lista;
        this.$vacio = $vacio;
        this.etiquetasVariables = { agregadas: 'Agregadas', quitadas: 'Quitadas' };
    }

    pintar(eventos) {
        this.$lista.empty();
        this.$vacio.toggleClass('d-none', eventos.length > 0);
        eventos.forEach((evento) => {
            const nivel = String(evento.nivel).toLowerCase();
            const $meta = $('<div>', { class: 'evento-meta d-flex justify-content-between gap-2' })
                .append($('<span>', { class: 'fw-semibold', text: evento.accion }))
                .append($('<span>', { text: evento.fecha }));
            const $tarjeta = $('<div>', { class: `evento-historial nivel-${nivel}` })
                .append($meta)
                .append($('<div>', { class: 'evento-texto', text: evento.evento }))
                .append($('<div>', { class: 'evento-meta', text: evento.usuario }));

            const $detalle = this.detalle(evento.cambios);
            if ($detalle) {
                const $ver = $('<button>', { type: 'button', class: 'btn btn-link btn-sm p-0 mt-1 btnVerDetalle', text: 'Ver detalle' });
                $ver.on('click', () => {
                    const visible = $detalle.toggleClass('d-none').hasClass('d-none') === false;
                    $ver.text(visible ? 'Ocultar detalle' : 'Ver detalle');
                });
                $tarjeta.append($ver).append($detalle.addClass('d-none'));
            }
            this.$lista.append($tarjeta);
        });
    }

    detalle(cambios) {
        if (!cambios) return null;
        const $detalle = $('<div>', { class: 'evento-detalle' });

        ['agregadas', 'quitadas'].forEach((clave) => {
            if (!cambios[clave]) return;
            this.titulo($detalle, this.etiquetasVariables[clave]);
            cambios[clave].forEach((v) => this.linea($detalle, clave === 'agregadas' ? 'cambio-mas' : 'cambio-menos', v.tag, v.texto));
        });
        if (cambios.modificadas) {
            this.titulo($detalle, 'Modificadas');
            cambios.modificadas.forEach((v) => this.antesDespues($detalle, v.tag, v.antes, v.despues));
        }
        if (cambios.parrafos) {
            this.titulo($detalle, `Párrafos (${cambios.parrafos.length} de ${cambios.enviados})`);
            cambios.parrafos.forEach((p) => this.antesDespues($detalle, '', p.antes, p.despues));
        }
        if (cambios.archivo_anterior) this.linea($detalle, 'cambio-menos', 'Documento anterior', cambios.archivo_anterior);
        if (cambios.archivo_nuevo) this.linea($detalle, 'cambio-mas', 'Documento nuevo', cambios.archivo_nuevo);

        return $detalle.children().length > 0 ? $detalle : null;
    }

    titulo($detalle, texto) {
        $detalle.append($('<div>', { class: 'evento-detalle-titulo', text: texto }));
    }

    linea($detalle, clase, etiqueta, texto) {
        const $linea = $('<div>', { class: `evento-cambio ${clase}` }).append($('<b>', { text: etiqueta }));
        if (texto) $linea.append($('<span>', { text: `: ${texto}` }));
        $detalle.append($linea);
    }

    antesDespues($detalle, etiqueta, antes, despues) {
        const $linea = $('<div>', { class: 'evento-cambio' });
        if (etiqueta) $linea.append($('<b>', { text: `${etiqueta}: ` }));
        $linea
            .append($('<span>', { class: 'cambio-antes', text: antes || '(vacío)' }))
            .append($('<span>', { text: ' → ' }))
            .append($('<span>', { class: 'cambio-despues', text: despues || '(vacío)' }));
        $detalle.append($linea);
    }

    vaciar() {
        this.$lista.empty();
        this.$vacio.removeClass('d-none');
    }
}
