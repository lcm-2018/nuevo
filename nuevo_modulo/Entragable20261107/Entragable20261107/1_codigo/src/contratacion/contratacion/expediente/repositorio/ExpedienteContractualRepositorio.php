<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class ExpedienteContractualRepositorio
{
    /** @var string */
    private $tabla = 'ctt_contractual_contratos_contratacion';
    /** @var string */
    private $tablaDocumentos = 'ctt_contractual_documentos_contratacion';
    /** @var string */
    private $tablaEventos = 'ctt_contractual_eventos_contratacion';
    /** @var string */
    private $tablaVersiones = 'ctt_contractual_versiones_contratacion';
    /** @var string */
    private $tablaPaquete = 'ctt_paquete_documentos_contratacion_configuracion';
    /** @var string */
    private $tablaExpedientes = 'ctt_expedientes_contratacion';
    /** @var string */
    private $tablaEstados = 'ctt_contractual_estados_contratacion';
    /** @var string */
    private $tablaTransiciones = 'ctt_contractual_transiciones_contratacion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function contrato(int $id, string $fase): ?array
    {
        $columnasEjecucion = $fase === 'IV'
            ? '`ej`.`fecha_inicio`, `ej`.`plazo_meses`, `ej`.`plazo_dias`, `ej`.`fecha_terminacion`, `ej`.`valor_contrato`, `ej`.`numero_cuotas`,'
            : '';
        $unionEjecucion = $fase === 'IV'
            ? 'LEFT JOIN `ctt_contractual_ejecucion_contratacion` AS `ej` ON (`ej`.`id_contractual` = `cc`.`id`)'
            : '';

        $sql = "SELECT
                    `cc`.`id`, `cc`.`etapa`, `cc`.`numero_contrato`, `cc`.`id_expediente`, `cc`.`id_emision`, `cc`.`id_contrato`,
                    {$columnasEjecucion}
                    `x`.`codigo` AS `expediente`,
                    `m`.`nombre` AS `modalidad`, `p`.`nombre` AS `perfil`,
                    `c`.`nombre`, `c`.`cc`, `c`.`datos`
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `ctt_expediente_contratos_contratacion` AS `c` ON (`c`.`id` = `cc`.`id_contrato`)
                    INNER JOIN `ctt_expedientes_contratacion` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `ctt_modalidades_contratacion_configuracion` AS `m` ON (`m`.`id` = `x`.`id_modalidad`)
                    INNER JOIN `ctt_perfiles_contratacion_configuracion` AS `p` ON (`p`.`id` = `x`.`id_perfil`)
                    {$unionEjecucion}
                WHERE `cc`.`id` = :id AND `cc`.`fase` = :fase";

        $fila = $this->ejecutar($sql, [':id' => $id, ':fase' => $fase])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function estados(): array
    {
        $sql = "SELECT `codigo`, `nombre`, `clase`, `exige_archivo`, `es_final`
                FROM `{$this->tablaEstados}`
                WHERE `estado` = 1
                ORDER BY `orden`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function transiciones(): array
    {
        $sql = "SELECT `o`.`codigo` AS `origen`, `d`.`codigo` AS `destino`, `t`.`exige_observacion`
                FROM `{$this->tablaTransiciones}` AS `t`
                    INNER JOIN `{$this->tablaEstados}` AS `o` ON (`o`.`id` = `t`.`id_estado_origen`)
                    INNER JOIN `{$this->tablaEstados}` AS `d` ON (`d`.`id` = `t`.`id_estado_destino`)
                WHERE `t`.`estado` = 1 AND `o`.`estado` = 1 AND `d`.`estado` = 1
                ORDER BY `d`.`orden`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function sincronizar(int $idContractual, string $fase, int $idUser): void
    {
        $sql = "INSERT IGNORE INTO `{$this->tablaDocumentos}` (`id_contractual`, `id_documento`, `id_user_reg`)
                SELECT :id_contractual, `d`.`id`, :id_user
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `{$this->tablaExpedientes}` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `{$this->tablaPaquete}` AS `p` ON (`p`.`id_modalidad` = `x`.`id_modalidad`)
                    INNER JOIN `ctt_documentos_contratacion_configuracion` AS `d` ON (`d`.`id` = `p`.`id_documento`)
                    INNER JOIN `ctt_fases_contratacion_configuracion` AS `f` ON (`f`.`id` = `d`.`id_fase`)
                WHERE `cc`.`id` = :id_contractual_cc AND `f`.`codigo` = :fase AND `d`.`estado` = 1
                    AND NOT EXISTS (SELECT 1 FROM `ctt_contractual_tipos_novedad_contratacion` AS `tn` WHERE `tn`.`id_documento` = `d`.`id`)";

        $this->ejecutar($sql, [':id_contractual' => $idContractual, ':id_contractual_cc' => $idContractual, ':id_user' => $idUser, ':fase' => $fase]);
    }

    public function documentos(int $idContractual, string $fase): array
    {
        $sql = "SELECT
                    `d`.`id`, `d`.`orden`, `d`.`nombre`, `d`.`responsable`, `d`.`descripcion`,
                    `p`.`tipo` AS `exigibilidad`, `p`.`regla` AS `observaciones`, (`p`.`plantilla_archivo` IS NOT NULL) AS `tiene_plantilla`,
                    (SELECT COALESCE(MAX(`v`.`version`), 0) FROM `{$this->tablaVersiones}` AS `v` WHERE `v`.`id_documento_contractual` = `k`.`id`) AS `version_actual`,
                    (SELECT COUNT(*) FROM `ctt_paquete_documento_variables_contratacion_configuracion` AS `pv` INNER JOIN `ctt_variables_contratacion_configuracion` AS `va` ON (`va`.`tag` = `pv`.`tag`) INNER JOIN `ctt_categorias_variables_contratacion_configuracion` AS `ca` ON (`ca`.`id` = `va`.`id_categoria`) WHERE `pv`.`id_paquete_documento` = `p`.`id` AND `va`.`estado` = 1 AND LOWER(`ca`.`nombre`) = 'formulario') AS `formulario_total`,
                    (SELECT COUNT(*) FROM `ctt_paquete_documento_variables_contratacion_configuracion` AS `pv` INNER JOIN `ctt_variables_contratacion_configuracion` AS `va` ON (`va`.`tag` = `pv`.`tag`) INNER JOIN `ctt_categorias_variables_contratacion_configuracion` AS `ca` ON (`ca`.`id` = `va`.`id_categoria`) INNER JOIN `ctt_contractual_formulario_contratacion` AS `fo` ON (`fo`.`tag` = `pv`.`tag` AND `fo`.`id_contractual` = `k`.`id_contractual`) WHERE `pv`.`id_paquete_documento` = `p`.`id` AND `va`.`estado` = 1 AND LOWER(`ca`.`nombre`) = 'formulario' AND `fo`.`valor` <> '') AS `formulario_llenos`,
                    `k`.`estado`, `k`.`observacion`, `k`.`archivo`, `k`.`nombre_archivo`, `k`.`fec_reg`, `k`.`fec_act`,
                    `ua`.`login` AS `usuario_act`
                FROM `{$this->tablaDocumentos}` AS `k`
                    INNER JOIN `ctt_documentos_contratacion_configuracion` AS `d` ON (`d`.`id` = `k`.`id_documento`)
                    INNER JOIN `ctt_fases_contratacion_configuracion` AS `f` ON (`f`.`id` = `d`.`id_fase`)
                    INNER JOIN `{$this->tabla}` AS `cc` ON (`cc`.`id` = `k`.`id_contractual`)
                    INNER JOIN `{$this->tablaExpedientes}` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `{$this->tablaPaquete}` AS `p` ON (`p`.`id_modalidad` = `x`.`id_modalidad` AND `p`.`id_documento` = `d`.`id`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`ua`.`id_usuario` = `k`.`id_user_act`)
                WHERE `k`.`id_contractual` = :id_contractual AND `f`.`codigo` = :fase
                    AND NOT EXISTS (SELECT 1 FROM `ctt_contractual_tipos_novedad_contratacion` AS `tn` WHERE `tn`.`id_documento` = `d`.`id`)
                ORDER BY `d`.`orden`, `d`.`id`";

        return $this->ejecutar($sql, [':id_contractual' => $idContractual, ':fase' => $fase])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function documento(int $idContractual, int $idDocumento, string $fase): ?array
    {
        foreach ($this->documentos($idContractual, $fase) as $documento) {
            if ((int) $documento['id'] === $idDocumento) {
                return $documento;
            }
        }

        return null;
    }

    public function novedadesPendientes(int $idContractual): int
    {
        $sql = "SELECT COUNT(*)
                FROM `ctt_contractual_novedades_contratacion` AS `n`
                    INNER JOIN `{$this->tablaEstados}` AS `e` ON (`e`.`codigo` = `n`.`estado`)
                WHERE `n`.`id_contractual` = :id_contractual AND `e`.`es_final` = 0";

        return (int) $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchColumn();
    }

    public function eventos(int $idContractual, int $limite): array
    {
        $sql = "SELECT `id`, `fecha`, `accion`, `resumen`, `usuario`
                FROM `{$this->tablaEventos}`
                WHERE `id_contractual` = :id_contractual
                ORDER BY `id` DESC
                LIMIT :limite";

        return $this->ejecutar($sql, [':id_contractual' => $idContractual, ':limite' => $limite])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cambiarEstado(int $idContractual, int $idDocumento, string $desde, string $hasta, ?string $observacion, int $idUser, array $evento): bool
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "UPDATE `{$this->tablaDocumentos}`
                    SET `estado` = :hasta, `observacion` = :observacion, `id_user_act` = :id_user
                    WHERE `id_contractual` = :id_contractual AND `id_documento` = :id_documento AND `estado` = :desde";
            $stmt = $this->ejecutar($sql, [
                ':hasta'          => $hasta,
                ':observacion'    => $observacion,
                ':id_user'        => $idUser,
                ':id_contractual' => $idContractual,
                ':id_documento'   => $idDocumento,
                ':desde'          => $desde,
            ]);

            if ($stmt->rowCount() !== 1) {
                $this->conexion->rollBack();
                return false;
            }

            $this->registrarEvento($idContractual, $evento, $idUser);
            $this->conexion->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function registrarVersion(int $idContractual, int $idDocumento, string $archivo, string $nombreArchivo, string $nota, int $idUser, array $actor, array $evento, string $origen = 'CARGA', bool $soloPrimera = false): int
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "SELECT `id` FROM `{$this->tablaDocumentos}` WHERE `id_contractual` = :id_contractual AND `id_documento` = :id_documento FOR UPDATE";
            $idChecklist = (int) $this->ejecutar($sql, [':id_contractual' => $idContractual, ':id_documento' => $idDocumento])->fetchColumn();
            if ($idChecklist === 0) {
                $this->conexion->rollBack();
                return 0;
            }

            $sql = "SELECT COALESCE(MAX(`version`), 0) + 1 FROM `{$this->tablaVersiones}` WHERE `id_documento_contractual` = :id_checklist";
            $version = (int) $this->ejecutar($sql, [':id_checklist' => $idChecklist])->fetchColumn();
            if ($soloPrimera && $version > 1) {
                $this->conexion->rollBack();
                return 0;
            }

            $sql = "INSERT INTO `{$this->tablaVersiones}` (`id_documento_contractual`, `version`, `origen`, `archivo`, `nombre_archivo`, `nota`, `id_user_reg`, `usuario`, `ip`)
                    VALUES (:id_checklist, :version, :origen, :archivo, :nombre_archivo, :nota, :id_user, :usuario, :ip)";
            $this->ejecutar($sql, [
                ':id_checklist'   => $idChecklist,
                ':version'        => $version,
                ':origen'         => $origen,
                ':archivo'        => $archivo,
                ':nombre_archivo' => $nombreArchivo,
                ':nota'           => $nota,
                ':id_user'        => $idUser,
                ':usuario'        => (string) $actor['usuario'],
                ':ip'             => (string) $actor['ip'],
            ]);

            $sql = "UPDATE `{$this->tablaDocumentos}` SET `archivo` = :archivo, `nombre_archivo` = :nombre_archivo, `id_user_act` = :id_user WHERE `id` = :id";
            $this->ejecutar($sql, [':archivo' => $archivo, ':nombre_archivo' => $nombreArchivo, ':id_user' => $idUser, ':id' => $idChecklist]);

            $evento['resumen']           = str_replace('{version}', (string) $version, (string) $evento['resumen']);
            $evento['cambios']['version'] = $version;
            $this->registrarEvento($idContractual, $evento, $idUser);
            $this->conexion->commit();

            return $version;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function plantillaDelPaquete(int $idContractual, int $idDocumento): ?array
    {
        $sql = "SELECT `p`.`id`, `p`.`plantilla_archivo`
                FROM `{$this->tabla}` AS `cc`
                    INNER JOIN `{$this->tablaExpedientes}` AS `x` ON (`x`.`id` = `cc`.`id_expediente`)
                    INNER JOIN `{$this->tablaPaquete}` AS `p` ON (`p`.`id_modalidad` = `x`.`id_modalidad`)
                WHERE `cc`.`id` = :id_contractual AND `p`.`id_documento` = :id_documento AND `p`.`plantilla_archivo` IS NOT NULL";

        $fila = $this->ejecutar($sql, [':id_contractual' => $idContractual, ':id_documento' => $idDocumento])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function paresDelPaquete(int $idPaquete): array
    {
        $sql = "SELECT `tag`, `texto_ejemplo` FROM `ctt_paquete_documento_variables_contratacion_configuracion` WHERE `id_paquete_documento` = :id ORDER BY `orden`, `id`";

        return $this->ejecutar($sql, [':id' => $idPaquete])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function versiones(int $idContractual, int $idDocumento): array
    {
        $sql = "SELECT `v`.`version`, `v`.`origen`, `v`.`nombre_archivo`, `v`.`nota`, `v`.`usuario`, `v`.`fec_reg`
                FROM `{$this->tablaVersiones}` AS `v`
                    INNER JOIN `{$this->tablaDocumentos}` AS `k` ON (`k`.`id` = `v`.`id_documento_contractual`)
                WHERE `k`.`id_contractual` = :id_contractual AND `k`.`id_documento` = :id_documento
                ORDER BY `v`.`version` DESC";

        return $this->ejecutar($sql, [':id_contractual' => $idContractual, ':id_documento' => $idDocumento])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function version(int $idContractual, int $idDocumento, int $version): ?array
    {
        $sql = "SELECT `v`.`version`, `v`.`origen`, `v`.`nota`, `v`.`archivo`, `v`.`nombre_archivo`
                FROM `{$this->tablaVersiones}` AS `v`
                    INNER JOIN `{$this->tablaDocumentos}` AS `k` ON (`k`.`id` = `v`.`id_documento_contractual`)
                WHERE `k`.`id_contractual` = :id_contractual AND `k`.`id_documento` = :id_documento AND `v`.`version` = :version";

        $fila = $this->ejecutar($sql, [':id_contractual' => $idContractual, ':id_documento' => $idDocumento, ':version' => $version])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function cambiarEtapa(int $idContractual, string $desde, string $hasta, int $idUser, array $evento, ?array $siguiente = null): bool
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "UPDATE `{$this->tabla}`
                    SET `etapa` = :hasta, `fec_etapa` = NOW(), `id_user_act` = :id_user
                    WHERE `id` = :id AND `etapa` = :desde";
            $stmt = $this->ejecutar($sql, [':hasta' => $hasta, ':id_user' => $idUser, ':id' => $idContractual, ':desde' => $desde]);

            if ($stmt->rowCount() !== 1) {
                $this->conexion->rollBack();
                return false;
            }

            $this->registrarEvento($idContractual, $evento, $idUser);

            if ($siguiente !== null) {
                $sql = "INSERT IGNORE INTO `{$this->tabla}` (`id_expediente`, `id_emision`, `id_contrato`, `fase`, `etapa`, `numero_contrato`, `id_user_reg`)
                        SELECT `id_expediente`, `id_emision`, `id_contrato`, :fase, 'ACTIVA', `numero_contrato`, :id_user
                        FROM `{$this->tabla}` WHERE `id` = :id";
                $creado = $this->ejecutar($sql, [':fase' => (string) $siguiente['fase'], ':id_user' => $idUser, ':id' => $idContractual]);
                if ($creado->rowCount() === 1) {
                    $this->registrarEvento((int) $this->conexion->lastInsertId(), [
                        'accion'  => 'ENVIO',
                        'resumen' => (string) $siguiente['resumen'],
                        'cambios' => ['desde' => $idContractual],
                        'usuario' => (string) $evento['usuario'],
                        'ip'      => (string) $evento['ip'],
                    ], $idUser);
                }
            }

            $this->conexion->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function idEnFase(int $idContractual, string $fase): int
    {
        $sql = "SELECT `s`.`id` FROM `{$this->tabla}` AS `s`
                    INNER JOIN `{$this->tabla}` AS `c` ON (`c`.`id_contrato` = `s`.`id_contrato`)
                WHERE `c`.`id` = :id AND `s`.`fase` = :fase";

        return (int) $this->ejecutar($sql, [':id' => $idContractual, ':fase' => $fase])->fetchColumn();
    }

    public function ultimaDevolucion(int $idContractual): ?array
    {
        $sql = "SELECT `cambios`, `usuario`, `fecha`
                FROM `{$this->tablaEventos}`
                WHERE `id_contractual` = :id_contractual AND `accion` = 'DEVOLUCION'
                ORDER BY `id` DESC
                LIMIT 1";

        $fila = $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function registrarEvento(int $idContractual, array $evento, int $idUser): void
    {
        $sql = "INSERT INTO `{$this->tablaEventos}` (`id_contractual`, `id_expediente`, `accion`, `resumen`, `cambios`, `id_usuario`, `usuario`, `ip`)
                SELECT :id_contractual, `id_expediente`, :accion, :resumen, :cambios, :id_usuario, :usuario, :ip
                FROM `{$this->tabla}` WHERE `id` = :id";

        $this->ejecutar($sql, [
            ':id_contractual' => $idContractual,
            ':accion'         => (string) $evento['accion'],
            ':resumen'        => (string) $evento['resumen'],
            ':cambios'        => json_encode($evento['cambios'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':id_usuario'     => $idUser,
            ':usuario'        => (string) $evento['usuario'],
            ':ip'             => (string) $evento['ip'],
            ':id'             => $idContractual,
        ]);
    }

    private function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = $this->conexion->prepare($sql);

        foreach ($parametros as $clave => $valor) {
            if ($valor === null) {
                $stmt->bindValue($clave, null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue($clave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tablaDocumentos}.");
        }

        return $stmt;
    }
}
