<?php
session_start();
ini_set('memory_limit', '-1');
ini_set('max_execution_time', '5600');

if (!isset($_SESSION['user'])) {
    header('Location: ../../../index.php');
    exit();
}

include '../../../config/autoloader.php';
include '../../financiero/consultas.php';
require_once dirname(__DIR__, 2) . '/common/php/clases/XlsxStreamWriter.php';

use Src\Common\Php\Clases\XlsxStreamWriter;

$vigencia = $_SESSION['vigencia'] ?? date('Y');
$fecha_inicial = $_POST['fecha_inicial'] ?? $_POST['fecha_ini'] ?? '';
$fecha_corte = $_POST['fecha_final'] ?? $_POST['fecha_fin'] ?? '';

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    $rsEmp = $cmd->query('SELECT razon_social_ips, nit_ips, dv FROM tb_datos_ips LIMIT 1');
    $emp = $rsEmp ? $rsEmp->fetch(PDO::FETCH_ASSOC) : null;
    if ($rsEmp) {
        $rsEmp->closeCursor();
    }

    $datos_sedes = obtenerSedesActivas($cmd);
    $sedes = $datos_sedes['sedes'];
    $bd_principal = $cmd->query("SELECT DATABASE()")->fetchColumn();

    $xlsx = new XlsxStreamWriter('Movimientos Integracion');
    $xlsx->setColumnWidths([
        0 => 24, // Sede
        1 => 14, // Código
        2 => 36, // Nombre
        3 => 18, // No. Documento
        4 => 18, // Valor
    ]);

    $nit = ($emp['nit_ips'] ?? '') . (!empty($emp['dv']) ? '-' . $emp['dv'] : '');
    $xlsx->addRow(['ENTIDAD', mb_strtoupper((string) ($emp['razon_social_ips'] ?? ''))], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['NIT', $nit], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['REPORTE', 'MOVIMIENTOS DE INTEGRACIÓN'], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA INICIAL', (string) $fecha_inicial], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(['FECHA CORTE', (string) $fecha_corte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow([]);

    $xlsx->addRow(['Sede', 'Código', 'Nombre', 'No. Documento', 'Valor'], XlsxStreamWriter::STYLE_HEADER);

    $total = 0.0;

    foreach ($sedes as $sede) {
        if ($sede['es_principal'] == 1) {
            $cmd_sede = $cmd;
            if (!empty($bd_principal)) {
                $cmd_sede->exec("USE `{$bd_principal}`");
            }
        } else {
            if (empty($sede['bd_sede']) || $sede['bd_sede'] == $bd_principal) {
                continue;
            }
            $cmd_sede = conectarSede($sede['bd_sede']);
            if ($cmd_sede === null) {
                error_log("No se pudo conectar a la sede {$sede['nom_sede']}");
                continue;
            }
        }

        try {
            $sql = "WITH pagos_excluidos AS (
              SELECT DISTINCT d.id_pago
              FROM ctb_doc d
              WHERE d.subtipo_movimiento IN (112, 204)
            )
            SELECT
              x.cod,
              x.nombre,
              x.id_manu,
              SUM(x.valor) AS valor
            FROM (
              SELECT
                f.cod,
                f.nombre,
                d.id_manu,
                SUM(l.credito) AS valor
              FROM ctb_libaux l
              JOIN ctb_doc    d ON l.id_ctb_doc = d.id_ctb_doc
              JOIN ctb_fuente f ON d.id_tipo_doc = f.id_doc_fuente
              JOIN ctb_pgcp   p ON l.id_cuenta  = p.id_pgcp
              WHERE f.cod IN ('FCFG')
                AND d.fecha BETWEEN :fec_ini AND :fec_fin
                AND (p.cuenta LIKE '4312%' OR p.cuenta LIKE '2910%')
              GROUP BY f.cod, f.nombre, d.id_manu
              UNION ALL
              SELECT
                f.cod,
                f.nombre,
                d.id_manu,
                SUM(l.debito) AS valor
              FROM ctb_libaux l
              JOIN ctb_doc    d ON l.id_ctb_doc = d.id_ctb_doc
              JOIN ctb_fuente f ON d.id_tipo_doc = f.id_doc_fuente
              JOIN ctb_pgcp   p ON l.id_cuenta  = p.id_pgcp
              WHERE f.cod IN ('FCFP','FCFA','FCDD','FCGI','FCGD','RECC')
                AND d.fecha BETWEEN :fec_ini AND :fec_fin
                AND (p.cuenta LIKE '4312%' OR p.cuenta LIKE '2910%' OR p.cuenta LIKE '5890%')
              GROUP BY f.cod, f.nombre, d.id_manu
              UNION ALL
              SELECT
                f.cod,
                f.nombre,
                d.id_manu,
                SUM(l.debito) AS valor
              FROM ctb_libaux l
              JOIN ctb_doc    d ON l.id_ctb_doc = d.id_ctb_doc
              JOIN ctb_fuente f ON d.id_tipo_doc = f.id_doc_fuente
              JOIN ctb_pgcp   p ON l.id_cuenta  = p.id_pgcp
              WHERE f.cod IN ('FCFP')
                AND d.fecha BETWEEN :fec_ini AND :fec_fin
                AND p.cuenta LIKE '1319%'
              GROUP BY f.cod, f.nombre, d.id_manu
              UNION ALL
              SELECT
                f.cod,
                f.nombre,
                d.id_manu,
                SUM(l.debito) AS valor
              FROM ctb_doc d
              JOIN ctb_libaux l ON l.id_ctb_doc = d.id_ctb_doc
              JOIN ctb_fuente f ON d.id_tipo_doc = f.id_doc_fuente
              JOIN ctb_pgcp   p ON l.id_cuenta  = p.id_pgcp
              WHERE (d.subtipo_movimiento IN (111,203,406) OR d.subtipo_movimiento IS NULL)
                AND f.cod IN ('RECC')
                AND d.fecha BETWEEN :fec_ini AND :fec_fin
                AND NOT EXISTS (
                  SELECT 1
                  FROM pagos_excluidos pe
                  WHERE pe.id_pago = d.id_pago
                )
              GROUP BY f.cod, f.nombre, d.id_manu
            ) AS x
            GROUP BY x.cod, x.nombre, x.id_manu
            ORDER BY x.id_manu";

            $res = $cmd_sede->prepare($sql);
            $res->bindValue(':fec_ini', $fecha_inicial, PDO::PARAM_STR);
            $res->bindValue(':fec_fin', $fecha_corte, PDO::PARAM_STR);
            $res->execute();

            while ($registro = $res->fetch(PDO::FETCH_ASSOC)) {
                $valor = (float) ($registro['valor'] ?? 0);
                $xlsx->addRow([
                    (string) ($sede['nom_sede'] ?? ''),
                    (string) ($registro['cod'] ?? ''),
                    (string) ($registro['nombre'] ?? ''),
                    (string) ($registro['id_manu'] ?? ''),
                    round($valor, 2),
                ]);
                $total += $valor;
            }
            $res->closeCursor();
        } catch (Throwable $e) {
            error_log("Error consultando movimientos en sede {$sede['nom_sede']}: " . $e->getMessage());
        }

        if ($sede['es_principal'] != 1) {
            $cmd_sede = null;
        }
    }
    $cmd = null;

    $xlsx->addRow(['', '', '', 'TOTAL', round($total, 2)], XlsxStreamWriter::STYLE_BOLD);
    $xlsx->download('movimientos_integracion_' . date('YmdHis') . '.xlsx');
    exit();
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
