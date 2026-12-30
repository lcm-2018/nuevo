<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';
include '../common/cargar_combos.php';
include '../common/funciones_generales.php';

$cmd = \Config\Clases\Conexion::getConexion();

$id = isset($_POST['id_hv']) ? $_POST['id_hv'] : -1;
$sql = "SELECT HV.imagen,HV.placa,HV.num_serial,FM.nom_medicamento nom_articulo,
            HV.des_activo,SED.nom_sede,ARE.nom_area
        FROM acf_hojavida AS HV
        INNER JOIN far_medicamentos AS FM ON (FM.id_med = HV.id_articulo)
        LEFT JOIN tb_sedes AS SED ON (SED.id_sede=HV.id_sede)
        LEFT JOIN far_centrocosto_area AS ARE ON (ARE.id_area=HV.id_area)
        WHERE HV.id_activo_fijo=" . $id . " LIMIT 1";
$rs = $cmd->query($sql);
$obj = $rs ? $rs->fetch() : null;

?>

<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="text-white mb-0">ADJUNTAR IMAGEN DE ACTIVO FIJO</h5>
        </div>
        <div class="p-3">
            <form id="frm_reg_hojavida" enctype="multipart/formdata">
                <input type="hidden" id="id_hv" name="id_hv" value="<?php echo $id ?>">
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label class="small">Placa</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="placa_comp" value="<?php echo $obj['placa'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-6">
                        <label class="small">Articulo</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="nom_art_comp" value="<?php echo $obj['nom_articulo'] ?> " readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label class="small">No. Serial</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="serial_comp" value="<?php echo $obj['num_serial'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-6">
                        <label class="small">Nombre del Activo Fijo</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="act_fij_comp" value="<?php echo $obj['des_activo'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label class="small">Sede</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="sede_comp" value="<?php echo $obj['nom_sede'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label class="small">Área</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="area_comp" value="<?php echo $obj['nom_area'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-12">
                        <label class="small text-start">Archivo Imagen</label>
                        <div class="input-group mb-3">
                            <input type="label" class="form-control form-control-sm bg-input" id="imagen" name="imagen" value="<?php echo $obj['imagen'] ?>" readonly="readonly">
                            <button type="button" id="btn_ver_imagen" class="btn btn-outline-primary btn-sm shadow-gb" title="Ver"> <span class="fas fa-eye"></span></button>
                            <button type="button" id="btn_borrar_imagen" class="btn btn-outline-primary btn-sm shadow-gb" title="Borrar"> <span class="fas fa-trash-alt"></span></button>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="input-group mb-3">
                            <div class="custom-file">
                                <input class="form-control form-control-sm" type="file" id="uploadImageAcf" accept="image/jpeg,image/png,.jpg,.jpeg,.png"/>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="text-center pt-3">
        <button type="button" class="btn btn-primary btn-sm" id="btn_guardar_imagen">Guardar</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</a>
    </div>
</div>

<script>
    // Add the following code if you want the name of the file appear on select
    $(".custom-file-input").on("change", function() {
        var fileName = $(this).val().split("\\").pop();
        $(this).siblings(".custom-file-label").addClass("selected").html(fileName);
    });
</script>