<?php

use Config\Clases\Logs;
use Src\Common\Php\Clases\NominaFlujo;

$_post = json_decode(file_get_contents('php://input') ?: '{}', true);
$id = intval($_post['id'] ?? 0);
include '../../../../config/autoloader.php';

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $cmd->beginTransaction();

    NominaFlujo::reversarContabilidad($cmd, $id);

    $query = $cmd->prepare("DELETE FROM ctb_doc WHERE id_ctb_doc = ?");
    $query->bindParam(1, $id, PDO::PARAM_INT);
    $query->execute();
    if ($query->rowCount() > 0) {
        $consulta = "DELETE FROM ctb_doc WHERE id_ctb_doc = $id";
        Logs::guardaLog($consulta);
        $cmd->commit();
        echo 'ok';
    } else {
        if ($cmd->inTransaction()) {
            $cmd->rollBack();
        }
        echo $query->errorInfo()[2];
    }
    $cmd = null;
} catch (Throwable $e) {
    if (isset($cmd) && $cmd instanceof PDO && $cmd->inTransaction()) {
        $cmd->rollBack();
    }
    echo ($e instanceof PDOException && $e->getCode() == 2002) ? 'Sin Conexión a Mysql (Error: 2002)' : $e->getMessage();
}
