<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: ../../index.php');
    exit();
}

include '../../../../config/autoloader.php';
include '../common/funciones_generales.php';

$cmd = \Config\Clases\Conexion::getConexion();

$where = "WHERE tb_homologacion_pre.id_homo<>0";
if (isset($_POST['nombre']) && $_POST['nombre']) {
    $where .= " AND (tb_regimenes.descripcion_reg LIKE '" . $_POST['nombre'] . "%' OR 
                    tb_cobertura.nom_cobertura LIKE '" . $_POST['nombre'] . "%' OR 
                    tb_modalidad.nom_modalidad LIKE '" . $_POST['nombre'] . "%')";
}

try {
    $sql = "SELECT tb_homologacion_pre.id_homo,tb_regimenes.descripcion_reg AS nom_regimen,
	            tb_cobertura.nom_cobertura,tb_modalidad.nom_modalidad,tb_homologacion_pre.fecha_vigencia,
                IF(c_presto.cod_pptal IS NULL,'',CONCAT_WS(' - ',c_presto.cod_pptal,c_presto.nom_rubro)) AS cta_presupuesto,
                IF(c_presto_ant.cod_pptal IS NULL,'',CONCAT_WS(' - ',c_presto_ant.cod_pptal,c_presto_ant.nom_rubro)) AS cta_presupuesto_ant,
	            IF(tb_homologacion_pre.estado=1,'ACTIVO','INACTIVO') AS estado
            FROM tb_homologacion_pre
            INNER JOIN tb_regimenes ON (tb_regimenes.id_regimen=tb_homologacion_pre.id_regimen)
            INNER JOIN tb_cobertura ON (tb_cobertura.id_cobertura=tb_homologacion_pre.id_cobertura)
            INNER JOIN tb_modalidad ON (tb_modalidad.id_modalidad=tb_homologacion_pre.id_modalidad)
            LEFT JOIN pto_cargue  AS c_presto ON (c_presto.id_cargue=tb_homologacion_pre.id_cta_presupuesto)
            LEFT JOIN pto_cargue  AS c_presto_ant ON (c_presto_ant.id_cargue=tb_homologacion_pre.id_cta_presupuesto_ant)
            $where ORDER BY tb_homologacion_pre.id_homo DESC";
    $res = $cmd->query($sql);
    $objs = $res ? $res->fetchAll() : [];
    $res->closeCursor();
    unset($res);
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

    <table style="width:100%; font-size:80%">
        <tr style="text-align:center">
            <th>REPORTE DE CUENTAS CONTABLES DE FACTURACIÓN</th>
        </tr>
    </table>

    <table style="width:100% !important">
        <thead style="font-size:80%">
            <tr style="background-color:#CED3D3; color:#000000; text-align:left">
                <th>Id</th>
                <th>Régimen</th>
                <th>Cobertura</th>
                <th>Modadlidad</th>
                <th>Fecha Inicio de Vigencia</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody style="font-size: 60%;">
            <?php
            $tabla = '';
            foreach ($objs as $obj) {
                $tabla .=
                    '<tr class="resaltar" style="text-align:left"> 
                        <td>' . $obj['id_homo'] . '</td>
                        <td>' . $obj['nom_regimen'] . '</td>
                        <td>' . $obj['nom_cobertura'] . '</td>
                        <td>' . $obj['nom_modalidad'] . '</td>
                        <td>' . $obj['fecha_vigencia'] . '</td>
                        <td>' . $obj['estado'] . '</td></tr>                             
                    <tr class="resaltar" style="text-align:left">
                        <td colspan="6">
                            <table><tbody style="font-size: 60%;">   
                                <tr>
                                    <td>' . str_repeat('&nbsp', 10) . 'Cta. Presupuesto:</td>
                                    <td>' . $obj['cta_presupuesto'] . '</td>
                                </tr>    
                                <tr>
                                    <td>' . str_repeat('&nbsp', 10) . 'Cta. Presupuesto Anterior:</td>
                                    <td>' . $obj['cta_presupuesto_ant'] . '</td>                                    
                                </tr>
                            </tbody></table>
                        </td>  
                    </tr>';
            }
            echo $tabla;
            ?>
        </tbody>
        <tfoot style="font-size:60%">
            <tr style="background-color:#CED3D3; color:#000000">
                <td colspan="7" style="text-align:left">
                    No. de Registros: <?php echo is_array($objs) ? count($objs) : 0; ?>
                </td>
            </tr>
        </tfoot>
    </table>
</div>