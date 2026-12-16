<?php
session_start();
ini_set("memory_limit", "-1");
ini_set("max_execution_time", "0");
if (!isset($_SESSION['user'])) {
    header('Location: ../../index.php');
    exit();
}

include '../../../../config/autoloader.php';
include '../../../financiero/consultas.php';
include 'funciones_generales.php';
require_once __DIR__ . '/libros_bancos_data.php';
require_once dirname(__DIR__, 3) . '/common/php/clases/XlsxStreamWriter.php';

use Src\Common\Php\Clases\XlsxStreamWriter;

$filtros = [
    'id_cuenta_ini' => isset($_POST['id_cuenta_ini']) ? (int) $_POST['id_cuenta_ini'] : 0,
    'id_cuenta_fin' => isset($_POST['id_cuenta_fin']) ? (int) $_POST['id_cuenta_fin'] : 0,
    'fec_ini' => isset($_POST['fec_ini']) ? trim((string) $_POST['fec_ini']) : '',
    'fec_fin' => isset($_POST['fec_fin']) ? trim((string) $_POST['fec_fin']) : '',
    'id_tipo_doc' => isset($_POST['id_tipo_doc']) ? (int) $_POST['id_tipo_doc'] : 0,
    'id_tercero' => isset($_POST['id_tercero']) ? (int) $_POST['id_tercero'] : 0,
    'chk_agrupar' => !empty($_POST['chk_agrupar']) ? 1 : 0,
    'chk_tercero' => !empty($_POST['chk_tercero']) ? 1 : 0,
];

