class NovedadesEjecucion {
    constructor() {
        this.url = $('#urlNovedades').val();
        this.idContractual = 0;
        this.editable = false;
        this.tipos = [];
        this.novedades = new Map();
        this.novedadActual = null;

        this.$seccion = $('#seccionNovedades');
        this.$cuerpoNovedades = $('#tablaNovedades tbody');
        this.$cuerpoInformes = $('#tablaInformes tbody');
        this.$tabla = this.$cuerpoNovedades.add(this.$cuerpoInformes);
        this.$vacio = $('#vacioNovedades');
        this.$seccionInformes = $('#seccionInformes');
        this.$vacioInformes = $('#vacioInformes');
        this.$nuevoInforme = $('#btnNuevoInforme');
        this.$grupoAvance = $('#grupoAvance');
        this.$avance = $('#avanceNovedad');
        this.informe = false;
        this.$nueva = $('#btnNuevaNovedad');
        this.$modalNueva = $('#modalNuevaNovedad');
        this.$formNueva = $('#formNuevaNovedad');
        this.$tipo = $('#tipoNovedad');
        this.$grupoProrroga = $('#grupoProrroga');
        this.$grupoAdicion = $('#grupoAdicion');
        this.suspensiones = [];
        this.cierres = {};
        this.$grupoSuspension = $('#grupoSuspension');
        this.$grupoReinicio = $('#grupoReinicio');
        this.$grupoCesion = $('#grupoCesion');
        this.$grupoCierre = $('#grupoCierre');
        this.$grupoFechaEvento = $('#grupoFechaEvento');
        this.$grupoLiquidacion = $('#grupoLiquidacion');
        this.$fechaInicio = $('#fechaInicioNovedad');
        this.$fechaFin = $('#fechaFinNovedad');
        this.$suspension = $('#suspensionNovedad');
        this.$nit = $('#nitCesionario');
        this.$tipoCierre = $('#tipoCierreNovedad');
        this.$fechaEvento = $('#fechaEventoNovedad');
        this.$valorEntidad = $('#valorEntidadNovedad');
        this.$valorContratista = $('#valorContratistaNovedad');
        this.$prorroga = $('#prorrogaMeses');
        this.$valor = $('#valorAdicional');
        this.$justificacion = $('#justificacionNovedad');
        this.$btnGenerar = $('#btnGenerarNovedad');
        this.$modalEstado = $('#modalEstadoNovedad');
        this.$formEstado = $('#formEstadoNovedad');
        this.$estadoDestino = $('#estadoNovedadDestino');
        this.$observacion = $('#observacionNovedad');
        this.$btnEstado = $('#btnGuardarEstadoNovedad');
        this.$modalVersiones = $('#modalVersionesNovedad');
        this.$cuerpoVersiones = $('#cuerpoVersionesNovedad');

        this.registrarEventos();
    }

