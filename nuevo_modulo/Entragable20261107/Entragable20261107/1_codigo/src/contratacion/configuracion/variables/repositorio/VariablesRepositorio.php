<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Variables\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class VariablesRepositorio
{
    /** @var string */
    private $tabla = 'ctt_variables_contratacion_configuracion';
    /** @var string */
    private $tablaCategorias = 'ctt_categorias_variables_contratacion_configuracion';
    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function listar(): array
    {
        $sql = "SELECT `v`.`id`, `v`.`tag`, `v`.`descripcion`, `v`.`id_categoria`, `c`.`nombre` AS `categoria`, `v`.`origen`, `v`.`ambito`, `v`.`regla`, `v`.`tag_origen`, `v`.`opciones`, `v`.`tipo_dato`, `v`.`estado`, `v`.`fec_reg`, `v`.`fec_act`,
                       `ur`.`login` AS `usuario_reg`, `ua`.`login` AS `usuario_act`
                FROM `{$this->tabla}` AS `v`
                    INNER JOIN `{$this->tablaCategorias}` AS `c` ON (`c`.`id` = `v`.`id_categoria`)
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`v`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`v`.`id_user_act` = `ua`.`id_usuario`)
                ORDER BY `c`.`nombre`, `v`.`tag`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarActivas(): array
    {
        $sql = "SELECT `v`.`tag`, `v`.`descripcion`, `c`.`nombre` AS `categoria`, `v`.`origen`, `v`.`ambito`, `v`.`regla`, `v`.`tag_origen`, `v`.`opciones`, `v`.`tipo_dato`
                FROM `{$this->tabla}` AS `v`
                    INNER JOIN `{$this->tablaCategorias}` AS `c` ON (`c`.`id` = `v`.`id_categoria`)
                WHERE `v`.`estado` = 1
                ORDER BY `c`.`nombre`, `v`.`tag`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarPorCategoria(string $categoria): array
    {
        $sql = "SELECT `v`.`tag`, `v`.`descripcion`, `c`.`nombre` AS `categoria`, `v`.`origen`, `v`.`ambito`, `v`.`regla`, `v`.`tag_origen`, `v`.`opciones`, `v`.`tipo_dato`
                FROM `{$this->tabla}` AS `v`
                    INNER JOIN `{$this->tablaCategorias}` AS `c` ON (`c`.`id` = `v`.`id_categoria`)
                WHERE `v`.`estado` = 1 AND `c`.`estado` = 1 AND `c`.`nombre` = :categoria
                ORDER BY `v`.`id`";

        return $this->ejecutar($sql, [':categoria' => $categoria])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `id`, `tag`, `descripcion`, `id_categoria`, `origen`, `ambito`, `regla`, `tag_origen`, `opciones`, `tipo_dato`, `estado` FROM `{$this->tabla}` WHERE `id` = :id";

        $variable = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $variable ?: null;
    }

    public function obtenerPorTag(string $tag): ?array
    {
        $sql = "SELECT `id`, `tag`, `descripcion`, `origen`, `estado` FROM `{$this->tabla}` WHERE `tag` = :tag";

        $variable = $this->ejecutar($sql, [':tag' => $tag])->fetch(PDO::FETCH_ASSOC);

        return $variable ?: null;
    }

    public function listarManualesActivas(): array
    {
        $sql = "SELECT `tag`, `descripcion` FROM `{$this->tabla}` WHERE `estado` = 1 AND `origen` = 'MANUAL' ORDER BY `tag`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function dependientes(string $tag): int
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `tag_origen` = :tag";

        return (int) $this->ejecutar($sql, [':tag' => $tag])->fetchColumn();
    }

    public function existeTag(string $tag, int $excluirId = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `tag` = :tag AND `id` <> :id";

        return (int) $this->ejecutar($sql, [':tag' => $tag, ':id' => $excluirId])->fetchColumn() > 0;
    }

    public function insertar(array $variable, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`tag`, `descripcion`, `id_categoria`, `origen`, `ambito`, `regla`, `tag_origen`, `opciones`, `tipo_dato`, `id_user_reg`)
                VALUES (:tag, :descripcion, :id_categoria, :origen, :ambito, :regla, :tag_origen, :opciones, :tipo_dato, :id_user)";

        $this->ejecutar($sql, $this->parametros($variable) + [':id_user' => $idUser]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, array $variable, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `tag` = :tag, `descripcion` = :descripcion, `id_categoria` = :id_categoria, `origen` = :origen, `ambito` = :ambito, `regla` = :regla, `tag_origen` = :tag_origen, `opciones` = :opciones, `tipo_dato` = :tipo_dato, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, $this->parametros($variable) + [':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
    }

    public function cambiarEstado(int $id, int $estado, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}` SET `estado` = :estado, `id_user_act` = :id_user WHERE `id` = :id";

        return $this->ejecutar($sql, [':estado' => $estado, ':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
    }

    private function parametros(array $variable): array
    {
        return [
            ':tag'          => $variable['tag'],
            ':descripcion'  => $variable['descripcion'],
            ':id_categoria' => $variable['id_categoria'],
            ':origen'       => $variable['origen'],
            ':ambito'       => $variable['ambito'],
            ':regla'        => $variable['regla'],
            ':tag_origen'   => $variable['tag_origen'],
            ':opciones'     => $variable['opciones'],
            ':tipo_dato'    => $variable['tipo_dato'],
        ];
    }

    private function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = $this->conexion->prepare($sql);

        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor, $valor === null ? PDO::PARAM_NULL : (is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR));
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tabla}.");
        }

        return $stmt;
    }
}
