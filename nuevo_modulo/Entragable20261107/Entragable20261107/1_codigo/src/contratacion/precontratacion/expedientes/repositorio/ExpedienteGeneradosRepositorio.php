<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class ExpedienteGeneradosRepositorio
{
    /** @var string */
    private $tabla = 'ctt_expediente_generados_contratacion';
    /** @var string */
    private $tablaTraza = 'ctt_expediente_generados_trazabilidad_contratacion';
    /** @var string */
    private $tablaBloqueos = 'ctt_expediente_generados_bloqueos_contratacion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function vigente(int $idEmision, int $idContrato, string $tipo, int $idDocumento): ?array
    {
        $sql = "SELECT `id`, `id_emision`, `id_expediente`, `id_contrato`, `tipo`, `id_documento`, `nombre`, `archivo`, `faltantes`, `version`, `origen`
                FROM `{$this->tabla}`
                WHERE `id_emision` = :id_emision AND `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento AND `vigente` = 1";

        $fila = $this->ejecutar($sql, [':id_emision' => $idEmision, ':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function porVersion(int $idEmision, int $idContrato, string $tipo, int $idDocumento, int $version): ?array
    {
        $sql = "SELECT `id`, `id_emision`, `id_expediente`, `id_contrato`, `tipo`, `id_documento`, `nombre`, `archivo`, `faltantes`, `version`, `origen`, `vigente`
                FROM `{$this->tabla}`
                WHERE `id_emision` = :id_emision AND `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento AND `version` = :version";

        $fila = $this->ejecutar($sql, [':id_emision' => $idEmision, ':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento, ':version' => $version])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function versiones(int $idEmision, int $idContrato, string $tipo, int $idDocumento): array
    {
        $sql = "SELECT
                    `g`.`id`, `g`.`version`, `g`.`origen`, `g`.`vigente`, `g`.`fec_reg`,
                    `u`.`login` AS `usuario_reg`,
                    `t`.`accion`, `t`.`nota`, `t`.`cambios`, `t`.`usuario` AS `usuario_traza`,
                    `o`.`version` AS `version_origen`
                FROM `{$this->tabla}` AS `g`
                    LEFT JOIN `seg_usuarios_sistema` AS `u` ON (`u`.`id_usuario` = `g`.`id_user_reg`)
                    LEFT JOIN `{$this->tablaTraza}` AS `t` ON (`t`.`id_generado` = `g`.`id`)
                    LEFT JOIN `{$this->tabla}` AS `o` ON (`o`.`id` = `t`.`id_generado_origen`)
                WHERE `g`.`id_emision` = :id_emision AND `g`.`id_contrato` = :id_contrato AND `g`.`tipo` = :tipo AND `g`.`id_documento` = :id_documento
                ORDER BY `g`.`version` DESC";

        return $this->ejecutar($sql, [':id_emision' => $idEmision, ':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function tieneEdiciones(int $idEmision, int $idContrato): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}`
                WHERE `id_emision` = :id_emision AND `id_contrato` = :id_contrato AND `vigente` = 1 AND `origen` = 'EDICION'";

        return (int) $this->ejecutar($sql, [':id_emision' => $idEmision, ':id_contrato' => $idContrato])->fetchColumn() > 0;
    }

    public function bloqueosActivos(int $idContrato): array
    {
        $sql = "SELECT `tipo`, `id_documento`, `usuario`, `vence`
                FROM `{$this->tablaBloqueos}`
                WHERE `id_contrato` = :id_contrato AND `vence` > NOW()";

        return $this->ejecutar($sql, [':id_contrato' => $idContrato])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function tomarBloqueo(int $idContrato, string $tipo, int $idDocumento, int $idUsuario, string $usuario, string $token, int $minutos): ?array
    {
        $minutos = max(1, $minutos);
        $this->conexion->beginTransaction();

        try {
            $sql = "SELECT `id`, `id_usuario`, `usuario`, `token`, `vence`, (`vence` > NOW()) AS `activo`
                    FROM `{$this->tablaBloqueos}`
                    WHERE `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento
                    FOR UPDATE";
            $fila = $this->ejecutar($sql, [':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento])->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                $sql = "INSERT INTO `{$this->tablaBloqueos}` (`id_contrato`, `tipo`, `id_documento`, `id_usuario`, `usuario`, `token`, `vence`)
                        VALUES (:id_contrato, :tipo, :id_documento, :id_usuario, :usuario, :token, DATE_ADD(NOW(), INTERVAL :minutos MINUTE))";
                $this->ejecutar($sql, [':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento, ':id_usuario' => $idUsuario, ':usuario' => $usuario, ':token' => $token, ':minutos' => $minutos]);
                $this->conexion->commit();

                return null;
            }

            if ((int) $fila['activo'] === 1 && (string) $fila['token'] !== $token) {
                $this->conexion->commit();

                return ['usuario' => (string) $fila['usuario'], 'vence' => (string) $fila['vence']];
            }

            $sql = "UPDATE `{$this->tablaBloqueos}`
                    SET `id_usuario` = :id_usuario, `usuario` = :usuario, `token` = :token, `inicio` = NOW(), `vence` = DATE_ADD(NOW(), INTERVAL :minutos MINUTE)
                    WHERE `id` = :id";
            $this->ejecutar($sql, [':id_usuario' => $idUsuario, ':usuario' => $usuario, ':token' => $token, ':minutos' => $minutos, ':id' => (int) $fila['id']]);
            $this->conexion->commit();

            return null;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function renovarBloqueo(int $idContrato, string $tipo, int $idDocumento, int $idUsuario, string $token, int $minutos): bool
    {
        $minutos = max(1, $minutos);
        $parametros = [':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento, ':id_usuario' => $idUsuario, ':token' => $token];

        $sql = "UPDATE `{$this->tablaBloqueos}`
                SET `vence` = DATE_ADD(NOW(), INTERVAL :minutos MINUTE)
                WHERE `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento
                    AND `id_usuario` = :id_usuario AND `token` = :token AND `vence` > NOW()";
        $this->ejecutar($sql, $parametros + [':minutos' => $minutos]);

        $sql = "SELECT COUNT(*) FROM `{$this->tablaBloqueos}`
                WHERE `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento
                    AND `id_usuario` = :id_usuario AND `token` = :token AND `vence` > NOW()";

        return (int) $this->ejecutar($sql, $parametros)->fetchColumn() === 1;
    }

    public function liberarBloqueo(int $idContrato, string $tipo, int $idDocumento, int $idUsuario, string $token): bool
    {
        $sql = "DELETE FROM `{$this->tablaBloqueos}`
                WHERE `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento
                    AND `id_usuario` = :id_usuario AND `token` = :token";

        return $this->ejecutar($sql, [':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento, ':id_usuario' => $idUsuario, ':token' => $token])->rowCount() === 1;
    }

    public function forzarLiberacion(int $idContrato, string $tipo, int $idDocumento): ?string
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "SELECT `usuario` FROM `{$this->tablaBloqueos}`
                    WHERE `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento AND `vence` > NOW()
                    FOR UPDATE";
            $usuario = $this->ejecutar($sql, [':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento])->fetchColumn();

            if ($usuario === false) {
                $this->conexion->commit();

                return null;
            }

            $sql = "DELETE FROM `{$this->tablaBloqueos}` WHERE `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento";
            $this->ejecutar($sql, [':id_contrato' => $idContrato, ':tipo' => $tipo, ':id_documento' => $idDocumento]);
            $this->conexion->commit();

            return (string) $usuario;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function registrarVersion(int $idVigente, int $idBase, string $archivo, array $faltantes, string $accion, string $nota, array $cambios, int $idUser, array $actor): int
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "SELECT `id_emision`, `id_expediente`, `id_contrato`, `tipo`, `id_documento`
                    FROM `{$this->tabla}` WHERE `id` = :id AND `vigente` = 1 FOR UPDATE";
            $actual = $this->ejecutar($sql, [':id' => $idVigente])->fetch(PDO::FETCH_ASSOC);
            if (!$actual) {
                $this->conexion->rollBack();

                return 0;
            }

            $sql = "SELECT COALESCE(MAX(`version`), 0) + 1 FROM `{$this->tabla}`
                    WHERE `id_emision` = :id_emision AND `id_contrato` = :id_contrato AND `tipo` = :tipo AND `id_documento` = :id_documento";
            $version = (int) $this->ejecutar($sql, [
                ':id_emision'   => (int) $actual['id_emision'],
                ':id_contrato'  => (int) $actual['id_contrato'],
                ':tipo'         => (string) $actual['tipo'],
                ':id_documento' => (int) $actual['id_documento'],
            ])->fetchColumn();

            $sql = "UPDATE `{$this->tabla}` SET `vigente` = 0 WHERE `id` = :id AND `vigente` = 1";
            if ($this->ejecutar($sql, [':id' => $idVigente])->rowCount() !== 1) {
                $this->conexion->rollBack();

                return 0;
            }

            $sql = "INSERT INTO `{$this->tabla}`
                        (`id_emision`, `id_expediente`, `id_contrato`, `tipo`, `id_documento`, `nombre`, `archivo`, `valores`, `faltantes`, `version`, `origen`, `vigente`, `id_user_reg`)
                    SELECT `id_emision`, `id_expediente`, `id_contrato`, `tipo`, `id_documento`, `nombre`, :archivo, `valores`, :faltantes, :version, 'EDICION', 1, :id_user
                    FROM `{$this->tabla}` WHERE `id` = :id";
            $this->ejecutar($sql, [
                ':archivo'   => $archivo,
                ':faltantes' => $this->json($faltantes),
                ':version'   => $version,
                ':id_user'   => $idUser,
                ':id'        => $idVigente,
            ]);
            $idNuevo = (int) $this->conexion->lastInsertId();

            $sql = "INSERT INTO `{$this->tablaTraza}`
                        (`id_expediente`, `id_contrato`, `tipo`, `id_documento`, `id_generado`, `id_generado_origen`, `version`, `accion`, `nota`, `cambios`, `id_user_reg`, `usuario`, `ip`)
                    VALUES
                        (:id_expediente, :id_contrato, :tipo, :id_documento, :id_generado, :id_origen, :version, :accion, :nota, :cambios, :id_user, :usuario, :ip)";
            $this->ejecutar($sql, [
                ':id_expediente' => (int) $actual['id_expediente'],
                ':id_contrato'   => (int) $actual['id_contrato'],
                ':tipo'          => (string) $actual['tipo'],
                ':id_documento'  => (int) $actual['id_documento'],
                ':id_generado'   => $idNuevo,
                ':id_origen'     => $idBase,
                ':version'       => $version,
                ':accion'        => $accion,
                ':nota'          => $nota,
                ':cambios'       => $this->json($cambios),
                ':id_user'       => $idUser,
                ':usuario'       => (string) $actor['usuario'],
                ':ip'            => (string) $actor['ip'],
            ]);

            $this->conexion->commit();

            return $idNuevo;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    private function json(array $datos): string
    {
        $json = json_encode($datos === [] ? new \stdClass() : $datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('No se pudo codificar el JSON.');
        }

        return $json;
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