    registrarEventos() {
        $('#modalExpedienteContractual').on('expediente:cargado', (e, datos, id) => this.alCargarExpediente(datos, id));
        this.$nueva.on('click', () => this.abrirNueva(false));
        this.$nuevoInforme.on('click', () => this.abrirNueva(true));
        this.$tipo.on('change', () => this.mostrarCampos());
        this.$formNueva.on('submit', (e) => {
            e.preventDefault();
            this.crear();
        });
        this.$valorEntidad.add(this.$valorContratista).on('input', (e) => {
            const limpio = String($(e.currentTarget).val()).replace(/\D/g, '');
            $(e.currentTarget).val(limpio === '' ? '' : Number(limpio).toLocaleString('es-CO'));
        });
        this.$modalNueva.on('hidden.bs.modal', () => {
            this.$avance.val('');
            this.$fechaInicio.add(this.$fechaFin).add(this.$fechaEvento).add(this.$nit).add(this.$valorEntidad).add(this.$valorContratista).val('');
            this.$prorroga.val('');
            this.$valor.val('');
            this.$justificacion.val('');
        });
        this.$tabla.on('click', '.btnDescargarNovedad', (e) => this.descargar(Number($(e.currentTarget).data('id')), 0));
        this.$tabla.on('click', '.btnEditarNovedad', (e) => this.abrirEditor(Number($(e.currentTarget).data('id')), 0));
        this.$tabla.on('click', '.btnFormularioNovedad', (e) => this.abrirFormulario(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnVersionesNovedad', (e) => this.abrirVersiones(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnEstadoNovedad', (e) => this.abrirEstado(Number($(e.currentTarget).data('id'))));
        this.$cuerpoVersiones.on('click', '.btnDescargarVersionNovedad', (e) => this.descargar(this.novedadActual.id, Number($(e.currentTarget).data('version'))));
        this.$cuerpoVersiones.on('click', '.btnVerVersionNovedad', (e) => this.abrirEditor(this.novedadActual.id, Number($(e.currentTarget).data('version'))));
        this.$estadoDestino.on('change', () => this.marcarObservacion());
        this.$formEstado.on('submit', (e) => {
            e.preventDefault();
            this.guardarEstado();
        });
        this.$modalEstado.on('hidden.bs.modal', () => this.$observacion.val(''));
    }

    alCargarExpediente(datos, id) {
        this.idContractual = Number(id);
        this.$seccion.toggleClass('d-none', !datos.novedades);
        this.$seccionInformes.toggleClass('d-none', !datos.novedades);
        if (datos.novedades) this.cargar();
    }

    async cargar() {
        try {
            const res = await peticiones.enviar(this.url, 'listar', { id: this.idContractual });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.editable = Boolean(res.datos.editable);
            this.tipos = res.datos.tipos;
            this.suspensiones = res.datos.suspensiones;
            this.cierres = res.datos.cierres;
            const hayTipos = this.tipos.some((tipo) => tipo.clase !== 'INFORME');
            const hayInformes = this.tipos.some((tipo) => tipo.clase === 'INFORME');
            this.$nueva.toggleClass('d-none', !this.editable).prop('disabled', !hayTipos);
            this.$nuevoInforme.toggleClass('d-none', !this.editable).prop('disabled', !hayInformes);
            $('#envolturaNuevaNovedad').attr('title', hayTipos ? '' : 'No hay tipos de novedad activos: créelos en Configuración › Tipos de novedad.');
            $('#envolturaNuevoInforme').attr('title', hayInformes ? '' : 'No hay un tipo de informe: cree uno de clase Informe de supervisión en Configuración › Tipos de novedad.');
            this.pintar(res.datos.novedades);
            $('#modalExpedienteContractual').trigger('novedades:cargado');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    boton(clase, id, icono, titulo, bloqueo = '') {
        const $boton = $('<button>', { type: 'button', class: `btn btn-outline-sofia btn-accion ${clase}`, 'data-id': id, title: bloqueo === '' ? titulo : null, disabled: bloqueo !== '' }).append($('<i>', { class: `fas ${icono}` }));
        return bloqueo === '' ? $boton : $('<span>', { class: 'boton-bloqueado', title: bloqueo }).append($boton);
    }

    pintar(novedades) {
        this.novedades.clear();
        this.$tabla.empty();
        $('#conteoNovedades').text(novedades.filter((n) => n.clase !== 'INFORME').length);
        $('#conteoInformes').text(novedades.filter((n) => n.clase === 'INFORME').length);
        this.$vacio.toggleClass('d-none', novedades.some((n) => n.clase !== 'INFORME'));
        this.$vacioInformes.toggleClass('d-none', novedades.some((n) => n.clase === 'INFORME'));

        novedades.forEach((novedad) => {
            this.novedades.set(novedad.id, novedad);
            const detalle = [];
            if (novedad.prorroga_meses !== null) detalle.push(`Prórroga: ${novedad.prorroga_meses} mes(es)`);
            if (novedad.valor_adicional !== '') detalle.push(`Adición: $ ${novedad.valor_adicional}`);
            novedad.detalle_clase.forEach((linea) => detalle.push(linea));

            const $novedad = $('<td>')
                .append($('<div>', { class: 'fw-semibold', text: novedad.tipo }))
                .append($('<div>', { class: 'cfg-secundario', text: novedad.codigo }));
            const $detalle = $('<td>');
            detalle.forEach((linea) => $detalle.append($('<div>', { class: 'small', text: linea })));
            $detalle.append($('<div>', { class: 'cfg-secundario', text: novedad.justificacion, title: novedad.justificacion }));
            if (novedad.observacion) $detalle.append($('<div>', { class: 'obs-doc', text: novedad.observacion }));

            const $acciones = $('<div>', { class: 'd-inline-flex gap-1 align-items-center' })
                .append(this.boton('btnDescargarNovedad', novedad.id, 'fa-download', 'Descargar la minuta'))
                .append(novedad.formulario_total > 0 ? this.boton('btnFormularioNovedad', novedad.id, 'fa-list-alt', `Formulario: ${novedad.formulario_llenos} de ${novedad.formulario_total} dato(s) diligenciado(s)`) : null)
                .append(this.boton('btnEditarNovedad', novedad.id, 'fa-file-word', novedad.puede_editar ? 'Ver o editar en línea' : 'Ver la minuta'))
                .append(this.boton('btnVersionesNovedad', novedad.id, 'fa-history', 'Ver las versiones'));
            if (this.editable) $acciones.append(this.boton('btnEstadoNovedad', novedad.id, 'fa-exchange-alt', 'Cambiar estado', novedad.transiciones.length > 0 ? '' : 'No hay cambios de estado disponibles desde este estado.'));

            (novedad.clase === 'INFORME' ? this.$cuerpoInformes : this.$cuerpoNovedades).append($('<tr>')
                .append($novedad)
                .append($detalle)
                .append($('<td>', { class: 'text-center' }).append($('<span>', { class: `badge ${novedad.estado_clase}`, text: novedad.estado_texto })))
                .append($('<td>')
                    .append($('<div>', { class: 'small', text: novedad.usuario || '—' }))
                    .append($('<div>', { class: 'cfg-secundario', text: `v${novedad.version} · ${novedad.actualizado}` })))
                .append($('<td>', { class: 'text-center' }).append($acciones)));
        });
    }

    abrirNueva(informe) {
        this.informe = informe;
        $('#tituloNuevaNovedad').text(informe ? 'Radicar informe de supervisión' : 'Radicar nueva novedad');
        $('#rotuloTipoNovedad').text(informe ? 'Tipo de informe' : 'Tipo de modificación');
        $('#rotuloJustificacion').text(informe ? 'Actividades ejecutadas' : 'Justificación');
        this.$justificacion.attr('placeholder', informe ? 'Describa las actividades del periodo (mínimo 10 caracteres)' : 'Motivo técnico de la novedad (mínimo 10 caracteres)');
        $('#textoBtnGenerar').text(informe ? 'Generar informe' : 'Generar minuta de novedad');
        this.$tipo.empty().append($('<option>', { value: '', text: '' }));
        this.tipos.filter((tipo) => (tipo.clase === 'INFORME') === informe).forEach((tipo) => this.$tipo.append($('<option>', { value: tipo.id, text: tipo.nombre })));
        selects.refrescar(this.$tipo);
        this.mostrarCampos();
        this.$modalNueva.modal('show');
    }

    tipoElegido() {
        return this.tipos.find((tipo) => String(tipo.id) === String(this.$tipo.val())) || null;
    }

    mostrarCampos() {
        const tipo = this.tipoElegido();
        this.$grupoProrroga.toggleClass('d-none', !tipo || !tipo.pide_prorroga);
        this.$grupoAdicion.toggleClass('d-none', !tipo || !tipo.pide_adicion);

        const clase = tipo ? tipo.clase : 'GENERAL';
        const cierre = clase === 'TERMINACION' || clase === 'LIQUIDACION';
        this.$grupoSuspension.toggleClass('d-none', clase !== 'SUSPENSION' && clase !== 'INFORME');
        this.$grupoAvance.toggleClass('d-none', clase !== 'INFORME');
        $('#rotuloInicioNovedad').text(clase === 'INFORME' ? 'Inicio del periodo' : 'Inicio de la suspensión');
        $('#rotuloFinNovedad').text(clase === 'INFORME' ? 'Fin del periodo' : 'Fin de la suspensión');
        this.$grupoReinicio.toggleClass('d-none', clase !== 'REINICIO');
        this.$grupoCesion.toggleClass('d-none', clase !== 'CESION');
        this.$grupoCierre.toggleClass('d-none', !cierre);
        this.$grupoFechaEvento.toggleClass('d-none', !['REINICIO', 'CESION', 'TERMINACION', 'LIQUIDACION'].includes(clase));
        this.$grupoLiquidacion.toggleClass('d-none', clase !== 'LIQUIDACION');

        if (clase === 'REINICIO') {
            this.$suspension.empty().append($('<option>', { value: '', text: '' }));
            this.suspensiones.forEach((s) => this.$suspension.append($('<option>', { value: s.id, text: `${s.codigo} (${s.inicio} a ${s.fin})` })));
            selects.refrescar(this.$suspension);
        }
        if (cierre) {
            this.$tipoCierre.empty().append($('<option>', { value: '', text: '' }));
            Object.entries(this.cierres[clase] || {}).forEach(([valor, texto]) => this.$tipoCierre.append($('<option>', { value: valor, text: texto })));
            selects.refrescar(this.$tipoCierre);
            $('#rotuloTipoCierre').text(clase === 'TERMINACION' ? 'Tipo de terminación' : 'Tipo de liquidación');
        }
        $('#rotuloFechaEvento').text({ REINICIO: 'Fecha del reinicio', CESION: 'Fecha de la cesión', TERMINACION: 'Fecha de terminación', LIQUIDACION: 'Fecha de la liquidación' }[clase] || 'Fecha');
    }

    async crear() {
        const tipo = this.tipoElegido();
        if (!tipo) {
            notificador.advertencia('Seleccione el tipo de modificación.');
            return;
        }
        const justificacion = $.trim(this.$justificacion.val());
        if (tipo.pide_prorroga && Number(this.$prorroga.val()) < 1) {
            notificador.advertencia('Indique la prórroga en meses.');
            return;
        }
        if (tipo.pide_adicion && String(this.$valor.val()).replace(/\D/g, '') === '') {
            notificador.advertencia('Indique el valor adicional en pesos.');
            return;
        }
        const clase = tipo.clase;
        const faltaClase = {
            INFORME: !this.$fechaInicio.val() || !this.$fechaFin.val() || this.$avance.val() === '' ? 'Indique el periodo y el avance del informe.' : '',
            SUSPENSION: !this.$fechaInicio.val() || !this.$fechaFin.val() ? 'Indique las fechas de inicio y fin de la suspensión.' : '',
            REINICIO: !this.$suspension.val() || !this.$fechaEvento.val() ? 'Seleccione la suspensión y la fecha del reinicio.' : '',
            CESION: $.trim(this.$nit.val()) === '' || !this.$fechaEvento.val() ? 'Indique el documento del cesionario y la fecha de la cesión.' : '',
            TERMINACION: !this.$tipoCierre.val() || !this.$fechaEvento.val() ? 'Seleccione el tipo y la fecha de la terminación.' : '',
            LIQUIDACION: !this.$tipoCierre.val() || !this.$fechaEvento.val() ? 'Seleccione el tipo y la fecha de la liquidación.' : '',
        }[clase];
        if (faltaClase) {
            notificador.advertencia(faltaClase);
            return;
        }
        if (justificacion.length < 10) {
            notificador.advertencia('La justificación debe tener al menos 10 caracteres.');
            return;
        }

        this.$btnGenerar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'crear', {
                id: this.idContractual,
                id_tipo: tipo.id,
                prorroga_meses: tipo.pide_prorroga ? Number(this.$prorroga.val()) : '',
                valor_adicional: tipo.pide_adicion ? this.$valor.val() : '',
                avance: this.$avance.val(),
                fecha_inicio: this.$fechaInicio.val(),
                fecha_fin: this.$fechaFin.val(),
                id_suspension: this.$suspension.val(),
                nit_cesionario: $.trim(this.$nit.val()),
                tipo_cierre: this.$tipoCierre.val(),
                fecha_evento: this.$fechaEvento.val(),
                valor_favor_entidad: this.$valorEntidad.val(),
                valor_favor_contratista: this.$valorContratista.val(),
                justificacion,
            });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            if (res.datos.faltantes > 0) notificador.advertencia(res.mensaje);
            else notificador.exito(res.mensaje);
            this.$modalNueva.modal('hide');
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$btnGenerar.prop('disabled', false);
        }
    }

    async descargar(idNovedad, version) {
        try {
            const res = await peticiones.descargar(this.url, 'descargar', { id: this.idContractual, id_novedad: idNovedad, version });
            if (!res.success) notificador.advertencia(res.mensaje);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    abrirFormulario(idNovedad) {
        const novedad = this.novedades.get(idNovedad);
        if (!novedad) return;
        window.formularioDocumento.abrir({ id: this.idContractual, id_novedad: idNovedad }, novedad.codigo, () => this.cargar(), { url: this.url });
    }

    abrirEditor(idNovedad, version) {
        const novedad = this.novedades.get(idNovedad);
        if (!novedad) return;
        window.editorDocumento.abrir({ id: this.idContractual, id_novedad: idNovedad, version }, novedad.codigo, () => this.cargar(), { url: this.url, contenido: 'contenido', editar: 'editar' });
    }

    async abrirVersiones(idNovedad) {
        const novedad = this.novedades.get(idNovedad);
        if (!novedad) return;
        this.novedadActual = novedad;
        try {
            const res = await peticiones.enviar(this.url, 'versiones', { id: this.idContractual, id_novedad: idNovedad });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            $('#nombreNovedadVersiones').text(res.datos.novedad);
            this.$cuerpoVersiones.empty();
            res.datos.versiones.forEach((v) => {
                this.$cuerpoVersiones.append($('<tr>')
                    .append($('<td>', { class: 'text-center' })
                        .append($('<span>', { class: 'fw-semibold', text: `v${v.version}` }))
                        .append(v.vigente ? $('<div>').append($('<span>', { class: 'badge bg-success-subtle text-success-emphasis', text: 'Vigente' })) : null))
                    .append($('<td>')
                        .append($('<div>', { class: 'small fw-semibold', text: v.archivo }))
                        .append($('<div>', { class: 'cfg-secundario', text: v.nota })))
                    .append($('<td>')
                        .append($('<div>', { class: 'small', text: v.usuario }))
                        .append($('<div>', { class: 'cfg-secundario', text: v.fecha })))
                    .append($('<td>', { class: 'text-center' })
                        .append($('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-accion me-1 btnVerVersionNovedad', 'data-version': v.version, title: 'Ver esta versión' }).append($('<i>', { class: 'fas fa-eye' })))
                        .append($('<button>', { type: 'button', class: 'btn btn-outline-sofia btn-accion btnDescargarVersionNovedad', 'data-version': v.version, title: 'Descargar esta versión' }).append($('<i>', { class: 'fas fa-download' })))));
            });
            this.$modalVersiones.modal('show');
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    abrirEstado(idNovedad) {
        const novedad = this.novedades.get(idNovedad);
        if (!novedad) return;
        this.novedadActual = novedad;
        $('#nombreNovedadEstado').text(`${novedad.codigo} · ${novedad.tipo}`);
        this.$estadoDestino.empty();
        novedad.transiciones.forEach((t) => this.$estadoDestino.append($('<option>', { value: t.estado, text: t.texto })));
        selects.refrescar(this.$estadoDestino);
        this.marcarObservacion();
        this.$modalEstado.modal('show');
    }

    marcarObservacion() {
        const destino = this.$estadoDestino.val();
        const transicion = this.novedadActual ? this.novedadActual.transiciones.find((t) => t.estado === destino) : null;
        $('#marcaObservacionNovedad').toggleClass('d-none', !(transicion && transicion.exige_observacion));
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
                id: this.idContractual,
                id_novedad: this.novedadActual.id,
                estado: destino,
                observacion: this.$observacion.val(),
            });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            this.$modalEstado.modal('hide');
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$btnEstado.prop('disabled', false);
        }
    }
}

$(() => new NovedadesEjecucion());
