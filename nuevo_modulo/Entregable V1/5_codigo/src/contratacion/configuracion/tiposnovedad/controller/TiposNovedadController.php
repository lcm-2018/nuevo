<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposNovedad\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\TiposNovedad\Manager\TiposNovedadManager;

class TiposNovedadController extends ControladorBase
{
    protected $acciones = [
        'listar'        => [5301, 1],
        'obtener'       => [5301, 1],
        'catalogos'     => [5301, 1],
        'guardar'       => [5301, 2],
        'actualizar'    => [5301, 3],
        'cambiarEstado' => [5301, 3],
    ];

    /** @var TiposNovedadManager */
    private $manager;

    public function __construct()
    {
        $this->manager = new TiposNovedadManager();
    }

    protected function listar(array $datos): Respuesta
    {
        return $this->manager->listar();
    }

    protected function obtener(array $datos): Respuesta
    {
        return $this->manager->obtener((int) ($datos['id'] ?? 0));
    }

    protected function catalogos(array $datos): Respuesta
    {
        return $this->manager->catalogos((int) ($datos['id'] ?? 0));
    }

    protected function guardar(array $datos): Respuesta
    {
        return $this->manager->guardar($datos);
    }

    protected function actualizar(array $datos): Respuesta
    {
        return $this->manager->actualizar($datos);
    }

    protected function cambiarEstado(array $datos): Respuesta
    {
        return $this->manager->cambiarEstado($datos);
    }
}

(new TiposNovedadController())->manejarRequest();
