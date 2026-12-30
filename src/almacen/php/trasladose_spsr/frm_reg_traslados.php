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
$sql = "SELECT TT.fec_traslado,TT.hor_traslado,TT.num_traslado,TT.tipo,
            TT.id_sede_origen,SP.nom_sede AS nom_sede_origen,
            TT.id_bodega_origen,BP.nombre AS nom_bodega_origen,
            TT.id_sede_destino,TT.id_bodega_destino,
            TT.estado,TT.detalle,TT.val_total,
            CASE TT.estado WHEN 0 THEN 'ANULADO' WHEN 1 THEN 'PENDIENTE' WHEN 2 THEN 'CERRADO-EGRESADO' WHEN 3 THEN 'ENVIADO' END AS nom_estado,
            PEDIDO.id_pedido,CONCAT(PEDIDO.num_pedido,' - ',PEDIDO.detalle,'(',PEDIDO.fec_pedido,')') AS des_pedido,
            OI.id_ingreso,CONCAT(OI.num_ingreso,' - ',OI.detalle,'(',OI.fec_ingreso,')') AS des_ingreso,
            TT.estado2
        FROM far_traslado_r AS TT
        INNER JOIN tb_sedes AS SP ON (SP.id_sede=TT.id_sede_origen)
        INNER JOIN far_bodegas AS BP ON (BP.id_bodega=TT.id_bodega_origen)        
        LEFT JOIN far_orden_ingreso AS OI ON (OI.id_ingreso=TT.id_ingreso)
        LEFT JOIN (SELECT TD.id_traslado,PD.id_pedido,PP.num_pedido,PP.detalle,PP.fec_pedido
                    FROM far_traslado_r_detalle AS TD 
                    INNER JOIN far_pedido_detalle AS PD ON (PD.id_ped_detalle=TD.id_ped_detalle)
                    INNER JOIN far_pedido AS PP ON (PP.id_pedido=PD.id_pedido)
                    GROUP BY TD.id_traslado) AS PEDIDO ON (PEDIDO.id_traslado=TT.id_traslado)    
        WHERE TT.id_traslado=" . $id . " LIMIT 1";
$rs = $cmd->query($sql);
$obj = $rs ? $rs->fetch() : null;

$editar = 'disabled="disabled"';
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
    $bodega = bodega_principal($cmd);
    $obj['id_bodega_origen'] = $bodega['id_bodega'] ?? 0;
    $obj['nom_bodega_origen'] = $bodega['nom_bodega'] ?? '';
    $obj['id_sede_origen'] = $bodega['id_sede'] ?? 0;
    $obj['nom_sede_origen'] = $bodega['nom_sede'] ?? '';

    $obj['id_sede_destino'] = 0;
    $obj['estado'] = 1;
    $obj['nom_estado'] = 'PENDIENTE';
    $obj['val_total'] = 0;

    $fecha = fecha_hora_servidor();
    $obj['fec_traslado'] = $fecha['fecha'] ?? date('Y-m-d');
    $obj['hor_traslado'] = $fecha['hora'] ?? date('H:i:s');
    $editar = '';
}
$guardar = in_array($obj['estado'], [1]) ? '' : 'disabled="disabled"';
$cerrar = in_array($obj['estado'], [1]) && $id != -1 ? '' : 'disabled="disabled"';
$enviar = in_array($obj['estado'], [2]) ? '' : 'disabled="disabled"';
$anular = in_array($obj['estado'], [2]) || in_array($obj['estado'], [3]) && in_array($obj['estado2'], [5]) ? '' : 'disabled="disabled"';
$imprimir = $id != -1 ? '' : 'disabled="disabled"';

?>

