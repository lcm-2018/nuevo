<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';
$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

use Config\Clases\Logs;
use Src\Common\Php\Clases\Permisos;

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);
//Permisos: 1-Consultar,2-Crear,3-Editar,4-Eliminar,5-Anular,6-Imprimir
include '../common/funciones_generales.php';

$oper = isset($_POST['oper']) ? $_POST['oper'] : exit('Acción no permitida');
$fecha_crea = new DateTime('now', new DateTimeZone('America/Bogota'));
$fecha_ope = date('Y-m-d H:i:s');
$id_usr_ope = $_SESSION['id_user'];
$res = [];

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    if (
        ($permisos->PermisosUsuario($opciones, 5507, 2) && $oper == 'add' && $_POST['id_cuentapre'] == -1) ||
        ($permisos->PermisosUsuario($opciones, 5507, 3) && $oper == 'add' && $_POST['id_cuentapre'] != -1) ||
        ($permisos->PermisosUsuario($opciones, 5507, 4) && $oper == 'del') || $id_rol == 1
    ) {

        if ($oper == 'add') {
            $id = $_POST['id_cuentapre'];
            $id_regimen = $_POST['sl_regimen'];
            $id_cobertura = $_POST['sl_cobertura'];
            $id_modalidad = $_POST['sl_modalidad'];
            $id_cta_pre = $_POST['id_txt_cta_pre'] ? $_POST['id_txt_cta_pre'] : 'NULL';
            $id_cta_pre_ant = $_POST['id_txt_cta_pre_ant'] ? $_POST['id_txt_cta_pre_ant'] : 'NULL';
            $fec_vig = $_POST['txt_fec_vig'] ? "'" . $_POST['txt_fec_vig'] . "'" : 'NULL';
            $estado = $_POST['sl_estado'];

            if ($id == -1) {
                $sql = "INSERT INTO tb_homologacion_pre(id_regimen,id_cobertura,id_modalidad,
                                id_cta_presupuesto,id_cta_presupuesto_ant,
                                fecha_vigencia,estado,id_usr_crea,fec_creacion) 
                        VALUES($id_regimen,$id_cobertura,$id_modalidad,
                                $id_cta_pre,$id_cta_pre_ant,
                                $fec_vig,$estado,$id_usr_ope,'$fecha_ope')";
                $rs = $cmd->query($sql);

                if ($rs) {
                    $res['mensaje'] = 'ok';
                    Logs::guardaLog("INSERT INTO tb_homologacion_pre(id_regimen,id_cobertura,id_modalidad,id_cta_presupuesto,id_cta_presupuesto_ant,estado,id_usr_crea) VALUES($id_regimen,$id_cobertura,$id_modalidad,$id_cta_pre,$id_cta_pre_ant,$estado,$id_usr_ope)");
                    $sql_i = 'SELECT LAST_INSERT_ID() AS id';
                    $rs = $cmd->query($sql_i);
                    $obj = $rs ? $rs->fetch() : null;
                    $res['id'] = $obj['id'] ?? null;
                } else {
                    $res['mensaje'] = $cmd->errorInfo()[2];
                }
            } else {
                $sql = "UPDATE tb_homologacion_pre 
                        SET id_regimen=$id_regimen,id_cobertura=$id_cobertura,id_modalidad=$id_modalidad,
                            id_cta_presupuesto=$id_cta_pre,
                            id_cta_presupuesto_ant=$id_cta_pre_ant,
                            fecha_vigencia=$fec_vig,estado=$estado
                        WHERE id_homo=" . $id;
                $rs = $cmd->query($sql);

                if ($rs) {
                    $res['mensaje'] = 'ok';
                    Logs::guardaLog("UPDATE tb_homologacion_pre SET id_regimen=$id_regimen,id_cobertura=$id_cobertura,id_modalidad=$id_modalidad,id_cta_presupuesto=$id_cta_pre,id_cta_presupuesto_ant=$id_cta_pre_ant,estado=$estado WHERE id_homo=$id");
                    $res['id'] = $id;
                } else {
                    $res['mensaje'] = $cmd->errorInfo()[2];
                }
            }
        }

        if ($oper == 'del') {
            $id = $_POST['id'];
            $sql = "DELETE FROM tb_homologacion_pre WHERE id_homo=" . $id;
            $rs = $cmd->query($sql);
            if ($rs) {
                $consulta = $sql;
                Logs::guardaLog($consulta);
                $res['mensaje'] = 'ok';
            } else {
                $res['mensaje'] = $cmd->errorInfo()[2];
            }
        }
    } else {
        $res['mensaje'] = 'El Usuario del Sistema no tiene Permisos para esta Acción';
    }

    $cmd = null;
} catch (PDOException $e) {
    $res['mensaje'] = $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage();
}
echo json_encode($res);
