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

$fecha_inicial   = isset($_POST['fecha_inicial']) ? trim($_POST['fecha_inicial']) : ($_SESSION['vigencia'] . '-01-01');
$fecha_corte     = isset($_POST['fecha_final']) ? trim($_POST['fecha_final']) : date('Y-m-d');
$inicio          = $_SESSION['vigencia'] . '-01-01';
$incluye_cartera = isset($_POST['incluye_cartera']) ? intval($_POST['incluye_cartera']) : 0;

$like_cuentas = "(`ctb_pgcp`.`cuenta` LIKE '11%'";
if ($incluye_cartera == 1) {
    $like_cuentas .= " OR `ctb_pgcp`.`cuenta` LIKE '13%'";
}
$like_cuentas .= ")";

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $fecIniQ = $cmd->quote($fecha_inicial);
    $fecFinQ = $cmd->quote($fecha_corte);
    $iniQ    = $cmd->quote($inicio);

    $sql = "SELECT
                `ctb_libaux`.`id_cuenta`
                , `ctb_pgcp`.`cuenta`
                , `ctb_pgcp`.`nombre`
                , `ctb_pgcp`.`tipo_dato`  AS `tipo`
                , `tes_cuentas`.`nombre`  AS `fuente`
                , SUM(CASE WHEN `ctb_doc`.`fecha` >= $iniQ
                           AND `ctb_doc`.`fecha`  <  $fecIniQ
                      THEN `ctb_libaux`.`debito`  ELSE 0 END) AS `debitoi`
                , SUM(CASE WHEN `ctb_doc`.`fecha` >= $iniQ
                           AND `ctb_doc`.`fecha`  <  $fecIniQ
                      THEN `ctb_libaux`.`credito` ELSE 0 END) AS `creditoi`
                , SUM(CASE WHEN `ctb_doc`.`fecha` BETWEEN $fecIniQ AND $fecFinQ
                      THEN `ctb_libaux`.`debito`  ELSE 0 END) AS `debito`
                , SUM(CASE WHEN `ctb_doc`.`fecha` BETWEEN $fecIniQ AND $fecFinQ
                      THEN `ctb_libaux`.`credito` ELSE 0 END) AS `credito`
            FROM
                `ctb_libaux`
                INNER JOIN `ctb_doc`
                    ON `ctb_libaux`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`
                INNER JOIN `ctb_pgcp`
                    ON `ctb_libaux`.`id_cuenta` = `ctb_pgcp`.`id_pgcp`
                LEFT JOIN `tes_cuentas`
                    ON `tes_cuentas`.`id_cuenta` = `ctb_pgcp`.`id_pgcp`
            WHERE `ctb_doc`.`estado` = 2
              AND `ctb_doc`.`fecha` BETWEEN $iniQ AND $fecFinQ
              AND $like_cuentas
            GROUP BY `ctb_libaux`.`id_cuenta`
            ORDER BY `ctb_pgcp`.`cuenta` ASC";

    $res   = $cmd->query($sql);
    $datos = $res ? $res->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($res) {
        $res->closeCursor();
    }
    unset($res);

    $acum = [];
    foreach ($datos as $dato) {
        $cta = $dato['cuenta'];
        if (!isset($acum[$cta])) {
            $acum[$cta] = [
                'cuenta'   => $dato['cuenta'],
                'nombre'   => $dato['nombre'],
                'tipo'     => $dato['tipo'],
                'fuente'   => $dato['fuente'] ?? '',
                'debitoi'  => 0,
                'creditoi' => 0,
                'debito'   => 0,
                'credito'  => 0,
            ];
        }
        $acum[$cta]['debitoi']  += $dato['debitoi'];
        $acum[$cta]['creditoi'] += $dato['creditoi'];
        $acum[$cta]['debito']   += $dato['debito'];
        $acum[$cta]['credito']  += $dato['credito'];
    }
    ksort($acum, SORT_STRING);

    $sql_pendientes = "SELECT 
            `ctb_pgcp`.`cuenta`,
            `ctb_pgcp`.`nombre` AS `nombre_cuenta`,
            `tb_terceros`.`nom_tercero` AS `nombre_tercero`,
            `tb_terceros`.`nit_tercero` AS `nit_tercero`,
            `ctb_doc`.`id_manu` AS `causacion_numero`,
            `ctb_doc`.`fecha` AS `fecha_causacion`,
            SUM(`ctb_libaux`.`credito` - `ctb_libaux`.`debito`) AS `causado`,
            (
                SELECT SUM(aux_pag.`debito` - aux_pag.`credito`) 
                FROM `pto_pag_detalle` pag 
                INNER JOIN `ctb_doc` doc_pag ON pag.`id_ctb_doc` = doc_pag.`id_ctb_doc` 
                INNER JOIN `ctb_libaux` aux_pag ON doc_pag.`id_ctb_doc` = aux_pag.`id_ctb_doc` 
                WHERE pag.`id_pto_cop_det` = `pto_cop_detalle`.`id_pto_cop_det` 
                  AND doc_pag.`estado` = 2 
                  AND aux_pag.`id_cuenta` = `ctb_pgcp`.`id_pgcp`
            ) AS `pagado`
        FROM `pto_cop_detalle`
        INNER JOIN `ctb_doc` ON `pto_cop_detalle`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`
        INNER JOIN `ctb_libaux` ON `ctb_doc`.`id_ctb_doc` = `ctb_libaux`.`id_ctb_doc`
        INNER JOIN `ctb_pgcp` ON `ctb_libaux`.`id_cuenta` = `ctb_pgcp`.`id_pgcp`
        LEFT JOIN `tb_terceros` ON `ctb_doc`.`id_tercero` = `tb_terceros`.`id_tercero_api`
        WHERE `ctb_doc`.`fecha` BETWEEN $fecIniQ AND $fecFinQ
          AND `ctb_doc`.`estado` = 2
          AND `ctb_pgcp`.`cuenta` LIKE '2%'
        GROUP BY 
            `pto_cop_detalle`.`id_pto_cop_det`, 
            `ctb_doc`.`id_manu`, 
            `ctb_pgcp`.`id_pgcp`,
            `tb_terceros`.`nom_tercero`,
            `tb_terceros`.`nit_tercero`,
            `ctb_doc`.`fecha`,
            `ctb_pgcp`.`cuenta`,
            `ctb_pgcp`.`nombre`
        HAVING (`causado` - IFNULL(`pagado`, 0)) > 0
        ORDER BY `tb_terceros`.`nom_tercero`, `ctb_doc`.`fecha`";

    $res_pendientes = $cmd->query($sql_pendientes);
    $datos_pendientes = $res_pendientes ? $res_pendientes->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($res_pendientes) {
        $res_pendientes->closeCursor();
    }
    unset($res_pendientes);

    $res_emp = $cmd->query("SELECT `razon_social_ips` AS `nombre`, `nit_ips` AS `nit`, `dv` AS `dig_ver` FROM `tb_datos_ips` LIMIT 1");
    $empresa = $res_emp ? $res_emp->fetch(PDO::FETCH_ASSOC) : ['nombre' => '', 'nit' => '', 'dig_ver' => ''];
    if ($res_emp) {
        $res_emp->closeCursor();
    }
    $cmd = null;

    $nom_informe = "ESTADO DE SITUACIÓN DE TESORERÍA" . ($incluye_cartera ? " (Incluye Cartera)" : "");
    $nit = ($empresa['nit'] ?? '') . (!empty($empresa['dig_ver']) ? '-' . $empresa['dig_ver'] : '');

    $xlsx = new XlsxStreamWriter('Saldos Cuentas');
    $xlsx->setColumnWidths([
        0 => 16, // Cuenta
        1 => 42, // Nombre
        2 => 8,  // Tipo
        3 => 32, // Fuente
        4 => 18, // Saldo Final
    ]);

    $xlsx->addRow(['ENTIDAD', (string) ($empresa['nombre'] ?? '')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', $nom_informe], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIO', $fecha_inicial], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA FIN', $fecha_corte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow([]);

    $xlsx->addRow(['Cuenta', 'Nombre', 'Tipo', 'Fuente', 'Saldo Final'], XlsxStreamWriter::STYLE_HEADER);

    $total_saldos = 0.0;
    foreach ($acum as $tp) {
        $saldo = round(($tp['debitoi'] - $tp['creditoi']) + ($tp['debito'] - $tp['credito']), 2);
        if (($tp['tipo'] ?? '') === 'D') {
            $total_saldos += $saldo;
        }
        $xlsx->addRow([
            (string) ($tp['cuenta'] ?? ''),
            (string) ($tp['nombre'] ?? ''),
            (string) ($tp['tipo'] ?? ''),
            (string) ($tp['fuente'] ?? ''),
            $saldo,
        ]);
    }
    $xlsx->addRow(['', '', '', 'TOTAL SALDOS (DETALLE):', round($total_saldos, 2)], XlsxStreamWriter::STYLE_BOLD);

    // Segunda hoja: Valores pendientes por pagar por tercero
    $xlsx->addSheet('Pendientes por Pagar', [
        0 => 36, // Tercero
        1 => 16, // CC / NIT
        2 => 16, // No. Causacion
        3 => 16, // Fecha Causacion
        4 => 16, // Cuenta
        5 => 40, // Nombre Cuenta
        6 => 18, // Saldo
    ]);

    $xlsx->addRow(['ENTIDAD', (string) ($empresa['nombre'] ?? '')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', 'VALORES PENDIENTES POR PAGAR POR TERCERO'], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIO', $fecha_inicial], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA FIN', $fecha_corte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow([]);

    $xlsx->addRow(['Tercero', 'CC / NIT', 'No. Causación', 'Fecha Causación', 'Cuenta', 'Nombre Cuenta', 'Saldo'], XlsxStreamWriter::STYLE_HEADER);

    $total_pendiente = 0.0;
    foreach ($datos_pendientes as $dp) {
        $saldo = round(floatval($dp['causado'] ?? 0) - floatval($dp['pagado'] ?? 0), 2);
        if ($saldo > 0) {
            $total_pendiente += $saldo;
            $xlsx->addRow([
                mb_strtoupper((string) ($dp['nombre_tercero'] ?? '')),
                (string) ($dp['nit_tercero'] ?? ''),
                (string) ($dp['causacion_numero'] ?? ''),
                date('Y-m-d', strtotime((string) $dp['fecha_causacion'])),
                (string) ($dp['cuenta'] ?? ''),
                (string) ($dp['nombre_cuenta'] ?? ''),
                $saldo,
            ]);
        }
    }
    $xlsx->addRow(['', '', '', '', '', 'TOTAL PENDIENTE:', round($total_pendiente, 2)], XlsxStreamWriter::STYLE_BOLD);

    $xlsx->download('Estado_Situacion_Tesoreria_' . date('Y-m-d_H-i-s') . '.xlsx');
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
