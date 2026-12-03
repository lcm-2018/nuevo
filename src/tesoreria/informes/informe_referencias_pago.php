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

$id_referencia = isset($_POST['referencia']) ? intval($_POST['referencia']) : 0;

function calcularDVRefPago($nit): string
{
    $nit = preg_replace('/\D/', '', strval($nit)) ?? '';
    if ($nit === '') {
        return '';
    }
    $vpri = [3, 7, 13, 17, 19, 23, 29, 37, 41, 43, 47, 53, 59, 67, 71];
    $x = 0;
    $z = strlen($nit);
    for ($i = 0; $i < $z && $i < count($vpri); $i++) {
        $y = intval(substr($nit, $i, 1));
        $x += ($y * $vpri[$z - 1 - $i]);
    }
    $y = $x % 11;
    return (string) (($y > 1) ? 11 - $y : $y);
}

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    $sql = "SELECT
                `ctb_doc`.`id_ctb_doc`
                , `ctb_doc`.`id_tercero`
                , `tb_terceros`.`nom_tercero`
                , `tb_terceros`.`nit_tercero`
                , `tb_tipos_documento`.`codigo_ne`
                , `ctb_doc`.`id_manu`
                , (SELECT GROUP_CONCAT(DISTINCT doc_causa.id_manu SEPARATOR ', ') 
                   FROM pto_pag_detalle 
                   INNER JOIN pto_cop_detalle ON pto_cop_detalle.id_pto_cop_det = pto_pag_detalle.id_pto_cop_det
                   INNER JOIN ctb_doc AS doc_causa ON doc_causa.id_ctb_doc = pto_cop_detalle.id_ctb_doc
                   WHERE pto_pag_detalle.id_ctb_doc = `ctb_doc`.`id_ctb_doc`) AS `num_causacion`
                , `tt`.`valor`
                , `cb`.`num_cuenta`
                , `cb`.`tipo_cuenta`
                , `b`.`cod_banco`
                , `b`.`nom_banco`
            FROM
                `ctb_doc`
                INNER JOIN `tb_terceros` 
                    ON (`ctb_doc`.`id_tercero` = `tb_terceros`.`id_tercero_api`)
                INNER JOIN `tb_tipos_documento` 
                    ON (`tb_terceros`.`tipo_doc` = `tb_tipos_documento`.`id_tipodoc`)
                INNER JOIN 
                    (SELECT
                        SUM(`credito`) AS `valor`
                        , `id_ctb_doc`
                    FROM
                        `ctb_libaux`
                    GROUP BY `id_ctb_doc`) AS `tt`
                        ON (`tt`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                LEFT JOIN (
                    SELECT `cb1`.*
                    FROM `ctt_cuenta_bancaria` AS `cb1`
                    INNER JOIN (
                        SELECT `id_tercero`, MAX(`id_cta`) AS `max_id_cta`
                        FROM `ctt_cuenta_bancaria`
                        GROUP BY `id_tercero`
                    ) AS `cb2` ON `cb1`.`id_tercero` = `cb2`.`id_tercero` AND `cb1`.`id_cta` = `cb2`.`max_id_cta`
                ) AS `cb`
                    ON (`cb`.`id_tercero` = `ctb_doc`.`id_tercero`)
                LEFT JOIN `tb_bancos` AS `b`
                    ON (`b`.`id_banco` = `cb`.`id_banco`)
            WHERE (`ctb_doc`.`id_ref` = $id_referencia AND `ctb_doc`.`estado` = 2 AND `ctb_doc`.`id_tipo_doc` = 4)";
    $res = $cmd->query($sql);
    $causaciones = $res ? $res->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($res) {
        $res->closeCursor();
    }
    unset($res);
    $cmd = null;

    $xlsx = new XlsxStreamWriter('Referencias de Pago');
    $xlsx->setColumnWidths([
        0  => 14, // No. de registro
        1  => 20, // No. Causacion
        2  => 18, // Identificacion
        3  => 36, // Nombre tercero
        4  => 18, // Tipo de identificacion
        5  => 22, // Producto de Destino
        6  => 28, // Nombre banco
        7  => 16, // Tipo de producto
        8  => 18, // Detalle tipo cuenta
        9  => 16, // Codigo del banco
        10 => 18, // Valor del traslado
        11 => 14, // No. Egreso
    ]);

    $xlsx->addRow([
        'No. de registro',
        'No. Causación',
        'Identificación',
        'Nombre tercero',
        'Tipo de identificación',
        'Producto de Destino',
        'Nombre banco',
        'Tipo de producto',
        'Detalle tipo cuenta',
        'Código del banco',
        'Valor del traslado',
        'No. Egreso',
    ], XlsxStreamWriter::STYLE_HEADER);

    $reg = 1;
    $total = 0.0;
    foreach ($causaciones as $c) {
        $producto = (string) ($c['num_cuenta'] ?? '');
        $banco = (string) ($c['nom_banco'] ?? '');
        $tipo_cuenta = (string) ($c['tipo_cuenta'] ?? '');
        $detalle_cuenta = $tipo_cuenta !== '' ? ($tipo_cuenta === 'Ahorros' ? 'A' : 'C') : '';
        $cod_banco = (string) ($c['cod_banco'] ?? '');
        $val = round(floatval($c['valor'] ?? 0), 2);
        $total += $val;

        $nom_tercero = preg_replace('/[^\p{L}\p{N}\s]/u', '', (string) ($c['nom_tercero'] ?? '')) ?? '';
        $nit_tercero = (string) ($c['nit_tercero'] ?? '');
        if ((string) ($c['codigo_ne'] ?? '') === '31') {
            $nit_tercero .= '-' . calcularDVRefPago($c['nit_tercero']);
        }

        $xlsx->addRow([
            (string) $reg,
            (string) ($c['num_causacion'] ?? ''),
            $nit_tercero,
            $nom_tercero,
            (string) ($c['codigo_ne'] ?? ''),
            $producto,
            $banco,
            $tipo_cuenta,
            $detalle_cuenta,
            $cod_banco,
            $val,
            (string) ($c['id_manu'] ?? ''),
        ]);
        $reg++;
    }

    $xlsx->addRow(['', '', '', '', '', '', '', '', '', 'TOTAL:', round($total, 2), ''], XlsxStreamWriter::STYLE_BOLD);

    $xlsx->download('Relacion_pagos_referencia_' . $id_referencia . '_' . date('Y-m-d_H-i-s') . '.xlsx');
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
