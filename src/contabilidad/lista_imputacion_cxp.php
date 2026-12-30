<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: ../../index.php');
    exit();
}
include '../../config/autoloader.php';
$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

use Config\Clases\Plantilla;
use Src\Common\Php\Clases\Permisos;

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);

$id_doc = isset($_POST['id']) ? (int)$_POST['id'] : exit('Acceso no disponible');
$listado = [];

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    // Obtener el CRP asociado al documento, su vigencia y, si aplica, el contrato (sea desde el CRP inicial o desde una adición)
    $sqlDoc = "SELECT
                    `ctb_doc`.`id_crp`,
                    `ctb_doc`.`id_vigencia`,
                    COALESCE(`c1`.`id_contrato_compra`, `c2`.`id_adq`, 0) AS `id_contrato_compra`
               FROM `ctb_doc`
               INNER JOIN `pto_crp`
                   ON (`ctb_doc`.`id_crp` = `pto_crp`.`id_pto_crp`)
               LEFT JOIN `ctt_adquisiciones` AS `a1`
                   ON (`pto_crp`.`id_cdp` = `a1`.`id_cdp` AND `pto_crp`.`id_cdp` > 0)
               LEFT JOIN `ctt_contratos` AS `c1`
                   ON (`c1`.`id_compra` = `a1`.`id_adquisicion`)
               LEFT JOIN `ctt_novedad_adicion_prorroga` AS `c2`
                   ON (`pto_crp`.`id_cdp` = `c2`.`id_cdp` AND `pto_crp`.`id_cdp` > 0)
               WHERE `ctb_doc`.`id_ctb_doc` = ?
               LIMIT 1";
    $stmtDoc = $cmd->prepare($sqlDoc);
    $stmtDoc->execute([$id_doc]);
    $infoDoc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
    $stmtDoc->closeCursor();

    $id_crp = !empty($infoDoc) ? (int)$infoDoc['id_crp'] : 0;
    $id_vigencia = !empty($infoDoc['id_vigencia']) ? (int)$infoDoc['id_vigencia'] : (int)($_SESSION['id_vigencia'] ?? 0);
    $id_contrato = !empty($infoDoc) ? (int)$infoDoc['id_contrato_compra'] : 0;

    if ($id_crp > 0) {
        $sql = "SELECT
                    ? AS `id_ctb_doc`
                    , `crp`.`id_tercero_api`
                    , IFNULL(`crp`.`valor`, 0) - IFNULL(`crp`.`valor_liberado`, 0) AS `valor_crp`
                    , `pto_cdp_detalle`.`id_rubro`
                    , `pto_cargue`.`cod_pptal`
                    , `pto_cargue`.`nom_rubro`
                    , IFNULL(`t1`.`valor`, 0) - IFNULL(`t1`.`valor_liberado`, 0) AS `valor_cop`
                    , `crp`.`id_pto_crp_det`
                    , `pto_crp`.`id_manu`
                FROM
                    `pto_crp`
                    LEFT JOIN `pto_presupuestos` AS `pp`
                        ON (`pto_crp`.`id_pto` = `pp`.`id_pto`)
                    INNER JOIN (
                        SELECT
                            COALESCE(MIN(CASE WHEN `valor` > 0 THEN `id_pto_crp_det` END), MIN(`id_pto_crp_det`)) AS `id_pto_crp_det`
                            , `id_pto_crp`
                            , `id_pto_cdp_det`
                            , COALESCE(MAX(CASE WHEN `valor` > 0 THEN `id_tercero_api` END), MAX(`id_tercero_api`)) AS `id_tercero_api`
                            , SUM(`valor`) AS `valor`
                            , SUM(`valor_liberado`) AS `valor_liberado`
                        FROM `pto_crp_detalle`
                        GROUP BY `id_pto_crp`, `id_pto_cdp_det`
                    ) AS `crp`
                        ON (`crp`.`id_pto_crp` = `pto_crp`.`id_pto_crp`)
                    INNER JOIN `pto_cdp_detalle`
                        ON (`crp`.`id_pto_cdp_det` = `pto_cdp_detalle`.`id_pto_cdp_det`)
                    INNER JOIN `pto_cargue`
                        ON (`pto_cdp_detalle`.`id_rubro` = `pto_cargue`.`id_cargue`)
                    LEFT JOIN (
                        SELECT
                            `pto_crp_detalle`.`id_pto_crp`
                            , `pto_crp_detalle`.`id_pto_cdp_det`
                            , IFNULL(SUM(`pto_cop_detalle`.`valor`), 0) AS `valor`
                            , IFNULL(SUM(`pto_cop_detalle`.`valor_liberado`), 0) AS `valor_liberado`
                        FROM
                            `pto_cop_detalle`
                        INNER JOIN `ctb_doc`
                            ON (`pto_cop_detalle`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                        INNER JOIN `pto_crp_detalle`
                            ON (`pto_cop_detalle`.`id_pto_crp_det` = `pto_crp_detalle`.`id_pto_crp_det`)
                        WHERE (`ctb_doc`.`estado` > 0)
                        GROUP BY `pto_crp_detalle`.`id_pto_crp`, `pto_crp_detalle`.`id_pto_cdp_det`
                    ) AS `t1`
                        ON (`t1`.`id_pto_crp` = `crp`.`id_pto_crp` AND `t1`.`id_pto_cdp_det` = `crp`.`id_pto_cdp_det`)
                WHERE `pto_crp`.`id_pto_crp` = ?
                   OR (
                       ? > 0
                       AND `pto_crp`.`estado` = 2
                       AND `pto_crp`.`id_pto_crp` <> ?
                       AND `pp`.`id_vigencia` = ?
                       AND `pto_crp`.`id_cdp` IN (
                           SELECT `ca`.`id_cdp`
                           FROM `ctt_contratos` AS `cc`
                           INNER JOIN `ctt_adquisiciones` AS `ca`
                               ON (`cc`.`id_compra` = `ca`.`id_adquisicion`)
                           WHERE `cc`.`id_contrato_compra` = ? AND `ca`.`id_cdp` IS NOT NULL AND `ca`.`id_cdp` > 0
                           UNION
                           SELECT `nap`.`id_cdp`
                           FROM `ctt_novedad_adicion_prorroga` AS `nap`
                           WHERE `nap`.`id_adq` = ? AND `nap`.`id_cdp` IS NOT NULL AND `nap`.`id_cdp` > 0
                       )
                   )
                ORDER BY (`pto_crp`.`id_pto_crp` = ?) DESC, `pto_crp`.`id_pto_crp` ASC, `crp`.`id_pto_crp_det` ASC";
        $rs = $cmd->prepare($sql);
        $rs->execute([$id_doc, $id_crp, $id_contrato, $id_crp, $id_vigencia, $id_contrato, $id_contrato, $id_crp]);
        $listado = $rs->fetchAll(PDO::FETCH_ASSOC);
        $rs->closeCursor();
        unset($rs);
    }
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
//consulto los datos del cop
$val_factura = 0;
try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $sql = "SELECT
                `valor_pago`
                , `valor_base`
            FROM
                `ctb_factura`
            WHERE (`id_ctb_doc` = ?)";
    $rs = $cmd->prepare($sql);
    $rs->execute([$id_doc]);
    $valor = $rs->fetch(PDO::FETCH_ASSOC);
    $val_factura = !empty($valor) ? ($valor['valor_pago'] ?? 0) : 0;
    $rs->closeCursor();
    $cmd = null;
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
$detalles = [];
try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $sql = "SELECT
                `id_pto_crp_det`
                , `valor`
                , `valor_liberado`
                , `id_pto_cop_det`
            FROM
                `pto_cop_detalle`
            WHERE (`id_ctb_doc` = ?)";
    $rs = $cmd->prepare($sql);
    $rs->execute([$id_doc]);
    $detalles = $rs->fetchAll(PDO::FETCH_ASSOC);
    $rs->closeCursor();
    unset($rs);
    $cmd = null;
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}

