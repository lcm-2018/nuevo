<?php

include '../../../../config/autoloader.php';
session_start();
$data = file_get_contents("php://input");
$id_user = $_SESSION['id_user'];
$date = new DateTime('now', new DateTimeZone('America/Bogota'));
$fecha = $date->format('Y-m-d H:i:s');
$estado = '1';
// update ctb_libaux set estado='C' where id_ctb_doc=$data;
// Realizo conexion con la base de datos
try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $idDoc = intval($data);
    $tieneTablaLib = $cmd->query("SHOW TABLES LIKE 'ctb_cop_liberacion'")->fetchColumn();
    if ($tieneTablaLib) {
        $stmtLib = $cmd->prepare("SELECT COUNT(*) FROM `ctb_cop_liberacion` WHERE `id_ctb_doc_ncon` = ?");
        $stmtLib->execute([$idDoc]);
        if ((int)$stmtLib->fetchColumn() > 0) {
            echo "No se puede abrir una Nota Contable de liberación de causación; si requiere revertirla debe anularla.";
            exit();
        }
    }
    $stmtAct = $cmd->prepare("SELECT COUNT(*) FROM `ctb_doc` `d`
                              INNER JOIN `ctb_fuente` `f` ON (`d`.`id_tipo_doc` = `f`.`id_doc_fuente`)
                              WHERE `f`.`cod` = 'NCON' AND `d`.`estado` > 0 AND `d`.`id_ctb_doc_tipo3` = ?");
    $stmtAct->execute([$idDoc]);
    if ((int)$stmtAct->fetchColumn() > 0) {
        echo "No se puede abrir una causación que tiene notas contables de liberación activas.";
        exit();
    }

    \Src\Common\Php\Clases\NominaFlujo::validarAnularOeliminarCnom($cmd, $idDoc);

    $sql = "UPDATE `ctb_doc`
                SET `estado` = ?, `id_user_act` = ?, `fecha_act` = ?
            WHERE `id_ctb_doc` = ? AND `estado` != 0";
    $query = $cmd->prepare($sql);
    $query->bindParam(1, $estado, PDO::PARAM_INT);
    $query->bindParam(2, $id_user, PDO::PARAM_INT);
    $query->bindParam(3, $fecha, PDO::PARAM_STR);
    $query->bindParam(4, $data, PDO::PARAM_INT);
    $query->execute();
    if ($query->rowCount() > 0) {
        echo "ok";
    } else {
        echo "error: " . $cmd->errorInfo()[2];
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
