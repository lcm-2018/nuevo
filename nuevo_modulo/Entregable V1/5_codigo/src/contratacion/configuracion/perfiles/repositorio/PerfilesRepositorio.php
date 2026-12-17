<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Perfiles\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class PerfilesRepositorio
{
    /** @var string */
    private $tabla = 'ctt_perfiles_contratacion_configuracion';
    /** @var string */
    private $tablaUnspsc = 'tb_codificacion_unspsc';
    /** @var string */
    private $tablaTipos = 'ctt_tipos_servicio_contratacion_configuracion';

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
                    `p`.`id`,
                    `p`.`codigo`,
                    `p`.`nombre`,
                    `p`.`id_tipo_servicio`,
                    `t`.`nombre` AS `tipo_nombre`,
                    `p`.`objeto`,
                    `p`.`codigo_unspsc`,
                    `p`.`descripcion_unspsc`,
                    `p`.`estado`,
                    `p`.`fec_reg`,
                    `p`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`
                FROM `{$this->tabla}` AS `p`
                    INNER JOIN `{$this->tablaTipos}` AS `t` ON (`p`.`id_tipo_servicio` = `t`.`id`)
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`p`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`p`.`id_user_act` = `ua`.`id_usuario`)
                WHERE `p`.`id_vigencia` = :id_vigencia
                ORDER BY `p`.`codigo`";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `p`.`id`, `p`.`id_vigencia`, `p`.`codigo`, `p`.`nombre`, `p`.`id_tipo_servicio`, `t`.`nombre` AS `tipo_nombre`,
                       `p`.`objeto`, `p`.`codigo_unspsc`, `p`.`descripcion_unspsc`, `p`.`estado`
                FROM `{$this->tabla}` AS `p`
                    INNER JOIN `{$this->tablaTipos}` AS `t` ON (`p`.`id_tipo_servicio` = `t`.`id`)
                WHERE `p`.`id` = :id";

        $perfil = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $perfil ?: null;
    }

    public function buscarUnspsc(array $palabras, int $limite): array
    {
        $condiciones = [];
        $parametros  = [];
        foreach (array_values($palabras) as $indice => $palabra) {
            $condiciones[] = "CONCAT(`codigo`, ' ', `descripcion`) LIKE :palabra{$indice}";
            $parametros[":palabra{$indice}"] = '%' . addcslashes($palabra, '%_\\') . '%';
        }

        $sql = "SELECT `codigo`, `descripcion`
                FROM `{$this->tablaUnspsc}`
                WHERE " . implode(' AND ', $condiciones) . "
                ORDER BY `codigo` ASC
                LIMIT :limite";
        $parametros[':limite'] = $limite;

        return $this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerUnspsc(string $codigo): ?array
    {
        $sql = "SELECT `codigo`, `descripcion`
                FROM `{$this->tablaUnspsc}`
                WHERE `codigo` = :codigo
                LIMIT 1";

        $fila = $this->ejecutar($sql, [':codigo' => $codigo])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function codigoSiguiente(string $prefijo, int $idVigencia): string
    {
        $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING(`codigo`, :inicio) AS UNSIGNED)), 0) + 1
                FROM `{$this->tabla}`
                WHERE `id_vigencia` = :id_vigencia AND `codigo` REGEXP :patron
                FOR UPDATE";

        $parametros = [':inicio' => strlen($prefijo) + 2, ':patron' => '^' . $prefijo . '-[0-9]+$', ':id_vigencia' => $idVigencia];

        return $prefijo . '-' . (int) $this->ejecutar($sql, $parametros)->fetchColumn();
    }

    /**
     * @return array{id:int, codigo:string}
     */
    public function insertarConCodigo(int $idVigencia, array $perfil, string $prefijo, int $idUser): array
    {
        $this->conexion->beginTransaction();

        try {
            $codigo = $this->codigoSiguiente($prefijo, $idVigencia);
            $id     = $this->insertar($idVigencia, ['codigo' => $codigo] + $perfil, $idUser);
            $this->conexion->commit();

            return ['id' => $id, 'codigo' => $codigo];
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function insertar(int $idVigencia, array $perfil, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`id_vigencia`, `codigo`, `nombre`, `id_tipo_servicio`, `objeto`, `codigo_unspsc`, `descripcion_unspsc`, `id_user_reg`)
                VALUES (:id_vigencia, :codigo, :nombre, :id_tipo_servicio, :objeto, :codigo_unspsc, :descripcion_unspsc, :id_user)";

        $this->ejecutar($sql, [
            ':id_vigencia'        => $idVigencia,
            ':codigo'             => $perfil['codigo'],
            ':nombre'             => $perfil['nombre'],
            ':id_tipo_servicio'   => $perfil['id_tipo_servicio'],
            ':objeto'             => $perfil['objeto'],
            ':codigo_unspsc'      => $perfil['codigo_unspsc'],
            ':descripcion_unspsc' => $perfil['descripcion_unspsc'],
            ':id_user'            => $idUser,
        ]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, array $perfil, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `nombre` = :nombre, `id_tipo_servicio` = :id_tipo_servicio, `objeto` = :objeto,
                    `codigo_unspsc` = :codigo_unspsc, `descripcion_unspsc` = :descripcion_unspsc, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, [
            ':nombre'             => $perfil['nombre'],
            ':id_tipo_servicio'   => $perfil['id_tipo_servicio'],
            ':objeto'             => $perfil['objeto'],
            ':codigo_unspsc'      => $perfil['codigo_unspsc'],
            ':descripcion_unspsc' => $perfil['descripcion_unspsc'],
            ':id_user'            => $idUser,
            ':id'                 => $id,
        ])->rowCount() > 0;
    }

    public function expedientesDelPerfil(int $id): int
    {
        $sql = "SELECT COUNT(*) FROM `ctt_expedientes_contratacion` WHERE `id_perfil` = :id";

        return (int) $this->ejecutar($sql, [':id' => $id])->fetchColumn();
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
