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
require_once __DIR__ . '/relacion_causacion_data.php';

use Src\Common\Php\Clases\XlsxStreamWriter;

$fecha_inicial = isset($_POST['fec_ini']) && strlen(trim($_POST['fec_ini'])) > 0 ? trim($_POST['fec_ini']) : ($_SESSION['vigencia'] . '-01-01');
$fecha_corte   = isset($_POST['fec_fin']) && strlen(trim($_POST['fec_fin'])) > 0 ? trim($_POST['fec_fin']) : date('Y-m-d');

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    $rsEmp = $cmd->query('SELECT razon_social_ips, nit_ips, dv FROM tb_datos_ips LIMIT 1');
    $emp = $rsEmp ? $rsEmp->fetch(PDO::FETCH_ASSOC) : null;
    if ($rsEmp) {
        $rsEmp->closeCursor();
    }

    $resData = obtenerDatosRelacionCausacion($cmd, $fecha_inicial, $fecha_corte);
    $datos = $resData['filas'];
    $causaciones_totales = $resData['causaciones_totales'];
    $causaciones_ret = $resData['causaciones_ret'];
    $cmd = null;

    $xlsx = new XlsxStreamWriter('Causaciones por Pagar');
    $xlsx->setColumnWidths([
        0  => 18, // Recepcion de Factura
        1  => 13, // Fecha
        2  => 10, // Tipo Doc
        3  => 16, // Documento
        4  => 36, // Nombre
        5  => 50, // Objeto
        6  => 18, // Num Factura
        7  => 22, // Rubro Presupuestal
        8  => 18, // Val Bruto
        9  => 18, // Descuentos
        10 => 18, // T. Neto
        11 => 18, // V. Pagado
        12 => 18, // Pendiente por Pagar
    ]);

    $nit = ($emp['nit_ips'] ?? '') . (!empty($emp['dv']) ? '-' . $emp['dv'] : '');
    $xlsx->addRow(['ENTIDAD', (string) ($emp['razon_social_ips'] ?? '')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', 'RELACIÓN DE CAUSACIONES POR PAGAR'], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIAL', $fecha_inicial], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA CORTE', $fecha_corte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow([]);

    $xlsx->addRow([
        'Recepción de Factura',
        'Fecha',
        'Tipo Doc.',
        'Documento',
        'Nombre',
        'Objeto',
        'Num. Factura',
        'Rubro Presupuestal',
        'Val. Bruto',
        'Descuentos',
        'T. Neto',
        'V. Pagado',
        'Pendiente por Pagar',
    ], XlsxStreamWriter::STYLE_HEADER);

    $total_bruto = 0.0;
    $total_descuentos = 0.0;
    $total_neto = 0.0;
    $total_pagado = 0.0;
    $total_pendiente = 0.0;

    foreach ($datos as $row) {
        $id_caus = $row['id_causacion'];
        $total_bruto_causacion = $causaciones_totales[$id_caus] ?? 0.0;
        $total_ret_causacion = $causaciones_ret[$id_caus] ?? 0.0;

        $val_bruto = floatval($row['val_bruto'] ?? 0);
        $descuento = ($total_bruto_causacion > 0)
            ? round($total_ret_causacion * ($val_bruto / $total_bruto_causacion), 0)
            : 0.0;
        $val_neto = $val_bruto - $descuento;
        $val_pagado = floatval($row['val_pagado'] ?? 0);
        $pendiente = $val_bruto - $val_pagado;

        $total_bruto += $val_bruto;
        $total_descuentos += $descuento;
        $total_neto += $val_neto;
        $total_pagado += $val_pagado;
        $total_pendiente += $pendiente;

        $xlsx->addRow([
            (string) ($row['no_causacion'] ?? ''),
            (string) ($row['fecha'] ?? ''),
            (string) ($row['tipo_doc'] ?? ''),
            (string) ($row['nit_tercero'] ?? ''),
            mb_strtoupper((string) ($row['nom_tercero'] ?? '')),
            mb_strtoupper((string) ($row['objeto'] ?? '')),
            (string) ($row['num_factura'] ?? ''),
            (string) ($row['cod_pptal'] ?? ''),
            round($val_bruto, 2),
            round($descuento, 2),
            round($val_neto, 2),
            round($val_pagado, 2),
            round($pendiente, 2),
        ]);
    }

    $xlsx->addRow([
        '', '', '', '', '', '', '', 'TOTALES:',
        round($total_bruto, 2),
        round($total_descuentos, 2),
        round($total_neto, 2),
        round($total_pagado, 2),
        round($total_pendiente, 2),
    ], XlsxStreamWriter::STYLE_BOLD);

    $xlsx->download('relacion_causaciones_pagar_' . date('Y-m-d_H-i-s') . '.xlsx');
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
