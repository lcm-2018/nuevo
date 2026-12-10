<?php

namespace Src\Nomina\Empleados\Php\Clases;

use Config\Clases\Conexion;
use Config\Clases\Logs;
use Config\Clases\Sesion;

use PDO;
use PDOException;

/**
 * Clase para gestionar las licencias de los empleados.
 * 
 * Esta clase permite realizar operaciones CRUD sobre las licencias de los empleados,
 * incluyendo la obtención de registros, adición, edición y eliminación de licencias.
 */
class Licencias_MoP
{
    private $conexion;

    public function __construct($conexion = null)
    {
        $this->conexion = $conexion ?: Conexion::getConexion(); // Método estático que retorna el objeto PDO
    }

    /**
     * Obtiene los datos para la DataTable.
     *
     * @param int $start Índice de inicio para la paginación
     * @param int $length Número de registros a mostrar
     * @param string $array  filtros de búsqueda
     * @param int $col Índice de la columna para ordenar
     * @param string $dir Dirección de ordenamiento (ascendente o descendente) 
     * @return array|[] Retorna un array con los datos 
     */
    public function getRegistrosDT($start, $length, $array, $col, $dir)
    {
        $limit = "";
        if ($length != -1) {
            $limit = "LIMIT $start, $length";
        }

        $where = '';
        if (!empty($array)) {
            if (isset($array['value']) && $array['value'] != '') {
                $where .= " AND (`fec_inicio` LIKE '%{$array['value']}%' 
                            OR `fec_fin` LIKE '%{$array['value']}%'
                            OR `dias_inactivo` LIKE '%{$array['value']}%'
                            OR `dias_habiles` LIKE '%{$array['value']}%')";
            }

            if (isset($array['id']) && $array['id'] > 0) {
                $where .= " AND `id_empleado` = {$array['id']}";
            }
        }

