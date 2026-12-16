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

    if ($chkAgrupar) {
        if (!esFechaValidaLibro($filtros['fec_ini']) || !esFechaValidaLibro($filtros['fec_fin']) || strcmp($filtros['fec_ini'], $filtros['fec_fin']) > 0) {
            echo '<div class="alert alert-warning mb-0">Debe ingresar un periodo válido (fecha inicial y fecha final).</div>';
            exit();
        }
        if ($chkTercero && $filtros['id_tercero'] <= 0) {
            echo '<div class="alert alert-warning mb-0">Debe seleccionar un tercero cuando marca la opción de Terceros.</div>';
            exit();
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
?>
    <div class="text-end py-2">
        <a type="button" id="btnExcelEntrada" data-xlsx-handled="1" data-xlsx-report="libros_bancos_ctb" class="btn btn-outline-success btn-sm" value="01" title="Exportar a Excel (.xlsx)">
            <span class="fas fa-file-excel fa-lg" aria-hidden="true"></span>
        </a>
        <a type="button" class="btn btn-primary btn-sm" id="btnImprimir">Imprimir</a>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</a>
    </div>
    <div class="content bg-light p-2" id="areaImprimir" style="overflow: auto; max-height: 75vh;">
        <style>
            @media print {
                body {
                    font-family: Arial, sans-serif;
                }
            }

            .resaltar:nth-child(even) {
                background-color: #F8F9F9;
            }

            .resaltar:nth-child(odd) {
                background-color: #ffffff;
            }
        </style>
        <table style="width:100% !important; font-size:75%; border-collapse: collapse; margin-bottom: 10px;">
            <tr style="text-align: left;">
                <th style="width: 140px;">ENTIDAD</th>
                <td><?= htmlspecialchars((string) $razhd, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr style="text-align: left;">
                <th>NIT</th>
                <td><?= htmlspecialchars((string) $nithd, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr style="text-align: left;">
                <th>REPORTE</th>
                <td><?= htmlspecialchars($tituloReporte, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <?php if ($terceroEtiqueta !== '') { ?>
            <tr style="text-align: left;">
                <th>TERCERO</th>
                <td><?= htmlspecialchars(mb_strtoupper($terceroEtiqueta), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <?php } ?>
            <tr style="text-align: left;">
                <th>CUENTAS</th>
                <td><?= htmlspecialchars(trim(($datosTab['cuenta_desde'] ?? '') . ' a ' . ($datosTab['cuenta_hasta'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr style="text-align: left;">
                <th>FECHA INICIAL</th>
                <td><?= htmlspecialchars((string) $filtros['fec_ini'], ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr style="text-align: left;">
                <th>FECHA FINAL</th>
                <td><?= htmlspecialchars((string) $filtros['fec_fin'], ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        </table>

        <?php if (!empty($movimientos)) { ?>
            <?php if ($chkTercero && !empty($resumen)) { ?>
                <h6 class="fw-bold mb-1" style="font-size: 80%;">Resumen Agrupado por Cuenta</h6>
                <table style="width:100% !important; font-size:70%; border-collapse: collapse; margin-bottom: 14px;">
                    <thead>
                        <tr style="background-color:#CED3D3; color:#000000; text-align:center;">
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Grupo Cuenta</th>
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Cuenta</th>
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Nombre Cuenta</th>
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Movimientos</th>
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Debito</th>
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Credito</th>
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Neto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $resCant = 0;
                        $resDeb = 0.0;
                        $resCre = 0.0;
                        $resNeto = 0.0;
                        foreach ($resumen as $item) {
                            $d = (float) $item['debito'];
                            $c = (float) $item['credito'];
                            $n = (float) $item['neto'];
                            if (abs($d) < 0.005 && abs($c) < 0.005) {
                                continue;
                            }
                            $resCant += (int) $item['cantidad'];
                            $resDeb += $d;
                            $resCre += $c;
                            $resNeto += $n;
                        ?>
                            <tr class="resaltar">
                                <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars((string) $item['grupo_cuenta'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="texto" style="border: 1px solid #A9A9A9; padding: 2px 4px; mso-number-format:'\@';"><?= htmlspecialchars((string) $item['cuenta'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) $item['nom_cuenta']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: center;"><?= (int) $item['cantidad']; ?></td>
                                <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format($d, 2, ".", ","); ?></td>
                                <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format($c, 2, ".", ","); ?></td>
                                <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format($n, 2, ".", ","); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold;" colspan="3">TOTALES</td>
                            <td style="text-align: center; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold;"><?= $resCant; ?></td>
                            <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format($resDeb, 2, ".", ","); ?></td>
                            <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format($resCre, 2, ".", ","); ?></td>
                            <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format($resNeto, 2, ".", ","); ?></td>
                        </tr>
                    </tfoot>
                </table>
                <h6 class="fw-bold mb-1" style="font-size: 80%;">Detalle Tabulado de Movimientos</h6>
            <?php } ?>

            <table style="width:100% !important; font-size:70%; border-collapse: collapse;">
                <thead>
                    <tr style="background-color:#CED3D3; color:#000000; text-align:center;">
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Grupo Cuenta</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Cuenta</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Nombre Cuenta</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Sede</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Fecha</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Tipo<br>Documento</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Documento</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Referencia</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Tercero</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">CC/nit</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Detalle</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Debito</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Credito</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Neto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $totDeb = 0.0;
                    $totCre = 0.0;
                    $totNeto = 0.0;
                    foreach ($movimientos as $mov) {
                        $deb = (float) ($mov['debito'] ?? 0);
                        $cre = (float) ($mov['credito'] ?? 0);
                        $neto = $deb - $cre;
                        $totDeb += $deb;
                        $totCre += $cre;
                        $totNeto += $neto;
                    ?>
                        <tr class="resaltar">
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars((string) ($mov['grupo_cuenta'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="texto" style="border: 1px solid #A9A9A9; padding: 2px 4px; mso-number-format:'\@';"><?= htmlspecialchars((string) ($mov['cuenta'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) ($mov['nom_cuenta'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars((string) ($mov['nom_sede'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: center; white-space: nowrap;"><?= htmlspecialchars((string) ($mov['fecha'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: center;"><?= htmlspecialchars((string) ($mov['cod_tipo_doc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: center;"><?= htmlspecialchars((string) ($mov['id_manu'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) ($mov['forma_pago'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) ($mov['nom_tercero'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="texto" style="border: 1px solid #A9A9A9; padding: 2px 4px; mso-number-format:'\@';"><?= htmlspecialchars((string) ($mov['nit_tercero'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) ($mov['detalle'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format($deb, 2, ".", ","); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format($cre, 2, ".", ","); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format($neto, 2, ".", ","); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold;" colspan="11">TOTALES</td>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format($totDeb, 2, ".", ","); ?></td>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format($totCre, 2, ".", ","); ?></td>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format($totNeto, 2, ".", ","); ?></td>
                    </tr>
                </tfoot>
            </table>
        <?php } else { ?>
            <div class="alert alert-info mb-0" role="alert">
                No se encontraron movimientos para los filtros seleccionados.
            </div>
        <?php } ?>
    </div>
<?php
        exit();
    }

    // Modo clasico (0,0) o solo Terceros (0,1)
    if ($chkTercero) {
        if (!esFechaValidaLibro($filtros['fec_ini']) || !esFechaValidaLibro($filtros['fec_fin']) || strcmp($filtros['fec_ini'], $filtros['fec_fin']) > 0) {
            echo '<div class="alert alert-warning mb-0">Debe ingresar un periodo válido (fecha inicial y fecha final).</div>';
            exit();
        }
        if ($filtros['id_tercero'] <= 0) {
            echo '<div class="alert alert-warning mb-0">Debe seleccionar un tercero cuando marca la opción de Terceros.</div>';
            exit();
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

    $mostrar_ncxp_extra = false;

    $datos = obtenerDatosLibrosAuxBancos($cmd, $filtros, $mostrar_ncxp_extra);
    $cmd = null;

    $razhd = $datos['razhd'];
    $nithd = $datos['nithd'];
    $obj_cuentas = $datos['obj_cuentas'];
    $movimientosPorCuenta = $datos['movimientosPorCuenta'];
    $saldosPorCuenta = $datos['saldosPorCuenta'];
    $totalCols = $mostrar_ncxp_extra ? 13 : 11;
?>
    <div class="text-end py-2">
        <a type="button" id="btnExcelEntrada" data-xlsx-handled="1" data-xlsx-report="libros_bancos_ctb" class="btn btn-outline-success btn-sm" value="01" title="Exportar a Excel (.xlsx)">
            <span class="fas fa-file-excel fa-lg" aria-hidden="true"></span>
        </a>
        <a type="button" class="btn btn-primary btn-sm" id="btnImprimir">Imprimir</a>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</a>
    </div>
    <div class="content bg-light p-2" id="areaImprimir" style="overflow: auto; max-height: 75vh;">
        <style>
            @media print {
                body {
                    font-family: Arial, sans-serif;
                }
            }

            .resaltar:nth-child(even) {
                background-color: #F8F9F9;
            }

            .resaltar:nth-child(odd) {
                background-color: #ffffff;
            }
        </style>
        <table style="width:100% !important; font-size:75%; border-collapse: collapse; margin-bottom: 10px;">
            <tr style="text-align: left;">
                <th style="width: 140px;">ENTIDAD</th>
                <td><?= htmlspecialchars((string) $razhd, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr style="text-align: left;">
                <th>NIT</th>
                <td><?= htmlspecialchars((string) $nithd, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr style="text-align: left;">
                <th>REPORTE</th>
                <td>LIBROS AUXILIARES</td>
            </tr>
            <tr style="text-align: left;">
                <th>FECHA INICIAL</th>
                <td><?= htmlspecialchars((string) $filtros['fec_ini'], ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr style="text-align: left;">
                <th>FECHA FINAL</th>
                <td><?= htmlspecialchars((string) $filtros['fec_fin'], ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        </table>

        <?php
        $reg = 0;
        foreach ($obj_cuentas as $obj_c) {
            $cuentaPreparada = prepararMovimientosCuentaLibro($obj_c, $movimientosPorCuenta, $saldosPorCuenta);
            if ($cuentaPreparada === null) {
                continue;
            }

            // Si el check de Terceros esta marcado, omitir cuentas donde debitos y creditos sean cero
            if ($chkTercero && !cuentaTieneMovimientosConValor($cuentaPreparada['movimientos'])) {
                continue;
            }

            $reg++;
            $saldo_cuenta = $cuentaPreparada['saldo_inicial'];
            $total_deb = 0.0;
            $total_cre = 0.0;
            $tituloCuenta = $cuentaPreparada['cuenta'] . ' - ' . $cuentaPreparada['nombre'];
        ?>
            <table style="width:100% !important; font-size:70%; border-collapse: collapse; margin-bottom: 14px;">
                <thead>
                    <tr style="text-align: left;">
                        <th colspan="<?= $totalCols; ?>" style="font-weight: bold; padding: 4px 2px;">
                            CUENTA: <?= htmlspecialchars($tituloCuenta, ENT_QUOTES, 'UTF-8'); ?>
                        </th>
                    </tr>
                    <tr style="background-color:#CED3D3; color:#000000; text-align:center;">
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Sede</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Fecha</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Tipo<br>Documento</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Documento</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Referencia</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Tercero</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">CC/nit</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Detalle</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Debito</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Credito</th>
                        <th style="border: 1px solid #A9A9A9; padding: 3px;">Saldo</th>
                        <?php if ($mostrar_ncxp_extra) { ?>
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Municipios</th>
                            <th style="border: 1px solid #A9A9A9; padding: 3px;">Cuentas</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold;" colspan="<?= $totalCols - 1; ?>">Saldo inicial:</td>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold;"><?= number_format((float) $saldo_cuenta, 2, ".", ","); ?></td>
                    </tr>
                    <?php
                    foreach ($cuentaPreparada['movimientos'] as $obj) {
                        if (esCuentaNaturalezaDeudora((string) $obj['cuenta'])) {
                            $saldo_cuenta = $saldo_cuenta + $obj['debito'] - $obj['credito'];
                        } else {
                            $saldo_cuenta = $saldo_cuenta + $obj['credito'] - $obj['debito'];
                        }

                        $total_deb += $obj['debito'];
                        $total_cre += $obj['credito'];
                    ?>
                        <tr class="resaltar">
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars((string) ($obj['nom_sede'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: center; white-space: nowrap;"><?= htmlspecialchars((string) ($obj['fecha'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: center;"><?= htmlspecialchars((string) ($obj['cod_tipo_doc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: center;"><?= htmlspecialchars((string) ($obj['id_manu'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) ($obj['forma_pago'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) ($obj['nom_tercero'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars((string) ($obj['nit_tercero'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) ($obj['detalle'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format((float) $obj['debito'], 2, ".", ","); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format((float) $obj['credito'], 2, ".", ","); ?></td>
                            <td style="border: 1px solid #A9A9A9; padding: 2px 4px; text-align: right; white-space: nowrap;"><?= number_format((float) $saldo_cuenta, 2, ".", ","); ?></td>
                            <?php if ($mostrar_ncxp_extra) { ?>
                                <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars(mb_strtoupper((string) ($obj['municipios'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="border: 1px solid #A9A9A9; padding: 2px 4px;"><?= htmlspecialchars((string) ($obj['cuentas'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <?php } ?>
                        </tr>
                    <?php
                    }
                    ?>
                    <tr>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold;" colspan="8">Totales</td>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format((float) $total_deb, 2, ".", ","); ?></td>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format((float) $total_cre, 2, ".", ","); ?></td>
                        <td style="text-align: right; border: 1px solid #A9A9A9; padding: 2px 4px; font-weight: bold; white-space: nowrap;"><?= number_format((float) $saldo_cuenta, 2, ".", ","); ?></td>
                        <?php if ($mostrar_ncxp_extra) { ?>
                            <td style="border: 1px solid #A9A9A9;" colspan="2"></td>
                        <?php } ?>
                    </tr>
                </tbody>
            </table>
        <?php
        }

        if ($reg === 0) {
        ?>
            <div class="alert alert-info mb-0" role="alert">
                No se encontraron movimientos ni saldos iniciales para los filtros seleccionados.
            </div>
        <?php
        }
        ?>
    </div>
<?php
} catch (Throwable $e) {
    echo ($e instanceof PDOException && $e->getCode() == 2002)
        ? 'Sin Conexión a Mysql (Error: 2002)'
        : 'Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
