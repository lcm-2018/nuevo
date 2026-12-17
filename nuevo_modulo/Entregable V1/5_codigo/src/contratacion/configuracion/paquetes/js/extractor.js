class ExtractorVariables {
    constructor() {
        this.url = $('#host').val() + '/src/contratacion/configuracion/paquetes/controller/PaquetesController.php';
        this.maxBytes = 5 * 1024 * 1024;
        this.maxTexto = 1000;
        this.patronTag = /^[A-Z][A-Z0-9_]*$/;

        this.$modal = $('#modalExtractor');
        this.$documento = $('#documentoExtractor');
        this.$aviso = $('#avisoExtractorLectura');
        this.$estadoPlantilla = $('#estadoPlantillaDocumento');
        this.$subir = $('#btnSubirPlantillaDocumento');
        this.$archivo = $('#archivoPlantillaDocumento');
        this.$tomar = $('#btnTomarVariables');
        this.$descargar = $('#btnDescargarPlantillaDocumento');
        this.$eliminar = $('#btnEliminarPlantillaDocumento');
        this.$zonaCarga = $('#zonaCargaDocumento');
        this.$sinWord = $('#sinWordDocumento');
        this.$contenedorEditor = $('#editorDocumento');
        this.$ayuda = $('#ayudaPlantillaDocumento');
        this.$manual = $('#btnAgregarManual');
        this.$tarjetas = $('#tarjetasVariables');
        this.$vacio = $('#vacioTarjetas');
        this.$conteo = $('#conteoVariablesExtractor');
        this.$sugerencias = $('#sugerenciasVariables');
        this.$avisoCambios = $('#avisoCambiosExtractor');
        this.$guardar = $('#btnGuardarExtractor');
        this.$pestanaVariables = $('#pestanaVariablesExtractor');
        this.$pestanaHistorial = $('#pestanaHistorialExtractor');
        this.historial = new HistorialEventos($('#listaHistorial'), $('#vacioHistorial'));
        this.$recargarHistorial = $('#btnRecargarHistorial');
        this.$paneles = $('#panelesExtractor');
        this.$divisor = $('#divisorExtractor');
        this.claveAncho = 'extractor.anchoPlantilla';
        this.anchoInicial = 62;
        this.anchoMinimo = 35;
        this.anchoMaximo = 80;

        this.editor = new EditorWord(this.$contenedorEditor, {
            botonSeleccion: { texto: 'Variable', alPulsar: (texto) => this.crearDesdeSeleccion(texto) },
            alEditar: () => this.marcarCambios(true),
        });

        this.contexto = {};
        this.datos = null;
        this.variables = [];
        this.plantilla = this.plantillaVacia();
        this.catalogo = new Map();
        this.categorias = [];
        this.puedeEditar = false;
        this.cambios = false;
        this.alCambiar = null;
        this.siguienteRef = 1;

        this.registrarEventos();
        this.registrarDivisor();
    }

    plantillaVacia() {
        return { tiene: false, nombre: '', fecha: '' };
    }

    abrir(contexto, documento, alCambiar) {
        this.contexto = $.extend({}, contexto, { id_documento: documento.id_documento });
        this.alCambiar = alCambiar || null;
        this.$documento.text(documento.nombre);
        this.$modal.modal('show');
        this.cargar();
    }

    registrarEventos() {
        this.$archivo.on('change', () => {
            const archivo = this.$archivo.prop('files')[0];
            this.$archivo.val('');
            if (archivo) this.subir(archivo);
        });
        this.$zonaCarga
            .on('dragover dragenter', (e) => {
                e.preventDefault();
                this.$zonaCarga.addClass('arrastrando');
            })
            .on('dragleave dragend', () => this.$zonaCarga.removeClass('arrastrando'))
            .on('drop', (e) => {
                e.preventDefault();
                this.$zonaCarga.removeClass('arrastrando');
                const archivos = e.originalEvent.dataTransfer.files;
                if (archivos.length > 0) this.subir(archivos[0]);
            });
        this.$tomar.on('click', () => this.tomarVariables());
        this.$descargar.on('click', () => this.descargar());
        this.$eliminar.on('click', () => this.eliminarWord());
        this.$manual.on('click', () => this.agregarManual());

        this.$tarjetas
            .on('input', '.tag-variable', (e) => this.cambiarTag($(e.currentTarget)))
            .on('input', '.descripcion-variable', (e) => {
                this.variableDe(e).descripcion = $(e.currentTarget).val();
                this.marcarCambios(true);
            })
            .on('change', '.categoria-variable', (e) => {
                const $campo = $(e.currentTarget);
                this.variableDe(e).id_categoria = $campo.val() || '';
                this.mostrarCamposFormulario($campo.closest('.detalle-variable'), this.variableDe(e));
                this.marcarCambios(true);
            })
            .on('change', '.tipo-dato-variable', (e) => {
                const $campo = $(e.currentTarget);
                this.variableDe(e).tipo_dato = $campo.val() || 'TEXTO';
                this.mostrarCamposFormulario($campo.closest('.detalle-variable'), this.variableDe(e));
                this.marcarCambios(true);
            })
            .on('input', '.opciones-variable', (e) => {
                this.variableDe(e).opciones = $(e.currentTarget).val();
                this.marcarCambios(true);
            })
            .on('click', '.btnQuitarTarjeta', (e) => this.quitar(this.indiceDe(e)));

        this.$guardar.on('click', () => this.guardar());
        this.$pestanaHistorial.on('shown.bs.tab', () => this.cargarHistorial());
        this.$recargarHistorial.on('click', () => this.cargarHistorial());
        this.$modal
            .on('hide.bs.modal', (e) => this.alCerrar(e))
            .on('hidden.bs.modal', () => this.limpiar());
    }

    registrarDivisor() {
        this.aplicarAncho(this.anchoGuardado());
        this.$divisor
            .on('mousedown', (e) => {
                e.preventDefault();
                const base = this.$paneles[0].getBoundingClientRect();
                this.$paneles.addClass('redimensionando');
                this.$divisor.addClass('arrastrando');
                $(document)
                    .on('mousemove.divisorExtractor', (evento) => this.aplicarAncho(((evento.clientX - base.left) / base.width) * 100))
                    .on('mouseup.divisorExtractor', () => {
                        $(document).off('.divisorExtractor');
                        this.$paneles.removeClass('redimensionando');
                        this.$divisor.removeClass('arrastrando');
                        this.guardarAncho();
                    });
            })
            .on('dblclick', () => {
                this.aplicarAncho(this.anchoInicial);
                this.guardarAncho();
            });
    }

    aplicarAncho(porcentaje) {
        this.ancho = Math.min(this.anchoMaximo, Math.max(this.anchoMinimo, porcentaje));
        this.$paneles[0].style.setProperty('--ancho-izquierdo', `${this.ancho.toFixed(1)}%`);
    }

    anchoGuardado() {
        try {
            const valor = Number(localStorage.getItem(this.claveAncho));
            return valor > 0 ? valor : this.anchoInicial;
        } catch (error) {
            console.warn('No se pudo leer el ancho guardado del extractor.', error);
            return this.anchoInicial;
        }
    }

    guardarAncho() {
        try {
            localStorage.setItem(this.claveAncho, String(this.ancho));
        } catch (error) {
            console.warn('No se pudo guardar el ancho del extractor.', error);
        }
    }

    indiceDe(e) {
        return Number($(e.currentTarget).closest('.tarjeta-variable').attr('data-indice'));
    }

    variableDe(e) {
        return this.variables[this.indiceDe(e)];
    }

    marcarCambios(hayCambios) {
        this.cambios = hayCambios;
        this.$avisoCambios.toggleClass('d-none', !hayCambios);
        this.$guardar.prop('disabled', !this.puedeEditar || !hayCambios);
    }

    async cargar() {
        this.limpiar();
        try {
            const res = await peticiones.enviar(this.url, 'extractor', this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                this.$modal.modal('hide');
                return;
            }
            this.datos = res.datos;
            this.puedeEditar = res.datos.puedeEditar;
            this.categorias = res.datos.categorias;
            this.variables = res.datos.variables.map((v) => this.conRef(v));
            this.plantilla = res.datos.plantilla;
            this.actualizarCatalogo(res.datos.catalogo);
            this.$aviso.toggleClass('d-none', this.puedeEditar);
            this.editor.habilitar(this.puedeEditar);
            this.pintarPlantilla();
            this.pintarTarjetas();
            this.marcarCambios(false);
            if (this.plantilla.tiene) await this.cargarWord();
        } catch (error) {
            notificador.excepcion(error);
            this.$modal.modal('hide');
        }
    }

    async cargarHistorial() {
        this.$recargarHistorial.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'historialDocumento', this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.historial.pintar(res.datos.eventos);
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$recargarHistorial.prop('disabled', false);
        }
    }

    actualizarCatalogo(catalogo) {
        this.catalogo = new Map(catalogo.map((v) => [v.tag, { descripcion: v.descripcion, categoria: v.categoria }]));
        this.$sugerencias.empty().append(catalogo.map((v) => $('<option>', { value: v.tag, text: v.descripcion })));
    }

    pintarPlantilla() {
        const tiene = Boolean(this.plantilla && this.plantilla.tiene);
        this.$estadoPlantilla.text(tiene ? `${this.plantilla.nombre} · ${this.plantilla.fecha}` : 'Sin documento cargado');
        this.$subir.add(this.$tomar).add(this.$manual).toggleClass('d-none', !this.puedeEditar);
        this.$tomar.toggleClass('d-none', !this.puedeEditar || !tiene);
        this.$eliminar.toggleClass('d-none', !this.puedeEditar || !tiene);
        this.$descargar.toggleClass('d-none', !tiene);
        this.$zonaCarga.toggleClass('d-none', !this.puedeEditar || tiene);
        this.$sinWord.toggleClass('d-none', this.puedeEditar || tiene || !this.datos);
        this.$contenedorEditor.toggleClass('d-none', !tiene);
        this.$ayuda.toggleClass('d-none', !this.puedeEditar || !tiene);
        if (!tiene) this.editor.vaciar();
    }

    async cargarWord() {
        const res = await peticiones.enviar(this.url, 'contenidoPlantillaDocumento', this.contexto);
        if (!res.success) {
            notificador.advertencia(res.mensaje);
            return;
        }
        try {
            await this.editor.mostrar(res.datos.contenido, this.plantilla.nombre);
        } catch (error) {
            this.editor.vaciar();
            notificador.excepcion(error);
            return;
        }
        this.refrescar();
    }

    validarArchivo(archivo) {
        if (!/\.docx$/i.test(archivo.name)) return 'Solo se admiten documentos (.docx).';
        if (archivo.size <= 0) return 'El archivo está vacío.';
        if (archivo.size > this.maxBytes) return 'El archivo supera el tamaño máximo permitido (5 MB).';
        return null;
    }

    async subir(archivo) {
        if (!this.puedeEditar) return;
        const error = this.validarArchivo(archivo);
        if (error) {
            notificador.advertencia(error);
            return;
        }
        if (this.plantilla.tiene) {
            const confirmado = await notificador.confirmar('¿Reemplazar el documento?', `Se reemplazará "${this.plantilla.nombre}" por "${archivo.name}". Las variables se conservan.`);
            if (!confirmado) return;
        }

        try {
            const res = await peticiones.enviarArchivo(this.url, 'subirPlantillaDocumento', this.contexto, 'documento', archivo);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.plantilla = res.datos;
            this.pintarPlantilla();
            await this.cargarWord();
            this.notificarCambio();
            notificador.exito(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async descargar() {
        if (this.cambios) {
            notificador.advertencia('Guarde los cambios antes de descargar la plantilla.');
            return;
        }
        try {
            const res = await peticiones.descargar(this.url, 'descargarPlantillaDocumento', this.contexto);
            if (!res.success) notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async eliminarWord() {
        const confirmado = await notificador.confirmar('¿Eliminar el documento?', 'Las variables del documento se conservan.');
        if (!confirmado) return;

        try {
            const res = await peticiones.enviar(this.url, 'eliminarPlantillaDocumento', this.contexto);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.plantilla = res.datos;
            this.pintarPlantilla();
            this.pintarTarjetas();
            this.notificarCambio();
            notificador.exito(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    conRef(variable) {
        return $.extend({ tag: '', texto: '', descripcion: '', id_categoria: '', tipo_dato: 'TEXTO', opciones: '' }, variable, { ref: String(this.siguienteRef++) });
    }

    normalizarTag(valor) {
        return valor.toUpperCase().replace(/[{}]/g, '').replace(/\s+/g, '_');
    }

    refrescar(indice = null) {
        this.pintarTarjetas();
        if (indice !== null) this.enfocar(indice);
    }

    crearDesdeSeleccion(texto) {
        if (!this.puedeEditar) return;
        texto = texto.slice(0, this.maxTexto);
        const existente = this.variables.findIndex((v) => v.texto === texto);
        if (existente >= 0) {
            notificador.advertencia('Ese dato ya está asignado a una variable del documento.');
            this.enfocar(existente);
            return;
        }
        this.variables.push(this.conRef({ texto }));
        this.marcarCambios(true);
        this.refrescar(this.variables.length - 1);
    }

    tomarVariables() {
        if (!this.puedeEditar) return;
        const tags = this.editor.literales();
        const invalidas = tags.filter((tag) => !this.patronTag.test(tag));
        const nuevas = tags.filter((tag) => this.patronTag.test(tag) && !this.variables.some((v) => v.tag === tag));
        if (nuevas.length === 0) {
            notificador.advertencia(tags.length === 0
                ? 'El documento no tiene variables escritas como {{NOMBRE}}. Seleccione los datos con el mouse y pulse + Variable.'
                : 'Todas las variables escritas en el texto ya están en la lista.');
            return;
        }

        nuevas.forEach((tag) => this.variables.push(this.conRef({ tag })));
        this.marcarCambios(true);
        this.refrescar();
        const sinCatalogo = nuevas.filter((tag) => !this.catalogo.has(tag)).length;
        const mensaje = `Se agregaron ${nuevas.length} variable(s) escritas en el documento.`
            + (sinCatalogo > 0 ? ` ${sinCatalogo} son nuevas: complete su categoría y descripción.` : '')
            + ' Luego pulse Guardar.'
            + (invalidas.length > 0 ? `\nSe omitieron por nombre no válido: ${invalidas.map((t) => `{{${t}}}`).join(', ')}.` : '');
        if (sinCatalogo > 0 || invalidas.length > 0) {
            notificador.advertencia(mensaje);
        } else {
            notificador.exito(mensaje);
        }
    }

    agregarManual() {
        if (!this.puedeEditar) return;
        this.variables.push(this.conRef({}));
        this.marcarCambios(true);
        this.refrescar(this.variables.length - 1);
    }

    quitar(indice) {
        this.variables.splice(indice, 1);
        this.marcarCambios(true);
        this.refrescar();
    }

    enfocar(indice) {
        const $tarjeta = this.$tarjetas.children(`[data-indice="${indice}"]`);
        if ($tarjeta.length === 0) return;
        const lista = this.$tarjetas[0];
        const caja = lista.getBoundingClientRect();
        const tarjeta = $tarjeta[0].getBoundingClientRect();
        if (tarjeta.top < caja.top) lista.scrollTop -= caja.top - tarjeta.top;
        else if (tarjeta.bottom > caja.bottom) lista.scrollTop += tarjeta.bottom - caja.bottom;
        const campo = $tarjeta.find('.tag-variable')[0];
        if (campo) campo.focus({ preventScroll: true });
    }

    cambiarTag($input) {
        const normalizado = this.normalizarTag($input.val());
        if (normalizado !== $input.val()) $input.val(normalizado);
        const $tarjeta = $input.closest('.tarjeta-variable');
        const variable = this.variables[Number($tarjeta.attr('data-indice'))];
        variable.tag = normalizado;
        this.marcarCambios(true);
        this.pintarDetalle($tarjeta, variable);
    }

    pintarTarjetas() {
        this.$tarjetas.empty().append(this.variables.map((variable, indice) => this.tarjeta(variable, indice)));
        this.$tarjetas.children('.tarjeta-variable').each((indice, elemento) => this.pintarDetalle($(elemento), this.variables[indice]));
        this.$conteo.text(this.variables.length);
        this.$vacio.toggleClass('d-none', this.variables.length > 0);
    }

    coincidencias(variable) {
        if (!variable.texto || !this.editor.tieneDocumento()) return null;
        const veces = this.editor.contar(variable.texto);
        return veces === 0
            ? $('<div>', { class: 'info-variable text-danger mb-1', text: 'No se encontró en el documento: no se reemplazará.' })
            : $('<div>', { class: 'info-variable mb-1', text: veces === 1 ? 'Aparece 1 vez en el documento.' : `Aparece ${veces} veces en el documento: se reemplazan todas.` });
    }

    tarjeta(variable, indice) {
        const $cabecera = $('<div>', { class: 'd-flex align-items-start gap-2 mb-1' })
            .append($('<div>', {
                class: 'texto-origen flex-grow-1' + (variable.texto ? '' : ' vacio'),
                text: variable.texto ? `“${variable.texto}”` : 'Sin texto en el documento',
            }));
        if (this.puedeEditar) {
            $cabecera.append($('<button>', { type: 'button', class: 'btn btn-sm btn-light text-danger py-0 btnQuitarTarjeta', title: 'Quitar variable' })
                .append($('<i>', { class: 'fas fa-times' })));
        }

        return $('<div>', { class: 'tarjeta-variable', 'data-indice': indice })
            .append($cabecera)
            .append(this.coincidencias(variable))
            .append($('<div>', { class: 'input-group input-group-sm' })
                .append($('<span>', { class: 'input-group-text', text: '{{' }))
                .append($('<input>', {
                    type: 'text',
                    class: 'form-control tag-variable',
                    list: 'sugerenciasVariables',
                    maxlength: 60,
                    placeholder: 'NOMBRE_VARIABLE',
                    autocomplete: 'off',
                    disabled: !this.puedeEditar,
                }).val(variable.tag))
                .append($('<span>', { class: 'input-group-text', text: '}}' })))
            .append($('<div>', { class: 'detalle-variable mt-1' }));
    }

    modoDetalle(variable) {
        if (variable.tag === '') return 'vacio';
        if (!this.patronTag.test(variable.tag)) return 'invalido';
        return this.catalogo.has(variable.tag) ? `catalogo:${variable.tag}` : 'nueva';
    }

    pintarDetalle($tarjeta, variable) {
        const modo = this.modoDetalle(variable);
        if ($tarjeta.attr('data-modo') === modo) return;
        $tarjeta.attr('data-modo', modo)
            .toggleClass('nueva', modo === 'nueva')
            .toggleClass('invalida', modo === 'invalido');

        const $detalle = $tarjeta.find('.detalle-variable').empty();
        if (modo === 'vacio') {
            $detalle.append($('<div>', { class: 'info-variable', text: 'Escriba el nombre de la variable o elija una del catálogo.' }));
        } else if (modo === 'invalido') {
            $detalle.append($('<div>', { class: 'info-variable text-danger', text: 'Use mayúsculas, números y guion bajo, iniciando con letra (ej. CEDULA_CONTRATISTA).' }));
        } else if (modo === 'nueva') {
            $detalle.append(this.camposNueva(variable));
            selects.iniciar($detalle.find('select'));
        } else {
            const catalogo = this.catalogo.get(variable.tag);
            $detalle.append($('<div>', { class: 'info-variable' })
                .append($('<span>', { class: 'badge bg-success-subtle text-success me-1', text: catalogo.categoria }))
                .append($('<span>', { text: catalogo.descripcion })));
        }
    }

    esFormulario(variable) {
        return $.trim(this.nombreCategoria(variable.id_categoria)).toLowerCase() === 'formulario';
    }

    mostrarCamposFormulario($detalle, variable) {
        const esFormulario = this.esFormulario(variable);
        $detalle.find('.campos-formulario').toggleClass('d-none', !esFormulario);
        $detalle.find('.grupo-opciones-variable').toggleClass('d-none', !esFormulario || variable.tipo_dato !== 'TEXTO');
    }

    nombreCategoria(id) {
        const categoria = this.categorias.find((c) => String(c.id) === String(id));
        return categoria ? categoria.nombre : '';
    }

    camposNueva(variable) {
        const $categoria = $('<select>', {
            class: 'form-select form-select-sm categoria-variable js-select2',
            'data-placeholder': 'Categoría',
            disabled: !this.puedeEditar,
        }).append($('<option>', { value: '', text: '' }));
        this.categorias.forEach((c) => $categoria.append($('<option>', { value: String(c.id), text: c.nombre })));
        $categoria.val(variable.id_categoria || '');

        return $('<div>')
            .append($('<div>', { class: 'info-variable mb-1' })
                .append($('<span>', { class: 'badge bg-primary-subtle text-primary me-1', text: 'Nueva' }))
                .append($('<span>', { text: 'Se agregará al catálogo de variables al guardar.' })))
            .append($('<div>', { class: 'row g-1' })
                .append($('<div>', { class: 'col-5' }).append($categoria))
                .append($('<div>', { class: 'col-7' }).append($('<input>', {
                    type: 'text',
                    class: 'form-control form-control-sm descripcion-variable',
                    maxlength: 200,
                    placeholder: 'Descripción',
                    disabled: !this.puedeEditar,
                }).val(variable.descripcion))))
            .append(this.camposFormulario(variable));
    }

    camposFormulario(variable) {
        const $tipo = $('<select>', {
            class: 'form-select form-select-sm tipo-dato-variable js-select2',
            'data-placeholder': 'Tipo de campo',
            disabled: !this.puedeEditar,
        });
        [['TEXTO', 'Texto corto (o lista)'], ['TEXTO_LARGO', 'Texto largo'], ['NUMERO', 'Número'], ['FECHA', 'Fecha']].forEach(([valor, texto]) => $tipo.append($('<option>', { value: valor, text: texto })));
        $tipo.val(variable.tipo_dato || 'TEXTO');

        const visible = this.esFormulario(variable);
        return $('<div>', { class: 'campos-formulario mt-1' + (visible ? '' : ' d-none') })
            .append($('<div>', { class: 'info-variable mb-1' })
                .append($('<span>', { class: 'badge bg-info-subtle text-info-emphasis me-1', text: 'Formulario' }))
                .append($('<span>', { text: 'Se diligencia en Contratación; no va en el Excel.' })))
            .append($tipo)
            .append($('<div>', { class: 'grupo-opciones-variable mt-1' + (visible && (variable.tipo_dato || 'TEXTO') === 'TEXTO' ? '' : ' d-none') })
                .append($('<input>', {
                    type: 'text',
                    class: 'form-control form-control-sm opciones-variable',
                    maxlength: 500,
                    placeholder: 'Lista de opciones (opcional): A | B | C',
                    disabled: !this.puedeEditar,
                }).val(variable.opciones || '')));
    }

    validar() {
        const vistos = new Set();
        for (let indice = 0; indice < this.variables.length; indice++) {
            const variable = this.variables[indice];
            const nombre = `{{${variable.tag}}}`;
            let error = null;
            if (variable.tag === '') error = `La variable ${indice + 1} no tiene nombre.`;
            else if (!this.patronTag.test(variable.tag)) error = `El nombre ${nombre} no es válido: use mayúsculas, números y guion bajo, iniciando con letra.`;
            else if (vistos.has(variable.tag)) error = `La variable ${nombre} está repetida en el documento.`;
            else if (!this.catalogo.has(variable.tag) && !variable.id_categoria) error = `Seleccione la categoría de la variable nueva ${nombre}.`;
            else if (!this.catalogo.has(variable.tag) && $.trim(variable.descripcion) === '') error = `Escriba la descripción de la variable nueva ${nombre}.`;

            if (error) {
                notificador.advertencia(error);
                this.$tarjetas.children(`[data-indice="${indice}"]`).addClass('invalida');
                this.enfocar(indice);
                return false;
            }
            vistos.add(variable.tag);
        }
        return true;
    }

    async guardar() {
        if (!this.validar()) return;

        this.$guardar.prop('disabled', true);
        try {
            const cambios = this.editor.cambiosTexto();
            const mensajes = [];

            if (cambios.length > 0) {
                const texto = await peticiones.enviar(this.url, 'guardarTextoDocumento', $.extend({}, this.contexto, { cambios }));
                if (!texto.success) {
                    notificador.advertencia(texto.mensaje);
                    this.$guardar.prop('disabled', false);
                    return;
                }
                this.plantilla = { tiene: texto.datos.tiene, nombre: texto.datos.nombre, fecha: texto.datos.fecha };
                mensajes.push(texto.mensaje);
            }

            const variables = this.variables.map((v) => ({ tag: v.tag, texto: v.texto, descripcion: $.trim(v.descripcion), id_categoria: Number(v.id_categoria) || 0, tipo_dato: this.esFormulario(v) ? v.tipo_dato : 'TEXTO', opciones: this.esFormulario(v) && v.tipo_dato === 'TEXTO' ? $.trim(v.opciones) : '' }));
            const res = await peticiones.enviar(this.url, 'guardarVariables', $.extend({}, this.contexto, { variables }));
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                this.$guardar.prop('disabled', false);
                return;
            }
            mensajes.push(res.mensaje);
            this.variables.forEach((v) => {
                if (!this.catalogo.has(v.tag)) this.catalogo.set(v.tag, { descripcion: $.trim(v.descripcion), categoria: this.nombreCategoria(v.id_categoria) });
            });
            this.actualizarCatalogo([...this.catalogo.entries()].map(([tag, v]) => $.extend({ tag }, v)));
            this.datos.variables = this.variables.map((v) => $.extend({}, v));
            this.marcarCambios(false);
            if (cambios.length > 0) {
                this.pintarPlantilla();
                await this.cargarWord();
            } else {
                this.refrescar();
            }
            this.notificarCambio();
            notificador.exito(mensajes.join(' '));
            if (this.$pestanaHistorial.hasClass('active')) this.cargarHistorial();
        } catch (error) {
            notificador.excepcion(error);
            this.$guardar.prop('disabled', false);
        }
    }

    notificarCambio() {
        if (typeof this.alCambiar !== 'function') return;
        this.alCambiar({
            variables: this.cambios ? (this.datos ? this.datos.variables.length : 0) : this.variables.length,
            plantilla: this.plantilla && this.plantilla.tiene ? this.plantilla.fecha : '',
        });
    }

    async alCerrar(e) {
        if (!this.cambios) return;
        e.preventDefault();
        const salir = await notificador.confirmar('Hay cambios sin guardar', '¿Desea cerrar sin guardar los cambios del documento?');
        if (salir) {
            this.marcarCambios(false);
            this.$modal.modal('hide');
        }
    }

    limpiar() {
        this.datos = null;
        this.variables = [];
        this.plantilla = this.plantillaVacia();
        this.$tarjetas.empty();
        this.$conteo.text('0');
        this.$vacio.removeClass('d-none');
        this.historial.vaciar();
        this.$pestanaVariables.tab('show');
        this.editor.vaciar();
        this.marcarCambios(false);
        this.pintarPlantilla();
    }
}
