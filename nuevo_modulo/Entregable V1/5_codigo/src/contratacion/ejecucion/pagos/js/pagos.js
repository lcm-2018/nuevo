class PagosEjecucion {
    constructor() {
        this.url = $('#urlPagos').val();
        this.idContractual = 0;
        this.editable = false;
        this.informes = [];
        this.cuotas = new Map();
        this.cuotaActual = null;

        this.$seccion = $('#seccionPagos');
        this.$tabla = $('#tablaPagos tbody');
        this.$vacio = $('#vacioPagos');
        this.$conteo = $('#conteoPagos');
        this.$resumen = $('#resumenPagos');
        this.$generar = $('#btnGenerarCalendario');
        this.$envolturaGenerar = $('#envolturaCalendario');

        this.$modalEditar = $('#modalCuotaPago');
        this.$formEditar = $('#formCuotaPago');
        this.$valorEditar = $('#valorCuotaPago');
        this.$fechaEditar = $('#fechaCuotaPago');
        this.$btnEditar = $('#btnGuardarCuotaPago');

        this.$modalCertificar = $('#modalCertificarPago');
        this.$formCertificar = $('#formCertificarPago');
        this.$informe = $('#informePago');
        this.$observacionCertificar = $('#observacionCertificar');
        this.$btnCertificar = $('#btnGuardarCertificar');

        this.$modalPago = $('#modalRegistroPago');
        this.$formPago = $('#formRegistroPago');
        this.$fechaPago = $('#fechaPagoRegistro');
        this.$valorPago = $('#valorPagoRegistro');
        this.$referenciaPago = $('#referenciaPagoRegistro');
        this.$btnPago = $('#btnGuardarRegistroPago');

        this.$modalDescertificar = $('#modalDescertificarPago');
        this.$formDescertificar = $('#formDescertificarPago');
        this.$motivo = $('#motivoDescertificar');
        this.$btnDescertificar = $('#btnGuardarDescertificar');

        this.registrarEventos();
    }

    registrarEventos() {
        const $expediente = $('#modalExpedienteContractual');
        $expediente.on('expediente:cargado', (e, datos, id) => {
            this.idContractual = Number(id);
            this.$seccion.toggleClass('d-none', !datos.novedades);
        });
        $expediente.on('novedades:cargado', () => this.cargar());

        this.$generar.on('click', () => this.generarCalendario());
        this.$tabla.on('click', '.btnEditarCuota', (e) => this.abrirEditar(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnCertificarCuota', (e) => this.abrirCertificar(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnPagarCuota', (e) => this.abrirPago(Number($(e.currentTarget).data('id'))));
        this.$tabla.on('click', '.btnDescertificarCuota', (e) => this.abrirDescertificar(Number($(e.currentTarget).data('id'))));

        this.$formEditar.on('submit', (e) => {
            e.preventDefault();
            this.guardarEdicion();
        });
        this.$formCertificar.on('submit', (e) => {
            e.preventDefault();
            this.certificar();
        });
        this.$formPago.on('submit', (e) => {
            e.preventDefault();
            this.registrarPago();
        });
        this.$formDescertificar.on('submit', (e) => {
            e.preventDefault();
            this.descertificar();
        });
        this.$valorEditar.add(this.$valorPago).on('input', (e) => {
            const limpio = String($(e.currentTarget).val()).replace(/\D/g, '');
            $(e.currentTarget).val(limpio === '' ? '' : Number(limpio).toLocaleString('es-CO'));
        });
        this.$modalCertificar.on('hidden.bs.modal', () => this.$observacionCertificar.val(''));
        this.$modalDescertificar.on('hidden.bs.modal', () => this.$motivo.val(''));
    }

    async cargar() {
        try {
            const res = await peticiones.enviar(this.url, 'listar', { id: this.idContractual });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            this.editable = Boolean(res.datos.editable);
            this.informes = res.datos.informes;
            this.pintarEncabezado(res.datos);
            this.pintar(res.datos.cuotas);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    pintarEncabezado(datos) {
        const resumen = datos.resumen;
        this.$conteo.text(`${resumen.total_cuotas} ${resumen.total_cuotas === 1 ? 'cuota' : 'cuotas'}`);
        this.$resumen.toggleClass('d-none', resumen.total_cuotas === 0);
        $('#pagosPagadas').text(resumen.pagadas);
        $('#pagosTotal').text(resumen.total_cuotas);
        $('#pagosValorPagado').text(resumen.valor_pagado);
        $('#pagosSaldo').text(resumen.saldo);
        $('#pagosValorTotal').text(resumen.valor_total);
        $('#resumenPagosCabecera').text(resumen.total_cuotas === 0 ? '' : `${resumen.pagadas} de ${resumen.total_cuotas} pagadas · saldo ${resumen.saldo}`);
        this.$generar.toggleClass('d-none', !this.editable).prop('disabled', !datos.puede_generar);
        this.$envolturaGenerar.attr('title', datos.puede_generar ? '' : datos.motivo_generar);
    }

    boton(clase, id, icono, titulo, bloqueo = '') {
        const $boton = $('<button>', { type: 'button', class: `btn btn-outline-sofia btn-accion ${clase}`, 'data-id': id, title: bloqueo === '' ? titulo : null, disabled: bloqueo !== '' })
            .append($('<i>', { class: `fas ${icono}` }));
        return bloqueo === '' ? $boton : $('<span>', { class: 'boton-bloqueado', title: bloqueo }).append($boton);
    }

    pintar(cuotas) {
        this.cuotas.clear();
        this.$tabla.empty();
        this.$vacio.text(cuotas.length === 0 ? 'Aún no hay calendario de cuotas. Se genera con los datos de ejecución del Acta de Inicio.' : '').toggleClass('d-none', cuotas.length > 0);

        cuotas.forEach((cuota) => {
            this.cuotas.set(cuota.id, cuota);

            const $informe = $('<td>');
            if (cuota.informe) {
                $informe.append($('<div>', { class: 'small fw-semibold', text: cuota.informe }));
                $informe.append($('<div>', { class: 'cfg-secundario', text: `${cuota.informe_periodo} · certificada el ${cuota.certificada_en}` }));
            } else {
                $informe.append($('<span>', { class: 'text-muted small', text: '—' }));
            }

            const $pago = $('<td>');
            if (cuota.pago_fecha) {
                $pago.append($('<div>', { class: 'small', text: `${cuota.pago_valor} · ${cuota.pago_fecha}` }));
                $pago.append($('<div>', { class: 'cfg-secundario', text: cuota.pago_referencia }));
            } else {
                $pago.append($('<span>', { class: 'text-muted small', text: '—' }));
            }

            const $acciones = $('<div>', { class: 'd-inline-flex gap-1 align-items-center' });
            if (this.editable) {
                $acciones.append(this.boton('btnEditarCuota', cuota.id, 'fa-pencil-alt', 'Editar la cuota', cuota.puede_editar ? '' : 'Solo se edita una cuota pendiente.'));
                if (cuota.estado === 'CERTIFICADA' || cuota.estado === 'PAGADA') {
                    $acciones.append(this.boton('btnPagarCuota', cuota.id, 'fa-money-bill-wave', 'Registrar el pago', cuota.puede_pagar ? '' : 'Esta cuota ya está pagada.'));
                    if (cuota.estado === 'CERTIFICADA') $acciones.append(this.boton('btnDescertificarCuota', cuota.id, 'fa-undo', 'Quitar la certificación'));
                } else {
                    const bloqueo = cuota.puede_certificar ? '' : 'Certifique antes las cuotas anteriores.';
                    const sinInformes = this.informes.length === 0 ? 'No hay informes de supervisión aprobados disponibles.' : '';
                    $acciones.append(this.boton('btnCertificarCuota', cuota.id, 'fa-stamp', 'Certificar con un informe aprobado', bloqueo || sinInformes));
                }
            }

            this.$tabla.append($('<tr>')
                .append($('<td>', { class: 'text-center fw-semibold', text: cuota.numero }))
                .append($('<td>', { class: 'text-end', text: cuota.valor_texto }))
                .append($('<td>', { text: cuota.fecha_texto }))
                .append($('<td>', { class: 'text-center' }).append($('<span>', { class: `badge ${cuota.estado_clase}`, text: cuota.estado_texto })))
                .append($informe)
                .append($pago)
                .append($('<td>', { class: 'text-center' }).append($acciones)));
        });
    }

    async enviar(accion, datos, $boton, alExito) {
        $boton.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, accion, $.extend({ id: this.idContractual }, datos));
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            notificador.exito(res.mensaje);
            alExito();
            await this.cargar();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            $boton.prop('disabled', false);
        }
    }

    async generarCalendario() {
        const hay = this.cuotas.size > 0;
        if (hay) {
            const confirmado = await notificador.confirmar('¿Regenerar el calendario?', 'Se reemplazan las cuotas pendientes con las del acta de inicio.');
            if (!confirmado) return;
        }
        await this.enviar('generarCalendario', {}, this.$generar, () => {});
    }

    abrirEditar(idCuota) {
        this.cuotaActual = this.cuotas.get(idCuota);
        $('#numeroCuotaEditar').text(this.cuotaActual.numero);
        this.$valorEditar.val(Number(this.cuotaActual.valor).toLocaleString('es-CO'));
        this.$fechaEditar.val(this.cuotaActual.fecha_prevista);
        this.$modalEditar.modal('show');
    }

    guardarEdicion() {
        if (String(this.$valorEditar.val()).replace(/\D/g, '') === '' || !this.$fechaEditar.val()) {
            notificador.advertencia('Indique el valor y la fecha prevista.');
            return;
        }
        this.enviar('editar', { id_cuota: this.cuotaActual.id, valor: this.$valorEditar.val(), fecha_prevista: this.$fechaEditar.val() }, this.$btnEditar, () => this.$modalEditar.modal('hide'));
    }

    abrirCertificar(idCuota) {
        this.cuotaActual = this.cuotas.get(idCuota);
        $('#numeroCuotaCertificar').text(this.cuotaActual.numero);
        this.$informe.empty().append($('<option>', { value: '', text: '' }));
        this.informes.forEach((informe) => this.$informe.append($('<option>', { value: informe.id, text: `${informe.codigo} · ${informe.periodo} · avance ${informe.avance}%` })));
        selects.refrescar(this.$informe);
        this.$modalCertificar.modal('show');
    }

    certificar() {
        if (!this.$informe.val()) {
            notificador.advertencia('Seleccione el informe aprobado.');
            return;
        }
        this.enviar('certificar', { id_cuota: this.cuotaActual.id, id_informe: this.$informe.val(), observacion: $.trim(this.$observacionCertificar.val()) }, this.$btnCertificar, () => this.$modalCertificar.modal('hide'));
    }

    abrirPago(idCuota) {
        this.cuotaActual = this.cuotas.get(idCuota);
        $('#numeroCuotaPago').text(this.cuotaActual.numero);
        this.$fechaPago.val('');
        this.$valorPago.val(Number(this.cuotaActual.valor).toLocaleString('es-CO'));
        this.$referenciaPago.val('');
        this.$modalPago.modal('show');
    }

    registrarPago() {
        if (!this.$fechaPago.val() || String(this.$valorPago.val()).replace(/\D/g, '') === '' || $.trim(this.$referenciaPago.val()).length < 3) {
            notificador.advertencia('Indique la fecha, el valor y la referencia del pago (mínimo 3 caracteres).');
            return;
        }
        this.enviar('registrarPago', { id_cuota: this.cuotaActual.id, fecha_pago: this.$fechaPago.val(), valor_pagado: this.$valorPago.val(), referencia: $.trim(this.$referenciaPago.val()) }, this.$btnPago, () => this.$modalPago.modal('hide'));
    }

    abrirDescertificar(idCuota) {
        this.cuotaActual = this.cuotas.get(idCuota);
        $('#numeroCuotaDescertificar').text(this.cuotaActual.numero);
        this.$modalDescertificar.modal('show');
    }

    descertificar() {
        if ($.trim(this.$motivo.val()).length < 10) {
            notificador.advertencia('El motivo debe tener al menos 10 caracteres.');
            return;
        }
        this.enviar('descertificar', { id_cuota: this.cuotaActual.id, observacion: $.trim(this.$motivo.val()) }, this.$btnDescertificar, () => this.$modalDescertificar.modal('hide'));
    }
}

$(() => new PagosEjecucion());
