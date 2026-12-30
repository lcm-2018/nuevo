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

$id_med = isset($_POST['id_med']) ? $_POST['id_med'] : -1;
$id = isset($_POST['id']) ? $_POST['id'] : -1;

$sql = "SELECT acf_hojavida_componentes.*,far_medicamentos.nom_medicamento AS nom_articulo
        FROM acf_hojavida_componentes 
        INNER JOIN far_medicamentos ON (far_medicamentos.id_med = acf_hojavida_componentes.id_articulo)
        WHERE acf_hojavida_componentes.id_componente=" . $id . " LIMIT 1";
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

    $articulo = datos_articulo($cmd, $id_med);
    $obj['id_articulo'] = $articulo['id_med'];
    $obj['nom_articulo'] = $articulo['nom_articulo'];
}
?>

<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h7 class="text-white mb-0">REGISTRAR COMPONENTE</h7>
        </div>
        <div class="p-3">
            <form id="frm_reg_componente_gen">
                <input type="hidden" id="id_componente" name="id_componente" value="<?php echo $id ?>">

                <div class="row mb-2">
                    <div class="col-md-12">
                        <label for="txt_nom_art" class="small">Articulo Componente</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_nom_art" value="<?php echo $obj['nom_articulo'] ?>" readonly="readonly">
                        <input type="hidden" id="id_txt_nom_art" name="id_txt_nom_art" value="<?php echo $obj['id_articulo'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="txt_num_serial" class="small">No. Serial</label>
                        <input type="text" class="form-control form-control-sm bg-input" id="txt_num_serial" name="txt_num_serial" value="<?php echo $obj['num_serial'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="sl_marca" class="small">Marca</label>
                        <select class="form-select form-select-sm bg-input" id="sl_marca" name="sl_marca">
                            <?php marcas($cmd, '', $obj['id_marca']) ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="txt_modelo" class="small">Modelo</label>
                        <input type="text" class="form-control form-control-sm bg-input" id="txt_modelo" name="txt_modelo" value="<?php echo $obj['modelo'] ?>">
                    </div>
                    <div class="col-md-12">
                        <label for="txt_observaciones" class="small">Observaciones</label>
                        <textarea class="form-control form-control-sm bg-input" id="txt_observaciones" name="txt_observaciones" rows="4"><?php echo $obj['observaciones'] ?></textarea>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="text-center pt-3">
        <button type="button" class="btn btn-primary btn-sm" id="btn_guardar_componente_gen">Guardar</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</a>
    </div>
</div>