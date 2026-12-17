<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class ExpedienteDocumentosRepositorio
{
    /** @var string */
    private $tabla = 'ctt_expediente_documentos_contratacion';
    /** @var string[] */
    private $fasesPrecontratacion = ['I', 'II'];

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * @return string[]
     */
    public function fasesPrecontratacion(): array
    {
        return $this->fasesPrecontratacion;
    }

    /**
     * @return array<int, int>
     */
    public function decisiones(int $idExpediente): array
    {
        $sql = "SELECT `id_documento`, `aplica` FROM `{$this->tabla}` WHERE `id_expediente` = :id_expediente";

        $decisiones = [];
        foreach ($this->ejecutar($sql, [':id_expediente' => $idExpediente])->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $decisiones[(int) $fila['id_documento']] = (int) $fila['aplica'];
        }

        return $decisiones;
    }

    /**
     * @param array<int, int> $decisiones
     */
    public function guardarDecisiones(int $idExpediente, array $decisiones, int $idUser): void
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "INSERT INTO `{$this->tabla}` (`id_expediente`, `id_documento`, `aplica`, `id_user_reg`)
                    VALUES (:id_expediente, :id_documento, :aplica, :id_user)
                    ON DUPLICATE KEY UPDATE `aplica` = VALUES(`aplica`), `id_user_act` = :id_user_act";

            foreach ($decisiones as $idDocumento => $aplica) {
                $this->ejecutar($sql, [
                    ':id_expediente' => $idExpediente,
                    ':id_documento'  => (int) $idDocumento,
                    ':aplica'        => (int) $aplica,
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
