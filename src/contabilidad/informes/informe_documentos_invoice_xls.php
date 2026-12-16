<?php
session_start();
set_time_limit(5600);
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

// Filtros recibidos por POST
$cod_ctb_doc = isset($_POST['cod_doc']) ? trim($_POST['cod_doc']) : '';
if (empty($cod_ctb_doc)) {
    die("Debe seleccionar un tipo de documento.");
}

$cod_ctb_doc_safe = addslashes($cod_ctb_doc);
$id_manu = isset($_POST['id_manu']) ? trim($_POST['id_manu']) : '';
$option = isset($_POST['option']) ? intval($_POST['option']) : 0;
$fec_ini = isset($_POST['fec_ini']) ? trim($_POST['fec_ini']) : '';
$fec_fin = isset($_POST['fec_fin']) ? trim($_POST['fec_fin']) : '';
$rad = isset($_POST['rad']) ? trim($_POST['rad']) : '';
$tercero = isset($_POST['tercero']) ? trim($_POST['tercero']) : '';
$estado = isset($_POST['estado']) ? strval($_POST['estado']) : '-1';
$anulados = isset($_POST['anulados']) ? intval($_POST['anulados']) : 0;

// Filtros específicos
$andwhere = '';
$filtros_aplicados = [];

if (!empty($id_manu)) {
    $id_manu_safe = addslashes($id_manu);
    if ($option == 0) {
        $andwhere .= " AND ctb_doc.id_manu LIKE '%$id_manu_safe%'";
        $filtros_aplicados[] = "No. Doc contiene: " . htmlspecialchars($id_manu);
    } else {
        $andwhere .= " AND ctb_doc.id_manu = '$id_manu_safe'";
        $filtros_aplicados[] = "No. Doc exacto: " . htmlspecialchars($id_manu);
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

if (!empty($rad)) {
    $rad_safe = addslashes($rad);
    $andwhere .= " AND pto_rad.id_manu LIKE '%$rad_safe%'";
    $filtros_aplicados[] = "RAD: " . htmlspecialchars($rad);
}

if (!empty($tercero)) {
    $tercero_safe = addslashes($tercero);
    $andwhere .= " AND tb_terceros.nom_tercero LIKE '%$tercero_safe%'";
    $filtros_aplicados[] = "Tercero: " . htmlspecialchars($tercero);
}

if (strlen($estado) > 0) {
    if ($estado == "-1") {
        if ($anulados == 0) {
            $andwhere .= " AND ctb_doc.estado > 0";
        } else {
            $andwhere .= " AND ctb_doc.estado >= 0";
        }
    } else {
        $estado_int = intval($estado);
        $andwhere .= " AND ctb_doc.estado = $estado_int";
        $nom_est = $estado_int == 1 ? 'Abierto' : ($estado_int == 2 ? 'Cerrado' : ($estado_int == 0 ? 'Anulado' : $estado_int));
        $filtros_aplicados[] = "Estado: $nom_est";
    }
}

// Consultar nombre del tipo de documento
$nombreDoc = 'FACTURACION';
try {
    $sql = "SELECT `nombre`, `cod` FROM `ctb_fuente` WHERE `cod` = '$cod_ctb_doc_safe'";
    $rs = $cmd->query($sql);
    if ($rs) {
        $docInfo = $rs ? $rs->fetch(PDO::FETCH_ASSOC) : null;
        if (!empty($docInfo['nombre'])) {
            $nombreDoc = $docInfo['nombre'];
        }
    }
} catch (PDOException $e) {
    // Si falla dejamos el valor por defecto
}

// Consultar datos de la empresa
$empresa = ['nombre' => '', 'nit' => '', 'dig_ver' => ''];
try {
    $sql = "SELECT `razon_social_ips` AS `nombre`, `nit_ips` AS `nit`, `dv` AS `dig_ver` FROM `tb_datos_ips`";
    $rs = $cmd->query($sql);
    if ($rs) {
        $emp = $rs->fetch(PDO::FETCH_ASSOC);
        if ($emp) {
            $empresa = $emp;
        }
    }
} catch (PDOException $e) {
    // Si falla dejamos valores vacíos
}

// Consultar listado de documentos invoice
try {
    $sql = "SELECT
                `pto_rad`.`id_manu` AS `id_rad`
                , `ctb_doc`.`id_ctb_doc`
                , `ctb_doc`.`id_manu`
                , `ctb_doc`.`fecha`
                , `ctb_doc`.`detalle`
                , `ctb_doc`.`id_tercero`
                , `tb_terceros`.`nom_tercero`
                , `tb_terceros`.`nit_tercero`
                , `ctb_doc`.`estado`
                , `ctb_fuente`.`nombre` AS `tipo_doc`
                , `ctb_fuente`.`cod` AS `cod_doc`
                , IFNULL(`libaux`.`debito`, 0) AS `valor`
                , IFNULL(`libaux`.`diferencia`, 0) AS `diferencia`
            FROM
                `pto_rad`
                INNER JOIN `ctb_doc` 
                    ON (`ctb_doc`.`id_rad` = `pto_rad`.`id_pto_rad`)
                INNER JOIN `ctb_fuente` 
                    ON (`ctb_doc`.`id_tipo_doc` = `ctb_fuente`.`id_doc_fuente`)
                LEFT JOIN `tb_terceros` 
                    ON (`ctb_doc`.`id_tercero` = `tb_terceros`.`id_tercero_api`)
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
            WHERE (`ctb_fuente`.`cod` = '$cod_ctb_doc_safe' AND `ctb_doc`.`id_vigencia` = $id_vigencia) $andwhere
            GROUP BY `pto_rad`.`id_pto_rad`, `ctb_doc`.`id_ctb_doc`
            ORDER BY `ctb_doc`.`fecha` DESC, `ctb_doc`.`id_manu` DESC";
    $rs = $cmd->query($sql);
    $documentos = $rs ? $rs->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage();
    exit();
}

$date = new DateTime('now', new DateTimeZone('America/Bogota'));
$cleanDoc = preg_replace('/[^A-Za-z0-9_]/', '', str_replace(' ', '_', $nombreDoc));
$filename = "INVOICE_" . $cleanDoc . "_" . $date->format('Ymd_His') . ".xlsx";
$cmd = null;

$xlsx = new XlsxStreamWriter('Facturacion');
$xlsx->setColumnWidths([
    0 => 14, // Número
    1 => 14, // RAD
    2 => 13, // Fecha
    3 => 16, // CC / Nit
    4 => 36, // Tercero
    5 => 55, // Detalle / Concepto
    6 => 18, // Valor
    7 => 12, // Estado
]);

$nitEmpresa = ($empresa['nit'] ?? '') . ($empresa['dig_ver'] !== '' ? '-' . $empresa['dig_ver'] : '');
$tituloReporte = 'MOVIMIENTOS CONTABLES FACTURACIÓN: ' . mb_strtoupper((string) $nombreDoc) . " ($cod_ctb_doc)";
$xlsx->addRow(['ENTIDAD', mb_strtoupper((string) ($empresa['nombre'] ?? ''))], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
$xlsx->addRow(['NIT', $nitEmpresa], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
$xlsx->addRow(['REPORTE', $tituloReporte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
$xlsx->addRow(['VIGENCIA', (string) $vigencia], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
$xlsx->addRow(['FECHA REPORTE', $date->format('Y-m-d H:i:s')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
if (!empty($filtros_aplicados)) {
    $xlsx->addRow(['FILTROS', implode(' | ', array_map('html_entity_decode', $filtros_aplicados))], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
}
$xlsx->addRow([]);

$xlsx->addRow(['Número', 'RAD', 'Fecha', 'CC / Nit', 'Tercero', 'Detalle / Concepto', 'Valor', 'Estado'], XlsxStreamWriter::STYLE_HEADER);

$total_valor = 0.0;
if (!empty($documentos)) {
    foreach ($documentos as $doc) {
        $fecha = date('Y-m-d', strtotime($doc['fecha']));
        $valor_num = floatval($doc['valor']);
        $tercero_nom = !empty($doc['nom_tercero']) ? $doc['nom_tercero'] : '---';
        $ccnit_val = !empty($doc['nit_tercero']) ? $doc['nit_tercero'] : '';
        $rad_val = !empty($doc['id_rad']) ? $doc['id_rad'] : '-';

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
            (string) $rad_val,
            (string) $fecha,
            (string) $ccnit_val,
            (string) $tercero_nom,
            (string) ($doc['detalle'] ?? ''),
            round($valor_num, 2),
            (string) $estado_nom,
        ]);
    }
} else {
    $xlsx->addRow(['No se encontraron registros con los filtros aplicados.']);
}

$xlsx->addRow(['', '', '', '', '', 'TOTAL:', round($total_valor, 2), ''], XlsxStreamWriter::STYLE_BOLD);
$xlsx->download($filename);
exit();
