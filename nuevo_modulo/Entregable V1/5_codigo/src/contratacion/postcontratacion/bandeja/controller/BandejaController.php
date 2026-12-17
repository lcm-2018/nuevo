<?php

declare(strict_types=1);

namespace Src\Contratacion\Postcontratacion\Bandeja\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Contratacion\Bandeja\Manager\BandejaManager;

class BandejaController extends ControladorBase
{
    protected $acciones = [
        'listar'        => [5307, 1],
        'resumen'       => [5307, 1],
        'descargarLote' => [5307, 1],
    ];

    /** @var BandejaManager */
    private $manager;

    public function __construct()
    {
        $this->manager = new BandejaManager('V');
    }

    protected function listar(array $datos): Respuesta
    {
        return $this->manager->listar();
    }

    protected function resumen(array $datos): Respuesta
    {
        return $this->manager->resumen();
    }

    protected function descargarLote(array $datos): Respuesta
    {
        return $this->manager->descargarLote($datos);
    }
}

(new BandejaController())->manejarRequest();
