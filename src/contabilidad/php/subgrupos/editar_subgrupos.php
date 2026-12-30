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

$oper = isset($_POST['oper']) ? $_POST['oper'] : exit('Acción no permitida');
$fecha_crea = new DateTime('now', new DateTimeZone('America/Bogota'));
$fecha_ope = date('Y-m-d H:i:s');
$id_usr_ope = $_SESSION['id_user'];
$res = [];

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    if (
        ($permisos->PermisosUsuario($opciones, 5509, 2) && $oper == 'add' && $_POST['id_subgrupo'] == -1) ||
        ($permisos->PermisosUsuario($opciones, 5509, 3) && $oper == 'add' && $_POST['id_subgrupo'] != -1) ||
        ($permisos->PermisosUsuario($opciones, 5509, 4) && $oper == 'del') || $id_rol == 1
    ) {

        if ($oper == 'add') {
            $id = $_POST['id_subgrupo'];
            $cod_subgrupo = $_POST['txt_cod_subgrupo'];
            $nom_subgrupo = $_POST['txt_nom_subgrupo'];
            $vida_util = $_POST['txt_vidautil'];
            $id_grupo = $_POST['sl_grp_subgrupo'] ? $_POST['sl_grp_subgrupo'] : 0;
            $consumo_controlado = isset($_POST['sl_consumo_controlado']) ? $_POST['sl_consumo_controlado'] : 0;
            $es_clinico = isset($_POST['rdo_escli_subgrupo']) ? $_POST['rdo_escli_subgrupo'] : 0;
            $lote_xdef = isset($_POST['sl_lotexdef']) ? $_POST['sl_lotexdef'] : 0;
            $estado = $_POST['sl_estado'];

            if ($id == -1) {
                $sql = "INSERT INTO far_subgrupos(cod_subgrupo,nom_subgrupo,vida_util,id_grupo,consumo_controlado,es_clinico,lote_xdef,estado,id_usr_crea,fec_crea) 
                        VALUES($cod_subgrupo,'$nom_subgrupo',$vida_util,$id_grupo,$consumo_controlado,$es_clinico,$lote_xdef,$estado,$id_usr_ope,'$fecha_ope')";
                $rs = $cmd->query($sql);

                if ($rs) {
                    $res['mensaje'] = 'ok';
                    Logs::guardaLog("INSERT INTO far_subgrupos(cod_subgrupo,nom_subgrupo,vida_util,id_grupo,consumo_controlado,es_clinico,lote_xdef,estado,id_usr_crea) VALUES($cod_subgrupo,'$nom_subgrupo',$vida_util,$id_grupo,$consumo_controlado,$es_clinico,$lote_xdef,$estado,$id_usr_ope)");
                    $sql_i = 'SELECT LAST_INSERT_ID() AS id';
                    $rs = $cmd->query($sql_i);
                    $obj = $rs ? $rs->fetch() : null;
                    $res['id'] = $obj['id'] ?? null;
                } else {
                    $res['mensaje'] = $cmd->errorInfo()[2];
                }
            } else {
                $sql = "UPDATE far_subgrupos 
                        SET cod_subgrupo=$cod_subgrupo,nom_subgrupo='$nom_subgrupo',vida_util=$vida_util,id_grupo=$id_grupo,consumo_controlado=$consumo_controlado,es_clinico=$es_clinico,lote_xdef=$lote_xdef,estado=$estado 
                        WHERE id_subgrupo=" . $id;
                $rs = $cmd->query($sql);

                if ($rs) {
                    $res['mensaje'] = 'ok';
                    Logs::guardaLog("UPDATE far_subgrupos SET cod_subgrupo=$cod_subgrupo,nom_subgrupo='$nom_subgrupo',vida_util=$vida_util,id_grupo=$id_grupo,consumo_controlado=$consumo_controlado,estado=$estado WHERE id_subgrupo=$id");
                    $res['id'] = $id;
                } else {
                    $res['mensaje'] = $cmd->errorInfo()[2];
                }
            }
        }

        if ($oper == 'del') {
            $id = $_POST['id'];
            $sql = "DELETE FROM far_subgrupos WHERE id_subgrupo=" . $id;
            $rs = $cmd->query($sql);
            if ($rs) {
                $consulta = "DELETE FROM far_subgrupos WHERE id_subgrupo = $id";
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
