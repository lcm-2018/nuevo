<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';
include '../common/cargar_combos.php';

$cmd = \Config\Clases\Conexion::getConexion();

$id = isset($_POST['id']) ? $_POST['id'] : -1;
$sql = "SELECT tb_homologacion_pre.*,
            IF(c_presto.cod_pptal IS NULL,'',CONCAT_WS(' - ',c_presto.cod_pptal,c_presto.nom_rubro)) AS cta_presupuesto,
            IF(c_presto_ant.cod_pptal IS NULL,'',CONCAT_WS(' - ',c_presto_ant.cod_pptal,c_presto_ant.nom_rubro)) AS cta_presupuesto_ant
        FROM tb_homologacion_pre 
        LEFT JOIN pto_cargue  AS c_presto ON (c_presto.id_cargue=tb_homologacion_pre.id_cta_presupuesto)
        LEFT JOIN pto_cargue  AS c_presto_ant ON (c_presto_ant.id_cargue=tb_homologacion_pre.id_cta_presupuesto_ant)
        WHERE tb_homologacion_pre.id_homo=" . $id . " LIMIT 1";
$rs = $cmd->query($sql);
$obj = $rs ? $rs->fetch() : null;

if (empty($obj)) {
    $obj = [];
    $n = $rs ? $rs->columnCount() : 0;
    for ($i = 0; $i < $n; $i++):
        $col = $rs->getColumnMeta($i);
        $name = $col['name'] ?? null;
        if ($name) {
            $obj[$name] = NULL;
        }
    endfor;
    //Inicializa variable por defecto
    $obj['estado'] = 1;
}

?>
<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="mb-0" style="color: white;">REGISRTAR CUENTAS CONTABLES DE PRESUPUESTO</h5>
        </div>
        <div class="p-2">
            <form id="frm_reg_cuentas_pre">
                <input type="hidden" id="id_cuentapre" name="id_cuentapre" value="<?php echo $id ?>">
                <div class="row mb-1">
                    <div class="col-md-3">
                        <label for="sl_regimen" class="small">Régimen</label>
                        <select class="form-select form-select-sm bg-input" id="sl_regimen" name="sl_regimen" required>
                            <?php regimenes($cmd, '', $obj['id_regimen']) ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="sl_cobertura" class="small">Cobertura</label>
                        <select class="form-select form-select-sm bg-input" id="sl_cobertura" name="sl_cobertura" required>
                            <?php cobertura($cmd, '', $obj['id_cobertura']) ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="sl_modalidad" class="small">Modalidad</label>
                        <select class="form-select form-select-sm bg-input" id="sl_modalidad" name="sl_modalidad" required>
                            <?php modalidad($cmd, '', $obj['id_modalidad']) ?>
                        </select>
                    </div>
                </div>
                <div class="row mb-1">
                    <div class="col-md-3">
                        <label for="txt_cta_pre" class="small">Cta. Presupuesto</label>
                    </div>
                    <div class="col-md-9">
                        <input type="text" class="form-control form-control-sm bg-input cuenta_pre" id="txt_cta_pre" data-campoid="id_txt_cta_pre" value="<?php echo $obj['cta_presupuesto'] ?>">
                        <input type="hidden" id="id_txt_cta_pre" name="id_txt_cta_pre" value="<?php echo $obj['id_cta_presupuesto'] ?>">
                    </div>
                </div>
                <div class="row mb-1">
                    <div class="col-md-3">
                        <label for="txt_cta_pre_ant" class="small">Cta. Presupuesto Anterior</label>
                    </div>
                    <div class="col-md-9">
                        <input type="text" class="form-control form-control-sm bg-input cuenta_pre" id="txt_cta_pre_ant" data-campoid="id_txt_cta_pre_ant" value="<?php echo $obj['cta_presupuesto_ant'] ?>">
                        <input type="hidden" id="id_txt_cta_pre_ant" name="id_txt_cta_pre_ant" value="<?php echo $obj['id_cta_presupuesto_ant'] ?>">
                    </div>
                </div>
                <div class="row mb-1">
                    <div class="col-md-3">
                        <label for="txt_fec_vig" class="small">Fecha Inicio de Vigencia</label>
                        <input type="date" class="form-control form-control-sm bg-input" id="txt_fec_vig" name="txt_fec_vig" value="<?php echo $obj['fecha_vigencia'] ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="sl_estado" class="small">Estado</label>
                        <select class="form-control form-control-sm bg-input" id="sl_estado" name="sl_estado">
                            <?php estados_registros('', $obj['estado']) ?>
                        </select>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="text-center pt-3">
        <button type="button" class="btn btn-primary btn-sm" id="btn_guardar">Guardar</button>
        <a type="button" class="btn btn-secondary  btn-sm" data-bs-dismiss="modal">Cancelar</a>
    </div>
</div>