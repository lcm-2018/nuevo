<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class FormularioContractualRepositorio
{
    /** @var string */
    private $tabla;
    /** @var string */
    private $columna;
    /** @var string */
    private $tablaPaqueteVariables = 'ctt_paquete_documento_variables_contratacion_configuracion';
    /** @var string */
    private $tablaVariables = 'ctt_variables_contratacion_configuracion';
    /** @var string */
    private $tablaCategorias = 'ctt_categorias_variables_contratacion_configuracion';
    /** @var string */
    private $categoria = 'formulario';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion, string $tabla = 'ctt_contractual_formulario_contratacion', string $columna = 'id_contractual')
    {
        $this->conexion = $conexion;
        $this->tabla    = $tabla;
        $this->columna  = $columna;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function camposDelPaquete(int $idPaquete): array
    {
        $sql = "SELECT `v`.`tag`, `v`.`descripcion`, `v`.`tipo_dato`, `v`.`opciones`
                FROM `{$this->tablaPaqueteVariables}` AS `pv`
                    INNER JOIN `{$this->tablaVariables}` AS `v` ON (`v`.`tag` = `pv`.`tag`)
                    INNER JOIN `{$this->tablaCategorias}` AS `c` ON (`c`.`id` = `v`.`id_categoria`)
                WHERE `pv`.`id_paquete_documento` = :id_paquete AND `v`.`estado` = 1 AND LOWER(`c`.`nombre`) = :categoria
                ORDER BY `pv`.`orden`, `pv`.`id`";

        return $this->ejecutar($sql, [':id_paquete' => $idPaquete, ':categoria' => $this->categoria])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function valores(int $idReferencia): array
    {
        $sql = "SELECT `tag`, `valor` FROM `{$this->tabla}` WHERE `{$this->columna}` = :id_referencia";
        $valores = [];
        foreach ($this->ejecutar($sql, [':id_referencia' => $idReferencia])->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $valores[(string) $fila['tag']] = (string) $fila['valor'];
        }

        return $valores;
    }

    public function guardar(int $idReferencia, array $valores, int $idUser): void
    {
        $this->conexion->beginTransaction();

        try {
            $guardar = "INSERT INTO `{$this->tabla}` (`{$this->columna}`, `tag`, `valor`, `id_user_reg`)
                        VALUES (:id_referencia, :tag, :valor, :id_user)
                        ON DUPLICATE KEY UPDATE `valor` = VALUES(`valor`), `id_user_act` = :id_user_act";
            $borrar  = "DELETE FROM `{$this->tabla}` WHERE `{$this->columna}` = :id_referencia AND `tag` = :tag";

            foreach ($valores as $tag => $valor) {
                if ((string) $valor === '') {
                    $this->ejecutar($borrar, [':id_referencia' => $idReferencia, ':tag' => (string) $tag]);
                    continue;
                }
                $this->ejecutar($guardar, [
                    ':id_referencia' => $idReferencia,
                    ':tag'           => (string) $tag,
                    ':valor'         => (string) $valor,
                    ':id_user'       => $idUser,
                    ':id_user_act'   => $idUser,
                ]);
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
            $stmt->bindValue($clave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tabla}.");
        }

        return $stmt;
    }
}
