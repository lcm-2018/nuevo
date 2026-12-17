<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Novedades\Repositorio;

use PDO;
use PDOStatement;
use Throwable;

class NovedadesRepositorio
{
    /** @var string */
    private $tabla = 'ctt_contractual_novedades_contratacion';
    /** @var string */
    private $tablaTipos = 'ctt_contractual_tipos_novedad_contratacion';
    /** @var string */
    private $tablaVersiones = 'ctt_contractual_novedades_versiones_contratacion';
    /** @var string */
    private $tablaContratos = 'ctt_contractual_contratos_contratacion';
    /** @var string */
    private $tablaEventos = 'ctt_contractual_eventos_contratacion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function tipos(): array
    {
        $sql = "SELECT `t`.`id`, `t`.`codigo`, `t`.`nombre`, `t`.`descripcion`, `t`.`pide_prorroga`, `t`.`pide_adicion`, `t`.`clase`, `t`.`id_documento`
                FROM `{$this->tablaTipos}` AS `t`
                WHERE `t`.`estado` = 1
                ORDER BY `t`.`orden`, `t`.`id`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function documentoDelTipo(int $idTipo): int
    {
        $sql = "SELECT `id_documento` FROM `{$this->tablaTipos}` WHERE `id` = :id";

        return (int) $this->ejecutar($sql, [':id' => $idTipo])->fetchColumn();
    }

    public function tipo(int $id): ?array
    {
        foreach ($this->tipos() as $tipo) {
            if ((int) $tipo['id'] === $id) {
                return $tipo;
            }
        }

        return null;
    }

    public function listar(int $idContractual): array
    {
        $sql = "SELECT `n`.`id`, `n`.`numero`, `n`.`codigo`, `n`.`id_tipo`, `t`.`nombre` AS `tipo`, `t`.`codigo` AS `tipo_codigo`,
                       `t`.`clase`, `n`.`fecha_inicio`, `n`.`fecha_fin`, `n`.`fecha_evento`, `n`.`id_novedad_ref`, `r`.`codigo` AS `codigo_ref`,
                       `n`.`nit_cesionario`, `n`.`nombre_cesionario`, `n`.`tipo_cierre`, `n`.`valor_favor_entidad`, `n`.`valor_favor_contratista`, `n`.`avance`,
                       `n`.`prorroga_meses`, `n`.`valor_adicional`, `n`.`justificacion`, `n`.`estado`, `n`.`observacion`,
                       `n`.`archivo`, `n`.`nombre_archivo`, `n`.`fec_reg`, `n`.`fec_act`, `ua`.`login` AS `usuario_act`, `ur`.`login` AS `usuario_reg`,
                       (SELECT COALESCE(MAX(`v`.`version`), 0) FROM `{$this->tablaVersiones}` AS `v` WHERE `v`.`id_novedad` = `n`.`id`) AS `version_actual`
                FROM `{$this->tabla}` AS `n`
                    INNER JOIN `{$this->tablaTipos}` AS `t` ON (`t`.`id` = `n`.`id_tipo`)
                    LEFT JOIN `{$this->tabla}` AS `r` ON (`r`.`id` = `n`.`id_novedad_ref`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`ua`.`id_usuario` = `n`.`id_user_act`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ur` ON (`ur`.`id_usuario` = `n`.`id_user_reg`)
                WHERE `n`.`id_contractual` = :id_contractual
                ORDER BY `n`.`numero` DESC";

        return $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtener(int $idContractual, int $idNovedad): ?array
    {
        foreach ($this->listar($idContractual) as $novedad) {
            if ((int) $novedad['id'] === $idNovedad) {
                return $novedad;
            }
        }

        return null;
    }

    public function suspensiones(int $idContractual): array
    {
        $sql = "SELECT `n`.`id`, `n`.`codigo`, `n`.`fecha_inicio`, `n`.`fecha_fin`, `n`.`estado`
                FROM `{$this->tabla}` AS `n`
                    INNER JOIN `{$this->tablaTipos}` AS `t` ON (`t`.`id` = `n`.`id_tipo`)
                WHERE `n`.`id_contractual` = :id_contractual AND `t`.`clase` = 'SUSPENSION' AND `n`.`estado` <> 'NO_APLICA'
                ORDER BY `n`.`fecha_inicio`";

        return $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function informes(int $idContractual): array
    {
        $sql = "SELECT `n`.`id`, `n`.`codigo`, `n`.`fecha_inicio`, `n`.`fecha_fin`, `n`.`estado`
                FROM `{$this->tabla}` AS `n`
                    INNER JOIN `{$this->tablaTipos}` AS `t` ON (`t`.`id` = `n`.`id_tipo`)
                WHERE `n`.`id_contractual` = :id_contractual AND `t`.`clase` = 'INFORME' AND `n`.`estado` <> 'NO_APLICA'
                ORDER BY `n`.`fecha_inicio`";

        return $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function tieneReinicio(int $idSuspension): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `id_novedad_ref` = :id AND `estado` <> 'NO_APLICA'";

        return (int) $this->ejecutar($sql, [':id' => $idSuspension])->fetchColumn() > 0;
    }

    public function existeClase(int $idContractual, string $clase): bool
    {
        $sql = "SELECT COUNT(*)
                FROM `{$this->tabla}` AS `n`
                    INNER JOIN `{$this->tablaTipos}` AS `t` ON (`t`.`id` = `n`.`id_tipo`)
                WHERE `n`.`id_contractual` = :id_contractual AND `t`.`clase` = :clase AND `n`.`estado` <> 'NO_APLICA'";

        return (int) $this->ejecutar($sql, [':id_contractual' => $idContractual, ':clase' => $clase])->fetchColumn() > 0;
    }

    private function contratoActivoBloqueado(int $idContractual): bool
    {
        $sql = "SELECT `etapa` FROM `ctt_contractual_contratos_contratacion` WHERE `id` = :id FOR UPDATE";

        return (string) $this->ejecutar($sql, [':id' => $idContractual])->fetchColumn() === 'ACTIVA';
    }

    public function bloquearRadicacion(int $idContractual): bool
    {
        $sql = 'SELECT GET_LOCK(:nombre, 10)';

        return (int) $this->ejecutar($sql, [':nombre' => 'novedad_contrato_' . $idContractual])->fetchColumn() === 1;
    }

    public function liberarRadicacion(int $idContractual): void
    {
        $this->ejecutar('SELECT RELEASE_LOCK(:nombre)', [':nombre' => 'novedad_contrato_' . $idContractual])->fetchColumn();
    }

    public function siguienteNumero(int $idContractual): int
    {
        $sql = "SELECT COALESCE(MAX(`numero`), 0) + 1 FROM `{$this->tabla}` WHERE `id_contractual` = :id_contractual";

        return (int) $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchColumn();
    }

    public function crear(array $novedad, array $evento): int
    {
        $this->conexion->beginTransaction();

        try {
            if (!$this->contratoActivoBloqueado((int) $novedad['id_contractual'])) {
                $this->conexion->rollBack();
                return 0;
            }

            $sql = "INSERT INTO `{$this->tabla}`
                        (`id_contractual`, `id_tipo`, `numero`, `codigo`, `prorroga_meses`, `valor_adicional`, `justificacion`, `estado`, `archivo`, `nombre_archivo`,
                         `fecha_inicio`, `fecha_fin`, `fecha_evento`, `id_novedad_ref`, `nit_cesionario`, `nombre_cesionario`, `tipo_cierre`, `valor_favor_entidad`, `valor_favor_contratista`, `avance`, `id_user_reg`)
                    VALUES (:id_contractual, :id_tipo, :numero, :codigo, :prorroga, :valor, :justificacion, 'PENDIENTE', :archivo, :nombre_archivo,
                         :fecha_inicio, :fecha_fin, :fecha_evento, :id_novedad_ref, :nit_cesionario, :nombre_cesionario, :tipo_cierre, :valor_entidad, :valor_contratista, :avance, :id_user)";
            $this->ejecutar($sql, [
                ':id_contractual' => (int) $novedad['id_contractual'],
                ':id_tipo'        => (int) $novedad['id_tipo'],
                ':numero'         => (int) $novedad['numero'],
                ':codigo'         => (string) $novedad['codigo'],
                ':prorroga'       => $novedad['prorroga_meses'],
                ':valor'          => $novedad['valor_adicional'],
                ':justificacion'  => (string) $novedad['justificacion'],
                ':archivo'        => (string) $novedad['archivo'],
                ':nombre_archivo' => (string) $novedad['nombre_archivo'],
                ':fecha_inicio'   => $novedad['campos']['fecha_inicio'],
                ':fecha_fin'      => $novedad['campos']['fecha_fin'],
                ':fecha_evento'   => $novedad['campos']['fecha_evento'],
                ':id_novedad_ref' => $novedad['campos']['id_novedad_ref'],
                ':nit_cesionario' => $novedad['campos']['nit_cesionario'],
                ':nombre_cesionario' => $novedad['campos']['nombre_cesionario'],
                ':tipo_cierre'    => $novedad['campos']['tipo_cierre'],
                ':valor_entidad'  => $novedad['campos']['valor_favor_entidad'],
                ':valor_contratista' => $novedad['campos']['valor_favor_contratista'],
                ':avance'         => $novedad['campos']['avance'],
                ':id_user'        => (int) $novedad['id_user'],
            ]);
            $idNovedad = (int) $this->conexion->lastInsertId();

            $this->insertarVersion($idNovedad, 1, 'GENERADO', (string) $novedad['archivo'], (string) $novedad['nombre_archivo'], (string) $novedad['nota'], (int) $novedad['id_user'], (array) $novedad['actor']);

            $evento['cambios']['id_novedad'] = $idNovedad;
            $this->registrarEvento((int) $novedad['id_contractual'], $evento, (int) $novedad['id_user']);
            $this->conexion->commit();

            return $idNovedad;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function registrarVersion(int $idContractual, int $idNovedad, string $archivo, string $nombreArchivo, string $nota, string $origen, int $idUser, array $actor, array $evento, ?int $versionBase = null): int
    {
        $this->conexion->beginTransaction();

        try {
            if (!$this->contratoActivoBloqueado($idContractual)) {
                $this->conexion->rollBack();
                return 0;
            }

            $sql = "SELECT `id` FROM `{$this->tabla}` WHERE `id` = :id AND `id_contractual` = :id_contractual FOR UPDATE";
            if ((int) $this->ejecutar($sql, [':id' => $idNovedad, ':id_contractual' => $idContractual])->fetchColumn() === 0) {
                $this->conexion->rollBack();
                return 0;
            }

            $sql     = "SELECT COALESCE(MAX(`version`), 0) + 1 FROM `{$this->tablaVersiones}` WHERE `id_novedad` = :id";
            $version = (int) $this->ejecutar($sql, [':id' => $idNovedad])->fetchColumn();
            if ($versionBase !== null && $version - 1 !== $versionBase) {
                $this->conexion->rollBack();
                return -1;
            }
            $this->insertarVersion($idNovedad, $version, $origen, $archivo, $nombreArchivo, $nota, $idUser, $actor);

            $sql = "UPDATE `{$this->tabla}` SET `archivo` = :archivo, `nombre_archivo` = :nombre_archivo, `id_user_act` = :id_user WHERE `id` = :id";
            $this->ejecutar($sql, [':archivo' => $archivo, ':nombre_archivo' => $nombreArchivo, ':id_user' => $idUser, ':id' => $idNovedad]);

            $evento['resumen']            = str_replace('{version}', (string) $version, (string) $evento['resumen']);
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

    public function versiones(int $idNovedad): array
    {
        $sql = "SELECT `version`, `origen`, `archivo`, `nombre_archivo`, `nota`, `usuario`, `fec_reg`
                FROM `{$this->tablaVersiones}`
                WHERE `id_novedad` = :id
                ORDER BY `version` DESC";

        return $this->ejecutar($sql, [':id' => $idNovedad])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function version(int $idNovedad, int $version): ?array
    {
        $sql = "SELECT `version`, `origen`, `archivo`, `nombre_archivo`, `nota`
                FROM `{$this->tablaVersiones}`
                WHERE `id_novedad` = :id AND `version` = :version";

        $fila = $this->ejecutar($sql, [':id' => $idNovedad, ':version' => $version])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function cambiarEstado(int $idContractual, int $idNovedad, string $desde, string $hasta, ?string $observacion, int $idUser, array $evento): bool
    {
        $this->conexion->beginTransaction();

        try {
            if (!$this->contratoActivoBloqueado($idContractual)) {
                $this->conexion->rollBack();
                return false;
            }

            $sql = "UPDATE `{$this->tabla}`
                    SET `estado` = :hasta, `observacion` = :observacion, `id_user_act` = :id_user
                    WHERE `id` = :id AND `id_contractual` = :id_contractual AND `estado` = :desde";
            $stmt = $this->ejecutar($sql, [':hasta' => $hasta, ':observacion' => $observacion, ':id_user' => $idUser, ':id' => $idNovedad, ':id_contractual' => $idContractual, ':desde' => $desde]);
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

    private function insertarVersion(int $idNovedad, int $version, string $origen, string $archivo, string $nombreArchivo, string $nota, int $idUser, array $actor): void
    {
        $sql = "INSERT INTO `{$this->tablaVersiones}` (`id_novedad`, `version`, `origen`, `archivo`, `nombre_archivo`, `nota`, `id_user_reg`, `usuario`, `ip`)
                VALUES (:id_novedad, :version, :origen, :archivo, :nombre_archivo, :nota, :id_user, :usuario, :ip)";
        $this->ejecutar($sql, [
            ':id_novedad'     => $idNovedad,
            ':version'        => $version,
            ':origen'         => $origen,
            ':archivo'        => $archivo,
            ':nombre_archivo' => $nombreArchivo,
            ':nota'           => $nota,
            ':id_user'        => $idUser,
            ':usuario'        => (string) $actor['usuario'],
            ':ip'             => (string) $actor['ip'],
        ]);
    }

    private function registrarEvento(int $idContractual, array $evento, int $idUser): void
    {
        $sql = "INSERT INTO `{$this->tablaEventos}` (`id_contractual`, `id_expediente`, `accion`, `resumen`, `cambios`, `id_usuario`, `usuario`, `ip`)
                SELECT :id_contractual, `id_expediente`, :accion, :resumen, :cambios, :id_usuario, :usuario, :ip
                FROM `{$this->tablaContratos}` WHERE `id` = :id";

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

        $stmt->execute();

        return $stmt;
    }
}
