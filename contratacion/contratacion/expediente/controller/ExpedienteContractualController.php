<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Contratacion\Expediente\Manager\CambioContratistaManager;
use Src\Contratacion\Contratacion\Expediente\Manager\ExpedienteContractualManager;
use Src\Contratacion\Contratacion\Expediente\Manager\FormularioContractualManager;

class ExpedienteContractualController extends ControladorBase
{
    protected $acciones = [
        'obtener'          => [5305, 1],
        'descargarSoporte' => [5305, 1],
        'versiones'        => [5305, 1],
        'generarDocumento' => [5305, 3],
        'contenidoDocumento' => [5305, 1],
        'editarDocumento'  => [5305, 3],
        'cambiarEstado'    => [5305, 3],
        'subirSoporte'     => [5305, 3],
        'subsanar'         => [5305, 3],
        'devolver'         => [5305, 3],
        'buscarTerceros'   => [5305, 1],
        'cambiarContratista' => [5305, 3],
        'formalizar'       => [5305, 3],
        'formulario'       => [5305, 1],
        'guardarFormulario' => [5305, 3],
    ];

    /** @var ExpedienteContractualManager */
    private $manager;
    /** @var FormularioContractualManager */
    private $formulario;
    /** @var CambioContratistaManager */
    private $contratista;

    public function __construct()
    {
        $this->manager = new ExpedienteContractualManager();
        $this->formulario = new FormularioContractualManager();
        $this->contratista = new CambioContratistaManager();
    }

    protected function obtener(array $datos): Respuesta
    {
        return $this->manager->obtener($datos);
    }

    protected function formulario(array $datos): Respuesta
    {
        return $this->formulario->obtener($datos);
    }

    protected function guardarFormulario(array $datos): Respuesta
    {
        return $this->formulario->guardar($datos);
    }

    protected function generarDocumento(array $datos): Respuesta
    {
        return $this->manager->generarDocumento($datos);
    }

    protected function contenidoDocumento(array $datos): Respuesta
    {
        return $this->manager->contenidoDocumento($datos);
    }

    protected function editarDocumento(array $datos): Respuesta
    {
        return $this->manager->editarDocumento($datos);
    }

    protected function versiones(array $datos): Respuesta
    {
        return $this->manager->versiones($datos);
    }

    protected function devolver(array $datos): Respuesta
    {
        return $this->manager->devolver($datos);
    }

    protected function buscarTerceros(array $datos): Respuesta
    {
        return $this->contratista->buscar($datos);
    }

    protected function cambiarContratista(array $datos): Respuesta
    {
        return $this->contratista->cambiar($datos);
    }

    protected function formalizar(array $datos): Respuesta
    {
        return $this->manager->formalizar($datos);
    }

    protected function descargarSoporte(array $datos): Respuesta
    {
        return $this->manager->descargarSoporte($datos);
    }

    protected function cambiarEstado(array $datos): Respuesta
    {
        return $this->manager->cambiarEstado($datos);
    }

    protected function subirSoporte(array $datos): Respuesta
    {
        return $this->manager->subirSoporte($datos, $this->archivo('archivo'));
    }

    protected function subsanar(array $datos): Respuesta
    {
        return $this->manager->subsanar($datos, $this->archivo('archivo'));
    }

    private function archivo(string $campo): array
    {
        return isset($_FILES[$campo]) && is_array($_FILES[$campo]) ? $_FILES[$campo] : [];
    }
}

(new ExpedienteContractualController())->manejarRequest();
