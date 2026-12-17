<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Datos\Repositorio;

use PDO;
use PDOStatement;
use Throwable;

class DatosEjecucionRepositorio
{
    /** @var string */
    private $tabla = 'ctt_contractual_ejecucion_contratacion';
    /** @var string */
    private $tablaEventos = 'ctt_contractual_eventos_contratacion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function obtener(int $idContractual): ?array
    {
        $sql = "SELECT `e`.`id_contractual`, `e`.`fecha_inicio`, `e`.`plazo_meses`, `e`.`plazo_dias`, `e`.`fecha_terminacion`,
                       `e`.`valor_contrato`, `e`.`numero_cuotas`, `e`.`fec_reg`, `e`.`fec_act`,
                       `ur`.`login` AS `usuario_reg`, `ua`.`login` AS `usuario_act`
                FROM `{$this->tabla}` AS `e`
                    LEFT JOIN `seg_usuarios_sistema` AS `ur` ON (`ur`.`id_usuario` = `e`.`id_user_reg`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`ua`.`id_usuario` = `e`.`id_user_act`)
                WHERE `e`.`id_contractual` = :id";

        $fila = $this->ejecutar($sql, [':id' => $idContractual])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function deContrato(int $idContrato): ?array
    {
        $sql = "SELECT `e`.`fecha_inicio`, `e`.`plazo_meses`, `e`.`plazo_dias`, `e`.`fecha_terminacion`, `e`.`valor_contrato`, `e`.`numero_cuotas`
                FROM `{$this->tabla}` AS `e`
                    INNER JOIN `ctt_contractual_contratos_contratacion` AS `cc` ON (`cc`.`id` = `e`.`id_contractual` AND `cc`.`fase` = 'IV')
                WHERE `cc`.`id_contrato` = :id_contrato";

        $fila = $this->ejecutar($sql, [':id_contrato' => $idContrato])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function guardar(int $idContractual, array $datos, int $idUser, array $evento): void
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "INSERT INTO `{$this->tabla}`
                        (`id_contractual`, `fecha_inicio`, `plazo_meses`, `plazo_dias`, `fecha_terminacion`, `valor_contrato`, `numero_cuotas`, `id_user_reg`)
                    VALUES (:id_contractual, :fecha_inicio, :plazo_meses, :plazo_dias, :fecha_terminacion, :valor_contrato, :numero_cuotas, :id_user)
                    ON DUPLICATE KEY UPDATE
                        `fecha_inicio` = VALUES(`fecha_inicio`), `plazo_meses` = VALUES(`plazo_meses`), `plazo_dias` = VALUES(`plazo_dias`),
                        `fecha_terminacion` = VALUES(`fecha_terminacion`), `valor_contrato` = VALUES(`valor_contrato`),
                        `numero_cuotas` = VALUES(`numero_cuotas`), `id_user_act` = :id_user_act";
            $this->ejecutar($sql, [
                ':id_contractual'    => $idContractual,
                ':fecha_inicio'      => (string) $datos['fecha_inicio'],
                ':plazo_meses'       => (int) $datos['plazo_meses'],
                ':plazo_dias'        => (int) $datos['plazo_dias'],
                ':fecha_terminacion' => (string) $datos['fecha_terminacion'],
                ':valor_contrato'    => (string) $datos['valor_contrato'],
                ':numero_cuotas'     => (int) $datos['numero_cuotas'],
                ':id_user'           => $idUser,
                ':id_user_act'       => $idUser,
            ]);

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

            $this->conexion->commit();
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
