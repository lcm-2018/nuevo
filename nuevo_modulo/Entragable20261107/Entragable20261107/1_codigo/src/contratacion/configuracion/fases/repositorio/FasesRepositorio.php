<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Fases\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class FasesRepositorio
{
    /** @var string */
    private $tabla = 'ctt_fases_contratacion_configuracion';
    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function listar(int $idVigencia): array
    {
        $sql = "SELECT
                    (SELECT COUNT(DISTINCT `p`.`id_documento`)
                       FROM `ctt_paquete_documentos_contratacion_configuracion` AS `p`
                           INNER JOIN `ctt_documentos_contratacion_configuracion` AS `dp` ON (`dp`.`id` = `p`.`id_documento`)
                           INNER JOIN `ctt_modalidades_contratacion_configuracion` AS `m` ON (`m`.`id` = `p`.`id_modalidad` AND `m`.`estado` = 1)
                           INNER JOIN `ctt_esquemas_contratacion_configuracion` AS `e` ON (`e`.`id` = `m`.`id_esquema` AND `e`.`estado` = 1 AND `e`.`id_vigencia` = :id_vigencia)
                      WHERE `dp`.`id_fase` = `f`.`id`) AS `en_uso`,
                    `f`.`id`,
                    `f`.`codigo`,
                    `f`.`nombre`,
                    `f`.`orden`,
                    `f`.`estado`,
                    `f`.`fec_reg`,
                    `f`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`,
                    (SELECT COUNT(*) FROM `ctt_documentos_contratacion_configuracion` AS `d` WHERE `d`.`id_fase` = `f`.`id`) AS `documentos`
                FROM `{$this->tabla}` AS `f`
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`f`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`f`.`id_user_act` = `ua`.`id_usuario`)
                ORDER BY `f`.`orden`, `f`.`codigo`";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarActivas(): array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`
                FROM `{$this->tabla}`
                WHERE `estado` = 1
                ORDER BY `orden`, `codigo`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function estaActiva(int $id): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `id` = :id AND `estado` = 1";

        return (int) $this->ejecutar($sql, [':id' => $id])->fetchColumn() > 0;
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`, `orden`, `estado`
                FROM `{$this->tabla}`
                WHERE `id` = :id";

        $fase = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $fase ?: null;
    }

    public function existeCodigo(string $codigo, int $excluirId = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `codigo` = :codigo AND `id` <> :id";

        return (int) $this->ejecutar($sql, [':codigo' => $codigo, ':id' => $excluirId])->fetchColumn() > 0;
    }

    public function insertar(array $fase, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`codigo`, `nombre`, `orden`, `id_user_reg`)
                VALUES (:codigo, :nombre, :orden, :id_user)";

        $this->ejecutar($sql, $this->parametros($fase) + [':id_user' => $idUser]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, array $fase, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `codigo` = :codigo, `nombre` = :nombre, `orden` = :orden, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, $this->parametros($fase) + [':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
    }

    public function cambiarEstado(int $id, int $estado, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}` SET `estado` = :estado, `id_user_act` = :id_user WHERE `id` = :id";

        return $this->ejecutar($sql, [':estado' => $estado, ':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
    }

    private function parametros(array $fase): array
    {
        return [
            ':codigo' => $fase['codigo'],
            ':nombre' => $fase['nombre'],
            ':orden'  => $fase['orden'],
        ];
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
