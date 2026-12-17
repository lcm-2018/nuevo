<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Variables\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\Variables\Manager\VariablesManager;

class VariablesController extends ControladorBase
{
    protected $acciones = [
        'categorias'    => [5301, 1],
        'reglas'        => [5301, 1],
        'listar'        => [5301, 1],
        'obtener'       => [5301, 1],
        'guardar'       => [5301, 2],
        'actualizar'    => [5301, 3],
        'cambiarEstado' => [5301, 3],
    ];

    /** @var VariablesManager */
    private $manager;

    public function __construct()
    {
        $this->manager = new VariablesManager();
    }

    protected function categorias(array $datos): Respuesta
    {
        return $this->manager->categorias();
    }

    protected function reglas(array $datos): Respuesta
    {
        return $this->manager->reglas();
    }

    protected function listar(array $datos): Respuesta
    {
        return $this->manager->listar();
    }

    protected function obtener(array $datos): Respuesta
    {
        return $this->manager->obtener((int) ($datos['id'] ?? 0));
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

(new VariablesController())->manejarRequest();
