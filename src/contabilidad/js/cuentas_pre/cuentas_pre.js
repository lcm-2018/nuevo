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
        $('#tb_cuentas').DataTable({
            dom: setdom,
            buttons: $('#peReg').val() == 1 ? [{
                text: '<span class="fa-solid fa-plus "></span>',
                className: 'btn btn-success btn-sm shadow',
                action: function (e, dt, node, config) {
                    mostrarOverlay();
                    $.post("frm_reg_cuentas_pre.php", function (he) {
                        $('#divTamModalForms').removeClass('modal-xl');
                        $('#divTamModalForms').removeClass('modal-sm');
                        $('#divTamModalForms').addClass('modal-lg');
                        $('#divModalForms').modal('show');
                        $("#divForms").html(he);
                        ocultarOverlay();
                    });
                }
            }] : [],
            language: dataTable_es,
            processing: true,
            serverSide: true,
            searching: false,
            ajax: {
                url: 'listar_cuentas_pre.php',
                type: 'POST',
                dataType: 'json',
                data: function (data) {
                    data.nombre = $('#txt_nombre_filtro').val();
                }
            },
            columns: [
                { 'data': 'id_homo' }, //Index=0
                { 'data': 'nom_regimen' },
                { 'data': 'nom_cobertura' },
                { 'data': 'nom_modalidad' },
                { 'data': 'fecha_vigencia' },
                { 'data': 'cta_presupuesto' },
                { 'data': 'cta_presupuesto_ant' },
                { 'data': 'vigente' },
                { 'data': 'estado' },
                { 'data': 'botones' }
            ],
            columnDefs: [
                { class: 'text-wrap', targets: [2, 3] },
                { visible: false, targets: 7 },
                { orderable: false, targets: 9 }
            ],
            rowCallback: function (row, data, index) {
                if (data.vigente == 'X') {
                    $($(row).find("td")[0]).css("background-color", "#ffc107");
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
        $('#tb_cuentas').wrap('<div class="overflow"/>');
    });

    //Buascar registros
    $('#btn_buscar_filtro').on("click", function () {
        $('#tb_cuentas').DataTable().ajax.reload(null, false);
    });

    $('.filtro').keypress(function (e) {
        if (e.keyCode == 13) {
            $('#tb_cuentas').DataTable().ajax.reload(null, false);
        }
    });

    //Editar un registro    
    $('#tb_cuentas').on('click', '.btn_editar', function () {
        let id = $(this).attr('value');
        mostrarOverlay();
        $.post("frm_reg_cuentas_pre.php", { id: id }, function (he) {
            $('#divTamModalForms').addClass('modal-lg');
            $('#divModalForms').modal('show');
            $("#divForms").html(he);
            ocultarOverlay();
        });
    });

    $('#divForms').on("input", "#sl_regimen", function () {
        $('#sl_cobertura').find('option').prop('disabled', true).hide();
        $('#sl_modalidad').find('option').prop('disabled', true).hide();
        let id = $(this).val();
        let cobertura = $('#sl_cobertura').find('option:selected').val();
        let modalidad = $('#sl_modalidad').find('option:selected').val();
        if (id == 1) {
            $('#sl_cobertura').find('option[value=""],option[value="16"]').prop('disabled', false).show();
            if (!(cobertura == "16")) {
                $('#sl_cobertura').val('')
            }
            $('#sl_modalidad').find('option').prop('disabled', false).show();
        } else if (id == 2) {
            $('#sl_cobertura').find('option[value=""],option[value="17"]').prop('disabled', false).show();
            if (!(cobertura == "17")) {
                $('#sl_cobertura').val('')
            }
            $('#sl_modalidad').find('option').prop('disabled', false).show();                    
        } else if (id == 3) {
            $('#sl_cobertura').find('option[value=""],option[value="8"],option[value="9"]').prop('disabled', false).show();
            if (!(cobertura == "8" || cobertura == "9")) {
                $('#sl_cobertura').val('')
            }
            $('#sl_modalidad').find('option[value=""],option[value="4"]').prop('disabled', false).show();
            if (!(modalidad == "4")) {
                $('#sl_modalidad').val('')
            }
        } else if (id == 4) {
            $('#sl_cobertura').find('option[value=""],option[value="15"]').prop('disabled', false).show();
            if (!(cobertura == "15")) {
                $('#sl_cobertura').val('')
            }
            $('#sl_modalidad').find('option[value=""],option[value="4"]').prop('disabled', false).show();
            if (!(modalidad == "4")) {
                $('#sl_modalidad').val('')
            }
        } else if (id == 5) {
            $('#sl_cobertura').find('option').not('[value=""],[value="1"],[value="8"],[value="15"]').prop('disabled', false).show();
            if (cobertura == "1" || cobertura == "8" || cobertura == "15") {
                $('#sl_cobertura').val('')
            }
            $('#sl_modalidad').find('option').prop('disabled', false).show();
        }
        if ($('#sl_cobertura').find('option:selected').val() == "8") {
            $('#sl_cobertura').val('')
        }
    });

    // Autocompletar cuenta contable presupuesto
    $('#divForms').on("input", ".cuenta_pre", function () {
        $(this).autocomplete({
            source: function (request, response) {
                $.ajax({
                    url: "../common/cargar_cta_presupuesto_ls.php",
                    dataType: "json",
                    type: 'POST',
                    data: { term: request.term }
                }).done(function (data) {
                    response(data);
                });
            },
            minLength: 2,
            select: function (event, ui) {
                var that = $(this);
                if (ui.item.tipo == 1 || ui.item.id == '') {
                    $('#' + that.attr('data-campoid')).val(ui.item.id);
                } else {
                    $('#' + that.attr('data-campoid')).val('-1');
                    mjeError('Debe seleccionar una cuenta tipo detalle');
                }
            },
        });
    });

    //Guardar registro 
    $('#divForms').on("click", "#btn_guardar", function () {
        $('.is-invalid').removeClass('is-invalid');
        var error = verifica_vacio($('#sl_regimen'));
        error += verifica_vacio($('#sl_cobertura'));
        error += verifica_vacio($('#sl_modalidad'));
        error += verifica_vacio_2($('#id_txt_cta_pre'), $('#txt_cta_pre'));
        error += verifica_vacio_2($('#id_txt_cta_pre_ant'), $('#txt_cta_pre_ant'));
        error += verifica_vacio($('#txt_fec_vig'));
        error += verifica_vacio($('#sl_estado'));

        var error1 = verifica_valmin_2($('#id_txt_cta_pre'), $('#txt_cta_pre'), 0)
        error1 += verifica_valmin_2($('#id_txt_cta_pre_ant'), $('#txt_cta_pre_ant'), 0);

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
        } else if (error1 >= 1) {
            mjeError('Todas las cuentas deben ser tipo detalle');
        } else {
            var data = $('#frm_reg_cuentas_pre').serialize();
            mostrarOverlay();
            $.ajax({
                type: 'POST',
                url: 'editar_cuentas_pre.php',
                dataType: 'json',
                data: data + "&oper=add"
            }).done(function (r) {
                if (r.mensaje == 'ok') {
                    $('#tb_cuentas').DataTable().ajax.reload(null, false);
                    $('#id_cuentapre').val(r.id);
                    mje("Proceso realizado con éxito");
                } else {
                    mjeError(r.mensaje);
                }
            }).fail(function () {
                mjeError('Ocurrió un error');
            }).always(function () {
                ocultarOverlay();
            });
        }
    });

    //Borrarr un registro 
    $('#tb_cuentas').on('click', '.btn_eliminar', function () {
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
                const formData = new FormData();
                formData.append("id", id);
                formData.append("oper", "del");
                mostrarOverlay();
                fetch("editar_cuentas_pre.php", {
                    method: "POST",
                    body: formData,
                })
                    .then((response) => response.json())
                    .then((response) => {
                        if (response.mensaje == "ok") {                            
                            $('#tb_cuentas').DataTable().ajax.reload(null, false);
                            mje("Registro eliminado exitosamente");
                        } else {                            
                            mjeError(response.mensaje);
                        }
                    })
                    .catch((error) => {
                        console.log("Error:");
                    }).finally(() => {
                        ocultarOverlay();
                    });
            }
        });
    });

    //Imprimir registros
    $('#btn_imprime_filtro').on('click', function () {
        $('#tb_cuentas').DataTable().ajax.reload(null, false);
        $.post("imp_cuentas_pre.php", {
            nombre: $('#txt_nombre_filtro').val()
        }, function (he) {
            $('#divTamModalImp').removeClass('modal-sm');
            $('#divTamModalImp').removeClass('modal-lg');
            $('#divTamModalImp').addClass('modal-xl');
            $('#divModalImp').modal('show');
            $("#divImp").html(he);
        });
    });

})(jQuery);