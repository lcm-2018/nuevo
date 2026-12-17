<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class PaquetesRepositorio
{
    /** @var string */
    private $tabla = 'ctt_paquete_documentos_contratacion_configuracion';
    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * @param string[] $fases
     */
    public function listarPorModalidad(int $idModalidad, array $fases = []): array
    {
        $parametros = [':id_modalidad' => $idModalidad];
        $filtroFase = '';
        if (count($fases) > 0) {
            $marcas = [];
            foreach (array_values($fases) as $i => $fase) {
                $marcas[]                    = ":fase{$i}";
                $parametros[":fase{$i}"] = (string) $fase;
            }
            $filtroFase = ' AND `f`.`codigo` IN (' . implode(', ', $marcas) . ')';
        }

        $sql = "SELECT
                    `p`.`id`,
                    `p`.`id_documento`,
                    `p`.`tipo`,
                    `p`.`orden`,
                    `p`.`regla`,
                    `p`.`plantilla_fecha`,
                    `d`.`nombre`,
                    `d`.`responsable`,
                    `d`.`caracter`,
                    `d`.`descripcion`,
                    `d`.`estado` AS `documento_estado`,
                    `f`.`codigo` AS `fase_codigo`,
                    `f`.`nombre` AS `fase_nombre`,
                    (SELECT COUNT(*) FROM `ctt_paquete_documento_variables_contratacion_configuracion` AS `v`
                      WHERE `v`.`id_paquete_documento` = `p`.`id`) AS `variables`
                FROM `{$this->tabla}` AS `p`
                    INNER JOIN `ctt_documentos_contratacion_configuracion` AS `d` ON (`p`.`id_documento` = `d`.`id`)
                    INNER JOIN `ctt_fases_contratacion_configuracion` AS `f` ON (`d`.`id_fase` = `f`.`id`)
                WHERE `p`.`id_modalidad` = :id_modalidad{$filtroFase}
                ORDER BY `p`.`tipo`, `p`.`orden`";

        return $this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function idsDocumentos(int $idModalidad): array
    {
        $sql = "SELECT `id_documento` FROM `{$this->tabla}` WHERE `id_modalidad` = :id_modalidad";

        return array_map('intval', $this->ejecutar($sql, [':id_modalidad' => $idModalidad])->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * @param array<int, array{id_documento:int, tipo:string, orden:int, regla:?string}> $items
     * @return array<string, string[]>
     */
    public function reemplazar(int $idModalidad, array $items, int $idUser): array
    {
        $this->conexion->beginTransaction();

        try {
            $actuales = [];
            $filas    = $this->ejecutar(
                "SELECT `id_documento`, `plantilla_archivo` FROM `{$this->tabla}` WHERE `id_modalidad` = :id_modalidad FOR UPDATE",
                [':id_modalidad' => $idModalidad]
            )->fetchAll(PDO::FETCH_ASSOC);
            foreach ($filas as $fila) {
                $actuales[(int) $fila['id_documento']] = $fila;
            }

            $nuevos   = array_column($items, 'id_documento');
            $salen    = array_diff(array_keys($actuales), $nuevos);
            $archivos = ['plantillas' => []];

            foreach ($salen as $idDocumento) {
                if (!empty($actuales[$idDocumento]['plantilla_archivo'])) {
                    $archivos['plantillas'][] = (string) $actuales[$idDocumento]['plantilla_archivo'];
                }
                $this->ejecutar(
                    "DELETE FROM `{$this->tabla}` WHERE `id_modalidad` = :id_modalidad AND `id_documento` = :id_documento",
                    [':id_modalidad' => $idModalidad, ':id_documento' => $idDocumento]
                );
            }

            foreach ($items as $item) {
                $parametros = [
                    ':id_modalidad' => $idModalidad,
                    ':id_documento' => $item['id_documento'],
                    ':tipo'         => $item['tipo'],
                    ':orden'        => $item['orden'],
                    ':regla'        => $item['regla'],
                    ':id_user'      => $idUser,
                ];

                if (array_key_exists($item['id_documento'], $actuales)) {
                    $this->ejecutar(
                        "UPDATE `{$this->tabla}`
                         SET `tipo` = :tipo, `orden` = :orden, `regla` = :regla, `id_user_act` = :id_user
                         WHERE `id_modalidad` = :id_modalidad AND `id_documento` = :id_documento",
                        $parametros
                    );
                } else {
                    $this->ejecutar(
                        "INSERT INTO `{$this->tabla}` (`id_modalidad`, `id_documento`, `tipo`, `orden`, `regla`, `id_user_reg`)
                         VALUES (:id_modalidad, :id_documento, :tipo, :orden, :regla, :id_user)",
                        $parametros
                    );
                }
            }

            $this->conexion->commit();

            return $archivos;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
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
