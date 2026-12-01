<?php

namespace Src\Nomina\Empleados\Php\Clases;

use Config\Clases\Conexion;
use Config\Clases\Logs;
use Config\Clases\Sesion;
use Src\Nomina\Configuracion\Php\Clases\Cargos;

use PDO;
use PDOException;
use Exception;

class ContratosCargos
{
    private $conexion;

    public function __construct($conexion = null)
    {
        $this->conexion = $conexion ?: Conexion::getConexion();
    }

    /**
     * Resuelve la columna de ordenamiento segura para DataTables.
     */
    private function getOrderColumn($col)
    {
        $map = [
            1 => '`ncc`.`id_cargo_ctt`',
            2 => '`ncc`.`id_contrato`',
            3 => '`nce`.`descripcion_carg`',
            4 => '`ncc`.`fec_inicio`',
            5 => '`ncc`.`fec_fin`',
            6 => '`ncc`.`observacion`',
            7 => '`ncc`.`estado`',
        ];
        return $map[(int) $col] ?? '`ncc`.`fec_inicio`';
    }

    /**
     * Obtiene los datos del historial de cargos para la DataTable.
     */
    public function getRegistrosDT($start, $length, $buscar, $col, $dir, $id_empleado, $id_contrato = 0)
    {
        $limit = "";
        if ((int) $length !== -1) {
            $limit = "LIMIT " . intval($start) . ", " . intval($length);
        }

        $params = [':id_empleado' => (int) $id_empleado];
        $where = " AND `ncc`.`id_empleado` = :id_empleado";

        if ((int) $id_contrato > 0) {
            $where .= " AND `ncc`.`id_contrato` = :id_contrato";
            $params[':id_contrato'] = (int) $id_contrato;
        }

        $buscar = trim((string) $buscar);
        if ($buscar !== '') {
            $where .= " AND (`nce`.`descripcion_carg` LIKE :buscar
                            OR `ncc`.`fec_inicio` LIKE :buscar
                            OR IFNULL(`ncc`.`fec_fin`, '') LIKE :buscar
                            OR IFNULL(`ncc`.`observacion`, '') LIKE :buscar
                            OR CAST(`ncc`.`id_contrato` AS CHAR) LIKE :buscar)";
            $params[':buscar'] = '%' . $buscar . '%';
        }

        $orderCol = $this->getOrderColumn($col);
        $orderDir = strtoupper((string) $dir) === 'ASC' ? 'ASC' : 'DESC';

        $sql = "SELECT
                    `ncc`.`id_cargo_ctt`,
                    `ncc`.`id_contrato`,
                    `ncc`.`id_empleado`,
                    `ncc`.`id_cargo`,
                    `ncc`.`fec_inicio`,
                    `ncc`.`fec_fin`,
                    `ncc`.`observacion`,
                    `ncc`.`estado`,
                    `nce`.`descripcion_carg`,
                    `nce`.`grado`,
                    `nce`.`tipo_cargo`,
                    `ctt`.`fec_inicio` AS `ctt_inicio`,
                    `ctt`.`fec_fin` AS `ctt_fin`,
                    `ctt`.`estado` AS `ctt_estado`
                FROM `nom_contratos_cargos` AS `ncc`
                INNER JOIN `nom_cargo_empleado` AS `nce`
                    ON (`ncc`.`id_cargo` = `nce`.`id_cargo`)
                INNER JOIN `nom_contratos_empleados` AS `ctt`
                    ON (`ncc`.`id_contrato` = `ctt`.`id_contrato_emp`)
                WHERE 1 = 1 {$where}
                ORDER BY {$orderCol} {$orderDir}, `ncc`.`id_cargo_ctt` DESC
                {$limit}";

