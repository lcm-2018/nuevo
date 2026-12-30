class CargaExcel {
    constructor(url) {
        this.url = url;
        this.$archivo = $('#archivoCarga');
        this.$zona = $('#zonaCargaExcel');
        this.$textoZona = $('#textoZonaExcel');
        this.$detalleZona = $('#detalleZonaExcel');
        this.$validar = $('#btnValidarCarga');
        this.$confirmar = $('#btnConfirmarCarga');
        this.$controles = $('#controlesCarga');
        this.$aviso = $('#avisoCargaLectura');
        this.$resultado = $('#resultadoCarga');
        this.$resumenResultado = $('#resumenResultadoCarga');
        this.$contenedorErrores = $('#contenedorErroresCarga');
        this.$errores = $('#erroresCarga');
        this.$avisos = $('#avisosCarga');
        this.$descripcion = $('#descripcionCargaVigente');
        this.$buscar = $('#buscarContratoCarga');
        this.$tabla = $('#tablaContratosCarga');
        this.$estado = $('#estadoCargaVigente');
        this.$desactualizada = $('#avisoCargaDesactualizada');
        this.$filtroEstado = $('#filtroEstadoContratoCarga');
        this.$resumenContratos = $('#resumenContratosCarga');
        this.$modalDetalle = $('#modalDetalleContrato');
        this.$tituloDetalle = $('#tituloDetalleContrato');
        this.$subtituloDetalle = $('#subtituloDetalleContrato');
        this.$cuerpoDetalle = $('#cuerpoDetalleContrato');
        this.$cuerpoComunes = $('#cuerpoDetalleComunes');
        this.$contenedorContratos = $('#contenedorContratosCarga');
        this.$anular = $('#btnAnularCarga');
        this.$modalAnular = $('#modalAnularCarga');
        this.$formAnular = $('#formAnularCarga');
        this.$textoAnular = $('#textoAnularCarga');
        this.$motivoAnular = $('#motivoAnularCarga');
        this.$confirmarAnular = $('#btnConfirmarAnularCarga');
        this.$modalEliminar = $('#modalEliminarContrato');
        this.$formEliminar = $('#formEliminarContrato');
        this.$textoEliminar = $('#textoEliminarContrato');
        this.$motivoEliminar = $('#motivoEliminarContrato');
        this.$confirmarEliminar = $('#btnConfirmarEliminarContrato');
        this.puedeEliminar = false;
        this.idContratoEliminar = 0;

        this.idExpediente = 0;
        this.hayVigente = false;
        this.archivo = null;
        this.maxBytes = 5242880;
        this.contratos = [];
        this.tabla = null;

        this.$validar.on('click', () => this.ejecutar(false));
        this.$confirmar.on('click', () => this.confirmar());
        this.$archivo.on('change', () => {
            const archivo = this.$archivo.prop('files')[0];
            this.$archivo.val('');
            if (archivo) this.elegir(archivo);
        });
        this.$zona
            .on('dragover dragenter', (e) => {
                e.preventDefault();
                this.$zona.addClass('arrastrando');
            })
            .on('dragleave dragend', () => this.$zona.removeClass('arrastrando'))
            .on('drop', (e) => {
                e.preventDefault();
                this.$zona.removeClass('arrastrando');
                const archivos = e.originalEvent.dataTransfer.files;
                if (archivos.length > 0) this.elegir(archivos[0]);
            });
        this.$buscar.on('input', () => {
            if (this.tabla) this.tabla.search(this.$buscar.val()).draw();
        });
        $.fn.dataTable.ext.search.push((settings, datos, indice, fila) => {
            if (settings.nTable.id !== 'tablaContratosCarga') return true;
            const estado = this.$filtroEstado.val();
            if (!estado) return true;
            const pendiente = fila.pendientes > 0 || this.sinTercero(fila);
            return estado === 'VALIDO' ? !pendiente : pendiente;
        });
        this.$filtroEstado.on('change', () => {
            if (this.tabla) this.tabla.draw();
        });
        this.$tabla.on('click', '.btnDetalleContrato', (e) => this.verDetalle(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnQuitarContrato', (e) => this.abrirEliminacion(Number($(e.currentTarget).data('id'))));
        this.$modalEliminar.on('shown.bs.modal', () => this.$motivoEliminar.trigger('focus'));
        this.$formEliminar.on('submit', (e) => {
            e.preventDefault();
            this.eliminar();
        });
        this.$anular.on('click', () => this.abrirAnulacion());
        this.$modalAnular.on('shown.bs.modal', () => this.$motivoAnular.trigger('focus'));
        this.$formAnular.on('submit', (e) => {
            e.preventDefault();
            this.anular();
        });
    }

    abrirEliminacion(idContrato) {
        const contrato = this.contratos.find((fila) => Number(fila.id) === idContrato);
        if (!contrato) return;
        this.idContratoEliminar = idContrato;
        this.$motivoEliminar.val('').removeClass('is-invalid');
        this.$textoEliminar.text(`Se quitará de la carga el contrato de la fila ${contrato.numero} (documento ${contrato.cc}) porque su tercero no existe o está inactivo. Las demás filas no cambian; si prefiere, corrija el Excel y cárguelo de nuevo.`);
        this.$modalEliminar.modal('show');
    }

    async eliminar() {
        const motivo = $.trim(this.$motivoEliminar.val());
        if (motivo.length < 10) {
            this.$motivoEliminar.addClass('is-invalid').trigger('focus');
            notificador.advertencia('¡El motivo debe tener al menos 10 caracteres!');
            return;
        }

        this.$confirmarEliminar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'eliminarContrato', { id: this.idExpediente, id_contrato: this.idContratoEliminar, motivo });
            if (res.success) {
                this.$modalEliminar.modal('hide');
                notificador.exito(res.mensaje);
                await this.cargarResumen();
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$confirmarEliminar.prop('disabled', false);
        }
    }

    abrirAnulacion() {
        this.$motivoAnular.val('').removeClass('is-invalid');
        this.$textoAnular.text(this.$descripcion.text() + '. La carga quedará en el historial y el expediente sin datos cargados.');
        this.$modalAnular.modal('show');
    }

    async anular() {
        const motivo = $.trim(this.$motivoAnular.val());
        if (motivo === '') {
            this.$motivoAnular.addClass('is-invalid').trigger('focus');
            notificador.advertencia('¡El motivo de la anulación es obligatorio!');
            return;
        }

        this.$confirmarAnular.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'anularCarga', { id: this.idExpediente, motivo });
            if (res.success) {
                this.$modalAnular.modal('hide');
                notificador.exito(res.mensaje);
                this.limpiarResultado();
                await this.cargarResumen();
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$confirmarAnular.prop('disabled', false);
        }
    }

    elegir(archivo) {
        if (!/\.xlsx$/i.test(archivo.name)) {
            notificador.advertencia('¡Solo se admite un archivo .xlsx!');
            return;
        }
        if (archivo.size > this.maxBytes) {
            notificador.advertencia('¡El archivo supera el tamaño máximo permitido (5 MB)!');
            return;
        }
        this.archivo = archivo;
        this.limpiarResultado();
        this.$textoZona.text(archivo.name);
        this.$detalleZona.text(`${Math.max(1, Math.round(archivo.size / 1024))} KB · haga clic o arrastre otro archivo para cambiarlo`);
        this.$validar.prop('disabled', false);
    }

    reiniciarZona() {
        this.archivo = null;
        this.$archivo.val('');
        this.$textoZona.text('Arrastre aquí el Excel diligenciado o haga clic para seleccionarlo');
        this.$detalleZona.text('Archivo Excel (.xlsx) · máximo 5 MB');
        this.$validar.prop('disabled', true);
    }

    async abrir(idExpediente) {
        this.idExpediente = idExpediente;
        this.reiniciarZona();
        this.limpiarResultado();
        await this.cargarResumen();
    }

    limpiarResultado() {
        this.$resultado.addClass('d-none');
        this.$confirmar.addClass('d-none');
        this.$errores.empty();
        this.$avisos.empty();
    }

    async cargarResumen() {
        try {
            const res = await peticiones.enviar(this.url, 'resumenCarga', { id: this.idExpediente });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const datos = res.datos;
            this.hayVigente = Boolean(datos.vigente);
            this.$controles.toggleClass('d-none', !datos.puedeCargar);
            this.$aviso.toggleClass('d-none', datos.puedeCargar);
            this.$anular.toggleClass('d-none', !datos.puedeAnular);
            this.puedeEliminar = Boolean(datos.puedeEliminar);
            this.pintarVigente(datos.vigente, datos.contratos);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    crearTabla() {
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
                        return $('<div>')
                            .append($('<div>', { class: 'fw-semibold', text: fila.nombre }))
                            .append($('<div>', { class: 'cfg-secundario' }).append($('<span>', { class: 'badge-codigo', text: fila.cc })))
                            .html();
                    },
                },
                {
                    data: null,
                    render: (fila, tipo) => {
                        if (tipo !== 'display') return `${fila.correo} ${fila.telefono}`;
                        return $('<div>')
                            .append($('<div>', { text: fila.correo }))
                            .append($('<div>', { class: 'cfg-secundario', text: fila.telefono }))
                            .html();
                    },
                },
                {
                    data: 'pendientes',
                    className: 'text-center',
                    render: (pendientes, tipo, fila) => {
                        if (tipo !== 'display') return pendientes;
                        if (this.sinTercero(fila)) {
                            return `<span class="badge bg-danger-subtle text-danger-emphasis"><i class="fas fa-user-times me-1"></i>${fila.tercero === 'inactivo' ? 'Tercero inactivo' : 'Tercero no existe'}</span>`;
                        }
                        return pendientes === 0
                            ? '<span class="badge bg-success-subtle text-success-emphasis"><i class="fas fa-check me-1"></i>Válido</span>'
                            : `<span class="badge bg-warning-subtle text-warning-emphasis"><i class="fas fa-exclamation-triangle me-1"></i>${pendientes} pendiente(s)</span>`;
                    },
                },
                {
                    data: 'id',
                    className: 'text-center',
                    orderable: false,
                    searchable: false,
                    render: (id, tipo, fila) => {
                        if (tipo !== 'display') return '';
                        const $acciones = $('<div>', { class: 'text-nowrap' }).append(
                            $('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-sm btnDetalleContrato', 'data-id': id, title: 'Ver detalle del contrato' }).append($('<i>', { class: 'fas fa-eye' }))
                        );
                        if (this.puedeEliminar && this.sinTercero(fila)) {
                            $acciones.append(
                                $('<button>', { type: 'button', class: 'btn btn-outline-danger btn-sm ms-1 btnQuitarContrato', 'data-id': id, title: 'Quitar de la carga (tercero inexistente)' }).append($('<i>', { class: 'fas fa-trash-alt' }))
                            );
                        }
                        return $('<div>').append($acciones).html();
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

    async verDetalle(idContrato) {
        try {
            const res = await peticiones.enviar(this.url, 'detalleContrato', { id: this.idExpediente, id_contrato: idContrato });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const datos = res.datos;
            this.$tituloDetalle.empty()
                .append($('<i>', { class: 'fas fa-file-signature me-2' }))
                .append($('<span>', { text: datos.contrato.nombre }));
            this.$subtituloDetalle.text(`Contrato ${datos.contrato.numero} · Documento ${datos.contrato.cc}`);
            this.pintarValores(this.$cuerpoDetalle, datos.valores);
            this.pintarValores(this.$cuerpoComunes, datos.comunes);
            this.$modalDetalle.modal('show');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    pintarValores($cuerpo, valores) {
        $cuerpo.empty();
        valores.forEach((variable) => {
            const vacio = variable.valor === '';
            $cuerpo.append($('<tr>')
                .append($('<td>').append($('<span>', { class: 'badge-codigo', text: variable.tag })))
                .append($('<td>', { class: 'cfg-secundario', text: variable.descripcion }))
                .append($('<td>').append(vacio
                    ? $('<span>', { class: 'badge bg-warning-subtle text-warning-emphasis', text: 'Pendiente' })
                    : $('<span>', { text: variable.valor }))));
        });
    }
    sinTercero(fila) {
        return fila.tercero === 'no_existe' || fila.tercero === 'inactivo';
    }

    pintarVigente(vigente, contratos) {
        this.contratos = contratos;
        this.$buscar.val('');
        this.$filtroEstado.val('').trigger('change');
        this.$contenedorContratos.toggleClass('d-none', !vigente);
        this.$desactualizada.toggleClass('d-none', !vigente || !vigente.desactualizada);
        this.$estado
            .toggleClass('bg-success-subtle text-success-emphasis', Boolean(vigente))
            .toggleClass('bg-secondary-subtle text-secondary-emphasis', !vigente)
            .text(vigente ? `${vigente.contratos} contrato(s)` : 'Sin carga');

        if (!vigente) {
            this.$descripcion.text('Aún no hay una carga guardada.');
            if (this.tabla) this.tabla.clear().draw();
            return;
        }

        const conPendientes = contratos.filter((contrato) => contrato.pendientes > 0).length;
        const sinTercero = contratos.filter((contrato) => this.sinTercero(contrato)).length;
        this.$resumenContratos.text(`${contratos.length} contrato(s) · ${conPendientes} con pendientes${sinTercero > 0 ? ` · ${sinTercero} sin tercero` : ''}`);
        const avisoVacios = vigente.vacios > 0 ? ` · ${vigente.vacios} dato(s) pendiente(s)` : '';
        this.$descripcion.text(`${vigente.archivo} · ${vigente.contratos} contrato(s) · ${vigente.fecha} · ${vigente.usuario}${avisoVacios}`);

        if (this.tabla) {
            this.tabla.search('').clear().rows.add(this.contratos).draw();
            this.tabla.columns.adjust();
        } else {
            this.crearTabla();
        }
    }
    archivoElegido() {
        if (!this.archivo) {
            notificador.advertencia('¡Seleccione el Excel diligenciado!');
            return null;
        }
        return this.archivo;
    }

    async confirmar() {
        if (this.hayVigente) {
            const aceptado = await notificador.confirmar(
                '¿Reemplazar la carga vigente?',
                'La carga anterior quedará como historial y la nueva será la que use el expediente.'
            );
            if (!aceptado) return;
        }
        await this.ejecutar(true);
    }

    async ejecutar(confirmar) {
        const archivo = this.archivoElegido();
        if (!archivo) return;

        this.$validar.prop('disabled', true);
        this.$confirmar.prop('disabled', true);
        try {
            const res = await peticiones.enviarArchivo(this.url, 'cargarExcel', { id: this.idExpediente, confirmar: confirmar ? 1 : 0 }, 'archivo', archivo);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.pintarResultado(res.datos);
            if (res.datos.guardado) {
                notificador.exito(res.mensaje);
                this.reiniciarZona();
                this.$confirmar.addClass('d-none');
                await this.cargarResumen();
            }
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$validar.prop('disabled', this.archivo === null);
            this.$confirmar.prop('disabled', false);
        }
    }

    pintarResultado(datos) {
        const resumen = datos.resumen;
        const valido = resumen.total_errores === 0 && resumen.contratos > 0;
        this.$resultado.removeClass('d-none');
        this.$resumenResultado.empty()
            .append($('<span>', { class: `badge ${valido ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis'} me-2`, text: valido ? 'Válido' : 'Con errores' }))
            .append($('<span>', { text: `${resumen.contratos} contrato(s) · ${resumen.comunes} dato(s) común(es) · ${resumen.vacios} pendiente(s) · ${resumen.total_errores} error(es)${resumen.sin_tercero > 0 ? ` · ${resumen.sin_tercero} sin tercero` : ''}` }));

        this.$errores.empty();
        this.$contenedorErrores.toggleClass('d-none', datos.errores.length === 0);
        datos.errores.forEach((error) => {
            this.$errores.append($('<tr>')
                .append($('<td>', { class: 'text-center', text: error.fila > 0 ? error.fila : '-' }))
                .append($('<td>').append(error.columna ? $('<span>', { class: 'badge-codigo', text: error.columna }) : null))
                .append($('<td>', { text: error.mensaje })));
        });
        if (resumen.total_errores > datos.errores.length) {
            this.$errores.append($('<tr>').append($('<td>', { colspan: 3, class: 'cfg-secundario text-center', text: `Se muestran ${datos.errores.length} de ${resumen.total_errores} errores.` })));
        }

        this.$avisos.empty();
        datos.avisos.forEach((aviso) => {
            this.$avisos.append($('<div>')
                .append($('<i>', { class: 'fas fa-info-circle me-1' }))
                .append($('<span>', { text: `${aviso.columna}: ${aviso.mensaje}` })));
        });

        this.$confirmar.toggleClass('d-none', !valido || datos.guardado);
    }
}
