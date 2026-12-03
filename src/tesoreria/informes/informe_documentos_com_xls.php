<?php
session_start();
ini_set("memory_limit", "-1");
ini_set("max_execution_time", "0");
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}

include '../../../config/autoloader.php';
require_once dirname(__DIR__, 2) . '/common/php/clases/XlsxStreamWriter.php';

use Src\Common\Php\Clases\XlsxStreamWriter;

$cmd = \Config\Clases\Conexion::getConexion();
$id_vigencia = $_SESSION['id_vigencia'] ?? 0;
$vigencia = $_SESSION['vigencia'] ?? date('Y');

$id_ctb_doc = isset($_POST['id_doc']) ? intval($_POST['id_doc']) : 0;
if ($id_ctb_doc <= 0) {
    die("Debe seleccionar un tipo de documento.");
}

$id_manu = isset($_POST['id_manu']) ? trim($_POST['id_manu']) : '';
$option = isset($_POST['option']) ? intval($_POST['option']) : 0;
$fec_ini = isset($_POST['fec_ini']) ? trim($_POST['fec_ini']) : '';
$fec_fin = isset($_POST['fec_fin']) ? trim($_POST['fec_fin']) : '';
$causacion = isset($_POST['causacion']) ? trim($_POST['causacion']) : '';
$ccnit = isset($_POST['ccnit']) ? trim($_POST['ccnit']) : '';
$tercero = isset($_POST['tercero']) ? trim($_POST['tercero']) : '';
$valor = isset($_POST['valor']) ? trim($_POST['valor']) : '';
$estado = isset($_POST['estado']) ? strval($_POST['estado']) : '-1';
$anulados = isset($_POST['anulados']) ? intval($_POST['anulados']) : 0;

$nombreDoc = 'TESORERÍA';
$codDoc = '';
try {
    $sql = "SELECT `nombre`, `cod` FROM `ctb_fuente` WHERE `id_doc_fuente` = $id_ctb_doc";
    $rs = $cmd->query($sql);
    if ($rs) {
        $docInfo = $rs->fetch(PDO::FETCH_ASSOC);
        if (!empty($docInfo)) {
            $nombreDoc = $docInfo['nombre'] ?? 'TESORERÍA';
            $codDoc = $docInfo['cod'] ?? '';
        }
        $rs->closeCursor();
    }
} catch (PDOException $e) {
    // Mantener valor por defecto
}

$empresa = ['nombre' => '', 'nit' => '', 'dig_ver' => ''];
try {
    $sql = "SELECT `razon_social_ips` AS `nombre`, `nit_ips` AS `nit`, `dv` AS `dig_ver` FROM `tb_datos_ips` LIMIT 1";
    $rs = $cmd->query($sql);
    if ($rs) {
        $emp = $rs->fetch(PDO::FETCH_ASSOC);
        if ($emp) {
            $empresa = $emp;
        }
        $rs->closeCursor();
    }
} catch (PDOException $e) {
    // Mantener vacíos si falla
}

$date = new DateTime('now', new DateTimeZone('America/Bogota'));
$cleanDoc = preg_replace('/[^A-Za-z0-9_]/', '', str_replace(' ', '_', $nombreDoc));
$filename = "TES_" . $cleanDoc . "_" . $date->format('Ymd_His') . ".xlsx";
$nitEmpresa = ($empresa['nit'] ?? '') . ($empresa['dig_ver'] !== '' ? '-' . $empresa['dig_ver'] : '');
$tituloReporte = "MOVIMIENTOS DE TESORERÍA: " . mb_strtoupper($nombreDoc) . ($codDoc !== '' ? " ($codDoc)" : '');

