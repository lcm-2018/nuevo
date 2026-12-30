<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';

use Config\Clases\Logs;
use Src\Common\Php\Clases\Permisos;

$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);
//Permisos: 1-Consultar,2-Crear,3-Editar,4-Eliminar,5-Anular,6-Imprimir
include '../common/funciones_generales.php';

$oper = isset($_POST['oper']) ? $_POST['oper'] : exit('Acción no permitida');
$fecha_crea = date('Y-m-d H:i:s');
$id_usr_crea = $_SESSION['id_user'];
$res = [];

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    if (
        ($permisos->PermisosUsuario($opciones, 5708, 2) && $oper == 'add' && $_POST['id_detalle'] == -1) ||
        ($permisos->PermisosUsuario($opciones, 5708, 3) && $oper == 'add' && $_POST['id_detalle'] != -1) ||
        ($permisos->PermisosUsuario($opciones, 5708, 4) && $oper == 'del') || $id_rol == 1
    ) {

        $id_traslado = $_POST['id_traslado'];
        $id_area = isset($_POST['id_area']) ? $_POST['id_area'] : -1;

        if ($id_traslado > 0) {

            $sql = "SELECT estado,fec_traslado,observaciones,id_area_origen FROM acf_traslado WHERE id_traslado=" . $id_traslado;
            $rs = $cmd->query($sql);
            $obj_traslado = $rs ? $rs->fetch() : null;
            if (($obj_traslado['estado'] ?? -1) == 1) {
                if ($oper == 'add') {
                    if ($obj_traslado['id_area_origen'] == $id_area) {
                        $id = $_POST['id_detalle'];
                        $id_activo_fijo = $_POST['id_txt_actfij'];
                        $estado_general = $_POST['txt_est_general'];
                        $observacion = $_POST['txt_observacion'];

                        if ($id == -1) {
                            $sql = "SELECT COUNT(*) AS count FROM acf_traslado_detalle WHERE id_traslado=$id_traslado AND id_activo_fijo=" . $id_activo_fijo;
                            $rs = $cmd->query($sql);
                            $obj = $rs ? $rs->fetch() : null;
                            $det_ing = $obj['count'] ?? 0;

                            $sql = "SELECT acf_traslado.id_traslado 
                                    FROM acf_traslado_detalle 
                                    INNER JOIN acf_traslado ON (acf_traslado.id_traslado=acf_traslado_detalle.id_traslado)
                                    WHERE acf_traslado.estado=1 AND acf_traslado.id_traslado<>$id_traslado AND acf_traslado_detalle.id_activo_fijo=$id_activo_fijo LIMIT 1";
                            $rs = $cmd->query($sql);
                            $obj = $rs ? $rs->fetch() : null;
                            $otro_tra = $obj['id_traslado'] ?? 0;

                            if ($det_ing == 0 && $otro_tra == 0) {
                                $sql = "INSERT INTO acf_traslado_detalle(id_traslado,id_activo_fijo,estado_general,observacion)
                                        VALUES($id_traslado,$id_activo_fijo,$estado_general,'$observacion')";
                                $rs = $cmd->query($sql);

                                if ($rs) {
                                    $res['mensaje'] = 'ok';
                                    $sql_i = 'SELECT LAST_INSERT_ID() AS id';
                                    $rs = $cmd->query($sql_i);
                                    $obj = $rs ? $rs->fetch() : null;
                                    $res['id'] = $obj['id'] ?? null;

                                    $sql = "INSERT INTO acf_traslado_detalle(id_traslado,id_activo_fijo,estado_general,observacion,id_detalle_pri)
                                            SELECT $id_traslado,acf_hojavida_comp_acf.id_actfij_comp,acf_hojavida.estado_general,'$observacion'," . $res['id'] . "
                                            FROM acf_hojavida_comp_acf
                                            INNER JOIN acf_hojavida ON (acf_hojavida.id_activo_fijo=acf_hojavida_comp_acf.id_actfij_comp)
                                            WHERE acf_hojavida_comp_acf.id_activo_fijo=$id_activo_fijo";
                                    $rs1 = $cmd->query($sql);
                                } else {
                                    $res['mensaje'] = $cmd->errorInfo()[2];
                                }
                            } else {
                                if ($det_ing != 0) {
                                    $res['mensaje'] = 'El Activo Fijo ya existe en los detalles del traslado';
                                }
                                if ($otro_tra != 0) {
                                    $res['mensaje'] = 'El Activo Fijo existe en los detalles de un traslado Pendiente : ' . $otro_tra;
                                }
                            }
                        } else {
                            $sql = "UPDATE acf_traslado_detalle SET observacion='$observacion' WHERE id_traslado_detalle=" . $id;
                            $rs = $cmd->query($sql);
                            if ($rs) {
                                $res['mensaje'] = 'ok';
                                $res['id'] = $id;

                                $sql = "UPDATE acf_traslado_detalle SET observacion='$observacion' WHERE id_detalle_pri=" . $id;
                                $rs1 = $cmd->query($sql);
                            } else {
                                $res['mensaje'] = $cmd->errorInfo()[2];
                            }
                        }
                    } else {
                        $res['mensaje'] = 'Primero debe guardar el Traslado para adicionar detalles';
                    }
                }

                if ($oper == 'del') {
                    $id = $_POST['id'];
                    $sql = "DELETE FROM acf_traslado_detalle WHERE id_traslado_detalle=" . $id;
                    $rs = $cmd->query($sql);
                    if ($rs) {
                        $res['mensaje'] = 'ok';

                        $sql = "DELETE FROM acf_traslado_detalle WHERE id_detalle_pri=" . $id;
                        $rs1 = $cmd->query($sql);
                    } else {
                        $res['mensaje'] = $cmd->errorInfo()[2];
                    }
                }

                $proceso = "Se Modificó detalles de Traslado de Activos Fijos Id: " . $id_traslado . ", Fecha: " . $obj_traslado['fec_traslado'] . ", Observaciones: " . $obj_traslado['observaciones'];
                Logs::guardaLog($proceso);
            } else {
                $res['mensaje'] = 'Solo puede Modificar traslados en estado Pendiente';
            }
        } else {
            $res['mensaje'] = 'Primero debe guardar el traslado';
        }
    } else {
        $res['mensaje'] = 'El Usuario del Sistema no tiene Permisos para esta Acción';
    }

    $cmd = null;
} catch (PDOException $e) {
    $res['mensaje'] = $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage();
}
echo json_encode($res);
