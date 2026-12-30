<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}

$id_pto_doc = isset($_POST['id_pto_doc']) ? $_POST['id_pto_doc'] : exit('Acceso no disponible');
$fecha = $_POST['fecha'];
$motivo = $_POST['objeto'];
$iduser = $_SESSION['id_user'];
$id_doc = $_POST['id_doc'];
$estado = 0;
include '../../../../config/autoloader.php';
use Config\Clases\Logs;
use Src\Common\Php\Clases\NominaFlujo;

$response['status'] = 'error';
try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $cmd->beginTransaction();

    $sql = "UPDATE `ctb_doc`
                    SET `id_user_anula` = ?,`fecha_anula` = ?,`concepto_anula` = ?, `estado` = ?
                WHERE `id_ctb_doc`  = ?";
    $sql = $cmd->prepare($sql);
    $sql->bindParam(1, $iduser, PDO::PARAM_INT);
    $sql->bindParam(2, $fecha, PDO::PARAM_STR);
    $sql->bindParam(3, $motivo, PDO::PARAM_STR);
    $sql->bindParam(4, $estado, PDO::PARAM_INT);
    $sql->bindParam(5, $id_pto_doc, PDO::PARAM_INT);
    if ($sql->execute()) {
        Logs::guardaLog("UPDATE `ctb_doc` SET `id_user_anula` = $iduser, `fecha_anula` = '$fecha', `concepto_anula` = '$motivo', `estado` = $estado WHERE `id_ctb_doc` = $id_pto_doc");
        $sql2 = "UPDATE `pto_rec`
                    SET `estado` = 0
                WHERE `id_ctb_doc` = ?";
        $sql2 = $cmd->prepare($sql2);
        $sql2->bindParam(1, $id_pto_doc, PDO::PARAM_INT);
        $sql2->execute();
        if ($id_doc == 11) {
            $sql3 = "UPDATE `ctb_doc`
                    SET `id_ctb_doc_tipo3` = NULL
                WHERE `id_ctb_doc_tipo3` = ?";
            $sql3 = $cmd->prepare($sql3);
            $sql3->bindParam(1, $id_pto_doc, PDO::PARAM_INT);
            $sql3->execute();
        }
        NominaFlujo::reversarTesoreria($cmd, (int)$id_pto_doc);
        $cmd->commit();
        $response['status'] = 'ok';
    } else {
        if ($cmd->inTransaction()) {
            $cmd->rollBack();
        }
        $response['msg'] = $sql->errorInfo()[2];
    }
    $cmd = null;
} catch (Throwable $e) {
    if (isset($cmd) && $cmd instanceof PDO && $cmd->inTransaction()) {
        $cmd->rollBack();
    }
    $response['msg'] = ($e instanceof PDOException && $e->getCode() == 2002) ? 'Sin Conexión a Mysql (Error: 2002)' : $e->getMessage();
}
echo json_encode($response);
