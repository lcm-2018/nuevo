(function ($) {
    function obtenerFiltrosBancos() {
        return {
            id_cuenta_ini: $('#id_txt_cuentainicial').val() || '',
            id_cuenta_fin: $('#id_txt_cuentafinal').val() || '',
            fec_ini: $('#txt_fecini').val() || '',
            fec_fin: $('#txt_fecfin').val() || '',
            id_tipo_doc: $('#sl_tipo_documento').val() || '',
            id_tercero: $('#id_txt_tercero').val() || '',
            chk_agrupar: $('#chk_agrupar').is(':checked') ? 1 : 0,
            chk_tercero: $('#chk_tercero').is(':checked') ? 1 : 0
        };
    }

    function validarFiltrosBancos(filtros) {
        let txtCtaIni = ($('#txt_cuentainicial').val() || '').trim();
        let txtCtaFin = ($('#txt_cuentafinal').val() || '').trim();
        let txtTercero = ($('#txt_tercero_filtro').val() || '').trim();
        let ctaIniId = parseInt(filtros.id_cuenta_ini, 10) || 0;
        let ctaFinId = parseInt(filtros.id_cuenta_fin, 10) || 0;
        let terceroId = parseInt(filtros.id_tercero, 10) || 0;
        let chkAgrupar = filtros.chk_agrupar === 1;
        let chkTercero = filtros.chk_tercero === 1;

        if (filtros.fec_ini !== '' && filtros.fec_fin !== '' && filtros.fec_ini > filtros.fec_fin) {
            mjeError("La fecha inicial no puede ser mayor que la fecha final");
            return false;
        }

        // Si digito solo una cuenta (o solo una esta seleccionada), exigir ambas cuentas
        let hayAlgunaCuenta = txtCtaIni !== '' || txtCtaFin !== '' || ctaIniId > 0 || ctaFinId > 0;
        if (hayAlgunaCuenta && (ctaIniId <= 0 || ctaFinId <= 0)) {
            mjeError("Debe seleccionar la cuenta inicial y la cuenta final");
            return false;
        }

        // Caso 1: Ningun check marcado -> comportamiento original (requiere cuenta inicial y final)
        if (!chkAgrupar && !chkTercero) {
            if (ctaIniId <= 0 || ctaFinId <= 0) {
                mjeError("Debe seleccionar la cuenta inicial y la cuenta final");
                return false;
            }
            return true;
        }

        // Casos 2, 3 y 4 (con al menos un check activo): periodo valido obligatorio
        if (filtros.fec_ini === '' || filtros.fec_fin === '') {
            mjeError("Debe seleccionar un periodo válido (fecha inicial y fecha final)");
            return false;
        }

        // Si el check de terceros esta marcado (solo o junto con agrupar), requiere tercero seleccionado
        if (chkTercero && (terceroId <= 0 || txtTercero === '')) {
            mjeError("Debe seleccionar un tercero cuando marca la opción de Terceros");
            return false;
        }

        return true;
    }

    function exportarExcelBancos() {
        let filtros = obtenerFiltrosBancos();
        if (!validarFiltrosBancos(filtros)) {
            return;
        }

        // Mostrar overlay de carga
        mostrarOverlay();

        // Crear un iframe oculto para la descarga
        let iframeName = 'iframe_download_' + new Date().getTime();
        let iframe = $('<iframe>', {
            name: iframeName,
            id: iframeName,
            style: 'display:none'
        });
        $('body').append(iframe);

        // Crear un form temporal para enviar el POST al iframe
        let form = $('<form>', {
            method: 'POST',
            action: ValueInput('host') + '/src/contabilidad/php/informes_bancos/imp_libros_bancos_excel.php',
            target: iframeName
        });

        Object.keys(filtros).forEach(function (key) {
            form.append($('<input>', { type: 'hidden', name: key, value: filtros[key] }));
        });

        $('body').append(form);
        form.submit();

        // Ocultar overlay después de un breve delay
        // ATENCIÓN: No eliminamos el iframe ni el form. Un reporte de un año entero puede 
        // tardar 10-20 segundos. Si removemos el iframe a los 2 segundos, el navegador cancela la descarga en silencio.
        setTimeout(function () {
            ocultarOverlay();
        }, 3000);
    }

    $(document).off('click.informesBancosCtb', '#frm_libros_aux_bancos #btn_consultar').on("click.informesBancosCtb", "#frm_libros_aux_bancos #btn_consultar", function () {
        let filtros = obtenerFiltrosBancos();
        if (!validarFiltrosBancos(filtros)) {
            return;
        }
        mostrarOverlay();
        $.post(ValueInput('host') + '/src/contabilidad/php/informes_bancos/imp_libros_bancos.php', filtros, function (he) {
            $('#divTamModalImp').removeClass('modal-sm modal-lg').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        }).fail(function () {
            mjeError("Error al consultar el informe en pantalla");
        }).always(function () {
            ocultarOverlay();
        });
    });

    $(document).off('click.informesBancosCtb', '#frm_libros_aux_bancos #btn_csv').on("click.informesBancosCtb", "#frm_libros_aux_bancos #btn_csv", function () {
        exportarExcelBancos();
    });

    $(document).off('click.informesBancosCtb', '#divModalImp #btnExcelEntrada[data-xlsx-report="libros_bancos_ctb"]').on("click.informesBancosCtb", '#divModalImp #btnExcelEntrada[data-xlsx-report="libros_bancos_ctb"]', function () {
        exportarExcelBancos();
    });

    $(document).off('input.informesBancosCtb', '#txt_cuentainicial, #txt_cuentafinal, #txt_tercero_filtro').on('input.informesBancosCtb', '#txt_cuentainicial, #txt_cuentafinal, #txt_tercero_filtro', function () {
        if ($(this).val().trim() === '') {
            if (this.id === 'txt_cuentainicial') $('#id_txt_cuentainicial').val('');
            if (this.id === 'txt_cuentafinal') $('#id_txt_cuentafinal').val('');
            if (this.id === 'txt_tercero_filtro') $('#id_txt_tercero').val('');
        }
    });
})(jQuery);

