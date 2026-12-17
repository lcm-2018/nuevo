<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposNovedad\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class TiposNovedadRepositorio
{
    /** @var string */
    private $tabla = 'ctt_contractual_tipos_novedad_contratacion';
    /** @var string */
    private $tablaNovedades = 'ctt_contractual_novedades_contratacion';
    /** @var string */
    private $tablaDocumentos = 'ctt_documentos_contratacion_configuracion';
    /** @var string */
    private $tablaFases = 'ctt_fases_contratacion_configuracion';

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
                    `t`.`descripcion`,
                    `t`.`pide_prorroga`,
                    `t`.`pide_adicion`,
                    `t`.`clase`,
                    `t`.`id_documento`,
                    `d`.`nombre` AS `documento`,
                    `t`.`estado`,
                    `t`.`fec_reg`,
                    `t`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`
                FROM `{$this->tabla}` AS `t`
                    INNER JOIN `{$this->tablaDocumentos}` AS `d` ON (`t`.`id_documento` = `d`.`id`)
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`t`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`t`.`id_user_act` = `ua`.`id_usuario`)
                ORDER BY `t`.`orden`, `t`.`id`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`, `descripcion`, `pide_prorroga`, `pide_adicion`, `clase`, `id_documento`, `estado`
                FROM `{$this->tabla}`
                WHERE `id` = :id";

        $tipo = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $tipo ?: null;
    }

    public function documentosDisponibles(int $incluirDocumento = 0): array
    {
        $sql = "SELECT `d`.`id`, `d`.`nombre`
                FROM `{$this->tablaDocumentos}` AS `d`
                    INNER JOIN `{$this->tablaFases}` AS `f` ON (`d`.`id_fase` = `f`.`id`)
                WHERE `f`.`codigo` = 'IV'
                  AND (
                        (`d`.`estado` = 1 AND NOT EXISTS (SELECT 1 FROM `{$this->tabla}` AS `t` WHERE `t`.`id_documento` = `d`.`id`))
                        OR `d`.`id` = :incluir
                  )
                ORDER BY `d`.`orden`, `d`.`nombre`";

        return $this->ejecutar($sql, [':incluir' => $incluirDocumento])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function documentoValido(int $idDocumento, int $excluirTipo = 0): bool
    {
        $sql = "SELECT COUNT(*)
                FROM `{$this->tablaDocumentos}` AS `d`
                    INNER JOIN `{$this->tablaFases}` AS `f` ON (`d`.`id_fase` = `f`.`id`)
                WHERE `d`.`id` = :id AND `f`.`codigo` = 'IV' AND `d`.`estado` = 1
                  AND NOT EXISTS (SELECT 1 FROM `{$this->tabla}` AS `t` WHERE `t`.`id_documento` = `d`.`id` AND `t`.`id` <> :excluir)";

        return (int) $this->ejecutar($sql, [':id' => $idDocumento, ':excluir' => $excluirTipo])->fetchColumn() > 0;
    }

    public function existeNombre(string $nombre, int $excluirId = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tabla}` WHERE `nombre` = :nombre AND `id` <> :id";

        return (int) $this->ejecutar($sql, [':nombre' => $nombre, ':id' => $excluirId])->fetchColumn() > 0;
    }

    public function tieneNovedades(int $id): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tablaNovedades}` WHERE `id_tipo` = :id";

        return (int) $this->ejecutar($sql, [':id' => $id])->fetchColumn() > 0;
    }

    public function siguienteCodigo(): string
    {
        $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING(`codigo`, 4) AS UNSIGNED)), 0) + 1
                FROM `{$this->tabla}`
                WHERE `codigo` REGEXP '^TN-[0-9]+$'";

        return 'TN-' . str_pad((string) (int) $this->ejecutar($sql)->fetchColumn(), 3, '0', STR_PAD_LEFT);
    }

    public function siguienteOrden(): int
    {
        $sql = "SELECT COALESCE(MAX(`orden`), 0) + 1 FROM `{$this->tabla}`";

        return (int) $this->ejecutar($sql)->fetchColumn();
    }

    public function insertar(array $datos, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}`
                    (`codigo`, `nombre`, `descripcion`, `pide_prorroga`, `pide_adicion`, `clase`, `id_documento`, `orden`, `id_user_reg`)
                VALUES
                    (:codigo, :nombre, :descripcion, :prorroga, :adicion, :clase, :documento, :orden, :id_user)";

        $this->ejecutar($sql, [
            ':codigo'      => $datos['codigo'],
            ':nombre'      => $datos['nombre'],
            ':descripcion' => $datos['descripcion'] === '' ? null : $datos['descripcion'],
            ':prorroga'    => $datos['pide_prorroga'],
            ':adicion'     => $datos['pide_adicion'],
            ':clase'       => $datos['clase'],
            ':documento'   => $datos['id_documento'],
            ':orden'       => $datos['orden'],
            ':id_user'     => $idUser,
        ]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, array $datos, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `nombre` = :nombre, `descripcion` = :descripcion, `pide_prorroga` = :prorroga,
                    `pide_adicion` = :adicion, `clase` = :clase, `id_documento` = :documento, `id_user_act` = :id_user
                WHERE `id` = :id";

        return $this->ejecutar($sql, [
            ':nombre'      => $datos['nombre'],
            ':descripcion' => $datos['descripcion'] === '' ? null : $datos['descripcion'],
            ':prorroga'    => $datos['pide_prorroga'],
            ':adicion'     => $datos['pide_adicion'],
            ':clase'       => $datos['clase'],
            ':documento'   => $datos['id_documento'],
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
