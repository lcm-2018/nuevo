class PaqueteDocumental {
    constructor(extractor) {
        this.extractor = extractor;
        this.modalidad = null;
        this.url = $('#host').val() + '/src/contratacion/configuracion/paquetes/controller/PaquetesController.php';

        this.$modal = $('#modalPaquete');
        this.$panel = $('#panelDocumento');
        this.$form = $('#formDocumentoPaquete');
        this.$editando = $('#editandoDocumento');
        this.$selector = $('#selectorDocumento');
        this.$tipo = $('#tipoDocumentoPaquete');
        this.$regla = $('#reglaDocumentoPaquete');
        this.$detalle = $('#detalleDocumento');
        this.$guardar = $('#btnGuardarPaquete');
        this.$agregar = $('#btnAgregarDocumento');
        this.$avisoCambios = $('#avisoCambios');
        this.$pestanaObligatorios = $('#pestanaObligatorios');
        this.$pestanaCondicionales = $('#pestanaCondicionales');

        this.listas = {
            OBLIGATORIO: $('#listaObligatorios'),
            CONDICIONAL: $('#listaCondicionales'),
        };
        this.vacios = {
            OBLIGATORIO: $('#vacioObligatorios'),
            CONDICIONAL: $('#vacioCondicionales'),
        };

        this.contexto = { id_modalidad: 0, id_esquema: 0 };
        this.paquete = [];
        this.disponibles = [];
        this.tipos = {};
        this.puedeEditar = false;
        this.cambios = false;
        this.alGuardar = null;
        this.sortables = [];

        this.registrarEventos();
    }

    abrir(idModalidad, idEsquema, alGuardar) {
        this.contexto = { id_modalidad: Number(idModalidad), id_esquema: Number(idEsquema) };
        this.alGuardar = alGuardar || null;
        this.$pestanaObligatorios.tab('show');
        this.$modal.modal('show');
        this.cargar();
    }

    registrarEventos() {
        this.$selector.on('change', () => {
            const valor = this.$selector.val();
            this.mostrarDetalle(this.disponibles.find((d) => String(d.id_documento) === valor) || null);
        });
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.aplicarPanel();
        });
        $('#btnCancelarPanel').on('click', () => this.cerrarPanel());
        this.$agregar.on('click', () => this.abrirPanelAgregar());
        this.$guardar.on('click', () => this.guardar());

        this.$modal
            .on('click', '.btnEditarItem', (e) => this.abrirPanelEditar(this.idDeTarjeta(e)))
            .on('click', '.btnQuitarItem', (e) => this.quitar(this.idDeTarjeta(e)))
            .on('click', '.btnExtractorItem', (e) => this.abrirExtractor(this.idDeTarjeta(e)))
            .on('hide.bs.modal', (e) => this.alCerrar(e))
            .on('hidden.bs.modal', () => this.limpiar());
        $('#modalExtractor').on('hidden.bs.modal', () => {
            if ($('.modal.show').length > 0) $('body').addClass('modal-open');
        });

        $(window).on('beforeunload', (e) => {
            if (!this.cambios) return;
            e.preventDefault();
            e.originalEvent.returnValue = '';
            return '';
        });
    }

    idDeTarjeta(e) {
        return Number($(e.currentTarget).closest('.item-paquete').data('id'));
    }

    marcarCambios(hayCambios) {
        this.cambios = hayCambios;
        this.$avisoCambios.toggleClass('d-none', !hayCambios);
        this.$guardar.prop('disabled', !this.puedeEditar || !hayCambios);
    }

    boton(clase, titulo, icono) {
        return $('<button>', { type: 'button', class: `btn btn-sm btn-light ${clase}`, title: titulo })
            .append($('<i>', { class: icono }));
    }

    tarjeta(item, numero) {
        const $titulo = $('<div>', { class: 'item-titulo', text: `${numero}. ${item.nombre} ` })
            .append($('<span>', {
                class: item.tipo === 'OBLIGATORIO' ? 'badge bg-success-subtle text-success ms-1' : 'badge bg-warning-subtle text-warning-emphasis ms-1',
                text: this.tipos[item.tipo] || item.tipo,
            }));
        if (!item.activo) $titulo.append($('<span>', { class: 'badge bg-secondary ms-1', text: 'Documento inactivo' }));

        const meta = [`Responsable: ${item.responsable || 'Sin definir'}`, item.fase];
        if (item.caracter) meta.push(item.caracter);

        const $cuerpo = $('<div>', { class: 'flex-grow-1' })
            .append($titulo)
            .append($('<div>', { class: 'item-meta', text: meta.join(' • ') }));
        if (item.regla) $cuerpo.append($('<div>', { class: 'item-regla', text: item.regla }));

        const $fila = $('<div>', { class: 'item-paquete' + (item.activo ? '' : ' inactivo'), 'data-id': item.id_documento })
            .append($('<i>', { class: 'fas fa-grip-vertical asa-paquete' }))
            .append($('<div>', { class: 'icono-item' }).append($('<i>', { class: item.tipo === 'OBLIGATORIO' ? 'fas fa-file-alt' : 'fas fa-file-signature' })))
            .append($cuerpo)
            .append($('<button>', {
                type: 'button',
                class: 'badge-extractor btnExtractorItem ' + (item.variables > 0 ? 'con-variables' : 'sin-variables'),
                title: (item.plantilla ? `Plantilla guardada el ${item.plantilla}. ` : 'Sin plantilla del documento. ') + 'Configurar plantilla y variables del documento',
            })
                .append($('<i>', { class: item.plantilla ? 'fas fa-file-signature me-1' : 'fas fa-highlighter me-1' }))
                .append($('<span>', { text: item.variables > 0 ? `${item.variables} ${item.variables === 1 ? 'variable' : 'variables'}` : 'Configurar documento' })));

        if (this.puedeEditar) {
            $fila.append(this.boton('btnEditarItem', 'Exigibilidad y observaciones', 'fas fa-sliders-h'));
            $fila.append(this.boton('text-danger btnQuitarItem', 'Quitar del paquete', 'fas fa-trash-alt'));
        }

        return $fila;
    }

    pintar() {
        $.each(this.listas, (tipo, $lista) => {
            const items = this.paquete.filter((item) => item.tipo === tipo);
            $lista.empty().append(items.map((item, i) => this.tarjeta(item, i + 1)));
            $lista.toggleClass('solo-lectura', !this.puedeEditar);
            this.vacios[tipo].toggleClass('d-none', items.length > 0);
        });
        const obligatorios = this.paquete.filter((item) => item.tipo === 'OBLIGATORIO').length;
        $('#conteoObligatorios').text(obligatorios);
        $('#conteoCondicionales').text(this.paquete.length - obligatorios);
        $('#conteoTotal').text(this.paquete.length);
    }

    reordenarDesdeDom() {
        const porId = new Map(this.paquete.map((item) => [String(item.id_documento), item]));
        this.paquete = $.map(this.listas, ($lista) => $lista.children('.item-paquete')
            .map((indice, fila) => porId.get(String($(fila).data('id'))))
            .get()).filter(Boolean);
        this.marcarCambios(true);
        this.pintar();
    }

    iniciarOrdenamiento() {
        this.sortables.forEach((sortable) => sortable.destroy());
        this.sortables = [];
        if (typeof Sortable === 'undefined' || !this.puedeEditar) return;
        $.each(this.listas, (tipo, $lista) => {
            this.sortables.push(Sortable.create($lista[0], {
                handle: '.asa-paquete',
                animation: 150,
                forceFallback: true,
                ghostClass: 'sortable-ghost',
                onEnd: () => this.reordenarDesdeDom(),
            }));
        });
    }

    llenarTipos() {
        this.$tipo.empty();
        $.each(this.tipos, (valor, texto) => this.$tipo.append($('<option>', { value: valor, text: texto })));
        selects.refrescar(this.$tipo);
    }

    llenarSelectorDocumentos() {
        const asignados = new Set(this.paquete.map((item) => item.id_documento));
        const grupos = {};
        this.$selector.empty().append($('<option>', { value: '', text: '' }));
        this.disponibles
            .filter((documento) => !asignados.has(documento.id_documento))
            .forEach((documento) => {
                if (!grupos[documento.fase]) {
                    grupos[documento.fase] = $('<optgroup>', { label: documento.fase }).appendTo(this.$selector);
                }
                grupos[documento.fase].append($('<option>', { value: documento.id_documento, text: documento.nombre }));
            });
        selects.refrescar(this.$selector);
        return Object.keys(grupos).length > 0;
    }

    mostrarDetalle(documento) {
        this.$detalle.empty();
        if (!documento) return;
        this.$detalle.append($('<div>', {
            text: `${documento.fase} • Responsable: ${documento.responsable || 'Sin definir'}${documento.caracter ? ' • ' + documento.caracter : ''}`,
        }));
        if (documento.descripcion) this.$detalle.append($('<div>', { class: 'fst-italic', text: documento.descripcion }));
    }

    cerrarPanel() {
        this.$panel.addClass('d-none');
        this.$editando.val('0');
    }

    mostrarPanel() {
        this.$panel.removeClass('d-none');
        this.$panel[0].scrollIntoView({ block: 'nearest' });
    }

    pestanaActiva() {
        return this.$pestanaCondicionales.hasClass('active') ? 'CONDICIONAL' : 'OBLIGATORIO';
    }

    abrirPanelAgregar() {
        if (!this.llenarSelectorDocumentos()) {
            notificador.advertencia('Todos los documentos activos ya están en el paquete.');
            return;
        }
        this.$editando.val('0');
        $('#tituloPanelDocumento').html('<i class="fas fa-plus-circle me-1"></i>Agregar documento');
        $('#grupoSelectorDocumento').removeClass('d-none');
        $('#grupoNombreDocumento').addClass('d-none');
        this.$selector.val('').trigger('change');
        this.$tipo.val(this.pestanaActiva()).trigger('change');
        this.$regla.val('');
        this.mostrarDetalle(null);
        this.mostrarPanel();
    }

    abrirPanelEditar(idDocumento) {
        const item = this.paquete.find((elemento) => elemento.id_documento === idDocumento);
        if (!item) return;
        this.$editando.val(String(idDocumento));
        $('#tituloPanelDocumento').html('<i class="fas fa-sliders-h me-1"></i>Exigibilidad del documento');
        $('#grupoSelectorDocumento').addClass('d-none');
        $('#grupoNombreDocumento').removeClass('d-none');
        $('#nombreDocumentoEditado').text(item.nombre);
        this.$tipo.val(item.tipo).trigger('change');
        this.$regla.val(item.regla);
        this.mostrarDetalle(item);
        this.mostrarPanel();
    }

    aplicarPanel() {
        const editando = Number(this.$editando.val());
        const tipo = this.$tipo.val();
        const regla = $.trim(this.$regla.val());

        if (editando > 0) {
            const item = this.paquete.find((elemento) => elemento.id_documento === editando);
            if (item.tipo !== tipo) {
                this.paquete = this.paquete.filter((elemento) => elemento !== item).concat(item);
            }
            item.tipo = tipo;
            item.regla = regla;
        } else {
            const documento = this.disponibles.find((d) => String(d.id_documento) === this.$selector.val());
            if (!documento) {
                notificador.advertencia('¡Seleccione el documento a agregar!');
                return;
            }
            this.paquete.push($.extend({}, documento, { tipo, regla, activo: true, plantilla: '', variables: 0 }));
        }

        this.cerrarPanel();
        this.marcarCambios(true);
        this.pintar();
        (tipo === 'CONDICIONAL' ? this.$pestanaCondicionales : this.$pestanaObligatorios).tab('show');
    }

    async quitar(idDocumento) {
        const item = this.paquete.find((elemento) => elemento.id_documento === idDocumento);
        const confirmado = await notificador.confirmar(
            '¿Quitar el documento del paquete?',
            item && (item.plantilla || item.variables > 0)
                ? 'Al guardar se eliminarán también sus variables y su plantilla.'
                : 'El cambio se aplica al guardar la configuración.'
        );
        if (!confirmado) return;
        this.paquete = this.paquete.filter((elemento) => elemento.id_documento !== idDocumento);
        this.marcarCambios(true);
        this.pintar();
    }

    sinCambiosPendientes() {
        if (!this.cambios) return true;
        notificador.advertencia('Guarde la configuración del paquete antes de continuar.');
        return false;
    }

    abrirExtractor(idDocumento) {
        if (!this.sinCambiosPendientes()) return;
        const item = this.paquete.find((elemento) => elemento.id_documento === idDocumento);
        if (!item) return;
        this.extractor.abrir(this.contexto, item, (resumen) => {
            $.extend(item, resumen);
            this.pintar();
        });
    }

    async alCerrar(e) {
        if (!this.cambios) return;
        e.preventDefault();
        const salir = await notificador.confirmar('Hay cambios sin guardar', '¿Desea cerrar sin guardar el paquete?');
        if (salir) {
            this.marcarCambios(false);
            this.$modal.modal('hide');
        }
    }

    limpiar() {
        this.paquete = [];
        this.disponibles = [];
        this.cerrarPanel();
        this.modalidad = null;
        this.pintarPlantillaGeneral('');
        $('#nombreModalidadPaquete, #codigoModalidadPaquete, #esquemaPaquete, #vigenciaPaquete').text('—');
        this.marcarCambios(false);
        this.pintar();
    }

    async cargar() {
        try {
            const res = await peticiones.enviar(this.url, 'obtener', this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                this.$modal.modal('hide');
                return;
            }
            const { modalidad, paquete, disponibles, tipos, puedeEditar } = res.datos;
            $('#nombreModalidadPaquete').text(modalidad.nombre);
            $('#codigoModalidadPaquete').text(modalidad.codigo);
            $('#esquemaPaquete').text(modalidad.esquema);
            $('#vigenciaPaquete').text(modalidad.vigencia);
            this.modalidad = modalidad;
            this.paquete = paquete;
            this.disponibles = disponibles;
            this.tipos = tipos;
            this.puedeEditar = puedeEditar;
            $('#avisoSoloLectura').toggleClass('d-none', puedeEditar);
            this.$agregar.prop('disabled', !puedeEditar);
            this.llenarTipos();
            this.cerrarPanel();
            this.marcarCambios(false);
            this.pintar();
            this.iniciarOrdenamiento();
        } catch (error) {
            notificador.excepcion(error);
            this.$modal.modal('hide');
        }
    }

    async guardar() {
        this.$guardar.prop('disabled', true);
        try {
            const documentos = this.paquete.map((item) => ({
                id_documento: item.id_documento,
                tipo: item.tipo,
                regla: item.regla,
            }));
            const res = await peticiones.enviar(this.url, 'guardar', $.extend({}, this.contexto, { documentos }));
            if (res.success) {
                notificador.exito(res.mensaje);
                this.marcarCambios(false);
                if (typeof this.alGuardar === 'function') this.alGuardar();
                await this.cargar();
            } else {
                notificador.advertencia(res.mensaje);
                this.$guardar.prop('disabled', false);
            }
        } catch (error) {
            notificador.excepcion(error);
            this.$guardar.prop('disabled', false);
        }
    }
}
