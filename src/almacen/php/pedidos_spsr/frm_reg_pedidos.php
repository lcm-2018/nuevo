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
$sql = "SELECT far_pedido.*,   
            far_pedido.id_sede_origen,tb_sedes.nom_sede AS nom_sede_origen,
            far_pedido.id_bodega_origen,far_bodegas.nombre AS nom_bodega_origen,                 
            CASE far_pedido.estado WHEN 0 THEN 'ANULADO' WHEN 1 THEN 'PENDIENTE' WHEN 2 THEN 'CONFIRMADO' WHEN 3 THEN 'FINALIZADO' END AS nom_estado 
        FROM far_pedido  
        INNER JOIN tb_sedes ON (tb_sedes.id_sede=far_pedido.id_sede_origen)
        INNER JOIN far_bodegas ON (far_bodegas.id_bodega=far_pedido.id_bodega_origen)                           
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
    $bodega = bodega_principal_general($cmd);
    $obj['id_bodega_origen'] = $bodega['id_bodega'] ?? 0;
    $obj['nom_bodega_origen'] = $bodega['nom_bodega'] ?? '';
    $obj['id_sede_origen'] = $bodega['id_sede'] ?? 0;
    $obj['nom_sede_origen'] = $bodega['nom_sede'] ?? '';

    $sede_u = sede_unica_usuario($cmd);
    $obj['id_sede_destino'] = $sede_u['id_sede'] ?? 0;
    $obj['estado'] = 1;
    $obj['nom_estado'] = 'PENDIENTE';
    $obj['val_total'] = 0;

    $fecha = fecha_hora_servidor();
    $obj['fec_pedido'] = $fecha['fecha'] ?? date('Y-m-d');
    $obj['hor_pedido'] = $fecha['hora'] ?? date('H:i:s');
}
$guardar = in_array($obj['estado'], [1]) ? '' : 'disabled="disabled"';
$confirmar = in_array($obj['estado'], [1]) && $id != -1 ? '' : 'disabled="disabled"';

//$finalizar = in_array($obj['estado'], [2]) ? '' : 'disabled="disabled"';
$finalizar = 'style="display:none;"';

$anular = in_array($obj['estado'], [2]) ? '' : 'disabled="disabled"';
$imprimir = $id != -1 ? '' : 'disabled="disabled"';

?>

<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="text-white mb-0">REGISTRAR PEDIDO DE BODEGA SPSR</h5>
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
                    <div class="col-md-2">
                        <label for="txt_fec_pedido" class="small">Fecha Pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_fec_pedido" name="txt_fec_pedido" class="small" value="<?php echo $obj['fec_pedido'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_hor_pedido" class="small">Hora Pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_hor_pedido" name="txt_hor_pedido" class="small" value="<?php echo $obj['hor_pedido'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_num_pedido" class="small">No. Pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_num_pedido" name="txt_num_pedido" class="small" value="<?php echo $obj['num_pedido'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_est_pedido" class="small">Estado Pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_est_pedido" name="txt_est_pedido" class="small" value="<?php echo $obj['nom_estado'] ?>" readonly="readonly">
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label for="txt_sede_proveedor" class="small">Sede Principal</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_sede_proveedor" class="small" value="<?php echo $obj['nom_sede_origen'] ?>" readonly="readonly">
                        <input type="hidden" id="id_sede_proveedor" name="id_sede_proveedor" value="<?php echo $obj['id_sede_origen'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_bodega_proveedor" class="small">Bodega Principal</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_bodega_proveedor" class="small" value="<?php echo $obj['nom_bodega_origen'] ?>" readonly="readonly">
                        <input type="hidden" id="id_bodega_proveedor" name="id_bodega_proveedor" value="<?php echo $obj['id_bodega_origen'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="sl_sede_solicitante" class="small">Sede DE donde se Solicita</label>
                        <select class="form-select form-select-sm bg-input" id="sl_sede_solicitante" name="sl_sede_solicitante">
                            <?php sedes_usuario($cmd, '', $obj['id_sede_destino']) ?>
                        </select>
                        <input type="hidden" id="id_sede_solicitante" name="id_sede_solicitante" value="<?php echo $obj['id_sede_destino'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="sl_bodega_solicitante" class="small">Bodega DE donde se Solicita</label>
                        <select class="form-select form-select-sm bg-input" id="sl_bodega_solicitante" name="sl_bodega_solicitante">
                            <?php bodegas_farmacia_principal($cmd, '', $obj['id_sede_destino'], $obj['id_bodega_destino']) ?>
                        </select>
                        <input type="hidden" id="id_bodega_solicitante" name="id_bodega_solicitante" value="<?php echo $obj['id_bodega_destino'] ?>">
                    </div>
                    <div class="col-md-12">
                        <label for="txt_det_pedido" class="small">DETALLE</label>
                        <textarea class="form-control form-control-sm bg-input" id="txt_det_pedido" name="txt_det_pedido" rows="2"><?php echo $obj['detalle'] ?></textarea>
                    </div>
                </div>
            </form>
            <table id="tb_pedidos_detalles" class="table table-striped table-bordered table-sm nowrap table-hover shadow align-middle w-100" style="font-size:80%">
                <thead>
                    <tr class="text-center">
                        <th class="bg-sofia">Id</th>
                        <th class="bg-sofia">Código</th>
                        <th class="bg-sofia">Descripción</th>
                        <th class="bg-sofia">Cantidad</th>
                        <th class="bg-sofia">Vr. Promedio</th>
                        <th class="bg-sofia">Total</th>
                        <th class="bg-sofia">Acciones</th>
                    </tr>
                </thead>
                <tbody class="text-start"></tbody>
            </table>
            <div class="row mb-2">
                <div class="col-md-4"></div>
                <div class="col-md-2">
                    <label for="txt_val_tot" class="small">Total Pedido</label>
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
        <button type="button" class="btn btn-primary btn-sm" id="btn_finalizar" <?php echo $finalizar ?>>Finalizar</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_anular" <?php echo $anular ?>>Anular</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_imprimir" <?php echo $imprimir ?>>Imprimir</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_imprimir_dsr" <?php echo $imprimir ?>>Imprimir DSR</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</a>
    </div>
</div>

<script type="text/javascript" src="../../js/pedidos_spsr/pedidos_spsr_reg.js?v=<?php echo date('YmdHis') ?>"></script>