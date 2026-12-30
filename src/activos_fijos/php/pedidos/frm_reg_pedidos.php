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
$sql = "SELECT far_alm_pedido.*,
            tb_sedes.nom_sede,
            CASE far_alm_pedido.estado WHEN 1 THEN 'PENDIENTE' WHEN 2 THEN 'CONFIRMADO' 
                                            WHEN 3 THEN 'ACEPTADO' WHEN 4 THEN 'CERRADO'
                                            WHEN 0 THEN 'ANULADO' END AS nom_estado
        FROM far_alm_pedido 
        INNER JOIN tb_sedes ON (tb_sedes.id_sede=far_alm_pedido.id_sede)
        WHERE id_pedido=" . $id . " LIMIT 1";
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
    //Inicializa variable por defecto
    $obj['estado'] = 1;
    $obj['nom_estado'] = 'PENDIENTE';
    $obj['val_total'] = 0;

    $bodega = sede_principal($cmd);
    $obj['id_sede'] = $bodega['id_sede'];
    $obj['nom_sede'] = $bodega['nom_sede'];

    $fecha = fecha_hora_servidor();
    $obj['fec_pedido'] = $fecha['fecha'];
    $obj['hor_pedido'] = $fecha['hora'];
}
$guardar = in_array($obj['estado'], [1]) ? '' : 'disabled="disabled"';
$confirmar = in_array($obj['estado'], [1]) && $id != -1 ? '' : 'disabled="disabled"';
$cerrar = in_array($obj['estado'], [3]) ? '' : 'disabled="disabled"';
$anular = in_array($obj['estado'], [2]) ? '' : 'disabled="disabled"';
$imprimir = $id != -1 ? '' : 'disabled="disabled"';

?>

<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="text-white mb-0">REGISTRAR PEDIDO DE ACTIVOS FIJOS</h5>
        </div>
        <div class="p-2">
            <!--Formulario de registro de Pedido-->
            <form id="frm_reg_pedidos">
                <input type="hidden" id="id_pedido" name="id_pedido" value="<?php echo $id ?>">
                <div class="row mb-2">
                    <div class="col-md-1">
                        <label for="txt_ide" class="small">Id.</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_ide" name="txt_ide" class="small" value="<?php echo ($id == -1 ? '' : $id) ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_nom_sed" class="small">Sede</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_nom_sed" class="small" value="<?php echo $obj['nom_sede'] ?>" readonly="readonly">
                        <input type="hidden" id="id_txt_nom_sed" name="id_txt_nom_sed" value="<?php echo $obj['id_sede'] ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_fec_ped" class="small">Fecha pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_fec_ped" name="txt_fec_ped" class="small" value="<?php echo $obj['fec_pedido'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_hor_ped" class="small">Hora pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_hor_ped" name="txt_hor_ped" class="small" value="<?php echo $obj['hor_pedido'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_num_ped" class="small">No. pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_num_ped" name="txt_num_ped" class="small" value="<?php echo $obj['num_pedido'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_est_ped" class="small">Estado pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_est_ped" name="txt_est_ped" class="small" value="<?php echo $obj['nom_estado'] ?>" readonly="readonly">
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-12">
                        <label for="txt_det_ped" class="small">DETALLE</label>
                        <textarea class="form-control form-control-sm bg-input" id="txt_det_ped" name="txt_det_ped" rows="2"><?php echo $obj['detalle'] ?></textarea>
                    </div>
                </div>
            </form>
            <table id="tb_pedidos_detalles" class="table table-striped table-bordered table-sm nowrap table-hover shadow align-middle w-100" style="font-size:80%">
                <thead>
                    <tr class="text-center">
                        <th class="bg-sofia" rowspan="2">Id</th>
                        <th class="bg-sofia" rowspan="2">Código</th>
                        <th class="bg-sofia" rowspan="2">Descripción</th>
                        <th class="bg-sofia" colspan="2">Cantidad</th>
                        <th class="bg-sofia" rowspan="2">Vr. Promedio</th>
                        <th class="bg-sofia" rowspan="2">Total</th>
                        <th class="bg-sofia" rowspan="2">Acciones</th>
                    </tr>
                    <tr class="text-center">
                        <th class="bg-sofia">Solicitada</th>
                        <th class="bg-sofia">Aprobada</th>
                    </tr>
                </thead>
                <tbody class="text-start"></tbody>
            </table>
            <div class="row mb-2">
                <div class="col-md-4"></div>
                <div class="col-md-2">
                    <label for="txt_val_tot" class="small">Total Orden pedido</label>
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control form-control-sm bg-input" id="txt_val_tot" name="txt_val_tot" class="small" value="<?php echo formato_valor($obj['val_total']) ?>" readonly="readonly">
                </div>
            </div>
        </div>
    </div>
    <div class="text-center pt-3">
        <button type="button" class="btn btn-primary btn-sm" id="btn_guardar" <?php echo $guardar ?>>Guardar</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_confirmar" <?php echo $confirmar ?>>Confirmar</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_cerrar" <?php echo $cerrar ?>>Cerrar</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_anular" <?php echo $anular ?>>Anular</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_imprimir" <?php echo $imprimir ?>>Imprimir</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</a>
    </div>
</div>

<script type="text/javascript" src="../../js/pedidos/pedidos_reg.js?v=<?php echo date('YmdHis') ?>"></script>