<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Documentos\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class DocumentosRepositorio
{
    /** @var string */
    private $tabla = 'ctt_documentos_contratacion_configuracion';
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
                    (SELECT COUNT(*)
                       FROM `ctt_paquete_documentos_contratacion_configuracion` AS `p`
                       {$this->joinUsoActivo()}
                      WHERE `p`.`id_documento` = `d`.`id`) AS `usos`,
                    `d`.`id`,
                    `d`.`id_fase`,
                    `d`.`orden`,
                    `d`.`nombre`,
                    `d`.`responsable`,
                    `d`.`caracter`,
                    `d`.`descripcion`,
                    `d`.`estado`,
                    `f`.`codigo` AS `fase_codigo`,
                    `f`.`nombre` AS `fase_nombre`,
                    `f`.`orden`  AS `fase_orden`,
                    `d`.`fec_reg`,
                    `d`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`
                FROM `{$this->tabla}` AS `d`
                    INNER JOIN `ctt_fases_contratacion_configuracion` AS `f` ON (`d`.`id_fase` = `f`.`id`)
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`d`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`d`.`id_user_act` = `ua`.`id_usuario`)
                ORDER BY `f`.`orden`, `d`.`orden`, `d`.`nombre`";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function usos(int $idDocumento, int $idVigencia): array
    {
        $sql = "SELECT
                    `e`.`codigo` AS `esquema_codigo`,
                    `e`.`nombre` AS `esquema_nombre`,
                    `m`.`codigo` AS `modalidad_codigo`,
                    `m`.`nombre` AS `modalidad_nombre`,
                    `p`.`tipo`,
                    `p`.`regla`
                FROM `ctt_paquete_documentos_contratacion_configuracion` AS `p`
                    {$this->joinUsoActivo()}
                WHERE `p`.`id_documento` = :id_documento
                ORDER BY `e`.`codigo`, `m`.`codigo`";

        return $this->ejecutar($sql, [':id_documento' => $idDocumento, ':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    private function joinUsoActivo(): string
    {
        return "INNER JOIN `ctt_modalidades_contratacion_configuracion` AS `m` ON (`m`.`id` = `p`.`id_modalidad` AND `m`.`estado` = 1)
                INNER JOIN `ctt_esquemas_contratacion_configuracion` AS `e` ON (`e`.`id` = `m`.`id_esquema` AND `e`.`estado` = 1 AND `e`.`id_vigencia` = :id_vigencia)";
    }

    public function listarActivos(): array
    {
        $sql = "SELECT
                    `d`.`id`, `d`.`nombre`, `d`.`responsable`, `d`.`caracter`, `d`.`descripcion`,
                    `f`.`codigo` AS `fase_codigo`, `f`.`nombre` AS `fase_nombre`
                FROM `{$this->tabla}` AS `d`
                    INNER JOIN `ctt_fases_contratacion_configuracion` AS `f` ON (`d`.`id_fase` = `f`.`id`)
                WHERE `d`.`estado` = 1 AND `f`.`estado` = 1
                ORDER BY `f`.`orden`, `d`.`orden`, `d`.`nombre`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `id`, `id_fase`, `orden`, `nombre`, `responsable`, `caracter`, `descripcion`, `estado`
                FROM `{$this->tabla}`
                WHERE `id` = :id";

        $documento = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $documento ?: null;
    }

    public function idsActivos(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $marcadores = [];
        $parametros = [];
        foreach (array_values($ids) as $i => $id) {
            $marcadores[]          = ":id{$i}";
            $parametros[":id{$i}"] = (int) $id;
        }

        $sql = "SELECT `d`.`id`
                FROM `{$this->tabla}` AS `d`
                    INNER JOIN `ctt_fases_contratacion_configuracion` AS `f` ON (`d`.`id_fase` = `f`.`id`)
                WHERE `d`.`estado` = 1 AND `f`.`estado` = 1 AND `d`.`id` IN (" . implode(', ', $marcadores) . ")";

        return array_map('intval', $this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_COLUMN));
    }

    public function existeNombreEnFase(string $nombre, int $idFase, int $excluirId = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `nombre` = :nombre AND `id_fase` = :id_fase AND `id` <> :id";

        return (int) $this->ejecutar($sql, [':nombre' => $nombre, ':id_fase' => $idFase, ':id' => $excluirId])->fetchColumn() > 0;
    }

    public function insertar(array $documento, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`id_fase`, `orden`, `nombre`, `responsable`, `caracter`, `descripcion`, `id_user_reg`)
                VALUES (:id_fase, :orden, :nombre, :responsable, :caracter, :descripcion, :id_user)";

        $this->ejecutar($sql, $this->parametros($documento) + [':id_user' => $idUser]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, array $documento, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `id_fase` = :id_fase, `orden` = :orden, `nombre` = :nombre, `responsable` = :responsable,
                    `caracter` = :caracter, `descripcion` = :descripcion, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, $this->parametros($documento) + [':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
    }

    public function cambiarEstado(int $id, int $estado, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}` SET `estado` = :estado, `id_user_act` = :id_user WHERE `id` = :id";

        return $this->ejecutar($sql, [':estado' => $estado, ':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
    }

    private function parametros(array $documento): array
    {
        return [
            ':id_fase'     => $documento['id_fase'],
            ':orden'       => $documento['orden'],
            ':nombre'      => $documento['nombre'],
            ':responsable' => $documento['responsable'],
            ':caracter'    => $documento['caracter'],
            ':descripcion' => $documento['descripcion'],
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