        $stmt = $this->conexion->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return $datos ?: [];
    }

    /**
     * Obtiene el total de registros filtrados.
     */
    public function getRegistrosFilter($buscar, $id_empleado, $id_contrato = 0)
    {
        $params = [':id_empleado' => (int) $id_empleado];
        $where = " AND `ncc`.`id_empleado` = :id_empleado";

        if ((int) $id_contrato > 0) {
            $where .= " AND `ncc`.`id_contrato` = :id_contrato";
            $params[':id_contrato'] = (int) $id_contrato;
        }

        $buscar = trim((string) $buscar);
        if ($buscar !== '') {
            $where .= " AND (`nce`.`descripcion_carg` LIKE :buscar
                            OR `ncc`.`fec_inicio` LIKE :buscar
                            OR IFNULL(`ncc`.`fec_fin`, '') LIKE :buscar
                            OR IFNULL(`ncc`.`observacion`, '') LIKE :buscar
                            OR CAST(`ncc`.`id_contrato` AS CHAR) LIKE :buscar)";
            $params[':buscar'] = '%' . $buscar . '%';
        }

        $sql = "SELECT COUNT(*) AS `total`
                FROM `nom_contratos_cargos` AS `ncc`
                INNER JOIN `nom_cargo_empleado` AS `nce`
                    ON (`ncc`.`id_cargo` = `nce`.`id_cargo`)
                WHERE 1 = 1 {$where}";

        $stmt = $this->conexion->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $total = (int) ($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
        $stmt->closeCursor();
        unset($stmt);
        return $total;
    }

    /**
     * Obtiene el total de registros sin filtro de búsqueda.
     */
    public function getRegistrosTotal($id_empleado, $id_contrato = 0)
    {
        $params = [':id_empleado' => (int) $id_empleado];
        $where = " AND `id_empleado` = :id_empleado";

        if ((int) $id_contrato > 0) {
            $where .= " AND `id_contrato` = :id_contrato";
            $params[':id_contrato'] = (int) $id_contrato;
        }

        $sql = "SELECT COUNT(*) AS `total`
                FROM `nom_contratos_cargos`
                WHERE 1 = 1 {$where}";

        $stmt = $this->conexion->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $total = (int) ($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
        $stmt->closeCursor();
        unset($stmt);
        return $total;
    }

    /**
     * Obtiene un registro puntual del historial de cargos.
     */
    public function getRegistro($id)
    {
        $sql = "SELECT
                    `id_cargo_ctt`,
                    `id_contrato`,
                    `id_empleado`,
                    `id_cargo`,
                    `fec_inicio`,
                    `fec_fin`,
                    `observacion`,
                    `estado`
                FROM `nom_contratos_cargos`
                WHERE `id_cargo_ctt` = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(1, (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        if (empty($registro)) {
            return [
                'id_cargo_ctt' => 0,
                'id_contrato' => 0,
                'id_empleado' => 0,
                'id_cargo' => 0,
                'fec_inicio' => date('Y-m-d'),
                'fec_fin' => '',
                'observacion' => '',
                'estado' => 1,
            ];
        }
        return $registro;
    }

    /**
     * Construye opciones HTML para seleccionar el contrato del empleado.
     */
    private function getContratosCombo($id_empleado, $id_contrato_sel = 0)
    {
        $sql = "SELECT `id_contrato_emp`, `fec_inicio`, `fec_fin`, `estado`
                FROM `nom_contratos_empleados`
                WHERE `id_empleado` = ?
                ORDER BY `estado` DESC, `id_contrato_emp` DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(1, (int) $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $contratos = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();
        unset($stmt);

        if (empty($contratos)) {
            return '<option value="0">-- Sin contratos registrados --</option>';
        }

        if ((int) $id_contrato_sel <= 0) {
            foreach ($contratos as $c) {
                if ((int) $c['estado'] === 1) {
                    $id_contrato_sel = (int) $c['id_contrato_emp'];
                    break;
                }
            }
            if ((int) $id_contrato_sel <= 0) {
                $id_contrato_sel = (int) $contratos[0]['id_contrato_emp'];
            }
        }

        $options = '';
        foreach ($contratos as $c) {
            $idCtt = (int) $c['id_contrato_emp'];
            $selected = ($idCtt === (int) $id_contrato_sel) ? 'selected' : '';
            $estadoTxt = ((int) $c['estado'] === 1) ? 'Activo' : 'Inactivo';
            $finTxt = !empty($c['fec_fin']) ? $c['fec_fin'] : 'Indefinido';
            $label = "Contrato #{$idCtt} ({$c['fec_inicio']} a {$finTxt}) - {$estadoTxt}";
            $options .= "<option value=\"{$idCtt}\" {$selected}>{$label}</option>";
        }
        return $options;
    }

    /**
     * Genera el formulario modal para registrar o editar un cargo en el historial del contrato.
     */
    public function getFormulario($id, $id_empleado = 0, $id_contrato = 0)
    {
        $registro = $this->getRegistro($id);
        if ((int) $id > 0) {
            $id_empleado = (int) $registro['id_empleado'];
            $id_contrato = (int) $registro['id_contrato'];
        } else if ((int) $id_contrato <= 0 && (int) $id_empleado > 0) {
            $id_contrato = (int) (new Empleados())->getContratoActivo($id_empleado);
        }

        $op_contratos = $this->getContratosCombo($id_empleado, $id_contrato);
        $op_cargos = Cargos::_getCargos($registro['id_cargo'] ?? 0);
        $observacion = htmlspecialchars((string) ($registro['observacion'] ?? ''), ENT_QUOTES, 'UTF-8');
        $fecFin = htmlspecialchars((string) ($registro['fec_fin'] ?? ''), ENT_QUOTES, 'UTF-8');
        $disabledCtt = ((int) $id > 0) ? 'disabled' : '';
        $titulo = ((int) $id > 0) ? 'EDITAR CARGO EN CONTRATO' : 'CAMBIO / REGISTRO DE CARGO';

        return <<<HTML
            <div class="shadow text-center rounded">
                <div class="rounded-top py-2" style="background-color: #16a085 !important;">
                    <h5 style="color: white;" class="mb-0">{$titulo}</h5>
                </div>
                <div class="p-3 text-start">
                    <form id="formContratoCargo">
                        <input type="hidden" id="id" name="id" value="{$id}">
                        <input type="hidden" id="id_contrato_cargo_hid" name="id_contrato" value="{$id_contrato}">
                        <div class="row mb-2">
                            <div class="col-md-12">
                                <label for="slcContratoCargo" class="small text-muted">Contrato</label>
                                <select class="form-select form-select-sm bg-input" id="slcContratoCargo" name="slcContratoCargo" {$disabledCtt} onchange="document.getElementById('id_contrato_cargo_hid').value = this.value;">
                                    {$op_contratos}
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-12">
                                <label for="slcCargoHistorial" class="small text-muted">Cargo</label>
                                <select class="form-select form-select-sm bg-input" id="slcCargoHistorial" name="slcCargoHistorial">
                                    {$op_cargos}
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-6">
                                <label for="datFecIniciaCargo" class="small text-muted">Fecha Inicio Cargo</label>
                                <input type="date" class="form-control form-control-sm bg-input" id="datFecIniciaCargo" name="datFecIniciaCargo" value="{$registro['fec_inicio']}">
                            </div>
                            <div class="col-md-6">
                                <label for="datFecFinCargo" class="small text-muted">Fecha Fin Cargo (opcional)</label>
                                <input type="date" class="form-control form-control-sm bg-input" id="datFecFinCargo" name="datFecFinCargo" value="{$fecFin}">
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-12">
                                <label for="txtObservacionCargo" class="small text-muted">Observación / Acto Administrativo</label>
                                <input type="text" class="form-control form-control-sm bg-input" id="txtObservacionCargo" name="txtObservacionCargo" maxlength="250" value="{$observacion}" placeholder="Ej: Encargo, ascenso, traslado, resolución...">
                            </div>
                        </div>
                        <div class="alert alert-info py-1 px-2 small mb-0">
                            <i class="fas fa-info-circle me-1"></i>Si deja vacía la fecha fin y existe un cargo anterior abierto en el mismo contrato, este se cerrará automáticamente el día anterior al inicio del nuevo cargo.
                        </div>
                    </form>
                </div>
                <div class="text-center pb-3">
                    <button type="button" class="btn btn-primary btn-sm" id="btnGuardaContratoCargo">Guardar</button>
                    <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</a>
                </div>
            </div>
        HTML;
    }

    /**
     * Obtiene los datos básicos de un contrato.
     */
    private function getContratoInfo($id_contrato)
    {
        $sql = "SELECT `id_contrato_emp`, `id_empleado`, `fec_inicio`, `fec_fin`, `id_cargo`, `estado`
                FROM `nom_contratos_empleados`
                WHERE `id_contrato_emp` = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(1, (int) $id_contrato, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return $row ?: [];
    }

    /**
     * Valida que las fechas del cargo estén dentro del contrato y no se crucen con otros cargos.
     * Si $autoCerrarPrevio es true, retorna en $idCerrar el ID de un registro previo abierto que se cerrará automáticamente.
     */
    private function validarFechas($contrato, $fecInicio, $fecFin, $excludeId, $autoCerrarPrevio, &$idCerrar = 0)
    {
        $idCerrar = 0;
        if (empty($contrato)) {
            return 'El contrato seleccionado no existe.';
        }
        if ($fecInicio === '') {
            return 'Debe ingresar la fecha de inicio del cargo.';
        }
        if ($fecFin !== '' && $fecFin < $fecInicio) {
            return 'La fecha fin del cargo no puede ser menor a la fecha de inicio.';
        }
        if (!empty($contrato['fec_inicio']) && $fecInicio < $contrato['fec_inicio']) {
            return "La fecha de inicio del cargo ({$fecInicio}) no puede ser anterior al inicio del contrato ({$contrato['fec_inicio']}).";
        }
        if (!empty($contrato['fec_fin'])) {
            if ($fecInicio > $contrato['fec_fin']) {
                return "La fecha de inicio del cargo ({$fecInicio}) no puede superar el fin del contrato ({$contrato['fec_fin']}).";
            }
            if ($fecFin !== '' && $fecFin > $contrato['fec_fin']) {
                return "La fecha fin del cargo ({$fecFin}) no puede superar el fin del contrato ({$contrato['fec_fin']}).";
            }
        }

        $sql = "SELECT `id_cargo_ctt`, `id_cargo`, `fec_inicio`, `fec_fin`
                FROM `nom_contratos_cargos`
                WHERE `id_contrato` = ? AND `estado` = 1 AND `id_cargo_ctt` <> ?
                ORDER BY `fec_inicio` ASC, `id_cargo_ctt` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(1, (int) $contrato['id_contrato_emp'], PDO::PARAM_INT);
        $stmt->bindValue(2, (int) $excludeId, PDO::PARAM_INT);
        $stmt->execute();
        $existentes = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();
        unset($stmt);

        $nuevoFinComp = ($fecFin !== '') ? $fecFin : '2999-12-31';

        foreach ($existentes as $ex) {
            $exIni = $ex['fec_inicio'];
            $exFin = !empty($ex['fec_fin']) ? $ex['fec_fin'] : '2999-12-31';

            if ($fecInicio <= $exFin && $nuevoFinComp >= $exIni) {
                if ($autoCerrarPrevio && empty($ex['fec_fin']) && $exIni < $fecInicio && $idCerrar === 0) {
                    $idCerrar = (int) $ex['id_cargo_ctt'];
                    continue;
                }
                $exFinTxt = !empty($ex['fec_fin']) ? $ex['fec_fin'] : 'Vigente';
                return "Las fechas se cruzan con otro cargo del mismo contrato ({$exIni} a {$exFinTxt}).";
            }
        }

        return 'ok';
    }

    /**
     * Obtiene el id_cargo vigente de un contrato para una fecha de corte dada (o el actual si es null).
     */
    public function getCargoVigenteContrato($id_contrato, $fecha_corte = null)
    {
        $id_contrato = (int) $id_contrato;
        if ($id_contrato <= 0) {
            return 0;
        }

        if (!empty($fecha_corte)) {
            $sql = "SELECT `id_cargo`
                    FROM `nom_contratos_cargos`
                    WHERE `id_contrato` = ?
                      AND `estado` = 1
                      AND `fec_inicio` <= ?
                      AND (`fec_fin` IS NULL OR `fec_fin` >= ?)
                    ORDER BY `fec_inicio` DESC, `id_cargo_ctt` DESC
                    LIMIT 1";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(1, $id_contrato, PDO::PARAM_INT);
            $stmt->bindValue(2, $fecha_corte, PDO::PARAM_STR);
            $stmt->bindValue(3, $fecha_corte, PDO::PARAM_STR);
            $stmt->execute();
            $idCargo = (int) ($stmt->fetchColumn() ?: 0);
            $stmt->closeCursor();
            unset($stmt);

            if ($idCargo > 0) {
                return $idCargo;
            }

            $sql = "SELECT `id_cargo`
                    FROM `nom_contratos_cargos`
                    WHERE `id_contrato` = ?
                      AND `estado` = 1
                      AND `fec_inicio` <= ?
                    ORDER BY `fec_inicio` DESC, `id_cargo_ctt` DESC
                    LIMIT 1";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(1, $id_contrato, PDO::PARAM_INT);
            $stmt->bindValue(2, $fecha_corte, PDO::PARAM_STR);
            $stmt->execute();
            $idCargo = (int) ($stmt->fetchColumn() ?: 0);
            $stmt->closeCursor();
            unset($stmt);

            if ($idCargo > 0) {
                return $idCargo;
            }
        }

        $sql = "SELECT `id_cargo`
                FROM `nom_contratos_cargos`
                WHERE `id_contrato` = ? AND `estado` = 1
                ORDER BY CASE WHEN `fec_fin` IS NULL THEN 0 ELSE 1 END ASC, `fec_inicio` DESC, `id_cargo_ctt` DESC
                LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(1, $id_contrato, PDO::PARAM_INT);
        $stmt->execute();
        $idCargo = (int) ($stmt->fetchColumn() ?: 0);
        $stmt->closeCursor();
        unset($stmt);

        if ($idCargo > 0) {
            return $idCargo;
        }

        $contrato = $this->getContratoInfo($id_contrato);
        return (int) ($contrato['id_cargo'] ?? 0);
    }

    /**
     * Sincroniza nom_contratos_empleados.id_cargo con el cargo vigente del historial.
     */
    public function sincronizarCargoContrato($id_contrato)
    {
        $id_contrato = (int) $id_contrato;
        $idCargoVigente = $this->getCargoVigenteContrato($id_contrato);
        if ($idCargoVigente <= 0) {
            return;
        }

        $sql = "UPDATE `nom_contratos_empleados`
                SET `id_cargo` = ?
                WHERE `id_contrato_emp` = ? AND (`id_cargo` IS NULL OR `id_cargo` <> ?)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(1, $idCargoVigente, PDO::PARAM_INT);
        $stmt->bindValue(2, $id_contrato, PDO::PARAM_INT);
        $stmt->bindValue(3, $idCargoVigente, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            Logs::guardaLog("UPDATE `nom_contratos_empleados` SET `id_cargo` = {$idCargoVigente} WHERE `id_contrato_emp` = {$id_contrato}");
        }
        $stmt->closeCursor();
        unset($stmt);
    }

    /**
     * Inserta el cargo inicial al crear un contrato.
     */
    public function addRegistroInicialContrato($id_contrato, $id_empleado, $id_cargo, $fec_inicio, $fec_fin = null, $observacion = 'Cargo inicial del contrato')
    {
        $sql = "INSERT INTO `nom_contratos_cargos`
                    (`id_contrato`, `id_empleado`, `id_cargo`, `fec_inicio`, `fec_fin`, `observacion`, `estado`, `id_user_reg`, `fec_reg`)
                VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)";
        $stmt = $this->conexion->prepare($sql);
        $idUser = Sesion::IdUser();
        $hoy = Sesion::Hoy();
        $fecFinVal = !empty($fec_fin) ? $fec_fin : null;

        $stmt->bindValue(1, (int) $id_contrato, PDO::PARAM_INT);
        $stmt->bindValue(2, (int) $id_empleado, PDO::PARAM_INT);
        $stmt->bindValue(3, (int) $id_cargo, PDO::PARAM_INT);
        $stmt->bindValue(4, $fec_inicio, PDO::PARAM_STR);
        $stmt->bindValue(5, $fecFinVal, $fecFinVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(6, $observacion, PDO::PARAM_STR);
        $stmt->bindValue(7, $idUser, PDO::PARAM_INT);
        $stmt->bindValue(8, $hoy, PDO::PARAM_STR);
        $stmt->execute();
        $id = (int) $this->conexion->lastInsertId();
        $stmt->closeCursor();
        unset($stmt);

        if ($id > 0) {
            $fecFinLog = $fecFinVal !== null ? "'{$fecFinVal}'" : 'NULL';
            Logs::guardaLog("INSERT INTO `nom_contratos_cargos` (`id_contrato`, `id_empleado`, `id_cargo`, `fec_inicio`, `fec_fin`, `observacion`, `estado`, `id_user_reg`, `fec_reg`) VALUES ({$id_contrato}, {$id_empleado}, {$id_cargo}, '{$fec_inicio}', {$fecFinLog}, '{$observacion}', 1, {$idUser}, '{$hoy}')");
        }
        return $id;
    }

    /**
     * Cuenta los registros activos del historial para un contrato.
     */
    public function countRegistrosContrato($id_contrato)
    {
        $sql = "SELECT COUNT(*) FROM `nom_contratos_cargos` WHERE `id_contrato` = ? AND `estado` = 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(1, (int) $id_contrato, PDO::PARAM_INT);
        $stmt->execute();
        $count = (int) $stmt->fetchColumn();
        $stmt->closeCursor();
        unset($stmt);
        return $count;
    }

    /**
     * Agrega un cambio de cargo dentro de un contrato, cerrando el anterior abierto si aplica.
     */
    public function addRegistro($array)
    {
        $id_contrato = (int) ($array['id_contrato'] ?? ($array['slcContratoCargo'] ?? 0));
        $id_cargo = (int) ($array['slcCargoHistorial'] ?? 0);
        $fec_inicio = trim((string) ($array['datFecIniciaCargo'] ?? ''));
        $fec_fin = trim((string) ($array['datFecFinCargo'] ?? ''));
        $observacion = trim((string) ($array['txtObservacionCargo'] ?? ''));

        if ($id_contrato <= 0) {
            return 'Debe seleccionar un contrato válido.';
        }
        if ($id_cargo <= 0) {
            return 'Debe seleccionar un cargo.';
        }

        $contrato = $this->getContratoInfo($id_contrato);
        if ((int) ($array['id_empleado'] ?? 0) > 0 && (int) $contrato['id_empleado'] !== (int) $array['id_empleado']) {
            return 'El contrato no corresponde al empleado seleccionado.';
        }

        $idCerrar = 0;
        $valid = $this->validarFechas($contrato, $fec_inicio, $fec_fin, 0, true, $idCerrar);
        if ($valid !== 'ok') {
            return $valid;
        }

        $transaccionExterna = $this->conexion->inTransaction();
        try {
            if (!$transaccionExterna) {
                $this->conexion->beginTransaction();
            }

            $idUser = Sesion::IdUser();
            $hoy = Sesion::Hoy();

            if ($idCerrar > 0) {
                $fecCierre = date('Y-m-d', strtotime($fec_inicio . ' -1 day'));
                $sqlUpd = "UPDATE `nom_contratos_cargos`
                           SET `fec_fin` = ?, `id_user_act` = ?, `fec_act` = ?
                           WHERE `id_cargo_ctt` = ?";
                $stmtUpd = $this->conexion->prepare($sqlUpd);
                $stmtUpd->bindValue(1, $fecCierre, PDO::PARAM_STR);
                $stmtUpd->bindValue(2, $idUser, PDO::PARAM_INT);
                $stmtUpd->bindValue(3, $hoy, PDO::PARAM_STR);
                $stmtUpd->bindValue(4, $idCerrar, PDO::PARAM_INT);
                $stmtUpd->execute();
                $stmtUpd->closeCursor();
                unset($stmtUpd);
                Logs::guardaLog("UPDATE `nom_contratos_cargos` SET `fec_fin` = '{$fecCierre}', `id_user_act` = {$idUser}, `fec_act` = '{$hoy}' WHERE `id_cargo_ctt` = {$idCerrar}");
            }

            $sqlIns = "INSERT INTO `nom_contratos_cargos`
                            (`id_contrato`, `id_empleado`, `id_cargo`, `fec_inicio`, `fec_fin`, `observacion`, `estado`, `id_user_reg`, `fec_reg`)
                       VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)";
            $stmt = $this->conexion->prepare($sqlIns);
            $fecFinVal = $fec_fin !== '' ? $fec_fin : null;
            $obsVal = $observacion !== '' ? $observacion : null;

            $stmt->bindValue(1, $id_contrato, PDO::PARAM_INT);
            $stmt->bindValue(2, (int) $contrato['id_empleado'], PDO::PARAM_INT);
            $stmt->bindValue(3, $id_cargo, PDO::PARAM_INT);
            $stmt->bindValue(4, $fec_inicio, PDO::PARAM_STR);
            $stmt->bindValue(5, $fecFinVal, $fecFinVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(6, $obsVal, $obsVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(7, $idUser, PDO::PARAM_INT);
            $stmt->bindValue(8, $hoy, PDO::PARAM_STR);
            $stmt->execute();
            $newId = (int) $this->conexion->lastInsertId();
            $stmt->closeCursor();
            unset($stmt);

            if ($newId <= 0) {
                throw new Exception('No se pudo registrar el cambio de cargo.');
            }

            $fecFinLog = $fecFinVal !== null ? "'{$fecFinVal}'" : 'NULL';
            $obsLog = $obsVal !== null ? "'" . addslashes($obsVal) . "'" : 'NULL';
            Logs::guardaLog("INSERT INTO `nom_contratos_cargos` (`id_contrato`, `id_empleado`, `id_cargo`, `fec_inicio`, `fec_fin`, `observacion`, `estado`, `id_user_reg`, `fec_reg`) VALUES ({$id_contrato}, {$contrato['id_empleado']}, {$id_cargo}, '{$fec_inicio}', {$fecFinLog}, {$obsLog}, 1, {$idUser}, '{$hoy}')");

            $this->sincronizarCargoContrato($id_contrato);

            if (!$transaccionExterna) {
                $this->conexion->commit();
            }
            return 'si';
        } catch (PDOException | Exception $e) {
            if (!$transaccionExterna && $this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            return 'Error SQL: ' . $e->getMessage();
        }
    }

    /**
     * Edita un registro del historial de cargos.
     */
    public function editRegistro($array)
    {
        $id = (int) ($array['id'] ?? 0);
        $id_cargo = (int) ($array['slcCargoHistorial'] ?? 0);
        $fec_inicio = trim((string) ($array['datFecIniciaCargo'] ?? ''));
        $fec_fin = trim((string) ($array['datFecFinCargo'] ?? ''));
        $observacion = trim((string) ($array['txtObservacionCargo'] ?? ''));

        if ($id <= 0) {
            return 'Registro no válido.';
        }
        if ($id_cargo <= 0) {
            return 'Debe seleccionar un cargo.';
        }

        $actual = $this->getRegistro($id);
        if ((int) ($actual['id_cargo_ctt'] ?? 0) <= 0) {
            return 'No se encontró el registro de cargo.';
        }

        $id_contrato = (int) $actual['id_contrato'];
        $contrato = $this->getContratoInfo($id_contrato);

        $idCerrar = 0;
        $valid = $this->validarFechas($contrato, $fec_inicio, $fec_fin, $id, false, $idCerrar);
        if ($valid !== 'ok') {
            return $valid;
        }

        $transaccionExterna = $this->conexion->inTransaction();
        try {
            if (!$transaccionExterna) {
                $this->conexion->beginTransaction();
            }

            $idUser = Sesion::IdUser();
            $hoy = Sesion::Hoy();
            $fecFinVal = $fec_fin !== '' ? $fec_fin : null;
            $obsVal = $observacion !== '' ? $observacion : null;

            $sql = "UPDATE `nom_contratos_cargos`
                    SET `id_cargo` = ?, `fec_inicio` = ?, `fec_fin` = ?, `observacion` = ?, `id_user_act` = ?, `fec_act` = ?
                    WHERE `id_cargo_ctt` = ?";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(1, $id_cargo, PDO::PARAM_INT);
            $stmt->bindValue(2, $fec_inicio, PDO::PARAM_STR);
            $stmt->bindValue(3, $fecFinVal, $fecFinVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(4, $obsVal, $obsVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(5, $idUser, PDO::PARAM_INT);
            $stmt->bindValue(6, $hoy, PDO::PARAM_STR);
            $stmt->bindValue(7, $id, PDO::PARAM_INT);
            $stmt->execute();
            $stmt->closeCursor();
            unset($stmt);

            $fecFinLog = $fecFinVal !== null ? "'{$fecFinVal}'" : 'NULL';
            $obsLog = $obsVal !== null ? "'" . addslashes($obsVal) . "'" : 'NULL';
            Logs::guardaLog("UPDATE `nom_contratos_cargos` SET `id_cargo` = {$id_cargo}, `fec_inicio` = '{$fec_inicio}', `fec_fin` = {$fecFinLog}, `observacion` = {$obsLog}, `id_user_act` = {$idUser}, `fec_act` = '{$hoy}' WHERE `id_cargo_ctt` = {$id}");

            $this->sincronizarCargoContrato($id_contrato);

            if (!$transaccionExterna) {
                $this->conexion->commit();
            }
            return 'si';
        } catch (PDOException | Exception $e) {
            if (!$transaccionExterna && $this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            return 'Error SQL: ' . $e->getMessage();
        }
    }

    /**
     * Elimina un registro del historial de cargos (impide dejar un contrato sin cargo).
     */
    public function delRegistro($id)
    {
        $id = (int) $id;
        $actual = $this->getRegistro($id);
        if ((int) ($actual['id_cargo_ctt'] ?? 0) <= 0) {
            return 'No se encontró el registro.';
        }

        $id_contrato = (int) $actual['id_contrato'];
        if ($this->countRegistrosContrato($id_contrato) <= 1) {
            return 'No se puede eliminar el único cargo registrado para el contrato.';
        }

        $transaccionExterna = $this->conexion->inTransaction();
        try {
            if (!$transaccionExterna) {
                $this->conexion->beginTransaction();
            }

            $sql = "DELETE FROM `nom_contratos_cargos` WHERE `id_cargo_ctt` = ?";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(1, $id, PDO::PARAM_INT);
            $stmt->execute();
            $deleted = $stmt->rowCount();
            $stmt->closeCursor();
            unset($stmt);

            if ($deleted <= 0) {
                if (!$transaccionExterna && $this->conexion->inTransaction()) {
                    $this->conexion->rollBack();
                }
                return 'No se eliminó el registro.';
            }

            Logs::guardaLog("DELETE FROM `nom_contratos_cargos` WHERE `id_cargo_ctt` = {$id}");
            $this->sincronizarCargoContrato($id_contrato);

            if (!$transaccionExterna) {
                $this->conexion->commit();
            }
            return 'si';
        } catch (PDOException | Exception $e) {
            if (!$transaccionExterna && $this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            return 'Error SQL: ' . $e->getMessage();
        }
    }
}
