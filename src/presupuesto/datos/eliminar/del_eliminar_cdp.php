<?php

use Config\Clases\Logs;
use Src\Common\Php\Clases\NominaFlujo;

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
$data = intval(file_get_contents("php://input"));
include '../../../../config/autoloader.php';
// Inicio conexion a la base de datos
$cmd = \Config\Clases\Conexion::getConexion();

// Inicio transaccion 

try {
    $cmd->beginTransaction();

    NominaFlujo::reversarCdp($cmd, $data);

    $query = "DELETE FROM `pto_cdp` WHERE `id_pto_cdp` = ?";
    $query = $cmd->prepare($query);
    $query->bindParam(1, $data, PDO::PARAM_INT);
    $query->execute();
    if ($query->rowCount() > 0) {
        $sql = "DELETE FROM `pto_cdp` WHERE `id_pto_cdp` = $data";
        Logs::guardaLog($sql);
        $cmd->commit();
        echo "ok";
    } else {
        if ($cmd->inTransaction()) {
            $cmd->rollBack();
        }
        echo $query->errorInfo()[2];
    }
} catch (Throwable $e) {
    if (isset($cmd) && $cmd instanceof PDO && $cmd->inTransaction()) {
        $cmd->rollBack();
    }
    echo ($e instanceof PDOException && $e->getCode() == 2002) ? 'Sin Conexión a Mysql (Error: 2002)' : $e->getMessage();
}
