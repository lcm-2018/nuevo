<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Datos\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Ejecucion\Datos\Manager\DatosEjecucionManager;

class DatosEjecucionController extends ControladorBase
{
    protected $acciones = [
        'obtener' => [5306, 1],
    ];

    /** @var DatosEjecucionManager */
    private $manager;

    public function __construct()
    {
        $this->manager = new DatosEjecucionManager();
    }

    protected function obtener(array $datos): Respuesta
    {
        return $this->manager->obtener($datos);
    }
}

(new DatosEjecucionController())->manejarRequest();
