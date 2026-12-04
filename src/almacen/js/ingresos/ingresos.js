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
                        // Inicializar estado de los controles
                        inicializarControlesIngreso();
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
                    data.num_fac = $('#txt_numfac_filtro').val();
                    data.fec_ini = $('#txt_fecini_filtro').val();
                    data.fec_fin = $('#txt_fecfin_filtro').val();
                    data.id_tercero = $('#sl_tercero_filtro').val();
                    data.id_tiping = $('#sl_tiping_filtro').val();
                    data.estado = $('#sl_estado_filtro').val();
                    data.modulo = $('#sl_modulo_origen').val();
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
                { 'data': 'nom_tipo_ingreso' },
                { 'data': 'num_ingreso_tipo' },
                { 'data': 'nom_tercero' },
                { 'data': 'nom_sede' },
                { 'data': 'nom_bodega' },
                { 'data': 'val_total' },
                { 'data': 'estado' },
                { 'data': 'nom_estado' },
                { 'data': 'num_pedido' },
                { 'data': 'botones' }
            ],
            columnDefs: [
                { class: 'text-wrap', targets: [6, 7, 8, 9, 10] },
                { type: "numeric-comma", targets: 11 },
                { visible: false, targets: 13 },
                { orderable: false, targets: 16 }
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

    //Buscar registros de Ingresos
    $('#btn_buscar_filtro').on("click", function () {
        $('.is-invalid').removeClass('is-invalid');
        $('#tb_ingresos').DataTable().ajax.reload(null, false);
    });

    $('.filtro').keypress(function (e) {
        if (e.keyCode == 13) {
            $('#tb_ingresos').DataTable().ajax.reload(null, false);
        }
    });

    // Función para inicializar el estado de los controles
    function inicializarControlesIngreso() {
        const esCompra = $('#sl_tip_ing').find('option:selected').attr('data-es_comp') == 1;
        const tipoComprobante = $('#sl_tip_comprobante').val() ? $('#sl_tip_comprobante').val() : 0;
        const esOrdenCompra = $('#sl_tip_ing').find('option:selected').attr('data-ordcom') == 1;
        
        if (esCompra) {
            $('#sl_tip_comprobante option:not([value="0"])').prop('disabled', false);
        } else {
            $('#sl_tip_comprobante option:not([value="0"])').prop('disabled', true);
        }

        $('#divCufe').hide();
        $('#divRemision').hide();
        $('#divAddRemision').hide();

        if (tipoComprobante == 1) {
            $('#divRemision').show();
            $('#divAddRemision').show();
        }else if(tipoComprobante == 2){
            $('#divCufe').show();
            $('#divRemision').show();
            $('#divAddRemision').show();
        }else if(tipoComprobante == 3){
            $('#divCufe').show();
        }

        if (esOrdenCompra) {
            $('#divPedido').show();
        } else {
            $('#divPedido').hide();
        }
    }

    // Activar campos en base al tipo de ingreso
    $('#divForms').on("change", "#sl_tip_ing", function () {
        const esCompra = $('#sl_tip_ing').find('option:selected').attr('data-es_comp') == 1;
        const esOrdenCompra = $('#sl_tip_ing').find('option:selected').attr('data-ordcom') == 1;

        if (esCompra) {
            $('#sl_tip_comprobante option:not([value="0"])').prop('disabled', false);
        } else {
            $('#sl_tip_comprobante option:not([value="0"])').prop('disabled', true);
        }

        $('#sl_tip_comprobante').val(0);
        $('#divCufe').hide();
        $('#divRemision').hide();
        $('#divAddRemision').hide();

        if (esOrdenCompra) {
            $('#divPedido').show();
        } else {
            $('#divPedido').hide();
        }
        if ($('#divPedido').is(':visible') && $('#txt_id_pedido').val() == "") {
            let id_sede = $('#id_txt_sede').val(),
                id_bodega = $('#id_txt_nom_bod').val();

            $.post("buscar_pedidos_frm.php", { id_sede: id_sede, id_bodega: id_bodega }, function (he) {
                $('#divTamModalBus').removeClass('modal-sm modal-xl modal-xxl');
                $('#divTamModalBus').addClass('modal-lg');
                $('#divModalBus').modal('show');
                $("#divFormsBus").html(he);
            });
        }
    });

    // Activar campos en base al tipo de ingreso
    $('#divForms').on("change", "#sl_tip_comprobante", function () {
        const tipoComprobante = $('#sl_tip_comprobante').val() ? $('#sl_tip_comprobante').val() : 0;        
        $('#divCufe').hide();
        $('#divRemision').hide();
        $('#divAddRemision').hide();

        if (tipoComprobante == 1) {
            $('#divRemision').show();
            $('#divAddRemision').show();
        }else if(tipoComprobante == 2){
            $('#divCufe').show();
            $('#divRemision').show();
            $('#divAddRemision').show();
        }else if(tipoComprobante == 3){
            $('#divCufe').show();
        }
    });

    /* ---------------------------------------------------
    INGRESO EN BASE A UN PEDIDO
    -----------------------------------------------------*/
    $('#divForms').on("dblclick", "#txt_des_pedido", function () {
        if ($('#divPedido').is(':visible')) {
            let id_sede = $('#id_txt_sede').val(),
                id_bodega = $('#id_txt_nom_bod').val();

            $.post("buscar_pedidos_frm.php", { id_sede: id_sede, id_bodega: id_bodega }, function (he) {         
                $('#divTamModalBus').removeClass('modal-sm modal-xl modal-xxl');
                $('#divTamModalBus').addClass('modal-lg');
                $('#divModalBus').modal('show');
                $("#divFormsBus").html(he);
            });
        }
    });

    $('#divModalBus').on('dblclick', '#tb_pedidos_ing tr', function () {
        let data = $('#tb_pedidos_ing').DataTable().row(this).data();
        $('#txt_id_pedido').val(data.id_pedido);
        $('#txt_des_pedido').val(data.num_pedido + ' - ' + data.detalle + '(' + data.fec_pedido + ')');
        $('#divModalBus').modal('hide');
    });

    $('#divForms').on("click", "#btn_cancelar_pedido", function () {
        let table = $('#tb_ingresos_detalles').DataTable();
        let filas = table.rows().count();
        if (filas == 0) {
            $('#txt_id_pedido').val('');
            $('#txt_des_pedido').val('');
        }
    });

    $('#divModalBus').on('click', '#tb_pedidos_ing .btn_imprimir', function () {
        let id = $(this).attr('value');
        $.post("imp_pedido.php", { id: id }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm modal-lg modal-xxl');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    //Imprimit el Pedido
    $('#divForms').on("click", "#btn_imprime_pedido", function () {
        let id = $('#txt_id_pedido').val();
        if (id) {
            $.post("imp_pedido.php", { id: id }, function (he) {
                $('#divTamModalImp').removeClass('modal-sm modal-lg modal-xxl');
                $('#divTamModalImp').addClass('modal-xl');
                $('#divModalImp').modal('show');
                $("#divImp").html(he);
            });
        }
    });

    /* ---------------------------------------------------
    ENCABEZADO DE UN INGRESO
    -----------------------------------------------------*/

    $('#divForms').on("change", "#sl_tip_ing", function () {
        $('#id_tip_ing').val($('#sl_tip_ing').val());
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
                $('#sl_tip_transaccion').load('../common/cargar_terceros_rol.php', { rol_tercero: ui.item.rol_tercero, titulo: ''}, function () { });
                $('#sl_num_remision').load('../common/cargar_terceros_remint.php', { id_tercero: ui.item.id, titulo: ''}, function () { });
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
            inicializarControlesIngreso();
        });
    });

    function valor_aproximado() {
        var valtot = $('#txt_val_tot').val() ? $('#txt_val_tot').val() : 0,
            valpes = $('#txt_val_aprpeso').val() ? $('#txt_val_aprpeso').val() : 0;
        var valapr = parseFloat(valtot) + parseFloat(valpes);
        $('#txt_val_tot_apr').val(
            new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 2 }).format(valapr)
        );
    }

    $('#divForms').on('input', '#txt_val_aprpeso', function () {
        valor_aproximado();
    });

    //Guardar registro Orden Ingreso
    $('#divForms').on("click", "#btn_guardar", function () {
        $('.is-invalid').removeClass('is-invalid');        
        const esCompra = $('#sl_tip_ing').find('option:selected').attr('data-es_comp') == 1;
        const esExterno = $('#sl_tip_ing').find('option:selected').attr('data-intext') == 2;
        const esOrdenCompra = $('#sl_tip_ing').find('option:selected').attr('data-ordcom') == 1;
        const tipoCompro = $('#sl_tip_comprobante').val();

        var error = verifica_vacio_2($('#id_txt_nom_bod'), $('#txt_nom_bod'));
        error += verifica_vacio($('#txt_num_fac'));
        error += verifica_vacio($('#txt_fec_fac'));
        error += verifica_vacio($('#sl_tip_ing'));
      
        if (esCompra) {            
            error += verifica_valmin($('#sl_tip_comprobante'),1);
        }
        if (esExterno) {
            error += verifica_valmin_2($('#id_txt_tercero'), $('#txt_tercero'), 1);
            error += verifica_vacio($('#sl_tip_transaccion'));
        }
        if (esOrdenCompra) {            
            error += verifica_vacio($('#txt_des_pedido'));
        }

        valCufe = 1;
        if(tipoCompro == 1){
            error += verifica_vacio($('#sl_num_remision'));
        } else if(tipoCompro == 2){
            error += verifica_vacio($('#txt_cufe'));
            error += verifica_vacio($('#sl_num_remision'));    
        } else if(tipoCompro == 3){
            error += verifica_vacio($('#txt_cufe'));
            valCufe = $('#txt_cufe').val().trim().length == 96 ? 1 : 0;
        }

        error += verifica_vacio($('#txt_det_ing'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else if (valCufe == 0){
            mjeError('El CUFE debe tener 96 caracteres');
        } else {
            var data = $('#frm_reg_orden_ingreso').serialize() + '&' + $('#frm_reg_orden_ingreso_total').serialize();
            $.ajax({
                type: 'POST',
                url: 'editar_ingresos.php',
                dataType: 'json',
                data: data + "&oper=add"
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_ingresos').DataTable().ajax.reload(null, false);
                    $('#id_ingreso').val(r.id);
                    $('#txt_ide').val(r.id);

                    $('#btn_cerrar').prop('disabled', false);
                    $('#btn_imprimir').prop('disabled', false);
                    $('#btn_imp_tin').prop('disabled', false);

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
                    url: 'editar_ingresos.php',
                    dataType: 'json',
                    data: { id: id, oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_ingresos').DataTable().ajax.reload(null, false);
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

    //Cerrar un registro Orden Ingreso
    $('#divForms').on("click", "#btn_cerrar", function () {
        Swal.fire({
            title: "¿Cerrar el Ingreso?",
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
                    url: 'editar_ingresos.php',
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

    //Anular un registro Orden Ingreso
    $('#divForms').on("click", "#btn_anular", function () {
        Swal.fire({
            title: "¿Anular el Ingreso?",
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
                    url: 'editar_ingresos.php',
                    dataType: 'json',
                    data: { id: $('#id_ingreso').val(), oper: 'annul' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_ingresos').DataTable().ajax.reload(null, false);

                        $('#txt_est_ing').val('ANULADO');

                        $('#btn_guardar').prop('disabled', true);
                        $('#btn_cerrar').prop('disabled', true);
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
    $('#divModalBus').on('dblclick', '#tb_lotes_articulos tr', function () {
        let id_bodega = $('#id_txt_nom_bod').val();
        let data = $('#tb_lotes_articulos').DataTable().row(this).data();
        $.post("frm_reg_ingresos_detalles.php", {
            id_articulo: data.id_med, articulo: data.nom_medicamento, id_lote: data.id_lote, id_bodega: id_bodega
        }, function (he) {
            $('#divTamModalReg').removeClass('modal-sm modal-xl modal-xxl');
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
            $('#sl_lote_art').trigger('change');
        });
    });

    $('#divModalBus').on('dblclick', '#tb_articulos_pedido tr', function () {
        let id_bodega = $('#id_txt_nom_bod').val();
        let data = $('#tb_articulos_pedido').DataTable().row(this).data();
        $.post("frm_reg_ingresos_detalles.php", {
            id_articulo: data.id_med, articulo: data.nom_medicamento, cantidad: data.cantidad_pen, id_bodega: id_bodega
        }, function (he) {
            $('#divTamModalReg').removeClass('modal-sm modal-xl modal-xxl');
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
            if ($('#sl_lote_art option').length == 2 && $('#id_detalle').val() == -1) {
                $('#sl_lote_art').prop('selectedIndex', $('#sl_lote_art option').length - 1);
                $('#sl_lote_art').trigger('change');
            }
        });
    });

    $('#divModalReg').on("change", "#sl_lote_art", function () {
        let lote = $(this).find('option:selected');
        $('#txt_nom_art').val(lote.attr('data-nom_articulo'));
        if ($('#id_detalle').val() == -1) {
            $('#txt_pre_lot').val(lote.attr('data-nom_presentacion'));
            $('#id_txt_pre_lot').val(lote.attr('data-id_presentacion'));
            $('#txt_can_lot').val(lote.attr('data-cantidad_umpl'));
            if ($('#sl_tip_ing').find('option:selected').attr('data-es_comp') != 1) {
               $('#txt_val_uni').val(lote.attr('data-val_promedio'));
            }
        }
    });

    $('#divForms').on('click', '#tb_ingresos_detalles .btn_editar', function () {
        let id_bodega = $('#id_txt_nom_bod').val();
        let id = $(this).attr('value');
        $.post("frm_reg_ingresos_detalles.php", { id: id, id_bodega: id_bodega }, function (he) {
            $('#divTamModalReg').removeClass('modal-sm modal-xl modal-xxl');
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
        });
    });

    // Autocompletar Presentacion de Lote
    $('#divFormsReg').on("input", "#txt_pre_lot", function () {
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
                $('#id_txt_pre_lot').val(ui.item.id);
                $('#txt_can_lot').val(ui.item.cantidad);
            }
        });
    });

    $('#divModalReg').on('input', '#txt_can_ing, #txt_val_uni, #sl_por_iva', function () {
        var valor = $('#txt_val_uni').val() ? $('#txt_val_uni').val() : 0,
            iva = $('#sl_por_iva').val() ? $('#sl_por_iva').val() : 0;
        $('#txt_val_cos').val(parseFloat(valor) + parseFloat(valor) * parseFloat(iva) / 100);
    });

    //Guardar registro Detalle
    $('#divFormsReg').on("click", "#btn_guardar_detalle", function () {
        $('.is-invalid').removeClass('is-invalid');
        let error = verifica_vacio($('#sl_lote_art'));
        error -= verifica_vacio($('#txt_can_ing'));
        error += verifica_vacio($('#txt_val_uni'));
        error += verifica_vacio($('#txt_val_cos'));

        let can_ing = $('#txt_can_ing').val() ? parseInt($('#txt_can_ing').val()) : 0,
        tam_mue = $('#txt_tam_muestra').val() ? parseInt($('#txt_tam_muestra').val()) : 0,
        def_men = $('#txt_def_menores').val() ? parseInt($('#txt_def_menores').val()) : 0,
        def_may = $('#txt_def_mayores').val() ? parseInt($('#txt_def_mayores').val()) : 0,
        def_cri = $('#txt_def_criticos').val() ? parseInt($('#txt_def_criticos').val()) : 0;

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else if (parseFloat($('#txt_can_ing').val()) <= 0) {
            mjeError('La cantidad debe ser mayor a 0');
        } else if (tam_mue > can_ing) {
            mjeError('El tamaño de la muestra no puede ser mayor a la cantidad ingresada');
            $('#txt_tam_muestra').addClass('is-invalid');    
        } else if (def_men > tam_mue) {
            mjeError('La cantidad de defectos menores no puede ser mayor al tamaño de la muestra');    
            $('#txt_def_menores').addClass('is-invalid');    
        } else if (def_may > tam_mue) {
            mjeError('La cantidad de defectos mayores no puede ser mayor al tamaño de la muestra');    
            $('#txt_def_mayores').addClass('is-invalid');
        } else if (def_cri > tam_mue) {
            mjeError('La cantidad de defectos críticos no puede ser mayor al tamaño de la muestra');   
            $('#txt_def_criticos').addClass('is-invalid');    
        } else {    
            var data = $('#frm_reg_ingresos_detalles').serialize();
            $.ajax({
                type: 'POST',
                url: 'editar_ingresos_detalles.php',
                dataType: 'json',
                data: data + "&id_ingreso=" + $('#id_ingreso').val() +
                    "&id_tipo_ing=" + $('#id_tip_ing').val() +
                    "&id_pedido=" + $('#txt_id_pedido').val() + '&oper=add'
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#id_detalle').val(r.id);
                    $('#txt_val_tot').val(r.val_total);

                    $('#tb_ingresos_detalles').DataTable().ajax.reload(null, false);
                    $('#tb_ingresos').DataTable().ajax.reload(null, false);

                    valor_aproximado();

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
                    url: 'editar_ingresos_detalles.php',
                    dataType: 'json',
                    data: { id: id, id_ingreso: $('#id_ingreso').val(), oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_ingresos_detalles').DataTable().ajax.reload(null, false);
                        $('#tb_ingresos').DataTable().ajax.reload(null, false);

                        $('#txt_val_tot').val(r.val_total);
                        valor_aproximado();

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
    CREAR UN NUEVO LOTE
    -----------------------------------------------------*/
    $('#divFormsReg').on("click", "#btn_nuevo_lote", function () {
        $.post("../articulos/frm_reg_articulos_lotes.php", { id_articulo: $('#id_txt_nom_art').val() }, function (he) {
            $('#divTamModalAux').removeClass('modal-sm modal-xl modal-xxl');
            $('#divTamModalAux').addClass('modal-lg');
            $('#divModalAux').modal('show');
            $("#divFormsAux").html(he);
        });
    })

    // Autocompletar Presentacion de Lote
    $('#divFormsAux').on("input", "#txt_pre_lote", function () {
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
    $('#divFormsAux').on("click", "#btn_guardar_lote", function () {
        $('.is-invalid').removeClass('is-invalid');

        var error = verifica_vacio_2($('#id_txt_nom_bod'), $('#txt_nom_bod'));
        error += verifica_vacio($('#txt_num_lot'));
        error += verifica_vacio($('#txt_fec_ven'));
        error += verifica_vacio($('#sl_estado_lot'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorioss');
        } else {
            var data = $('#frm_reg_articulos_lotes').serialize();
            $.ajax({
                url: '../articulos/editar_articulos_lotes.php',
                type: 'POST',
                dataType: 'json',
                data: data + "&id_articulo=" + $('#id_txt_nom_art').val() + "&oper=add"
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#sl_lote_art').load('../common/cargar_lotes_articulo.php', {
                        id_articulo: $('#id_txt_nom_art').val(),
                        id_bodega: $('#id_txt_nom_bod').val()
                    }, function () { });

                    $('#divModalAux').modal('hide');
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

    /* ---------------------------------------------------
    IMPRIMIR REGISTROS
    -----------------------------------------------------*/
    //Imprimir los registros filtrados
    $('#btn_imprime_filtro').on('click', function () {
        $('#tb_ingresos').DataTable().ajax.reload(null, false);
        $('.is-invalid').removeClass('is-invalid');
        var verifica = verifica_vacio($('#txt_fecini_filtro'));
        verifica += verifica_vacio($('#txt_fecfin_filtro'));
        if (verifica >= 1) {
            mjeError('Debe especificar un rango de fechas');
        } else {
            let id_reporte = $('#sl_tipo_reporte').val();
            let reporte = "imp_ingresos.php";

            switch (id_reporte) {
                case '1':
                    reporte = "imp_ingresos_attsg.php";
                    break;
            }
            $.post(reporte, {
                id_ing: $('#txt_iding_filtro').val(),
                num_ing: $('#txt_numing_filtro').val(),
                num_fac: $('#txt_numfac_filtro').val(),
                fec_ini: $('#txt_fecini_filtro').val(),
                fec_fin: $('#txt_fecfin_filtro').val(),
                id_tercero: $('#sl_tercero_filtro').val(),
                id_tiping: $('#sl_tiping_filtro').val(),
                estado: $('#sl_estado_filtro').val(),
                modulo: $('#sl_modulo_origen').val(),
                id_reporte: id_reporte
            }, function (he) {
                $('#divTamModalImp').removeClass('modal-sm');
                $('#divTamModalImp').removeClass('modal-lg');
                $('#divTamModalImp').addClass('modal-xl');
                $('#divModalImp').modal('show');
                $("#divImp").html(he);
            });
        }
    });

    //Imprimir un registro de Orden de Ingreso desde el formulario donde se crea
    $('#divForms').on("click", "#btn_imprimir", function () {
        $.post("imp_ingreso.php", {
            id: $('#id_ingreso').val()
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm modal-lg modal-xxl');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    //Imprimir un registro de Orden de Ingreso Formato 2 desde el formulario donde se crea
    $('#divForms').on("click", "#btn_imp_tin", function () {
        $.post("imp_ingreso_tin.php", {
            id: $('#id_ingreso').val()
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm modal-lg modal-xxl');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    //Imprimir recepcion técnica desde el formulario donde se crea
    $('#divForms').on("click", "#btn_rec_tec", function () {
        $.post("imp_recepcion_tec.php", {
            id: $('#id_ingreso').val()
        }, function (he) {
             $('#divTamModalImp').removeClass('modal-sm modal-lg modal-xxl');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    //Imprimir una Orden de Ingreso desde el formulario principal
    $('#tb_ingresos').on('click', '.btn_imprimir', function () {
        let id = $(this).attr('value');
        $.post("imp_ingreso.php", {
            id: id
        }, function (he) {
             $('#divTamModalImp').removeClass('modal-sm modal-lg modal-xxl');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

    /* ---------------------------------------------------
    DUPLICAR UN INGRESO
    -----------------------------------------------------*/
    $('#tb_ingresos').on('click', 'tr', function () {
        let tabla = $('#tb_ingresos').DataTable();
        let data = tabla.row(this).data(); 
        if (!data) return;
        $('#txt_ingdup').val(data.id_ingreso);
    });

    $('#tb_ingresos').on('draw.dt', function () {
        $('#txt_ingdup').val('');
    });

    $('#btn_duplicar_ingreso').on('click', function () {          
        let id = $('#txt_ingdup').val();
        if (!id) {
            mjeError('Debe seleccionar una Orden de Ingreso para duplicar');
            return;
        }
        Swal.fire({
            title: "¿Está seguro de duplicar la Orden de Ingreso " + id + " ?",
            text: "No podrá revertir esta acción",
            icon: "question",
            input: "select",
            inputOptions: {},
            inputPlaceholder: "Cargando tipos de ingreso...",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si, duplicar",
            cancelButtonText: "Cancelar",
            didOpen: () => {
                const $sel = $(Swal.getInput());
                $.post('../common/cargar_tipos_ingreso.php', { term: '' }, null, 'json').done(function (lista) {
                    $sel.empty().append('<option value="">--Seleccione el nuevo tipo de ingreso--</option>');
                    lista.forEach(function (t) {
                        if (t.id !== '') $sel.append($('<option>').val(t.id).text(t.label));
                    });
                }).fail(function () {
                    $sel.empty().append('<option value="">Error al cargar tipos</option>');
                });
            },
            inputValidator: (value) => {
                if (!value) return 'Debe seleccionar el tipo de ingreso';
            }
        }).then((result) => {
            if (result.isConfirmed) {
                let id_tipo = result.value;                
                mostrarOverlay();
                $.ajax({
                    type: 'POST',
                    url: 'editar_ingresos.php',
                    dataType: 'json',
                    data: { id: id, id_tipo_ingreso: id_tipo, oper: 'dupl' }
                }).done(function (r) {
                    if (r.mensaje == 'ok') {                        
                        $('#tb_ingresos').DataTable().ajax.reload(null, false);
                        mje("Proceso realizado correctamente","Nueva Orden de Ingreso creada: " + r.id,0);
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
    REMISIONES INTERNAS DE ORDENES DE INGRESO
    -----------------------------------------------------*/
    $('#divForms').on("click", "#btn_add_remision", function () {
        let id_tercero = $('#id_txt_tercero').val();
        $.post("frm_remisiones.php", { id_tercero: id_tercero }, function (he) {
             $('#divTamModalReg').removeClass('modal-sm modal-xl modal-xxl');
            $('#divTamModalReg').addClass('modal-lg');
            $('#divModalReg').modal('show');
            $("#divFormsReg").html(he);
        });
    });

    // Filtro de remisiones internas por estado
    $('#divFormsReg').on('change', '#sl_estado_rem', function() {
        $('#tb_ingresos_rem').DataTable().ajax.reload();
    });

    $('#divFormsReg').on('click', '#tb_ingresos_rem .btn_editar', function () {
        let id = $(this).attr('value');
        let id_tercero = $('#id_txt_tercero').val();
        $.post("frm_reg_remisiones.php", { id: id }, function (he) {
            $('#divTamModalAux').removeClass('modal-lg modal-xl modal-xxl');
            $('#divTamModalAux').addClass('modal-sm');
            $('#divModalAux').modal('show');
            $("#divFormsAux").html(he);
        });
    });

    //Guardar registro Remision
    $('#divFormsAux').on("click", "#btn_guardar_remision", function () {
        $('.is-invalid').removeClass('is-invalid');
        
        var error = verifica_vacio($('#txt_num_remision'));
        error += verifica_vacio($('#txt_desc_remision'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorioss');
        } else {
            var data = $('#frm_reg_remisiones').serialize();
            $.ajax({
                url: 'editar_remisiones.php',
                type: 'POST',
                dataType: 'json',
                data: data + "&id_tercero=" + $('#id_tercero_rem').val() + "&oper=add"
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_ingresos_rem').DataTable().ajax.reload(null, false); 
                    $('#divModalAux').modal('hide');

                    var selectedIndex = $('#sl_num_remision')[0].selectedIndex;
                    $('#sl_num_remision').load('../common/cargar_terceros_remint.php', { id_tercero: $('#id_tercero_rem').val(), titulo: ''}, function () {
                        $('#sl_num_remision')[0].selectedIndex = selectedIndex;
                    });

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

    //Borrarr un registro Remision
    $('#divFormsReg').on('click', '#tb_ingresos_rem .btn_eliminar', function () {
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
                    url: 'editar_remisiones.php',
                    dataType: 'json',
                    data: { id: id, id_tercero: $('#id_tercero_rem').val(), oper: 'del' }
                }).done(function (r) {

                    if (r.mensaje == 'ok') {
                        $('#tb_ingresos_rem').DataTable().ajax.reload(null, false);
                        
                        var selectedIndex = $('#sl_num_remision')[0].selectedIndex;
                        $('#sl_num_remision').load('../common/cargar_terceros_remint.php', { id_tercero: $('#id_tercero_rem').val(), titulo: ''}, function () {
                            $('#sl_num_remision')[0].selectedIndex = selectedIndex;
                        });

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

})(jQuery);
