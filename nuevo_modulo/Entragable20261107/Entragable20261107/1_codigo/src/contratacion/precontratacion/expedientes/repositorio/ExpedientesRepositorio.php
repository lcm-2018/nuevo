<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class ExpedientesRepositorio
{
    /** @var string */
    private $tabla = 'ctt_expedientes_contratacion';
    /** @var string */
    private $tablaEsquemas = 'ctt_esquemas_contratacion_configuracion';
    /** @var string */
    private $tablaModalidades = 'ctt_modalidades_contratacion_configuracion';
    /** @var string */
    private $tablaPerfiles = 'ctt_perfiles_contratacion_configuracion';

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
                    `x`.`id`,
                    `x`.`codigo`,
                    `x`.`estado`,
                    `x`.`fec_reg`,
                    `x`.`fec_act`,
                    `e`.`codigo` AS `esquema_codigo`,
                    `e`.`nombre` AS `esquema_nombre`,
                    `m`.`codigo` AS `modalidad_codigo`,
                    `m`.`nombre` AS `modalidad_nombre`,
                    `p`.`codigo` AS `perfil_codigo`,
                    `p`.`nombre` AS `perfil_nombre`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`
                FROM `{$this->tabla}` AS `x`
                    INNER JOIN `{$this->tablaEsquemas}` AS `e` ON (`x`.`id_esquema` = `e`.`id`)
                    INNER JOIN `{$this->tablaModalidades}` AS `m` ON (`x`.`id_modalidad` = `m`.`id`)
                    INNER JOIN `{$this->tablaPerfiles}` AS `p` ON (`x`.`id_perfil` = `p`.`id`)
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`x`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`x`.`id_user_act` = `ua`.`id_usuario`)
                WHERE `x`.`id_vigencia` = :id_vigencia
                ORDER BY `x`.`id` DESC";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT
                    `x`.`id`, `x`.`codigo`, `x`.`id_vigencia`, `x`.`id_esquema`, `x`.`id_modalidad`,
                    `x`.`id_perfil`, `x`.`estado`, `x`.`motivo_anulacion`,
                    `v`.`anio` AS `vigencia`
                FROM `{$this->tabla}` AS `x`
                    INNER JOIN `tb_vigencias` AS `v` ON (`x`.`id_vigencia` = `v`.`id_vigencia`)
                WHERE `x`.`id` = :id";

        $expediente = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $expediente ?: null;
    }

    public function esquemasActivos(int $idVigencia): array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`
                FROM `{$this->tablaEsquemas}`
                WHERE `id_vigencia` = :id_vigencia AND `estado` = 1
                ORDER BY `codigo`";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function modalidadesActivas(int $idVigencia): array
    {
        $sql = "SELECT `m`.`id`, `m`.`id_esquema`, `m`.`codigo`, `m`.`nombre`
                FROM `{$this->tablaModalidades}` AS `m`
                    INNER JOIN `{$this->tablaEsquemas}` AS `e` ON (`m`.`id_esquema` = `e`.`id`)
                WHERE `e`.`id_vigencia` = :id_vigencia AND `e`.`estado` = 1 AND `m`.`estado` = 1
                ORDER BY `m`.`codigo`";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function perfilesActivos(int $idVigencia): array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`
                FROM `{$this->tablaPerfiles}`
                WHERE `id_vigencia` = :id_vigencia AND `estado` = 1
                ORDER BY `codigo`";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function esquemaActivo(int $idEsquema, int $idVigencia): ?array
    {
        $sql = "SELECT `id`, `codigo`
                FROM `{$this->tablaEsquemas}`
                WHERE `id` = :id AND `id_vigencia` = :id_vigencia AND `estado` = 1";

        $esquema = $this->ejecutar($sql, [':id' => $idEsquema, ':id_vigencia' => $idVigencia])->fetch(PDO::FETCH_ASSOC);

        return $esquema ?: null;
    }

    public function modalidadActiva(int $idModalidad, int $idEsquema): bool
    {
        $sql = "SELECT COUNT(*)
                FROM `{$this->tablaModalidades}`
                WHERE `id` = :id AND `id_esquema` = :id_esquema AND `estado` = 1";

        return (int) $this->ejecutar($sql, [':id' => $idModalidad, ':id_esquema' => $idEsquema])->fetchColumn() > 0;
    }

    public function perfilActivo(int $idPerfil, int $idVigencia): bool
    {
        $sql = "SELECT COUNT(*)
                FROM `{$this->tablaPerfiles}`
                WHERE `id` = :id AND `id_vigencia` = :id_vigencia AND `estado` = 1";

        return (int) $this->ejecutar($sql, [':id' => $idPerfil, ':id_vigencia' => $idVigencia])->fetchColumn() > 0;
    }

    public function insertar(array $datos, callable $generarCodigo, int $idUser): array
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "SELECT COALESCE(MAX(`consecutivo`), 0) + 1
                    FROM `{$this->tabla}`
                    WHERE `id_vigencia` = :id_vigencia AND `id_esquema` = :id_esquema
                    FOR UPDATE";

            $consecutivo = (int) $this->ejecutar($sql, [':id_vigencia' => $datos['id_vigencia'], ':id_esquema' => $datos['id_esquema']])->fetchColumn();
            $codigo      = (string) $generarCodigo($consecutivo);

            $sql = "INSERT INTO `{$this->tabla}`
                        (`codigo`, `id_vigencia`, `id_esquema`, `consecutivo`, `id_modalidad`, `id_perfil`, `id_user_reg`)
                    VALUES
                        (:codigo, :id_vigencia, :id_esquema, :consecutivo, :id_modalidad, :id_perfil, :id_user)";

            $this->ejecutar($sql, [
                ':codigo'       => $codigo,
                ':id_vigencia'  => $datos['id_vigencia'],
                ':id_esquema'   => $datos['id_esquema'],
                ':consecutivo'  => $consecutivo,
                ':id_modalidad' => $datos['id_modalidad'],
                ':id_perfil'    => $datos['id_perfil'],
                ':id_user'      => $idUser,
            ]);

            $id =(int) $this->conexion->lastInsertId();
            $this->conexion->commit();

            return ['id' => $id, 'codigo' => $codigo];
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function actualizar(int $id, array $datos, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `id_modalidad` = :id_modalidad, `id_perfil` = :id_perfil, `id_user_act` = :id_user
                WHERE `id` = :id AND `estado` = 'BORRADOR'";

        return $this->ejecutar($sql, [
            ':id_modalidad' => $datos['id_modalidad'],
            ':id_perfil'    => $datos['id_perfil'],
            ':id_user'      => $idUser,
            ':id'           => $id,
        ])->rowCount() > 0;
    }

    public function anular(int $id, string $motivo, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `estado` = 'ANULADO', `motivo_anulacion` = :motivo, `fec_anulacion` = NOW(),
                    `id_user_anula` = :id_user_anula, `id_user_act` = :id_user
                WHERE `id` = :id AND `estado` = 'BORRADOR'";

        return $this->ejecutar($sql, [':motivo' => $motivo, ':id_user_anula' => $idUser, ':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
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
