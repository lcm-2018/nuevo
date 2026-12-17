<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposServicio\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class TiposServicioRepositorio
{
    /** @var string */
    private $tabla = 'ctt_tipos_servicio_contratacion_configuracion';
    /** @var string */
    private $tablaPerfiles = 'ctt_perfiles_contratacion_configuracion';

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
                    `t`.`id`,
                    `t`.`codigo`,
                    `t`.`nombre`,
                    `t`.`estado`,
                    (SELECT COUNT(*) FROM `{$this->tablaPerfiles}` AS `p` WHERE `p`.`id_tipo_servicio` = `t`.`id`) AS `perfiles`
                FROM `{$this->tabla}` AS `t`
                ORDER BY `t`.`nombre`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activos(): array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`
                FROM `{$this->tabla}`
                WHERE `estado` = 1
                ORDER BY `nombre`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function estaActivo(int $id): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `id` = :id AND `estado` = 1";

        return (int) $this->ejecutar($sql, [':id' => $id])->fetchColumn() > 0;
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`, `estado` FROM `{$this->tabla}` WHERE `id` = :id";

        $tipo = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $tipo ?: null;
    }

    public function existeCodigo(string $codigo, int $excluirId = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `codigo` = :codigo AND `id` <> :id";

        return (int) $this->ejecutar($sql, [':codigo' => $codigo, ':id' => $excluirId])->fetchColumn() > 0;
    }

    public function insertar(string $codigo, string $nombre, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`codigo`, `nombre`, `id_user_reg`) VALUES (:codigo, :nombre, :id_user)";

        $this->ejecutar($sql, [':codigo' => $codigo, ':nombre' => $nombre, ':id_user' => $idUser]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, string $codigo, string $nombre, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `codigo` = :codigo, `nombre` = :nombre, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, [':codigo' => $codigo, ':nombre' => $nombre, ':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
    }

    public function cambiarEstado(int $id, int $estado, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}` SET `estado` = :estado, `id_user_act` = :id_user WHERE `id` = :id";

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
