<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class ExpedienteCargaRepositorio
{
    /** @var string */
    private $tabla = 'ctt_expediente_cargas_contratacion';
    /** @var string */
    private $tablaContratos = 'ctt_expediente_contratos_contratacion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function obtenerVigente(int $idExpediente): ?array
    {
        $sql = "SELECT `c`.`id`, `c`.`archivo_nombre`, `c`.`archivo`, `c`.`huella`, `c`.`comunes`, `c`.`total_contratos`, `c`.`vacios`, `c`.`fec_reg`, `u`.`login` AS `usuario`
                FROM `{$this->tabla}` AS `c`
                    INNER JOIN `seg_usuarios_sistema` AS `u` ON (`c`.`id_user_reg` = `u`.`id_usuario`)
                WHERE `c`.`id_expediente` = :id_expediente AND `c`.`vigente` = 1";

        $fila = $this->ejecutar($sql, [':id_expediente' => $idExpediente])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function anularVigente(int $idExpediente, string $motivo, int $idUser): bool
    {
        $sql = "UPDATE `{$this->tabla}`
                SET `vigente` = 0, `anulada` = 1, `motivo_anulacion` = :motivo, `id_user_act` = :id_user
                WHERE `id_expediente` = :id_expediente AND `vigente` = 1";

        return $this->ejecutar($sql, [':motivo' => $motivo, ':id_user' => $idUser, ':id_expediente' => $idExpediente])->rowCount() > 0;
    }

    public function listarContratos(int $idCarga): array
    {
        $sql = "SELECT `id`, `numero`, `nombre`, `cc`, `correo`, `telefono`, `datos`
                FROM `{$this->tablaContratos}`
                WHERE `id_carga` = :id_carga
                ORDER BY `numero`";

        return $this->ejecutar($sql, [':id_carga' => $idCarga])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function actualizarTercero(int $id, string $nombre, string $correo, string $telefono): bool
    {
        $sql = "UPDATE `{$this->tablaContratos}`
                SET `nombre` = :nombre, `correo` = :correo, `telefono` = :telefono
                WHERE `id` = :id AND (`nombre` <> :nombre_c OR `correo` <> :correo_c OR `telefono` <> :telefono_c)";

        return $this->ejecutar($sql, [
            ':nombre'     => mb_substr($nombre, 0, 200),
            ':correo'     => mb_substr($correo, 0, 150),
            ':telefono'   => mb_substr($telefono, 0, 30),
            ':nombre_c'   => mb_substr($nombre, 0, 200),
            ':correo_c'   => mb_substr($correo, 0, 150),
            ':telefono_c' => mb_substr($telefono, 0, 30),
            ':id'         => $id,
        ])->rowCount() > 0;
    }

    public function obtenerContrato(int $idCarga, int $id): ?array
    {
        $sql = "SELECT `id`, `numero`, `nombre`, `cc`, `correo`, `telefono`, `datos`
                FROM `{$this->tablaContratos}`
                WHERE `id_carga` = :id_carga AND `id` = :id";

        $fila = $this->ejecutar($sql, [':id_carga' => $idCarga, ':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function contarContratos(int $idCarga): int
    {
        $sql = "SELECT COUNT(*) FROM `{$this->tablaContratos}` WHERE `id_carga` = :id_carga";

        return (int) $this->ejecutar($sql, [':id_carga' => $idCarga])->fetchColumn();
    }

    public function eliminarContrato(int $idCarga, int $id, int $idUser): bool
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "DELETE FROM `{$this->tablaContratos}` WHERE `id_carga` = :id_carga AND `id` = :id";
            $borrado = $this->ejecutar($sql, [':id_carga' => $idCarga, ':id' => $id])->rowCount() > 0;

            if ($borrado) {
                $sql = "UPDATE `{$this->tabla}` SET `total_contratos` = (SELECT COUNT(*) FROM `{$this->tablaContratos}` WHERE `id_carga` = :id_carga_c), `id_user_act` = :id_user WHERE `id` = :id_carga";
                $this->ejecutar($sql, [':id_carga_c' => $idCarga, ':id_user' => $idUser, ':id_carga' => $idCarga]);
            }

            $this->conexion->commit();

            return $borrado;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function reemplazar(int $idExpediente, array $carga, array $contratos, int $idUser): int
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "UPDATE `{$this->tabla}` SET `vigente` = 0, `id_user_act` = :id_user WHERE `id_expediente` = :id_expediente AND `vigente` = 1";
            $this->ejecutar($sql, [':id_user' => $idUser, ':id_expediente' => $idExpediente]);

            $sql = "INSERT INTO `{$this->tabla}`
                        (`id_expediente`, `vigente`, `archivo_nombre`, `archivo`, `huella`, `comunes`, `total_contratos`, `vacios`, `id_user_reg`)
                    VALUES
                        (:id_expediente, 1, :archivo_nombre, :archivo, :huella, :comunes, :total, :vacios, :id_user)";
            $this->ejecutar($sql, [
                ':id_expediente'  => $idExpediente,
                ':archivo_nombre' => $carga['archivo_nombre'],
                ':archivo'        => $carga['archivo'],
                ':huella'         => $carga['huella'],
                ':comunes'        => $this->json($carga['comunes']),
                ':total'          => count($contratos),
                ':vacios'         => (int) $carga['vacios'],
                ':id_user'        => $idUser,
            ]);
            $idCarga = (int) $this->conexion->lastInsertId();

            $sql = "INSERT INTO `{$this->tablaContratos}`
                        (`id_carga`, `id_expediente`, `numero`, `nombre`, `cc`, `correo`, `telefono`, `datos`, `id_user_reg`)
                    VALUES
                        (:id_carga, :id_expediente, :numero, :nombre, :cc, :correo, :telefono, :datos, :id_user)";
            foreach ($contratos as $contrato) {
                $this->ejecutar($sql, [
                    ':id_carga'      => $idCarga,
                    ':id_expediente' => $idExpediente,
                    ':numero'        => (int) $contrato['numero'],
                    ':nombre'        => $contrato['nombre'],
                    ':cc'            => $contrato['cc'],
                    ':correo'        => $contrato['correo'],
                    ':telefono'      => $contrato['telefono'],
                    ':datos'         => $this->json($contrato['datos']),
                    ':id_user'       => $idUser,
                ]);
            }

            $this->conexion->commit();

            return $idCarga;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    private function json(array $datos): string
    {
        $json = json_encode($datos === [] ? new \stdClass() : $datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('No fue posible codificar los datos de la carga.');
        }

        return $json;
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
