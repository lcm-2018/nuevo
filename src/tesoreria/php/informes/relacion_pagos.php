<?php
session_start();
ini_set('max_execution_time', 5600);

include_once '../../../../config/autoloader.php';
require_once __DIR__ . '/relacion_pagos_data.php';

$vigencia = $_SESSION['vigencia'];

// extraigo las variables que llegan por post
$fecha_inicial = $_POST['fec_ini'];
$fecha_corte = $_POST['fec_fin'];
// pto=1 => con presupuesto, egr_man=1 => egresos manuales, desc_det=1 => detalle de descuentos
$pto = isset($_POST['pto']) ? intval($_POST['pto']) : 0;
$egr_man = isset($_POST['egr_man']) ? intval($_POST['egr_man']) : 0;
$desc_det = isset($_POST['desc_det']) ? intval($_POST['desc_det']) : 0;
$id_tercero = isset($_POST['id_tercero']) ? intval($_POST['id_tercero']) : 0;
$id_rubro = isset($_POST['id_rubro']) ? intval($_POST['id_rubro']) : 0;

$cmd = \Config\Clases\Conexion::getConexion();
$datos = [];
$mpio_causacion = [];
$cta_causacion = [];
$mpio_egreso = [];
$cta_egreso = [];
$ret_detalle = [];
$egresos_totales = [];
$ret_por_egreso = [];
$filtros = ['tercero' => '', 'rubro' => ''];
$tipos_col = [
    'retención en la fuente' => 'Ret. Fuente',
    'retención de iva' => 'Ret. IVA',
    'retención de ica' => 'Ret. ICA',
    'sobretasa bomberil' => 'Sobretasa<br>Bomberil',
    'estampillas' => 'Estampillas',
    'otras retenciones' => 'Otras<br>Retenciones',
];

try {
    $resData = obtenerDatosRelacionPagos($cmd, $fecha_inicial, $fecha_corte, $pto, $egr_man, $desc_det, $id_tercero, $id_rubro);
    $datos = $resData['datos'];
    $mpio_causacion = $resData['ncxp_info']['mpio_causacion'];
    $cta_causacion = $resData['ncxp_info']['cta_causacion'];
    $mpio_egreso = $resData['ncxp_info']['mpio_egreso'];
    $cta_egreso = $resData['ncxp_info']['cta_egreso'];
    $ret_detalle = $resData['ret_detalle'];
    $egresos_totales = $resData['egresos_totales'];
    $ret_por_egreso = $resData['ret_por_egreso'];
    $filtros = $resData['filtros'] ?? $filtros;
} catch (Exception $e) {
    echo $e->getMessage();
}