<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="text-white mb-0">REGISTRAR TRASLADO EGRESO SPSR</h5>
        </div>
        <div class="p-2">
            <!--Formulario de registro de traslado-->
            <form id="frm_reg_traslados">
                <input type="hidden" id="id_traslado" name="id_traslado" value="<?php echo $id ?>">
                <div class="row mb-2">
                    <div class="col-md-1">
                        <label for="txt_fec_ing" class="small">Id.</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_ide" name="txt_ide" class="small" value="<?php echo ($id == -1 ? '' : $id) ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_fec_traslado" class="small">Fecha traslado</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_fec_traslado" name="txt_fec_traslado" class="small" value="<?php echo $obj['fec_traslado'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_hor_traslado" class="small">Hora traslado</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_hor_traslado" name="txt_hor_traslado" class="small" value="<?php echo $obj['hor_traslado'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_num_traslado" class="small">No. traslado</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_num_traslado" name="txt_num_traslado" class="small" value="<?php echo $obj['num_traslado'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_est_traslado" class="small">Estado traslado</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_est_traslado" name="txt_est_traslado" class="small" value="<?php echo $obj['nom_estado'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label for="sl_tip_traslado" class="small" required>Tipo Traslado</label>
                        <select class="form-select form-select-sm bg-input" id="sl_tip_traslado" name="sl_tip_traslado" <?php echo $editar ?>>
                            <?php tipo_traslado('', $obj['tipo']) ?>
                        </select>
                        <input type="hidden" id="id_tip_traslado" name="id_tip_traslado" value="<?php echo $obj['tipo'] ?>">
                    </div>
                </div>

                <div class="row border p-2 my-2 mx-0" id="divPedido" <?php echo $obj['tipo'] == 1 ? '' : 'style="display: none;"' ?>>
                    <div class="col-md-1">
                        <label for="txt_id_pedido" class="small">Id. Pedido</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_id_pedido" name="txt_id_pedido" class="small" value="<?php echo $obj['id_pedido'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-6">
                        <div class="row mb-2">
                            <div class="col-md-10">
                                <label for="txt_des_pedido" class="small">No. Pedido de una Bodega para el Traslado</label>
                                <input type="text" class="form-control form-control-sm bg-input" id="txt_des_pedido" name="txt_des_pedido" class="small" value="<?php echo $obj['des_pedido'] ?>" readonly="readonly" title="Doble Click para Seleccionar el No. de Pedido">
                            </div>
                            <div class="col-md-1">
                                <label class="small">&emsp;&emsp;&emsp;&emsp;</label>
                                <a type="button" id="btn_imprime_pedido" class="btn btn-outline-success btn-sm" title="Imprimir Pedido Seleccionado">
                                    <span class="fas fa-print" aria-hidden="true"></span>
                                </a>
                            </div>
                            <div class="col-md-1">
                                <label class="small">&emsp;&emsp;&emsp;&emsp;</label>
                                <a type="button" id="btn_cancelar_pedido" class="btn btn-outline-success btn-sm" title="Cancelar Selección">
                                    <span class="fas fa-ban" aria-hidden="true"></span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row border p-2 my-2 mx-0" id="divIngreso" <?php echo $obj['tipo'] == 2 ? '' : 'style="display: none;"' ?>>
                    <div class="col-md-1">
                        <label for="txt_id_ingreso" class="small">Id. Ingreso</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_id_ingreso" name="txt_id_ingreso" class="small" value="<?php echo $obj['id_ingreso'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-6">
                        <div class="row mb-2">
                            <div class="col-md-10">
                                <label for="txt_des_ingreso" class="small">No. Ingreso de Almacen A Trasladar</label>
                                <input type="text" class="form-control form-control-sm bg-input" id="txt_des_ingreso" name="txt_des_ingreso" class="small" value="<?php echo $obj['des_ingreso'] ?>" readonly="readonly" title="Doble Click para Seleccionar el No. de Ingreso">
                            </div>
                            <div class="col-md-1">
                                <label class="small">&emsp;&emsp;&emsp;&emsp;</label>
                                <a type="button" id="btn_imprime_ingreso" class="btn btn-outline-success btn-sm" title="Imprimir Ingreso Seleccionado">
                                    <span class="fas fa-print" aria-hidden="true"></span>
                                </a>
                            </div>
                            <div class="col-md-1">
                                <label class="small">&emsp;&emsp;&emsp;&emsp;</label>
                                <a type="button" id="btn_cancelar_ingreso" class="btn btn-outline-success btn-sm" title="Cancelar Selección">
                                    <span class="fas fa-ban" aria-hidden="true"></span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-md-3">
                        <label for="txt_sede_origen" class="small">Sede Principal</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_sede_origen" class="small" value="<?php echo $obj['nom_sede_origen'] ?>" readonly="readonly">
                        <input type="hidden" id="id_sede_origen" name="id_sede_origen" value="<?php echo $obj['id_sede_origen'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_bodega_origen" class="small">Bodega Principal</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="txt_bodega_origen" class="small" value="<?php echo $obj['nom_bodega_origen'] ?>" readonly="readonly">
                        <input type="hidden" id="id_bodega_origen" name="id_bodega_origen" value="<?php echo $obj['id_bodega_origen'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="sl_sede_destino" class="small">Sede Destino</label>
                        <select class="form-select form-select-sm bg-input" id="sl_sede_destino" name="sl_sede_destino" <?php echo $editar ?>>
                            <?php sedes($cmd, '', $obj['id_sede_destino']) ?>
                        </select>
                        <input type="hidden" id="id_sede_destino" name="id_sede_destino" value="<?php echo $obj['id_sede_destino'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="sl_bodega_destino" class="small">Bodega Destino</label>
                        <select class="form-select form-select-sm bg-input" id="sl_bodega_destino" name="sl_bodega_destino" <?php echo $editar ?>>
                            <?php bodegas_farmacia_principal($cmd, '', $obj['id_sede_destino'], $obj['id_bodega_destino']) ?>
                        </select>
                        <input type="hidden" id="id_bodega_destino" name="id_bodega_destino" value="<?php echo $obj['id_bodega_destino'] ?>">
                    </div>
                    <div class="col-md-12">
                        <label for="txt_det_traslado" class="small">DETALLE</label>
                        <textarea class="form-control form-control-sm bg-input" id="txt_det_traslado" name="txt_det_traslado" rows="2"><?php echo $obj['detalle'] ?></textarea>
                    </div>
                </div>
            </form>
            <table id="tb_traslados_detalles" class="table table-striped table-bordered table-sm nowrap table-hover shadow" style="width:100%; font-size:80%">
                <thead>
                    <tr class="text-center">
                        <th class="bg-sofia">Id</th>
                        <th class="bg-sofia">Código</th>
                        <th class="bg-sofia">Descripción</th>
                        <th class="bg-sofia">Lote</th>
                        <th class="bg-sofia">Existencia</th>
                        <th class="bg-sofia">Fecha Vencimiento</th>
                        <th class="bg-sofia">Cantidad</th>
                        <th class="bg-sofia">Vr. Unitario</th>
                        <th class="bg-sofia">Total</th>
                        <th class="bg-sofia">Acciones</th>
                    </tr>
                </thead>
                <tbody class="text-start"></tbody>
            </table>
            <div class="row mb-2">
                <div class="col-md-4"></div>
                <div class="col-md-2">
                    <label for="txt_val_tot" class="small">Total traslado</label>
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control form-control-sm bg-input" id="txt_val_tot" name="txt_val_tot" class="small" value="<?php echo formato_valor($obj['val_total']) ?>" readonly="readonly">
                </div>
            </div>
        </div>
    </div>
    <div class="text-center pt-3">
        <button type="button" class="btn btn-primary btn-sm" id="btn_guardar" <?php echo $guardar ?>>Guardar</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_cerrar" <?php echo $cerrar ?>>Cerrar-Egresar</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_enviar" <?php echo $enviar ?>>Enviar</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_anular" <?php echo $anular ?>>Anular</button>
        <button type="button" class="btn btn-primary btn-sm" id="btn_imprimir" <?php echo $imprimir ?>>Imprimir</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</a>
    </div>
</div>

<script type="text/javascript" src="../../js/trasladose_spsr/trasladose_spsr_reg.js?v=<?php echo date('YmdHis') ?>"></script>