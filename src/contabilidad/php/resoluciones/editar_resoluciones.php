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
// Permisos: 1-Consultar,2-Crear,3-Editar,4-Eliminar,5-Anular,6-Imprimir

$oper = isset($_POST['oper']) ? $_POST['oper'] : exit('Acción no permitida');
$res = [];

/**
 * Verifica que el id_resol corresponda a la resolución más reciente para su tipo (empresa 1).
 */
function esResolucionMasReciente(PDO $cmd, int $id): array
{
    $sql = "SELECT r.id_resol, act.id_activa
            FROM nom_resoluciones AS r
            LEFT JOIN (
                SELECT MAX(id_resol) AS id_activa
                FROM nom_resoluciones
                WHERE id_empresa = 1
                GROUP BY tipo
            ) AS act ON act.id_activa = r.id_resol
            WHERE r.id_resol = ? AND r.id_empresa = 1
            LIMIT 1";
    $stmt = $cmd->prepare($sql);
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['existe' => false, 'activa' => false];
    }
    return ['existe' => true, 'activa' => !empty($row['id_activa'])];
}

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $id_resol_post = isset($_POST['id_resol']) ? intval($_POST['id_resol']) : -1;

    if (
        ($permisos->PermisosUsuario($opciones, 5513, 2) && $oper == 'add' && $id_resol_post == -1) ||
        ($permisos->PermisosUsuario($opciones, 5513, 3) && $oper == 'add' && $id_resol_post != -1) ||
        ($permisos->PermisosUsuario($opciones, 5513, 4) && $oper == 'del') || $id_rol == 1
    ) {
        if ($oper == 'add') {
            $id = $id_resol_post;
            $id_empresa = 1;
            $no_resol = trim((string)($_POST['txt_no_resol'] ?? ''));
            $prefijo = trim((string)($_POST['txt_prefijo'] ?? ''));
            $consecutivo = trim((string)($_POST['txt_consecutivo'] ?? ''));
            $fin_concecutivo = trim((string)($_POST['txt_fin_consecutivo'] ?? ''));
            $fec_inicia_raw = trim((string)($_POST['txt_fec_inicia'] ?? ''));
            $fec_termina_raw = trim((string)($_POST['txt_fec_termina'] ?? ''));
            $tipo = trim((string)($_POST['sl_tipo'] ?? ''));
            $entorno = trim((string)($_POST['sl_entorno'] ?? ''));

            if (
                $no_resol === '' || $prefijo === '' || $consecutivo === '' ||
                $fin_concecutivo === '' || $fec_inicia_raw === '' || $fec_termina_raw === '' ||
                $tipo === '' || $entorno === ''
            ) {
                $res['mensaje'] = 'Todos los campos son obligatorios';
            } elseif (mb_strlen($no_resol) > 15 || mb_strlen($prefijo) > 4 || mb_strlen($consecutivo) > 15 || mb_strlen($fin_concecutivo) > 15) {
                $res['mensaje'] = 'Uno o más campos superan la longitud máxima permitida';
            } elseif (!ctype_digit($consecutivo) || !ctype_digit($fin_concecutivo)) {
                $res['mensaje'] = 'Consecutivo y Fin Consecutivo deben ser numéricos';
            } elseif ((float)$fin_concecutivo < (float)$consecutivo) {
                $res['mensaje'] = 'El Fin Consecutivo no puede ser menor al Consecutivo';
            } elseif (!in_array((int)$tipo, [1, 2], true)) {
                $res['mensaje'] = 'Tipo de resolución no válido';
            } elseif (!in_array($entorno, ['test', 'prod'], true)) {
                $res['mensaje'] = 'Entorno no válido';
            } else {
                $ts_inicia = strtotime($fec_inicia_raw);
                $ts_termina = strtotime($fec_termina_raw);

                if ($ts_inicia === false || $ts_termina === false) {
                    $res['mensaje'] = 'Formato de fecha no válido';
                } elseif ($ts_termina < $ts_inicia) {
                    $res['mensaje'] = 'La fecha de terminación no puede ser menor a la fecha de inicio';
                } else {
                    $fec_inicia = date('Y-m-d H:i:s', $ts_inicia);
                    $fec_termina = date('Y-m-d H:i:s', $ts_termina);
                    $tipo_int = (int)$tipo;

                    if ($id == -1) {
                        $sql = "INSERT INTO nom_resoluciones (id_empresa, no_resol, prefijo, consecutivo, fin_concecutivo, fec_inicia, fec_termina, tipo, entorno)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        $stmt = $cmd->prepare($sql);
                        $ok = $stmt->execute([
                            $id_empresa,
                            $no_resol,
                            $prefijo,
                            $consecutivo,
                            $fin_concecutivo,
                            $fec_inicia,
                            $fec_termina,
                            $tipo_int,
                            $entorno
                        ]);

                        if ($ok) {
                            $newId = $cmd->lastInsertId();
                            $res['mensaje'] = 'ok';
                            $res['id'] = $newId;
                            Logs::guardaLog("INSERT INTO nom_resoluciones (id_empresa, no_resol, prefijo, consecutivo, fin_concecutivo, fec_inicia, fec_termina, tipo, entorno) VALUES ($id_empresa, '$no_resol', '$prefijo', '$consecutivo', '$fin_concecutivo', '$fec_inicia', '$fec_termina', $tipo_int, '$entorno')");
                        } else {
                            $res['mensaje'] = $stmt->errorInfo()[2] ?? 'Error al registrar la resolución';
                        }
                    } else {
                        $estado_reg = esResolucionMasReciente($cmd, $id);
                        if (!$estado_reg['existe']) {
                            $res['mensaje'] = 'La resolución seleccionada no existe';
                        } elseif (!$estado_reg['activa']) {
                            $res['mensaje'] = 'Solo se puede editar la resolución más reciente por tipo';
                        } else {
                            $sql = "UPDATE nom_resoluciones
                                    SET id_empresa = ?, no_resol = ?, prefijo = ?, consecutivo = ?,
                                        fin_concecutivo = ?, fec_inicia = ?, fec_termina = ?, tipo = ?, entorno = ?
                                    WHERE id_resol = ? AND id_empresa = 1";
                            $stmt = $cmd->prepare($sql);
                            $ok = $stmt->execute([
                                $id_empresa,
                                $no_resol,
                                $prefijo,
                                $consecutivo,
                                $fin_concecutivo,
                                $fec_inicia,
                                $fec_termina,
                                $tipo_int,
                                $entorno,
                                $id
                            ]);

                            if ($ok) {
                                $res['mensaje'] = 'ok';
                                $res['id'] = $id;
                                Logs::guardaLog("UPDATE nom_resoluciones SET id_empresa = $id_empresa, no_resol = '$no_resol', prefijo = '$prefijo', consecutivo = '$consecutivo', fin_concecutivo = '$fin_concecutivo', fec_inicia = '$fec_inicia', fec_termina = '$fec_termina', tipo = $tipo_int, entorno = '$entorno' WHERE id_resol = $id");
                            } else {
                                $res['mensaje'] = $stmt->errorInfo()[2] ?? 'Error al actualizar la resolución';
                            }
                        }
                    }
                }
            }
        }

        if ($oper == 'del') {
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $estado_reg = esResolucionMasReciente($cmd, $id);
            if (!$estado_reg['existe']) {
                $res['mensaje'] = 'La resolución seleccionada no existe';
            } elseif (!$estado_reg['activa']) {
                $res['mensaje'] = 'Solo se puede eliminar la resolución más reciente por tipo';
            } else {
                $sql = "DELETE FROM nom_resoluciones WHERE id_resol = ? AND id_empresa = 1";
                $stmt = $cmd->prepare($sql);
                $ok = $stmt->execute([$id]);
                if ($ok) {
                    Logs::guardaLog("DELETE FROM nom_resoluciones WHERE id_resol = $id");
                    $res['mensaje'] = 'ok';
                } else {
                    $res['mensaje'] = $stmt->errorInfo()[2] ?? 'Error al eliminar la resolución';
                }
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
