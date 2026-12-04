<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: ../../index.php');
    exit();
}

include '../../../../config/autoloader.php';
include '../common/funciones_generales.php';

$cmd = \Config\Clases\Conexion::getConexion();

$id = isset($_POST['id']) ? $_POST['id'] : -1;

try {
    $sql = "SELECT far_pedido.id_pedido,far_pedido.num_pedido,far_pedido.fec_pedido,far_pedido.hor_pedido,far_pedido.detalle,far_pedido.val_total,
            ss.id_sede AS id_sede_solicita,ss.nom_sede AS nom_sede_solicita,bs.nombre AS nom_bodega_solicita,bs.id_bodega AS id_bodega_solicita,
            sp.id_sede AS id_sede_provee,sp.nom_sede AS nom_sede_provee,bp.nombre AS nom_bodega_provee,bp.id_bodega AS id_bodega_provee,                    
            CASE far_pedido.estado WHEN 0 THEN 'ANULADO' WHEN 1 THEN 'PENDIENTE' WHEN 2 THEN 'CONFIRMADO' WHEN 3 THEN 'FINALIZADO' END AS estado,
            CASE far_pedido.estado WHEN 0 THEN far_pedido.fec_anulacion WHEN 1 THEN far_pedido.fec_creacion ELSE far_pedido.fec_cierre END AS fec_estado,
            CONCAT_WS(' ',usr.nombre1,usr.nombre2,usr.apellido1,usr.apellido2) AS usr_cierra,
            usr.descripcion AS usr_perfil,usr.nom_firma
        FROM far_pedido             
        INNER JOIN tb_sedes AS ss ON (ss.id_sede = far_pedido.id_sede_destino)
        INNER JOIN far_bodegas AS bs ON (bs.id_bodega = far_pedido.id_bodega_destino)           
        INNER JOIN tb_sedes AS sp ON (sp.id_sede = far_pedido.id_sede_origen)
        INNER JOIN far_bodegas AS bp ON (bp.id_bodega = far_pedido.id_bodega_origen)
        LEFT JOIN seg_usuarios_sistema AS usr ON (usr.id_usuario=far_pedido.id_usr_cierre)
        WHERE id_pedido=" . $id . " LIMIT 1";
    $rs = $cmd->query($sql);
    $obj_e = $rs ? $rs->fetch() : null;

     $sql = "SELECT far_medicamentos.id_med,far_medicamentos.cod_medicamento,far_medicamentos.nom_medicamento,
		    far_for_farmaceutica.descripcion AS forma_farmaceutica,far_pedido_detalle.cantidad
        FROM far_pedido_detalle
        INNER JOIN far_medicamentos ON (far_medicamentos.id_med = far_pedido_detalle.id_medicamento)
        INNER JOIN far_for_farmaceutica ON (far_for_farmaceutica.id_for = far_medicamentos.id_formafarmaceutica)
        WHERE far_pedido_detalle.id_pedido=" . $id . " ORDER BY far_medicamentos.nom_medicamento";
    $rs = $cmd->query($sql);
    $obj_ds = $rs->fetchAll();
    
    $id_bodega = $obj_e['id_bodega_solicita'] ?? 0;
    $fec_pedido = $obj_e['fec_pedido'] ?? '';
    
    $sql = "SELECT GROUP_CONCAT(id_medicamento) AS ids_med FROM far_pedido_detalle WHERE id_pedido=" . $id . " LIMIT 1";
    $rs = $cmd->query($sql);
    $obj = $rs->fetch();
    $ids = $obj['ids_med'] ?? '';

    $fecha = new DateTime($fec_pedido);
    $fecha->modify('-1 month');
    $anio = (int)$fecha->format('Y');
    $mes  = (int)$fecha->format('m');

    $sql = "SELECT med.id_med,
                if(exis.existencia IS NULL, 0, exis.existencia) AS existencia,
                IF(egr.can_egr IS NULL, 0, egr.can_egr) AS cantidad_egr             
            FROM (SELECT id_med FROM far_medicamentos WHERE id_med IN ($ids)) AS med
            LEFT JOIN (SELECT id_med,sum(existencia) AS existencia
		            FROM far_medicamento_lote 
		            WHERE id_med IN ($ids) AND id_bodega=$id_bodega
		            GROUP BY id_med) AS exis ON (exis.id_med=med.id_med)
		    LEFT JOIN (SELECT far_medicamento_lote.id_med, SUM(far_orden_egreso_detalle.cantidad) AS can_egr
                       FROM far_orden_egreso_detalle
                       INNER JOIN far_orden_egreso ON (far_orden_egreso.id_egreso = far_orden_egreso_detalle.id_egreso)
                       INNER JOIN far_medicamento_lote ON (far_medicamento_lote.id_lote = far_orden_egreso_detalle.id_lote)
                       WHERE far_orden_egreso.estado=2 AND far_orden_egreso.id_bodega=$id_bodega 
                       		AND far_medicamento_lote.id_med IN ($ids)
                            AND YEAR(far_orden_egreso.fec_cierre) = $anio AND MONTH(far_orden_egreso.fec_cierre) = $mes
            		   GROUP BY far_medicamento_lote.id_med) AS egr ON (egr.id_med = med.id_med)";
    $rs = $cmd->query($sql);
    $obj_dsr = $rs ? $rs->fetchAll() : [];

    // Convertir resultado a arreglo asociativo indexado por id_origen
    $dsr_map = [];
    if (is_countable($obj_dsr) && count($obj_dsr) > 0) {
        foreach ($obj_dsr as $row) {                
            if (isset($row['id_med'])) {
                $dsr_map[$row['id_med']] = $row;
            }
        }
    }
          
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
?>
<div class="text-end py-3">
    <a type="button" id="btnExcelEntrada" class="btn btn-outline-success btn-sm" value="01" title="Exprotar a Excel">
        <span class="fas fa-file-excel" aria-hidden="true"></span>
    </a>
    <a type="button" class="btn btn-primary btn-sm" id="btnImprimir">Imprimir</a>
    <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"> Cerrar</a>
</div>
<div class="content bg-light" id="areaImprimir">
    <style>
        @media print {
            body {
                font-family: Arial, sans-serif;
            }
        }

        .resaltar:nth-child(even) {
            background-color: #F8F9F9;
        }

        .resaltar:nth-child(odd) {
            background-color: #ffffff;
        }
    </style>
        
    <?php include('../common/reporte_header.php'); ?>

    <table style="width:100%; font-size:70%">
        <tr style="text-align:center">
            <th>ORDEN DE PEDIDO DE BODEGA</th>
        </tr>
    </table>

    <table style="width:100%; font-size:60%; text-align:left; border:#A9A9A9 1px solid;">
        <tr style="background-color:#CED3D3; border:#A9A9A9 1px solid">
            <td>Id. Pedido</td>
            <td>No. Pedido</td>
            <td>Fecha Pedido</td>
            <td>Hora Pedido</td>
            <td>Estado</td>
            <td>Fecha Estado</td>
        </tr>
        <tr>
            <td><?php echo $obj_e['id_pedido']; ?></td>
            <td><?php echo $obj_e['num_pedido']; ?></td>
            <td><?php echo $obj_e['fec_pedido']; ?></td>
            <td><?php echo $obj_e['hor_pedido']; ?></td>
            <td><?php echo $obj_e['estado']; ?></td>
            <td><?php echo $obj_e['fec_estado']; ?></td>
        </tr>
        <tr style="background-color:#CED3D3; border:#A9A9A9 1px solid">
            <td colspan="3">Sede y Bodega DE donde se solicita</td>
            <td colspan="3">Sede y Bodega Principal (Proveedor)</td>
        </tr>
        <tr>
            <td colspan="2"><?php echo $obj_e['nom_sede_solicita']; ?></td>
            <td><?php echo $obj_e['nom_bodega_solicita']; ?></td>
            <td colspan="2"><?php echo $obj_e['nom_sede_provee']; ?></td>
            <td><?php echo $obj_e['nom_bodega_provee']; ?></td>
        </tr>
        <tr style="background-color:#CED3D3; border:#A9A9A9 1px solid">
            <td colspan="6">Detalle</td>
        </tr>
        <tr>
            <td colspan="6"><?php echo $obj_e['detalle']; ?></td>
        </tr>
    </table>

    <table style="width:100% !important; border-collapse:collapse; border:1px solid #A9A9A9">
        <thead style="font-size:60%">
            <tr style="background-color:#CED3D3; color:#000000; text-align:center">
                <th rowspan="2" style="border:1px solid #A9A9A9">Item</th>
                <th rowspan="2" style="border:1px solid #A9A9A9">Código</th>
                <th rowspan="2" style="border:1px solid #A9A9A9; width:23%">Descripción</th>
                <th rowspan="2" style="border:1px solid #A9A9A9">Form. Farmacé.</th>
                <th colspan="6" style="border:1px solid #A9A9A9">CANTIDADES</th>
                <th rowspan="2" style="border:1px solid #A9A9A9; width:10%">Lote</th>
                <th rowspan="2" style="border:1px solid #A9A9A9; width:10%">Fec. Vence</th>
                <th rowspan="2" style="border:1px solid #A9A9A9">Observaciones</th>
            </tr>
            <tr style="background-color:#CED3D3; color:#000000; text-align:center">
                <th style="border:1px solid #A9A9A9">Stock</th>
                <th style="border:1px solid #A9A9A9">Egresado</th>
                <th style="border:1px solid #A9A9A9">Solicitud</th>
                <th style="border:1px solid #A9A9A9">Anticipado</th>
                <th style="border:1px solid #A9A9A9">Despachado</th>
                <th style="border:1px solid #A9A9A9">Pendiente</th>
            </tr>
        </thead>
        <tbody style="font-size: 65%;">
            <?php
            $tabla = '';
            $item = 1;
            foreach ($obj_ds as $obj) {
                // valores por defecto
                $existencia = '';
                $egresado = '';

                // Si existe en el arreglo dsr_map, rellenar facturado y egresado
                if (isset($dsr_map) && isset($dsr_map[$obj['id_med']])) {
                    $dsr = $dsr_map[$obj['id_med']];
                    $existencia = isset($dsr['existencia']) ? $dsr['existencia'] : '';
                    $egresado = isset($dsr['cantidad_egr']) ? $dsr['cantidad_egr'] : '';                        
                }

                $tabla .=  '<tr class="resaltar" style="height:22px;">'
                    . '<td style="border:1px solid #A9A9A9; text-align:center">' . $item . '</td>'
                    . '<td style="border:1px solid #A9A9A9">' . $obj['cod_medicamento'] . '</td>'
                    . '<td style="border:1px solid #A9A9A9; text-align:left">' . mb_strtoupper($obj['nom_medicamento']) . '</td>'
                    . '<td style="border:1px solid #A9A9A9; text-align:left">' . mb_strtoupper($obj['forma_farmaceutica']) . '</td>'
                    . '<td style="border:1px solid #A9A9A9; text-align:center">' . $existencia . '</td>'
                    . '<td style="border:1px solid #A9A9A9; text-align:center">' . $egresado . '</td>'
                    . '<td style="border:1px solid #A9A9A9; text-align:center">' . $obj['cantidad'] . '</td>'
                    . '<td style="border:1px solid #A9A9A9"></td>'
                    . '<td style="border:1px solid #A9A9A9"></td>'
                    . '<td style="border:1px solid #A9A9A9"></td>'
                    . '<td style="border:1px solid #A9A9A9"></td>'
                    . '<td style="border:1px solid #A9A9A9"></td>'
                    . '<td style="border:1px solid #A9A9A9"></td>'
                    . '</tr>';
                $item++;
            }
            echo $tabla;
            ?>
        </tbody>
        <tfoot style="font-size:60%">
            <tr style="background-color:#CED3D3; color:#000000">
                <td colspan="13"></td>
            </tr>
        </tfoot>
    </table>

    <table style="width:100%; font-size:60%; text-align:center">            
        <tr>
            </br></br>
            <td style="vertical-align: top">
                <div>Despachado por:_______________________________ Fecha:_____________</div>
            </td>
            <td style="vertical-align: top">
                <div>Recibido por:_______________________________ Fecha:_____________</div>
            </td>
        </tr>
    </table>

</div>