<?php
session_start();
ini_set('max_execution_time', 5600);

include_once '../../../../config/autoloader.php';
require_once __DIR__ . '/relacion_causacion_data.php';

$vigencia = $_SESSION['vigencia'];

// extraigo las variables que llegan por post
$fecha_inicial = $_POST['fec_ini'];
$fecha_corte = $_POST['fec_fin'];

$cmd = \Config\Clases\Conexion::getConexion();
$datos = [];
$causaciones_totales = [];
$causaciones_ret = [];
try {
    $resData = obtenerDatosRelacionCausacion($cmd, $fecha_inicial, $fecha_corte);
    $datos = $resData['filas'];
    $causaciones_totales = $resData['causaciones_totales'];
    $causaciones_ret = $resData['causaciones_ret'];
} catch (Exception $e) {
    echo $e->getMessage();
}

$nom_informe = "RELACION DE CAUSACIONES POR PAGAR";
include_once '../../../financiero/encabezado_empresa.php';
?>
<br>
<table class="table-hover" style="width:100% !important; border-collapse: collapse; font-size: 70%;" border="1">
    <thead>
        <tr class="centrar" style="background-color:#CED3D3; color:#000000;">
            <th>Recepción de Factura</th>
            <th>Fecha</th>
            <th>Tipo Doc.</th>
            <th>Documento</th>
            <th>Nombre</th>
            <th>Objeto</th>
            <th>Num. Factura</th>
            <th>Rubro Presupuestal</th>
            <th>Val. Bruto</th>
            <th>Descuentos</th>
            <th>T. Neto</th>
            <th>V. Pagado</th>
            <th>Pendiente por Pagar</th>
        </tr>
    </thead>
    <tbody id="tbRelacionCausacion">
        <?php
        $total_bruto = 0;
        $total_descuentos = 0;
        $total_neto = 0;
        $total_pagado = 0;
        $total_pendiente = 0;

        if (!empty($datos)) {
            foreach ($datos as $row) {
                $id_caus = $row['id_causacion'];
                $total_bruto_causacion = $causaciones_totales[$id_caus];
                $total_ret_causacion = $causaciones_ret[$id_caus] ?? 0;

                // Distribución proporcional: descuento = retención_total × (bruto_rubro / bruto_total_causación)
                $descuento = ($total_bruto_causacion > 0)
                    ? round($total_ret_causacion * ($row['val_bruto'] / $total_bruto_causacion), 0)
                    : 0;
                $val_neto = $row['val_bruto'] - $descuento;
                $val_pagado = $row['val_pagado'];
                $pendiente = $row['val_bruto'] - $row['val_pagado'];

                $total_bruto += $row['val_bruto'];
                $total_descuentos += $descuento;
                $total_neto += $val_neto;
                $total_pagado += $val_pagado;
                $total_pendiente += $pendiente;

                echo '<tr class="resaltar">
                    <td style="text-align:center; border:#A9A9A9 1px solid;">' . $row['no_causacion'] . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid;">' . $row['fecha'] . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid;">' . $row['tipo_doc'] . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . $row['nit_tercero'] . '</td>
                    <td style="text-align:left; border:#A9A9A9 1px solid;">' . mb_strtoupper($row['nom_tercero']) . '</td>
                    <td style="text-align:left; border:#A9A9A9 1px solid;">' . mb_strtoupper($row['objeto']) . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . $row['num_factura'] . '</td>
                    <td style="text-align:right; border:#A9A9A9 1px solid; mso-number-format:\@;">' . $row['cod_pptal'] . '</td>
                    <td style="text-align:right; border:#A9A9A9 1px solid;">' . number_format($row['val_bruto'], 2) . '</td>
                    <td style="text-align:right; border:#A9A9A9 1px solid;">' . number_format($descuento, 2) . '</td>
                    <td style="text-align:right; border:#A9A9A9 1px solid;">' . number_format($val_neto, 2) . '</td>
                    <td style="text-align:right; border:#A9A9A9 1px solid;">' . number_format($val_pagado, 2) . '</td>
                    <td style="text-align:right; border:#A9A9A9 1px solid;">' . number_format($pendiente, 2) . '</td>
                </tr>';
            }
        }
        ?>
    </tbody>
    <tfoot>
        <tr style="background-color:#CED3D3; font-weight:bold;">
            <td colspan="8" style="text-align:right; border:#A9A9A9 1px solid;">TOTALES:</td>
            <td style="text-align:right; border:#A9A9A9 1px solid;"><?php echo number_format($total_bruto, 2); ?></td>
            <td style="text-align:right; border:#A9A9A9 1px solid;"><?php echo number_format($total_descuentos, 2); ?>
            </td>
            <td style="text-align:right; border:#A9A9A9 1px solid;"><?php echo number_format($total_neto, 2); ?></td>
            <td style="text-align:right; border:#A9A9A9 1px solid;"><?php echo number_format($total_pagado, 2); ?></td>
            <td style="text-align:right; border:#A9A9A9 1px solid;"><?php echo number_format($total_pendiente, 2); ?>
            </td>
        </tr>
    </tfoot>
</table>
