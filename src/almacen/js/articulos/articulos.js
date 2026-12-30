(function ($) {
    $(document).on('show.bs.modal', '.modal', function () {
        var zIndex = 1040 + (10 * $('.modal:visible').length);
        $(this).css('z-index', zIndex);
        setTimeout(function () {
            $('.modal-backdrop').not('.modal-stack').css('z-index', zIndex - 1).addClass('modal-stack');
        }, 0);
    });

    $(document).ready(function () {
        //Tabla de Registros
        $('#tb_articulos').DataTable({

            dom: setdom,
            buttons: $('#peReg').val() == 1 ? [{
                text: '<span class="fa-solid fa-plus "></span>',
                className: 'btn btn-success btn-sm shadow',
                action: function (e, dt, node, config) {
                    $.post("frm_reg_articulos.php", function (he) {
                        $('#divTamModalForms').removeClass('modal-sm');
                        $('#divTamModalForms').removeClass('modal-lg');
                        $('#divTamModalForms').addClass('modal-xl');
                        $('#divModalForms').modal('show');
                        $("#divForms").html(he);
                    });
                }
            }] : [],
            language: dataTable_es,
            processing: true,
            serverSide: true,
            searching: false,
            ajax: {
                url: 'listar_articulos.php',
                type: 'POST',
                dataType: 'json',
                data: function (data) {
                    data.codigo = $('#txt_codigo_filtro').val();
                    data.nombre = $('#txt_nombre_filtro').val();
                    data.subgrupo = $('#sl_subgrupo_filtro').val();
                    data.clinico = $('#sl_clinico_filtro').val();
                    data.estado = $('#sl_estado_filtro').val();
                }
            },
            columns: [
                { 'data': 'id_med' }, //Index=0
                { 'data': 'cod_medicamento' },
                { 'data': 'nom_medicamento' },
                { 'data': 'nom_subgrupo' },
                { 'data': 'top_min' },
                { 'data': 'top_max' },
                { 'data': 'existencia' },
                { 'data': 'val_promedio' },
                { 'data': 'es_clinico' },
                { 'data': 'estado' },
                { 'data': 'botones' }
            ],
            columnDefs: [
                { class: 'text-wrap', targets: [2, 3] },
                { orderable: false, targets: 10 }
            ],
            order: [
                [0, "desc"]
            ],
            lengthMenu: [
                [10, 25, 50, -1],
                [10, 25, 50, 'TODO'],
            ],
        });

        $('#tb_articulos').wrap('<div class="overflow"/>');
    });

    //Buascar registros de Articulos
    $('#btn_buscar_filtro').on("click", function () {
        $('#tb_articulos').DataTable().ajax.reload(null, false);
    });

    $('.filtro').keypress(function (e) {
        if (e.keyCode == 13) {
            $('#tb_articulos').DataTable().ajax.reload(null, false);
        }
    });

    // Generar código de artículo
    $('#divForms').on("click", "#btn_gen_codigo", function () {
        if ($('#sl_subgrp_art').val() == '') {
            mjeError('Debe seleccionar un Subgrupo para generar el código');
            return;
        } 
        const id_articulo = $('#id_articulo').val(),
              cod_subgrupo = $('#sl_subgrp_art option:selected').attr('data-cod_subgrupo');        
        $.ajax({
            type: 'POST',
            url: 'generar_codigo.php',
            dataType: 'json',
            data: "id_articulo=" + id_articulo + "&cod_subgrupo=" + cod_subgrupo
        }).done(function (r) {
            if (r.mensaje == 'ok') {
                $('#txt_cod_art').val(r.codigo);
            } else {
                mjeError('Error al generar el código');
            }
        });
    });

    // Autocompletar Unidad de Medida
    $('#divForms').on("input", "#txt_unimed_art", function () {
        $(this).autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: "../common/cargar_unidadmedida_ls.php",
                    dataType: "json",
                    type: 'POST',
                    data: { term: request.term }
                }).done(function (data) {
                    response(data);
                });
            },
            minLength: 2,
            select: function (event, ui) {
                $('#id_txt_unimed_art').val(ui.item.id);
            }
        });
    });

    $('#divForms').on("change", "#sl_subgrp_art", function () {
        if($('#txt_vidautil_art').val() == '' || $('#id_articulo').val() == -1) {
            let lote = $(this).find('option:selected');
            $('#txt_vidautil_art').val(lote.attr('data-vida_util'));        
        }
    });

    //Editar un registro Articulo
    $('#tb_articulos').on('click', '.btn_editar', function () {
        let id = $(this).attr('value');
        $.post("frm_reg_articulos.php", { id: id }, function (he) {
            $('#divTamModalForms').addClass('modal-xl');
            $('#divModalForms').modal('show');
            $("#divForms").html(he);
        });
    });

    //Guardar registro Articulo
    $('#divForms').on("click", "#btn_guardar", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio($('#txt_cod_art'));
        error += verifica_vacio($('#txt_nom_art'));
        error += verifica_vacio($('#sl_subgrp_art'));
        error += verifica_vacio($('#txt_topmin_art'));
        error += verifica_vacio($('#txt_topmax_art'));
        error += verifica_vacio_2($('#id_txt_unimed_art'), $('#txt_unimed_art'));
        error += verifica_vacio($('#sl_estado'));

        if ($('input[name=rdo_escli_art]:checked').val() == 1) {
            error += verifica_vacio($('#sl_medins_art'));
        }

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else {
            var data = $('#frm_reg_articulos').serialize();
            $.ajax({
                type: 'POST',
                url: 'editar_articulos.php',
                dataType: 'json',
                data: data + "&oper=add"
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_articulos').DataTable().ajax.reload(null, false);
                    $('#tb_articulos_lotes').DataTable().ajax.reload(null, false);
                    $('#id_articulo').val(r.id);

                    $('#btn_imprimir').prop('disabled', false);

                    mje("Proceso realizado correctamente");
                } else {
                    mjeError(r.mensaje);
                }
            }).always(function () {
                ocultarOverlay();
            }).fail(function () {
                alert('Ocurrió un error');
            });
        }
    });

    //Borrarr un registro Articulo
    $('#tb_articulos').on('click', '.btn_eliminar', function () {
        let id = $(this).attr('value');
        Swal.fire({
            title: "¿Está seguro de eliminar el registro?",
            text: "No podrá revertir esta acción",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si, eliminar",
            cancelButtonText: "Cancelar",
        }).then((result) => {
            if (result.isConfirmed) {
                mostrarOverlay();
                $.ajax({
                    type: 'POST',
                    url: 'editar_articulos.php',
                    dataType: 'json',
                    data: { id: id, oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_articulos').DataTable().ajax.reload(null, false);
                        mje("Proceso realizado correctamente");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                }).fail(function () {
                    alert('Ocurrió un error');
                });
            }
        });
    });

    /* ---------------------------------------------------
    CUMS
    -----------------------------------------------------*/

    //Editar un registro CUM
    $('#divForms').on('click', '#tb_articulos_cums .btn_editar', function () {
        let id = $(this).attr('value');
        $.post("frm_reg_articulos_cums.php", { id: id }, function (he) {
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
        });
    });

    // Autocompletar laboratorio
    $('#divFormsReg').on("input", "#txt_lab_cum", function () {
        $(this).autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: "../common/cargar_laboratorio_ls.php",
                    dataType: "json",
                    type: 'POST',
                    data: { term: request.term }
                }).done(function (data) {
                    response(data);
                });
            },
            minLength: 2,
            select: function (event, ui) {
                $('#id_txt_lab_cum').val(ui.item.id);
            }
        });
    });

    // Autocompletar Presentacion Comercial
    $('#divFormsReg').on("input", "#txt_precom_cum", function () {
        $(this).autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: "../common/cargar_prescomercial_ls.php",
                    dataType: "json",
                    type: 'POST',
                    data: { term: request.term }
                }).done(function (data) {
                    response(data);
                });
            },
            minLength: 2,
            select: function (event, ui) {
                $('#id_txt_precom_cum').val(ui.item.id);
            }
        });
    });

    //Guardar registro CUM
    $('#divFormsReg').on("click", "#btn_guardar_cum", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio($('#txt_cod_cum'));
        error += verifica_vacio_2($('#id_txt_lab_cum'), $('#txt_lab_cum'));
        error += verifica_vacio_2($('#id_txt_precom_cum'), $('#txt_precom_cum'));
        error += verifica_vacio($('#sl_estado_cum'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else {
            var data = $('#frm_reg_articulos_cums').serialize();
            $.ajax({
                type: 'POST',
                url: 'editar_articulos_cums.php',
                dataType: 'json',
                data: data + "&id_articulo=" + $('#id_articulo').val() + "&oper=add"
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_articulos_cums').DataTable().ajax.reload(null, false);
                    $('#id_cum').val(r.id);
                    $('#divModalReg').modal('hide');
                    mje("Proceso realizado correctamente");
                } else {
                    mjeError(r.mensaje);
                }
            }).always(function () {
                ocultarOverlay();
            }).fail(function () {
                alert('Ocurrió un error');
            });
        }
    });

    //Borrarr un registro CUM de Articulo
    $('#divForms').on('click', '#tb_articulos_cums .btn_eliminar', function () {
        let id = $(this).attr('value');
        Swal.fire({
            title: "¿Está seguro de eliminar el registro?",
            text: "No podrá revertir esta acción",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si, eliminar",
            cancelButtonText: "Cancelar",
        }).then((result) => {
            if (result.isConfirmed) {
                mostrarOverlay();
                $.ajax({
                    type: 'POST',
                    url: 'editar_articulos_cums.php',
                    dataType: 'json',
                    data: { id: id, id_articulo: $('#id_articulo').val(), oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_articulos_cums').DataTable().ajax.reload(null, false);
                        mje("Proceso realizado correctamente");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                }).fail(function () {
                    alert('Ocurrió un error');
                });
            }
        });
    });

    /* ---------------------------------------------------
    LOTES
    -----------------------------------------------------*/
    $('#divForms').on("click", ".filtro_lotes", function () {
        $('#tb_articulos_lotes').DataTable().ajax.reload(null, false);
    });

    //Editar un registro LOTE
    $('#divForms').on('click', '#tb_articulos_lotes .btn_editar', function () {
        let id = $(this).attr('value');
        $.post("frm_reg_articulos_lotes.php", { id: id, id_articulo: $('#id_articulo').val() }, function (he) {
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
        });
    });

    // Autocompletar Presentacion de Lote
    $('#divFormsReg').on("input", "#txt_pre_lote", function () {
        $(this).autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: "../common/cargar_prescomercial_ls.php",
                    dataType: "json",
                    type: 'POST',
                    data: { term: request.term }
                }).done(function (data) {
                    response(data);
                });
            },
            minLength: 2,
            select: function (event, ui) {
                $('#id_txt_pre_lote').val(ui.item.id);
                $('#txt_can_lote').val(ui.item.cantidad);
            }
        });
    });

    //Guardar registro LOTE
    $('#divFormsReg').on("click", "#btn_guardar_lote", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio_2($('#id_txt_nom_bod'), $('#txt_nom_bod'));
        error += verifica_vacio($('#txt_num_lot'));
        error += verifica_vacio($('#txt_fec_ven'));
        error += verifica_vacio($('#sl_estado_lot'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else {

            if (!verifica_valmin($('#txt_can_lote'), 1, "El valor de la Cantidad en la Unidad debe ser mayor a 1")) {

                var data = $('#frm_reg_articulos_lotes').serialize();
                $.ajax({
                    url: 'editar_articulos_lotes.php',
                    type: 'POST',
                    dataType: 'json',
                    data: data + "&id_articulo=" + $('#id_articulo').val() + "&oper=add"
                }).done(function (r) {
                    if (r.mensaje == 'ok') {
                        $('#tb_articulos_lotes').DataTable().ajax.reload(null, false);
                        $('#id_lote').val(r.id);
                        $('#divModalReg').modal('hide');
                        mje("Proceso realizado correctamente");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                }).fail(function () {
                    alert('Ocurrió un error');
                });
            }
        }
    });

    //Borrarr un registro LOTE
    $('#divForms').on('click', '#tb_articulos_lotes .btn_eliminar', function () {
        let id = $(this).attr('value');
        Swal.fire({
            title: "¿Está seguro de eliminar el registro?",
            text: "No podrá revertir esta acción",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si, eliminar",
            cancelButtonText: "Cancelar",
        }).then((result) => {
            if (result.isConfirmed) {
                mostrarOverlay();
                $.ajax({
                    type: 'POST',
                    url: 'editar_articulos_lotes.php',
                    dataType: 'json',
                    data: { id: id, id_articulo: $('#id_articulo').val(), oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_articulos_lotes').DataTable().ajax.reload(null, false);
                        mje("Proceso realizado correctamente");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                }).fail(function () {
                    alert('Ocurrió un error');
                });
            }
        });
    });

    //Imprimir listado de registros
    $('#btn_imprime_filtro').on('click', function () {
        $('#tb_articulos').DataTable().ajax.reload(null, false);
        $.post("imp_articulos.php", {
            codigo: $('#txt_codigo_filtro').val(),
            nombre: $('#txt_nombre_filtro').val(),
            subgrupo: $('#sl_subgrupo_filtro').val(),
            clinico: $('#sl_clinico_filtro').val(),
            estado: $('#sl_estado_filtro').val()
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    //Imprimit un Articulo
    $('#divForms').on("click", "#btn_imprimir", function () {
        $.post("imp_articulo.php", {
            id: $('#id_articulo').val()
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

})(jQuery);
