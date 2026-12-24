<?php
session_start();
ini_set("memory_limit", "-1");
ini_set("max_execution_time", "0");
if (!isset($_SESSION['user'])) {
    header('Location: ../../../../index.php');
    exit();
}

include_once '../../../../config/autoloader.php';
require_once dirname(__DIR__, 3) . '/common/php/clases/XlsxStreamWriter.php';
require_once __DIR__ . '/relacion_pagos_data.php';

use Src\Common\Php\Clases\XlsxStreamWriter;

$fecha_inicial = isset($_POST['fec_ini']) && strlen(trim($_POST['fec_ini'])) > 0 ? trim($_POST['fec_ini']) : ($_SESSION['vigencia'] . '-01-01');
$fecha_corte   = isset($_POST['fec_fin']) && strlen(trim($_POST['fec_fin'])) > 0 ? trim($_POST['fec_fin']) : date('Y-m-d');
$pto           = isset($_POST['pto']) ? intval($_POST['pto']) : 0;
$egr_man       = isset($_POST['egr_man']) ? intval($_POST['egr_man']) : 0;
$desc_det      = isset($_POST['desc_det']) ? intval($_POST['desc_det']) : 0;
$id_tercero    = isset($_POST['id_tercero']) ? intval($_POST['id_tercero']) : 0;
$id_rubro      = isset($_POST['id_rubro']) ? intval($_POST['id_rubro']) : 0;

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    $rsEmp = $cmd->query('SELECT razon_social_ips, nit_ips, dv FROM tb_datos_ips LIMIT 1');
    $emp = $rsEmp ? $rsEmp->fetch(PDO::FETCH_ASSOC) : null;
    if ($rsEmp) {
        $rsEmp->closeCursor();
    }

    $resData         = obtenerDatosRelacionPagos($cmd, $fecha_inicial, $fecha_corte, $pto, $egr_man, $desc_det, $id_tercero, $id_rubro);
    $datos           = $resData['datos'];
    $mpio_causacion  = $resData['ncxp_info']['mpio_causacion'];
    $cta_causacion   = $resData['ncxp_info']['cta_causacion'];
    $mpio_egreso     = $resData['ncxp_info']['mpio_egreso'];
    $cta_egreso      = $resData['ncxp_info']['cta_egreso'];
    $ret_detalle     = $resData['ret_detalle'];
    $tipos_col       = $resData['tipos_col'];
    $egresos_totales = $resData['egresos_totales'];
    $ret_por_egreso  = $resData['ret_por_egreso'];
    $filtros         = $resData['filtros'] ?? ['tercero' => '', 'rubro' => ''];
    $cmd = null;

    $xlsx = new XlsxStreamWriter('Relación de Pagos');
    $widths = [
        0  => 14, // No. Egreso
        1  => 13, // Fecha Egreso
        2  => 14, // No. Causacion
        3  => 10, // Tipo Doc
        4  => 16, // Documento
        5  => 6,  // D.V.
        6  => 36, // Nombre
        7  => 22, // Cod Presupuestal
        8  => 34, // Rubro
        9  => 20, // Cod Contable
        10 => 48, // Objeto
        11 => 20, // Cta Bancaria
        12 => 18, // Val Bruto
    ];
    $col = 13;
    if ($desc_det == 1) {
        foreach ($tipos_col as $_) {
            $widths[$col++] = 16;
        }
    } else {
        $widths[$col++] = 18; // Deducciones
    }
    $widths[$col++] = 18; // Val Neto
    $widths[$col++] = 26; // Municipios
    $widths[$col++] = 28; // Cuentas
    $widths[$col++] = 14; // No. CDP
    $widths[$col++] = 14; // No. CRP
    $widths[$col++] = 22; // No. Contrato
    $xlsx->setColumnWidths($widths);

    $nit = ($emp['nit_ips'] ?? '') . (!empty($emp['dv']) ? '-' . $emp['dv'] : '');
    $xlsx->addRow(['ENTIDAD', (string) ($emp['razon_social_ips'] ?? '')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', 'RELACIÓN DE PAGOS'], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIAL', $fecha_inicial], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA CORTE', $fecha_corte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    if (!empty($filtros['tercero'])) {
        $xlsx->addRow(['TERCERO', $filtros['tercero']], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    }
    if (!empty($filtros['rubro'])) {
        $xlsx->addRow(['RUBRO', $filtros['rubro']], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    }
    $xlsx->addRow([]);

    $headers = [
        'No. Egreso',
        'Fecha Egreso',
        'No. Causación',
        'Tipo Doc.',
        'Documento',
        'D.V.',
        'Nombre',
        'Cód. Presupuestal',
        'Rubro',
        'Cód. Contable',
        'Objeto',
        'Cta. Bancaria',
        'Val. Bruto',
    ];
    if ($desc_det == 1) {
        foreach ($tipos_col as $etiqueta) {
            $headers[] = $etiqueta;
        }
    } else {
        $headers[] = 'Deducciones';
    }
    $headers[] = 'Val. Neto';
    $headers[] = 'Municipios';
    $headers[] = 'Cuentas';
    $headers[] = 'No. CDP';
    $headers[] = 'No. CRP';
    $headers[] = 'No. Contrato';

    $xlsx->addRow($headers, XlsxStreamWriter::STYLE_HEADER);

    $total_bruto       = 0.0;
    $total_deducciones = 0.0;
    $total_neto        = 0.0;
    $totales_tipo      = array_fill_keys(array_keys($tipos_col), 0.0);

    foreach ($datos as $row) {
        $id_eg              = $row['id_egreso'];
        $id_caus            = $row['id_causacion'];
        $total_bruto_egreso = $egresos_totales[$id_eg] ?? 0.0;
        $total_ret_egreso   = $ret_por_egreso[$id_eg] ?? 0.0;
        $val_bruto          = floatval($row['val_bruto'] ?? 0);

        $deduccion = ($total_bruto_egreso > 0)
            ? round($total_ret_egreso * ($val_bruto / $total_bruto_egreso), 0)
            : 0.0;
        $val_neto = $val_bruto - $deduccion;

        $total_bruto       += $val_bruto;
        $total_deducciones += $deduccion;
        $total_neto        += $val_neto;

        $fila = [
            (string) ($row['no_egreso'] ?? ''),
            (string) ($row['fecha'] ?? ''),
            (string) ($row['no_causacion'] ?? ''),
            (string) ($row['tipo_doc'] ?? ''),
            (string) ($row['nit_tercero'] ?? ''),
            calcularDVRelacionPagos($row['nit_tercero'] ?? ''),
            mb_strtoupper((string) ($row['nom_tercero'] ?? '')),
            (string) ($row['cod_pptal'] ?? ''),
            mb_strtoupper((string) ($row['nom_rubro'] ?? '')),
            (string) ($row['cod_contable'] ?? ''),
            mb_strtoupper((string) ($row['detalle'] ?? '')),
            (string) ($row['cta_bancaria'] ?? ''),
            round($val_bruto, 2),
        ];

        if ($desc_det == 1) {
            $ret_caus = ($id_caus && isset($ret_detalle[$id_caus])) ? $ret_detalle[$id_caus] : [];
            foreach ($tipos_col as $llave => $_) {
                $val_tipo = $ret_caus[$llave] ?? 0;
                $val_tipo_prop = ($total_bruto_egreso > 0)
                    ? round($val_tipo * ($val_bruto / $total_bruto_egreso), 0)
                    : (float) $val_tipo;
                $totales_tipo[$llave] += $val_tipo_prop;
                $fila[] = round($val_tipo_prop, 2);
            }
        } else {
            $fila[] = round($deduccion, 2);
        }

        if ($id_caus) {
            $municipios_row = $mpio_causacion[$id_caus] ?? '';
            $cuentas_row    = $cta_causacion[$id_caus] ?? '';
        } else {
            $municipios_row = $mpio_egreso[$id_eg] ?? '';
            $cuentas_row    = $cta_egreso[$id_eg] ?? '';
        }

        $fila[] = round($val_neto, 2);
        $fila[] = mb_strtoupper((string) $municipios_row);
        $fila[] = (string) $cuentas_row;
        $fila[] = trim((string) ($row['no_cdp'] ?? ''));
        $fila[] = trim((string) ($row['no_crp'] ?? ''));
        $fila[] = trim((string) ($row['num_contrato'] ?? ''));

        $xlsx->addRow($fila);
    }

    $filaTotales = ['', '', '', '', '', '', '', '', '', '', '', 'TOTALES:', round($total_bruto, 2)];
    if ($desc_det == 1) {
        foreach ($tipos_col as $llave => $_) {
            $filaTotales[] = round($totales_tipo[$llave], 2);
        }
    } else {
        $filaTotales[] = round($total_deducciones, 2);
    }
    $filaTotales[] = round($total_neto, 2);
    $filaTotales[] = '';
    $filaTotales[] = '';
    $filaTotales[] = '';
    $filaTotales[] = '';
    $filaTotales[] = '';
    $xlsx->addRow($filaTotales, XlsxStreamWriter::STYLE_BOLD);

    $xlsx->download('relacion_pagos_' . date('Y-m-d_H-i-s') . '.xlsx');
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
