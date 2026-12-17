<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\Paquetes\Manager\ExtractorManager;
use Src\Contratacion\Configuracion\Paquetes\Manager\PaquetesManager;
use Src\Contratacion\Configuracion\Paquetes\Manager\PlantillaDocumentoManager;

class PaquetesController extends ControladorBase
{
    protected $acciones = [
        'obtener'                     => [5301, 1],
        'guardar'                     => [5301, 3],
        'extractor'                   => [5301, 1],
        'guardarVariables'            => [5301, 3],
        'historialDocumento'          => [5301, 1],
        'contenidoPlantillaDocumento' => [5301, 1],
        'subirPlantillaDocumento'     => [5301, 3],
        'guardarTextoDocumento'       => [5301, 3],
        'eliminarPlantillaDocumento'  => [5301, 3],
        'descargarPlantillaDocumento' => [5301, 1],
    ];

    /** @var PaquetesManager */
    private $manager;
    /** @var ExtractorManager */
    private $extractor;
    /** @var PlantillaDocumentoManager */
    private $plantillaDocumento;

    public function __construct()
    {
        $this->manager            = new PaquetesManager();
        $this->extractor          = new ExtractorManager();
        $this->plantillaDocumento = new PlantillaDocumentoManager();
    }

    protected function obtener(array $datos): Respuesta
    {
        return $this->manager->obtener($datos);
    }

    protected function guardar(array $datos): Respuesta
    {
        return $this->manager->guardar($datos);
    }

    protected function extractor(array $datos): Respuesta
    {
        return $this->extractor->obtener($datos);
    }

    protected function guardarVariables(array $datos): Respuesta
    {
        return $this->extractor->guardarVariables($datos);
    }

    protected function historialDocumento(array $datos): Respuesta
    {
        return $this->extractor->historial($datos);
    }

    protected function contenidoPlantillaDocumento(array $datos): Respuesta
    {
        return $this->plantillaDocumento->contenido($datos);
    }

    protected function subirPlantillaDocumento(array $datos): Respuesta
    {
        return $this->plantillaDocumento->subirWord($datos, $this->archivo('documento'));
    }

    protected function guardarTextoDocumento(array $datos): Respuesta
    {
        return $this->plantillaDocumento->guardarTexto($datos);
    }

    protected function eliminarPlantillaDocumento(array $datos): Respuesta
    {
        return $this->plantillaDocumento->eliminar($datos);
    }

    protected function descargarPlantillaDocumento(array $datos): Respuesta
    {
        return $this->plantillaDocumento->descargarWord($datos);
    }

    private function archivo(string $campo): array
    {
        return isset($_FILES[$campo]) && is_array($_FILES[$campo]) ? $_FILES[$campo] : [];
    }
}

(new PaquetesController())->manejarRequest();
