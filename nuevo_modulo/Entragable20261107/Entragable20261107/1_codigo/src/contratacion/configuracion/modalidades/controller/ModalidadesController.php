<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Modalidades\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\Modalidades\Manager\ModalidadesManager;

class ModalidadesController extends ControladorBase
{
    protected $acciones = [
        'esquemas'      => [5301, 1],
        'listar'        => [5301, 1],
        'resumen'       => [5301, 1],
        'obtener'       => [5301, 1],
        'guardar'       => [5301, 2],
        'actualizar'    => [5301, 3],
        'cambiarEstado' => [5301, 3],
    ];

    /** @var ModalidadesManager */
    private $manager;

    public function __construct()
    {
        $this->manager = new ModalidadesManager();
    }

    protected function esquemas(array $datos): Respuesta
    {
        return $this->manager->esquemas();
    }

    protected function listar(array $datos): Respuesta
    {
        return $this->manager->listar($datos);
    }

    protected function resumen(array $datos): Respuesta
    {
        return $this->manager->resumen($datos);
    }

    protected function obtener(array $datos): Respuesta
    {
        return $this->manager->obtener($datos);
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

(new ModalidadesController())->manejarRequest();
