const tablenNominasEmpleados = crearDataTable(
    '#tablenNominasEmpleados',
    'lista_liquidado.php',
    [
        { data: 'id' },
        { data: 'descripcion' },
        { data: 'mes' },
        { data: 'tipo' },
        { data: 'fecha' },
        { data: 'estado' },
        { data: 'accion' },
    ],
    [],
    {
        pageLength: -1,
        scrollX: false,
        order: [[0, 'desc']],
        columnDefs: [
            { targets: [1, 2], className: 'text-wrap' },
            { "orderable": false, "targets": [0, 6] },
            { targets: [5], className: 'p-1' },
        ],
        initComplete: function () {
            var api = this.api();
            $('#filterRow th', api.table().header()).on('click', function (e) {
                e.stopPropagation();
            });

            $('#filterRow th', api.table().header()).on('mousedown', function (e) {
                e.stopPropagation();
            });
            $('#filterRow .dt-column-order').remove();
        }
    },
    function (d) {
        d.filter_descripcion = ValueInput('filter_descripcion');
        d.filter_mes = ValueInput('filter_mes');
        d.filter_tipo = ValueInput('filter_tipo');
        d.filter_fecha = ValueInput('filter_fecha');
        d.filter_estado = ValueInput('filter_estado');
    },
    false
);

tablenNominasEmpleados.on('init', function () {
    BuscaDataTable(tablenNominasEmpleados);
});

document.querySelector('#tablenNominasEmpleados').addEventListener('click', function (event) {
    const btnDetalles = event.target.closest('.detalles');
    const btnBorrar = event.target.closest('.borrar');
    const btnAnular = event.target.closest('.anular');
    const btnImprimir = event.target.closest('.imprimir');
    const btnDescargarPdf = event.target.closest('.descargar-pdf');
    const btnReportes = event.target.closest('.reportes');
    const btnEditar = event.target.closest('.editar');
    const btnCargarPlanilla = event.target.closest('.cargar_planilla');
    const btnAbrirNomina = event.target.closest('.abrir_nomina');

    if (btnDetalles) {
        event.preventDefault();
        const id = btnDetalles.dataset.id;
        SubmitPost('detalles.php', 'id_nomina', id);
    }
    if (btnBorrar) {
        event.preventDefault();
        const id = btnBorrar.dataset.id;
        EliminaRegistro('../php/controladores/liquidado.php', id, tablenNominasEmpleados);
    }
    if (btnAnular) {
        event.preventDefault();
        const id = btnAnular.dataset.id;
        mostrarOverlay();
        VerFormulario('../php/form_anula_nomina.php', 'form', { id: id }, 'modalForms', 'bodyModal', 'tamModalForms', 'modal-lg');
    }
    if (btnImprimir) {
        event.preventDefault();
        const id = btnImprimir.dataset.id;
        const text = btnImprimir.getAttribute('text');
        var url = '';
        if (text === 'M') {
            url = 'cdp_mensual';
        } else if (text === 'P') {
            url = 'cdp_patronal';
        } else if (text === 'N') {
            url = 'nomina_general';
        }
        var pdf = false;
        ImprimirReporte('../php/reportes/' + url + '.php', { id: id, pdf: pdf });

    }
    /*
    if (btnDescargarPdf) {
        event.preventDefault();
        const id = btnDescargarPdf.dataset.id;
        const text = btnDescargarPdf.getAttribute('text');
        var url = text === 'M' ? 'mensual' : 'patronal';
        var pdf = true;
        ImprimirReporte('../php/reportes/cdp_' + url + '.php', { id: id, pdf: pdf });
    }*/

    if (btnReportes) {
        event.preventDefault();
        const id = btnReportes.dataset.id;
        mostrarOverlay();
        VerFormulario('../php/controladores/reportes.php', 'form', id, 'modalForms', 'bodyModal', 'tamModalForms', 'modal-lg');
    }
    if (btnEditar) {
        event.preventDefault();
        const id = btnEditar.dataset.id;
        mostrarOverlay();
        VerFormulario('../../liquidacion/php/controladores/liquidacion.php', 'form', id, 'modalForms', 'bodyModal', 'tamModalForms', '');
    }
    if (btnCargarPlanilla) {
        event.preventDefault();
        const id = btnCargarPlanilla.dataset.id;
        mostrarOverlay();
        VerFormulario('../php/controladores/liquidado.php', 'form2', id, 'modalForms', 'bodyModal', 'tamModalForms', '');
    }
    if (btnAbrirNomina) {
        event.preventDefault();
        const id = btnAbrirNomina.dataset.id;
        Swal.fire({
            title: '¿Está seguro de abrir la nómina?',
            text: 'La nómina volverá a estado PENDIENTE para permitir modificaciones.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, abrir',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                mostrarOverlay();
                var data = new FormData();
                data.append('action', 'estado');
                data.append('id', id);
                data.append('estado', '1');
                SendPost('../php/controladores/liquidado.php', data).then((response) => {
                    if (response.status === 'ok') {
                        mje('Nómina abierta correctamente!');
                        tablenNominasEmpleados.ajax.reload(null, false);
                    } else {
                        mjeError('Error!', response.msg);
                    }
                }).finally(() => {
                    ocultarOverlay();
                });
            }
        });
    }
});

