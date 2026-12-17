<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Pagos\Repositorio;

use PDO;
use PDOStatement;
use Throwable;

class PagosRepositorio
{
    /** @var string */
    private $tabla = 'ctt_contractual_pagos_contratacion';
    /** @var string */
    private $tablaNovedades = 'ctt_contractual_novedades_contratacion';
    /** @var string */
    private $tablaTipos = 'ctt_contractual_tipos_novedad_contratacion';
    /** @var string */
    private $tablaEventos = 'ctt_contractual_eventos_contratacion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function listar(int $idContractual): array
    {
        $sql = "SELECT `p`.`id`, `p`.`numero_cuota`, `p`.`valor`, `p`.`fecha_prevista`, `p`.`estado`, `p`.`id_informe`,
                       `n`.`codigo` AS `codigo_informe`, `n`.`fecha_inicio` AS `informe_desde`, `n`.`fecha_fin` AS `informe_hasta`,
                       `p`.`fecha_certificacion`, `p`.`observacion`, `p`.`fecha_pago`, `p`.`valor_pagado`, `p`.`referencia_pago`,
                       `p`.`fec_reg`, `p`.`fec_act`, `ua`.`login` AS `usuario_act`, `ur`.`login` AS `usuario_reg`
                FROM `{$this->tabla}` AS `p`
                    LEFT JOIN `{$this->tablaNovedades}` AS `n` ON (`n`.`id` = `p`.`id_informe`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`ua`.`id_usuario` = `p`.`id_user_act`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ur` ON (`ur`.`id_usuario` = `p`.`id_user_reg`)
                WHERE `p`.`id_contractual` = :id_contractual
                ORDER BY `p`.`numero_cuota`";

        return $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtener(int $idContractual, int $id): ?array
    {
        $sql = "SELECT `id`, `numero_cuota`, `valor`, `fecha_prevista`, `estado`, `id_informe`
                FROM `{$this->tabla}` WHERE `id` = :id AND `id_contractual` = :id_contractual";

        $fila = $this->ejecutar($sql, [':id' => $id, ':id_contractual' => $idContractual])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function informesDisponibles(int $idContractual): array
    {
        $sql = "SELECT `n`.`id`, `n`.`codigo`, `n`.`fecha_inicio`, `n`.`fecha_fin`, `n`.`avance`
                FROM `{$this->tablaNovedades}` AS `n`
                    INNER JOIN `{$this->tablaTipos}` AS `t` ON (`t`.`id` = `n`.`id_tipo`)
                WHERE `n`.`id_contractual` = :id_contractual AND `t`.`clase` = 'INFORME' AND `n`.`estado` = 'APROBADO'
                  AND NOT EXISTS (SELECT 1 FROM `{$this->tabla}` AS `p` WHERE `p`.`id_informe` = `n`.`id`)
                ORDER BY `n`.`fecha_inicio`, `n`.`id`";

        return $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function informeDisponible(int $idContractual, int $idInforme): bool
    {
        foreach ($this->informesDisponibles($idContractual) as $informe) {
            if ((int) $informe['id'] === $idInforme) {
                return true;
            }
        }

        return false;
    }

    public function hayCuotasCerradas(int $idContractual): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `id_contractual` = :id_contractual AND `estado` <> 'PENDIENTE'";

        return (int) $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchColumn() > 0;
    }

    public function pendientesAnteriores(int $idContractual, int $numeroCuota): int
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `id_contractual` = :id_contractual AND `numero_cuota` < :numero AND `estado` = 'PENDIENTE'";

        return (int) $this->ejecutar($sql, [':id_contractual' => $idContractual, ':numero' => $numeroCuota])->fetchColumn();
    }

    public function sumaValores(int $idContractual, int $excluirId): string
    {
        $sql = "SELECT COALESCE(SUM(`valor`), 0) FROM `{$this->tabla}` WHERE `id_contractual` = :id_contractual AND `id` <> :id";

        return (string) $this->ejecutar($sql, [':id_contractual' => $idContractual, ':id' => $excluirId])->fetchColumn();
    }

    public function totalPagado(int $idContractual): string
    {
        $sql = "SELECT COALESCE(SUM(`valor_pagado`), 0) FROM `{$this->tabla}` WHERE `id_contractual` = :id_contractual AND `estado` = 'PAGADA'";

        return (string) $this->ejecutar($sql, [':id_contractual' => $idContractual])->fetchColumn();
    }

    private function bloquearActivo(int $idContractual): bool
    {
        $sql = "SELECT `etapa` FROM `ctt_contractual_contratos_contratacion` WHERE `id` = :id FOR UPDATE";

        return (string) $this->ejecutar($sql, [':id' => $idContractual])->fetchColumn() === 'ACTIVA';
    }

    public function reemplazarCalendario(int $idContractual, array $cuotas, int $idUser, array $evento): bool
    {
        $this->conexion->beginTransaction();

        try {
            if (!$this->bloquearActivo($idContractual) || $this->hayCuotasCerradas($idContractual)) {
                $this->conexion->rollBack();
                return false;
            }

            $this->ejecutar("DELETE FROM `{$this->tabla}` WHERE `id_contractual` = :id_contractual AND `estado` = 'PENDIENTE'", [':id_contractual' => $idContractual]);

            $sql = "INSERT INTO `{$this->tabla}` (`id_contractual`, `numero_cuota`, `valor`, `fecha_prevista`, `id_user_reg`)
                    VALUES (:id_contractual, :numero, :valor, :fecha, :id_user)";
            foreach ($cuotas as $cuota) {
                $this->ejecutar($sql, [
                    ':id_contractual' => $idContractual,
                    ':numero'         => (int) $cuota['numero'],
                    ':valor'          => (string) $cuota['valor'],
                    ':fecha'          => (string) $cuota['fecha'],
                    ':id_user'        => $idUser,
                ]);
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

    public function editar(int $idContractual, int $id, string $valor, string $fecha, int $idUser, array $evento, ?int $limite = null): bool
    {
        $previo = function () use ($idContractual, $id, $valor, $limite): bool {
            return $limite === null || (int) round((float) $this->sumaValores($idContractual, $id)) + (int) $valor <= $limite;
        };

        return $this->transicion(
            "UPDATE `{$this->tabla}` SET `valor` = :valor, `fecha_prevista` = :fecha, `id_user_act` = :id_user WHERE `id` = :id AND `id_contractual` = :id_contractual AND `estado` = 'PENDIENTE'",
            [':valor' => $valor, ':fecha' => $fecha, ':id_user' => $idUser, ':id' => $id, ':id_contractual' => $idContractual],
            $idContractual,
            $evento,
            $idUser,
            $previo
        );
    }

    public function certificar(int $idContractual, int $id, int $idInforme, ?string $observacion, int $idUser, array $evento): bool
    {
        $previo = function () use ($idContractual, $id, $idInforme): bool {
            $numero = (int) $this->ejecutar("SELECT `numero_cuota` FROM `{$this->tabla}` WHERE `id` = :id AND `id_contractual` = :id_contractual", [':id' => $id, ':id_contractual' => $idContractual])->fetchColumn();

            return $numero > 0 && $this->informeDisponible($idContractual, $idInforme) && $this->pendientesAnteriores($idContractual, $numero) === 0;
        };

        return $this->transicion(
            "UPDATE `{$this->tabla}` SET `estado` = 'CERTIFICADA', `id_informe` = :informe, `fecha_certificacion` = NOW(), `observacion` = :observacion, `id_user_act` = :id_user
             WHERE `id` = :id AND `id_contractual` = :id_contractual AND `estado` = 'PENDIENTE'",
            [':informe' => $idInforme, ':observacion' => $observacion, ':id_user' => $idUser, ':id' => $id, ':id_contractual' => $idContractual],
            $idContractual,
            $evento,
            $idUser,
            $previo
        );
    }

    public function descertificar(int $idContractual, int $id, ?string $observacion, int $idUser, array $evento): bool
    {
        return $this->transicion(
            "UPDATE `{$this->tabla}` SET `estado` = 'PENDIENTE', `id_informe` = NULL, `fecha_certificacion` = NULL, `observacion` = :observacion, `id_user_act` = :id_user
             WHERE `id` = :id AND `id_contractual` = :id_contractual AND `estado` = 'CERTIFICADA'",
            [':observacion' => $observacion, ':id_user' => $idUser, ':id' => $id, ':id_contractual' => $idContractual],
            $idContractual,
            $evento,
            $idUser
        );
    }

    public function pagar(int $idContractual, int $id, string $fecha, string $valor, string $referencia, int $idUser, array $evento, ?int $limite = null): bool
    {
        $previo = function () use ($idContractual, $valor, $limite): bool {
            return $limite === null || (int) round((float) $this->totalPagado($idContractual)) + (int) $valor <= $limite;
        };

        return $this->transicion(
            "UPDATE `{$this->tabla}` SET `estado` = 'PAGADA', `fecha_pago` = :fecha, `valor_pagado` = :valor, `referencia_pago` = :referencia, `id_user_act` = :id_user
             WHERE `id` = :id AND `id_contractual` = :id_contractual AND `estado` = 'CERTIFICADA'",
            [':fecha' => $fecha, ':valor' => $valor, ':referencia' => $referencia, ':id_user' => $idUser, ':id' => $id, ':id_contractual' => $idContractual],
            $idContractual,
            $evento,
            $idUser,
            $previo
        );
    }

    private function transicion(string $sql, array $parametros, int $idContractual, array $evento, int $idUser, ?callable $previo = null): bool
    {
        $this->conexion->beginTransaction();

        try {
            if (!$this->bloquearActivo($idContractual) || ($previo !== null && !$previo())) {
                $this->conexion->rollBack();
                return false;
            }

            $stmt = $this->ejecutar($sql, $parametros);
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

    private function registrarEvento(int $idContractual, array $evento, int $idUser): void
    {
        $sql = "INSERT INTO `{$this->tablaEventos}` (`id_contractual`, `id_expediente`, `accion`, `resumen`, `cambios`, `id_usuario`, `usuario`, `ip`)
                SELECT :id_contractual, `id_expediente`, :accion, :resumen, :cambios, :id_usuario, :usuario, :ip
                FROM `ctt_contractual_contratos_contratacion` WHERE `id` = :id";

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
