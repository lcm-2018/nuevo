<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Categorias\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class CategoriasRepositorio
{
    /** @var string */
    private $tabla = 'ctt_categorias_variables_contratacion_configuracion';
    /** @var string */
    private $tablaVariables = 'ctt_variables_contratacion_configuracion';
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
                    `c`.`id`,
                    `c`.`nombre`,
                    `c`.`descripcion`,
                    `c`.`estado`,
                    `c`.`fec_reg`,
                    `c`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`,
                    (SELECT COUNT(*) FROM `{$this->tablaVariables}` AS `v` WHERE `v`.`id_categoria` = `c`.`id`) AS `variables`,
                    (SELECT COUNT(*) FROM `{$this->tablaVariables}` AS `v` WHERE `v`.`id_categoria` = `c`.`id` AND `v`.`estado` = 1) AS `variables_activas`
                FROM `{$this->tabla}` AS `c`
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`c`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`c`.`id_user_act` = `ua`.`id_usuario`)
                ORDER BY `c`.`nombre`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarTodas(): array
    {
        $sql = "SELECT `id`, `nombre`, `estado`
                FROM `{$this->tabla}`
                ORDER BY `nombre`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarActivas(): array
    {
        $sql = "SELECT `id`, `nombre`
                FROM `{$this->tabla}`
                WHERE `estado` = 1
                ORDER BY `nombre`";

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
        $sql = "SELECT `id`, `nombre`, `descripcion`, `estado`
                FROM `{$this->tabla}`
                WHERE `id` = :id";

        $categoria = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $categoria ?: null;
    }

    public function existeNombre(string $nombre, int $excluirId = 0): bool
    {
        $sql = "SELECT COUNT(*)
                FROM `{$this->tabla}`
                WHERE `nombre` = :nombre AND `id` <> :id";

        return (int) $this->ejecutar($sql, [':nombre' => $nombre, ':id' => $excluirId])->fetchColumn() > 0;
    }

    public function insertar(string $nombre, ?string $descripcion, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`nombre`, `descripcion`, `id_user_reg`)
                VALUES (:nombre, :descripcion, :id_user)";

        $this->ejecutar($sql, [':nombre' => $nombre, ':descripcion' => $descripcion, ':id_user' => $idUser]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, ?string $descripcion, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `nombre` = :nombre, `descripcion` = :descripcion, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, [
            ':nombre'      => $nombre,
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
            $tipo = PDO::PARAM_STR;
            if (is_int($valor)) {
                $tipo = PDO::PARAM_INT;
            } elseif ($valor === null) {
                $tipo = PDO::PARAM_NULL;
            }
            $stmt->bindValue($clave, $valor, $tipo);
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tabla}.");
        }

        return $stmt;
    }
}
