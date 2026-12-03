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

use Src\Common\Php\Clases\XlsxStreamWriter;

$fecha_inicial = isset($_POST['fec_ini']) && strlen(trim($_POST['fec_ini'])) > 0 ? trim($_POST['fec_ini']) : ($_SESSION['vigencia'] . '-01-01');
$fecha_corte   = isset($_POST['fec_fin']) && strlen(trim($_POST['fec_fin'])) > 0 ? trim($_POST['fec_fin']) : date('Y-m-d');
$xtercero      = 1;

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    $rsEmp = $cmd->query('SELECT razon_social_ips, nit_ips, dv FROM tb_datos_ips LIMIT 1');
    $emp = $rsEmp ? $rsEmp->fetch(PDO::FETCH_ASSOC) : null;
    if ($rsEmp) {
        $rsEmp->closeCursor();
    }

    $fecIniQuoted = $cmd->quote($fecha_inicial);
    $fecFinQuoted = $cmd->quote($fecha_corte);
    $where = $xtercero == 1 ? ", `t1`.`id_tercero_api`" : '';

    $sql = "SELECT 
                `ctb_pgcp`.`cuenta`
                , `ctb_pgcp`.`nombre`
                , `ctb_pgcp`.`tipo_dato` AS `tipo`
                , `t1`.`id_tercero_api`
                , SUM(`t1`.`debitoi`) AS `debitoi`
                , SUM(`t1`.`creditoi`) AS `creditoi`
                , SUM(`t1`.`debito`) AS `debito`
                , SUM(`t1`.`credito`) AS `credito`
                , `tb_terceros`.`nom_tercero`
                , `tb_terceros`.`nit_tercero`
            FROM
                (SELECT
                    `ctb_libaux`.`id_cuenta`
                    , `ctb_libaux`.`id_tercero_api`
                    , SUM(`ctb_libaux`.`debito`) AS `debitoi`
                    , SUM(`ctb_libaux`.`credito`) AS `creditoi`
                    , 0 AS `debito`
                    , 0 AS `credito`
                FROM
                    `ctb_libaux`
                    INNER JOIN `ctb_doc`
                        ON `ctb_libaux`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`
                    INNER JOIN `ctb_pgcp`
                        ON `ctb_libaux`.`id_cuenta` = `ctb_pgcp`.`id_pgcp`
                WHERE `ctb_doc`.`estado` = 2
                    AND ((SUBSTRING(`ctb_pgcp`.`cuenta`, 1, 4) IN ('1105') AND `ctb_doc`.`fecha` < $fecIniQuoted))
                GROUP BY `ctb_libaux`.`id_cuenta`, `ctb_libaux`.`id_tercero_api`
                UNION ALL 
                SELECT
                    `ctb_libaux`.`id_cuenta`
                    , `ctb_libaux`.`id_tercero_api`
                    , 0 AS `debitoi`
                    , 0 AS `creditoi`
                    , SUM(`ctb_libaux`.`debito`) AS `debito`
                    , SUM(`ctb_libaux`.`credito`) AS `credito`
                FROM
                    `ctb_libaux`
                    INNER JOIN `ctb_doc` 
                        ON (`ctb_libaux`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                    INNER JOIN `ctb_pgcp` 
                        ON (`ctb_libaux`.`id_cuenta` = `ctb_pgcp`.`id_pgcp`)
                WHERE (SUBSTRING(`ctb_pgcp`.`cuenta`, 1, 4) IN ('1105') AND `ctb_doc`.`fecha` BETWEEN $fecIniQuoted AND $fecFinQuoted AND `ctb_doc`.`estado` = 2)
                GROUP BY `ctb_libaux`.`id_cuenta`, `ctb_libaux`.`id_tercero_api`) AS `t1`
                INNER JOIN `ctb_pgcp`
                    ON `t1`.`id_cuenta` = `ctb_pgcp`.`id_pgcp`
                LEFT JOIN `tb_terceros`
                    ON (`t1`.`id_tercero_api` = `tb_terceros`.`id_tercero_api`)
            GROUP BY `t1`.`id_cuenta` $where
            ORDER BY `ctb_pgcp`.`cuenta` ASC";
    $res = $cmd->query($sql);
    $datos = $res ? $res->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($res) {
        $res->closeCursor();
    }
    unset($res);

    $sqlCtas = "SELECT `cuenta`, `nombre`, `id_pgcp`, `tipo_dato` FROM `ctb_pgcp` WHERE (`estado` = 1)";
    $resCtas = $cmd->query($sqlCtas);
    $cuentas = $resCtas ? $resCtas->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($resCtas) {
        $resCtas->closeCursor();
    }
    unset($resCtas);
    $cmd = null;

    $acum = [];
    foreach ($datos as $dato) {
        $cuenta = $dato['cuenta'];
        foreach ($cuentas as $c) {
            $idTer = $xtercero == 1 && $c['tipo_dato'] == 'D' ? '-' . $dato['id_tercero_api'] : '';
            if (($c['tipo_dato'] == 'M' && strpos($cuenta, $c['cuenta']) === 0) || ($c['tipo_dato'] != 'M' && $cuenta == $c['cuenta'])) {
                $cta = $c['cuenta'] . $idTer;
                if (!isset($acum[$c['cuenta']])) {
                    $acum[$cta] = [
                        'cuenta'   => $c['cuenta'],
                        'nombre'   => $c['nombre'],
                        'debitoi'  => 0,
                        'creditoi' => 0,
                        'debito'   => 0,
                        'credito'  => 0,
                        'tipo'     => $c['tipo_dato'],
                    ];
                }
                $acum[$cta]['debitoi']  += $dato['debitoi'];
                $acum[$cta]['creditoi'] += $dato['creditoi'];
                $acum[$cta]['debito']   += $dato['debito'];
                $acum[$cta]['credito']  += $dato['credito'];
                if ($xtercero == 1 && (substr($c['cuenta'], 0, 2) === "11") && $c['tipo_dato'] == 'D') {
                    $acum[$cta]['id_tercero_api'] = $dato['id_tercero_api'];
                    $acum[$cta]['nom_tercero'] = $dato['nom_tercero'];
                    $acum[$cta]['nit_tercero'] = $dato['nit_tercero'];
                }
            }
        }
    }

    $xlsx = new XlsxStreamWriter('Consolidado Terceros');
    $xlsx->setColumnWidths([
        0 => 16, // Cuenta
        1 => 40, // Nombre
        2 => 8,  // Tipo
        3 => 36, // Tercero
        4 => 16, // Nit
        5 => 18, // Inicial
        6 => 18, // Debito
        7 => 18, // Credito
        8 => 18, // Saldo Final
    ]);

    $nit = ($emp['nit_ips'] ?? '') . (!empty($emp['dv']) ? '-' . $emp['dv'] : '');
    $xlsx->addRow(['ENTIDAD', (string) ($emp['razon_social_ips'] ?? '')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', 'CONSOLIDADO POR TERCEROS (LIBRO MAYOR Y BALANCE)'], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIO', $fecha_inicial], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA FIN', $fecha_corte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow([]);

    $xlsx->addRow([
        'Cuenta',
        'Nombre',
        'Tipo',
        'Tercero',
        'Nit',
        'Inicial',
        'Débito',
        'Crédito',
        'Saldo Final',
    ], XlsxStreamWriter::STYLE_HEADER);

    foreach ($acum as $tp) {
        $nat1 = substr($tp['cuenta'], 0, 1);
        $nat2 = substr($tp['cuenta'], 0, 2);
        $naturaleza = 'D';
        if ($nat1 == '2' || $nat1 == '3' || $nat1 == '4' || $nat2 == '91' || $nat2 == '92' || $nat2 == '93' || $nat2 == '89') {
            $naturaleza = 'C';
        }
        if ($naturaleza === 'D') {
            $saldo_ini = $tp['debitoi'] - $tp['creditoi'];
            $saldo = $saldo_ini + $tp['debito'] - $tp['credito'];
        } else {
            $saldo_ini = $tp['creditoi'] - $tp['debitoi'];
            $saldo = $saldo_ini + $tp['credito'] - $tp['debito'];
        }

        $xlsx->addRow([
            (string) ($tp['cuenta'] ?? ''),
            (string) ($tp['nombre'] ?? ''),
            (string) ($tp['tipo'] ?? ''),
            mb_strtoupper((string) ($tp['nom_tercero'] ?? '')),
            (string) ($tp['nit_tercero'] ?? ''),
            round((float) $saldo_ini, 2),
            round((float) $tp['debito'], 2),
            round((float) $tp['credito'], 2),
            round((float) $saldo, 2),
        ]);
    }

    $xlsx->download('consolidado_por_terceros_' . date('Y-m-d_H-i-s') . '.xlsx');
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
