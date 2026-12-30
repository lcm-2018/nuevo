(function ($) {
    //---- ejemplos de ocasionar disparador - trigger en los select y los botones
    //$('#sl_centroCosto').trigger('change');
    //$('#btn_buscar_filtro').trigger('click');

    //otra opcion de llamar botones
    /*$('#btn_imprimir').on("click", function()
    {
        alert("imprimiendo!.....");
    });*/

    function exportarLibrosAuxTesoreriaExcel() {
        let tipoLibro = $('#sl_tipo_libro').val();
        let params = {
            fec_ini: $('#txt_fecini').val() || '',
            fec_fin: $('#txt_fecfin').val() || ''
        };
        let endpoint = tipoLibro == 1
            ? ValueInput('host') + '/src/tesoreria/php/informes/imp_rel_causacion_excel.php'
            : ValueInput('host') + '/src/tesoreria/php/informes/imp_rel_compr_egresos_excel.php';
        descargarExcelPost(endpoint, params);
    }

    $(document).off('click.informesTes', '#frm_libros_aux_tesoreria #btn_consultar').on("click.informesTes", "#frm_libros_aux_tesoreria #btn_consultar", function () {
        let tipo_libro = $('#sl_tipo_libro').val();
        mostrarOverlay();
        if (tipo_libro == 1) {
            $.post(ValueInput('host') + '/src/tesoreria/php/informes/imp_rel_causacion.php', {
                fec_ini: $('#txt_fecini').val(),
                fec_fin: $('#txt_fecfin').val()
            }, function (he) {
                $('#divTamModalImp').removeClass('modal-sm');
                $('#divTamModalImp').removeClass('modal-lg');
                $('#divTamModalImp').addClass('modal-xl');
                $('#divModalImp').modal('show');
                $("#divImp").html(he);
            }).always(function () {
                ocultarOverlay();
            });
        }
        else {
            $.post(ValueInput('host') + '/src/tesoreria/php/informes/imp_rel_compr_egresos.php', {
                fec_ini: $('#txt_fecini').val(),
                fec_fin: $('#txt_fecfin').val()
            }, function (he) {
                $('#divTamModalImp').removeClass('modal-sm');
                $('#divTamModalImp').removeClass('modal-lg');
                $('#divTamModalImp').addClass('modal-xl');
                $('#divModalImp').modal('show');
                $("#divImp").html(he);
            }).always(function () {
                ocultarOverlay();
            });
        }
    });

    $(document).off('click.informesTes', '#frm_libros_aux_tesoreria #btn_excel_libros_tes').on('click.informesTes', '#frm_libros_aux_tesoreria #btn_excel_libros_tes', function () {
        exportarLibrosAuxTesoreriaExcel();
    });

    $(document).off('click.informesTes', '#divModalImp #btnExcelEntrada[data-xlsx-report]').on('click.informesTes', '#divModalImp #btnExcelEntrada[data-xlsx-report]', function () {
        let report = $(this).data('xlsxReport');
        if (report === 'rel_causacion' || report === 'rel_compr_egresos') {
            let params = {
                fec_ini: $('#txt_fecini').val() || '',
                fec_fin: $('#txt_fecfin').val() || ''
            };
            let endpoint = report === 'rel_causacion'
                ? ValueInput('host') + '/src/tesoreria/php/informes/imp_rel_causacion_excel.php'
                : ValueInput('host') + '/src/tesoreria/php/informes/imp_rel_compr_egresos_excel.php';
            descargarExcelPost(endpoint, params);
        }
    });

    $(document).off('click.informesTes', '#areaReporte #btnExcelEntrada').on('click.informesTes', '#areaReporte #btnExcelEntrada', function () {
        let report = $(this).data('xlsxReport');
        let host = ValueInput('host');
        if (report === 'relacion_pagos') {
            const params = typeof obtenerFiltrosRelacionPagos === 'function'
                ? obtenerFiltrosRelacionPagos()
                : {
                    fec_ini: $('#fecha_ini').val() || '',
                    fec_fin: $('#fecha_fin').val() || '',
                    pto: $('#pto').is(':checked') ? 1 : 0,
                    egr_man: $('#egr_man').is(':checked') ? 1 : 0,
                    desc_det: $('#desc_det').is(':checked') ? 1 : 0,
                    id_tercero: $('#id_tercero').val() || '',
                    id_rubro: $('#id_rubro').val() || ''
                };
            if (!params) return;
            descargarExcelPost(host + '/src/tesoreria/php/informes/relacion_pagos_excel.php', params);
            return;
        }
        if (report === 'relacion_causacion') {
            descargarExcelPost(host + '/src/tesoreria/php/informes/relacion_causacion_excel.php', {
                fec_ini: $('#fecha_ini').val() || '',
                fec_fin: $('#fecha_fin').val() || ''
            });
            return;
        }
        if (report === 'consolidado_terceros') {
            descargarExcelPost(host + '/src/tesoreria/php/informes/consolidado_por_terceros_excel.php', {
                fec_ini: $('#fecha_ini').val() || '',
                fec_fin: $('#fecha_fin').val() || ''
            });
            return;
        }

        let encoded = btoa(unescape(encodeURIComponent($('#areaImprimir').html())));
        $('<form action="php/informes/reporte_excel.php" method="post"><input type="hidden" name="xls" value="' + encoded + '" /></form>').appendTo('body').submit().remove();
    });
    document.addEventListener("keyup", (e) => {
        if (e.target.id == "terceromov") {
            $("#terceromov").autocomplete({
                source: function (request, response) {
                    mostrarOverlay();
                    $.ajax({
                        url: "datos/consultar/buscar_terceros.php",
                        type: "POST",
                        dataType: "json",
                        data: {
                            term: request.term,
                        },
                        success: function (data) {
                            response(data);
                        },
                    }).always(() => {
                        ocultarOverlay();
                    });
                },
                select: function (event, ui) {
                    $("#terceromov").val(ui.item.label);
                    $("#id_tercero").val(ui.item.id);
                    return false;
                },
                focus: function (event, ui) {
                    $("#terceromov").val(ui.item.label);
                    return false;
                },
            });
        }
    });
})(jQuery);