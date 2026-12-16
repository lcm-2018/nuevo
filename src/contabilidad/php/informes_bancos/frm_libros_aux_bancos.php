<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}

include '../../../../config/autoloader.php';

$cmd = \Config\Clases\Conexion::getConexion();
//---------------------------------------------------
?>
<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 mb-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="mb-0" style="color: white;">LIBROS AUXILIARES</h5>
        </div>
        <div class="px-3">
            <form id="frm_libros_aux_bancos">
                <div class="row mb-2">
                    <div class="col-md-6">
                        <label for="txt_cuentainicial" class="small">Cuenta inicial</label>
                        <input type="text" class="filtro form-control form-control-sm bg-input" id="txt_cuentainicial" name="txt_cuentainicial" placeholder="Cuenta Inicial">
                        <input type="hidden" id="id_txt_cuentainicial" name="id_txt_cuentainicial" class="form-control form-control-sm bg-input">
                    </div>
                    <div class="col-md-6">
                        <label for="txt_cuentafinal" class="small">Cuenta final</label>
                        <input type="text" class="filtro form-control form-control-sm bg-input" id="txt_cuentafinal" name="txt_cuentafinal" placeholder="Cuenta final">
                        <input type="hidden" id="id_txt_cuentafinal" name="id_txt_cuentafinal" class="form-control form-control-sm bg-input">
                    </div>
                </div>
                <div class=" row mb-2">
                    <div class="col-md-6">
                        <label for="txt_fecini" class="small">Fecha inicial</label>
                        <input type="date" class="form-control form-control-sm bg-input" id="txt_fecini" name="txt_fecini" placeholder="Fecha Inicial" value="<?php echo $_SESSION['vigencia'] ?>-01-01">
                    </div>
                    <div class="col-md-6">
                        <label for="txt_fecfin" class="small">Fecha final</label>
                        <input type="date" class="form-control form-control-sm bg-input" id="txt_fecfin" name="txt_fecfin" placeholder="Fecha final" value="<?php echo $_SESSION['vigencia'] ?>-12-31">
                    </div>
                </div>
                <div class=" row">
                    <div class="col-md-6">
                        <label for="sl_tipo_documento" class="small">Tipo documento</label>
                        <select class="filtro form-control form-control-sm bg-input" id="sl_tipo_documento" name="sl_tipo_documento">
                            <?php tipo_documento($cmd, '--Seleccione--', 0) ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="txt_tercero_filtro" class="small">Tercero</label>
                        <input type="text" class="filtro form-control form-control-sm bg-input" id="txt_tercero_filtro" name="txt_tercero_filtro" placeholder="Tercero">
                        <input type="hidden" id="id_txt_tercero" name="id_txt_tercero" class="form-control form-control-sm bg-input">
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="chk_agrupar" name="chk_agrupar" value="1">
                            <label class="form-check-label small" for="chk_agrupar">Agrupar por cuenta (tabulado)</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="chk_tercero" name="chk_tercero" value="1">
                            <label class="form-check-label small" for="chk_tercero">Terceros (solo cuentas con valores)</label>
                        </div>
                    </div>
                </div>
                <div class="row py-3">
                    <div class="col-md-12 d-flex justify-content-end gap-1">
                        <a type="button" id="btn_consultar" class="btn btn-outline-primary btn-sm" title="Consultar / Vista previa">
                            <span class="fas fa-search fa-lg" aria-hidden="true"></span>
                        </a>
                        <a type="button" id="btn_csv" class="btn btn-outline-success btn-sm" title="Exportar a Excel (.xlsx)">
                            <span class="fas fa-file-excel fa-lg" aria-hidden="true"></span>
                        </a>
                        <a type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal" title="Cerrar">
                            <span class="fas fa-window-close fa-lg" aria-hidden="true"></span>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!--<script type="text/javascript" src="js/funciontesoreria.js?v=<?php echo date('YmdHis') ?>"></script>
<script type="text/javascript" src="js/informes/informes.js?v=<?php echo date('YmdHis') ?>"></script>-->
<script type="text/javascript" src="../js/informes_bancos/common.js?v=<?php echo date('YmdHis') ?>"></script>
<script type="text/javascript" src="../js/informes_bancos/informes_bancos.js?v=<?php echo date('YmdHis') ?>"></script>

<?php

function tipo_documento($cmd, $titulo = '', $id = 0)
{
    try {
        echo '<option value="">' . $titulo . '</option>';
        $sql = "SELECT 
                 ctb_fuente.id_doc_fuente
                 ,ctb_fuente.cod
                 ,ctb_fuente.nombre
                FROM ctb_fuente ORDER BY ctb_fuente.nombre";
        $rs = $cmd->query($sql);
        $objs = $rs->fetchAll();
        $rs->closeCursor();
        unset($rs);
        foreach ($objs as $obj) {
            if ($obj['id_doc_fuente']  == $id) {
                echo '<option value="' . $obj['id_doc_fuente'] . '" selected="selected">' . $obj['cod'] . ' -> ' . $obj['nombre'] . '</option>';
            } else {
                echo '<option value="' . $obj['id_doc_fuente'] . '">' . $obj['cod'] . ' -> ' . $obj['nombre'] . '</option>';
            }
        }
        $cmd = null;
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage();
    }
}


?>