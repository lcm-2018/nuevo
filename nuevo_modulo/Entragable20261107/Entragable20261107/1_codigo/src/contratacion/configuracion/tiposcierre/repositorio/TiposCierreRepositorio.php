<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposCierre\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class TiposCierreRepositorio
{
    /** @var string */
    private $tabla = 'ctt_contractual_tipos_cierre_contratacion';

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
                    `t`.`id`, `t`.`clase`, `t`.`codigo`, `t`.`nombre`, `t`.`orden`, `t`.`estado`, `t`.`fec_reg`, `t`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`, `ua`.`login` AS `usuario_act`
                FROM `{$this->tabla}` AS `t`
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`t`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`t`.`id_user_act` = `ua`.`id_usuario`)
                ORDER BY `t`.`clase`, `t`.`orden`, `t`.`id`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `id`, `clase`, `codigo`, `nombre`, `orden`, `estado` FROM `{$this->tabla}` WHERE `id` = :id";

        $tipo = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $tipo ?: null;
    }

    public function mapa(string $clase, bool $soloActivos): array
    {
        $sql = "SELECT `codigo`, `nombre` FROM `{$this->tabla}` WHERE `clase` = :clase" . ($soloActivos ? ' AND `estado` = 1' : '') . ' ORDER BY `orden`, `id`';

        return $this->ejecutar($sql, [':clase' => $clase])->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function existeNombre(string $clase, string $nombre, int $excluirId = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `clase` = :clase AND `nombre` = :nombre AND `id` <> :id";

        return (int) $this->ejecutar($sql, [':clase' => $clase, ':nombre' => $nombre, ':id' => $excluirId])->fetchColumn() > 0;
    }

    public function existeCodigo(string $clase, string $codigo): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `clase` = :clase AND `codigo` = :codigo";

        return (int) $this->ejecutar($sql, [':clase' => $clase, ':codigo' => $codigo])->fetchColumn() > 0;
    }

    public function activosDeClase(string $clase): int
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `clase` = :clase AND `estado` = 1";

        return (int) $this->ejecutar($sql, [':clase' => $clase])->fetchColumn();
    }

    public function siguienteOrden(string $clase): int
    {
        $sql = "SELECT COALESCE(MAX(`orden`), 0) + 1 FROM `{$this->tabla}` WHERE `clase` = :clase";

        return (int) $this->ejecutar($sql, [':clase' => $clase])->fetchColumn();
    }

    public function insertar(array $datos, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`clase`, `codigo`, `nombre`, `orden`, `id_user_reg`)
                VALUES (:clase, :codigo, :nombre, :orden, :id_user)";

        $this->ejecutar($sql, [
            ':clase'   => $datos['clase'],
            ':codigo'  => $datos['codigo'],
            ':nombre'  => $datos['nombre'],
            ':orden'   => $datos['orden'],
            ':id_user' => $idUser,
        ]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}` SET `nombre` = :nombre, `id_user_act` = :id_user WHERE `id` = :id";

        return $this->ejecutar($sql, [':nombre' => $nombre, ':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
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
            if ($valor === null) {
                $stmt->bindValue($clave, null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue($clave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tabla}.");
        }

        return $stmt;
    }
}
