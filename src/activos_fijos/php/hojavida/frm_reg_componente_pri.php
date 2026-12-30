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

$id_activo_fijo = isset($_POST['id_activo_fijo']) ? $_POST['id_activo_fijo'] : -1;
$id = isset($_POST['id']) ? $_POST['id'] : -1;

$sql = "SELECT far_medicamentos.nom_medicamento AS nom_articulo,
            acf_hojavida.id_activo_fijo,acf_hojavida.des_activo,
            acf_hojavida.placa,acf_hojavida.num_serial,
            acf_marca.descripcion nom_marca,acf_hojavida.modelo,
            acf_hojavida_comp_acf.observaciones
        FROM acf_hojavida_comp_acf 
        INNER JOIN acf_hojavida ON (acf_hojavida.id_activo_fijo = acf_hojavida_comp_acf.id_actfij_comp)        
        INNER JOIN far_medicamentos ON (far_medicamentos.id_med = acf_hojavida.id_articulo)
        INNER JOIN acf_marca ON (acf_marca.id = acf_hojavida.id_marca)
        WHERE acf_hojavida_comp_acf.id_componente=" . $id . " LIMIT 1";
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
    $act_fijo = datos_activo_fijo($cmd, $id_activo_fijo);
    $obj['nom_articulo'] = $act_fijo['nom_articulo'];
    $obj['id_activo_fijo'] = $act_fijo['id_activo_fijo'];        
    $obj['des_activo'] = $act_fijo['des_activo']; 
    $obj['placa'] = $act_fijo['placa'];
    $obj['num_serial'] = $act_fijo['num_serial'];
    $obj['nom_marca'] = $act_fijo['nom_marca'];
    $obj['modelo'] = $act_fijo['modelo'];
}
?>

<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h7 class="text-white mb-0">REGISTRAR COMPONENTE</h7>
        </div>
        <div class="p-3">
            <form id="frm_reg_componente_pri">
                <input type="hidden" id="id_componente" name="id_componente" value="<?php echo $id ?>">

                <div class="row mb-2">
                    <div class="col-md-12">
                        <label for="txt_nom_art" class="small">Articulo Componente</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_nom_art" value="<?php echo $obj['nom_articulo'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-12">
                        <label for="txt_des_actfij" class="small">Activo Fijo</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_des_actfij" value="<?php echo $obj['des_activo'] ?>" readonly="readonly">
                        <input type="hidden" id="id_txt_actfij" name="id_txt_actfij" value="<?php echo $obj['id_activo_fijo'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_placa" class="small">Placa</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_placa" name="txt_placa" value="<?php echo $obj['placa'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_num_serial" class="small">No. Serial</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_num_serial" name="txt_num_serial" value="<?php echo $obj['num_serial'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_marca" class="small">Marca</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_marca" name="txt_marca" value="<?php echo $obj['nom_marca'] ?>" readonly="readonly">
                    </div>                    
                    <div class="col-md-3">
                        <label for="txt_modelo" class="small">Modelo</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_modelo" name="txt_modelo" value="<?php echo $obj['modelo'] ?>" readonly="readonly">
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
        <button type="button" class="btn btn-primary btn-sm" id="btn_guardar_componente_pri">Guardar</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</a>
    </div>
</div>