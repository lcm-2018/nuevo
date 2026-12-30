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

$id = isset($_POST['id']) ? $_POST['id'] : -1;
$sql = "SELECT * FROM acf_mantenimiento_detalle_nota WHERE id_det_nota=" . $id . " LIMIT 1";
$rs = $cmd->query($sql);
$obj = $rs ? $rs->fetch() : null;

if (empty($obj)) {
    $obj = [];
    $n = $rs ? $rs->columnCount() : 0;
    for ($i = 0; $i < $n; $i++) :
        $col = $rs->getColumnMeta($i);
        $name = $col['name'] ?? null;
        if ($name) {
            $obj[$name] = NULL;
        }
    endfor;

    $fecha = fecha_hora_servidor();
    $obj['fec_nota'] = $fecha['fecha'];
    $obj['hor_nota'] = $fecha['hora'];
}
?>

<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h7 class="text-white mb-0">NOTA DE MANTENIMIENTO</h7>
        </div>
        <div class="p-3">
            <form id="frm_reg_documento">
                <input type="hidden" id="id_nota" name="id_nota" value="<?php echo $id ?>">
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label for="txt_fec_not" class="small">Fecha Nota</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_fec_not" name="txt_fec_not" class="small" value="<?php echo $obj['fec_nota'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_hor_not" class="small">Hora Nota</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_hor_not" name="txt_hor_not" class="small" value="<?php echo $obj['hor_nota'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-12">
                        <label for="txt_observacio_not" class="small">Observación</label>
                        <textarea class="form-control form-control-sm bg-input" id="txt_observacio_not" name="txt_observacio_not" rows="4"><?php echo $obj['observacion'] ?></textarea>
                    </div>
                    <div class="col-md-12">
                        <label class="small text-start">Archivo Documento</label>
                        <div class="input-group mb-3">
                            <input type="label" class="form-control form-control-sm bg-input" id="archivo" name="archivo" value="<?php echo $obj['archivo'] ?>" readonly="readonly">
                            <button type="button" id="btn_ver_documento" class="btn btn-outline-primary btn-sm shadow-gb" title="Ver"> <span class="fas fa-eye"></span></button>
                            <button type="button" id="btn_borrar_documento" class="btn btn-outline-primary btn-sm shadow-gb" title="Borrar"> <span class="fas fa-trash-alt"></span></button>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="input-group mb-3">
                            <div class="custom-file">
                                <input class="form-control form-control-sm" type="file" id="uploadDocAcf" accept="application/pdf,.pdf"/>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="text-center pt-3">
        <button type="button" class="btn btn-primary btn-sm" id="btn_guardar_nota">Guardar</button>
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