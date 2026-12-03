<?php
session_start();
ini_set("memory_limit", "-1");
ini_set("max_execution_time", "0");
if (!isset($_SESSION['user'])) {
    header('Location: ../../../../index.php');
    exit();
}

include '../../../../config/autoloader.php';
require_once dirname(__DIR__, 3) . '/common/php/clases/XlsxStreamWriter.php';

use Src\Common\Php\Clases\XlsxStreamWriter;

$fec_ini = isset($_POST['fec_ini']) && strlen(trim($_POST['fec_ini'])) > 0 ? trim($_POST['fec_ini']) : '2020-01-01';
$fec_fin = isset($_POST['fec_fin']) && strlen(trim($_POST['fec_fin'])) > 0 ? trim($_POST['fec_fin']) : '2050-12-31';

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    $rsEmp = $cmd->query('SELECT razon_social_ips, nit_ips, dv FROM tb_datos_ips LIMIT 1');
    $emp = $rsEmp ? $rsEmp->fetch(PDO::FETCH_ASSOC) : null;
    if ($rsEmp) {
        $rsEmp->closeCursor();
    }

    $sql = "SELECT
                DATE_FORMAT(ctb_doc.fecha, '%Y-%m-%d') AS fecha
                , ctb_doc.id_manu
                , tb_terceros.nit_tercero
                , tb_terceros.nom_tercero
                , ctb_doc.detalle
                , SUM(IFNULL(ctb_libaux.debito, 0)) AS causacion 
                , SUM(IFNULL(retencion.vr_retencion, 0)) AS retencion
                , (SUM(IFNULL(ctb_libaux.debito, 0)) - SUM(IFNULL(retencion.vr_retencion, 0))) AS neto
            FROM
                ctb_libaux
                INNER JOIN ctb_doc ON (ctb_libaux.id_ctb_doc = ctb_doc.id_ctb_doc)
                INNER JOIN tb_terceros ON (tb_terceros.id_tercero_api = ctb_libaux.id_tercero_api)
                LEFT JOIN (
                    SELECT id_ctb_doc, SUM(valor_retencion) AS vr_retencion
                    FROM ctb_causa_retencion
                    GROUP BY id_ctb_doc
                ) AS retencion ON (retencion.id_ctb_doc = ctb_doc.id_ctb_doc)
            WHERE ctb_doc.id_tipo_doc = 3
              AND ctb_libaux.debito > 0
              AND ctb_doc.fecha BETWEEN :fec_ini AND :fec_fin
            GROUP BY tb_terceros.nit_tercero
            ORDER BY ctb_doc.fecha";

    $rs = $cmd->prepare($sql);
    $rs->bindValue(':fec_ini', $fec_ini, PDO::PARAM_STR);
    $rs->bindValue(':fec_fin', $fec_fin, PDO::PARAM_STR);
    $rs->execute();

    $xlsx = new XlsxStreamWriter('Obligaciones por Pagar');
    $xlsx->setColumnWidths([
        0 => 13, // Fecha
        1 => 14, // Consecutivo
        2 => 16, // Nit tercero
        3 => 36, // Tercero
        4 => 55, // Detalle
        5 => 18, // Vr. Causado
        6 => 18, // Vr. Retencion
        7 => 18, // Vr. Neto
    ]);

    $nit = ($emp['nit_ips'] ?? '') . (!empty($emp['dv']) ? '-' . $emp['dv'] : '');
    $xlsx->addRow(['ENTIDAD', (string) ($emp['razon_social_ips'] ?? '')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', 'RELACIÓN DE OBLIGACIONES POR PAGAR (CAUSACIÓN)'], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIAL', $fec_ini], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA FINAL', $fec_fin], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow([]);

    $xlsx->addRow([
        'Fecha',
        'Consecutivo',
        'Nit tercero',
        'Tercero',
        'Detalle',
        'Vr. Causado',
        'Vr. Retención',
        'Vr. Neto',
    ], XlsxStreamWriter::STYLE_HEADER);

    $totCausado = 0.0;
    $totRetencion = 0.0;
    $totNeto = 0.0;

    while ($obj = $rs->fetch(PDO::FETCH_ASSOC)) {
        $caus = round((float) ($obj['causacion'] ?? 0), 2);
        $ret = round((float) ($obj['retencion'] ?? 0), 2);
        $neto = round((float) ($obj['neto'] ?? 0), 2);

        $totCausado += $caus;
        $totRetencion += $ret;
        $totNeto += $neto;

        $xlsx->addRow([
            (string) ($obj['fecha'] ?? ''),
            (string) ($obj['id_manu'] ?? ''),
            (string) ($obj['nit_tercero'] ?? ''),
            mb_strtoupper((string) ($obj['nom_tercero'] ?? '')),
            mb_strtoupper((string) ($obj['detalle'] ?? '')),
            $caus,
            $ret,
            $neto,
        ]);
    }
    $rs->closeCursor();
    unset($rs);
    $cmd = null;

    $xlsx->addRow([
        '', '', '', '', 'TOTALES:',
        round($totCausado, 2),
        round($totRetencion, 2),
        round($totNeto, 2),
    ], XlsxStreamWriter::STYLE_BOLD);

    $xlsx->download('relacion_obligaciones_pagar_' . date('Y-m-d_H-i-s') . '.xlsx');
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