//buscar con 2 letras cuentas y terceros 
document.addEventListener("keyup", (e) => {
    if (e.target.id == "txt_cuentainicial") {
        $("#txt_cuentainicial").autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: ValueInput('host') + '/src/contabilidad/php/informes_bancos/buscar_cuentas.php',
                    type: "POST",
                    dataType: "json",
                    data: {
                        term: request.term,
                    },
                    success: function (data) {
                        response(data);
                    },
                });
            },
            select: function (event, ui) {
                if (ui.item.id == "0") {
                    $("#txt_cuentainicial").val("");
                    $("#id_txt_cuentainicial").val("");
                    return false;
                }
                $("#txt_cuentainicial").val(ui.item.label);
                $("#id_txt_cuentainicial").val(ui.item.id);
                return false;
            },
            focus: function (event, ui) {
                $("#txt_cuentainicial").val(ui.item.label);
                return false;
            },
        });
    }
    if (e.target.id == "txt_cuentafinal") {
        $("#txt_cuentafinal").autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: ValueInput('host') + '/src/contabilidad/php/informes_bancos/buscar_cuentas.php',
                    type: "POST",
                    dataType: "json",
                    data: {
                        term: request.term,
                    },
                    success: function (data) {
                        response(data);
                    },
                });
            },
            select: function (event, ui) {
                if (ui.item.id == "0") {
                    $("#txt_cuentafinal").val("");
                    $("#id_txt_cuentafinal").val("");
                    return false;
                }
                $("#txt_cuentafinal").val(ui.item.label);
                $("#id_txt_cuentafinal").val(ui.item.id);
                return false;
            },
            focus: function (event, ui) {
                $("#txt_cuentafinal").val(ui.item.label);
                return false;
            },
        });
    }
    if (e.target.id == "txt_tercero_filtro") {
        $("#txt_tercero_filtro").autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: ValueInput('host') + '/src/contabilidad/php/informes_bancos/buscar_terceros.php',
                    type: "POST",
                    dataType: "json",
                    data: {
                        term: request.term,
                    },
                    success: function (data) {
                        response(data);
                    },
                });
            },
            select: function (event, ui) {
                if (ui.item.id == "0") {
                    $("#txt_tercero_filtro").val("");
                    $("#id_txt_tercero").val("");
                    return false;
                }
                $("#txt_tercero_filtro").val(ui.item.label);
                $("#id_txt_tercero").val(ui.item.id);
                return false;
            },
            focus: function (event, ui) {
                $("#txt_tercero_filtro").val(ui.item.label);
                return false;
            },
        });
    }
});