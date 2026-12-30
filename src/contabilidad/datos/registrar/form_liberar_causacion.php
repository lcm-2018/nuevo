<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: ../../../index.php');
    exit();
}
include '../../../../config/autoloader.php';
include '../../../financiero/consultas.php';

use Src\Common\Php\Clases\Permisos;

$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];
$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);

if (!($permisos->PermisosUsuario($opciones, 5501, 2) || $permisos->PermisosUsuario($opciones, 5501, 3) || $permisos->PermisosUsuario($opciones, 5501, 5) || $id_rol == 1)) {
    echo '<div class="alert alert-danger m-3">No tiene permisos para realizar esta acción.</div>';
    exit();
}

$id_ctb_doc = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id_ctb_doc <= 0) {
    echo '<div class="alert alert-danger m-3">Documento no válido.</div>';
    exit();
}

$cmd = \Config\Clases\Conexion::getConexion();
$fecha_actual = (new DateTime('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
$fecha_cierre = fechaCierre($_SESSION['vigencia'], 55, $cmd);

if ($fecha_actual <= $fecha_cierre) {
    echo '<div class="alert alert-warning m-3">El período contable actual (' . htmlspecialchars($fecha_actual) . ') se encuentra cerrado (cierre: ' . htmlspecialchars($fecha_cierre) . ').</div>';
    exit();
}

try {
    // 1. Consultar datos generales de la causación (solo id_tipo_doc = 3 y estado = 2)
    $sql = "SELECT
                `d`.`id_ctb_doc`,
                `d`.`id_vigencia`,
                `d`.`id_tipo_doc`,
                `d`.`id_manu`,
                `d`.`id_tercero`,
                DATE_FORMAT(`d`.`fecha`, '%Y-%m-%d') AS `fecha`,
                `d`.`detalle`,
                `d`.`estado`,
                `t`.`nom_tercero`,
                `t`.`nit_tercero`,
                `f`.`cod` AS `cod_fuente`,
                `f`.`nombre` AS `nom_fuente`
            FROM `ctb_doc` AS `d`
            INNER JOIN `ctb_fuente` AS `f`
                ON (`d`.`id_tipo_doc` = `f`.`id_doc_fuente`)
            LEFT JOIN `tb_terceros` AS `t`
                ON (`d`.`id_tercero` = `t`.`id_tercero_api`)
            WHERE `d`.`id_ctb_doc` = :id_doc
            LIMIT 1";
    $stmt = $cmd->prepare($sql);
    $stmt->execute([':id_doc' => $id_ctb_doc]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doc || (int)$doc['id_tipo_doc'] !== 3 || (int)$doc['estado'] !== 2) {
        echo '<div class="alert alert-warning m-3">La causación no existe, no es de tipo CXP (3) o no está cerrada.</div>';
        exit();
    }

    // 2. Consultar fuente NCON - NOTA DE CONTABILIDAD y su siguiente consecutivo
    $sqlNcon = "SELECT `id_doc_fuente`, `cod`, `nombre`
                FROM `ctb_fuente`
                WHERE `cod` = 'NCON' AND `estado` = 1
                LIMIT 1";
    $ncon = $cmd->query($sqlNcon)->fetch(PDO::FETCH_ASSOC);
    if (!$ncon) {
        echo '<div class="alert alert-danger m-3">No se encontró el documento fuente activo con código NCON en ctb_fuente.</div>';
        exit();
    }

    $stmtConsec = $cmd->prepare("SELECT COALESCE(MAX(`id_manu`), 0) + 1 AS `siguiente`
                                 FROM `ctb_doc`
                                 WHERE `id_vigencia` = :id_vigencia AND `id_tipo_doc` = :id_tipo_doc");
    $stmtConsec->execute([
        ':id_vigencia' => $doc['id_vigencia'],
        ':id_tipo_doc' => $ncon['id_doc_fuente'],
    ]);
    $consecutivoNcon = (int)$stmtConsec->fetchColumn();

    // 3. Consultar rubros presupuestales de pto_cop_detalle frente a pto_pag_detalle
    $sqlRubros = "SELECT
                    `cop`.`id_pto_cop_det`,
                    `cop`.`id_pto_crp_det`,
                    `crp`.`id_manu` AS `num_crp`,
                    `cargue`.`cod_pptal`,
                    `cargue`.`nom_rubro`,
                    IFNULL(`cop`.`valor`, 0) AS `val_causado`,
                    IFNULL(`cop`.`valor_liberado`, 0) AS `val_liberado_prev`,
                    IFNULL(`pag`.`val_pag`, 0) AS `val_pagado`
                  FROM `pto_cop_detalle` AS `cop`
                  INNER JOIN `pto_crp_detalle` AS `crpd`
                    ON (`cop`.`id_pto_crp_det` = `crpd`.`id_pto_crp_det`)
                  INNER JOIN `pto_crp` AS `crp`
                    ON (`crpd`.`id_pto_crp` = `crp`.`id_pto_crp`)
                  INNER JOIN `pto_cdp_detalle` AS `cdpd`
                    ON (`crpd`.`id_pto_cdp_det` = `cdpd`.`id_pto_cdp_det`)
                  INNER JOIN `pto_cargue` AS `cargue`
                    ON (`cdpd`.`id_rubro` = `cargue`.`id_cargue`)
                  LEFT JOIN (
                      SELECT
                          `pd`.`id_pto_cop_det`,
                          SUM(IFNULL(`pd`.`valor`, 0) - IFNULL(`pd`.`valor_liberado`, 0)) AS `val_pag`
                      FROM `pto_pag_detalle` AS `pd`
                      INNER JOIN `ctb_doc` AS `dp`
                        ON (`pd`.`id_ctb_doc` = `dp`.`id_ctb_doc`)
                      WHERE `dp`.`estado` > 0
                      GROUP BY `pd`.`id_pto_cop_det`
                  ) AS `pag`
                    ON (`pag`.`id_pto_cop_det` = `cop`.`id_pto_cop_det`)
                  WHERE `cop`.`id_ctb_doc` = :id_doc
                  ORDER BY `cargue`.`cod_pptal` ASC, `cop`.`id_pto_cop_det` ASC";
    $stmtRubros = $cmd->prepare($sqlRubros);
    $stmtRubros->execute([':id_doc' => $id_ctb_doc]);
    $rubros = $stmtRubros->fetchAll(PDO::FETCH_ASSOC);

    $totalCopBruto = 0.0;
    $totalSaldoPagar = 0.0;
    foreach ($rubros as &$rb) {
        $causado = round((float)$rb['val_causado'], 2);
        $libPrev = round((float)$rb['val_liberado_prev'], 2);
        $pagado = round((float)$rb['val_pagado'], 2);
        $saldo = round(($causado - $libPrev) - $pagado, 2);
        if ($saldo < 0) {
            $saldo = 0.0;
        }
        $rb['saldo_pagar'] = $saldo;
        $totalCopBruto += $causado;
        $totalSaldoPagar += $saldo;
    }
    unset($rb);
    $totalCopBruto = round($totalCopBruto, 2);
    $totalSaldoPagar = round($totalSaldoPagar, 2);

    if ($totalSaldoPagar <= 0) {
        echo '<div class="alert alert-warning m-3">Esta causación no tiene saldo pendiente por pagar para liberar.</div>';
        exit();
    }

    // 4. Consultar movimiento contable original en ctb_libaux
    $sqlLib = "SELECT
                    `l`.`id_ctb_libaux`,
                    `l`.`id_tercero_api`,
                    `l`.`id_cuenta`,
                    `l`.`debito`,
                    `l`.`credito`,
                    `l`.`ref`,
                    `l`.`id_sede`,
                    `c`.`cuenta`,
                    `c`.`nombre` AS `nom_cuenta`,
                    `t`.`nom_tercero`
               FROM `ctb_libaux` AS `l`
               LEFT JOIN `ctb_pgcp` AS `c`
                    ON (`l`.`id_cuenta` = `c`.`id_pgcp`)
               LEFT JOIN `tb_terceros` AS `t`
                    ON (`l`.`id_tercero_api` = `t`.`id_tercero_api`)
               WHERE `l`.`id_ctb_doc` = :id_doc
               ORDER BY `l`.`id_ctb_libaux` ASC";
    $stmtLib = $cmd->prepare($sqlLib);
    $stmtLib->execute([':id_doc' => $id_ctb_doc]);
    $libaux = $stmtLib->fetchAll(PDO::FETCH_ASSOC);

    if (empty($libaux)) {
        echo '<div class="alert alert-warning m-3">La causación no posee registros contables en ctb_libaux para revertir.</div>';
        exit();
    }

    $totalLibOrig = 0.0;
    foreach ($libaux as $lx) {
        $totalLibOrig += (float)$lx['debito'];
    }
    $baseEscala = $totalCopBruto > 0 ? $totalCopBruto : $totalLibOrig;
    $ratio = ($baseEscala > 0 && abs($totalSaldoPagar - $baseEscala) > 0.009)
        ? ($totalSaldoPagar / $baseEscala)
        : 1.0;

    $sumRevDeb = 0.0;
    $sumRevCred = 0.0;
    $maxDebIdx = -1;
    $maxCredIdx = -1;
    $maxDebVal = -1.0;
    $maxCredVal = -1.0;

    foreach ($libaux as $idx => &$lx) {
        $origDeb = round((float)$lx['debito'], 2);
        $origCred = round((float)$lx['credito'], 2);
        // Al contrario: lo que estaba en crédito pasa a débito y viceversa
        $revDeb = $ratio === 1.0 ? $origCred : round($origCred * $ratio, 2);
        $revCred = $ratio === 1.0 ? $origDeb : round($origDeb * $ratio, 2);

        $lx['orig_debito'] = $origDeb;
        $lx['orig_credito'] = $origCred;
        $lx['rev_debito'] = $revDeb;
        $lx['rev_credito'] = $revCred;

        $sumRevDeb += $revDeb;
        $sumRevCred += $revCred;

        if ($revDeb > $maxDebVal) {
            $maxDebVal = $revDeb;
            $maxDebIdx = $idx;
        }
        if ($revCred > $maxCredVal) {
            $maxCredVal = $revCred;
            $maxCredIdx = $idx;
        }
    }
    unset($lx);

    // Ajuste de redondeo al centavo para garantizar partida doble exacta
    $diff = round($sumRevDeb - $sumRevCred, 2);
    if (abs($diff) > 0 && abs($diff) <= 1.00) {
        if ($diff > 0 && $maxCredIdx >= 0) {
            $libaux[$maxCredIdx]['rev_credito'] = round($libaux[$maxCredIdx]['rev_credito'] + $diff, 2);
            $sumRevCred = round($sumRevCred + $diff, 2);
        } elseif ($diff < 0 && $maxDebIdx >= 0) {
            $libaux[$maxDebIdx]['rev_debito'] = round($libaux[$maxDebIdx]['rev_debito'] + abs($diff), 2);
            $sumRevDeb = round($sumRevDeb + abs($diff), 2);
        }
    }

    $detalleOrig = trim((string)($doc['detalle'] ?? ''));
    if (mb_stripos($detalleOrig, 'REVERSIÓN', 0, 'UTF-8') === 0 || mb_stripos($detalleOrig, 'REVERSION', 0, 'UTF-8') === 0) {
        $conceptoSugerido = $detalleOrig;
    } else {
        $conceptoSugerido = trim('REVERSIÓN ' . $detalleOrig);
    }
} catch (PDOException $e) {
    echo '<div class="alert alert-danger m-3">Error al consultar la causación: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit();
}
?>
<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="mb-0 text-white">
                <i class="fas fa-arrow-alt-circle-left me-2"></i>LIBERACIÓN DE SALDO DE CAUSACIÓN (<?= htmlspecialchars($ncon['cod'] . ' - ' . $ncon['nombre']) ?>)
            </h5>
        </div>
        <div class="p-3">
            <form id="formLiberarCausacion">
                <input type="hidden" name="id_ctb_doc" id="lib_id_ctb_doc" value="<?= (int)$id_ctb_doc ?>">
                <input type="hidden" id="lib_base_escala" value="<?= number_format($baseEscala, 2, '.', '') ?>">

                <div class="row g-2 mb-2">
                    <div class="col-md-3">
                        <label class="small fw-bold">CAUSACIÓN ORIGEN</label>
                        <input type="text" class="form-control form-control-sm bg-secondary-subtle" readonly
                               value="<?= htmlspecialchars($doc['cod_fuente'] . ' #' . $doc['id_manu'] . ' (' . $doc['fecha'] . ')') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold">DOCUMENTO A GENERAR</label>
                        <input type="text" class="form-control form-control-sm bg-secondary-subtle" readonly
                               value="<?= htmlspecialchars($ncon['cod'] . ' - ' . $ncon['nombre']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">NÚMERO ACTO (CONSECUTIVO)</label>
                        <input type="text" class="form-control form-control-sm bg-secondary-subtle text-end" readonly
                               value="<?= $consecutivoNcon ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="small fw-bold">FECHA DEL SISTEMA</label>
                        <input type="date" class="form-control form-control-sm bg-secondary-subtle" readonly
                               value="<?= htmlspecialchars($fecha_actual) ?>">
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-md-5">
                        <label class="small fw-bold">TERCERO</label>
                        <input type="text" class="form-control form-control-sm bg-secondary-subtle" readonly
                               value="<?= htmlspecialchars(($doc['nit_tercero'] ? $doc['nit_tercero'] . ' - ' : '') . ($doc['nom_tercero'] ?: '---')) ?>">
                    </div>
                    <div class="col-md-7">
                        <label for="lib_detalle" class="small fw-bold">CONCEPTO (INICIA CON REVERSIÓN)</label>
                        <textarea id="lib_detalle" name="detalle" rows="2" class="form-control form-control-sm bg-input" required><?= htmlspecialchars($conceptoSugerido) ?></textarea>
                    </div>
                </div>

                <hr class="my-2">
                <h6 class="fw-bold text-secondary mb-2"><i class="fas fa-coins me-1"></i>1. Detalle Presupuestal (Saldo por pagar en pto_cop_detalle)</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-striped table-bordered table-sm align-middle mb-0" style="font-size: 85%;">
                        <thead class="text-center">
                            <tr>
                                <th class="bg-sofia">CRP</th>
                                <th class="bg-sofia">Rubro</th>
                                <th class="bg-sofia">Valor Causado</th>
                                <th class="bg-sofia">Liberado Prev.</th>
                                <th class="bg-sofia">Pagado</th>
                                <th class="bg-sofia">Saldo por Pagar</th>
                                <th class="bg-sofia" style="width: 150px;">Valor a Liberar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rubros as $rb): ?>
                                <?php $idDet = (int)$rb['id_pto_cop_det']; ?>
                                <tr>
                                    <td class="text-center"><?= htmlspecialchars($rb['num_crp']) ?></td>
                                    <td><?= htmlspecialchars($rb['cod_pptal'] . ' - ' . $rb['nom_rubro']) ?></td>
                                    <td class="text-end"><?= number_format((float)$rb['val_causado'], 2, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((float)$rb['val_liberado_prev'], 2, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((float)$rb['val_pagado'], 2, ',', '.') ?></td>
                                    <td class="text-end fw-bold"><?= number_format((float)$rb['saldo_pagar'], 2, ',', '.') ?></td>
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               max="<?= number_format((float)$rb['saldo_pagar'], 2, '.', '') ?>"
                                               name="valor_liberar[<?= $idDet ?>]"
                                               value="<?= number_format((float)$rb['saldo_pagar'], 2, '.', '') ?>"
                                               class="form-control form-control-sm text-end bg-input input-liberar-rubro"
                                               data-max="<?= number_format((float)$rb['saldo_pagar'], 2, '.', '') ?>"
                                               <?= $rb['saldo_pagar'] <= 0 ? 'readonly' : '' ?>
                                               oninput="recalcularLiberacionCausacion()">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="5" class="text-end">TOTAL SALDO A LIBERAR:</td>
                                <td class="text-end"><?= number_format($totalSaldoPagar, 2, ',', '.') ?></td>
                                <td class="text-end" id="lblTotalLiberarPto"><?= number_format($totalSaldoPagar, 2, ',', '.') ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <h6 class="fw-bold text-secondary mb-2">
                    <i class="fas fa-exchange-alt me-1"></i>2. Reversión Contable en ctb_libaux (Débito ↔ Crédito)
                </h6>
                <?php if ($ratio < 1.0): ?>
                    <div class="alert alert-info py-1 px-2 small mb-2">
                        <i class="fas fa-info-circle me-1"></i>
                        La causación presenta pagos o liberaciones previas; el asiento invertido se calcula proporcionalmente al saldo a liberar (<?= number_format($ratio * 100, 2, ',', '.') ?>%) manteniendo partida doble. Puede ajustarlo si es necesario.
                    </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm align-middle mb-0" style="font-size: 85%;">
                        <thead class="text-center">
                            <tr>
                                <th class="bg-sofia">Cuenta Contable</th>
                                <th class="bg-sofia">Tercero</th>
                                <th class="bg-sofia">Orig. Débito</th>
                                <th class="bg-sofia">Orig. Crédito</th>
                                <th class="bg-sofia" style="width: 145px;">NCON Débito</th>
                                <th class="bg-sofia" style="width: 145px;">NCON Crédito</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($libaux as $lx): ?>
                                <?php $idLib = (int)$lx['id_ctb_libaux']; ?>
                                <tr class="fila-libaux-reversion"
                                    data-orig-deb="<?= number_format((float)$lx['orig_debito'], 2, '.', '') ?>"
                                    data-orig-cred="<?= number_format((float)$lx['orig_credito'], 2, '.', '') ?>">
                                    <td><?= htmlspecialchars($lx['cuenta'] . ' - ' . $lx['nom_cuenta']) ?></td>
                                    <td><?= htmlspecialchars($lx['nom_tercero'] ?: '---') ?></td>
                                    <td class="text-end text-muted"><?= number_format((float)$lx['orig_debito'], 2, ',', '.') ?></td>
                                    <td class="text-end text-muted"><?= number_format((float)$lx['orig_credito'], 2, ',', '.') ?></td>
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               name="libaux_debito[<?= $idLib ?>]"
                                               value="<?= number_format((float)$lx['rev_debito'], 2, '.', '') ?>"
                                               class="form-control form-control-sm text-end input-rev-debito <?= $lx['orig_credito'] > 0 ? 'bg-input' : 'bg-secondary-subtle' ?>"
                                               <?= $lx['orig_credito'] > 0 ? '' : 'readonly' ?>
                                               oninput="recalcularTotalesLibauxReversion()">
                                    </td>
                                    <td>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               name="libaux_credito[<?= $idLib ?>]"
                                               value="<?= number_format((float)$lx['rev_credito'], 2, '.', '') ?>"
                                               class="form-control form-control-sm text-end input-rev-credito <?= $lx['orig_debito'] > 0 ? 'bg-input' : 'bg-secondary-subtle' ?>"
                                               <?= $lx['orig_debito'] > 0 ? '' : 'readonly' ?>
                                               oninput="recalcularTotalesLibauxReversion()">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="4" class="text-end">SUMAS IGUALES NCON:</td>
                                <td class="text-end" id="lblTotalRevDebito"><?= number_format($sumRevDeb, 2, ',', '.') ?></td>
                                <td class="text-end" id="lblTotalRevCredito"><?= number_format($sumRevCred, 2, ',', '.') ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </form>
        </div>
        <div class="text-end px-3 pb-3">
            <button type="button" class="btn btn-primary btn-sm" onclick="ejecutarLiberacionCausacion()">
                <i class="fas fa-check me-1"></i>Generar Nota Contable y Liberar
            </button>
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        </div>
    </div>
</div>
