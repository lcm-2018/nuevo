<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Repositorio;

use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

class ExpedienteEmisionRepositorio
{
    /** @var string */
    private $tabla = 'ctt_expediente_emisiones_contratacion';
    /** @var string */
    private $tablaGenerados = 'ctt_expediente_generados_contratacion';
    /** @var string */
    private $tablaExpedientes = 'ctt_expedientes_contratacion';

    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function contexto(int $idExpediente): ?array
    {
        $sql = "SELECT `x`.`codigo`, `v`.`anio` AS `vigencia`,
                       CONCAT(`m`.`codigo`, ' - ', `m`.`nombre`) AS `modalidad`,
                       CONCAT(`p`.`codigo`, ' - ', `p`.`nombre`) AS `perfil`
                FROM `{$this->tablaExpedientes}` AS `x`
                    INNER JOIN `tb_vigencias` AS `v` ON (`x`.`id_vigencia` = `v`.`id_vigencia`)
                    INNER JOIN `ctt_modalidades_contratacion_configuracion` AS `m` ON (`x`.`id_modalidad` = `m`.`id`)
                    INNER JOIN `ctt_perfiles_contratacion_configuracion` AS `p` ON (`x`.`id_perfil` = `p`.`id`)
                WHERE `x`.`id` = :id";

        $fila = $this->ejecutar($sql, [':id' => $idExpediente])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function cambiarEstado(int $idExpediente, string $desde, string $hasta, int $idUser): bool
    {
        $campos = '';
        if ($hasta === 'VALIDADO') {
            $campos = ', `fec_validado` = NOW(), `id_user_validado` = :id_user_campo';
        } elseif ($hasta === 'EMITIDO') {
            $campos = ', `fec_emitido` = NOW(), `id_user_emitido` = :id_user_campo';
        } elseif ($hasta === 'BORRADOR') {
            $campos = ', `fec_validado` = NULL, `id_user_validado` = NULL';
        }

        $sql = "UPDATE `{$this->tablaExpedientes}` SET `estado` = :hasta, `id_user_act` = :id_user{$campos}
                WHERE `id` = :id AND `estado` = :desde";

        $parametros = [':hasta' => $hasta, ':id_user' => $idUser, ':id' => $idExpediente, ':desde' => $desde];
        if (strpos($campos, ':id_user_campo') !== false) {
            $parametros[':id_user_campo'] = $idUser;
        }

        return $this->ejecutar($sql, $parametros)->rowCount() > 0;
    }

    public function obtenerVigente(int $idExpediente): ?array
    {
        $sql = "SELECT `e`.`id`, `e`.`numero`, `e`.`id_carga`, `e`.`huella`, `e`.`snapshot`, `e`.`total_contratos`, `e`.`total_documentos`, `e`.`con_faltantes`, `e`.`fec_reg`, `u`.`login` AS `usuario`
                FROM `{$this->tabla}` AS `e`
                    INNER JOIN `seg_usuarios_sistema` AS `u` ON (`e`.`id_user_reg` = `u`.`id_usuario`)
                WHERE `e`.`id_expediente` = :id_expediente AND `e`.`vigente` = 1";

        $fila = $this->ejecutar($sql, [':id_expediente' => $idExpediente])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function siguienteNumero(int $idExpediente): int
    {
        $sql = "SELECT COALESCE(MAX(`numero`), 0) + 1 FROM `{$this->tabla}` WHERE `id_expediente` = :id_expediente";

        return (int) $this->ejecutar($sql, [':id_expediente' => $idExpediente])->fetchColumn();
    }

    public function listarGenerados(int $idEmision): array
    {
        $sql = "SELECT `g`.`id`, `g`.`id_contrato`, `g`.`tipo`, `g`.`id_documento`, `g`.`nombre`, `g`.`archivo`, `g`.`faltantes`, `g`.`version`, `g`.`origen`
                FROM `{$this->tablaGenerados}` AS `g`
                WHERE `g`.`id_emision` = :id_emision AND `g`.`tipo` = 'DOCUMENTO' AND `g`.`vigente` = 1
                ORDER BY `g`.`id_contrato`, `g`.`id_documento`";

        return $this->ejecutar($sql, [':id_emision' => $idEmision])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerGenerado(int $idEmision, int $id): ?array
    {
        $sql = "SELECT `id`, `id_contrato`, `tipo`, `id_documento`, `nombre`, `archivo`
                FROM `{$this->tablaGenerados}`
                WHERE `id_emision` = :id_emision AND `id` = :id AND `vigente` = 1";

        $fila = $this->ejecutar($sql, [':id_emision' => $idEmision, ':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function generadosDeContrato(int $idEmision, int $idContrato): array
    {
        $sql = "SELECT `id`, `tipo`, `id_documento`, `nombre`, `archivo`
                FROM `{$this->tablaGenerados}`
                WHERE `id_emision` = :id_emision AND `id_contrato` = :id_contrato AND `tipo` = 'DOCUMENTO' AND `vigente` = 1
                ORDER BY `id_documento`";

        return $this->ejecutar($sql, [':id_emision' => $idEmision, ':id_contrato' => $idContrato])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrarEmision(int $idExpediente, array $emision, array $generados, int $idUser): int
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "UPDATE `{$this->tabla}` SET `vigente` = 0, `id_user_act` = :id_user WHERE `id_expediente` = :id_expediente AND `vigente` = 1";
            $this->ejecutar($sql, [':id_user' => $idUser, ':id_expediente' => $idExpediente]);

            $sql = "INSERT INTO `{$this->tabla}`
                        (`id_expediente`, `numero`, `vigente`, `id_carga`, `huella`, `snapshot`, `total_contratos`, `total_documentos`, `con_faltantes`, `id_user_reg`)
                    VALUES
                        (:id_expediente, :numero, 1, :id_carga, :huella, :snapshot, :contratos, :documentos, :faltantes, :id_user)";
            $this->ejecutar($sql, [
                ':id_expediente' => $idExpediente,
                ':numero'        => (int) $emision['numero'],
                ':id_carga'      => (int) $emision['id_carga'],
                ':huella'        => (string) $emision['huella'],
                ':snapshot'      => $this->json($emision['snapshot']),
                ':contratos'     => (int) $emision['total_contratos'],
                ':documentos'    => count($generados),
                ':faltantes'     => (int) $emision['con_faltantes'],
                ':id_user'       => $idUser,
            ]);
            $idEmision = (int) $this->conexion->lastInsertId();

            $sql = "INSERT INTO `{$this->tablaGenerados}`
                        (`id_emision`, `id_expediente`, `id_contrato`, `tipo`, `id_documento`, `nombre`, `archivo`, `valores`, `faltantes`, `version`, `vigente`, `id_user_reg`)
                    VALUES
                        (:id_emision, :id_expediente, :id_contrato, :tipo, :id_documento, :nombre, :archivo, :valores, :faltantes, 1, 1, :id_user)";
            foreach ($generados as $generado) {
                $this->ejecutar($sql, [
                    ':id_emision'    => $idEmision,
                    ':id_expediente' => $idExpediente,
                    ':id_contrato'   => (int) $generado['id_contrato'],
                    ':tipo'          => (string) $generado['tipo'],
                    ':id_documento'  => (int) $generado['id_documento'],
                    ':nombre'        => (string) $generado['nombre'],
                    ':archivo'       => (string) $generado['archivo'],
                    ':valores'       => $this->json($generado['valores']),
                    ':faltantes'     => $this->json($generado['faltantes']),
                    ':id_user'       => $idUser,
                ]);
            }

            $this->conexion->commit();

            return $idEmision;
        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    public function registrarCorreccion(int $idEmision, int $idExpediente, int $idContrato, array $campos, array $generados, int $idUser): void
    {
        $this->conexion->beginTransaction();

        try {
            $sql = "UPDATE `ctt_expediente_contratos_contratacion`
                    SET `nombre` = :nombre, `cc` = :cc, `correo` = :correo, `telefono` = :telefono, `datos` = :datos
                    WHERE `id` = :id AND `id_expediente` = :id_expediente";
            $this->ejecutar($sql, [
                ':nombre'        => (string) $campos['nombre'],
                ':cc'            => (string) $campos['cc'],
                ':correo'        => (string) $campos['correo'],
                ':telefono'      => (string) $campos['telefono'],
                ':datos'         => $this->json($campos['datos']),
                ':id'            => $idContrato,
                ':id_expediente' => $idExpediente,
            ]);

            $sql = "SELECT COALESCE(MAX(`version`), 0) + 1 FROM `{$this->tablaGenerados}` WHERE `id_emision` = :id_emision AND `id_contrato` = :id_contrato";
            $version = (int) $this->ejecutar($sql, [':id_emision' => $idEmision, ':id_contrato' => $idContrato])->fetchColumn();

            $sql = "UPDATE `{$this->tablaGenerados}` SET `vigente` = 0 WHERE `id_emision` = :id_emision AND `id_contrato` = :id_contrato AND `vigente` = 1";
            $this->ejecutar($sql, [':id_emision' => $idEmision, ':id_contrato' => $idContrato]);

            $sql = "INSERT INTO `{$this->tablaGenerados}`
                        (`id_emision`, `id_expediente`, `id_contrato`, `tipo`, `id_documento`, `nombre`, `archivo`, `valores`, `faltantes`, `version`, `origen`, `vigente`, `id_user_reg`)
                    VALUES
                        (:id_emision, :id_expediente, :id_contrato, :tipo, :id_documento, :nombre, :archivo, :valores, :faltantes, :version, 'CORRECCION', 1, :id_user)";
            foreach ($generados as $generado) {
                $this->ejecutar($sql, [
                    ':id_emision'    => $idEmision,
                    ':id_expediente' => $idExpediente,
                    ':id_contrato'   => $idContrato,
                    ':tipo'          => (string) $generado['tipo'],
                    ':id_documento'  => (int) $generado['id_documento'],
                    ':nombre'        => (string) $generado['nombre'],
                    ':archivo'       => (string) $generado['archivo'],
                    ':valores'       => $this->json($generado['valores']),
                    ':faltantes'     => $this->json($generado['faltantes']),
                    ':version'       => $version,
                    ':id_user'       => $idUser,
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

    private function json(array $datos): string
    {
        $json = json_encode($datos === [] ? new \stdClass() : $datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('No fue posible codificar los datos de la emisión.');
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
