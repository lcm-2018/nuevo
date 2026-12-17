<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Helper;

use Config\Clases\Sesion;
use PDO;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\TrazabilidadRepositorio;
use Throwable;

class TrazabilidadHelper
{
    /** @var string */
    private $modulo = 'Trazabilidad de documentos';
    /** @var int */
    private $maxResumen = 500;
    /** @var int */
    private $maxUsuario = 100;
    /** @var int */
    private $maxNombre = 200;

    /** @var TrazabilidadRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;

    public function __construct(PDO $conexion)
    {
        $this->repositorio = new TrazabilidadRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
    }

    public function registrarDocumento(array $modalidad, array $item, string $accion, string $resumen, array $cambios = []): void
    {
        $this->registrar('DOCUMENTO', $modalidad, $item, $accion, $resumen, $cambios);
    }

    public function documento(int $idModalidad, int $idDocumento, int $limite): array
    {
        try {
            return $this->repositorio->listarDocumento($idModalidad, $idDocumento, $limite);
        } catch (Throwable $e) {
            $this->logger->error($this->modulo, 'documento', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

            return [];
        }
    }

    private function registrar(string $ambito, array $modalidad, ?array $item, string $accion, string $resumen, array $cambios): void
    {
        try {
            $idUsuario = (int) Sesion::IdUser();
            $json      = count($cambios) > 0 ? json_encode($cambios, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) : false;

            $this->repositorio->registrar([
                'ambito'           => $ambito,
                'id_modalidad'     => (int) $modalidad['id'],
                'id_documento'     => $item !== null ? (int) $item['id_documento'] : null,
                'codigo_modalidad' => (string) $modalidad['codigo'],
                'nombre_documento' => $item !== null ? mb_substr((string) $item['documento'], 0, $this->maxNombre) : null,
                'accion'           => $accion,
                'resumen'          => mb_substr($resumen, 0, $this->maxResumen),
                'cambios'          => $json !== false ? $json : null,
                'id_usuario'       => $idUsuario > 0 ? $idUsuario : null,
                'usuario'          => mb_substr((string) (Sesion::User() ?: 'Sistema'), 0, $this->maxUsuario),
                'ip'               => (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'),
            ]);
        } catch (Throwable $e) {
            $this->logger->error($this->modulo, $accion, $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        }
    }
}
