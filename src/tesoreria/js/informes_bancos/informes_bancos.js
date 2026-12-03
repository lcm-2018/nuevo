(function ($) {
    function obtenerFiltrosBancos() {
        let ctaIni = $('#id_txt_cuentainicial').val() || '';
        let ctaFin = $('#id_txt_cuentafinal').val() || '';
        if (ctaIni !== '' && ctaFin === '') {
            ctaFin = ctaIni;
        } else if (ctaFin !== '' && ctaIni === '') {
            ctaIni = ctaFin;
        }
        return {
            id_cuenta_ini: ctaIni,
            id_cuenta_fin: ctaFin,
            fec_ini: $('#txt_fecini').val() || '',
            fec_fin: $('#txt_fecfin').val() || '',
            id_tipo_doc: $('#sl_tipo_documento').val() || '',
            id_tercero: $('#id_txt_tercero').val() || ''
        };
    }

    function exportarExcelBancos() {
        let filtros = obtenerFiltrosBancos();
        if (filtros.id_cuenta_ini === '' && filtros.id_cuenta_fin === '') {
            mjeError("Debe seleccionar la cuenta inicial y la cuenta final");
            return;
        }
        descargarExcelPost(ValueInput('host') + '/src/tesoreria/php/informes_bancos/imp_libros_bancos_excel.php', filtros);
    }

    $(document).off('click.informesBancos', '#frm_libros_aux_bancos #btn_consultar').on("click.informesBancos", "#frm_libros_aux_bancos #btn_consultar", function () {
        let filtros = obtenerFiltrosBancos();
        mostrarOverlay();
        $.post(ValueInput('host') + '/src/tesoreria/php/informes_bancos/imp_libros_bancos.php', filtros, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        }).always(function () {
            ocultarOverlay();
        });
    });

    $(document).off('click.informesBancos', '#frm_libros_aux_bancos #btn_csv').on("click.informesBancos", "#frm_libros_aux_bancos #btn_csv", function () {
        exportarExcelBancos();
    });

    $(document).off('click.informesBancos', '#divModalImp #btnExcelEntrada[data-xlsx-report="libros_bancos"]').on("click.informesBancos", '#divModalImp #btnExcelEntrada[data-xlsx-report="libros_bancos"]', function () {
        exportarExcelBancos();
    });
})(jQuery);

//buscar con 2 letras cuentas y terceros 
document.addEventListener("keyup", (e) => {
    if (e.target.id == "txt_cuentainicial") {
        $("#txt_cuentainicial").autocomplete({
            source: function (request, response) {
                mostrarOverlay();
                $.ajax({
                    url: ValueInput('host') + "/src/tesoreria/php/informes_bancos/buscar_cuentas.php",
                    type: "POST",
                    dataType: "json",
                    data: {
                        term: request.term,
                    },
                    success: function (data) {
                        response(data);
                    },
                }).always(function () {
                    ocultarOverlay();
                });
            },
            select: function (event, ui) {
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
                mostrarOverlay();
                $.ajax({
                    url: ValueInput('host') + "/src/tesoreria/php/informes_bancos/buscar_cuentas.php",
                    type: "POST",
                    dataType: "json",
                    data: {
                        term: request.term,
                    },
                    success: function (data) {
                        response(data);
                    },
                }).always(function () {
                    ocultarOverlay();
                });
            },
            select: function (event, ui) {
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
                mostrarOverlay();
                $.ajax({
                    url: ValueInput('host') + "/src/tesoreria/php/informes_bancos/buscar_terceros.php",
                    type: "POST",
                    dataType: "json",
                    data: {
                        term: request.term,
                    },
                    success: function (data) {
                        response(data);
                    },
                }).always(function () {
                    ocultarOverlay();
                });
            },
            select: function (event, ui) {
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