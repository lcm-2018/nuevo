<?php

declare(strict_types=1);

namespace Src\Contratacion\Terceros\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class TiposDocumentoRepositorio
{
    /** @var string */
    private $tabla = 'tb_tipos_documento';
    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function listar(): array
    {
        $sql = "SELECT `id_tipodoc`, `codigo`, `codigo_ne`, `descripcion`
                FROM `{$this->tabla}`
                ORDER BY `id_tipodoc`";

        return $this->ejecutar($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT `id_tipodoc`, `codigo`, `codigo_ne`, `descripcion`
                FROM `{$this->tabla}`
                WHERE `id_tipodoc` = :id";

        $fila = $this->ejecutar($sql, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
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