// Delegación de evento 'change' para el input de planilla dentro del modal
document.querySelector('#modalForms').addEventListener('change', function (event) {
    const inputArchivo = event.target.closest('#archivo_planilla');
    if (inputArchivo) {
        const nombre = inputArchivo.files.length > 0 ? inputArchivo.files[0].name : 'Ningún archivo seleccionado';
        const txtNombre = document.getElementById('nombre_archivo_planilla');
        if (txtNombre) txtNombre.value = nombre;
    }
});

//evento click en el modal
document.querySelector('#modalForms').addEventListener('click', function (event) {

    const btnReportes = event.target.closest('.reportes');
    const btnGuardarNomina = event.target.closest('#btnGuardaNomina');
    const btnDescargarFormato = event.target.closest('#btnDescargarFormato');
    const btnConfirmarAnul = event.target.closest('#btnConfirmarAnulNomina');

    if (btnConfirmarAnul) {
        event.preventDefault();
        const concepto = ValueInput('concepto_anul');
        const fecha = ValueInput('fec_anull');
        const id = ValueInput('id_nomina_anul');
        if (fecha === '') {
            mjeError('Error!', 'Debe ingresar una fecha de anulación.');
        } else if (concepto === '') {
            mjeError('Error!', 'Debe ingresar un concepto de anulación.');
        } else {
            mostrarOverlay();
            var dataAnul = new FormData();
            dataAnul.append('action', 'estado');
            dataAnul.append('id', id);
            dataAnul.append('estado', '0');
            dataAnul.append('fec_anull', ValueInput('fec_anull'));
            dataAnul.append('concepto_anul', concepto);
            SendPost('../php/controladores/liquidado.php', dataAnul).then((response) => {
                if (response.status === 'ok') {
                    mje('Nómina anulada correctamente!');
                    $('#modalForms').modal('hide');
                    tablenNominasEmpleados.ajax.reload(null, false);
                } else {
                    mjeError('Error!', response.msg);
                }
            }).finally(() => {
                ocultarOverlay();
            });
            return;
        }
    }

    if (btnDescargarFormato) {
        event.preventDefault();
        // Descarga directa sin _blank para evitar bloqueo de popup
        const form = document.createElement('form');
        form.action = '../php/reportes/formato_planilla.php';
        form.method = 'POST';
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    const btnSubirPlanilla = event.target.closest('#btnSubirPlanilla');
    if (btnSubirPlanilla) {
        event.preventDefault();

        // Validar archivo seleccionado
        const inputFile = document.getElementById('archivo_planilla');
        if (!inputFile || !inputFile.files || inputFile.files.length === 0) {
            mjeError('Error', 'Debe seleccionar un archivo antes de subir.');
            return;
        }

        const archivo = inputFile.files[0];
        const extension = archivo.name.split('.').pop().toLowerCase();
        if (!['xlsx', 'xls', 'csv'].includes(extension)) {
            mjeError('Error', 'El archivo debe ser de tipo Excel (.xlsx) o CSV (.csv).');
            return;
        }

        // Obtener id_nomina del campo oculto del formulario
        const id_nomina = ValueInput('id_nomina')

        const data = new FormData();
        data.append('archivo_planilla', archivo);
        data.append('id_nomina', id_nomina);

        mostrarOverlay();
        SendPost('../php/controladores/cargar_planilla.php', data).then((response) => {
            if (response.status === 'ok') {
                mje('¡Planilla cargada!', response.msg);
                $('#modalForms').modal('hide');
            } else {
                mjeError('Error', response.msg);
            }
        }).catch(() => {
            mjeError('Error', 'Ocurrió un error inesperado al procesar la planilla.');
        }).finally(() => {
            ocultarOverlay();
        });
    }

    if (btnReportes) {
        event.preventDefault();
        const id_nomina = document.getElementById('id_nomina').value; // Obtener id_nomina del input hidden
        const tipo_reporte = btnReportes.dataset.id; // 1=Libranzas, 2=Embargos, 3=Sindicatos
        const text = btnReportes.getAttribute('text'); // E=Excel, P=PDF

        // Determinar el archivo según el tipo de reporte
        let archivo = '';
        let params = { id: id_nomina, tipo: text };

        switch (tipo_reporte) {
            case '1':
                archivo = 'libranzas';
                break;
            case '2':
                archivo = 'embargos';
                break;
            case '3':
                archivo = 'sindicatos';
                break;
            case '4':
                archivo = 'conceptos';
                // Obtener el concepto seleccionado
                const id_concepto = document.getElementById('concepto').value;
                if (!id_concepto || id_concepto == '0') {
                    mjeAlert('Atención', 'Debe seleccionar un concepto', 'warning');
                    return;
                }
                params.id_concepto = id_concepto;
                break;
            case '6':
                archivo = 'liquidacion_factores';
                params = { id: id_nomina };
                break;
            case '7':
                archivo = 'descuentos_pendientes';
                break;
            case '5':
                if (text === 'P') {
                    // Muestra los desprendibles en el navegador y abre la impresión
                    const sedeSelect = document.getElementById('sede');
                    if (!sedeSelect) {
                        mjeAlert('Atención', 'No se encontró el selector de sede.', 'warning');
                        return;
                    }
                    const id_sede = sedeSelect.value;
                    // Construir id codificado: "0|id_nomina" (id_empleado=0 → masivo)
                    const id_codificado = btoa('0|' + id_nomina);
                    ImprimirReporte('../php/reportes/desprendible.php', {
                        id: id_codificado,
                        id_sede: id_sede,
                        pdf: false
                    });
                    return;
                }
                // ── Botón Enviar (text="E"): envío masivo por correo ──
                Swal.fire({
                    title: '¿Enviar desprendibles masivamente?',
                    html: `<p>Se enviarán los desprendibles de nómina a <strong>todos los empleados</strong> de esta liquidación que tengan correo electrónico registrado.</p>
                           <p class="text-warning"><i class="fas fa-exclamation-triangle"></i> Este proceso puede tardar varios minutos dependiendo del número de empleados.</p>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#16a085',
                    cancelButtonColor: '#d33',
                    confirmButtonText: '<i class="fas fa-paper-plane"></i> Sí, enviar a todos',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        mostrarOverlay();
                        Swal.fire({
                            title: 'Enviando desprendibles...',
                            html: 'Por favor espere, este proceso puede tardar varios minutos.<br><br><i class="fas fa-spinner fa-spin fa-2x"></i>',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                var data = new FormData();
                                data.append('id_nomina', id_nomina);
                                SendPost('../php/reportes/enviar_masivo.php', data).then((response) => {
                                    Swal.close();
                                    if (response.status === 'ok') {
                                        let detalles = '';
                                        if (response.stats) {
                                            detalles = `<br><br><strong>Resumen:</strong><br>
                                                        ✅ Enviados: ${response.stats.enviados}<br>
                                                        📭 Sin correo: ${response.stats.sin_correo}<br>
                                                        ❌ Fallidos: ${response.stats.fallidos}`;
                                        }
                                        Swal.fire({
                                            title: '¡Proceso completado!',
                                            html: response.msg + detalles,
                                            icon: 'success'
                                        });
                                    } else {
                                        Swal.fire({
                                            title: 'Error',
                                            text: response.msg,
                                            icon: 'error'
                                        });
                                    }
                                }).catch((error) => {
                                    Swal.close();
                                    Swal.fire({
                                        title: 'Error',
                                        text: 'Ocurrió un error durante el envío: ' + error,
                                        icon: 'error'
                                    });
                                }).finally(() => {
                                    ocultarOverlay();
                                });
                            }
                        });
                    }
                });
                return; // Salir porque el envío masivo maneja su propia lógica
            default:
                console.error('Tipo de reporte no válido');
                return;
        }

        ImprimirReporte('../php/reportes/' + archivo + '.php', params);
    }

    if (btnGuardarNomina) {
        event.preventDefault();
        var data = new FormData();
        data.append('id_nomina', ValueInput('id_nomina'));
        data.append('fecha', ValueInput('fecha'));
        data.append('descripcion', ValueInput('descripcion'));
        data.append('action', 'edit2');
        mostrarOverlay();
        SendPost('../../liquidacion/php/controladores/liquidacion.php', data).then((response) => {
            if (response.status === 'ok') {
                mje('Guardado correctamente!');
                tablenNominasEmpleados.ajax.reload(null, false);
                $('#modalForms').modal('hide');
            } else {
                mjeAlert('', '', response.msg);
            }
        }).finally(() => {
            ocultarOverlay();
        });
    }
});
