<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Perfiles\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\Perfiles\Manager\PerfilesManager;

class PerfilesController extends ControladorBase
{
    protected $acciones = [
        'listar'        => [5301, 1],
        'obtener'       => [5301, 1],
        'catalogos'     => [5301, 1],
        'buscarUnspsc'  => [5301, 1],
        'uso'           => [5301, 1],
        'guardar'       => [5301, 2],
        'actualizar'    => [5301, 3],
        'cambiarEstado' => [5301, 3],
    ];

    /** @var PerfilesManager */
    private $manager;

    public function __construct()
    {
        $this->manager = new PerfilesManager();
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
        return $this->manager->catalogos();
    }

    protected function buscarUnspsc(array $datos): Respuesta
    {
        return $this->manager->buscarUnspsc($datos);
    }

    protected function guardar(array $datos): Respuesta
    {
        return $this->manager->guardar($datos);
    }

    protected function actualizar(array $datos): Respuesta
    {
        return $this->manager->actualizar($datos);
    }

    protected function uso(array $datos): Respuesta
    {
        return $this->manager->uso($datos);
    }

    protected function cambiarEstado(array $datos): Respuesta
    {
        return $this->manager->cambiarEstado($datos);
    }
}

(new PerfilesController())->manejarRequest();
