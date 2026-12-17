<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Repositorio;

use PDO;
use RuntimeException;

class TrazabilidadRepositorio
{
    /** @var string */
    private $tabla = 'ctt_trazabilidad_documentos_contratacion_configuracion';
    /** @var PDO */
    private $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
        $this->conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function registrar(array $traza): void
    {
        $sql = "INSERT INTO `{$this->tabla}`
                    (`ambito`, `id_modalidad`, `id_documento`, `codigo_modalidad`, `nombre_documento`, `accion`, `resumen`, `cambios`, `id_usuario`, `usuario`, `ip`)
                VALUES
                    (:ambito, :id_modalidad, :id_documento, :codigo_modalidad, :nombre_documento, :accion, :resumen, :cambios, :id_usuario, :usuario, :ip)";

        $stmt = $this->conexion->prepare($sql);

        foreach ($traza as $campo => $valor) {
            $tipo = $valor === null ? PDO::PARAM_NULL : (is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
            $stmt->bindValue(':' . $campo, $valor, $tipo);
        }

        if (!$stmt->execute()) {
            throw new RuntimeException("Error al registrar la trazabilidad en {$this->tabla}.");
        }
    }

    public function listarDocumento(int $idModalidad, int $idDocumento, int $limite): array
    {
        $sql = "SELECT `id`, `fecha`, `accion`, `resumen`, `cambios`, `usuario`
                FROM `{$this->tabla}`
                WHERE `ambito` = 'DOCUMENTO' AND `id_modalidad` = :id_modalidad AND `id_documento` = :id_documento
                ORDER BY `fecha` DESC, `id` DESC
                LIMIT :limite";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_modalidad', $idModalidad, PDO::PARAM_INT);
        $stmt->bindValue(':id_documento', $idDocumento, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
