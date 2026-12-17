<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Novedades\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Ejecucion\Novedades\Manager\FormularioNovedadManager;
use Src\Contratacion\Ejecucion\Novedades\Manager\NovedadesManager;

class NovedadesController extends ControladorBase
{
    protected $acciones = [
        'listar'       => [5306, 1],
        'versiones'    => [5306, 1],
        'descargar'    => [5306, 1],
        'contenido'    => [5306, 1],
        'crear'        => [5306, 3],
        'editar'       => [5306, 3],
        'cambiarEstado' => [5306, 3],
        'formulario'   => [5306, 1],
        'guardarFormulario' => [5306, 3],
    ];

    /** @var NovedadesManager */
    private $manager;
    /** @var FormularioNovedadManager */
    private $formulario;

    public function __construct()
    {
        $this->manager = new NovedadesManager();
        $this->formulario = new FormularioNovedadManager();
    }

    protected function formulario(array $datos): Respuesta
    {
        return $this->formulario->obtener($datos);
    }

    protected function guardarFormulario(array $datos): Respuesta
    {
        return $this->formulario->guardar($datos);
    }

    protected function listar(array $datos): Respuesta
    {
        return $this->manager->listar($datos);
    }

    protected function versiones(array $datos): Respuesta
    {
        return $this->manager->versiones($datos);
    }

    protected function descargar(array $datos): Respuesta
    {
        return $this->manager->descargar($datos);
    }

    protected function contenido(array $datos): Respuesta
    {
        return $this->manager->contenido($datos);
    }

    protected function crear(array $datos): Respuesta
    {
        return $this->manager->crear($datos);
    }

    protected function editar(array $datos): Respuesta
    {
        return $this->manager->editar($datos);
    }

    protected function cambiarEstado(array $datos): Respuesta
    {
        return $this->manager->cambiarEstado($datos);
    }
}

(new NovedadesController())->manejarRequest();
