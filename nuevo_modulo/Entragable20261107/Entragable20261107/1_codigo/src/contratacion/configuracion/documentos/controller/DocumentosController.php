<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Documentos\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\Documentos\Manager\DocumentosManager;

class DocumentosController extends ControladorBase
{
    protected $acciones = [
        'catalogos'     => [5301, 1],
        'listar'        => [5301, 1],
        'obtener'       => [5301, 1],
        'usos'          => [5301, 1],
        'guardar'       => [5301, 2],
        'actualizar'    => [5301, 3],
        'cambiarEstado' => [5301, 3],
    ];

    /** @var DocumentosManager */
    private $manager;

    public function __construct()
    {
        $this->manager = new DocumentosManager();
    }

    protected function catalogos(array $datos): Respuesta
    {
        return $this->manager->catalogos();
    }

    protected function listar(array $datos): Respuesta
    {
        return $this->manager->listar();
    }

    protected function obtener(array $datos): Respuesta
    {
        return $this->manager->obtener((int) ($datos['id'] ?? 0));
    }

    protected function usos(array $datos): Respuesta
    {
        return $this->manager->usos((int) ($datos['id'] ?? 0));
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

(new DocumentosController())->manejarRequest();
