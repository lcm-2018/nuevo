class ExpedienteContractualModal {
    constructor() {
        this.url = $('#urlExpediente').val() || $('#host').val() + '/src/contratacion/contratacion/expediente/controller/ExpedienteContractualController.php';
        this.textos = { cierre: 'Formalizar contrato', avisoCorto: 'para formalizar', confirmar: '¿Formalizar el contrato?', detalleConfirmar: 'Ya no se podrán cambiar sus documentos ni su estado.' };
        this.id = 0;
        this.avisoCierre = '';
        this.documentos = new Map();
        this.documentoActual = null;
        this.alCambiar = null;
        this.huboCambios = false;

        this.$modal = $('#modalExpedienteContractual');
        this.$tabla = $('#tablaDocumentosFase tbody');
        this.$eventos = $('#listaEventos');
        this.$columnaDocumentos = $('#columnaDocumentosFase');
        this.$columnaTrazabilidad = $('#columnaTrazabilidad');
        this.$textoTrazabilidad = $('#textoAlternarTrazabilidad');
        this.trazabilidadVisible = this.leerPreferenciaTrazabilidad();
        this.$modalEstado = $('#modalEstadoDocumento');
        this.$formEstado = $('#formEstadoDocumento');
        this.$estadoDestino = $('#estadoDestino');
        this.$observacion = $('#observacionEstado');
        this.$btnEstado = $('#btnGuardarEstado');
        this.$modalSoporte = $('#modalSoporteDocumento');
        this.$formSoporte = $('#formSoporteDocumento');
        this.$archivo = $('#archivoSoporte');
        this.$btnSoporte = $('#btnGuardarSoporte');
        this.$grupoNota = $('#grupoNotaSoporte');
        this.$nota = $('#notaSoporte');
        this.$motivoSubsanar = $('#motivoSubsanar');
        this.modoSoporte = 'subir';
        this.$modalVersiones = $('#modalVersionesDocumento');
        this.$cuerpoVersiones = $('#cuerpoVersiones');
        this.$btnDevolver = $('#btnDevolverContrato');
        this.$btnFormalizar = $('#btnFormalizarContrato');
        this.$avisoDevuelto = $('#avisoDevuelto');
        this.$avisoFormalizar = $('#avisoFormalizar');
        this.$modalDevolver = $('#modalDevolverContrato');
        this.$formDevolver = $('#formDevolverContrato');
        this.$motivo = $('#motivoDevolucion');
        this.$btnConfirmarDevolucion = $('#btnConfirmarDevolucion');
        this.$btnCambiarContratista = $('#btnCambiarContratista');
        this.$modalContratista = $('#modalCambiarContratista');
        this.$formContratista = $('#formCambiarContratista');
        this.$nuevoContratista = $('#nuevoContratista');
        this.$motivoContratista = $('#motivoContratista');
        this.$btnConfirmarContratista = $('#btnConfirmarContratista');
        this.editorDocumento = new EditorDocumentoContractual(this.url);
        window.editorDocumento = this.editorDocumento;
        this.formulario = new FormularioContractual(this.url);
        window.formularioDocumento = this.formulario;

        this.registrarEventos();
        this.iniciarSecciones();
    }

    iniciarSecciones() {
        $('.seccion-colapsable').each((indice, elemento) => {
            const $seccion = $(elemento);
            const $cuerpo = $seccion.find('> .collapse');
            const clave = `contratacion.seccion.${$seccion.attr('id')}`;
            let abierta = String($seccion.data('abierta')) === '1';
            try {
                const guardado = window.localStorage.getItem(clave);
                if (guardado !== null) abierta = guardado === '1';
            } catch (error) {
                abierta = String($seccion.data('abierta')) === '1';
            }
            $cuerpo.toggleClass('show', abierta);
            $seccion.find('> .card-header [data-bs-toggle="collapse"]').attr('aria-expanded', abierta ? 'true' : 'false');
            $cuerpo.on('shown.bs.collapse hidden.bs.collapse', (e) => {
                try {
                    window.localStorage.setItem(clave, e.type === 'shown' ? '1' : '0');
                } catch (error) {
                    return;
                }
            });
        });
    }

    registrarEventos() {
        this.$modal.on('novedades:cargado', () => this.actualizarAcciones());
        $('#btnAlternarTrazabilidad').on('click', () => {
            this.trazabilidadVisible = !this.trazabilidadVisible;
            this.guardarPreferenciaTrazabilidad();
            this.aplicarTrazabilidad();
        });
        this.$tabla.on('click', '.btnSoporte', (e) => this.descargar('descargarSoporte', { id_documento: Number($(e.currentTarget).data('id')) }));
        this.$tabla.on('click', '.btnAdjuntar', (e) => this.abrirSoporte(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnSubsanar', (e) => this.abrirSoporte(Number($(e.currentTarget).data('id')), true));
        this.$tabla.on('click', '.btnVersiones', (e) => this.abrirVersiones(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnEditar', (e) => this.editarDocumento(Number($(e.currentTarget).data('id')), 0));
        this.$cuerpoVersiones.on('click', '.btnVerVersion', (e) => this.editarDocumento(this.documentoActual.id, Number($(e.currentTarget).data('version'))));
        this.$tabla.on('click', '.btnGenerar', (e) => this.generar(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnFormulario', (e) => this.abrirFormulario(Number($(e.currentTarget).data('id'))));
        this.$cuerpoVersiones.on('click', '.btnDescargarVersion', (e) => this.descargar('descargarSoporte', { id_documento: this.documentoActual.id, version: Number($(e.currentTarget).data('version')) }));
        this.$tabla.on('click', '.btnEstado', (e) => this.abrirEstado(Number($(e.currentTarget).data('id'))));
        this.$estadoDestino.on('change', () => this.marcarObservacion());
        this.$formEstado.on('submit', (e) => {
            e.preventDefault();
            this.guardarEstado();
        });
        this.$formSoporte.on('submit', (e) => {
            e.preventDefault();
            this.guardarSoporte();
        });
        this.$btnDevolver.on('click', () => this.abrirDevolucion());
        this.$btnCambiarContratista.on('click', () => this.abrirCambioContratista());
        this.$formContratista.on('submit', (e) => {
            e.preventDefault();
            this.cambiarContratista();
        });
        this.$modalContratista.on('hidden.bs.modal', () => {
            this.$nuevoContratista.empty().trigger('change');
            this.$motivoContratista.val('');
        });
        this.$btnFormalizar.on('click', () => this.formalizar());
        this.$formDevolver.on('submit', (e) => {
            e.preventDefault();
            this.devolver();
        });
        this.$modalDevolver.on('shown.bs.modal', () => this.$motivo.trigger('focus'));
        this.$modalDevolver.on('hidden.bs.modal', () => this.$motivo.val(''));
        this.$modalEstado.on('hidden.bs.modal', () => this.$observacion.val(''));
        this.$modalSoporte.on('hidden.bs.modal', () => {
            this.$archivo.val('');
            this.$nota.val('');
        });
        this.$modal.on('expediente:datos-ejecucion', () => {
            this.huboCambios = true;
            this.cargar();
        });
        this.$modal.on('hidden.bs.modal', () => {
            if (this.huboCambios && this.alCambiar) this.alCambiar();
            this.huboCambios = false;
        });
    }

    async abrir(id, alCambiar) {
        this.id = Number(id);
        this.alCambiar = alCambiar;
        this.huboCambios = false;
        const cargado = await this.cargar();
        if (cargado) this.$modal.modal('show');
    }

    async cargar() {
        try {
            const res = await peticiones.enviar(this.url, 'obtener', { id: this.id });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return false;
            }
            this.textos = $.extend(this.textos, res.datos.textos);
            this.pintarEncabezado(res.datos.contrato);
            this.pintarAcciones(res.datos);
            this.pintarBalance(res.datos.balance);
            this.aplicarTrazabilidad();
            this.pintarDocumentos(res.datos.documentos);
            this.pintarEventos(res.datos.eventos);
            this.$modal.trigger('expediente:cargado', [res.datos, this.id]);
            return true;
        } catch (error) {
            notificador.excepcion(error);
            return false;
        }
    }

    pintarBalance(balance) {
        const $seccion = $('#seccionBalance');
        $seccion.toggleClass('d-none', !balance);
        if (!balance) return;
        $('#balanceInicial').text(balance.valor_inicial);
        $('#balanceAdiciones').text(balance.adiciones);
        $('#balanceTotal').text(balance.valor_total);
        $('#balancePagado').text(balance.pagado);
        $('#balanceCuotas').text(`${balance.pagadas} de ${balance.cuotas} cuotas pagadas`);
        $('#balanceSaldo').text(balance.saldo);
        $('#barraBalance').css('width', `${balance.porcentaje}%`);
        $('#textoBalance').text(`${balance.porcentaje} % pagado`);
        $('#estadoBalance')
            .removeClass('d-none bg-success-subtle text-success-emphasis bg-warning-subtle text-warning-emphasis')
            .addClass(balance.conciliado ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis')
            .text(balance.conciliado ? 'Pagos completos' : 'Con saldo por pagar');
    }

    async actualizarAcciones() {
        if (!this.id || !this.$modal.hasClass('show')) return;
        try {
            const res = await peticiones.enviar(this.url, 'obtener', { id: this.id });
            if (res.success) this.pintarAcciones(res.datos);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    leerPreferenciaTrazabilidad() {
        try {
            return window.localStorage.getItem('contratacion.trazabilidad') === '1';
        } catch (error) {
            return false;
        }
    }

    guardarPreferenciaTrazabilidad() {
        try {
            window.localStorage.setItem('contratacion.trazabilidad', this.trazabilidadVisible ? '1' : '0');
        } catch (error) {
            return;
        }
    }

    aplicarTrazabilidad() {
        this.$columnaTrazabilidad.toggleClass('d-none', !this.trazabilidadVisible);
        this.$columnaDocumentos.toggleClass('col-xl-8', this.trazabilidadVisible);
        this.$textoTrazabilidad.text(this.trazabilidadVisible ? 'Ocultar trazabilidad' : 'Mostrar trazabilidad');
    }

    pintarEncabezado(contrato) {
        $('#encNumero').text(contrato.numero || '—');
        $('#encExpediente').text(`Expediente ${contrato.expediente}`);
        $('#encContratista').text(contrato.contratista || '—');
        $('#encPerfil').text(`${contrato.perfil} · ${contrato.modalidad}`);
        $('#encValor').text(contrato.valor || '—');
        $('#encPlazo').text(contrato.plazo || '—');
        $('#encEtapa').text(contrato.etapa_texto);
    }

    pintarAcciones(datos) {
        const acciones = datos.acciones;
        this.$btnDevolver.toggleClass('d-none', !acciones.devolver);
        this.$btnCambiarContratista.toggleClass('d-none', !acciones.cambiar_contratista);
        $('#textoBtnFormalizar').text(this.textos.cierre);
        this.avisoCierre = datos.editable ? String(acciones.aviso_cierre || '') : '';
        const faltan = datos.editable && !acciones.formalizar ? acciones.faltan : 0;
        const novedades = datos.editable ? Number(acciones.novedades_pendientes || 0) : 0;
        const avisos = [];
        if (faltan > 0) avisos.push(`Faltan ${faltan} documento(s) por completar ${this.textos.avisoCorto}`);
        if (novedades > 0) avisos.push(`hay ${novedades} novedad(es) o informe(s) sin aprobar o sin aplicar`);
        this.$btnFormalizar.toggleClass('d-none', !datos.editable).prop('disabled', !acciones.formalizar);
        $('#envolturaFormalizar').attr('title', acciones.formalizar ? '' : (avisos.length > 0 ? avisos.join('; ').replace(/^./, (c) => c.toUpperCase()) + '.' : `La modalidad no tiene documentos en esta fase para ${this.textos.avisoCorto}.`));
        this.$avisoFormalizar.toggleClass('d-none', avisos.length === 0);
        $('#textoFormalizar').text(avisos.length > 0 ? avisos.join('; ').replace(/^./, (c) => c.toUpperCase()) + '.' : '');

        const devolucion = datos.devolucion;
        this.$avisoDevuelto.toggleClass('d-none', !devolucion);
        $('#textoDevuelto').text(devolucion ? `Devuelto a Precontratación por ${devolucion.usuario} el ${devolucion.fecha}: ${devolucion.motivo}` : '');
    }

    iniciarBuscadorContratista() {
        if (this.buscadorContratista) return;
        this.buscadorContratista = true;
        selects.iniciar(this.$nuevoContratista, {
            minimumInputLength: 3,
            allowClear: true,
            placeholder: 'Buscar por cédula o nombre',
            language: {
                inputTooShort: () => 'Escriba al menos 3 caracteres para buscar',
                searching: () => 'Buscando...',
                noResults: () => 'No se encontraron terceros activos',
                errorLoading: () => 'No fue posible cargar los resultados',
            },
            ajax: {
                delay: 300,
                data: (params) => ({ termino: params.term }),
                transport: (params, exito, fallo) => {
                    peticiones.enviar(this.url, 'buscarTerceros', params.data, false)
                        .then((res) => exito(res))
                        .catch((error) => fallo(error));
                    return { abort: () => {} };
                },
                processResults: (res) => ({ results: res.success ? res.datos : [] }),
            },
        });
    }

    abrirCambioContratista() {
        this.iniciarBuscadorContratista();
        $('#contratistaActual').text($('#encContratista').text());
        this.$nuevoContratista.empty().trigger('change');
        this.$motivoContratista.val('');
        this.$modalContratista.modal('show');
    }

    async cambiarContratista() {
        const documento = String(this.$nuevoContratista.val() || '');
        const motivo = $.trim(this.$motivoContratista.val());
        if (documento === '') {
            notificador.advertencia('Seleccione el nuevo contratista.');
            return;
        }
        if (motivo.length < 10) {
            notificador.advertencia('El motivo del cambio debe tener al menos 10 caracteres.');
            return;
        }
        this.$btnConfirmarContratista.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'cambiarContratista', { id: this.id, documento, motivo });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            this.$modalContratista.modal('hide');
            this.huboCambios = true;
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$btnConfirmarContratista.prop('disabled', false);
        }
    }

    abrirDevolucion() {
        this.$motivo.val('');
        this.$modalDevolver.modal('show');
    }

    async devolver() {
        const motivo = $.trim(this.$motivo.val());
        if (motivo.length < 10) {
            notificador.advertencia('El motivo de la devolución debe tener al menos 10 caracteres.');
            return;
        }
        this.$btnConfirmarDevolucion.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'devolver', { id: this.id, motivo });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            this.$modalDevolver.modal('hide');
            this.huboCambios = true;
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$btnConfirmarDevolucion.prop('disabled', false);
        }
    }

    async formalizar() {
        const detalle = this.avisoCierre !== '' ? `${this.avisoCierre} ${this.textos.detalleConfirmar}` : this.textos.detalleConfirmar;
        const aceptado = await notificador.confirmar(this.textos.confirmar, detalle);
        if (!aceptado) return;

        this.$btnFormalizar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'formalizar', { id: this.id });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            this.huboCambios = true;
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$btnFormalizar.prop('disabled', false);
        }
    }

    pintarDocumentos(documentos) {
        this.documentos.clear();
        this.$tabla.empty();
        let aprobados = 0;

        documentos.forEach((doc, indice) => {
            this.documentos.set(doc.id, doc);
            if (doc.es_final) aprobados++;
            this.$tabla.append(this.fila(doc, indice + 1));
        });

        if (documentos.length === 0) {
            this.$tabla.append($('<tr>').append($('<td>', { colspan: 7, class: 'text-center text-muted small py-4', text: `La modalidad de este contrato no tiene documentos de la ${this.textos.nombre} en su paquete documental. Configúrelos en Modalidades de Contratación.` })));
        }

        const total = documentos.length;
        const porcentaje = total > 0 ? Math.round((aprobados / total) * 100) : 0;
        $('#textoAvance').text(`${aprobados} de ${total} completados`);
        $('#barraAvance').css('width', `${porcentaje}%`);
    }

    fila(doc, numero) {
        const $documento = $('<td>')
            .append($('<div>', { class: 'fw-semibold' })
                .append($('<span>', { text: doc.nombre }))
                .append(doc.exigibilidad === 'CONDICIONAL' ? $('<span>', { class: 'badge bg-warning-subtle text-warning-emphasis ms-2', text: 'Condicional' }) : null))
            .append($('<div>', { class: 'cfg-secundario', text: doc.observaciones || doc.descripcion }));
        if (doc.observacion) $documento.append($('<div>', { class: 'obs-doc', text: doc.observacion }));

        const $responsable = $('<td>').append(doc.responsable ? $('<span>', { class: 'small', text: doc.responsable }) : $('<span>', { class: 'text-muted small', text: 'Sin definir' }));

        const $soporte = $('<td>');
        if (doc.tiene_archivo) {
            const textoSoporte = doc.version > 0 ? `v${doc.version} · ${doc.nombre_archivo}` : doc.nombre_archivo;
            $soporte.append($('<span>', { class: 'small soporte-nombre', text: textoSoporte, title: textoSoporte }));
        } else $soporte.append($('<span>', { class: 'text-muted small', text: 'Sin soporte' }));

        const $actualizado = $('<td>');
        if (doc.actualizado) {
            $actualizado.append($('<div>', { class: 'small', text: doc.usuario || '—' }));
            $actualizado.append($('<div>', { class: 'cfg-secundario', text: doc.actualizado }));
        } else {
            $actualizado.append($('<span>', { class: 'text-muted small', text: '—' }));
        }

        const $acciones = $('<div>', { class: 'acciones-doc' });
        $acciones.append(this.boton('btnSoporte', doc.id, 'fa-download', 'Descargar el soporte', doc.tiene_archivo ? '' : 'Aún no hay un soporte cargado.'));
        if (doc.puede_subsanar) $acciones.append(this.boton('btnSubsanar', doc.id, 'fa-wrench', 'Subsanar: cargar la corrección y enviarla a revisión'));
        if (doc.puede_generar) $acciones.append(this.boton('btnGenerar', doc.id, 'fa-magic', 'Generar desde la plantilla'));
        else if (doc.editable && !doc.es_final && doc.version === 0 && !doc.tiene_plantilla) $acciones.append(this.boton('btnGenerar', doc.id, 'fa-magic', 'Generar desde la plantilla', 'La modalidad no tiene plantilla para este documento: cárguela en Modalidades o adjunte el soporte.'));
        if (doc.formulario_total > 0) {
            $acciones.append(
                this.boton('btnFormulario', doc.id, 'fa-list-alt', `Formulario: ${doc.formulario_llenos} de ${doc.formulario_total} dato(s) diligenciado(s)`)
            );
        }
        const sinWord = doc.version === 0 ? 'Aún no hay documento: genérelo o adjúntelo.' : 'El soporte no se puede abrir en línea.';
        $acciones.append(this.boton('btnEditar', doc.id, 'fa-file-word', doc.puede_adjuntar ? 'Ver o editar en línea' : 'Ver el documento', doc.es_docx ? '' : sinWord));
        $acciones.append(this.boton('btnVersiones', doc.id, 'fa-history', 'Ver las versiones', doc.version > 0 ? '' : 'Aún no hay versiones.'));
        if (doc.editable) {
            $acciones.append(this.boton('btnAdjuntar', doc.id, 'fa-paperclip', doc.version > 0 ? 'Cargar una versión nueva' : 'Adjuntar soporte', doc.puede_adjuntar ? '' : 'El documento está en un estado final: reábralo para cargar una versión.'));
            $acciones.append(this.boton('btnEstado', doc.id, 'fa-exchange-alt', 'Cambiar estado', doc.transiciones.length > 0 ? '' : 'No hay cambios de estado disponibles desde este estado.'));
        }

        return $('<tr>')
            .append($('<td>', { class: 'text-center' }).append($('<span>', { class: 'orden-doc', text: numero })))
            .append($documento)
            .append($responsable)
            .append($('<td>', { class: 'text-center' }).append($('<span>', { class: `badge ${doc.estado_clase}`, text: doc.estado_texto })))
            .append($soporte)
            .append($actualizado)
            .append($('<td>', { class: 'text-center col-acciones' }).append($acciones));
    }

    boton(clase, id, icono, titulo, bloqueo = '') {
        const $boton = $('<button>', { type: 'button', class: `btn btn-outline-sofia btn-accion ${clase}`, 'data-id': id, title: bloqueo === '' ? titulo : null, disabled: bloqueo !== '' })
            .append($('<i>', { class: `fas ${icono}` }));
        return bloqueo === '' ? $boton : $('<span>', { class: 'boton-bloqueado', title: bloqueo }).append($boton);
    }

    pintarEventos(eventos) {
        this.$eventos.empty();
        if (eventos.length === 0) {
            this.$eventos.append($('<li>', { class: 'text-muted small', text: 'Sin actuaciones registradas.' }));
            return;
        }
        eventos.forEach((evento) => {
            this.$eventos.append(
                $('<li>')
                    .append($('<div>', { class: 'evento-resumen', text: evento.resumen }))
                    .append($('<div>', { class: 'evento-meta', text: `${evento.usuario} · ${evento.fecha}` }))
            );
        });
    }

    async descargar(accion, extra) {
        try {
            const res = await peticiones.descargar(this.url, accion, $.extend({ id: this.id }, extra));
            if (!res.success) notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    abrirEstado(idDocumento) {
        const doc = this.documentos.get(idDocumento);
        if (!doc) return;
        this.documentoActual = doc;
        $('#nombreDocumentoEstado').text(doc.nombre);
        this.$estadoDestino.empty();
        doc.transiciones.forEach((t) => this.$estadoDestino.append($('<option>', { value: t.estado, text: t.texto })));
        selects.refrescar(this.$estadoDestino);
        this.marcarObservacion();
        this.$modalEstado.modal('show');
    }

    marcarObservacion() {
        const destino = this.$estadoDestino.val();
        const transicion = this.documentoActual.transiciones.find((t) => t.estado === destino);
        const requerida = !!transicion && transicion.exige_observacion;
        $('#marcaObservacion').toggleClass('d-none', !requerida);
    }

    async guardarEstado() {
        const destino = this.$estadoDestino.val();
        if (!destino) {
            notificador.advertencia('Seleccione el nuevo estado.');
            return;
        }
        this.$btnEstado.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'cambiarEstado', {
                id: this.id,
                id_documento: this.documentoActual.id,
                estado: destino,
                observacion: this.$observacion.val(),
            });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            this.$modalEstado.modal('hide');
            this.huboCambios = true;
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$btnEstado.prop('disabled', false);
        }
    }

    async generar(idDocumento) {
        const doc = this.documentos.get(idDocumento);
        if (!doc) return;
        const aceptado = await notificador.confirmar('¿Generar el documento desde la plantilla?', 'Se creará la versión 1 con los datos del contrato. Después podrá descargarla, editarla en línea y cargar versiones nuevas.');
        if (!aceptado) return;

        try {
            const res = await peticiones.enviar(this.url, 'generarDocumento', { id: this.id, id_documento: idDocumento });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            if (res.datos.faltantes > 0) notificador.advertencia(res.mensaje);
            else notificador.exito(res.mensaje);
            this.huboCambios = true;
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    abrirFormulario(idDocumento) {
        const doc = this.documentos.get(idDocumento);
        if (!doc) return;
        this.formulario.abrir({ id: this.id, id_documento: idDocumento }, doc.nombre, () => {
            this.huboCambios = true;
            this.cargar();
        });
    }

    editarDocumento(idDocumento, version) {
        const doc = this.documentos.get(idDocumento);
        if (!doc) return;
        this.editorDocumento.abrir({ id: this.id, id_documento: idDocumento, version }, doc.nombre, () => {
            this.huboCambios = true;
            this.cargar();
        });
    }

    async abrirVersiones(idDocumento) {
        const doc = this.documentos.get(idDocumento);
        if (!doc) return;
        this.documentoActual = doc;
        try {
            const res = await peticiones.enviar(this.url, 'versiones', { id: this.id, id_documento: idDocumento });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            $('#nombreDocumentoVersiones').text(res.datos.documento);
            this.$cuerpoVersiones.empty();
            res.datos.versiones.forEach((v) => {
                this.$cuerpoVersiones.append($('<tr>')
                    .append($('<td>', { class: 'text-center' })
                        .append($('<span>', { class: 'fw-semibold', text: `v${v.version}` }))
                        .append(v.origen === 'GENERADO' ? $('<div>').append($('<span>', { class: 'badge bg-primary-subtle text-primary-emphasis', text: 'Generada' })) : null)
                        .append(v.vigente ? $('<div>').append($('<span>', { class: 'badge bg-success-subtle text-success-emphasis', text: 'Vigente' })) : null))
                    .append($('<td>')
                        .append($('<div>', { class: 'small fw-semibold', text: v.archivo }))
                        .append($('<div>', { class: 'cfg-secundario', text: v.nota })))
                    .append($('<td>')
                        .append($('<div>', { class: 'small', text: v.usuario }))
                        .append($('<div>', { class: 'cfg-secundario', text: v.fecha })))
                    .append($('<td>', { class: 'text-center' }).append(
                        /\.docx$/i.test(v.archivo) ? $('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-accion me-1 btnVerVersion', 'data-version': v.version, title: 'Ver esta versión' }).append($('<i>', { class: 'fas fa-eye' })) : null,
                        $('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-accion btnDescargarVersion', 'data-version': v.version, title: 'Descargar esta versión' }).append($('<i>', { class: 'fas fa-download' }))
                    )));
            });
            this.$modalVersiones.modal('show');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    abrirSoporte(idDocumento, subsanar = false) {
        const doc = this.documentos.get(idDocumento);
        if (!doc) return;
        this.documentoActual = doc;
        this.modoSoporte = subsanar ? 'subsanar' : 'subir';
        $('#nombreDocumentoSoporte').text(doc.nombre);
        $('#tituloSoporte').text(subsanar ? 'Subsanar documento' : (doc.version > 0 ? 'Cargar nueva versión' : 'Adjuntar soporte'));
        this.$motivoSubsanar.toggleClass('d-none', !subsanar || doc.observacion === '');
        $('#textoMotivoSubsanar').text(doc.observacion);
        this.$grupoNota.toggleClass('d-none', doc.version === 0 && !subsanar);
        this.$archivo.val('');
        this.$nota.val('');
        this.$modalSoporte.modal('show');
    }

    async guardarSoporte() {
        const archivo = this.$archivo.prop('files')[0];
        if (!archivo) {
            notificador.advertencia('Seleccione el archivo a adjuntar.');
            return;
        }
        const nota = $.trim(this.$nota.val());
        if ((this.documentoActual.version > 0 || this.modoSoporte === 'subsanar') && nota.length < 10) {
            notificador.advertencia('La nota de la nueva versión debe tener al menos 10 caracteres.');
            return;
        }
        this.$btnSoporte.prop('disabled', true);
        try {
            const res = await peticiones.enviarArchivo(this.url, this.modoSoporte === 'subsanar' ? 'subsanar' : 'subirSoporte', { id: this.id, id_documento: this.documentoActual.id, nota }, 'archivo', archivo);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            this.$modalSoporte.modal('hide');
            this.huboCambios = true;
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$btnSoporte.prop('disabled', false);
        }
    }
}


