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
        $('#tb_pedidos').DataTable({
            dom: setdom,
            buttons: $('#peReg').val() == 1 ? [{
                text: '<span class="fa-solid fa-plus "></span>',
                className: 'btn btn-success btn-sm shadow',
                action: function (e, dt, node, config) {
                    $.post("frm_reg_pedidos.php", function (he) {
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
                url: 'listar_pedidos.php',
                type: 'POST',
                dataType: 'json',
                data: function (data) {
                    data.id_sedsol = $('#sl_sedsol_filtro').val();
                    data.id_bodsol = $('#sl_bodsol_filtro').val();
                    data.id_pedido = $('#txt_id_pedido_filtro').val();
                    data.num_pedido = $('#txt_num_pedido_filtro').val();
                    data.fec_ini = $('#txt_fecini_filtro').val();
                    data.fec_fin = $('#txt_fecfin_filtro').val();
                    data.id_sedpro = $('#sl_sedpro_filtro').val();
                    data.id_bodpro = $('#sl_bodpro_filtro').val();
                    data.estado = $('#sl_estado_filtro').val();
                    data.modulo = $('#sl_modulo_origen').val();
                }
            },
            columns: [
                { 'data': 'id_pedido' }, //Index=0
                { 'data': 'num_pedido' },
                { 'data': 'fec_pedido' },
                { 'data': 'hor_pedido' },
                { 'data': 'detalle' },
                { 'data': 'nom_sede_solicita' },
                { 'data': 'nom_bodega_solicita' },
                { 'data': 'nom_sede_provee' },
                { 'data': 'nom_bodega_provee' },
                { 'data': 'val_total' },
                { 'data': 'estado' },
                { 'data': 'nom_estado' },
                { 'data': 'traslados' },
                { 'data': 'botones' }
            ],
            columnDefs: [
                { class: 'text-wrap', targets: [4, 5, 6, 7, 8] },
                { type: "numeric-comma", targets: 9 },
                { visible: false, targets: 10 },
                { orderable: false, targets: 13 }
            ],
            rowCallback: function (row, data) {
                if (data.estado == 1) {
                    $($(row).find("td")[0]).css("background-color", "yellow");
                } else if (data.estado == 2) {
                    $($(row).find("td")[0]).css("background-color", "PaleTurquoise");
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

        $('#tb_pedidos').wrap('<div class="overflow"/>');
    });

    //Filtrar las Bodegas acorde a la Sede y Usuario de sistema
    $('#sl_sedsol_filtro').on("change", function () {
        $('#sl_bodsol_filtro').load('../common/cargar_bodegas_usuario.php', { id_sede: $(this).val(), titulo: '--Bodega Solititante--' }, function () { });
    });
    $('#sl_sedsol_filtro').trigger('change');

    $('#sl_sedpro_filtro').on("change", function () {
        $('#sl_bodpro_filtro').load('../common/cargar_bodegas_usuario.php', { id_sede: $(this).val(), titulo: '--Bodega Proveedor--', todas: true }, function () { });
    });
    $('#sl_sedpro_filtro').trigger('change');

    $('#divForms').on("change", "#sl_sede_solicitante", function () {
        $('#sl_bodega_solicitante').load('../common/cargar_bodegas_usuario.php', { id_sede: $(this).val() }, function () { });
    });
    $('#divForms').on("change", "#sl_sede_proveedor", function () {
        $('#sl_bodega_proveedor').load('../common/cargar_bodegas_usuario.php', { id_sede: $(this).val(), todas: true }, function () { });
    });

    //Buscar registros de Pedido
    $('#btn_buscar_filtro').on("click", function () {
        $('.is-invalid').removeClass('is-invalid');
        $('#tb_pedidos').DataTable().ajax.reload(null, false);
    });

    $('.filtro').keypress(function (e) {
        if (e.keyCode == 13) {
            $('#tb_pedidos').DataTable().ajax.reload(null, false);
        }
    });

    //Editar un registro Pedido
    $('#tb_pedidos').on('click', '.btn_editar', function () {
        let id = $(this).attr('value');
        $.post("frm_reg_pedidos.php", { id: id }, function (he) {
            $('#divTamModalForms').removeClass('modal-sm modal-lg modal-xl');
            $('#divTamModalForms').addClass('modal-xxl');
            $('#divModalForms').modal('show');
            $("#divForms").html(he);
        });
    });

    //Guardar registro Pedido
    $('#divForms').on("click", "#btn_guardar", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio($('#sl_sede_solicitante'));
        error += verifica_vacio($('#sl_bodega_solicitante'));
        error += verifica_vacio($('#sl_sede_proveedor'));
        error += verifica_vacio($('#sl_bodega_proveedor'));
        error += verifica_vacio($('#txt_det_pedido'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else {
            if ($('#sl_bodega_solicitante').val() == $('#sl_bodega_proveedor').val()) {
                mjeError('La Bodega que Solicita y la Bodega Proveedora deben ser diferentes');
            } else {
                var data = $('#frm_reg_pedidos').serialize();
                $.ajax({
                    type: 'POST',
                    url: 'editar_pedidos.php',
                    dataType: 'json',
                    data: data + "&oper=add"
                }).done(function (r) {
                    if (r.mensaje == 'ok') {
                        $('#tb_pedidos').DataTable().ajax.reload(null, false);
                        $('#id_pedido').val(r.id);
                        $('#txt_ide').val(r.id);

                        $('#btn_confirmar').prop('disabled', false);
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
        }
    });

    //Borrar un registro Pedido
    $('#tb_pedidos').on('click', '.btn_eliminar', function () {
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
                    url: 'editar_pedidos.php',
                    dataType: 'json',
                    data: { id: id, oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_pedidos').DataTable().ajax.reload(null, false);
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

    //confirmar un registro Pedido
    $('#divForms').on("click", "#btn_confirmar", function () {
        let id = $(this).attr('value');
        Swal.fire({
            title: "¿Confirmar el Pedido?",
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
                    url: 'editar_pedidos.php',
                    dataType: 'json',
                    data: { id: $('#id_pedido').val(), oper: 'conf' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_pedidos').DataTable().ajax.reload(null, false);

                        $('#txt_num_pedido').val(r.num_pedido);
                        $('#txt_est_pedido').val('CONFIRMADO');

                        $('#btn_guardar').prop('disabled', true);
                        $('#btn_confirmar').prop('disabled', true);
                        $('#btn_finalizar').prop('disabled', false);
                        $('#btn_anular').prop('disabled', false);

                        mje("Proceso realizado correctamente");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                });
            }
        });
    });

    //finalizar un registro Pedido
    $('#divForms').on("click", "#btn_finalizar", function () {
        let id = $(this).attr('value');
        Swal.fire({
            title: "¿Finalizar el Pedido?",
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
                    url: 'editar_pedidos.php',
                    dataType: 'json',
                    data: { id: $('#id_pedido').val(), oper: 'close' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_pedidos').DataTable().ajax.reload(null, false);

                        $('#txt_est_pedido').val('FINALIZADO');

                        $('#btn_guardar').prop('disabled', true);
                        $('#btn_confirmar').prop('disabled', true);
                        $('#btn_finalizar').prop('disabled', true);
                        $('#btn_anular').prop('disabled', true);

                        mje("Proceso realizado correctamente");
                    } else {
                        mjeError(r.mensaje);
                    }
                }).always(function () {
                    ocultarOverlay();
                });
            }
        });
    });

    //Anular un registro Pedido
    $('#divForms').on("click", "#btn_anular", function () {
        let id = $(this).attr('value');
        Swal.fire({
            title: "¿Anular el Pedido?",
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
                    url: 'editar_pedidos.php',
                    dataType: 'json',
                    data: { id: $('#id_pedido').val(), oper: 'annul' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_pedidos').DataTable().ajax.reload(null, false);

                        $('#txt_est_pedido').val('ANULADO');

                        $('#btn_guardar').prop('disabled', true);
                        $('#btn_confirmar').prop('disabled', true);
                        $('#btn_finalizar').prop('disabled', true);
                        $('#btn_anular').prop('disabled', true);

                        mje("Proceso realizado correctamente");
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
    $('#divModalBus').on('dblclick', '#tb_articulos_bodega tr', function () {
        let id_med = $(this).find('td:eq(0)').text();
        let id_bodega = $('#sl_bodega_solicitante').val();
        $.post("frm_reg_pedidos_detalles.php", { id_med: id_med, id_bodega: id_bodega }, function (he) {
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);

        });
    });

    $('#divForms').on('click', '#tb_pedidos_detalles .btn_editar', function () {
        let id = $(this).attr('value');
        let id_bodega = $('#sl_bodega_solicitante').val();
        $.post("frm_reg_pedidos_detalles.php", { id: id, id_bodega: id_bodega }, function (he) {
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
        });
    });

    //Guardar registro Detalle
    $('#divFormsReg').on("click", "#btn_guardar_detalle", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio($('#txt_can_ped'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else if (!verifica_valmin($('#txt_can_ped'), 1, "La cantidad debe ser mayor igual a 1")) {
            var data = $('#frm_reg_pedidos_detalles').serialize();
            $.ajax({
                type: 'POST',
                url: 'editar_pedidos_detalles.php',
                dataType: 'json',
                data: data + "&id_pedido=" + $('#id_pedido').val() + "&id_bodega=" + $('#sl_bodega_proveedor').val() + '&oper=add'
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_pedidos_detalles').DataTable().ajax.reload(null, false);
                    $('#tb_pedidos').DataTable().ajax.reload(null, false);

                    $('#id_detalle').val(r.id);
                    $('#txt_val_tot').val(r.val_total);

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

    //Borrarr un registro Detalle
    $('#divForms').on('click', '#tb_pedidos_detalles .btn_eliminar', function () {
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
                    url: 'editar_pedidos_detalles.php',
                    dataType: 'json',
                    data: { id: id, id_pedido: $('#id_pedido').val(), oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_pedidos_detalles').DataTable().ajax.reload(null, false);
                        $('#tb_pedidos').DataTable().ajax.reload(null, false);

                        $('#txt_val_tot').val(r.val_total);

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
    IMPRESIONES
    -----------------------------------------------------*/
    //Imprimir listado de registros
    $('#btn_imprime_filtro').on('click', function () {
        $('#tb_pedidos').DataTable().ajax.reload(null, false);
        $('.is-invalid').removeClass('is-invalid');
        var verifica = verifica_vacio($('#txt_fecini_filtro'));
        verifica += verifica_vacio($('#txt_fecfin_filtro'));
        if (verifica >= 1) {
            mjeError('Debe especificar un rango de fechas');
        } else {
            $.post("imp_pedidos.php", {
                id_sedsol: $('#sl_sedsol_filtro').val(),
                id_bodsol: $('#sl_bodsol_filtro').val(),
                id_pedido: $('#txt_id_pedido_filtro').val(),
                num_pedido: $('#txt_num_pedido_filtro').val(),
                fec_ini: $('#txt_fecini_filtro').val(),
                fec_fin: $('#txt_fecfin_filtro').val(),
                id_sedpro: $('#sl_sedpro_filtro').val(),
                id_bodpro: $('#sl_bodpro_filtro').val(),
                estado: $('#sl_estado_filtro').val(),
                modulo: $('#sl_modulo_origen').val()
            }, function (he) {
                $('#divTamModalImp').removeClass('modal-sm');
                $('#divTamModalImp').removeClass('modal-lg');
                $('#divTamModalImp').addClass('modal-xl');
                $('#divModalImp').modal('show');
                $("#divImp").html(he);
            });
        }
    });

    //Imprimit un Pedido desde el formaulario de edición
    $('#divForms').on("click", "#btn_imprimir", function () {
        $.post("imp_pedido.php", {
            id: $('#id_pedido').val()
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    //Imprimit un Pedido desde el formulario principal
    $('#tb_pedidos').on('click', '.btn_imprimir', function () {
        let id = $(this).attr('value');
        $.post("imp_pedido.php", {
            id: id
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    //Imprimir un Pedido con datos de Solicitud
    $('#divForms').on("click", "#btn_imprimir_dp", function () {
        mostrarOverlay();
        $.post("imp_pedido_dp.php", {
            id: $('#id_pedido').val()
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
            ocultarOverlay();   
        });
    });

    /* ---------------------------------------------------
    DUPLICAR PEDIDO
    -----------------------------------------------------*/
    $('#tb_pedidos').on('click', 'tr', function () {
        let tabla = $('#tb_pedidos').DataTable();
        let data = tabla.row(this).data(); 
        if (!data) return;
        $('#txt_peddup').val(data.id_pedido);
    });

    $('#tb_pedidos').on('draw.dt', function () {
        $('#txt_peddup').val('');
    });

    $('#btn_duplicar_pedido').on('click', function () {    
        let id = $('#txt_peddup').val();
        if (!id) {
            mjeError('Debe seleccionar un Pedido para duplicar');
            return;
        }
        Swal.fire({
            title: "¿Está seguro de duplicar el Pedido " + id + " ?",
            text: "No podrá revertir esta acción",
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si, duplicar",
            cancelButtonText: "Cancelar",
        }).then((result) => {
            if (result.isConfirmed) {
                mostrarOverlay();
                $.ajax({
                    type: 'POST',
                    url: 'editar_pedidos.php',
                    dataType: 'json',
                    data: { id: id, oper: 'dupl' }
                }).done(function (r) {
                    if (r.mensaje == 'ok') {                        
                        $('#tb_pedidos').DataTable().ajax.reload(null, false);
                        mje("Proceso realizado correctamente","Nuevo Pedido creado: " + r.id,0);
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
    
})(jQuery);
