class PasoEmision {
    constructor(url, wordGenerado) {
        this.url = url;
        this.wordGenerado = wordGenerado;
        this.$estado = $('#estadoExpedienteEmision');
        this.$validar = $('#btnValidarExpediente');
        this.$reabrir = $('#btnReabrirExpediente');
        this.$emitir = $('#btnEmitirExpediente');
        this.$enviar = $('#btnEnviarContratacion');
        this.enviados = 0;
        this.$textoValidacionVacia = $('#textoValidacionVacia');
        this.$resultado = $('#resultadoValidacion');
        this.$resumen = $('#resumenValidacion');
        this.$bloqueantes = $('#bloqueantesValidacion');
        this.$avisos = $('#avisosValidacion');
        this.$contenedorFaltantes = $('#contenedorFaltantesValidacion');
        this.$cuerpoFaltantes = $('#cuerpoFaltantesValidacion');
        this.$descripcionEmision = $('#descripcionEmision');
        this.$textoEmisionVacia = $('#textoEmisionVacia');
        this.$tarjetaGenerados = $('#tarjetaGenerados');
        this.$conteoGenerados = $('#conteoGenerados');
        this.$descargarTodo = $('#btnDescargarTodo');
        this.$buscar = $('#buscarGenerado');
        this.$tabla = $('#tablaGenerados');
        this.$modalDocumentos = $('#modalDocumentosContrato');
        this.$tituloDocumentos = $('#tituloDocumentosContrato');
        this.$cuerpoDocumentos = $('#cuerpoDocumentosContrato');
        this.$zipContrato = $('#btnZipContrato');
        this.$modalCorregir = $('#modalCorregirContrato');
        this.$formCorregir = $('#formCorregirContrato');
        this.$tituloCorregir = $('#tituloCorregirContrato');
        this.$camposCorreccion = $('#camposCorreccion');
        this.$guardarCorreccion = $('#btnGuardarCorreccion');
        this.idContratoCorreccion = 0;

        this.idExpediente = 0;
        this.estado = 'BORRADOR';
        this.puedeEditar = false;
        this.contratos = [];
        this.tabla = null;
        this.idContratoAbierto = 0;
        this.alCambiar = null;

        this.$validar.on('click', () => this.validar());
        this.$reabrir.on('click', () => this.reabrir());
        this.$emitir.on('click', () => this.emitir());
        this.$enviar.on('click', () => this.enviarAContratacion());
        this.$descargarTodo.on('click', () => this.descargarZip(0));
        this.$zipContrato.on('click', () => this.descargarZip(this.idContratoAbierto));
        this.$buscar.on('input', () => {
            if (this.tabla) this.tabla.search(this.$buscar.val()).draw();
        });
        this.$tabla.on('click', '.btnFaltantes', (e) => this.alternarFaltantes($(e.currentTarget).closest('tr')));
        this.$tabla.on('click', '.btnVerDocumentos', (e) => this.verDocumentos(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnZipFila', (e) => this.descargarZip(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnCorregirFila', (e) => this.abrirCorreccion(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnReenviarFila', (e) => this.reenviarAContratacion(Number($(e.currentTarget).data('id'))));
        this.$formCorregir.on('submit', (e) => {
            e.preventDefault();
            this.guardarCorreccion();
        });
        this.$cuerpoDocumentos.on('click', '.btnDescargarGenerado', (e) => this.descargarGenerado(Number($(e.currentTarget).data('id'))));
        this.$cuerpoDocumentos.on('click', '.btnEditarGenerado', (e) => this.abrirGenerado($(e.currentTarget)));
    }

    async abrir(idExpediente, alCambiar) {
        this.idExpediente = idExpediente;
        this.alCambiar = alCambiar || null;
        this.$resultado.addClass('d-none');
        this.$textoValidacionVacia.removeClass('d-none');
        this.$buscar.val('');
        await this.cargarResumen();
    }

    async cargarResumen() {
        try {
            const res = await peticiones.enviar(this.url, 'resumenEmision', { id: this.idExpediente });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const datos = res.datos;
            this.estado = datos.estado;
            this.puedeEditar = Boolean(datos.puedeEditar);
            this.contratos = datos.contratos;
            this.enviados = datos.enviados;
            this.pintarEstado();
            this.pintarEmision(datos.emision);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    pintarEstado() {
        const nombres = { BORRADOR: 'Borrador', VALIDADO: 'Validado', EMITIDO: 'Emitido', ANULADO: 'Anulado' };
        const clases = {
            BORRADOR: 'bg-warning-subtle text-warning-emphasis',
            VALIDADO: 'bg-info-subtle text-info-emphasis',
            EMITIDO: 'bg-success-subtle text-success-emphasis',
            ANULADO: 'bg-secondary-subtle text-secondary-emphasis',
        };
        this.$estado.attr('class', `badge rounded-pill ms-1 ${clases[this.estado] || clases.BORRADOR}`).text(nombres[this.estado] || this.estado);
        this.$validar.toggleClass('d-none', !this.puedeEditar || !['BORRADOR', 'VALIDADO'].includes(this.estado));
        this.$reabrir.toggleClass('d-none', !this.puedeEditar || this.estado !== 'VALIDADO');
        this.$emitir.prop('disabled', !this.puedeEditar || this.estado !== 'VALIDADO');
        this.$enviar.toggleClass('d-none', !this.puedeEditar || this.estado !== 'EMITIDO' || this.enviados > 0);
    }

    pintarEmision(emision) {
        this.$tarjetaGenerados.toggleClass('d-none', !emision);
        this.$textoEmisionVacia.toggleClass('d-none', Boolean(emision));
        if (!emision) {
            this.$descripcionEmision.text('Aún no se han emitido documentos.');
            return;
        }

        const faltantes = (emision.faltantes > 0 ? ` · ${emision.faltantes} contrato(s) con variables sin valor` : '')
            + (this.enviados > 0 ? ` · ${this.enviados} enviado(s) a Contratación` : '');
        this.$descripcionEmision.text(`Emisión ${emision.numero} · ${emision.contratos} contrato(s) · ${emision.documentos} documento(s) · ${emision.fecha} · ${emision.usuario}${faltantes}`);
        this.$conteoGenerados.text(emision.contratos);
        this.poblarTabla();
    }

    poblarTabla() {
        if (this.tabla) {
            this.tabla.search('').clear().rows.add(this.contratos).draw();
            this.tabla.columns.adjust();
            return;
        }

        this.tabla = this.$tabla.DataTable({
            dom: "t<'row cfg-pie align-items-center'<'col-12 col-md-4'l><'col-12 col-md-4 text-md-center'i><'col-12 col-md-4 d-flex justify-content-md-end'p>>",
            language: dataTable_es,
            scrollX: true,
            data: this.contratos,
            columns: [
                { data: 'numero', className: 'text-center' },
                {
                    data: null,
                    render: (fila, tipo) => {
                        if (tipo !== 'display') return `${fila.nombre} ${fila.cc}`;
                        const $etapa = this.insigniaEtapa(fila);
                        return $('<div>')
                            .append($('<div>', { class: 'fw-semibold', text: fila.nombre }))
                            .append($('<div>', { class: 'cfg-secundario' }).append($('<span>', { class: 'badge-codigo', text: fila.cc })).append($etapa))
                            .html();
                    },
                },
                { data: 'numero_contrato', render: (valor, tipo) => (tipo === 'display' ? $('<div>').text(valor == null ? '' : valor).html() : valor) },
                { data: 'documentos', className: 'text-center' },
                {
                    data: 'faltantes',
                    className: 'text-center',
                    render: (faltantes, tipo) => {
                        if (tipo !== 'display') return faltantes.length;
                        return faltantes.length === 0
                            ? '<span class="badge bg-success-subtle text-success-emphasis"><i class="fas fa-check me-1"></i>Completo</span>'
                            : `<button type="button" class="badge border-0 bg-warning-subtle text-warning-emphasis btnFaltantes" title="Pulse para ver las variables sin valor"><i class="fas fa-exclamation-triangle me-1"></i>${faltantes.length} sin valor</button>`;
                    },
                },
                {
                    data: 'id',
                    className: 'text-center',
                    orderable: false,
                    searchable: false,
                    render: (id, tipo, fila) => {
                        if (tipo !== 'display') return '';
                        const $acciones = $('<div>', { class: 'd-inline-flex gap-1' })
                            .append($('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-accion btnVerDocumentos', 'data-id': id, title: 'Ver documentos' }).append($('<i>', { class: 'fas fa-eye' })))
                            .append($('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-accion btnZipFila', 'data-id': id, title: 'Descargar el contrato (.zip)' }).append($('<i>', { class: 'fas fa-file-archive' })));
                        if (this.estado === 'EMITIDO' && this.puedeEditar && fila.etapa === 'DEVUELTO') {
                            $acciones.append($('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-accion btnReenviarFila', 'data-id': id, title: 'Reenviar a Contratación' }).append($('<i>', { class: 'fas fa-paper-plane' })));
                        }
                        if (this.estado === 'EMITIDO' && this.puedeEditar && fila.puede_modificar) {
                            $acciones.append($('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-accion btnCorregirFila', 'data-id': id, title: 'Corregir los datos y regenerar' }).append($('<i>', { class: 'fas fa-pencil-alt' })));
                        }
                        return $acciones.prop('outerHTML');
                    },
                },
            ],
            order: [[0, 'asc']],
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todos']],
            pageLength: 10,
        });

        const $filas = $(this.tabla.table().container()).find('.dt-length select, .dataTables_length select');
        $filas.addClass('form-select-sm');
        selects.iniciar($filas, { width: '80px', dropdownAutoWidth: true });
    }

    async validar() {
        this.$validar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'validarExpediente', { id: this.idExpediente });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.estado = res.datos.estado;
            this.pintarEstado();
            this.pintarInforme(res.datos.informe);
            if (res.datos.informe.bloqueantes.length === 0) notificador.exito(res.mensaje);
            else notificador.advertencia(res.mensaje);
            this.notificar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$validar.prop('disabled', false);
        }
    }

    pintarInforme(informe) {
        const resumen = informe.resumen;
        const listo = informe.bloqueantes.length === 0;
        this.$textoValidacionVacia.addClass('d-none');
        this.$resultado.removeClass('d-none');
        this.$resumen.empty()
            .append($('<span>', { class: `badge ${listo ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis'} me-2`, text: listo ? 'Listo para emitir' : 'Con puntos por corregir' }))
            .append($('<span>', { text: `${resumen.contratos} contrato(s) · ${resumen.documentos} documento(s) por contrato · ${resumen.con_faltantes} con variables sin valor` }));

        this.pintarLista(this.$bloqueantes, informe.bloqueantes, 'fa-times-circle');
        this.pintarLista(this.$avisos, informe.avisos, 'fa-exclamation-triangle');

        this.$cuerpoFaltantes.empty();
        const conFaltantes = informe.contratos.filter((contrato) => contrato.faltantes.length > 0);
        this.$contenedorFaltantes.toggleClass('d-none', conFaltantes.length === 0);
        this.agruparFaltantes(conFaltantes).slice(0, 50).forEach((grupo) => {
            const $contratos = $('<td>');
            if (grupo.contratos.length === 1) {
                const contrato = grupo.contratos[0];
                $contratos.append($('<div>', { class: 'fw-semibold', text: contrato.nombre })).append($('<div>', { class: 'cfg-secundario', text: `${contrato.numero_contrato} · ${contrato.cc}` }));
            } else {
                const numeros = grupo.contratos.map((contrato) => contrato.numero_contrato);
                const visibles = numeros.slice(0, 3).join(', ') + (numeros.length > 3 ? `… +${numeros.length - 3}` : '');
                $contratos.append($('<div>', { class: 'fw-semibold', text: `${grupo.contratos.length} contratos` })).append($('<div>', { class: 'cfg-secundario', text: visibles, title: numeros.join(', ') }));
            }
            this.$cuerpoFaltantes.append($('<tr>').append($contratos).append($('<td>').append(this.listaFaltantes(grupo.faltantes))));
        });
    }

    agruparFaltantes(contratos) {
        const grupos = new Map();
        contratos.forEach((contrato) => {
            const clave = [...contrato.faltantes].sort().join('|');
            if (!grupos.has(clave)) grupos.set(clave, { faltantes: contrato.faltantes, contratos: [] });
            grupos.get(clave).contratos.push(contrato);
        });
        return [...grupos.values()].sort((a, b) => b.contratos.length - a.contratos.length);
    }

    alternarFaltantes($fila) {
        const fila = this.tabla.row($fila);
        if (fila.child.isShown()) {
            fila.child.hide();
            $fila.removeClass('con-detalle');
            return;
        }

        const faltantes = fila.data().faltantes;
        const $detalle = $('<div>', { class: 'detalle-faltantes' })
            .append($('<div>', { class: 'cfg-secundario mb-1', text: `Variables sin valor (${faltantes.length}). Sus marcadores quedan visibles en el documento.` }));
        const $lista = $('<div>', { class: 'd-flex flex-wrap gap-1' });
        faltantes.forEach((tag) => $lista.append($('<span>', { class: 'badge-codigo', text: tag })));
        fila.child($detalle.append($lista)).show();
        $fila.addClass('con-detalle');
    }

    listaFaltantes(faltantes) {
        const limite = 6;
        const $lista = $('<div>', { class: 'd-flex flex-wrap gap-1' });
        faltantes.forEach((tag, indice) => {
            $lista.append($('<span>', { class: indice < limite ? 'badge-codigo' : 'badge-codigo d-none extra-faltante', text: tag }));
        });

        const $contenedor = $('<div>').append($('<div>', { class: 'cfg-secundario mb-1', text: `${faltantes.length} variable(s) sin valor` })).append($lista);
        if (faltantes.length > limite) {
            const $mas = $('<button>', { type: 'button', class: 'badge-codigo border-0 boton-mas-faltantes', text: `+${faltantes.length - limite} más` });
            $mas.on('click', () => {
                const abierto = $lista.find('.extra-faltante').first().hasClass('d-none');
                $lista.find('.extra-faltante').toggleClass('d-none', !abierto);
                $mas.text(abierto ? 'Ver menos' : `+${faltantes.length - limite} más`);
            });
            $lista.append($mas);
        }

        return $contenedor;
    }

    pintarLista($contenedor, mensajes, icono) {
        $contenedor.empty().toggleClass('d-none', mensajes.length === 0);
        mensajes.forEach((mensaje) => {
            $contenedor.append($('<div>')
                .append($('<i>', { class: `fas ${icono} me-1` }))
                .append($('<span>', { text: mensaje })));
        });
    }

    async reabrir() {
        const aceptado = await notificador.confirmar('¿Volver el expediente a borrador?', 'Podrá cambiar documentos y recargar datos; tendrá que validarlo de nuevo antes de emitir.');
        if (!aceptado) return;

        try {
            const res = await peticiones.enviar(this.url, 'reabrirExpediente', { id: this.idExpediente });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            this.$resultado.addClass('d-none');
            this.$textoValidacionVacia.removeClass('d-none');
            await this.cargarResumen();
            this.notificar();
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async emitir() {
        const aceptado = await notificador.confirmar(
            '¿Emitir los documentos?',
            'Se generará el contrato y cada documento del paquete para cada fila de la carga. Después ya no se podrán cambiar documentos ni recargar el Excel.'
        );
        if (!aceptado) return;

        this.$emitir.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'emitirExpediente', { id: this.idExpediente });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            await this.cargarResumen();
            this.notificar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.pintarEstado();
        }
    }

    insigniaEtapa(fila) {
        const etapas = {
            ACTIVA: ['bg-info-subtle text-info-emphasis', 'En contratación'],
            DEVUELTO: ['bg-warning-subtle text-warning-emphasis', 'Devuelto'],
            FORMALIZADO: ['bg-success-subtle text-success-emphasis', 'Formalizado'],
        };
        const etapa = etapas[fila.etapa];
        if (!etapa) return null;

        const $insignia = $('<span>', { class: `badge ${etapa[0]} ms-2`, text: etapa[1] });
        if (fila.etapa === 'DEVUELTO' && fila.devolucion) $insignia.attr('title', fila.devolucion);
        return $insignia;
    }

    async reenviarAContratacion(idContrato) {
        const contrato = this.contratos.find((fila) => fila.id === idContrato);
        const motivo = contrato && contrato.devolucion ? `Motivo de la devolución: ${contrato.devolucion}` : 'El contrato volverá a la bandeja de Contratación.';
        const aceptado = await notificador.confirmar('¿Reenviar el contrato a Contratación?', motivo);
        if (!aceptado) return;

        try {
            const res = await peticiones.enviar(this.url, 'reenviarContratacion', { id: this.idExpediente, id_contrato: idContrato });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            await this.cargarResumen();
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async enviarAContratacion() {
        const aceptado = await notificador.confirmar('¿Enviar los contratos a Contratación?', 'Cada contrato emitido pasará a la bandeja de gestión contractual.');
        if (!aceptado) return;

        this.$enviar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'enviarContratacion', { id: this.idExpediente });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            await this.cargarResumen();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$enviar.prop('disabled', false);
        }
    }

    async verDocumentos(idContrato) {
        try {
            const res = await peticiones.enviar(this.url, 'documentosContrato', { id: this.idExpediente, id_contrato: idContrato });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const contrato = this.contratos.find((fila) => fila.id === idContrato);
            this.idContratoAbierto = idContrato;
            this.$tituloDocumentos.empty()
                .append($('<i>', { class: 'fas fa-folder-open me-2' }))
                .append($('<span>', { text: contrato ? `${contrato.numero_contrato} · ${contrato.nombre}` : 'Documentos del contrato' }));
            this.$cuerpoDocumentos.empty();
            const puedeEditarDocumentos = this.estado === 'EMITIDO' && this.puedeEditar && Boolean(contrato && contrato.puede_modificar);
            res.datos.forEach((documento) => {
                const completo = documento.faltantes.length === 0;
                const $estado = completo
                    ? $('<span>', { class: 'badge bg-success-subtle text-success-emphasis', text: 'Completo' })
                    : this.listaFaltantes(documento.faltantes);
                const $nombre = $('<td>', { class: 'fw-semibold' }).append($('<span>', { text: documento.nombre }));
                if (documento.origen === 'EDICION') $nombre.append($('<span>', { class: 'badge bg-primary-subtle text-primary-emphasis ms-2', text: `Editado v${documento.version}` }));

                const $acciones = $('<div>', { class: 'd-inline-flex gap-1' })
                    .append($('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-sm btnDescargarGenerado', 'data-id': documento.id, title: 'Descargar el documento' }).append($('<i>', { class: 'fas fa-download' })))
                    .append($('<button>', {
                        type: 'button',
                        class: 'btn btn-outline-sofia btn-sm btnEditarGenerado',
                        'data-tipo': documento.tipo,
                        'data-documento': documento.id_documento,
                        'data-nombre': documento.nombre,
                        title: puedeEditarDocumentos ? 'Abrir y editar el documento' : 'Ver el documento y su trazabilidad',
                    }).append($('<i>', { class: `fas ${puedeEditarDocumentos ? 'fa-pen' : 'fa-eye'}` })));

                this.$cuerpoDocumentos.append($('<tr>')
                    .append($nombre)
                    .append($('<td>', { class: completo ? 'text-center' : 'text-start' }).append($estado))
                    .append($('<td>', { class: 'text-center' }).append($acciones)));
            });
            this.$modalDocumentos.modal('show');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    abrirGenerado($boton) {
        this.wordGenerado.abrir(
            { id: this.idExpediente, id_contrato: this.idContratoAbierto, tipo: String($boton.data('tipo')), id_documento: Number($boton.data('documento')) },
            String($boton.data('nombre')),
            async () => {
                await this.cargarResumen();
                await this.verDocumentos(this.idContratoAbierto);
            }
        );
    }

    async abrirCorreccion(idContrato) {
        try {
            const res = await peticiones.enviar(this.url, 'datosContrato', { id: this.idExpediente, id_contrato: idContrato });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.idContratoCorreccion = idContrato;
            this.$tituloCorregir.empty()
                .append($('<i>', { class: 'fas fa-pencil-alt me-2' }))
                .append($('<span>', { text: `Corregir: ${res.datos.contrato.nombre}` }));
            this.$camposCorreccion.empty();
            this.seccion('Datos del contratado', res.datos.variables.filter((variable) => variable.fija));
            this.seccion('Datos del contrato', res.datos.variables.filter((variable) => !variable.fija));
            this.$formCorregir.find('.is-invalid').removeClass('is-invalid');
            this.$modalCorregir.modal('show');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    seccion(titulo, variables) {
        if (variables.length === 0) return;
        this.$camposCorreccion.append($('<div>', { class: 'col-12' }).append($('<div>', { class: 'fw-semibold border-bottom pb-1', text: titulo })));
        variables.forEach((variable) => this.$camposCorreccion.append(this.campo(variable)));
    }

    campo(variable) {
        const largo = variable.opciones.length === 0 && (variable.valor.length > 60 || /OBJETO/.test(variable.tag));
        let $control;
        if (variable.opciones.length > 0) {
            $control = $('<select>', { class: 'form-select form-select-sm' }).append($('<option>', { value: '', text: 'Seleccione…' }));
        } else if (largo) {
            $control = $('<textarea>', { class: 'form-control form-control-sm', rows: 3, maxlength: 2000 });
        } else {
            $control = $('<input>', { type: 'text', class: 'form-control form-control-sm', maxlength: 2000 });
        }

        if (variable.opciones.length > 0) {
            variable.opciones.forEach((opcion) => $control.append($('<option>', { value: opcion, text: opcion })));
        }
        $control.val(variable.valor).attr('data-tag', variable.tag).attr('data-fija', variable.fija ? '1' : '0');

        return $('<div>', { class: largo ? 'col-12' : 'col-md-6' })
            .append($('<label>', { class: 'form-label small mb-1' })
                .append($('<span>', { class: 'badge-codigo', text: variable.tag }))
                .append(variable.fija ? $('<span>', { class: 'text-danger ms-1', text: '*' }) : null))
            .append($('<div>', { class: 'cfg-secundario mb-1', text: variable.descripcion }))
            .append($control);
    }

    async guardarCorreccion() {
        const valores = {};
        let invalido = null;

        this.$camposCorreccion.find('[data-tag]').each((indice, elemento) => {
            const $elemento = $(elemento);
            const valor = $.trim($elemento.val());
            $elemento.removeClass('is-invalid');
            if ($elemento.attr('data-fija') === '1' && valor === '' && invalido === null) {
                invalido = $elemento;
            }
            valores[$elemento.attr('data-tag')] = valor;
        });

        if (invalido !== null) {
            invalido.addClass('is-invalid').trigger('focus');
            notificador.advertencia('¡Complete los datos obligatorios!');
            return;
        }

        this.$guardarCorreccion.prop('disabled', true);
        try {
            let res = await peticiones.enviar(this.url, 'corregirContrato', { id: this.idExpediente, id_contrato: this.idContratoCorreccion, valores });
            if (!res.success && res.datos && res.datos.requiere_confirmacion) {
                const aceptado = await notificador.confirmar('¿Regenerar y descartar las ediciones manuales?', res.mensaje);
                if (!aceptado) return;
                res = await peticiones.enviar(this.url, 'corregirContrato', { id: this.idExpediente, id_contrato: this.idContratoCorreccion, valores, confirmar: '1' });
            }
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.$modalCorregir.modal('hide');
            notificador.exito(res.mensaje);
            await this.cargarResumen();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$guardarCorreccion.prop('disabled', false);
        }
    }

    async descargarGenerado(idGenerado) {
        try {
            const res = await peticiones.descargar(this.url, 'descargarGenerado', { id: this.idExpediente, id_generado: idGenerado });
            if (!res.success) notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    async descargarZip(idContrato) {
        try {
            const res = await peticiones.descargar(this.url, 'descargarEmision', { id: this.idExpediente, id_contrato: idContrato });
            if (!res.success) notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    notificar() {
        if (typeof this.alCambiar === 'function') this.alCambiar();
    }
}
