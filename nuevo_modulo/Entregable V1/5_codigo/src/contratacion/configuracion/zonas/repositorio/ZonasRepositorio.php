<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Zonas\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class ZonasRepositorio
{
    /** @var string */
    private $tabla = 'ctt_zonas_contratacion_configuracion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function listar(): array
    {
        $sql = "SELECT
                    `z`.`id`,
                    `z`.`codigo`,
                    `z`.`descripcion`,
                    `z`.`estado`,
                    `z`.`fec_reg`,
                    `z`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`
                FROM `{$this->tabla}` AS `z`
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`z`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`z`.`id_user_act` = `ua`.`id_usuario`)
                ORDER BY `z`.`codigo`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarActivas(): array
    {
        $sql = "SELECT `id`, `codigo`, `descripcion`
                FROM `{$this->tabla}`
                WHERE `estado` = 1
                ORDER BY `codigo`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function estaActiva(int $id): bool
    {
        $sql = "SELECT COUNT(*)
                FROM `{$this->tabla}`
                WHERE `id` = :id AND `estado` = 1";

        return (int) $this->ejecutar($sql, [':id' => $id])->fetchColumn() > 0;
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `id`, `codigo`, `descripcion`, `estado`
                FROM `{$this->tabla}`
                WHERE `id` = :id";

        $zona = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $zona ?: null;
    }

    public function existeCodigo(string $codigo, int $excluirId = 0): bool
    {
        $sql = "SELECT COUNT(*)
                FROM `{$this->tabla}`
                WHERE `codigo` = :codigo AND `id` <> :id";

        return (int) $this->ejecutar($sql, [':codigo' => $codigo, ':id' => $excluirId])->fetchColumn() > 0;
    }

    public function insertar(string $codigo, string $descripcion, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`codigo`, `descripcion`, `id_user_reg`)
                VALUES (:codigo, :descripcion, :id_user)";

        $this->ejecutar($sql, [':codigo' => $codigo, ':descripcion' => $descripcion, ':id_user' => $idUser]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, string $codigo, string $descripcion, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `codigo` = :codigo, `descripcion` = :descripcion, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, [
            ':codigo'      => $codigo,
            ':descripcion' => $descripcion,
            ':id_user'     => $idUser,
            ':id'          => $id,
        ])->rowCount() > 0;
    }

    public function cambiarEstado(int $id, int $estado, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `estado` = :estado, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, [':estado' => $estado, ':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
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
