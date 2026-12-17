<?php

declare(strict_types=1);

namespace Src\Common\Log\Repositorio;

use PDO;
use RuntimeException;

class LogEventosRepositorio
{
    /** @var string */
    private $tabla = 'ctt_log_eventos';
    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    public function insertar(array $evento): void
    {
        $sql = "INSERT INTO `{$this->tabla}` (`nivel`, `modulo`, `accion`, `evento`, `id_usuario`, `usuario`, `ip`)
                VALUES (:nivel, :modulo, :accion, :evento, :id_usuario, :usuario, :ip)";

        $stmt = $this->conexion->prepare($sql);

        foreach ($evento as $campo => $valor) {
            $tipo = $valor === null ? PDO::PARAM_NULL : (is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
            $stmt->bindValue(':' . $campo, $valor, $tipo);
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al registrar el evento en {$this->tabla}.");
        }
    }
}
