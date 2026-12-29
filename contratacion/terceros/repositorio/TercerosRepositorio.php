<?php

declare(strict_types=1);

namespace Src\Contratacion\Terceros\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class TercerosRepositorio
{
    /** @var string */
    private $tabla = 'tb_terceros';
    /** @var int */
    private $porLote = 500;
    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * @param string[] $documentos
     * @return array<string, array>
     */
    public function porDocumentos(array $documentos): array
    {
        $documentos = array_values(array_unique(array_filter(array_map('strval', $documentos), function (string $documento): bool {
            return $documento !== '';
        })));

        $terceros = [];
        foreach (array_chunk($documentos, $this->porLote) as $lote) {
            $marcas     = [];
            $parametros = [];
            foreach ($lote as $i => $documento) {
                $marcas[]                = ":documento{$i}";
                $parametros[":documento{$i}"] = $documento;
            }

            $sql = "SELECT `id_tercero`, `nit_tercero`, `dv`, `nom_tercero`, `dir_tercero`, `tel_tercero`, `email`, `estado`, `tipo_doc`
                    FROM `{$this->tabla}`
                    WHERE `nit_tercero` IN (" . implode(', ', $marcas) . ')';

            foreach ($this->ejecutar($sql, $parametros)->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $terceros[(string) $fila['nit_tercero']] = $fila;
            }
        }

        return $terceros;
    }

    public function porDocumento(string $documento): ?array
    {
        $terceros = $this->porDocumentos([$documento]);

        return $terceros[$documento] ?? null;
    }

    public function buscar(string $termino, int $limite): array
    {
        $escapado = addcslashes($termino, '\\%_');
        $limite   = max(1, min(50, $limite));

        $sql = "SELECT `id_tercero`, `nit_tercero`, `dv`, `nom_tercero`
                FROM `{$this->tabla}`
                WHERE `estado` = '1' AND (`nit_tercero` LIKE :documento OR `nom_tercero` LIKE :nombre)
                ORDER BY `nom_tercero`
                LIMIT {$limite}";

        return $this->ejecutar($sql, [':documento' => $escapado . '%', ':nombre' => '%' . $escapado . '%'])->fetchAll(PDO::FETCH_ASSOC);
    }

    private function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = $this->conexion->prepare($sql);

        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor, PDO::PARAM_STR);
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al ejecutar la consulta en {$this->tabla}.");
        }

        return $stmt;
    }
}
