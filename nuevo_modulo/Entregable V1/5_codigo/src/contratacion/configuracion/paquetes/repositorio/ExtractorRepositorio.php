<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class ExtractorRepositorio
{
    /** @var string */
    private $tabla = 'ctt_paquete_documentos_contratacion_configuracion';
    /** @var string */
    private $tablaVariables = 'ctt_paquete_documento_variables_contratacion_configuracion';
    /** @var string */
    private $tablaCatalogo = 'ctt_variables_contratacion_configuracion';
    /** @var string */
    private $tablaCategorias = 'ctt_categorias_variables_contratacion_configuracion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function obtenerItem(int $idModalidad, int $idDocumento): ?array
    {
        $sql = "SELECT
                    `p`.`id`,
                    `p`.`id_documento`,
                    `p`.`plantilla_nombre`,
                    `p`.`plantilla_archivo`,
                    `p`.`plantilla_fecha`,
                    `d`.`nombre` AS `documento`
                FROM `{$this->tabla}` AS `p`
                    INNER JOIN `ctt_documentos_contratacion_configuracion` AS `d` ON (`p`.`id_documento` = `d`.`id`)
                WHERE `p`.`id_modalidad` = :id_modalidad AND `p`.`id_documento` = :id_documento";

        $item = $this->ejecutar($sql, [':id_modalidad' => $idModalidad, ':id_documento' => $idDocumento])->fetch(PDO::FETCH_ASSOC);

        return $item ?: null;
    }

    public function variables(int $idPaquete): array
    {
        $sql = "SELECT `pv`.`tag`, `pv`.`texto_ejemplo`, `v`.`descripcion`, `c`.`nombre` AS `categoria`
                FROM `{$this->tablaVariables}` AS `pv`
                    INNER JOIN `{$this->tablaCatalogo}` AS `v` ON (`v`.`tag` = `pv`.`tag`)
                    INNER JOIN `{$this->tablaCategorias}` AS `c` ON (`c`.`id` = `v`.`id_categoria`)
                WHERE `pv`.`id_paquete_documento` = :id
                ORDER BY `pv`.`orden`, `pv`.`id`";

        return $this->ejecutar($sql, [':id' => $idPaquete])->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param string[] $tags
     * @return array<string, int>
     */
    public function estadosCatalogo(array $tags): array
    {
        if (count($tags) === 0) {
            return [];
        }

        $marcas     = [];
        $parametros = [];
        foreach (array_values($tags) as $i => $tag) {
            $marcas[]               = ":tag{$i}";
            $parametros[":tag{$i}"] = $tag;
        }

        $sql = "SELECT `tag`, `estado` FROM `{$this->tablaCatalogo}` WHERE `tag` IN (" . implode(', ', $marcas) . ')';

        return array_map('intval', $this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    public function guardarPlantilla(int $idPaquete, string $nombre, string $archivo, int $idUser): void
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `plantilla_nombre` = :nombre, `plantilla_archivo` = :archivo, `plantilla_fecha` = NOW(), `id_user_act` = :id_user
                WHERE `id` = :id";

        $this->ejecutar($sql, [':nombre' => $nombre, ':archivo' => $archivo, ':id_user' => $idUser, ':id' => $idPaquete]);
    }

    public function quitarPlantilla(int $idPaquete, int $idUser): void
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `plantilla_nombre` = NULL, `plantilla_archivo` = NULL, `plantilla_fecha` = NULL, `id_user_act` = :id_user
                WHERE `id` = :id";

        $this->ejecutar($sql, [':id_user' => $idUser, ':id' => $idPaquete]);
    }

    /**
     * @param array<int, array{tag:string, texto:?string}> $variables
     * @param array<int, array{tag:string, descripcion:string, id_categoria:int}> $nuevas
     */
    public function guardarVariables(int $idPaquete, array $variables, array $nuevas, int $idUser): void
    {
        $this->conexion->beginTransaction();

        try {
            foreach ($nuevas as $nueva) {
                $this->ejecutar(
                    "INSERT INTO `{$this->tablaCatalogo}` (`tag`, `descripcion`, `id_categoria`, `tipo_dato`, `opciones`, `id_user_reg`)
                     VALUES (:tag, :descripcion, :id_categoria, :tipo_dato, :opciones, :id_user)",
                    [':tag' => $nueva['tag'], ':descripcion' => $nueva['descripcion'], ':id_categoria' => $nueva['id_categoria'], ':tipo_dato' => $nueva['tipo_dato'], ':opciones' => $nueva['opciones'], ':id_user' => $idUser]
                );
            }

            $this->ejecutar("DELETE FROM `{$this->tablaVariables}` WHERE `id_paquete_documento` = :id", [':id' => $idPaquete]);

            foreach (array_values($variables) as $orden => $variable) {
                $this->ejecutar(
                    "INSERT INTO `{$this->tablaVariables}` (`id_paquete_documento`, `tag`, `texto_ejemplo`, `orden`)
                     VALUES (:id, :tag, :texto, :orden)",
                    [':id' => $idPaquete, ':tag' => $variable['tag'], ':texto' => $variable['texto'], ':orden' => $orden + 1]
                );
            }

            $this->conexion->commit();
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
            $stmt->bindValue($clave, $valor, is_int($valor) ? PDO::PARAM_INT : ($valor === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tabla}.");
        }

        return $stmt;
    }
}
