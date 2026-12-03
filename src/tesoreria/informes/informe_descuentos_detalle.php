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

$fecha_inicial = isset($_POST['fecha_inicial']) ? trim($_POST['fecha_inicial']) : ($_SESSION['vigencia'] . '-01-01');
$fecha_corte   = isset($_POST['fecha_final']) ? trim($_POST['fecha_final']) : date('Y-m-d');

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $fecIniQ = $cmd->quote($fecha_inicial);
    $fecFinQ = $cmd->quote($fecha_corte);

    $sql_egresos_periodo = "SELECT DISTINCT `pag`.`id_pto_cop_det`
        FROM `pto_pag_detalle` AS `pag`
        INNER JOIN `ctb_doc` AS `doc_egreso` ON `pag`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`
        WHERE `doc_egreso`.`estado` = 2
          AND `doc_egreso`.`id_tipo_doc` = 4
          AND `doc_egreso`.`fecha` BETWEEN $fecIniQ AND $fecFinQ";

    $res = $cmd->query($sql_egresos_periodo);
    $cop_periodo = $res ? $res->fetchAll(PDO::FETCH_COLUMN) : [];
    if ($res) {
        $res->closeCursor();
    }

    $bancos_resumen = [];
    $totales_banco = [];

    if (!empty($cop_periodo)) {
        $in_cop = implode(',', array_map('intval', $cop_periodo));

        $sql_todos_pagos = "SELECT
                `pag`.`id_pto_pag_det`,
                `pag`.`id_pto_cop_det`,
                `pag`.`id_ctb_doc` AS `id_egreso`,
                `doc_egreso`.`fecha` AS `fecha_egreso`,
                (`pag`.`valor` - IFNULL(`pag`.`valor_liberado`,0)) AS `valor_pago`,
                `cop`.`id_ctb_doc` AS `id_causacion`,
                (`cop`.`valor` - IFNULL(`cop`.`valor_liberado`,0)) AS `valor_causacion`
            FROM `pto_pag_detalle` AS `pag`
            INNER JOIN `ctb_doc` AS `doc_egreso` ON `pag`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`
            INNER JOIN `pto_cop_detalle` AS `cop` ON `pag`.`id_pto_cop_det` = `cop`.`id_pto_cop_det`
            WHERE `pag`.`id_pto_cop_det` IN ($in_cop)
              AND `doc_egreso`.`estado` = 2
            ORDER BY `pag`.`id_pto_cop_det`, `doc_egreso`.`fecha` ASC, `pag`.`id_pto_pag_det` ASC";

        $res = $cmd->query($sql_todos_pagos);
        $todos_pagos = $res ? $res->fetchAll(PDO::FETCH_ASSOC) : [];
        if ($res) {
            $res->closeCursor();
        }

        $id_causaciones = array_unique(array_column($todos_pagos, 'id_causacion'));
        $descuentos_causacion = [];
        if (!empty($id_causaciones)) {
            $in_causaciones = implode(',', array_map('intval', $id_causaciones));
            $sql_desc = "SELECT
                    `la`.`id_ctb_doc` AS `id_causacion`,
                    `pg`.`cuenta`,
                    `pg`.`nombre`,
                    SUM(`la`.`credito`) AS `valor_descuento`
                FROM `ctb_libaux` AS `la`
                INNER JOIN `ctb_pgcp` AS `pg` ON `la`.`id_cuenta` = `pg`.`id_pgcp`
                WHERE `la`.`id_ctb_doc` IN ($in_causaciones)
                  AND `la`.`credito` > 0
                  AND (`la`.`ref` IS NULL OR `la`.`ref` = 0)
                GROUP BY `la`.`id_ctb_doc`, `pg`.`cuenta`, `pg`.`nombre`";
            $res = $cmd->query($sql_desc);
            $filas_desc = $res ? $res->fetchAll(PDO::FETCH_ASSOC) : [];
            if ($res) {
                $res->closeCursor();
            }

            foreach ($filas_desc as $f) {
                $idc = $f['id_causacion'];
                $descuentos_causacion[$idc][] = [
                    'concepto' => $f['nombre'],
                    'cuenta'   => $f['cuenta'],
                    'valor'    => floatval($f['valor_descuento']),
                ];
            }
        }

        $id_egresos_periodo = [];
        foreach ($todos_pagos as $p) {
            if ($p['fecha_egreso'] >= $fecha_inicial && $p['fecha_egreso'] <= $fecha_corte) {
                $id_egresos_periodo[] = $p['id_egreso'];
            }
        }
        $id_egresos_periodo = array_unique($id_egresos_periodo);

        $bancos_pago = [];
        if (!empty($id_egresos_periodo)) {
            $in_egresos = implode(',', array_map('intval', $id_egresos_periodo));
            $sql_bancos = "SELECT
                    `dp`.`id_ctb_doc` AS `id_egreso`,
                    `cta`.`numero` AS `cta_bancaria`,
                    `cta`.`nombre` AS `nom_banco`
                FROM `tes_detalle_pago` AS `dp`
                INNER JOIN `tes_cuentas` AS `cta` ON `dp`.`id_tes_cuenta` = `cta`.`id_tes_cuenta`
                WHERE `dp`.`id_ctb_doc` IN ($in_egresos)";
            $res = $cmd->query($sql_bancos);
            $filas_bancos = $res ? $res->fetchAll(PDO::FETCH_ASSOC) : [];
            if ($res) {
                $res->closeCursor();
            }

            foreach ($filas_bancos as $fb) {
                $bancos_pago[$fb['id_egreso']] = $fb['nom_banco'] . ' - ' . $fb['cta_bancaria'];
            }
        }

        $pagos_por_cop = [];
        foreach ($todos_pagos as $p) {
            $pagos_por_cop[$p['id_pto_cop_det']][] = $p;
        }

        foreach ($pagos_por_cop as $pagos) {
            $valor_causacion = floatval($pagos[0]['valor_causacion']);
            $id_causacion = $pagos[0]['id_causacion'];
            $acumulado_pago = 0;
            $descuentos_asignados = [];
            $lista_desc = $descuentos_causacion[$id_causacion] ?? [];

            foreach ($pagos as $pago) {
                $val_pago = floatval($pago['valor_pago']);
                $acumulado_pago += $val_pago;
                $es_ultimo_pago = ($acumulado_pago >= $valor_causacion - 0.01);
                $en_periodo = ($pago['fecha_egreso'] >= $fecha_inicial && $pago['fecha_egreso'] <= $fecha_corte);

                $id_egr = $pago['id_egreso'];
                $banco = $bancos_pago[$id_egr] ?? 'Otras cuentas';

                foreach ($lista_desc as $desc) {
                    $clave_concepto = $desc['concepto'];
                    $valor_total_desc = $desc['valor'];
                    $ya_asignado = $descuentos_asignados[$clave_concepto] ?? 0;

                    $descuento_pago = 0;
                    if ($valor_causacion > 0) {
                        if ($es_ultimo_pago) {
                            $descuento_pago = $valor_total_desc - $ya_asignado;
                        } else {
                            $descuento_pago = round($valor_total_desc * ($val_pago / $valor_causacion), 2);
                        }
                    }

                    $descuentos_asignados[$clave_concepto] = ($descuentos_asignados[$clave_concepto] ?? 0) + $descuento_pago;

                    if ($en_periodo && $descuento_pago != 0) {
                        $bancos_resumen[$banco][$clave_concepto] = ($bancos_resumen[$banco][$clave_concepto] ?? 0) + $descuento_pago;
                        $totales_banco[$banco] = ($totales_banco[$banco] ?? 0) + $descuento_pago;
                    }
                }
            }
        }
    }

    ksort($bancos_resumen);
    if (isset($bancos_resumen['Otras cuentas'])) {
        $otras = $bancos_resumen['Otras cuentas'];
        unset($bancos_resumen['Otras cuentas']);
        $bancos_resumen['Otras cuentas'] = $otras;
    }

    $res_emp = $cmd->query("SELECT `razon_social_ips` AS `nombre`, `nit_ips` AS `nit`, `dv` AS `dig_ver` FROM `tb_datos_ips` LIMIT 1");
    $empresa = $res_emp ? $res_emp->fetch(PDO::FETCH_ASSOC) : ['nombre' => '', 'nit' => '', 'dig_ver' => ''];
    if ($res_emp) {
        $res_emp->closeCursor();
    }
    $cmd = null;

    $nit = ($empresa['nit'] ?? '') . (!empty($empresa['dig_ver']) ? '-' . $empresa['dig_ver'] : '');

    $xlsx = new XlsxStreamWriter('Descuentos por Cuenta');
    $xlsx->setColumnWidths([
        0 => 52, // Concepto / Etiqueta
        1 => 22, // Valor
    ]);

    $xlsx->addRow(['ENTIDAD', (string) ($empresa['nombre'] ?? '')], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', 'REPORTE DE DESCUENTOS POR CUENTA EN UN PERIODO'], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIAL', $fecha_inicial], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA CORTE', $fecha_corte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow([]);

    if (!empty($bancos_resumen)) {
        $gran_total = 0.0;
        foreach ($bancos_resumen as $banco => $conceptos) {
            ksort($conceptos);
            $total_banco = round((float) ($totales_banco[$banco] ?? 0), 2);
            $gran_total += $total_banco;

            $xlsx->addRow(['CUENTA / BANCO: ' . $banco], XlsxStreamWriter::STYLE_BOLD);
            $xlsx->addRow(['Concepto', 'Valor'], XlsxStreamWriter::STYLE_HEADER);

            foreach ($conceptos as $concepto => $valor) {
                $xlsx->addRow([(string) $concepto, round((float) $valor, 2)]);
            }

            $xlsx->addRow(['Total ' . $banco, $total_banco], XlsxStreamWriter::STYLE_BOLD);
            $xlsx->addRow([]);
        }
        $xlsx->addRow(['GRAN TOTAL DESCUENTOS', round($gran_total, 2)], XlsxStreamWriter::STYLE_BOLD);
    } else {
        $xlsx->addRow(['Concepto', 'Valor'], XlsxStreamWriter::STYLE_HEADER);
        $xlsx->addRow(['No hay datos para el periodo seleccionado', 0]);
    }

    $xlsx->download('Reporte_Descuentos_' . date('Y-m-d_H-i-s') . '.xlsx');
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
