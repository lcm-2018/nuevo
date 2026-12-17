<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;

class ExpedientePlantillasRepositorio
{
    /** @var string */
    private $tabla = 'ctt_expediente_plantillas_contratacion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function obtener(int $idExpediente, string $tipo, int $idDocumento): ?array
    {
        $sql = "SELECT `id`, `tipo`, `id_documento`, `plantilla_nombre`, `plantilla_archivo`, `plantilla_fecha`
                FROM `{$this->tabla}`
                WHERE `id_expediente` = :id_expediente AND `tipo` = :tipo AND `id_documento` = :id_documento";

        $fila = $this->ejecutar($sql, [':id_expediente' => $idExpediente, ':tipo' => $tipo, ':id_documento' => $idDocumento])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    /**
     * @return array<string, array>
     */
    public function listar(int $idExpediente): array
    {
        $sql = "SELECT `tipo`, `id_documento`, `plantilla_nombre`, `plantilla_fecha`
                FROM `{$this->tabla}`
                WHERE `id_expediente` = :id_expediente";

        $copias = [];
        foreach ($this->ejecutar($sql, [':id_expediente' => $idExpediente])->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $copias[$fila['tipo'] . ':' . (int) $fila['id_documento']] = $fila;
        }

        return $copias;
    }

    public function guardar(int $idExpediente, string $tipo, int $idDocumento, string $nombre, string $archivo, int $idUser): void
    {
        $sql = "INSERT INTO `{$this->tabla}`
                    (`id_expediente`, `tipo`, `id_documento`, `plantilla_nombre`, `plantilla_archivo`, `plantilla_fecha`, `id_user_reg`)
                VALUES
                    (:id_expediente, :tipo, :id_documento, :nombre, :archivo, NOW(), :id_user)
                ON DUPLICATE KEY UPDATE
                    `plantilla_nombre` = VALUES(`plantilla_nombre`),
                    `plantilla_archivo` = VALUES(`plantilla_archivo`),
                    `plantilla_fecha` = NOW(),
                    `id_user_act` = :id_user_act";

        $this->ejecutar($sql, [
            ':id_expediente' => $idExpediente,
            ':tipo'          => $tipo,
            ':id_documento'  => $idDocumento,
            ':nombre'        => $nombre,
            ':archivo'       => $archivo,
            ':id_user'       => $idUser,
            ':id_user_act'   => $idUser,
        ]);
    }

    public function eliminar(int $idExpediente, string $tipo, int $idDocumento): void
    {
        $sql = "DELETE FROM `{$this->tabla}`
                WHERE `id_expediente` = :id_expediente AND `tipo` = :tipo AND `id_documento` = :id_documento";

        $this->ejecutar($sql, [':id_expediente' => $idExpediente, ':tipo' => $tipo, ':id_documento' => $idDocumento]);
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