try {
    if ($id_ctb_doc == 13) {
        $where = "";
        $filtros_aplicados = [];

        if (!empty($fec_ini) && !empty($fec_fin)) {
            $fec_ini_safe = addslashes($fec_ini);
            $fec_fin_safe = addslashes($fec_fin);
            $where .= " AND `tes_caja_const`.`fecha_ini` BETWEEN '$fec_ini_safe' AND '$fec_fin_safe'";
            $filtros_aplicados[] = "Fecha: $fec_ini a $fec_fin";
        }

        if (strlen($estado) > 0 && $estado != "-1") {
            $estado_int = intval($estado);
            $where .= " AND `tes_caja_const`.`estado` = $estado_int";
            $nom_est = $estado_int == 1 ? 'Abierto' : ($estado_int == 2 ? 'Cerrado' : ($estado_int == 0 ? 'Anulado' : $estado_int));
            $filtros_aplicados[] = "Estado: $nom_est";
        }

        $sql = "SELECT
                    `tes_caja_const`.`id_caja_const`
                    , `pto_actos_admin`.`nombre` AS `acto`
                    , `tes_caja_const`.`num_acto`
                    , `tes_caja_const`.`nombre_caja`
                    , `tes_caja_const`.`fecha_ini`
                    , `tes_caja_const`.`fecha_acto`
                    , `tes_caja_const`.`valor_total`
                    , `tes_caja_const`.`valor_minimo`
                    , `tes_caja_const`.`num_poliza`
                    , `tes_caja_const`.`porcentaje`
                    , `tes_caja_const`.`estado`
                FROM
                    `tes_caja_const`
                    INNER JOIN `pto_actos_admin`
                        ON (`tes_caja_const`.`id_tipo_acto` = `pto_actos_admin`.`id_acto`)
                WHERE (`tes_caja_const`.`fecha_ini` BETWEEN '$vigencia-01-01' AND '$vigencia-12-31' $where)
                ORDER BY `tes_caja_const`.`id_caja_const` DESC";
        $rs = $cmd->query($sql);
        $cajas = $rs ? $rs->fetchAll(PDO::FETCH_ASSOC) : [];
        if ($rs) {
            $rs->closeCursor();
        }
        $cmd = null;

        $xlsx = new XlsxStreamWriter('Caja Menor');
        $xlsx->setColumnWidths([
            0 => 22, // Acto
            1 => 14, // Num Acto
            2 => 34, // Nombre Caja
            3 => 13, // Inicia
            4 => 13, // Fecha Acto
            5 => 18, // Total
            6 => 18, // Minimo
            7 => 16, // Poliza
            8 => 10, // %
            9 => 12, // Estado
        ]);

        $xlsx->addRow(['ENTIDAD', mb_strtoupper((string) ($empresa['nombre'] ?? ''))], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow(['NIT', $nitEmpresa], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow(['REPORTE', $tituloReporte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow(['VIGENCIA', (string) $vigencia], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow(['FECHA REPORTE', $date->format('Y-m-d H:i:s')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        if (!empty($filtros_aplicados)) {
            $xlsx->addRow(['FILTROS', implode(' | ', $filtros_aplicados)], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        }
        $xlsx->addRow([]);

        $xlsx->addRow(['Acto', 'Num. Acto', 'Nombre Caja', 'Inicia', 'Fecha Acto', 'Total', 'Mínimo', 'Póliza', '%', 'Estado'], XlsxStreamWriter::STYLE_HEADER);

        $tot_total = 0.0;
        $tot_minimo = 0.0;
        foreach ($cajas as $c) {
            $v_total = floatval($c['valor_total']);
            $v_min = floatval($c['valor_minimo']);
            $tot_total += $v_total;
            $tot_minimo += $v_min;
            $estado_nom = $c['estado'] == 1 ? 'Abierto' : ($c['estado'] == 2 ? 'Cerrado' : ($c['estado'] == 0 ? 'Anulado' : (string) $c['estado']));

            $xlsx->addRow([
                (string) ($c['acto'] ?? ''),
                (string) ($c['num_acto'] ?? ''),
                (string) ($c['nombre_caja'] ?? ''),
                (string) ($c['fecha_ini'] ?? ''),
                (string) ($c['fecha_acto'] ?? ''),
                round($v_total, 2),
                round($v_min, 2),
                (string) ($c['num_poliza'] ?? ''),
                round(floatval($c['porcentaje'] ?? 0), 2),
                $estado_nom,
            ]);
        }
        $xlsx->addRow(['', '', '', '', 'TOTALES:', round($tot_total, 2), round($tot_minimo, 2), '', '', ''], XlsxStreamWriter::STYLE_BOLD);

        $xlsx->download($filename);
        exit;
    }

    // Demás documentos de tesorería (CEVA, etc.)
    $andwhere = '';
    $filtros_aplicados = [];

    if (!empty($id_manu)) {
        $id_manu_safe = addslashes($id_manu);
        if ($option == 0) {
            $andwhere .= " AND ctb_doc.id_manu LIKE '%$id_manu_safe%'";
            $filtros_aplicados[] = "No. Doc contiene: " . $id_manu;
        } else {
            $andwhere .= " AND ctb_doc.id_manu = '$id_manu_safe'";
            $filtros_aplicados[] = "No. Doc exacto: " . $id_manu;
        }
    }

    if (!empty($fec_ini) && !empty($fec_fin)) {
        $fec_ini_safe = addslashes($fec_ini);
        $fec_fin_safe = addslashes($fec_fin);
        $andwhere .= " AND ctb_doc.fecha BETWEEN '$fec_ini_safe' AND '$fec_fin_safe'";
        $filtros_aplicados[] = "Fecha: $fec_ini a $fec_fin";
    } elseif (!empty($fec_ini)) {
        $fec_ini_safe = addslashes($fec_ini);
        $andwhere .= " AND ctb_doc.fecha >= '$fec_ini_safe'";
        $filtros_aplicados[] = "Fecha desde: $fec_ini";
    } elseif (!empty($fec_fin)) {
        $fec_fin_safe = addslashes($fec_fin);
        $andwhere .= " AND ctb_doc.fecha <= '$fec_fin_safe'";
        $filtros_aplicados[] = "Fecha hasta: $fec_fin";
    }

    if (!empty($causacion)) {
        $causacion_safe = addslashes($causacion);
        $andwhere .= " AND EXISTS (SELECT 1 FROM `pto_pag_detalle`
                            INNER JOIN `pto_cop_detalle`
                                ON `pto_pag_detalle`.`id_pto_cop_det` = `pto_cop_detalle`.`id_pto_cop_det`
                            INNER JOIN `ctb_doc` AS `doc_causacion`
                                ON (`pto_cop_detalle`.`id_ctb_doc` = `doc_causacion`.`id_ctb_doc`)
                            WHERE `pto_pag_detalle`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`
                            AND `doc_causacion`.`id_manu` LIKE '%$causacion_safe%')";
        $filtros_aplicados[] = "Causación: " . $causacion;
    }

    if (!empty($ccnit)) {
        $ccnit_safe = addslashes($ccnit);
        $andwhere .= " AND tb_terceros.nit_tercero LIKE '%$ccnit_safe%'";
        $filtros_aplicados[] = "CC/Nit: " . $ccnit;
    }

    if (!empty($tercero)) {
        $tercero_safe = addslashes($tercero);
        $andwhere .= " AND tb_terceros.nom_tercero LIKE '%$tercero_safe%'";
        $filtros_aplicados[] = "Tercero: " . $tercero;
    }

    if ($valor !== '' && is_numeric($valor)) {
        $valor_num = floatval($valor);
        $andwhere .= " AND (SELECT SUM(`credito`) FROM `ctb_libaux` WHERE `ctb_libaux`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`) = $valor_num";
        $filtros_aplicados[] = "Valor: $" . number_format($valor_num, 2);
    }

    if (strlen($estado) > 0) {
        if ($estado == "-1") {
            $andwhere .= " AND ctb_doc.estado >= 0";
        } else {
            $estado_int = intval($estado);
            $andwhere .= " AND ctb_doc.estado = $estado_int";
            $nom_est = $estado_int == 1 ? 'Abierto' : ($estado_int == 2 ? 'Cerrado' : ($estado_int == 0 ? 'Anulado' : $estado_int));
            $filtros_aplicados[] = "Estado: $nom_est";
        }
    }

    $sql = "SELECT
                `ctb_doc`.`id_ctb_doc`
                , `ctb_doc`.`id_manu`
                , `ctb_doc`.`fecha`
                , `ctb_doc`.`detalle`
                , `ctb_doc`.`id_tercero`
                , `tb_terceros`.`nom_tercero`
                , `tb_terceros`.`nit_tercero`
                , `ctb_doc`.`estado`
                , `ctb_doc`.`id_tipo_doc`
                , `ctb_doc`.`id_vigencia`
                , `causaciones`.`id_manu` AS `causacion`
                , `ctb_referencia`.`nombre` AS `referencia`
                , IFNULL(`libaux`.`credito`, 0) AS `valor`
                , IFNULL(`libaux`.`diferencia`, 0) AS `diferencia`
            FROM
                `ctb_doc`
                LEFT JOIN `ctb_referencia`
                    ON (`ctb_doc`.`id_ref_ctb` = `ctb_referencia`.`id_ctb_referencia`)
                LEFT JOIN `tb_terceros`
                    ON (`ctb_doc`.`id_tercero` = `tb_terceros`.`id_tercero_api`)
                LEFT JOIN
                    (SELECT
                        `pto_pag_detalle`.`id_ctb_doc` AS `pag`
                        , GROUP_CONCAT(DISTINCT `ctb_doc`.`id_manu` ORDER BY `ctb_doc`.`id_manu` SEPARATOR ', ') AS `id_manu`
                    FROM
                        `pto_pag_detalle`
                        INNER JOIN `pto_cop_detalle`
                            ON `pto_pag_detalle`.`id_pto_cop_det` = `pto_cop_detalle`.`id_pto_cop_det`
                        INNER JOIN `ctb_doc`
                            ON (`pto_cop_detalle`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                    GROUP BY `pto_pag_detalle`.`id_ctb_doc`) AS `causaciones`
                    ON (`ctb_doc`.`id_ctb_doc` = `causaciones`.`pag`)
                LEFT JOIN
                    (SELECT
                        `id_ctb_doc`
                        , SUM(`debito`) AS `debito`
                        , SUM(`credito`) AS `credito`
                        , SUM(`debito` - `credito`) AS `diferencia`
                    FROM
                        `ctb_libaux`
                    GROUP BY `id_ctb_doc`) AS `libaux`
                    ON (`libaux`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
            WHERE (`ctb_doc`.`id_tipo_doc` = $id_ctb_doc AND `ctb_doc`.`id_vigencia` = $id_vigencia) $andwhere
            GROUP BY `ctb_doc`.`id_ctb_doc`
            ORDER BY `ctb_doc`.`fecha` DESC, `ctb_doc`.`id_manu` DESC";

    $rs = $cmd->query($sql);
    $documentos = $rs ? $rs->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($rs) {
        $rs->closeCursor();
    }
    $cmd = null;

    $xlsx = new XlsxStreamWriter('Documentos Tesorería');
    $xlsx->setColumnWidths([
        0 => 14, // Numero
        1 => 20, // Causacion
        2 => 13, // Fecha
        3 => 16, // CC / Nit
        4 => 36, // Tercero
        5 => 24, // Referencia
        6 => 55, // Detalle / Concepto
        7 => 18, // Valor
        8 => 12, // Estado
    ]);

    $xlsx->addRow(['ENTIDAD', mb_strtoupper((string) ($empresa['nombre'] ?? ''))], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nitEmpresa], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', $tituloReporte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['VIGENCIA', (string) $vigencia], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA REPORTE', $date->format('Y-m-d H:i:s')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    if (!empty($filtros_aplicados)) {
        $xlsx->addRow(['FILTROS', implode(' | ', $filtros_aplicados)], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    }
    $xlsx->addRow([]);

    $xlsx->addRow(['Número', 'Causación', 'Fecha', 'CC / Nit', 'Tercero', 'Referencia', 'Detalle / Concepto', 'Valor', 'Estado'], XlsxStreamWriter::STYLE_HEADER);

    $total_valor = 0.0;
    foreach ($documentos as $doc) {
        $fecha = date('Y-m-d', strtotime((string) $doc['fecha']));
        $valor_num = floatval($doc['valor']);
        $tercero_nom = !empty($doc['nom_tercero']) ? $doc['nom_tercero'] : '---';
        $ccnit_val = !empty($doc['nit_tercero']) ? (string) $doc['nit_tercero'] : '';
        $causacion_val = !empty($doc['causacion']) ? (string) $doc['causacion'] : '-';
        $referencia_val = !empty($doc['referencia']) ? (string) $doc['referencia'] : '-';

        if ($doc['estado'] == 0) {
            $estado_nom = 'Anulado';
        } elseif ($doc['estado'] == 1) {
            $estado_nom = 'Abierto';
        } elseif ($doc['estado'] == 2) {
            $estado_nom = 'Cerrado';
        } else {
            $estado_nom = '';
        }

        if ($doc['estado'] != 0) {
            $total_valor += $valor_num;
        }

        $xlsx->addRow([
            (string) ($doc['id_manu'] ?? ''),
            $causacion_val,
            $fecha,
            $ccnit_val,
            (string) $tercero_nom,
            $referencia_val,
            (string) ($doc['detalle'] ?? ''),
            round($valor_num, 2),
            $estado_nom,
        ]);
    }

    $xlsx->addRow(['', '', '', '', '', '', 'TOTAL:', round($total_valor, 2), ''], XlsxStreamWriter::STYLE_BOLD);

    $xlsx->download($filename);
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
