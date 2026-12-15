<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}

$id_pto_doc = isset($_POST['id_pto_doc']) ? intval($_POST['id_pto_doc']) : exit('Acceso no disponible');
$fecha = $_POST['fecha'];
$motivo = $_POST['objeto'];
$iduser = $_SESSION['id_user'];
$estado = 0;
include '../../../../config/autoloader.php';
use Config\Clases\Logs;
use Src\Common\Php\Clases\NominaFlujo;

$response['status'] = 'error';
try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $date = new DateTime('now', new DateTimeZone('America/Bogota'));
    $fechaAct = $date->format('Y-m-d H:i:s');

    $cmd->beginTransaction();

    // Verificar si es una causación que tiene NCON de liberación activa
    $stmtAct = $cmd->prepare("SELECT COUNT(*) FROM `ctb_doc` `d`
                              INNER JOIN `ctb_fuente` `f` ON (`d`.`id_tipo_doc` = `f`.`id_doc_fuente`)
                              WHERE `f`.`cod` = 'NCON' AND `d`.`estado` > 0 AND `d`.`id_ctb_doc_tipo3` = ?");
    $stmtAct->execute([$id_pto_doc]);
    if ((int)$stmtAct->fetchColumn() > 0) {
        throw new Exception('No se puede anular la causación porque tiene notas contables de liberación activas.');
    }

    // Verificar si es una NCON generada por liberación de causación (tabla ctb_cop_liberacion)
    $tieneTablaLib = $cmd->query("SHOW TABLES LIKE 'ctb_cop_liberacion'")->fetchColumn();
    if ($tieneTablaLib) {
        $stmtLibs = $cmd->prepare("SELECT `id_pto_cop_det`, `valor_liberado`
                                   FROM `ctb_cop_liberacion`
                                   WHERE `id_ctb_doc_ncon` = ?");
        $stmtLibs->execute([$id_pto_doc]);
        $liberaciones = $stmtLibs->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($liberaciones)) {
            $stmtSaldoCrp = $cmd->prepare("SELECT
                    (IFNULL(`crp`.`valor`, 0) - IFNULL(`crp`.`valor_liberado`, 0)) -
                    IFNULL((
                        SELECT SUM(IFNULL(`c2`.`valor`, 0) - IFNULL(`c2`.`valor_liberado`, 0))
                        FROM `pto_cop_detalle` `c2`
                        INNER JOIN `ctb_doc` `d2` ON (`c2`.`id_ctb_doc` = `d2`.`id_ctb_doc`)
                        WHERE `c2`.`id_pto_crp_det` = `cop`.`id_pto_crp_det` AND `d2`.`estado` > 0
                    ), 0) AS `saldo_crp`
                FROM `pto_cop_detalle` `cop`
                INNER JOIN `pto_crp_detalle` `crp` ON (`cop`.`id_pto_crp_det` = `crp`.`id_pto_crp_det`)
                WHERE `cop`.`id_pto_cop_det` = ?
                FOR UPDATE");
            $stmtRestaurar = $cmd->prepare("UPDATE `pto_cop_detalle`
                                            SET `valor_liberado` = GREATEST(0, ROUND(IFNULL(`valor_liberado`, 0) - ?, 2)),
                                                `id_user_act` = ?,
                                                `fecha_act` = ?
                                            WHERE `id_pto_cop_det` = ?");
            foreach ($liberaciones as $lib) {
                $idCopDet = (int)$lib['id_pto_cop_det'];
                $valLib = round((float)$lib['valor_liberado'], 2);
                $stmtSaldoCrp->execute([$idCopDet]);
                $saldoCrp = round((float)$stmtSaldoCrp->fetchColumn(), 2);
                if ($saldoCrp + 0.009 < $valLib) {
                    throw new Exception('No se puede anular la nota contable porque el saldo del CRP asociado ya fue comprometido o liberado.');
                }
                $stmtRestaurar->execute([$valLib, $iduser, $fechaAct, $idCopDet]);
                Logs::guardaLog("UPDATE `pto_cop_detalle` SET `valor_liberado` = GREATEST(0, IFNULL(`valor_liberado`,0) - $valLib) WHERE `id_pto_cop_det` = $idCopDet (Anulacion NCON=$id_pto_doc)");
            }
        }
    }

    // Verificar si la causación de nómina tiene comprobantes de egreso activos en Tesorería
    NominaFlujo::reversarContabilidad($cmd, $id_pto_doc);

    $sql = "UPDATE `ctb_doc`
                SET `id_user_anula` = ?,`fecha_anula` = ?,`concepto_anula` = ?, `estado` = ?
            WHERE `id_ctb_doc` = ?";
    $sql = $cmd->prepare($sql);
    $sql->bindParam(1, $iduser, PDO::PARAM_INT);
    $sql->bindParam(2, $fecha, PDO::PARAM_STR);
    $sql->bindParam(3, $motivo, PDO::PARAM_STR);
    $sql->bindParam(4, $estado, PDO::PARAM_INT);
    $sql->bindParam(5, $id_pto_doc, PDO::PARAM_INT);
    if ($sql->execute()) {
        Logs::guardaLog("UPDATE `ctb_doc` SET `id_user_anula` = $iduser, `fecha_anula` = '$fecha', `concepto_anula` = '$motivo', `estado` = $estado WHERE `id_ctb_doc` = $id_pto_doc");
        $cmd->commit();
        $response['status'] = 'ok';
    } else {
        throw new Exception($sql->errorInfo()[2]);
    }
    $cmd = null;
} catch (Throwable $e) {
    if (isset($cmd) && $cmd->inTransaction()) {
        $cmd->rollBack();
    }
    $response['msg'] = ($e instanceof PDOException && $e->getCode() == 2002) ? 'Sin Conexión a Mysql (Error: 2002)' : $e->getMessage();
}
echo json_encode($response);
