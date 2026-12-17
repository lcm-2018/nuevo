<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Datos\Manager;

use Config\Clases\Conexion;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Contratacion\Expediente\Repositorio\ExpedienteContractualRepositorio;
use Src\Contratacion\Ejecucion\Datos\Helper\DatosEjecucionHelper;
use Src\Contratacion\Ejecucion\Datos\Repositorio\DatosEjecucionRepositorio;
use Throwable;

class DatosEjecucionManager
{
    /** @var string */
    private $modulo = 'Datos de ejecución';
    /** @var string */
    private $fase = 'IV';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var DatosEjecucionRepositorio */
    private $repositorio;
    /** @var ExpedienteContractualRepositorio */
    private $contractual;
    /** @var DatosEjecucionHelper */
    private $helper;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new DatosEjecucionRepositorio($conexion);
        $this->contractual = new ExpedienteContractualRepositorio($conexion);
        $this->helper      = new DatosEjecucionHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function obtener(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id       = (int) ($datos['id'] ?? 0);
            $contrato = $this->contractual->contrato($id, $this->fase);
            if ($contrato === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El contrato no está disponible.');
                $this->logger->advertencia($this->modulo, 'obtener', "El contrato no está disponible (id {$id})");
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setDatos(['datos' => $this->helper->formatear($this->repositorio->obtener($id))]);
        } catch (Throwable $e) {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje($this->mensajeError);
            $respuesta->setDatos([]);
            $this->logger->error($this->modulo, 'obtener', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        }

        return $respuesta;
    }
}
