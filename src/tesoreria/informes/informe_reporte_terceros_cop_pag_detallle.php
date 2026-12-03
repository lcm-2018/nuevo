<?php
session_start();
ini_set("memory_limit", "-1");
ini_set("max_execution_time", "0");
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}

include '../../../config/autoloader.php';
include '../../financiero/consultas.php';
require_once dirname(__DIR__, 2) . '/common/php/clases/XlsxStreamWriter.php';

use Src\Common\Php\Clases\XlsxStreamWriter;

$vigencia      = $_SESSION['vigencia'];
$tercero_id    = isset($_POST['tercero']) ? intval($_POST['tercero']) : 0;
$fecha_inicial = isset($_POST['fecha_ini']) ? trim($_POST['fecha_ini']) : ($vigencia . '-01-01');
$fecha_final   = isset($_POST['fecha_fin']) ? trim($_POST['fecha_fin']) : date('Y-m-d');

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $fecIniQ = $cmd->quote($fecha_inicial);
    $fecFinQ = $cmd->quote($fecha_final);

    $sql = "SELECT
                `ctb_doc`.`fecha`
                , IF(`pto_documento_detalles`.`id_tercero_api`,`pto_documento_detalles`.`id_tercero_api`,`ctb_doc`.`id_tercero`) AS id_tercero
                , `ctb_doc`.`detalle`
                , `ctb_doc`.`id_manu`
                , `ctb_factura`.`num_doc`
                , `pto_documento_detalles`.`valor`
                , `pto_documento_detalles`.`rubro`
                , `ctb_doc`.`id_ctb_doc`
            FROM
                `ctb_factura`
                INNER JOIN `ctb_doc` 
                    ON (`ctb_factura`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                INNER JOIN `pto_documento_detalles` 
                    ON (`ctb_doc`.`id_ctb_doc` = `pto_documento_detalles`.`id_ctb_doc`)
            WHERE (`ctb_doc`.`fecha` BETWEEN $fecIniQ AND $fecFinQ
                AND (`ctb_doc`.`tipo_doc` ='NCXP' OR `ctb_doc`.`tipo_doc` ='CNOM') AND
                IF(`pto_documento_detalles`.`id_tercero_api`,`pto_documento_detalles`.`id_tercero_api`,`ctb_doc`.`id_tercero`) = $tercero_id
                )";
    $res = $cmd->query($sql);
    $causaciones = $res ? $res->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($res) {
        $res->closeCursor();
    }
    unset($res);

    $resEmp = $cmd->query("SELECT `razon_social_ips` AS `nombre`, `nit_ips` AS `nit`, `dv` AS `dig_ver` FROM `tb_datos_ips` LIMIT 1");
    $empresa = $resEmp ? $resEmp->fetch(PDO::FETCH_ASSOC) : ['nombre' => '', 'nit' => '', 'dig_ver' => ''];
    if ($resEmp) {
        $resEmp->closeCursor();
    }

    $xlsx = new XlsxStreamWriter('Tercero Causación y Pagos');
    $xlsx->setColumnWidths([
        0  => 14, // Fecha causacion
        1  => 14, // No causacion
        2  => 36, // Tercero
        3  => 16, // cc/nit
        4  => 48, // Concepto
        5  => 28, // Banco
        6  => 20, // Cuenta bancaria
        7  => 16, // No Factura
        8  => 22, // Rubro
        9  => 18, // Valor bruto
        10 => 18, // Descuentos
        11 => 18, // Valor a pagar
        12 => 18, // Valor pagado
        13 => 18, // Saldo por pagar
    ]);

    $nit = ($empresa['nit'] ?? '') . (!empty($empresa['dig_ver']) ? '-' . $empresa['dig_ver'] : '');
    $xlsx->addRow(['ENTIDAD', (string) ($empresa['nombre'] ?? '')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', 'RELACION DE TERCEROS CON CAUSACION Y PAGOS'], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIAL', $fecha_inicial], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA FINAL', $fecha_final], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow([]);

    $xlsx->addRow([
        'Fecha causación',
        'No causación',
        'Tercero',
        'cc/nit',
        'Concepto',
        'Banco',
        'Cuenta bancaria',
        'No Factura',
        'Rubro',
        'Valor bruto',
        'Descuentos',
        'Valor a pagar',
        'Valor pagado',
        'Saldo por pagar',
    ], XlsxStreamWriter::STYLE_HEADER);

    $cacheTerceros = [];
    $totBruto = 0.0;
    $totDesc  = 0.0;
    $totNeto  = 0.0;
    $totPag   = 0.0;
    $totCxp   = 0.0;

    foreach ($causaciones as $rp) {
        $idTer = (int) ($rp['id_tercero'] ?? 0);
        if (!isset($cacheTerceros[$idTer])) {
            $url = $api . 'terceros/datos/res/datos/id/' . $idTer;
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            $res_api = curl_exec($ch);
            curl_close($ch);
            $dat_ter = is_string($res_api) && $res_api !== '' ? json_decode($res_api, true) : [];
            $tercero = '';
            $ccnit = '';
            if (!empty($dat_ter[0])) {
                $tercero = trim(($dat_ter[0]['apellido1'] ?? '') . ' ' . ($dat_ter[0]['apellido2'] ?? '') . ' ' . ($dat_ter[0]['nombre1'] ?? '') . ' ' . ($dat_ter[0]['nombre2'] ?? '') . ' ' . ($dat_ter[0]['razon_social'] ?? ''));
                $ccnit = (string) ($dat_ter[0]['cc_nit'] ?? '');
            }
            $cacheTerceros[$idTer] = ['nom' => $tercero, 'nit' => $ccnit];
        }
        $tercero = $cacheTerceros[$idTer]['nom'];
        $ccnit   = $cacheTerceros[$idTer]['nit'];

        $fecha = date('Y-m-d', strtotime((string) $rp['fecha']));
        $idCtbDoc = intval($rp['id_ctb_doc']);
        $rubroQ = $cmd->quote((string) $rp['rubro']);

        $sqlPag = "SELECT
                    SUM(`pto_documento_detalles`.`valor`) as pagado
                FROM
                    `pto_documento_detalles`
                    INNER JOIN `ctb_doc` 
                        ON (`pto_documento_detalles`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                WHERE (`pto_documento_detalles`.`id_ctb_cop` = $idCtbDoc
                    AND `pto_documento_detalles`.`rubro` = $rubroQ
                    AND `ctb_doc`.`fecha` <= $fecFinQ)";
        $resPag = $cmd->query($sqlPag);
        $pago = $resPag ? $resPag->fetch(PDO::FETCH_ASSOC) : null;
        if ($resPag) {
            $resPag->closeCursor();
        }
        $pagos = floatval($pago['pagado'] ?? 0);

        $sqlCta = "SELECT
                    `tes_cuentas`.`numero`,
                    CONCAT(`tb_bancos`.`cod_banco`, ' - ', `tb_bancos`.`nom_banco`) AS banco
                FROM
                    `tes_cuentas`
                    INNER JOIN `tb_bancos` 
                        ON (`tes_cuentas`.`id_banco` = `tb_bancos`.`id_banco`)
                    INNER JOIN `tes_detalle_pago` 
                        ON (`tes_detalle_pago`.`id_tes_cuenta` = `tes_cuentas`.`id_tes_cuenta`)
                WHERE (`tes_detalle_pago`.`id_ctb_pag` = $idCtbDoc)";
        $resCta = $cmd->query($sqlCta);
        $cuenta = $resCta ? $resCta->fetch(PDO::FETCH_ASSOC) : null;
        if ($resCta) {
            $resCta->closeCursor();
        }

        $sqlRet = "SELECT SUM(`ctb_causa_retencion`.`valor_retencion`) as retenido
                FROM `ctb_causa_retencion`
                INNER JOIN `ctb_doc` ON (`ctb_causa_retencion`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                WHERE `ctb_causa_retencion`.`id_ctb_doc` = $idCtbDoc
                GROUP BY `ctb_causa_retencion`.`id_ctb_doc`";
        $resRet = $cmd->query($sqlRet);
        $reten = $resRet ? $resRet->fetch(PDO::FETCH_ASSOC) : null;
        if ($resRet) {
            $resRet->closeCursor();
        }
        $retenido = floatval($reten['retenido'] ?? 0);

        $sqlTot = "SELECT SUM(`valor`) as total_pago
                FROM `pto_documento_detalles`
                WHERE `id_ctb_doc` = $idCtbDoc AND `tipo_mov` = 'COP'
                GROUP BY `id_ctb_doc`";
        $resTot = $cmd->query($sqlTot);
        $pago_total = $resTot ? $resTot->fetch(PDO::FETCH_ASSOC) : null;
        if ($resTot) {
            $resTot->closeCursor();
        }
        $pago_total_val = floatval($pago_total['total_pago'] ?? 0);

        $valBruto = floatval($rp['valor'] ?? 0);
        $val_retenido = ($pago_total_val > 0) ? round($retenido * ($valBruto / $pago_total_val), 0) : 0.0;
        $val_neto = $valBruto - $val_retenido;
        if ($pagos > 0) {
            $pagos = $pagos - $val_retenido;
            $cta_banco = (string) ($cuenta['numero'] ?? '');
            $nom_banco = (string) ($cuenta['banco'] ?? '');
        } else {
            $pagos = 0.0;
            $cta_banco = '';
            $nom_banco = '';
        }
        $cxp = $val_neto - $pagos;

        $totBruto += $valBruto;
        $totDesc  += $val_retenido;
        $totNeto  += $val_neto;
        $totPag   += $pagos;
        $totCxp   += $cxp;

        $xlsx->addRow([
            $fecha,
            (string) ($rp['id_manu'] ?? ''),
            $tercero,
            $ccnit,
            (string) ($rp['detalle'] ?? ''),
            $nom_banco,
            $cta_banco,
            (string) ($rp['num_doc'] ?? ''),
            (string) ($rp['rubro'] ?? ''),
            round($valBruto, 2),
            round($val_retenido, 2),
            round($val_neto, 2),
            round($pagos, 2),
            round($cxp, 2),
        ]);
    }
    $cmd = null;

    $xlsx->addRow([
        '', '', '', '', '', '', '', '', 'TOTALES:',
        round($totBruto, 2),
        round($totDesc, 2),
        round($totNeto, 2),
        round($totPag, 2),
        round($totCxp, 2),
    ], XlsxStreamWriter::STYLE_BOLD);

    $xlsx->download('Relacion_tercero_causacion_pago_' . date('Y-m-d_H-i-s') . '.xlsx');
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
