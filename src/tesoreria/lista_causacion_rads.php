<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: ../../index.php');
    exit();
}
include '../../config/autoloader.php';


use Src\Common\Php\Clases\Permisos;

$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);

$id_doc = isset($_POST['id_doc']) ? (int) $_POST['id_doc'] : 0;
$id_tercero = isset($_POST['id_tercero']) ? (int) $_POST['id_tercero'] : 0;
$id_doc_rad = isset($_POST['id_doc_rad']) ? (int) $_POST['id_doc_rad'] : 0;
$id_vigencia = (int) $_SESSION['id_vigencia'];
// Consulta tipo de presupuesto
$cmd = \Config\Clases\Conexion::getConexion();

$causaciones = [];
$causadosMap = [];
$recaudadosMap = [];

try {
    // 1. Obtener únicamente los documentos FELE del tercero y vigencia
    $sql = "SELECT
                `ctb_doc`.`id_ctb_doc`
                , `ctb_doc`.`id_manu`
                , `ctb_doc`.`id_rad`
                , `ctb_factura`.`num_doc` AS `num_factura`
                , DATE_FORMAT(`ctb_doc`.`fecha`,'%Y-%m-%d') AS `fecha`
            FROM
                `ctb_doc`
                INNER JOIN `ctb_fuente`
                    ON (`ctb_doc`.`id_tipo_doc` = `ctb_fuente`.`id_doc_fuente`)
                LEFT JOIN `ctb_factura`
                    ON (`ctb_doc`.`id_ctb_doc` = `ctb_factura`.`id_ctb_doc`)
            WHERE (`ctb_fuente`.`cod` = 'FELE'
                AND `ctb_doc`.`id_tercero` = :id_tercero
                AND `ctb_doc`.`id_vigencia` = :id_vigencia
                AND `ctb_doc`.`estado` = 2)";
    $rs = $cmd->prepare($sql);
    $rs->execute([
        ':id_tercero' => $id_tercero,
        ':id_vigencia' => $id_vigencia,
    ]);
    $causaciones = $rs->fetchAll(PDO::FETCH_ASSOC);
    $rs->closeCursor();
    unset($rs);

    if (!empty($causaciones)) {
        $idsCtb = [];
        $idsCtbConRad = [];
        foreach ($causaciones as $row) {
            $idCtb = (int) $row['id_ctb_doc'];
            $idsCtb[] = $idCtb;
            if (!empty($row['id_rad'])) {
                $idsCtbConRad[] = $idCtb;
            }
        }
        $idsIn = implode(',', array_values(array_unique($idsCtb)));

        // 2. Sumar débitos en ctb_libaux filtrando por los id_ctb_doc obtenidos (evita escanear toda la tabla)
        $sqlCausado = "SELECT
                            `id_ctb_doc`
                            , IFNULL(SUM(`debito`), 0) AS `valor`
                       FROM `ctb_libaux`
                       WHERE `id_ctb_doc` IN ($idsIn)
                       GROUP BY `id_ctb_doc`";
        $rs = $cmd->query($sqlCausado);
        foreach ($rs->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $causadosMap[(int) $row['id_ctb_doc']] = (float) $row['valor'];
        }
        $rs->closeCursor();
        unset($rs);

        // 3. Sumar recaudos filtrando únicamente por los documentos que tienen id_rad
        if (!empty($idsCtbConRad)) {
            $idsRadIn = implode(',', array_values(array_unique($idsCtbConRad)));
            $sqlRecaudado = "SELECT
                                `ctb_doc`.`id_ctb_doc`
                                , IFNULL(SUM(IFNULL(`pto_rec_detalle`.`valor`, 0) - IFNULL(`pto_rec_detalle`.`valor_liberado`, 0)), 0) AS `valor`
                             FROM `ctb_doc`
                             INNER JOIN `pto_rad`
                                 ON (`ctb_doc`.`id_rad` = `pto_rad`.`id_pto_rad`)
                             INNER JOIN `pto_rad_detalle`
                                 ON (`pto_rad_detalle`.`id_pto_rad` = `pto_rad`.`id_pto_rad`)
                             INNER JOIN `pto_rec_detalle`
                                 ON (`pto_rec_detalle`.`id_pto_rad_detalle` = `pto_rad_detalle`.`id_pto_rad_det`)
                             INNER JOIN `pto_rec`
                                 ON (`pto_rec_detalle`.`id_pto_rac` = `pto_rec`.`id_pto_rec`)
                             WHERE (`ctb_doc`.`id_ctb_doc` IN ($idsRadIn)
                                 AND `pto_rad`.`estado` > 0
                                 AND `pto_rec`.`estado` > 0
                                 AND `pto_rec`.`id_manu` = `ctb_doc`.`id_ctb_doc`)
                             GROUP BY `ctb_doc`.`id_ctb_doc`";
            $rs = $cmd->query($sqlRecaudado);
            foreach ($rs->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $recaudadosMap[(int) $row['id_ctb_doc']] = (float) $row['valor'];
            }
            $rs->closeCursor();
            unset($rs);
        }
    }
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}

?>
<script>
    $('#tableCausacionPagos').DataTable({
        language: dataTable_es,
        "order": [
            [0, "desc"]
        ]

    });
    $('#tableCausacionPagos').wrap('<div class="overflow" />');
</script>
<div class="px-0">

    <div class="shadow">
        <div class="card-header text-center py-2" style="background-color: #16a085 !important;">
            <h5 class="mb-0" style="color: white;">LISTA DE CAUSACIONES PARA PAGO DEL TERCERO</h5>
        </div>
        <div class="px-3 pt-2">
            <table id="tableCausacionPagos" class="table table-striped table-bordered table-sm table-hover shadow"
                style="width: 100%;">
                <thead>
                    <tr>
                        <th class="bg-sofia">No causación</th>
                        <th class="bg-sofia">Fecha</th>
                        <th class="bg-sofia">Valor Causado</th>
                        <th class="bg-sofia">Valor Recaudado</th>
                        <th class="bg-sofia">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <div id="datostabla">
                        <?php
                        foreach ($causaciones as $ce) {
                            $id = (int) $ce['id_ctb_doc'];
                            $fecha = $ce['fecha'];
                            $fact = $ce['num_factura'];
                            $editar = null;
                            if ($permisos->PermisosUsuario($opciones, 5601, 2) || $id_rol == 1) {
                                $editar = '<button value="' . $id_doc . '" onclick="cargaRubroPagInvoice(' . $id . ', this, \'' . $fact . '\')" class="btn btn-outline-info btn-xs rounded-circle me-1 shadow" title="Imputar"><span class="fas fa-chevron-circle-down"></span></button>';
                            }

                            $val_causado = $causadosMap[$id] ?? 0.0;
                            $val_recaudado = $recaudadosMap[$id] ?? 0.0;
                            $saldo = $val_causado - $val_recaudado;
                            if (!($saldo > 0)) {
                                $editar = null;
                            }
                            ?>
                            <tr id="<?= $id; ?>">
                                <td class="text-start"><?= $ce['id_manu']; ?></td>
                                <td class="text-start"><?= $fecha; ?></td>
                                <td class="text-end">$ <?= number_format($val_causado, 2, '.', ','); ?></td>
                                <td class="text-end">$ <?= number_format($val_recaudado, 2, '.', ','); ?></td>
                                <td class="text-center"> <?= $editar; ?></td>

                            </tr>
                            <?php
                        }
                        ?>
                    </div>
                </tbody>
            </table>
            <div id="detalle-rubros">

            </div>
            <div class="text-end py-3">
                <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</a>
            </div>

        </div>


    </div>
    <?php
