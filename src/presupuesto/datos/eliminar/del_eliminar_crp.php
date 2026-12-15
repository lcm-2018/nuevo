<?php

use Config\Clases\Logs;
use Src\Common\Php\Clases\NominaFlujo;

$data = intval(file_get_contents("php://input"));
include '../../../../config/autoloader.php';
// Inicio conexion a la base de datos
try {
    $cmd = \Config\Clases\Conexion::getConexion();
} catch (Exception $e) {
    die("No se pudo conectar: " . $e->getMessage());
}
// Inicio transaccion 
try {
    $cmd->beginTransaction();

    NominaFlujo::reversarCrp($cmd, $data);

    $query = $cmd->prepare("DELETE FROM `pto_crp` WHERE `id_pto_crp` = ?");
    $query->bindParam(1, $data, PDO::PARAM_INT);
    $query->execute();
    if ($query->rowCount() > 0) {
        $consulta = "DELETE FROM `pto_crp` WHERE `id_pto_crp` = $data";
        Logs::guardaLog($consulta);
        $cmd->commit();
        echo 'ok';
    } else {
        if ($cmd->inTransaction()) {
            $cmd->rollBack();
        }
        echo 'error:' . $query->errorInfo()[2];
    }
} catch (Throwable $e) {
    if (isset($cmd) && $cmd instanceof PDO && $cmd->inTransaction()) {
        $cmd->rollBack();
    }
    echo ($e instanceof PDOException && $e->getCode() == 2002) ? 'Sin Conexión a Mysql (Error: 2002)' : $e->getMessage();
}