$chkAgrupar = $filtros['chk_agrupar'] === 1;
$chkTercero = $filtros['chk_tercero'] === 1;

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    // Modos tabulados: solo Agrupar (1,0) o Agrupar + Terceros (1,1)
    if ($chkAgrupar) {
        if (!esFechaValidaLibro($filtros['fec_ini']) || !esFechaValidaLibro($filtros['fec_fin']) || strcmp($filtros['fec_ini'], $filtros['fec_fin']) > 0) {
            exit('Error: Debe ingresar un periodo válido (fecha inicial y fecha final).');
        }
        if ($chkTercero && $filtros['id_tercero'] <= 0) {
            exit('Error: Debe seleccionar un tercero cuando marca la opción de Terceros.');
        }

        $datosTab = obtenerDatosLibrosAuxTabulado($cmd, $filtros);
        $cmd = null;

        $razhd = $datosTab['razhd'];
        $nithd = $datosTab['nithd'];
        $terceroInfo = $datosTab['tercero'];
        $movimientos = $datosTab['movimientos'];
        $resumen = $datosTab['resumen'];
        $terceroEtiqueta = trim($terceroInfo['nom_tercero'] . ($terceroInfo['nit_tercero'] !== '' ? ' (' . $terceroInfo['nit_tercero'] . ')' : ''));

        $tituloReporte = $chkTercero
            ? 'LIBRO AUXILIAR POR TERCERO AGRUPADO POR CUENTA'
            : 'LIBRO AUXILIAR AGRUPADO POR CUENTA (TABULADO)';
        $filename = ($chkTercero ? 'libro_aux_tercero_agrupado_' : 'libro_aux_agrupado_') . date('Y-m-d_H-i-s') . '.xlsx';

        $xlsx = new XlsxStreamWriter('Movimientos');
        $xlsx->setColumnWidths([
            0 => 28,  // Grupo Cuenta
            1 => 16,  // Cuenta
            2 => 36,  // Nombre Cuenta
            3 => 18,  // Sede
            4 => 12,  // Fecha
            5 => 16,  // Tipo Documento
            6 => 14,  // Documento
            7 => 16,  // Referencia
            8 => 36,  // Tercero
            9 => 16,  // CC/nit
            10 => 65, // Detalle
            11 => 16, // Debito
            12 => 16, // Credito
            13 => 16, // Neto
        ]);

        $xlsx->addRow(["ENTIDAD", $razhd], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow(["NIT", $nithd], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow(["REPORTE", $tituloReporte], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        if ($terceroEtiqueta !== '') {
            $xlsx->addRow(["TERCERO", mb_strtoupper($terceroEtiqueta)], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        }
        $xlsx->addRow(["CUENTAS", trim(($datosTab['cuenta_desde'] ?? '') . ' a ' . ($datosTab['cuenta_hasta'] ?? ''))], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow(["FECHA INICIAL", $filtros['fec_ini']], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow(["FECHA FINAL", $filtros['fec_fin']], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
        $xlsx->addRow([]);

        $xlsx->addRow([
            "Grupo Cuenta",
            "Cuenta",
            "Nombre Cuenta",
            "Sede",
            "Fecha",
            "Tipo Documento",
            "Documento",
            "Referencia",
            "Tercero",
            "CC/nit",
            "Detalle",
            "Debito",
            "Credito",
            "Neto",
        ], XlsxStreamWriter::STYLE_HEADER);

        $totDeb = 0.0;
        $totCre = 0.0;
        $totNeto = 0.0;

        foreach ($movimientos as $mov) {
            $deb = round((float) ($mov['debito'] ?? 0), 2);
            $cre = round((float) ($mov['credito'] ?? 0), 2);
            $neto = round($deb - $cre, 2);

            $totDeb += $deb;
            $totCre += $cre;
            $totNeto += $neto;

            $xlsx->addRow([
                (string) ($mov['grupo_cuenta'] ?? ''),
                (string) ($mov['cuenta'] ?? ''),
                mb_strtoupper((string) ($mov['nom_cuenta'] ?? '')),
                (string) ($mov['nom_sede'] ?? ''),
                (string) ($mov['fecha'] ?? ''),
                (string) ($mov['cod_tipo_doc'] ?? ''),
                (string) ($mov['id_manu'] ?? ''),
                mb_strtoupper((string) ($mov['forma_pago'] ?? '')),
                mb_strtoupper((string) ($mov['nom_tercero'] ?? '')),
                (string) ($mov['nit_tercero'] ?? ''),
                mb_strtoupper((string) ($mov['detalle'] ?? '')),
                $deb,
                $cre,
                $neto,
            ]);
        }

        $xlsx->addRow([]);
        $xlsx->addRow([
            "", "", "", "", "", "", "", "", "", "",
            "TOTALES",
            round($totDeb, 2),
            round($totCre, 2),
            round($totNeto, 2),
        ], XlsxStreamWriter::STYLE_BOLD);

        // Si ambos checks estan activos (Agrupar + Terceros), agregar hoja resumen por cuenta
        if ($chkTercero) {
            $xlsx->addSheet('Resumen por Cuenta', [
                0 => 28, // Grupo Cuenta
                1 => 16, // Cuenta
                2 => 40, // Nombre Cuenta
                3 => 14, // Movimientos
                4 => 18, // Debito
                5 => 18, // Credito
                6 => 18, // Neto
            ]);

            $xlsx->addRow(["ENTIDAD", $razhd], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
            $xlsx->addRow(["NIT", $nithd], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
            $xlsx->addRow(["REPORTE", "RESUMEN AGRUPADO POR CUENTA - TERCERO"], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
            if ($terceroEtiqueta !== '') {
                $xlsx->addRow(["TERCERO", mb_strtoupper($terceroEtiqueta)], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
            }
            $xlsx->addRow(["PERIODO", $filtros['fec_ini'] . ' a ' . $filtros['fec_fin']], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
            $xlsx->addRow([]);

            $xlsx->addRow([
                "Grupo Cuenta",
                "Cuenta",
                "Nombre Cuenta",
                "Movimientos",
                "Debito",
                "Credito",
                "Neto",
            ], XlsxStreamWriter::STYLE_HEADER);

            $resCant = 0;
            $resDeb = 0.0;
            $resCre = 0.0;
            $resNeto = 0.0;

            foreach ($resumen as $item) {
                $d = round((float) $item['debito'], 2);
                $c = round((float) $item['credito'], 2);
                $n = round((float) $item['neto'], 2);
                if (abs($d) < 0.005 && abs($c) < 0.005) {
                    continue;
                }
                $resCant += (int) $item['cantidad'];
                $resDeb += $d;
                $resCre += $c;
                $resNeto += $n;

                $xlsx->addRow([
                    (string) $item['grupo_cuenta'],
                    (string) $item['cuenta'],
                    mb_strtoupper((string) $item['nom_cuenta']),
                    (int) $item['cantidad'],
                    $d,
                    $c,
                    $n,
                ]);
            }

            $xlsx->addRow([]);
            $xlsx->addRow([
                "", "", "TOTALES",
                $resCant,
                round($resDeb, 2),
                round($resCre, 2),
                round($resNeto, 2),
            ], XlsxStreamWriter::STYLE_BOLD);
        }

        $xlsx->download($filename);
        exit;
    }

    // Modo clasico (0,0) o solo Terceros (0,1)
    if ($chkTercero) {
        if (!esFechaValidaLibro($filtros['fec_ini']) || !esFechaValidaLibro($filtros['fec_fin']) || strcmp($filtros['fec_ini'], $filtros['fec_fin']) > 0) {
            exit('Error: Debe ingresar un periodo válido (fecha inicial y fecha final).');
        }
        if ($filtros['id_tercero'] <= 0) {
            exit('Error: Debe seleccionar un tercero cuando marca la opción de Terceros.');
        }
        if ($filtros['id_cuenta_ini'] === 0 && $filtros['id_cuenta_fin'] === 0) {
            $filtros['usar_rango_jerarquico'] = true;
        }
    }

    if ($filtros['fec_ini'] === '') {
        $filtros['fec_ini'] = '2020-01-01';
    }
    if ($filtros['fec_fin'] === '') {
        $filtros['fec_fin'] = '2050-12-31';
    }

    // Ocultar por ahora columnas de Municipios y Cuentas (cambiar a true para mostrarlas)
    $mostrar_ncxp_extra = false;

    $datos = obtenerDatosLibrosAuxBancos($cmd, $filtros, $mostrar_ncxp_extra);
    $cmd = null;

    $razhd = $datos['razhd'];
    $nithd = $datos['nithd'];
    $obj_cuentas = $datos['obj_cuentas'];
    $movimientosPorCuenta = $datos['movimientosPorCuenta'];
    $saldosPorCuenta = $datos['saldosPorCuenta'];

    $filename = "reporte_" . date("Y-m-d_H-i-s") . ".xlsx";
    $xlsx = new XlsxStreamWriter('Libros Auxiliares');
    $columnWidths = [
        0 => 18, // Sede
        1 => 12, // Fecha
        2 => 16, // Tipo Documento
        3 => 14, // Documento
        4 => 16, // Referencia
        5 => 36, // Tercero
        6 => 16, // CC/nit
        7 => 65, // Detalle
        8 => 16, // Debito
        9 => 16, // Credito
        10 => 16, // Saldo
    ];
    if ($mostrar_ncxp_extra) {
        $columnWidths[11] = 28; // Municipios
        $columnWidths[12] = 30; // Cuentas
    }
    $xlsx->setColumnWidths($columnWidths);

    // Escribir encabezados generales del reporte SIEMPRE (para evitar que descargue un archivo vacío si no hay datos)
    $xlsx->addRow(["ENTIDAD", $razhd], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(["NIT", $nithd], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(["REPORTE", "LIBROS AUXILIARES"], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(["FECHA INICIAL", $filtros['fec_ini']], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);
    $xlsx->addRow(["FECHA FINAL", $filtros['fec_fin']], XlsxStreamWriter::STYLE_NORMAL, [0 => XlsxStreamWriter::STYLE_BOLD]);

    foreach ($obj_cuentas as $obj_c) {
        $cuentaPreparada = prepararMovimientosCuentaLibro($obj_c, $movimientosPorCuenta, $saldosPorCuenta);
        if ($cuentaPreparada === null) {
            continue;
        }

        // Si el check de Terceros esta marcado, omitir cuentas donde debitos y creditos sean cero
        if ($chkTercero && !cuentaTieneMovimientosConValor($cuentaPreparada['movimientos'])) {
            continue;
        }

        $xlsx->addRow(["CUENTA", strval($cuentaPreparada['cuenta'] . ' - ' . $cuentaPreparada['nombre'])], XlsxStreamWriter::STYLE_BOLD);
        $xlsx->addRow([]);
        $headers = ["Sede", "Fecha", "Tipo Documento", "Documento", "Referencia", "Tercero", "CC/nit", "Detalle", "Debito", "Credito", "Saldo"];
        if ($mostrar_ncxp_extra) {
            $headers[] = "Municipios";
            $headers[] = "Cuentas";
        }
        $xlsx->addRow($headers, XlsxStreamWriter::STYLE_HEADER);

        $saldo_cuenta = $cuentaPreparada['saldo_inicial'];
        $total_deb = 0.0;
        $total_cre = 0.0;

        $rowSaldoInicial = ["", "", "", "", "", "", "", "Saldo inicial:", "", "", round((float) $saldo_cuenta, 2)];
        if ($mostrar_ncxp_extra) {
            $rowSaldoInicial[] = "";
            $rowSaldoInicial[] = "";
        }
        $xlsx->addRow($rowSaldoInicial, XlsxStreamWriter::STYLE_BOLD);

        foreach ($cuentaPreparada['movimientos'] as $obj) {
            if (esCuentaNaturalezaDeudora((string) $obj['cuenta'])) {
                $saldo_cuenta = $saldo_cuenta + $obj['debito'] - $obj['credito'];
            } else {
                $saldo_cuenta = $saldo_cuenta + $obj['credito'] - $obj['debito'];
            }

            $row = [
                (string) ($obj['nom_sede'] ?? ''),
                (string) ($obj['fecha'] ?? ''),
                (string) ($obj['cod_tipo_doc'] ?? ''),
                (string) ($obj['id_manu'] ?? ''),
                mb_strtoupper((string) ($obj['forma_pago'] ?? '')),
                mb_strtoupper((string) ($obj['nom_tercero'] ?? '')),
                (string) ($obj['nit_tercero'] ?? ''),
                mb_strtoupper((string) ($obj['detalle'] ?? '')),
                round((float) $obj['debito'], 2),
                round((float) $obj['credito'], 2),
                round((float) $saldo_cuenta, 2)
            ];
            if ($mostrar_ncxp_extra) {
                $row[] = mb_strtoupper((string) ($obj['municipios'] ?? ''));
                $row[] = (string) ($obj['cuentas'] ?? '');
            }
            $xlsx->addRow($row);

            $total_deb += $obj['debito'];
            $total_cre += $obj['credito'];
        }

        $rowTotales = [
            "",
            "",
            "",
            "",
            "",
            "",
            "",
            "Totales",
            round((float) $total_deb, 2),
            round((float) $total_cre, 2),
            round((float) $saldo_cuenta, 2)
        ];
        if ($mostrar_ncxp_extra) {
            $rowTotales[] = "";
            $rowTotales[] = "";
        }
        $xlsx->addRow($rowTotales, XlsxStreamWriter::STYLE_BOLD);
        $xlsx->addRow([]);
    }

    $xlsx->download($filename);
    exit;
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . $e->getMessage();
}