$nom_informe = "RELACION DE PAGOS";
include_once '../../../financiero/encabezado_empresa.php';
?>
<br>
<?php if (!empty($filtros['tercero']) || !empty($filtros['rubro'])): ?>
    <div style="font-size: 80%; margin-bottom: 6px; text-align: left;">
        <?php if (!empty($filtros['tercero'])): ?>
            <span style="margin-right: 14px;"><strong>Tercero:</strong>
                <?php echo htmlspecialchars($filtros['tercero'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
        <?php if (!empty($filtros['rubro'])): ?>
            <span><strong>Rubro:</strong> <?php echo htmlspecialchars($filtros['rubro'], ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </div>
<?php endif; ?>
<table class="table-hover" style="width:100% !important; border-collapse: collapse; font-size: 70%;" border="1">
    <thead>
        <tr class="centrar" style="background-color:#CED3D3; color:#000000;">
            <th>No. Egreso</th>
            <th>Fecha Egreso</th>
            <th>No. Causación</th>
            <th>Tipo Doc.</th>
            <th>Documento</th>
            <th>D.V.</th>
            <th>Nombre</th>
            <th>Cód. Presupuestal</th>
            <th>Rubro</th>
            <th>Cód. Contable</th>
            <th>Objeto</th>
            <th>Cta. Bancaria</th>
            <th>Val. Bruto</th>
            <?php if ($desc_det == 1): ?>
                <?php foreach ($tipos_col as $llave => $etiqueta): ?>
                    <th style="background-color:#FFFF99;"><?php echo $etiqueta; ?></th>
                <?php endforeach; ?>
            <?php else: ?>
                <th>Deducciones</th>
            <?php endif; ?>
            <th>Val. Neto</th>
            <th>Municipios</th>
            <th>Cuentas</th>
            <th>No. CDP</th>
            <th>No. CRP</th>
            <th>No. Contrato</th>
        </tr>
    </thead>
    <tbody id="tbRelacionPagos">
        <?php
        $total_bruto = 0;
        $total_deducciones = 0;
        $total_neto = 0;
        $totales_tipo = array_fill_keys(array_keys($tipos_col), 0);

        if (!empty($datos)) {
            foreach ($datos as $row) {
                $id_eg = $row['id_egreso'];
                $id_caus = $row['id_causacion'];
                $total_bruto_egreso = $egresos_totales[$id_eg];
                $total_ret_egreso = $ret_por_egreso[$id_eg] ?? 0;

                // Distribución proporcional de la deducción total
                $deduccion = ($total_bruto_egreso > 0)
                    ? round($total_ret_egreso * (floatval($row['val_bruto']) / $total_bruto_egreso), 0)
                    : 0;
                $val_neto = floatval($row['val_bruto']) - $deduccion;

                $total_bruto += floatval($row['val_bruto']);
                $total_deducciones += $deduccion;
                $total_neto += $val_neto;

                echo '<tr class="resaltar">
                    <td style="text-align:center; border:#A9A9A9 1px solid;">' . $row['no_egreso'] . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid;">' . $row['fecha'] . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid;">' . $row['no_causacion'] . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid;">' . $row['tipo_doc'] . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . $row['nit_tercero'] . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid;">' . calcularDVRelacionPagos($row['nit_tercero']) . '</td>
                    <td style="text-align:left;   border:#A9A9A9 1px solid;">' . mb_strtoupper($row['nom_tercero']) . '</td>
                    <td style="text-align:right;  border:#A9A9A9 1px solid; mso-number-format:\@;">' . $row['cod_pptal'] . '</td>
                    <td style="text-align:left;   border:#A9A9A9 1px solid;">' . mb_strtoupper($row['nom_rubro']) . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . $row['cod_contable'] . '</td>
                    <td style="text-align:left;   border:#A9A9A9 1px solid;">' . mb_strtoupper($row['detalle']) . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . $row['cta_bancaria'] . '</td>
                    <td style="text-align:right;  border:#A9A9A9 1px solid;">' . number_format(floatval($row['val_bruto']), 2) . '</td>';

                if ($desc_det == 1) {
                    $ret_caus = ($id_caus && isset($ret_detalle[$id_caus])) ? $ret_detalle[$id_caus] : [];
                    foreach ($tipos_col as $llave => $etiqueta) {
                        $val_tipo = $ret_caus[$llave] ?? 0;
                        $val_tipo_prop = ($total_bruto_egreso > 0)
                            ? round($val_tipo * (floatval($row['val_bruto']) / $total_bruto_egreso), 0)
                            : $val_tipo;
                        $totales_tipo[$llave] += $val_tipo_prop;
                        echo '<td style="text-align:right; border:#A9A9A9 1px solid; background-color:#FFFFF0;">'
                            . number_format($val_tipo_prop, 2)
                            . '</td>';
                    }
                } else {
                    echo '<td style="text-align:right; border:#A9A9A9 1px solid;">' . number_format($deduccion, 2) . '</td>';
                }

                if ($id_caus) {
                    $municipios_row = $mpio_causacion[$id_caus] ?? '';
                    $cuentas_row = $cta_causacion[$id_caus] ?? '';
                } else {
                    $municipios_row = $mpio_egreso[$id_eg] ?? '';
                    $cuentas_row = $cta_egreso[$id_eg] ?? '';
                }

                $no_cdp_row = trim((string) ($row['no_cdp'] ?? ''));
                $no_crp_row = trim((string) ($row['no_crp'] ?? ''));
                $num_contrato_row = trim((string) ($row['num_contrato'] ?? ''));

                echo '<td style="text-align:right; border:#A9A9A9 1px solid;">' . number_format($val_neto, 2) . '</td>
                    <td style="text-align:left; border:#A9A9A9 1px solid;">' . htmlspecialchars(mb_strtoupper((string) $municipios_row), ENT_QUOTES, 'UTF-8') . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . htmlspecialchars((string) $cuentas_row, ENT_QUOTES, 'UTF-8') . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . htmlspecialchars($no_cdp_row, ENT_QUOTES, 'UTF-8') . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . htmlspecialchars($no_crp_row, ENT_QUOTES, 'UTF-8') . '</td>
                    <td style="text-align:center; border:#A9A9A9 1px solid; mso-number-format:\@;">' . htmlspecialchars($num_contrato_row, ENT_QUOTES, 'UTF-8') . '</td>
                </tr>';
            }
        }
        ?>
    </tbody>
    <tfoot>
        <tr style="background-color:#CED3D3; font-weight:bold;">
            <td colspan="12" style="text-align:right; border:#A9A9A9 1px solid;">TOTALES:</td>
            <td style="text-align:right; border:#A9A9A9 1px solid;"><?php echo number_format($total_bruto, 2); ?></td>
            <?php if ($desc_det == 1): ?>
                <?php foreach ($tipos_col as $llave => $etiqueta): ?>
                    <td style="text-align:right; border:#A9A9A9 1px solid; background-color:#FFFF99;">
                        <?php echo number_format($totales_tipo[$llave], 2); ?></td>
                <?php endforeach; ?>
            <?php else: ?>
                <td style="text-align:right; border:#A9A9A9 1px solid;"><?php echo number_format($total_deducciones, 2); ?>
                </td>
            <?php endif; ?>
            <td style="text-align:right; border:#A9A9A9 1px solid;"><?php echo number_format($total_neto, 2); ?></td>
            <td style="border:#A9A9A9 1px solid;"></td>
            <td style="border:#A9A9A9 1px solid;"></td>
            <td style="border:#A9A9A9 1px solid;"></td>
            <td style="border:#A9A9A9 1px solid;"></td>
            <td style="border:#A9A9A9 1px solid;"></td>
        </tr>
    </tfoot>
</table>