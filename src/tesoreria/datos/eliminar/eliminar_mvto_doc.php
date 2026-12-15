<?php

use Config\Clases\Logs;
use Src\Common\Php\Clases\NominaFlujo;

$_post = json_decode(file_get_contents('php://input') ?: '{}', true);
$id = intval($_post['id'] ?? 0);

include '../../../../config/autoloader.php';

// Incio la transaccion
$response['status'] = 'error';

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $cmd->beginTransaction();

    // Reversar relación con nómina antes de eliminar el documento (antes del CASCADE de pto_pag_detalle)
    NominaFlujo::reversarTesoreria($cmd, $id);

    //---------------- eliminar pto_rad, pto_rec, pto_rad_detalle y pto_rec_detalle con id_ctb_doc
    $id_pto_rec = 0;
    $id_pto_rad = 0;

    $sql = "SELECT id_pto_rec FROM pto_rec WHERE id_ctb_doc = $id LIMIT 1";
    $rs = $cmd->query($sql);
    $obj_id_pto_rec = $rs ? $rs->fetch() : null;

    if (!empty($obj_id_pto_rec)) {
        $id_pto_rec = $obj_id_pto_rec['id_pto_rec'] ?? 0;
    }

    $sql = "DELETE FROM pto_rec_detalle WHERE id_pto_rac = $id_pto_rec";
    $rs = $cmd->query($sql);

    $sql = "DELETE FROM pto_rec WHERE id_ctb_doc = $id";
    $rs = $cmd->query($sql);

    $sql = "SELECT id_pto_rad FROM pto_rad WHERE id_ctb_doc = $id LIMIT 1";
    $rs = $cmd->query($sql);
    $obj_id_pto_rad = $rs ? $rs->fetch() : null;

    if (!empty($obj_id_pto_rad)) {
        $id_pto_rad = $obj_id_pto_rad['id_pto_rad'] ?? 0;
    }

    $sql = "DELETE FROM pto_rad_detalle WHERE id_pto_rad = $id_pto_rad";
    $rs = $cmd->query($sql);

    $sql = "DELETE FROM pto_rad WHERE id_ctb_doc=" . $id;
    $rs = $cmd->query($sql);

    if ($rs) {
        $res['mensaje'] = 'ok';
    } else {
        $res['mensaje'] = $cmd->errorInfo()[2];
    }
    //------------------------------------------------------------

    $query = "DELETE FROM `ctb_doc` WHERE `id_ctb_doc` = ?";
    $query = $cmd->prepare($query);
    $query->bindParam(1, $id);
    $query->execute();
    if ($query->rowCount() > 0) {
        $consulta = "DELETE FROM `ctb_doc` WHERE `id_ctb_doc` = $id";
        Logs::guardaLog($consulta);
        $cmd->commit();
        $response['status'] = 'ok';
    } else {
        if ($cmd->inTransaction()) {
            $cmd->rollBack();
        }
        $response['msg'] = 'Error: ' . $query->errorInfo()[2];
    }

    $cmd = null;
} catch (Throwable $e) {
    if (isset($cmd) && $cmd instanceof PDO && $cmd->inTransaction()) {
        $cmd->rollBack();
    }
    $response['msg'] = ($e instanceof PDOException && $e->getCode() == 2002) ? 'Sin Conexión a Mysql (Error: 2002)' : $e->getMessage();
}

echo json_encode($response);
