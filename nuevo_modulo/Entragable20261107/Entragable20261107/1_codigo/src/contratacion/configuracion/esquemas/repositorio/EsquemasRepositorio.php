<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Esquemas\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class EsquemasRepositorio
{
    /** @var string */
    private $tabla = 'ctt_esquemas_contratacion_configuracion';
    /** @var string */
    private $tablaModalidades = 'ctt_modalidades_contratacion_configuracion';
    /** @var string */
    private $tablaPaquete = 'ctt_paquete_documentos_contratacion_configuracion';
    /** @var string */
    private $tablaVariables = 'ctt_paquete_documento_variables_contratacion_configuracion';
    /** @var string */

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
                    `e`.`id`,
                    `e`.`codigo`,
                    `e`.`nombre`,
                    `e`.`descripcion`,
                    `e`.`estado`,
                    `e`.`fec_reg`,
                    `e`.`fec_act`,
                    `ur`.`login` AS `usuario_reg`,
                    `ua`.`login` AS `usuario_act`,
                    (SELECT COUNT(*) FROM `{$this->tablaModalidades}` AS `m` WHERE `m`.`id_esquema` = `e`.`id`) AS `modalidades`
                FROM `{$this->tabla}` AS `e`
                    INNER JOIN `seg_usuarios_sistema` AS `ur` ON (`e`.`id_user_reg` = `ur`.`id_usuario`)
                    LEFT JOIN `seg_usuarios_sistema` AS `ua` ON (`e`.`id_user_act` = `ua`.`id_usuario`)
                WHERE `e`.`id_vigencia` = :id_vigencia
                ORDER BY `e`.`codigo`";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarActivos(int $idVigencia): array
    {
        $sql = "SELECT `id`, `codigo`, `nombre`
                FROM `{$this->tabla}`
                WHERE `id_vigencia` = :id_vigencia AND `estado` = 1
                ORDER BY `codigo`";

        return $this->ejecutar($sql, [':id_vigencia' => $idVigencia])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT
                    `e`.`id`,
                    `e`.`id_vigencia`,
                    `e`.`codigo`,
                    `e`.`nombre`,
                    `e`.`descripcion`,
                    `e`.`estado`,
                    `v`.`anio` AS `vigencia`
                FROM `{$this->tabla}` AS `e`
                    INNER JOIN `tb_vigencias` AS `v` ON (`e`.`id_vigencia` = `v`.`id_vigencia`)
                WHERE `e`.`id` = :id";

        $esquema = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $esquema ?: null;
    }

    public function codigoSiguiente(string $prefijo): string
    {
        $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING(`codigo`, :inicio) AS UNSIGNED)), 0) + 1
                FROM `{$this->tabla}`
                WHERE `codigo` REGEXP :patron
                FOR UPDATE";

        $consecutivo = (int) $this->ejecutar($sql, [':inicio' => strlen($prefijo) + 2, ':patron' => '^' . $prefijo . '-[0-9]+$'])->fetchColumn();

        return $prefijo . '-' . $consecutivo;
    }

    /**
     * @return array{id:int, codigo:string}
     */
    public function insertarConCodigo(array $esquema, int $idVigencia, string $prefijo, int $idUser): array
    {
        $this->conexion->beginTransaction();

        try {
            $codigo = $this->codigoSiguiente($prefijo);
            $id     = $this->insertar(['codigo' => $codigo] + $esquema, $idVigencia, $idUser);
            $this->conexion->commit();

            return ['id' => $id, 'codigo' => $codigo];
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function vigencias(): array
    {
        return $this->ejecutar("SELECT `id_vigencia` AS `id`, `anio` FROM `tb_vigencias` ORDER BY `anio` DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function existeVigencia(int $idVigencia): bool
    {
        return (int) $this->ejecutar("SELECT COUNT(*) FROM `tb_vigencias` WHERE `id_vigencia` = :id", [':id' => $idVigencia])->fetchColumn() > 0;
    }

    public function insertar(array $esquema, int $idVigencia, int $idUser): int
    {
        $sql = "INSERT INTO `{$this->tabla}` (`id_vigencia`, `codigo`, `nombre`, `descripcion`, `id_user_reg`)
                VALUES (:id_vigencia, :codigo, :nombre, :descripcion, :id_user)";

        $this->ejecutar($sql, $this->parametros($esquema) + [':id_vigencia' => $idVigencia, ':id_user' => $idUser]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizar(int $id, array $esquema, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `nombre` = :nombre, `descripcion` = :descripcion, `id_user_act` = :id_user
                WHERE `id` = :id";

        $parametros = [':nombre' => $esquema['nombre'], ':descripcion' => $esquema['descripcion'], ':id_user' => $idUser, ':id' => $id];

        return $this->ejecutar($sql, $parametros)->rowCount() > 0;
    }

    public function cambiarEstado(int $id, int $estado, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}` SET `estado` = :estado, `id_user_act` = :id_user WHERE `id` = :id";

        return $this->ejecutar($sql, [':estado' => $estado, ':id_user' => $idUser, ':id' => $id])->rowCount() > 0;
    }

    /**
     * @param string[] $copiados
     * @return array{id:int, codigo:string, modalidades:int, documentos:int, variables:int, plantillas:int}
     */
    public function duplicar(int $idOrigen, array $destino, string $prefijo, int $idUser, callable $copiar, array &$copiados): array
    {
        $copia = function (?string $archivo) use ($copiar, &$copiados): ?string {
            if ($archivo === null || $archivo === '') {
                return null;
            }
            $nuevo      = (string) $copiar($archivo);
            $copiados[] = $nuevo;
            return $nuevo;
        };

        $this->conexion->beginTransaction();

        try {
            $codigo  = $this->codigoSiguiente($prefijo);
            $idNuevo = $this->insertar(['codigo' => $codigo] + $destino, (int) $destino['id_vigencia'], $idUser);
            $conteo  = ['id' => $idNuevo, 'codigo' => $codigo, 'modalidades' => 0, 'documentos' => 0, 'variables' => 0, 'plantillas' => 0];

            $modalidades = $this->ejecutar(
                "SELECT `id` FROM `{$this->tablaModalidades}` WHERE `id_esquema` = :id ORDER BY `id`",
                [':id' => $idOrigen]
            )->fetchAll(PDO::FETCH_COLUMN);

            foreach ($modalidades as $idModalidad) {
                $this->ejecutar(
                    "INSERT INTO `{$this->tablaModalidades}`
                        (`id_esquema`, `codigo`, `nombre`, `aplica_limite_cuantia`, `cuantia_minima`, `cuantia_maxima`, `estado`, `id_user_reg`)
                     SELECT :id_esquema, `codigo`, `nombre`, `aplica_limite_cuantia`, `cuantia_minima`, `cuantia_maxima`, `estado`, :id_user
                     FROM `{$this->tablaModalidades}` WHERE `id` = :id",
                    [
                        ':id_esquema' => $idNuevo,
                        ':id_user'    => $idUser,
                        ':id'         => (int) $idModalidad,
                    ]
                );
                $idModalidadNueva = (int) $this->conexion->lastInsertId();
                $conteo['modalidades']++;

                $documentos = $this->ejecutar(
                    "SELECT `id`, `plantilla_archivo` FROM `{$this->tablaPaquete}` WHERE `id_modalidad` = :id ORDER BY `tipo`, `orden`",
                    [':id' => (int) $idModalidad]
                )->fetchAll(PDO::FETCH_KEY_PAIR);

                foreach ($documentos as $idPaquete => $archivoDocumento) {
                    $archivo = $copia($archivoDocumento);
                    $this->ejecutar(
                        "INSERT INTO `{$this->tablaPaquete}`
                            (`id_modalidad`, `id_documento`, `tipo`, `orden`, `regla`, `plantilla_nombre`, `plantilla_archivo`, `plantilla_fecha`, `id_user_reg`)
                         SELECT :id_modalidad, `id_documento`, `tipo`, `orden`, `regla`,
                                IF(:archivo_nombre IS NULL, NULL, `plantilla_nombre`), :archivo, IF(:archivo_fecha IS NULL, NULL, NOW()), :id_user
                         FROM `{$this->tablaPaquete}` WHERE `id` = :id",
                        [
                            ':id_modalidad'   => $idModalidadNueva,
                            ':archivo_nombre' => $archivo,
                            ':archivo'        => $archivo,
                            ':archivo_fecha'  => $archivo,
                            ':id_user'        => $idUser,
                            ':id'             => (int) $idPaquete,
                        ]
                    );
                    $conteo['plantillas'] += $archivo !== null ? 1 : 0;
                    $idPaqueteNuevo = (int) $this->conexion->lastInsertId();
                    $conteo['documentos']++;

                    $conteo['variables'] += $this->ejecutar(
                        "INSERT INTO `{$this->tablaVariables}` (`id_paquete_documento`, `tag`, `texto_ejemplo`, `orden`)
                         SELECT :id_nuevo, `tag`, `texto_ejemplo`, `orden`
                         FROM `{$this->tablaVariables}` WHERE `id_paquete_documento` = :id",
                        [':id_nuevo' => $idPaqueteNuevo, ':id' => (int) $idPaquete]
                    )->rowCount();
                }
            }

            $this->conexion->commit();

            return $conteo;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    private function parametros(array $esquema): array
    {
        return [
            ':codigo'      => $esquema['codigo'],
            ':nombre'      => $esquema['nombre'],
            ':descripcion' => $esquema['descripcion'],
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
