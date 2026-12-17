<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Modalidades\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class ModalidadesRepositorio
{
    /** @var string */
    private $tabla = 'ctt_modalidades_contratacion_configuracion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function listar(int $idEsquema): array
    {
        $sql = "SELECT
                    `m`.`id`,
                    `m`.`codigo`,
                    `m`.`nombre`,
                    `m`.`aplica_limite_cuantia`,
                    `m`.`cuantia_minima`,
                    `m`.`cuantia_maxima`,
                    `m`.`estado`,
                    `m`.`fec_reg`,
                    `m`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`,
                    (SELECT COUNT(*) FROM `ctt_paquete_documentos_contratacion_configuracion` AS `p`
                      WHERE `p`.`id_modalidad` = `m`.`id`) AS `documentos`
                FROM `{$this->tabla}` AS `m`
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`m`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`m`.`id_user_act` = `ua`.`id_usuario`)
                WHERE `m`.`id_esquema` = :id_esquema
                ORDER BY `m`.`codigo`";

        return $this->ejecutar($sql, $this->contexto($idEsquema))->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id, int $idEsquema): ?array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`, `aplica_limite_cuantia`, `cuantia_minima`, `cuantia_maxima`, `estado`
                FROM `{$this->tabla}`
                WHERE `id` = :id AND `id_esquema` = :id_esquema";

        $modalidad = $this->ejecutar($sql, [':id' => $id] + $this->contexto($idEsquema))->fetch(PDO::FETCH_ASSOC);

        return $modalidad ?: null;
    }

    public function codigoSiguiente(string $prefijo, int $idEsquema): string
    {
        $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING(`codigo`, :inicio) AS UNSIGNED)), 0) + 1
                FROM `{$this->tabla}`
                WHERE `id_esquema` = :id_esquema AND `codigo` REGEXP :patron
                FOR UPDATE";

        $parametros = [':inicio' => strlen($prefijo) + 2, ':patron' => '^' . $prefijo . '-[0-9]+$'] + $this->contexto($idEsquema);

        return $prefijo . '-' . (int) $this->ejecutar($sql, $parametros)->fetchColumn();
    }

    /**
     * @return array{id:int, codigo:string}
     */
    public function insertarConCodigo(array $modalidad, int $idEsquema, string $prefijo, int $idUser): array
    {
        $this->conexion->beginTransaction();

        try {
            $codigo = $this->codigoSiguiente($prefijo, $idEsquema);
            $id     = $this->insertar(['codigo' => $codigo] + $modalidad, $idEsquema, $idUser);
            $this->conexion->commit();

            return ['id' => $id, 'codigo' => $codigo];
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function insertar(array $modalidad, int $idEsquema, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}`
                    (`id_esquema`, `codigo`, `nombre`, `aplica_limite_cuantia`, `cuantia_minima`, `cuantia_maxima`, `id_user_reg`)
                VALUES (:id_esquema, :codigo, :nombre, :aplica, :minima, :maxima, :id_user)";

        $this->ejecutar($sql, [':codigo' => $modalidad['codigo']] + $this->parametros($modalidad) + $this->contexto($idEsquema) + [':id_user' => $idUser]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, int $idEsquema, array $modalidad, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `nombre` = :nombre,
                    `aplica_limite_cuantia` = :aplica,
                    `cuantia_minima` = :minima,
                    `cuantia_maxima` = :maxima,
                    `id_user_act` = :id_user
                WHERE `id` = :id AND `id_esquema` = :id_esquema";

        $parametros = $this->parametros($modalidad) + $this->contexto($idEsquema) + [':id_user' => $idUser, ':id' => $id];

        return $this->ejecutar($sql, $parametros)->rowCount() > 0;
    }

    public function cambiarEstado(int $id, int $idEsquema, int $estado, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `estado` = :estado, `id_user_act` = :id_user
                WHERE `id` = :id AND `id_esquema` = :id_esquema";

        $parametros = [':estado' => $estado, ':id_user' => $idUser, ':id' => $id] + $this->contexto($idEsquema);

        return $this->ejecutar($sql, $parametros)->rowCount() > 0;
    }

    public function contarPorEstado(int $idEsquema): array
    {
        $sql = "SELECT
                    COALESCE(SUM(`estado` = 1), 0) AS `activas`,
                    COALESCE(SUM(`estado` = 0), 0) AS `inactivas`,
                    COUNT(*) AS `total`
                FROM `{$this->tabla}`
                WHERE `id_esquema` = :id_esquema";

        return array_map('intval', $this->ejecutar($sql, $this->contexto($idEsquema))->fetch(PDO::FETCH_ASSOC));
    }

    private function contexto(int $idEsquema): array
    {
        return [':id_esquema' => $idEsquema];
    }

    private function parametros(array $modalidad): array
    {
        return [
            ':nombre' => $modalidad['nombre'],
            ':aplica' => $modalidad['aplica_limite_cuantia'],
            ':minima' => $modalidad['cuantia_minima'],
            ':maxima' => $modalidad['cuantia_maxima'],
        ];
    }

    private function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = $this->conexion->prepare($sql);

        foreach ($parametros as $clave => $valor) {
            if ($valor === null) {
                $tipo = PDO::PARAM_NULL;
            } elseif (is_int($valor)) {
                $tipo = PDO::PARAM_INT;
            } else {
                $tipo = PDO::PARAM_STR;
            }
            $stmt->bindValue($clave, $valor, $tipo);
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tabla}.");
        }

        return $stmt;
    }
}
