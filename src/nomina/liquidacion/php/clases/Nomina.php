<?php

namespace Src\Nomina\Liquidacion\Php\Clases;

use Config\Clases\Conexion;
use Config\Clases\Logs;
use Config\Clases\Sesion;

use PDO;
use PDOException;
use Src\Common\Php\Clases\Combos;
use DateTime;
use Exception;
use Src\Common\Php\Clases\NominaFlujo;
use Src\Common\Php\Clases\Valores;
use Src\Usuarios\Login\Php\Clases\Usuario;

/**
 * Clase para gestionar nominas de los empleados.
 *
 * Esta clase permite realizar operaciones CRUD sobre nominas de los empleados,
 * incluyendo la obtención de registros, adición, edición y eliminación de nominas.
 */
class Nomina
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
            if (isset($array['filter_nodoc']) && $array['filter_nodoc'] != '') {
                $where .= " AND `taux`.`no_documento` LIKE '%{$array['filter_nodoc']}%'";
            }
            if (isset($array['filter_nombre']) && $array['filter_nombre'] != '') {
                $where .= " AND `taux`.`nombre` LIKE '%{$array['filter_nombre']}%'";
            }
        }
        $mes = $array['filter_mes'];
        $tipo = $array['filter_tipo'];
        $fec_inicio = Sesion::Vigencia() . '-' . $mes . '-01';
        $fec_fin = date('Y-m-t', strtotime($fec_inicio));

        $sql = "SELECT 
                    `taux`.`id_empleado`
                    , `taux`.`no_documento`
                    , `taux`.`nombre`
                    , IFNULL(`tt`.`inc`,0) AS `inc`
                    , IFNULL(`tt`.`lic`,0) AS `lic`
                    , IFNULL(`tt`.`vac`,0) AS `vac`
                    , DATEDIFF('$fec_fin', '$fec_inicio') + 1 AS `dias_mes`
                    , IF(`obs`.`corte` > 0,  DATEDIFF('$fec_fin', `obs`.`corte`), 0) AS `observacion`
                FROM
                    (SELECT 
                        `ctt`.`id_empleado`,
                        `e`.`no_documento`,
                        CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`
                    FROM
                        (SELECT
                            `id_empleado`,
                            `fec_inicio`,
                            IFNULL(`fec_fin`, '2999-12-31') AS `fec_fin`
                        FROM
                            `nom_contratos_empleados`
                        WHERE `id_contrato_emp` IN (
                            SELECT MAX(`id_contrato_emp`) 
                            FROM `nom_contratos_empleados` 
                            GROUP BY `id_empleado`)
                        ) AS `ctt`
                        INNER JOIN `nom_empleado` `e` ON (`ctt`.`id_empleado` = `e`.`id_empleado`)
                    WHERE  '$fec_fin' >= `ctt`.`fec_inicio` AND '$fec_inicio' <= `ctt`.`fec_fin`
                    ORDER BY `e`.`no_documento`, `nombre`) AS `taux`
                    LEFT JOIN
                        (SELECT 
                            `id_empleado`
                            , SUM(CASE WHEN `id_tipo` = 1 THEN 1 ELSE 0 END) AS `inc`
                            , SUM(CASE WHEN `id_tipo` = 2 THEN 1 ELSE 0 END) AS `vac`
                            , SUM(CASE WHEN `id_tipo` = 3 THEN 1 ELSE 0 END) AS `lic`
                        FROM 
                            `nom_calendar_novedad`
                        WHERE 
                            `fecha` BETWEEN '$fec_inicio' AND '$fec_fin' AND `id_tipo` IN (1, 2, 3)
                        GROUP BY `id_empleado`) AS `tt`
                        ON (`taux`.`id_empleado` = `tt`.`id_empleado`) 
                    LEFT JOIN
                        (SELECT
                            `id_empleado`,IFNULL(`corte`,0) AS `corte`
                        FROM `nom_vacaciones`
                        WHERE `id_vac` IN
                            (SELECT
                                MAX(`nom_vacaciones`.`id_vac`) AS `id`
                            FROM
                                `nom_liq_vac`
                                INNER JOIN `nom_vacaciones` 
                                ON (`nom_liq_vac`.`id_vac` = `nom_vacaciones`.`id_vac`)
                                INNER JOIN `nom_nominas` 
                                ON (`nom_liq_vac`.`id_nomina` = `nom_nominas`.`id_nomina`)
                            WHERE (`nom_nominas`.`estado` = 5)
                            GROUP BY `nom_vacaciones`.`id_empleado`)) AS `obs`
                        ON (`taux`.`id_empleado` = `obs`.`id_empleado`)
                WHERE (1 = 1 $where)
                ORDER BY $col $dir $limit";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        if ($mes == '0') {
            $datos = [];
        }
        return !empty($datos) ? $datos : [];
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
            if (isset($array['filter_nodoc']) && $array['filter_nodoc'] != '') {
                $where .= " AND `taux`.`no_documento` LIKE '%{$array['filter_nodoc']}%'";
            }
            if (isset($array['filter_nombre']) && $array['filter_nombre'] != '') {
                $where .= " AND `taux`.`nombre` LIKE '%{$array['filter_nombre']}%'";
            }
        }
        $mes = $array['filter_mes'];
        $tipo = $array['filter_tipo'];
        $fec_inicio = Sesion::Vigencia() . '-' . $mes . '-01';
        $fec_fin = date('Y-m-t', strtotime($fec_inicio));

        $sql = "SELECT 
                    COUNT(*) AS `total`
                FROM
                    (SELECT 
                        `ctt`.`id_empleado`,
                        `e`.`no_documento`,
                        CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`
                    FROM
                        (SELECT
                            `id_empleado`,
                            `fec_inicio`,
                            IFNULL(`fec_fin`, '2999-12-31') AS `fec_fin`
                        FROM
                            `nom_contratos_empleados`
                        WHERE `id_contrato_emp` IN (
                            SELECT MAX(`id_contrato_emp`) 
                            FROM `nom_contratos_empleados` 
                            GROUP BY `id_empleado`)
                        ) AS `ctt`
                        INNER JOIN `nom_empleado` `e` ON (`ctt`.`id_empleado` = `e`.`id_empleado`)
                    WHERE  '$fec_fin' >= `ctt`.`fec_inicio` AND '$fec_inicio' <= `ctt`.`fec_fin`
                    ORDER BY `e`.`no_documento`, `nombre`) AS `taux`
                    LEFT JOIN
                        (SELECT 
                            `id_empleado`
                            , SUM(CASE WHEN `id_tipo` = 1 THEN 1 ELSE 0 END) AS `inc`
                            , SUM(CASE WHEN `id_tipo` = 2 THEN 1 ELSE 0 END) AS `vac`
                            , SUM(CASE WHEN `id_tipo` = 3 THEN 1 ELSE 0 END) AS `lic`
                        FROM 
                            `nom_calendar_novedad`
                        WHERE 
                            `fecha` BETWEEN '$fec_inicio' AND '$fec_fin' AND `id_tipo` IN (1, 2, 3)
                        GROUP BY `id_empleado`) AS `tt`
                        ON (`taux`.`id_empleado` = `tt`.`id_empleado`) 
                    LEFT JOIN
                        (SELECT
                            `id_empleado`,IFNULL(`corte`,0) AS `corte`
                        FROM `nom_vacaciones`
                        WHERE `id_vac` IN
                            (SELECT
                                MAX(`nom_vacaciones`.`id_vac`) AS `id`
                            FROM
                                `nom_liq_vac`
                                INNER JOIN `nom_vacaciones` 
                                ON (`nom_liq_vac`.`id_vac` = `nom_vacaciones`.`id_vac`)
                                INNER JOIN `nom_nominas` 
                                ON (`nom_liq_vac`.`id_nomina` = `nom_nominas`.`id_nomina`)
                            WHERE (`nom_nominas`.`estado` = 5)
                            GROUP BY `nom_vacaciones`.`id_empleado`)) AS `obs`
                        ON (`taux`.`id_empleado` = `obs`.`id_empleado`)
                WHERE (1 = 1 $where)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        if ($mes == '0') {
            return 0;
        }
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($registro) ? ($registro['total'] ?? 0) : 0;
    }

    /**
     * Obtiene el total de registros.
     * @return int Total de registros
     */

    public function getRegistrosTotal($array)
    {
        $mes = $array['filter_mes'];
        $tipo = $array['filter_tipo'];
        $fec_inicio = Sesion::Vigencia() . '-' . $mes . '-01';
        $fec_fin = date('Y-m-t', strtotime($fec_inicio));

        $sql = "SELECT 
                    COUNT(*) AS `total`
                FROM
                    (SELECT 
                        `ctt`.`id_empleado`,
                        `e`.`no_documento`,
                        CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`
                    FROM
                        (SELECT
                            `id_empleado`,
                            `fec_inicio`,
                            IFNULL(`fec_fin`, '2999-12-31') AS `fec_fin`
                        FROM
                            `nom_contratos_empleados`
                        WHERE `id_contrato_emp` IN (
                            SELECT MAX(`id_contrato_emp`) 
                            FROM `nom_contratos_empleados` 
                            GROUP BY `id_empleado`)
                        ) AS `ctt`
                        INNER JOIN `nom_empleado` `e` ON (`ctt`.`id_empleado` = `e`.`id_empleado`)
                    WHERE  '$fec_fin' >= `ctt`.`fec_inicio` AND '$fec_inicio' <= `ctt`.`fec_fin`
                    ORDER BY `e`.`no_documento`, `nombre`) AS `taux`
                    LEFT JOIN
                        (SELECT 
                            `id_empleado`
                            , SUM(CASE WHEN `id_tipo` = 1 THEN 1 ELSE 0 END) AS `inc`
                            , SUM(CASE WHEN `id_tipo` = 2 THEN 1 ELSE 0 END) AS `vac`
                            , SUM(CASE WHEN `id_tipo` = 3 THEN 1 ELSE 0 END) AS `lic`
                        FROM 
                            `nom_calendar_novedad`
                        WHERE 
                            `fecha` BETWEEN '$fec_inicio' AND '$fec_fin' AND `id_tipo` IN (1, 2, 3)
                        GROUP BY `id_empleado`) AS `tt`
                        ON (`taux`.`id_empleado` = `tt`.`id_empleado`) 
                    LEFT JOIN
                        (SELECT
                            `id_empleado`,IFNULL(`corte`,0) AS `corte`
                        FROM `nom_vacaciones`
                        WHERE `id_vac` IN
                            (SELECT
                                MAX(`nom_vacaciones`.`id_vac`) AS `id`
                            FROM
                                `nom_liq_vac`
                                INNER JOIN `nom_vacaciones` 
                                ON (`nom_liq_vac`.`id_vac` = `nom_vacaciones`.`id_vac`)
                                INNER JOIN `nom_nominas` 
                                ON (`nom_liq_vac`.`id_nomina` = `nom_nominas`.`id_nomina`)
                            WHERE (`nom_nominas`.`estado` = 5)
                            GROUP BY `nom_vacaciones`.`id_empleado`)) AS `obs`
                        ON (`taux`.`id_empleado` = `obs`.`id_empleado`)
                WHERE (1 = 1)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        if ($mes == '0') {
            return 0;
        }
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($registro) ? ($registro['total'] ?? 0) : 0;
    }

    public function getFormulario($id)
    {
        $data = $this->getRegistro($id);
        $html =
            <<<HTML
                <div>
                    <div class="shadow text-center rounded">
                        <div class="rounded-top py-2" style="background-color: #16a085 !important;">
                            <h5 style="color: white;" class="mb-0"><b>MODIFICACIÓN DE NOMINA No. {$id}</b></h5>
                        </div>
                        <div class="p-3">
                            <input type="hidden" id="id_nomina" name="id_nomina" value="{$id}">
                            <div class="row">
                                <div class="col-5">
                                    <label for="tipo" class="form-label small">Tipo</label>
                                    <input type="text" class="form-control form-control-sm bg-secondary-subtle" id="tipo" name="tipo" value="{$data['tipo_nomina']}" readonly>
                                </div>
                                <div class="col-2">
                                    <label for="mes" class="form-label small">Mes</label>
                                    <input type="text" class="form-control form-control-sm bg-secondary-subtle" id="mes" name="mes" value="{$data['mes']}" readonly>
                                </div>
                                <div class="col-2">
                                    <label for="vigencia" class="form-label small">Vigencia</label>
                                    <input type="text" class="form-control form-control-sm bg-secondary-subtle" id="vigencia" name="vigencia" value="{$data['vigencia']}" readonly>
                                </div>
                                <div class="col-3">
                                    <label for="fecha" class="form-label small">Fecha Doc.</label>
                                    <input type="date" class="form-control form-control-sm bg-input" id="fecha" name="fecha" value="{$data['fecha']}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <label for="descripcion" class="form-label small">Descripción</label>
                                    <textarea type="text" class="form-control form-control-sm bg-input" id="descripcion" name="descripcion" rows="3">{$data['descripcion']}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="text-end pb-3 px-3">
                            <button type="button" class="btn btn-success btn-sm" id="btnGuardaNomina">Guardar</button>
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        </div>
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
            $sql = "DELETE FROM `nom_nominas` WHERE `id_nomina` = ?";
            $consulta = "DELETE FROM `nom_nominas` WHERE `id_nomina` = $id";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindParam(1, $id, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
                Logs::guardaLog($consulta);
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
    public static function addRegistro($mes, $tipo, $incremento = NULL)
    {
        $res['status'] = 'error';
        $data = self::getTipoNomina($tipo);
        $estado = 1;
        try {
            $sql = "INSERT INTO `nom_nominas`
                        (`descripcion`,`mes`,`vigencia`,`tipo`,`estado`,`planilla`,`id_incremento`,`fec_reg`,`id_user_reg`, `fecha`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = Conexion::getConexion()->prepare($sql);
            $stmt->bindValue(1, 'LIQUIDACIÓN ' . $data['descripcion'], PDO::PARAM_STR);
            $stmt->bindValue(2, $mes, PDO::PARAM_STR);
            $stmt->bindValue(3, Sesion::Vigencia(), PDO::PARAM_STR);
            $stmt->bindValue(4, $data['codigo'], PDO::PARAM_STR);
            $stmt->bindValue(5, $estado, PDO::PARAM_INT);
            $stmt->bindValue(6, $estado, PDO::PARAM_INT);
            $stmt->bindValue(7, $incremento, PDO::PARAM_INT);
            $stmt->bindValue(8, Sesion::Hoy(), PDO::PARAM_STR);
            $stmt->bindValue(9, Sesion::IdUser(), PDO::PARAM_INT);
            $stmt->bindValue(10, Sesion::Vigencia() . '-' . $mes . '-01', PDO::PARAM_STR);
            $stmt->execute();
            $id = Conexion::getConexion()->lastInsertId();
            if ($id > 0) {
                $hoy = Sesion::Hoy();
                $idUser = Sesion::IdUser();
                $vigencia = Sesion::Vigencia();
                $incLog = $incremento === null ? 'NULL' : $incremento;
                Logs::guardaLog("INSERT INTO `nom_nominas` (`descripcion`,`mes`,`vigencia`,`tipo`,`estado`,`planilla`,`id_incremento`,`fec_reg`,`id_user_reg`, `fecha`) VALUES ('LIQUIDACIÓN {$data['descripcion']}', '$mes', '$vigencia', '{$data['codigo']}', $estado, $estado, $incLog, '$hoy', $idUser, '$vigencia-$mes-01')");
                $res['status'] = 'si';
                $res['id'] = $id;
                $mes = mb_strtoupper(Valores::nombreMes($mes));
                $empresa = (new Usuario())->getEmpresa();
                $descripcion = 'NOMINA N° ' . $id . ', ' . $mes . ' VIGENCIA ' . Sesion::Vigencia() . ', ADMINISTRATIVO-ASISTENCIAL, EMPLEADOS ADSCRITOS A ' . $empresa['nombre'];
                (new self())->editRegistro(['id_nomina' => $id, 'descripcion' => $descripcion]);
            } else {
                $errorInfo = $stmt->errorInfo();
                $detalle = !empty($errorInfo[2]) ? $errorInfo[2] : 'lastInsertId=0 (revise sql_mode, UNIQUE o FK en nom_nominas)';
                $res['msg'] = 'No se insertó el registro (nom_nominas): ' . $detalle;
            }
            $stmt->closeCursor();
            unset($stmt);
        } catch (PDOException $e) {
            $res['msg'] = 'Error SQL: ' . $e->getMessage();
        }
        return $res;
    }
    /**
     * Actualiza los datos de un registro.
     *
     * @param array $array Datos del registro a actualizar
     * @return string Mensaje de éxito o error
     */
    public function editRegistro($array)
    {
        try {
            $hasFecha = !empty($array['fecha']);
            $sql = "UPDATE `nom_nominas` SET `descripcion` = ?" . ($hasFecha ? ", `fecha` = ?" : "") . " WHERE `id_nomina` = ?";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(1, $array['descripcion'], PDO::PARAM_STR);
            if ($hasFecha) {
                $stmt->bindValue(2, $array['fecha'], PDO::PARAM_STR);
                $stmt->bindValue(3, $array['id_nomina'], PDO::PARAM_INT);
            } else {
                $stmt->bindValue(2, $array['id_nomina'], PDO::PARAM_INT);
            }

            if ($stmt->execute() && $stmt->rowCount() > 0) {
                $fechaLog = $hasFecha ? ", `fecha` = '{$array['fecha']}'" : "";
                Logs::guardaLog("UPDATE `nom_nominas` SET `descripcion` = '{$array['descripcion']}'{$fechaLog} WHERE `id_nomina` = {$array['id_nomina']}");
                return 'si';
            } else {
                return 'No se actualizó el registro.';
            }
        } catch (PDOException $e) {
            return 'Error SQL: ' . $e->getMessage();
        }
    }

    public static function getRegistro($id)
    {
        $sql = "SELECT
                    `nn`.`id_nomina`
                    , `nn`.`descripcion`
                    , `nn`.`mes`
                    , `nn`.`vigencia`
                    , `nn`.`estado`
                    , `nn`.`planilla`
                    , `nn`.`id_incremento`
                    , `nn`.`id_user_reg`
                    , `nn`.`fecha`
                    , CONCAT_WS(' ', `sus`.`nombre1`, `sus`.`nombre2`, `sus`.`apellido1`, `sus`.`apellido2`) AS `elabora`
                    , `sus`.`descripcion` AS `cargo`
                    , `nn`.`tipo`
                    , `ntl`.`descripcion` AS `tipo_nomina`
                FROM
                    `nom_nominas` AS `nn`
                    LEFT JOIN `seg_usuarios_sistema` AS `sus` 
                        ON (`nn`.`id_user_reg` = `sus`.`id_usuario`)
                    LEFT JOIN `nom_tipo_liquidacion` AS `ntl` 
                        ON (`nn`.`tipo` = `ntl`.`codigo`)
                WHERE (`nn`.`id_nomina` = ?)";
        $stmt = Conexion::getConexion()->prepare($sql);
        $stmt->bindParam(1, $id, PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($data) ? $data : [];
    }

    public static function getTipoNomina($id)
    {
        $sql = "SELECT `codigo`,`descripcion` FROM `nom_tipo_liquidacion` WHERE `id_tipo` = ?";
        $stmt = Conexion::getConexion()->prepare($sql);
        $stmt->bindParam(1, $id, PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($data) ? $data : ['codigo' => '', 'descripcion' => ''];
    }

    public static function getIDNomina($mes, $tipo, $incremento = null)
    {
        try {
            $sql = "SELECT `nn`.`id_nomina`, `nn`.`estado`
                    FROM `nom_nominas` `nn`
                    INNER JOIN `nom_tipo_liquidacion` `ntl` 
                        ON (`nn`.`tipo` = `ntl`.`codigo`)
                    WHERE `ntl`.`id_tipo` = ? 
                        AND `nn`.`mes` = ?
                        AND `nn`.`vigencia` = ? ";
            if (!empty($incremento) && intval($tipo) === 5) {
                $sql .= " AND `nn`.`id_incremento` = ? ";
            }
            $sql .= " AND `nn`.`estado` > 0
                    ORDER BY `nn`.`id_nomina` DESC
                    LIMIT 1";
            $stmt = Conexion::getConexion()->prepare($sql);
            $stmt->bindParam(1, $tipo, PDO::PARAM_INT);
            $stmt->bindParam(2, $mes, PDO::PARAM_STR);
            $stmt->bindValue(3, Sesion::Vigencia(), PDO::PARAM_STR);
            if (!empty($incremento) && intval($tipo) === 5) {
                $stmt->bindValue(4, $incremento, PDO::PARAM_INT);
            }
            $stmt->execute();
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            unset($stmt);
            return !empty($data) ? $data : ['id_nomina' => 0, 'estado' => 0];
        } catch (PDOException $e) {
            return 'Error SQL: ' . $e->getMessage();
        }
    }

    public static function getRetroactivoNomina($incremento)
    {
        $sql = "SELECT `id_retroactivo`, `fec_inicio`, `fec_final`, `meses`, `id_incremento`
                FROM `nom_retroactivos`
                WHERE `id_incremento` = ?
                    AND `estado` = 1
                ORDER BY `id_retroactivo` DESC
                LIMIT 1";
        $stmt = Conexion::getConexion()->prepare($sql);
        $stmt->bindValue(1, $incremento, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($row) ? $row : [];
    }
    public static function getParamLiq()
    {
        $sql = "SELECT
                    `id_concepto`, `valor` 
                FROM `nom_valxvigencia` WHERE (`id_vigencia` = ?) 
                ORDER BY `id_concepto` ASC";
        $stmt = Conexion::getConexion()->prepare($sql);
        $stmt->bindValue(1, Sesion::IdVigencia(), PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return $result;
    }

    /**
     * Igual que getParamLiq pero recibe el id_vigencia directamente.
     * Útil para certificaciones de períodos distintos al de la sesión activa.
     * @param int $id_vigencia
     * @return array  [ ['id_concepto'=>X, 'valor'=>Y], ... ]
     */
    public static function getParamLiqPorVigencia(int $id_vigencia): array
    {
        $sql = "SELECT `id_concepto`, `valor`
                FROM `nom_valxvigencia`
                WHERE `id_vigencia` = ?
                ORDER BY `id_concepto` ASC";
        $stmt = Conexion::getConexion()->prepare($sql);
        $stmt->bindValue(1, $id_vigencia, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();
        unset($stmt);
        return $result;
    }

    /**
     * Obtiene el id_vigencia a partir del año (vigencia).
     * @param string|int $anio  Ej: 2024
     * @return int id_vigencia o 0 si no existe
     */
    public static function getIdVigenciaPorAnio($anio): int
    {
        $sql = "SELECT `id_vigencia` FROM `tb_vigencias`
                WHERE `anio` = ? LIMIT 1";
        $stmt = Conexion::getConexion()->prepare($sql);
        $stmt->bindValue(1, intval($anio), PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return $row && isset($row['id_vigencia']) ? intval($row['id_vigencia']) : 0;
    }

    /**
     * Reabre una nómina a estado 1 (PENDIENTE) para el administrador del sistema (rol = 1)
     * sin restringir por documentos previos en Presupuesto, Contabilidad o Tesorería.
     */
    private function reabrirNominaAdmin(int $id_nomina): string
    {
        if ($id_nomina <= 0) {
            return 'ID de nómina no válido.';
        }

        $inTxPropia = !$this->conexion->inTransaction();
        if ($inTxPropia) {
            $this->conexion->beginTransaction();
        }

        try {
            $stmt = $this->conexion->prepare("SELECT `estado`, `planilla` FROM `nom_nominas` WHERE `id_nomina` = ? LIMIT 1");
            $stmt->execute([$id_nomina]);
            $nomina = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if (empty($nomina)) {
                if ($inTxPropia && $this->conexion->inTransaction()) {
                    $this->conexion->rollBack();
                }
                return 'No se encontró la nómina especificada.';
            }

            $estadoActual = (int)$nomina['estado'];
            $planillaActual = (int)$nomina['planilla'];
            if ($estadoActual === 0) {
                if ($inTxPropia && $this->conexion->inTransaction()) {
                    $this->conexion->rollBack();
                }
                return 'No se puede abrir una nómina anulada.';
            }
            if ($estadoActual === 1 && $planillaActual === 1) {
                if ($inTxPropia && $this->conexion->inTransaction()) {
                    $this->conexion->rollBack();
                }
                return 'La nómina ya se encuentra abierta.';
            }

            $stmtDelRel = $this->conexion->prepare("DELETE FROM `nom_nomina_pto_ctb_tes` WHERE `id_nomina` = ?");
            $stmtDelRel->execute([$id_nomina]);
            if ($stmtDelRel->rowCount() > 0) {
                Logs::guardaLog("DELETE FROM `nom_nomina_pto_ctb_tes` WHERE `id_nomina` = {$id_nomina}");
            }
            $stmtDelRel->closeCursor();

            $stmtDelCdp = $this->conexion->prepare("DELETE FROM `nom_cdp_empleados` WHERE `id_nomina` = ?");
            $stmtDelCdp->execute([$id_nomina]);
            if ($stmtDelCdp->rowCount() > 0) {
                Logs::guardaLog("DELETE FROM `nom_cdp_empleados` WHERE `id_nomina` = {$id_nomina}");
            }
            $stmtDelCdp->closeCursor();

            $hoy = Sesion::Hoy();
            $idUser = intval(Sesion::IdUser());
            $stmtUpd = $this->conexion->prepare(
                "UPDATE `nom_nominas`
                 SET `estado` = 1, `planilla` = 1, `fec_act` = ?, `id_user_act` = ?
                 WHERE `id_nomina` = ?"
            );
            $stmtUpd->execute([$hoy, $idUser, $id_nomina]);
            $stmtUpd->closeCursor();
            Logs::guardaLog("UPDATE `nom_nominas` SET `estado` = 1, `planilla` = 1, `fec_act` = '{$hoy}', `id_user_act` = {$idUser} WHERE `id_nomina` = {$id_nomina}");

            if ($inTxPropia) {
                $this->conexion->commit();
            }
            return 'si';
        } catch (\Throwable $e) {
            if ($inTxPropia && $this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            return 'Error SQL: ' . $e->getMessage();
        }
    }

    public function cambiaEstado($id_nomina, $estado)
    {
        $ptoActivo = isset($_SESSION['pto']) && $_SESSION['pto'] == 1;
        if (intval($estado) === 1) {
            if (intval(Sesion::Rol()) === 1) {
                return $this->reabrirNominaAdmin(intval($id_nomina));
            }
            return NominaFlujo::reabrirNomina($this->conexion, intval($id_nomina), intval(Sesion::IdUser()), Sesion::Hoy(), $ptoActivo);
        }
        if ($estado == 2 && !$ptoActivo) {
            $estado = 3;
            $regNom = self::getRegistro($id_nomina);
            $tipo = $regNom['tipo'] ?? '';
            $stmtDelPto = $this->conexion->prepare("DELETE FROM `nom_nomina_pto_ctb_tes` WHERE `id_nomina` = ?");
            $stmtDelPto->execute([$id_nomina]);
            $sqlInsertPto = "INSERT INTO `nom_nomina_pto_ctb_tes` (`id_nomina`, `tipo`) VALUES (?, ?), (?, 'PL')";
            $stmtPto = $this->conexion->prepare($sqlInsertPto);
            $stmtPto->bindParam(1, $id_nomina, PDO::PARAM_INT);
            $stmtPto->bindParam(2, $tipo, PDO::PARAM_STR);
            $stmtPto->bindParam(3, $id_nomina, PDO::PARAM_INT);
            $stmtPto->execute();
        }
        try {
            $sql = "UPDATE `nom_nominas` SET `estado` = ?, `planilla` = ? WHERE `id_nomina` = ?";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindParam(1, $estado, PDO::PARAM_INT);
            $stmt->bindParam(2, $estado, PDO::PARAM_INT);
            $stmt->bindParam(3, $id_nomina, PDO::PARAM_INT);

            if ($stmt->execute() && $stmt->rowCount() > 0) {
                Logs::guardaLog("UPDATE `nom_nominas` SET `estado` = $estado, `planilla` = $estado WHERE `id_nomina` = $id_nomina");
                $consulta = "UPDATE `nom_nominas` SET `fec_act` = ?, `id_user_act` = ? WHERE `id_nomina` = ?";
                $stmt2 = $this->conexion->prepare($consulta);
                $hoy = Sesion::Hoy();
                $idUser = Sesion::IdUser();
                $stmt2->bindValue(1, $hoy, PDO::PARAM_STR);
                $stmt2->bindValue(2, $idUser, PDO::PARAM_INT);
                $stmt2->bindValue(3, $id_nomina, PDO::PARAM_INT);
                $stmt2->execute();
                Logs::guardaLog("UPDATE `nom_nominas` SET `fec_act` = '$hoy', `id_user_act` = $idUser WHERE `id_nomina` = $id_nomina");

                // Si se anula la nómina (estado=0), anular también todos los registros internos de liquidación
                if (intval($estado) === 0) {
                    $nominaData = $this->getRegistro($id_nomina);
                    if (($nominaData['tipo'] ?? '') === 'PS') {
                        $stmtContratos = $this->conexion->prepare(
                            "SELECT DISTINCT `nls`.`id_contrato`, `nce`.`id_empleado`
                             FROM `nom_liq_salario` `nls`
                             INNER JOIN `nom_contratos_empleados` `nce`
                                 ON `nce`.`id_contrato_emp` = `nls`.`id_contrato`
                             WHERE `nls`.`id_nomina` = :id_nomina AND `nls`.`estado` = 1"
                        );
                        $stmtContratos->bindValue(':id_nomina', $id_nomina, \PDO::PARAM_INT);
                        $stmtContratos->execute();
                        $contratosLiquidados = $stmtContratos->fetchAll(\PDO::FETCH_ASSOC);
                        $stmtContratos->closeCursor();

                        if (!empty($contratosLiquidados)) {
                            $Contratos = new \Src\Nomina\Empleados\Php\Clases\Contratos();
                            foreach ($contratosLiquidados as $row) {
                                $id_contrato = $row['id_contrato'];
                                $id_empleado = $row['id_empleado'];

                                // Verificar si el empleado ya tiene otro contrato activo distinto al liquidado
                                $stmtActivo = $this->conexion->prepare(
                                    "SELECT COUNT(*) FROM `nom_contratos_empleados`
                                     WHERE `id_empleado` = :id_empleado
                                       AND `estado` = 1
                                       AND `id_contrato_emp` <> :id_contrato"
                                );
                                $stmtActivo->bindValue(':id_empleado', $id_empleado, \PDO::PARAM_INT);
                                $stmtActivo->bindValue(':id_contrato', $id_contrato, \PDO::PARAM_INT);
                                $stmtActivo->execute();
                                $tieneContratoNuevo = (int) $stmtActivo->fetchColumn() > 0;
                                $stmtActivo->closeCursor();

                                // Solo restaurar si no existe un contrato activo más reciente
                                if (!$tieneContratoNuevo) {
                                    $Contratos->editEstadoContrato($id_contrato, 1);
                                }
                            }
                        }
                    } else if (($nominaData['tipo'] ?? '') === 'BS') {
                        $stmtBS = $this->conexion->prepare("UPDATE `nom_liq_bsp` SET `id_nomina` = NULL, `tipo` = 'M' WHERE `id_nomina` = :id_nomina");
                        $stmtBS->bindValue(':id_nomina', $id_nomina, \PDO::PARAM_INT);
                        $stmtBS->execute();
                        $stmtBS->closeCursor();
                    }

                    $Anulacion = new Anulacion($this->conexion);
                    $resAnula = $Anulacion->anulaRegistros(0, $id_nomina, 2);
                    if ($resAnula != 'si') {
                        return 'Se anuló la nómina pero hubo un error al anular los registros: ' . $resAnula;
                    }
                }

                return 'si';
            } else {
                return 'No se actualizó el estado de la nómina.';
            }
        } catch (PDOException $e) {
            return 'Error SQL: ' . $e->getMessage();
        }
    }
}