?>
<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="mb-0" style="color: white;">LISTA DE IMPUTACIONES DE CUENTA POR PAGAR </h5>
        </div>
        <div class="p-3">
            <form id="formImputacion">
                <input type="hidden" name="id_doc" value="<?php echo $id_doc ?>">
                <?php
                $band = true;
                $contar = is_array($listado) ? count($listado) : 0;
                if ($contar === 0) {
                    echo '<div class="alert alert-warning mb-0">No se encontraron rubros presupuestales con CRP cerrado para imputar.</div>';
                }
                $crp_det_ids = array_column($detalles, 'id_pto_crp_det');
                foreach ($listado as $l) {
                    $max = round($l['valor_crp'] - $l['valor_cop'], 2);
                    $key = array_search($l['id_pto_crp_det'], $crp_det_ids);
                    $bg_color = $key !== false ? 'border-success' : 'border-secondary';
                    $id_detalle = $key !== false ? $detalles[$key]['id_pto_cop_det'] . '-' . $l['id_pto_crp_det'] : '0-' . $l['id_pto_crp_det'];
                    $id_detalle = $id_detalle . '-' . $l['id_tercero_api'];
                    if ($key !== false) {
                        $max = round($max + $detalles[$key]['valor'], 2);
                        $val_input = $detalles[$key]['valor'];
                    } else {
                        $val_input = $contar == 1 ? $val_factura : $max;
                    }
                    $max = max(0, $max);
                ?>
                    <div class="row mb-2">
                        <div class="col-md-1">
                            <?php if ($band) { ?>
                                <span class="small">CRP</span>
                            <?php } ?>
                            <div class="form-control form-control-sm bg-input text-start text-muted <?php echo $bg_color ?>" readonly><?php echo $l['id_manu'] ?></div>
                        </div>
                        <div class="col-md-3">
                            <?php if ($band) { ?>
                                <span class="small">Código presupuestal</span>
                            <?php } ?>
                            <div class="form-control form-control-sm bg-input text-start text-muted <?php echo $bg_color ?>" readonly><?php echo $l['cod_pptal'] ?></div>
                        </div>
                        <div class="col-md-4">
                            <?php if ($band) { ?>
                                <span class="small">Rubro</span>
                            <?php } ?>
                            <div class="form-control form-control-sm bg-input text-start text-muted <?php echo $bg_color ?>" readonly><?php echo $l['nom_rubro'] ?></div>
                        </div>
                        <div class="col-md-2">
                            <?php if ($band) { ?>
                                <span for="valor_<?php echo $l['id_pto_crp_det'] ?>" class="small">Valor RP</span>
                            <?php } ?>
                            <div class="form-control form-control-sm bg-input text-start text-muted <?php echo $bg_color ?>" readonly><?php echo number_format($max, 2) ?></div>
                        </div>
                        <div class="col-md-2">
                            <?php if ($band) { ?>
                                <span for="valor_<?php echo $l['id_pto_crp_det'] ?>" class="small">Valor CxP</span>
                            <?php } ?>
                            <input type="text" name="valor[<?php echo $id_detalle ?>]" id="valor_<?php echo $l['id_pto_crp_det'] ?>" onkeyup="NumberMiles(this)" class="form-control form-control-sm bg-input text-end ValImputacion" min="0" max="<?php echo $max ?>" value="<?php echo number_format($val_input, 2) ?>">
                        </div>
                    </div>
                <?php
                    $band = false;
                }
                ?>
            </form>
        </div>
    </div>
    <div class="text-end pt-3">
        <button type="button" class="btn btn-primary btn-sm" onclick="DetalleImputacionCtasPorPagar(this)">Guardar</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"> Aceptar</a>
    </div>
</div>