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
        $('#tb_ingresos').DataTable({

            dom: setdom,
            buttons: $('#peReg').val() == 1 ? [{
                text: '<span class="fa-solid fa-plus "></span>',
                className: 'btn btn-success btn-sm shadow',
                action: function (e, dt, node, config) {
                    $.post("frm_reg_ingresos.php", function (he) {
                        $('#divTamModalForms').removeClass('modal-sm modal-lg modal-xl');
                        $('#divTamModalForms').addClass('modal-xxl');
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
                url: 'listar_ingresos.php',
                type: 'POST',
                dataType: 'json',
                data: function (data) {
                    data.id_ing = $('#txt_iding_filtro').val();
                    data.num_ing = $('#txt_numing_filtro').val();
                    data.fec_ini = $('#txt_fecini_filtro').val();
                    data.fec_fin = $('#txt_fecfin_filtro').val();
                    data.id_tercero = $('#sl_tercero_filtro').val();
                    data.id_tiping = $('#sl_tiping_filtro').val();
                    data.estado = $('#sl_estado_filtro').val();
                }
            },
            columns: [
                { 'data': 'id_ingreso' }, //Index=0
                { 'data': 'num_ingreso' },
                { 'data': 'fec_ingreso' },
                { 'data': 'hor_ingreso' },
                { 'data': 'num_factura' },
                { 'data': 'fec_factura' },
                { 'data': 'detalle' },
                { 'data': 'nom_tercero' },
                { 'data': 'nom_tipo_ingreso' },
                { 'data': 'num_ingreso_tipo' },
                { 'data': 'nom_sede' },
                { 'data': 'val_total' },
                { 'data': 'estado' },
                { 'data': 'nom_estado' },
                { 'data': 'botones' }
            ],
            columnDefs: [
                { class: 'text-wrap', targets: [6, 7] },
                { type: "numeric-comma", targets: 10 },
                { visible: false, targets: 12 },
                { orderable: false, targets: 14 }
            ],
            rowCallback: function (row, data) {
                if (data.estado == 1) {
                    $($(row).find("td")[0]).css("background-color", "yellow");
                } else if (data.estado == 0) {
                    $($(row).find("td")[0]).css("background-color", "gray");
                }
            },
            order: [
                [0, "desc"]
            ],
            lengthMenu: [
                [10, 25, 50, -1],
                [10, 25, 50, 'TODO'],
            ],
        });


        $('#tb_ingresos').wrap('<div class="overflow"/>');
    });

    //Buascar registros de Ingresos
    $('#btn_buscar_filtro').on("click", function () {
        $('.is-invalid').removeClass('is-invalid');
        $('#tb_ingresos').DataTable().ajax.reload(null, false);
    });

    $('.filtro').keypress(function (e) {
        if (e.keyCode == 13) {
            $('#tb_ingresos').DataTable().ajax.reload(null, false);
        }
    });

    // Autocompletar Terceros
    $('#divForms').on("input", "#txt_tercero", function () {
        $(this).autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: "../common/cargar_terceros_ls.php",
                    dataType: "json",
                    type: 'POST',
                    data: { term: request.term }
                }).done(function (data) {
                    response(data);
                });
            },
            minLength: 2,
            select: function (event, ui) {
                $('#id_txt_tercero').val(ui.item.id);
            }
        });
    });

    //Editar un registro Orden Ingreso
    $('#tb_ingresos').on('click', '.btn_editar', function () {
        let id = $(this).attr('value');
        $.post("frm_reg_ingresos.php", { id: id }, function (he) {
            $('#divTamModalForms').removeClass('modal-sm modal-lg modal-xl');
            $('#divTamModalForms').addClass('modal-xxl');
            $('#divModalForms').modal('show');
            $("#divForms").html(he);
        });
    });

    //Guardar registro Orden Ingreso
    $('#divForms').on("click", "#btn_guardar", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio_2($('#id_txt_sede'), $('#txt_nom_sede'));
        error += verifica_vacio_2($('#id_txt_area'), $('#txt_nom_area'));
        error += verifica_vacio($('#txt_num_fac'));
        error += verifica_vacio($('#txt_fec_fac'));
        error += verifica_vacio($('#sl_tip_ing'));

        if ($('#sl_tip_ing').find('option:selected').attr('data-intext') == 2) {
            error += verifica_valmin_2($('#id_txt_tercero'), $('#txt_tercero'), 1);
        }

        error += verifica_vacio($('#txt_det_ing'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else {
            var data = $('#frm_reg_ingresos').serialize();
            $.ajax({
                type: 'POST',
                url: 'editar_orden_ingreso.php',
                dataType: 'json',
                data: data + "&oper=add"
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_ingresos').DataTable().ajax.reload(null, false);
                    $('#id_ingreso').val(r.id);
                    $('#txt_ide').val(r.id);

                    $('#btn_cerrar').prop('disabled', false);
                    $('#btn_imprimir').prop('disabled', false);

                    mje("Proceso realizado con éxito");
                } else {
                    mjeError(r.mensaje);
                }
            }).always(
                function () { }
            ).fail(function (xhr, textStatus, errorThrown) {
                console.error(xhr.responseText)
                alert('Ocurrió un error');
            });
        }
    });

    //Borrar un registro Orden Ingreso
    $('#tb_ingresos').on('click', '.btn_eliminar', function () {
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
                    url: 'editar_orden_ingreso.php',
                    dataType: 'json',
                    data: { id: id, oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_ingresos').DataTable().ajax.reload(null, false);
                        mje("Proceso realizado con éxito");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                }).fail(function (xhr, textStatus, errorThrown) {
                    console.error(xhr.responseText)
                    alert('Ocurrió un error');
                });
            }
        });
    });

    //Cerrar un registro Orden Ingreso
    $('#divForms').on("click", "#btn_cerrar", function () {
        Swal.fire({
            title: "¿Confirmar Acción?",
            text: "No podrá revertir esta acción",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si",
            cancelButtonText: "No",
        }).then((result) => {
            if (result.isConfirmed) {
                mostrarOverlay();
                $.ajax({
                    type: 'POST',
                    url: 'editar_orden_ingreso.php',
                    dataType: 'json',
                    data: { id: $('#id_ingreso').val(), oper: 'close' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_ingresos').DataTable().ajax.reload(null, false);

                        $('#txt_num_ing').val(r.num_ingreso);
                        $('#txt_num_ing_tipo').val(r.num_ingreso_tipo);
                        $('#txt_est_ing').val('CERRADO');

                        $('#btn_guardar').prop('disabled', true);
                        $('#btn_cerrar').prop('disabled', true);
                        $('#btn_anular').prop('disabled', false);

                        mje("Proceso realizado con éxito");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                });
            }
        });
    });

    //Anular un registro Orden Ingreso
    $('#divForms').on("click", "#btn_anular", function () {
        Swal.fire({
            title: "¿Confirmar Acción?",
            text: "No podrá revertir esta acción",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si",
            cancelButtonText: "No",
        }).then((result) => {
            if (result.isConfirmed) {
                mostrarOverlay();
                $.ajax({
                    type: 'POST',
                    url: 'editar_orden_ingreso.php',
                    dataType: 'json',
                    data: { id: $('#id_ingreso').val(), oper: 'annul' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_ingresos').DataTable().ajax.reload(null, false);

                        $('#txt_est_ing').val('ANULADO');

                        $('#btn_guardar').prop('disabled', true);
                        $('#btn_cerrar').prop('disabled', true);
                        $('#btn_anular').prop('disabled', true);

                        mje("Proceso realizado con éxito");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                });
            }
        });
    });

    /* ---------------------------------------------------
    DETALLES
    -----------------------------------------------------*/
    $('#divModalBus').on('dblclick', '#tb_articulos_activos tr', function () {
        let idart = $(this).find('td:eq(0)').text();
        $.post("frm_reg_ingresos_detalle.php", { idart: idart }, function (he) {
            $('#divTamModalReg').removeClass('modal-sm modal-xl modal-xxl');
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
        });
    });

    $('#divForms').on('click', '#tb_ingresos_detalles .btn_editar', function () {
        let id = $(this).attr('value');
        $.post("frm_reg_ingresos_detalle.php", { id: id }, function (he) {
            $('#divTamModalReg').removeClass('modal-sm modal-xl modal-xxl');
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
        });
    });

    //Guardar registro Detalle
    $('#divFormsReg').on("click", "#btn_guardar_detalle", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio($('#txt_can_ing'));
        error += verifica_vacio($('#txt_val_uni'));
        error += verifica_vacio($('#txt_val_cos'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else if (!verifica_valmin($('#txt_can_ing'), 1, "La cantidad debe ser mayor igual a 1")) {
            var data = $('#frm_reg_ingresos_detalle').serialize();
            $.ajax({
                type: 'POST',
                url: 'editar_orden_ingreso_detalle.php',
                dataType: 'json',
                data: data + "&id_ingreso=" + $('#id_ingreso').val() + '&oper=add'
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_ingresos_detalles').DataTable().ajax.reload(null, false);
                    $('#tb_ingresos').DataTable().ajax.reload(null, false);

                    $('#id_detalle').val(r.id);
                    $('#txt_val_tot').val(r.val_total);

                    $('#divModalReg').modal('hide');
                    mje("Proceso realizado con éxito");
                } else {
                    mjeError(r.mensaje);
                }
            }).always(function () { }).fail(function (xhr, textStatus, errorThrown) {
                console.error(xhr.responseText)
                alert('Error al guardar detalle');
            });
        }
    });

    //Borrarr un registro Detalle
    $('#divForms').on('click', '#tb_ingresos_detalles .btn_eliminar', function () {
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
                    url: 'editar_orden_ingreso_detalle.php',
                    dataType: 'json',
                    data: { id: id, id_ingreso: $('#id_ingreso').val(), oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_ingresos_detalles').DataTable().ajax.reload(null, false);
                        $('#tb_ingresos').DataTable().ajax.reload(null, false);

                        $('#txt_val_tot').val(r.val_total);

                        mje("Proceso realizado con éxito");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                }).fail(function (xhr, textStatus, errorThrown) {
                    console.error(xhr.responseText)
                    alert('Ocurrió un error');
                });
            }
        });
    });

    $('#divModalReg').on('input', '#txt_val_uni, #sl_por_iva', function () {
        var valor = $('#txt_val_uni').val() ? $('#txt_val_uni').val() : 0,
            iva = $('#sl_por_iva').val() ? $('#sl_por_iva').val() : 0;
        $('#txt_val_cos').val(parseFloat(valor) + parseFloat(valor) * parseFloat(iva) / 100);
    });

    /* ---------------------------------------------------
    DETALLES - ACTIVOS FIJOS
    -----------------------------------------------------*/

    //Editar la lista de activos fijos
    $('#divForms').on('click', '#tb_ingresos_detalles .btn_activofijo', function () {
        let id = $(this).attr('value');
        $.post("frm_reg_activofijo.php", { id: id }, function (he) {
            $('#divTamModalBus').removeClass('modal-sm modal-lg modal-xxl');
            $('#divTamModalBus').addClass('modal-xl');
            $('#divModalBus').modal('show');
            $("#divFormsBus").html(he);
        });
    });

    //Editar datos basicos de un activo fijo
    $('#divFormsBus').on('click', '#tb_lista_activos_fijos .btn_editar', function () {
        let id = $(this).attr('value');
        $.post("frm_reg_activofijo_detalle.php", { id: id }, function (he) {
            $('#divTamModalReg').removeClass('modal-sm modal-xl modal-xxl');
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
        });
    });

    //Guardar activo fijo
    $('#divFormsReg').on("click", "#btn_guardar_actfij", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio($('#txt_placa'));
        error += verifica_vacio($('#txt_serial'));
        error += verifica_vacio($('#sl_marca'));
        error += verifica_vacio($('#txt_val_uni'));
        error += verifica_vacio($('#sl_tipoactivo'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else {
            var data = $('#frm_reg_activofijo_detalle').serialize();
            $.ajax({
                type: 'POST',
                url: 'editar_activofijo_detalle.php',
                dataType: 'json',
                data: data + "&id_ingreso=" + $('#id_ingreso').val() + "&id_articulo=" + $('#id_articulo').val() + "&id_ing_detalle=" + $('#id_ing_detalle').val() + "&oper=add"
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_lista_activos_fijos').DataTable().page(0).draw(false);

                    $('#id_act_fijo').val(r.id);
                    $('#divModalReg').modal('hide');
                    mje("Proceso realizado con éxito");
                } else {
                    mjeError(r.mensaje);
                }
            }).always(function () { }).fail(function (xhr, textStatus, errorThrown) {
                console.error(xhr.responseText)
                alert('Error al guardar activo');
            });
        }
    });

    //Elimiar Activo fijo
    $('#divFormsBus').on('click', '#tb_lista_activos_fijos .btn_eliminar', function () {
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
                    url: 'editar_activofijo_detalle.php',
                    dataType: 'json',
                    data: { id: id, id_ingreso: $('#id_ingreso').val(), oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_lista_activos_fijos').DataTable().ajax.reload(null, false);

                        mje("Proceso realizado con éxito");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                }).fail(function (xhr, textStatus, errorThrown) {
                    console.error(xhr.responseText)
                    alert('Ocurrió un error');
                });
            }
        });
    });

    //Imprimir listado de registros
    $('#btn_imprime_filtro').on('click', function () {
        $('#tb_ingresos').DataTable().ajax.reload(null, false);
        $('.is-invalid').removeClass('is-invalid');
        var verifica = verifica_vacio($('#txt_fecini_filtro'));
        verifica += verifica_vacio($('#txt_fecfin_filtro'));
        if (verifica >= 1) {
            mjeError('Debe escribir un rango de fechas');
        } else {
            $.post("imp_ingresos.php", {
                id_ing: $('#txt_iding_filtro').val(),
                num_ing: $('#txt_numing_filtro').val(),
                fec_ini: $('#txt_fecini_filtro').val(),
                fec_fin: $('#txt_fecfin_filtro').val(),
                id_tercero: $('#sl_tercero_filtro').val(),
                id_tiping: $('#sl_tiping_filtro').val(),
                estado: $('#sl_estado_filtro').val()
            }, function (he) {
                $('#divTamModalImp').removeClass('modal-sm');
                $('#divTamModalImp').removeClass('modal-lg');
                $('#divTamModalImp').addClass('modal-xl');
                $('#divModalImp').modal('show');
                $("#divImp").html(he);
            });
        }
    });

    //Imprimit una Orden de Ingreso
    $('#divForms').on("click", "#btn_imprimir", function () {
        $.post("imp_ingreso.php", {
            id: $('#id_ingreso').val()
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    //Imprimit una Orden de Ingreso desde el formulario principal
    $('#tb_ingresos').on('click', '.btn_imprimir', function () {
        let id = $(this).attr('value');
        $.post("imp_ingreso.php", {
            id: id
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

})(jQuery);