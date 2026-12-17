<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Pagos\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Ejecucion\Pagos\Manager\PagosManager;

class PagosController extends ControladorBase
{
    protected $acciones = [
        'listar'             => [5306, 1],
        'generarCalendario'  => [5306, 3],
        'editar'             => [5306, 3],
        'certificar'         => [5306, 3],
        'descertificar'      => [5306, 3],
        'registrarPago'      => [5306, 3],
    ];

    /** @var PagosManager */
    private $manager;

    public function __construct()
    {
        $this->manager = new PagosManager();
    }

    protected function listar(array $datos): Respuesta
    {
        return $this->manager->listar($datos);
    }

    protected function generarCalendario(array $datos): Respuesta
    {
        return $this->manager->generarCalendario($datos);
    }

    protected function editar(array $datos): Respuesta
    {
        return $this->manager->editar($datos);
    }

    protected function certificar(array $datos): Respuesta
    {
        return $this->manager->certificar($datos);
    }

    protected function descertificar(array $datos): Respuesta
    {
        return $this->manager->descertificar($datos);
    }

    protected function registrarPago(array $datos): Respuesta
    {
        return $this->manager->registrarPago($datos);
    }
}

(new PagosController())->manejarRequest();
