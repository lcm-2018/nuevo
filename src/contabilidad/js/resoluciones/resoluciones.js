(function ($) {
    $(document).on('show.bs.modal', '.modal', function () {
        var zIndex = 1040 + (10 * $('.modal:visible').length);
        $(this).css('z-index', zIndex);
        setTimeout(function () {
            $('.modal-backdrop').not('.modal-stack').css('z-index', zIndex - 1).addClass('modal-stack');
        }, 0);
    });

    $(document).ready(function () {
        // Tabla de Registros
        $('#tb_resoluciones').DataTable({
            dom: setdom,
            buttons: $('#peReg').val() == 1 ? [{
                text: '<span class="fa-solid fa-plus "></span>',
                className: 'btn btn-success btn-sm shadow',
                action: function (e, dt, node, config) {
                    mostrarOverlay();
                    $.post("frm_reg_resoluciones.php", function (he) {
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
                url: 'listar_resoluciones.php',
                type: 'POST',
                dataType: 'json',
                data: function (data) {
                    data.nombre = $('#txt_nombre_filtro').val();
                }
            },
            columns: [
                { 'data': 'id_resol' },
                { 'data': 'no_resol' },
                { 'data': 'prefijo' },
                { 'data': 'consecutivo' },
                { 'data': 'fin_concecutivo' },
                { 'data': 'fec_inicia' },
                { 'data': 'fec_termina' },
                { 'data': 'tipo' },
                { 'data': 'entorno' },
                { 'data': 'estado' },
                { 'data': 'botones' }
            ],
            columnDefs: [
                { className: 'text-center', targets: [0, 2, 7, 8, 9, 10] },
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
        $('#tb_resoluciones').wrap('<div class="overflow"/>');
    });

    // Buscar registros
    $('#btn_buscar_filtro').on("click", function () {
        $('#tb_resoluciones').DataTable().ajax.reload(null, false);
    });

    $('.filtro').keypress(function (e) {
        if (e.keyCode == 13) {
            $('#tb_resoluciones').DataTable().ajax.reload(null, false);
        }
    });

    // Editar un registro
    $('#tb_resoluciones').on('click', '.btn_editar', function () {
        let id = $(this).attr('value');
        mostrarOverlay();
        $.post("frm_reg_resoluciones.php", { id: id }, function (he) {
            $('#divTamModalForms').removeClass('modal-xl');
            $('#divTamModalForms').removeClass('modal-sm');
            $('#divTamModalForms').addClass('modal-lg');
            $('#divModalForms').modal('show');
            $("#divForms").html(he);
            ocultarOverlay();
        });
    });

    // Guardar registro
    $('#divForms').on("click", "#btn_guardar", function () {
        $('.is-invalid').removeClass('is-invalid');
        var error = verifica_vacio($('#txt_no_resol'));
        error += verifica_vacio($('#txt_prefijo'));
        error += verifica_vacio($('#txt_consecutivo'));
        error += verifica_vacio($('#txt_fin_consecutivo'));
        error += verifica_vacio($('#txt_fec_inicia'));
        error += verifica_vacio($('#txt_fec_termina'));
        error += verifica_vacio($('#sl_tipo'));
        error += verifica_vacio($('#sl_entorno'));

        if (error >= 1) {
            mjeError('Los datos resaltados son obligatorios');
            return;
        }

        if (Number($('#txt_fin_consecutivo').val()) < Number($('#txt_consecutivo').val())) {
            $('#txt_fin_consecutivo').addClass('is-invalid').focus();
            mjeError('El Fin Consecutivo no puede ser menor al Consecutivo');
            return;
        }

        if ($('#txt_fec_termina').val() < $('#txt_fec_inicia').val()) {
            $('#txt_fec_termina').addClass('is-invalid').focus();
            mjeError('La Fecha Termina no puede ser menor a la Fecha Inicia');
            return;
        }

        var data = $('#frm_reg_resoluciones').serialize();
        mostrarOverlay();
        $.ajax({
            type: 'POST',
            url: 'editar_resoluciones.php',
            dataType: 'json',
            data: data + "&oper=add"
        }).done(function (r) {
            if (r.mensaje == 'ok') {
                $('#tb_resoluciones').DataTable().ajax.reload(null, false);
                $('#id_resol').val(r.id);
                $('#divModalForms').modal('hide');
                mje("Proceso realizado con éxito");
            } else {
                mjeError(r.mensaje);
            }
        }).fail(function () {
            mjeError('Ocurrió un error');
        }).always(function () {
            ocultarOverlay();
        });
    });

    // Borrar un registro
    $('#tb_resoluciones').on('click', '.btn_eliminar', function () {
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
                fetch("editar_resoluciones.php", {
                    method: "POST",
                    body: formData,
                })
                    .then((response) => response.json())
                    .then((response) => {
                        if (response.mensaje == "ok") {
                            $('#tb_resoluciones').DataTable().ajax.reload(null, false);
                            mje("Registro eliminado exitosamente");
                        } else {
                            mjeError(response.mensaje);
                        }
                    })
                    .catch((error) => {
                        console.log("Error:", error);
                    }).finally(() => {
                        ocultarOverlay();
                    });
            }
        });
    });

})(jQuery);
