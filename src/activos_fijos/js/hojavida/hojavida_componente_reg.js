(function ($) {
    $(document).ready(function () {

        $('#tb_componentes_pri').DataTable({
            dom: setdom,
            buttons: $('#peReg').val() == 1 ? [{
                text: '<span class="fa-solid fa-plus "></span>',
                className: 'btn btn-success btn-sm shadow',
                action: function (e, dt, node, config) {
                    $.post("../common/buscar_activo_fijo_frm.php", { id_area: $('#id_area_comp').val(), proceso: 'comp' },function (he) {
                        $('#divTamModalBus').removeClass('modal-sm modal-lg modal-xxl');
                        $('#divTamModalBus').addClass('modal-xl');
                        $('#divModalBus').modal('show');
                        $("#divFormsBus").html(he);
                    });
                }
            }] : [],
            language: dataTable_es,
            processing: true,
            serverSide: true,
            ajax: {
                url: 'listar_componentes_pri.php',
                type: 'POST',
                dataType: 'json',
                data: function (data) {
                    data.id_hv = $('#id_hv').val();
                }
            },
            columns: [
                { 'data': 'id' }, //Index=0
                { 'data': 'nom_articulo' },
                { 'data': 'des_activo' },
                { 'data': 'placa' },
                { 'data': 'num_serial' },
                { 'data': 'nom_marca' },
                { 'data': 'modelo' },                
                { 'data': 'observaciones' },
                { 'data': 'botones' }
            ],
            columnDefs: [
                { orderable: false, targets: 8 }
            ],
            order: [
                [0, "asc"]
            ],
            lengthMenu: [
                [10, 25, 50, -1],
                [10, 25, 50, 'TODO'],
            ],
        });
        $('#tb_componentes_pri').wrap('<div class="overflow"/>');   

        $('#tb_componentes_gen').DataTable({
            dom: setdom,
            buttons: $('#peReg').val() == 1 ? [{
                text: '<span class="fa-solid fa-plus "></span>',
                className: 'btn btn-success btn-sm shadow',
                action: function (e, dt, node, config) {
                    $.post("../common/buscar_articulos_act_frm.php", { proceso: 'comp' },function (he) {
                        $('#divTamModalBus').removeClass('modal-sm modal-xl modal-xxl');
                        $('#divTamModalBus').addClass('modal-lg');
                        $('#divModalBus').modal('show');
                        $("#divFormsBus").html(he);
                    });
                }
            }] : [],
            language: dataTable_es,
            processing: true,
            serverSide: true,
            ajax: {
                url: 'listar_componentes_gen.php',
                type: 'POST',
                dataType: 'json',
                data: function (data) {
                    data.id_hv = $('#id_hv').val();
                }
            },
            columns: [
                { 'data': 'id' }, //Index=0
                { 'data': 'nom_articulo' },
                { 'data': 'num_serial' },
                { 'data': 'nom_marca' },
                { 'data': 'modelo' },                
                { 'data': 'observaciones'},
                { 'data': 'botones' }
            ],
            columnDefs: [
                { orderable: false, targets: 6 }
            ],
            order: [
                [0, "asc"]
            ],
            lengthMenu: [
                [10, 25, 50, -1],
                [10, 25, 50, 'TODO'],
            ],
        });
        $('#tb_componentes_gen').wrap('<div class="overflow"/>');
        
    });
})(jQuery);