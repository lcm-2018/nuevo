<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Bandeja\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class BandejaRepositorio
{
    /** @var string */
    private $tabla = 'ctt_contractual_contratos_contratacion';
    /** @var string */
    private $tablaEventos = 'ctt_contractual_eventos_contratacion';
    /** @var string */
    private $tablaChecklist = 'ctt_contractual_documentos_contratacion';
    /** @var string */
    private $tablaEstados = 'ctt_contractual_estados_contratacion';
    /** @var string */
    private $tablaPaquete = 'ctt_paquete_documentos_contratacion_configuracion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function listar(string $fase, int $idVigencia): array
    {
        $columnasPostcontratacion = '`ej`.`fecha_inicio`, `ej`.`plazo_meses`, `ej`.`plazo_dias`, `ej`.`fecha_terminacion`, `ej`.`valor_contrato`, `ej`.`numero_cuotas`,';
        $columnasEjecucion = $fase === 'IV'
            ? '`ej`.`fecha_inicio`, `ej`.`plazo_meses`, `ej`.`plazo_dias`, `ej`.`fecha_terminacion`, `ej`.`valor_contrato`, `ej`.`numero_cuotas`,
                (SELECT MIN(COALESCE(`n`.`fec_act`, `n`.`fec_reg`)) FROM `ctt_contractual_novedades_contratacion` AS `n` WHERE `n`.`id_contractual` = `cc`.`id` AND `n`.`estado` = \'EN_REVISION\') AS `revision_desde`,
                (SELECT MIN(`pg`.`fecha_prevista`) FROM `ctt_contractual_pagos_contratacion` AS `pg` WHERE `pg`.`id_contractual` = `cc`.`id` AND `pg`.`estado` = \'PENDIENTE\') AS `cuota_pendiente_desde`,'
            : ($fase === 'V' ? $columnasPostcontratacion : '');
        $unionEjecucion = $fase === 'IV'
            ? 'LEFT JOIN `ctt_contractual_ejecucion_contratacion` AS `ej` ON (`ej`.`id_contractual` = `cc`.`id`)'
            : ($fase === 'V'
                ? 'LEFT JOIN `ctt_contractual_contratos_contratacion` AS `cc4` ON (`cc4`.`id_contrato` = `cc`.`id_contrato` AND `cc4`.`fase` = \'IV\') LEFT JOIN `ctt_contractual_ejecucion_contratacion` AS `ej` ON (`ej`.`id_contractual` = `cc4`.`id`)'
                : '');

        $sql = "SELECT
                    `cc`.`id`, `cc`.`etapa`, `cc`.`numero_contrato`, `cc`.`fec_etapa`, `cc`.`id_expediente`,
                    `x`.`codigo` AS `expediente`,
                    `m`.`id` AS `id_modalidad`, `m`.`codigo` AS `modalidad_codigo`, `m`.`nombre` AS `modalidad`,
                    `p`.`id` AS `id_perfil`, `p`.`nombre` AS `perfil`,
                    `c`.`numero` AS `fila`, `c`.`nombre`, `c`.`cc`, `c`.`datos`,
                    {$columnasEjecucion}
                    (SELECT `e`.`resumen` FROM `{$this->tablaEventos}` AS `e` WHERE `e`.`id_contractual` = `cc`.`id` ORDER BY `e`.`id` DESC LIMIT 1) AS `ultimo`,
                    (SELECT `e`.`fecha` FROM `{$this->tablaEventos}` AS `e` WHERE `e`.`id_contractual` = `cc`.`id` ORDER BY `e`.`id` DESC LIMIT 1) AS `ultimo_fecha`
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `ctt_expediente_contratos_contratacion` AS `c` ON (`c`.`id` = `cc`.`id_contrato`)
                    INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `ctt_modalidades_contratacion_configuracion` AS `m` ON (`m`.`id` = `x`.`id_modalidad`)
                    INNER JOIN `ctt_perfiles_contratacion_configuracion` AS `p` ON (`p`.`id` = `x`.`id_perfil`)
                    {$unionEjecucion}
                WHERE `cc`.`fase` = :fase AND `x`.`id_vigencia` = :id_vigencia
                ORDER BY `cc`.`id` DESC";

        return $this->ejecutar($sql, [':fase' => $fase, ':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function documentosDeContratos(string $fase, int $idVigencia, string $etapa = ''): array
    {
        $sql = "SELECT `cc`.`id` AS `id_contractual`, `d`.`id` AS `id_documento`, `d`.`nombre`, `d`.`orden`,
                       `p`.`tipo` AS `exigibilidad`, COALESCE(`k`.`estado`, 'PENDIENTE') AS `estado`
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `{$this->tablaPaquete}` AS `p` ON (`p`.`id_modalidad` = `x`.`id_modalidad`)
                    INNER JOIN `ctt_documentos_contratacion_configuracion` AS `d` ON (`d`.`id` = `p`.`id_documento`)
                    INNER JOIN `ctt_fases_contratacion_configuracion` AS `f` ON (`f`.`id` = `d`.`id_fase` AND `f`.`codigo` = :fase_doc)
                    LEFT JOIN `{$this->tablaChecklist}` AS `k` ON (`k`.`id_contractual` = `cc`.`id` AND `k`.`id_documento` = `d`.`id`)
                WHERE `cc`.`fase` = :fase AND `x`.`id_vigencia` = :id_vigencia AND `d`.`estado` = 1" . ($etapa !== '' ? " AND `cc`.`etapa` = :etapa" : '') . "
                    AND NOT EXISTS (SELECT 1 FROM `ctt_contractual_tipos_novedad_contratacion` AS `tn` WHERE `tn`.`id_documento` = `d`.`id`)
                ORDER BY `cc`.`id`, `d`.`orden`, `d`.`id`";

        $parametros = [':fase_doc' => $fase, ':fase' => $fase, ':id_vigencia' => $idVigencia];
        if ($etapa !== '') {
            $parametros[':etapa'] = $etapa;
        }

        return $this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function estadosDocumento(): array
    {
        $sql = "SELECT `codigo`, `nombre`, `clase`, `es_final`
                FROM `{$this->tablaEstados}`
                WHERE `estado` = 1
                ORDER BY `orden`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contadores(string $fase, int $idVigencia): array
    {
        $sql = "SELECT `cc`.`etapa`, COUNT(*) AS `contratos`, COUNT(DISTINCT `cc`.`id_expediente`) AS `expedientes`
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                WHERE `cc`.`fase` = :fase AND `x`.`id_vigencia` = :id_vigencia
                GROUP BY `cc`.`etapa`";

        $contadores = [];
        foreach ($this->ejecutar($sql, [':fase' => $fase, ':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $contadores[(string) $fila['etapa']] = ['contratos' => (int) $fila['contratos'], 'expedientes' => (int) $fila['expedientes']];
        }

        return $contadores;
    }

    public function catalogos(string $fase, int $idVigencia): array
    {
        $sql = "SELECT DISTINCT `m`.`id`, `m`.`codigo`, `m`.`nombre`
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `ctt_modalidades_contratacion_configuracion` AS `m` ON (`m`.`id` = `x`.`id_modalidad`)
                WHERE `cc`.`fase` = :fase AND `x`.`id_vigencia` = :id_vigencia
                ORDER BY `m`.`codigo`";
        $modalidades = $this->ejecutar($sql, [':fase' => $fase, ':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);

        $sql = "SELECT DISTINCT `p`.`id`, `p`.`codigo`, `p`.`nombre`
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `ctt_perfiles_contratacion_configuracion` AS `p` ON (`p`.`id` = `x`.`id_perfil`)
                WHERE `cc`.`fase` = :fase AND `x`.`id_vigencia` = :id_vigencia
                ORDER BY `p`.`codigo`";
        $perfiles = $this->ejecutar($sql, [':fase' => $fase, ':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);

        return ['modalidades' => $modalidades, 'perfiles' => $perfiles];
    }

    public function contratosPorIds(array $ids, string $fase, int $idVigencia): array
    {
        if (count($ids) === 0) {
            return [];
        }

        $marcas = [];
        $parametros = [':fase' => $fase, ':id_vigencia' => $idVigencia];
        foreach (array_values($ids) as $i => $id) {
            $marcas[] = ':id' . $i;
            $parametros[':id' . $i] = (int) $id;
        }

        $sql = "SELECT `cc`.`id`, `cc`.`id_emision`, `cc`.`id_contrato`, `cc`.`numero_contrato`
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                WHERE `cc`.`fase` = :fase AND `x`.`id_vigencia` = :id_vigencia AND `cc`.`id` IN (" . implode(', ', $marcas) . ")
                ORDER BY `cc`.`id`";

        return $this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function soportesDeContratos(array $ids, string $fase, int $idVigencia): array
    {
        if (count($ids) === 0) {
            return [];
        }

        $marcas = [];
        $parametros = [':fase' => $fase, ':id_vigencia' => $idVigencia];
        foreach (array_values($ids) as $i => $id) {
            $marcas[] = ':id' . $i;
            $parametros[':id' . $i] = (int) $id;
        }
        $lista = implode(', ', $marcas);

        $sql = "SELECT `cc`.`id` AS `id_contractual`, `cc`.`numero_contrato`, `d`.`nombre` AS `documento`, `k`.`archivo`, `k`.`nombre_archivo`
                FROM `{$this->tablaChecklist}` AS `k`
                    INNER JOIN `{$this->tabla}` AS `cc` ON (`cc`.`id` = `k`.`id_contractual`)
                    INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `ctt_documentos_contratacion_configuracion` AS `d` ON (`d`.`id` = `k`.`id_documento`)
                WHERE `cc`.`fase` = :fase AND `x`.`id_vigencia` = :id_vigencia AND `cc`.`id` IN ({$lista}) AND `k`.`archivo` <> ''
                ORDER BY `cc`.`id`, `d`.`orden`, `d`.`id`";
        $soportes = $this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_ASSOC);

        if ($fase === 'IV') {
            $sql = "SELECT `cc`.`id` AS `id_contractual`, `cc`.`numero_contrato`, `n`.`codigo` AS `documento`, `n`.`archivo`, `n`.`nombre_archivo`
                    FROM `ctt_contractual_novedades_contratacion` AS `n`
                        INNER JOIN `{$this->tabla}` AS `cc` ON (`cc`.`id` = `n`.`id_contractual`)
                        INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    WHERE `cc`.`fase` = :fase AND `x`.`id_vigencia` = :id_vigencia AND `cc`.`id` IN ({$lista}) AND `n`.`archivo` <> ''
                    ORDER BY `cc`.`id`, `n`.`numero`";
            $soportes = array_merge($soportes, $this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_ASSOC));
        }

        return $soportes;
    }

    /**
     * @return int[]
     */
    public function idsDeEmision(int $idEmision, string $fase): array
    {
        $sql = "SELECT `id` FROM `{$this->tabla}` WHERE `id_emision` = :id_emision AND `fase` = :fase ORDER BY `id`";

        return array_map('intval', $this->ejecutar($sql, [':id_emision' => $idEmision, ':fase' => $fase])->fetchAll(PDO::FETCH_COLUMN));
    }

    public function idDeContrato(int $idContrato, string $fase): int
    {
        $sql = "SELECT `id` FROM `{$this->tabla}` WHERE `id_contrato` = :id_contrato AND `fase` = :fase";

        return (int) $this->ejecutar($sql, [':id_contrato' => $idContrato, ':fase' => $fase])->fetchColumn();
    }

    public function etapaDeContrato(int $idContrato, string $fase): ?string
    {
        $sql = "SELECT `etapa` FROM `{$this->tabla}` WHERE `id_contrato` = :id_contrato AND `fase` = :fase";

        $etapa = $this->ejecutar($sql, [':id_contrato' => $idContrato, ':fase' => $fase])->fetchColumn();

        return $etapa === false ? null : (string) $etapa;
    }

    public function etapasDeEmision(int $idEmision, string $fase): array
    {
        $sql = "SELECT `id_contrato`, `etapa` FROM `{$this->tabla}` WHERE `id_emision` = :id_emision AND `fase` = :fase";

        $etapas = [];
        foreach ($this->ejecutar($sql, [':id_emision' => $idEmision, ':fase' => $fase])->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $etapas[(int) $fila['id_contrato']] = (string) $fila['etapa'];
        }

        return $etapas;
    }

    /**
     * @return array<int, string>
     */
    public function motivosDeDevolucion(int $idEmision, string $fase): array
    {
        $sql = "SELECT `cc`.`id_contrato`,
                       (SELECT `e`.`cambios` FROM `{$this->tablaEventos}` AS `e` WHERE `e`.`id_contractual` = `cc`.`id` AND `e`.`accion` = 'DEVOLUCION' ORDER BY `e`.`id` DESC LIMIT 1) AS `cambios`
                FROM `{$this->tabla}` AS `cc`
                WHERE `cc`.`id_emision` = :id_emision AND `cc`.`fase` = :fase AND `cc`.`etapa` = 'DEVUELTO'";

        $motivos = [];
        foreach ($this->ejecutar($sql, [':id_emision' => $idEmision, ':fase' => $fase])->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $cambios = json_decode((string) $fila['cambios'], true);
            $motivos[(int) $fila['id_contrato']] = is_array($cambios) ? (string) ($cambios['motivo'] ?? '') : '';
        }

        return $motivos;
    }

    public function reenviar(int $idContrato, string $fase, int $idUser, array $actor, string $resumen): bool
    {
        $this->conexion->beginTransaction();

        try {
            $sql  = "SELECT `id`, `id_expediente` FROM `{$this->tabla}` WHERE `id_contrato` = :id_contrato AND `fase` = :fase AND `etapa` = 'DEVUELTO' FOR UPDATE";
            $fila = $this->ejecutar($sql, [':id_contrato' => $idContrato, ':fase' => $fase])->fetch(PDO::FETCH_ASSOC);
            if (!$fila) {
                $this->conexion->rollBack();
                return false;
            }

            $this->ejecutar(
                "UPDATE `{$this->tabla}` SET `etapa` = 'ACTIVA', `fec_etapa` = NOW(), `id_user_act` = :id_user WHERE `id` = :id",
                [':id_user' => $idUser, ':id' => (int) $fila['id']]
            );
            $this->ejecutar(
                "INSERT INTO `{$this->tablaEventos}` (`id_contractual`, `id_expediente`, `accion`, `resumen`, `cambios`, `id_usuario`, `usuario`, `ip`)
                 VALUES (:id_contractual, :id_expediente, 'REENVIO', :resumen, NULL, :id_usuario, :usuario, :ip)",
                [
                    ':id_contractual' => (int) $fila['id'],
                    ':id_expediente'  => (int) $fila['id_expediente'],
                    ':resumen'        => $resumen,
                    ':id_usuario'     => $idUser,
                    ':usuario'        => (string) $actor['usuario'],
                    ':ip'             => (string) $actor['ip'],
                ]
            );
            $this->conexion->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function enviados(int $idEmision, string $fase): int
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `id_emision` = :id_emision AND `fase` = :fase";

        return (int) $this->ejecutar($sql, [':id_emision' => $idEmision, ':fase' => $fase])->fetchColumn();
    }

    public function enviarEmision(int $idExpediente, int $idEmision, string $fase, array $contratos, int $idUser, array $actor, string $resumen): int
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "INSERT INTO `{$this->tabla}` (`id_expediente`, `id_emision`, `id_contrato`, `fase`, `etapa`, `numero_contrato`, `id_user_reg`)
                    VALUES (:id_expediente, :id_emision, :id_contrato, :fase, 'ACTIVA', :numero, :id_user)";
            $evento = "INSERT INTO `{$this->tablaEventos}` (`id_contractual`, `id_expediente`, `accion`, `resumen`, `cambios`, `id_usuario`, `usuario`, `ip`)
                       VALUES (:id_contractual, :id_expediente, 'ENVIO', :resumen, NULL, :id_usuario, :usuario, :ip)";

            foreach ($contratos as $contrato) {
                $this->ejecutar($sql, [
                    ':id_expediente' => $idExpediente,
                    ':id_emision'    => $idEmision,
                    ':id_contrato'   => (int) $contrato['id'],
                    ':fase'          => $fase,
                    ':numero'        => (string) $contrato['numero_contrato'],
                    ':id_user'       => $idUser,
                ]);
                $idContractual = (int) $this->conexion->lastInsertId();

                $this->ejecutar($evento, [
                    ':id_contractual' => $idContractual,
                    ':id_expediente'  => $idExpediente,
                    ':resumen'        => $resumen,
                    ':id_usuario'     => $idUser,
                    ':usuario'        => (string) $actor['usuario'],
                    ':ip'             => (string) $actor['ip'],
                ]);
            }

            $this->conexion->commit();

            return count($contratos);
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    private function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = $this->conexion->prepare($sql);

        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tabla}.");
        }

        return $stmt;
    }
}