        $sql = "SELECT
                    `id_licmp`,`fec_inicio`,`fec_fin`,`tipo`,`dias_inactivo`,`dias_habiles`
                FROM `nom_licenciasmp`
                WHERE (1 = 1 $where)
                ORDER BY $col $dir $limit";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return $datos ?: [];
    }
    /**
     * Obtiene el total de registros filtrados.
     * 
     * @param string $val_busca Valor de búsqueda
     * @return int Total de registros filtrados
     */
    public function getRegistrosFilter($array)
    {
        $where = '';
        if (!empty($array)) {
            if (isset($array['value']) && $array['value'] != '') {
                $where .= " AND (`fec_inicio` LIKE '%{$array['value']}%' 
                            OR `fec_fin` LIKE '%{$array['value']}%'
                            OR `dias_inactivo` LIKE '%{$array['value']}%'
                            OR `dias_habiles` LIKE '%{$array['value']}%')";
            }

            if (isset($array['id']) && $array['id'] > 0) {
                $where .= " AND `id_empleado` = {$array['id']}";
            }
        }

        $sql = "SELECT
                     COUNT(*) AS `total`
                FROM `nom_licenciasmp`
                WHERE (1 = 1 $where)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?: 0;
        $stmt->closeCursor();
        unset($stmt);
        return $data;
    }

    /**
     * Obtiene el total de registros.
     * @return int Total de registros
     */

    public function getRegistrosTotal($array)
    {
        $where = '';
        if (!empty($array)) {
            if (isset($array['id']) && $array['id'] > 0) {
                $where .= " AND `id_empleado` = {$array['id']}";
            }
        }

        $sql = "SELECT
                   COUNT(*) AS `total`
                FROM
                    `nom_licenciasmp`
                WHERE (1 = 1 $where)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?: 0;
        $stmt->closeCursor();
        unset($stmt);
        return $data;
    }

    /**
     * Obtiene un registro por ID.
     *
     * @param int $id ID del registro
     * @return array  datos del registro
     */

    public function getRegistro($id)
    {
        $sql = "SELECT
                    `id_licmp`,`fec_inicio`,`fec_fin`,`tipo`,`dias_inactivo`,`dias_habiles`,`ignora_cotizacion`
                FROM `nom_licenciasmp`
                WHERE `id_licmp` = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(1, $id, PDO::PARAM_INT);
        $stmt->execute();
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        if (empty($registro)) {
            $registro = [
                'id_licmp' => 0,
                'fec_inicio' => Sesion::_Hoy(),
                'fec_fin' => '',
                'tipo' => '',
                'dias_inactivo' => 0,
                'dias_habiles' => 0,
                'ignora_cotizacion' => 0,
            ];
        }
        return $registro;
    }

    public function getRegistroLiq($a)
    {
        $sql = "SELECT
                    `nll`.`id_liqlicmp` AS `id`, `nll`.`val_liq` AS `valor`, `nll`.`tipo`
                FROM
                    `nom_liq_licmp` AS `nll`
                    INNER JOIN `nom_licenciasmp` AS `nl` 
                        ON (`nll`.`id_licmp` = `nl`.`id_licmp`)
                WHERE (`nl`.`id_empleado` = ? AND `nll`.`id_nomina` = ? AND `nll`.`estado` = 1)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(1, $a['id_empleado'], PDO::PARAM_INT);
        $stmt->bindParam(2, $a['id_nomina'], PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($data) ? $data : ['id' => 0, 'valor' => 0, 'tipo' => 'S'];
    }

    public function editRegistroLiq($a)
    {
        try {
            $sql = "UPDATE `nom_liq_licmp` SET `val_liq` = ?, `tipo` = ? WHERE `id_liqlicmp` = ?";
            $stmt = $this->conexion->prepare($sql);

            $stmt->bindParam(1, $a['valor'], PDO::PARAM_STR);
            $stmt->bindParam(2, $a['tipo'], PDO::PARAM_STR);
            $stmt->bindParam(3, $a['id'], PDO::PARAM_STR);

            if ($stmt->execute() && $stmt->rowCount() > 0) {
                Logs::guardaLog("UPDATE `nom_liq_licmp` SET `val_liq` = {$a['valor']}, `tipo` = '{$a['tipo']}' WHERE `id_liqlicmp` = {$a['id']}");
                $consulta = "UPDATE `nom_liq_licmp` SET `fec_act` = ?, `id_user_act` = ? WHERE `id_liqlicmp` = ?";
                $stmt2 = $this->conexion->prepare($consulta);
                $hoy = Sesion::Hoy();
                $idUser = Sesion::IdUser();
                $stmt2->bindValue(1, $hoy, PDO::PARAM_STR);
                $stmt2->bindValue(2, $idUser, PDO::PARAM_INT);
                $stmt2->bindValue(3, $a['id'], PDO::PARAM_INT);
                $stmt2->execute();
                Logs::guardaLog("UPDATE `nom_liq_licmp` SET `fec_act` = '$hoy', `id_user_act` = $idUser WHERE `id_liqlicmp` = {$a['id']}");
                return 'si';
            } else {
                return 'no';
            }
        } catch (PDOException $e) {
            return 'Error SQL1: ' . $e->getMessage();
        }
    }

    public function getRegistroPorEmpleado($inicia, $fin)
    {
        $sql = "SELECT
                    `nom_licenciasmp`.`id_licmp`
                    , `nom_licenciasmp`.`id_empleado`
                    , `nom_licenciasmp`.`tipo`
                    , `nom_licenciasmp`.`fec_inicio`
                    , `nom_licenciasmp`.`fec_fin`
                    , `nom_licenciasmp`.`dias_inactivo`
                    , `nom_licenciasmp`.`dias_habiles`
                    , `nom_licenciasmp`.`ignora_cotizacion`
                    , IFNULL(`liquidado`.`dias_liqs`,0) AS `liq`
                    , IFNULL(`calendario`.`dias`,0) AS `dias`
                    , `contrato`.`fec_inicio` AS `fec_inicio_contrato`
                    , GREATEST(0, IFNULL(
                        ((YEAR(`nom_licenciasmp`.`fec_inicio`) - YEAR(`contrato`.`fec_inicio`)) * 360)
                        + ((MONTH(`nom_licenciasmp`.`fec_inicio`) - MONTH(`contrato`.`fec_inicio`)) * 30)
                        + (CASE 
                            WHEN MONTH(`nom_licenciasmp`.`fec_inicio`) = 2 AND DAY(`nom_licenciasmp`.`fec_inicio`) = DAY(LAST_DAY(`nom_licenciasmp`.`fec_inicio`)) THEN 30 
                            WHEN DAY(`nom_licenciasmp`.`fec_inicio`) = 31 THEN 30 
                            ELSE DAY(`nom_licenciasmp`.`fec_inicio`) 
                        END)
                        - (CASE 
                            WHEN MONTH(`contrato`.`fec_inicio`) = 2 AND DAY(`contrato`.`fec_inicio`) = DAY(LAST_DAY(`contrato`.`fec_inicio`)) THEN 30 
                            WHEN DAY(`contrato`.`fec_inicio`) = 31 THEN 30 
                            ELSE DAY(`contrato`.`fec_inicio`) 
                        END)
                    , 0)) AS `dias_cot`
                FROM `nom_licenciasmp`
                    LEFT JOIN 
                        (SELECT
                            `id_licmp`, SUM(`dias_liqs`) AS `dias_liqs`
                        FROM
                            `nom_liq_licmp`
                        WHERE (`estado` = 1)
                        GROUP BY `id_licmp`) AS `liquidado`
                        ON (`liquidado`.`id_licmp` = `nom_licenciasmp`.`id_licmp`)
                    LEFT JOIN
                        (SELECT
                            `id_novedad`, COUNT(`id_novedad`) AS `dias`
                        FROM
                            `nom_calendar_novedad`
                        WHERE (`id_tipo` = 3 AND `fecha` BETWEEN ? AND ?)
                        GROUP BY `id_novedad`, `id_empleado`) AS `calendario`
                        ON (`nom_licenciasmp`.`id_licmp` = `calendario`.`id_novedad`)
                    LEFT JOIN 
                        (SELECT
                            `id_empleado`
                            , MIN(`fec_inicio`) AS `fec_inicio`
                        FROM
                            `nom_contratos_empleados`
                        GROUP BY `id_empleado`) AS `contrato`
                        ON (`nom_licenciasmp`.`id_empleado` = `contrato`.`id_empleado`)
                WHERE  `calendario`.`dias` > 0";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindParam(1, $inicia, PDO::PARAM_STR);
        $stmt->bindParam(2, $fin, PDO::PARAM_STR);
        $stmt->execute();
        $registro = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt->closeCursor();
        unset($stmt);

        $index = [];
        foreach ($registro as $row) {
            $index[$row['id_empleado']][] = $row;
        }

        return $index;
    }

    /**
     * Obtiene el formulario para agregar o editar un registro.
     *
     * @param int $id ID del registro (0 para nuevo)
     * @return string HTML del formulario
     */
    public function getFormulario($id)
    {
        $registro = $this->getRegistro($id);
        $checkedIgnora = !empty($registro['ignora_cotizacion']) && (int)$registro['ignora_cotizacion'] === 1 ? 'checked' : '';
        $html =
            <<<HTML
                <div class="shadow text-center rounded">
                    <div class="rounded-top py-2" style="background-color: #16a085 !important;">
                        <h5 style="color: white;" class="mb-0">GESTIÓN DE LICENCIA MATERNA/PATERNA</h5>
                    </div>
                    <div class="p-3">
                        <form id="formLicenciasMoP">
                            <input type="hidden" id="id" name="id" value="{$id}">
                            <div class="row mb-2">
                                <div class="col-md-6">
                                    <label for="diasInactivo" class="small text-muted">Días inactivo</label>
                                    <input type="number" class="form-control form-control-sm text-end" id="diasInactivo" name="diasInactivo" value="{$registro['dias_inactivo']}" min="0" disabled readonly>
                                </div>
                                <div class="col-md-6">
                                    <label for="diasHabiles" class="small text-muted">Días hábiles</label>
                                    <input type="number" class="form-control form-control-sm bg-input text-end" id="diasHabiles" name="diasHabiles" value="{$registro['dias_habiles']}" min="0">
                                </div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-md-6">
                                    <label for="datFecInicia" class="small text-muted">Inicia</label>
                                    <input type="date" class="form-control form-control-sm bg-input" id="datFecInicia" name="datFecInicia" value="{$registro['fec_inicio']}" onchange="DiasInactivo()">
                                </div>
                                <div class="col-md-6">
                                    <label for="datFecFin" class="small text-muted">Termina</label>
                                    <input type="date" class="form-control form-control-sm bg-input" id="datFecFin" name="datFecFin" value="{$registro['fec_fin']}" onchange="DiasInactivo()">
                                </div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-12 d-flex justify-content-start">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="chkIgnoraCotizacion" name="chkIgnoraCotizacion" value="1" {$checkedIgnora}>
                                        <label class="form-check-label small text-muted" for="chkIgnoraCotizacion">Ignorar días cotizados (pagar al 100%)</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="text-center pb-3">
                        <button type="button" class="btn btn-primary btn-sm" id="btnGuardarLicenciaMoP">Guardar</button>
                        <a type="button" class="btn btn-secondary  btn-sm" data-bs-dismiss="modal">Cancelar</a>
                    </div>
                </div>
            HTML;
        return $html;
    }

    /**
     * Elimina un registro.
     *
     * @param int $id ID del registro a eliminar
     * @return string Mensaje de éxito o error
     */

    public function delRegistro($id)
    {
        try {
            $sql = "DELETE FROM `nom_licenciasmp` WHERE `id_licmp` = ?";
            $consulta = "DELETE FROM `nom_licenciasmp` WHERE `id_licmp` = $id";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindParam(1, $id, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
                Logs::guardaLog($consulta);
                (new Novedades())->delRegistro(3, $id);
                return 'si';
            } else {
                return 'No se eliminó el registro.';
            }
        } catch (PDOException $e) {
            return 'Error SQL: ' . $e->getMessage();
        }
    }

    /**
     * Agrega un nuevo registro.
     *
     * @param array $array Datos del registro a agregar
     * @return string Mensaje de éxito o error
     */
    public function addRegistro($array)
    {
        $empleado = new Empleados();
        $empleado = $empleado->getEmpleados($array['id_empleado']);
        $tipo = $empleado['genero'] == 'F' ? '1' : '0';
        $ignoraCotizacion = !empty($array['chkIgnoraCotizacion']) ? 1 : 0;

        try {
            $this->conexion->beginTransaction();
            $sql = "INSERT INTO `nom_licenciasmp`
                        (`id_empleado`,`fec_inicio`,`fec_fin`,`tipo`,`dias_inactivo`,`dias_habiles`,`ignora_cotizacion`,`fec_reg`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(1, $array['id_empleado'], PDO::PARAM_INT);
            $stmt->bindValue(2, $array['datFecInicia'], PDO::PARAM_STR);
            $stmt->bindValue(3, $array['datFecFin'], PDO::PARAM_STR);
            $stmt->bindValue(4, $tipo, PDO::PARAM_INT);
            $stmt->bindValue(5, $array['diasInactivo'], PDO::PARAM_INT);
            $stmt->bindValue(6, $array['diasHabiles'], PDO::PARAM_INT);
            $stmt->bindValue(7, $ignoraCotizacion, PDO::PARAM_INT);
            $stmt->bindValue(8, Sesion::Hoy(), PDO::PARAM_STR);

            $stmt->execute();
            $id = $this->conexion->lastInsertId();
            if ($id > 0) {
                $hoy = Sesion::Hoy();
                Logs::guardaLog("INSERT INTO `nom_licenciasmp` (`id_empleado`,`fec_inicio`,`fec_fin`,`tipo`,`dias_inactivo`,`dias_habiles`,`ignora_cotizacion`,`fec_reg`) VALUES ({$array['id_empleado']}, '{$array['datFecInicia']}', '{$array['datFecFin']}', $tipo, {$array['diasInactivo']}, {$array['diasHabiles']}, $ignoraCotizacion, '$hoy')");
                $array['novedad'] = $id;
                $array['tipo'] = 3;
                $Novedad = new Novedades($this->conexion);
                $resultado = $Novedad->addRegistro($array);
                if ($resultado === 'si') {
                    $this->conexion->commit();
                    return 'si';
                } else {
                    $this->conexion->rollBack();
                    return $resultado;
                }
            } else {
                $this->conexion->rollBack();
                return 'No se insertó el registro';
            }
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            return 'Error SQL: ' . $e->getMessage();
        }
    }

    public function addRegistroLiq($array)
    {
        try {
            $sql = "INSERT INTO `nom_liq_licmp`
                        (`id_licmp`,`id_eps`,`dias_liqs`,`val_liq`,`val_dialc`,`id_user_reg`,`fec_reg`,`id_nomina`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(1, $array['id_licmp'], PDO::PARAM_INT);
            $stmt->bindValue(2, $array['id_eps'], PDO::PARAM_INT);
            $stmt->bindValue(3, $array['dias_liqs'], PDO::PARAM_INT);
            $stmt->bindValue(4, $array['val_liq'], PDO::PARAM_STR);
            $stmt->bindValue(5, $array['val_dialc'], PDO::PARAM_STR);
            $stmt->bindValue(6, Sesion::IdUser(), PDO::PARAM_INT);
            $stmt->bindValue(7, Sesion::Hoy(), PDO::PARAM_STR);
            $stmt->bindValue(8, $array['id_nomina'], PDO::PARAM_INT);

            $stmt->execute();
            $id = $this->conexion->lastInsertId();

            if ($id > 0) {
                $idUser = Sesion::IdUser();
                $hoy = Sesion::Hoy();
                Logs::guardaLog("INSERT INTO `nom_liq_licmp` (`id_licmp`,`id_eps`,`dias_liqs`,`val_liq`,`val_dialc`,`id_user_reg`,`fec_reg`,`id_nomina`) VALUES ({$array['id_licmp']}, {$array['id_eps']}, {$array['dias_liqs']}, {$array['val_liq']}, {$array['val_dialc']}, $idUser, '$hoy', {$array['id_nomina']})");
                return 'si';
            } else {
                // Capturar error real del driver (e.g. modo STRICT_TRANS_TABLES o FK constraint)
                $errorInfo = $stmt->errorInfo();
                $detalle = !empty($errorInfo[2]) ? $errorInfo[2] : 'lastInsertId=0 (revise sql_mode y FK en producción)';
                return "No se insertó el registro: $detalle";
            }
        } catch (PDOException $e) {
            return 'Error SQL: ' . $e->getMessage();
        }
    }
    /**
     * Actualiza los datos de un registro.
     *
     * @param array $array Datos del registro a actualizar
     * @return string Mensaje de éxito o error
     */
    public function editRegistro($array)
    {
        $ignoraCotizacion = !empty($array['chkIgnoraCotizacion']) ? 1 : 0;
        try {
            $this->conexion->beginTransaction();
            $sql = "UPDATE `nom_licenciasmp`
                        SET `fec_inicio` = ?, `fec_fin` = ?, `dias_inactivo` = ?, `dias_habiles` = ?, `ignora_cotizacion` = ?
                    WHERE `id_licmp` = ?";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(1, $array['datFecInicia'], PDO::PARAM_STR);
            $stmt->bindValue(2, $array['datFecFin'], PDO::PARAM_STR);
            $stmt->bindValue(3, $array['diasInactivo'], PDO::PARAM_INT);
            $stmt->bindValue(4, $array['diasHabiles'], PDO::PARAM_INT);
            $stmt->bindValue(5, $ignoraCotizacion, PDO::PARAM_INT);
            $stmt->bindValue(6, $array['id'], PDO::PARAM_INT);

            if ($stmt->execute() && $stmt->rowCount() > 0) {
                Logs::guardaLog("UPDATE `nom_licenciasmp` SET `fec_inicio` = '{$array['datFecInicia']}', `fec_fin` = '{$array['datFecFin']}', `dias_inactivo` = {$array['diasInactivo']}, `dias_habiles` = {$array['diasHabiles']}, `ignora_cotizacion` = $ignoraCotizacion WHERE `id_licmp` = {$array['id']}");
                $consulta = "UPDATE `nom_licenciasmp` SET `fec_act` = ? WHERE `id_licmp` = ?";
                $stmt2 = $this->conexion->prepare($consulta);
                $hoy = Sesion::Hoy();
                $stmt2->bindValue(1, $hoy, PDO::PARAM_STR);
                $stmt2->bindValue(2, $array['id'], PDO::PARAM_INT);
                $stmt2->execute();
                Logs::guardaLog("UPDATE `nom_licenciasmp` SET `fec_act` = '$hoy' WHERE `id_licmp` = {$array['id']}");
                $Novedad = new Novedades($this->conexion);
                $Novedad->delRegistro(3, $array['id']);
                $array['novedad'] = $array['id'];
                $array['tipo'] = 3;
                $resultado = $Novedad->addRegistro($array);
                if ($resultado === 'si') {
                    $this->conexion->commit();
                    return 'si';
                } else {
                    $this->conexion->rollBack();
                    return $resultado;
                }
            } else {
                $this->conexion->rollBack();
                return 'No se actualizó el registro.';
            }
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            return 'Error SQL: ' . $e->getMessage();
        }
    }

    public function annulRegistro($array)
    {
        return 'Falta programar la anulación de registro de seguridad social.';
    }
}
