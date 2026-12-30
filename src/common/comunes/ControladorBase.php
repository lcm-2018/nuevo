<?php

declare(strict_types=1);

namespace Src\Common\Comunes;

use Src\Common\Log\Manager\LogEventosManager;
use Throwable;

abstract class ControladorBase
{
    /** @var array<string, int[]> */
    protected $acciones = [];
    /** @var Middleware */
    protected $middleware;

    public function manejarRequest(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $this->middleware = new Middleware();
        $this->middleware->verificarSesion();
        $this->middleware->validarMetodo('POST');
        $this->middleware->validarOrigen();
        $this->middleware->validarTokenCsrf();

        $datos  = $this->middleware->obtenerPeticion();
        $accion = (string) ($datos['accion'] ?? '');

        if (!array_key_exists($accion, $this->acciones)) {
            $respuesta = new Respuesta();
            $respuesta->setSuccess(false);
            $respuesta->setMensaje('Operación desconocida.');
            $this->responder($respuesta, 404);
        }

        list($opcion, $tipo) = $this->acciones[$accion];
        $this->middleware->verificarPermiso($opcion, $tipo);

        if ($tipo !== 1) {
            $this->middleware->controlarFuerzaBruta();
        }

        try {
            $this->responder($this->$accion($datos));
        } catch (Throwable $e) {
            $logger = new LogEventosManager();
            $logger->error(get_class($this), $accion, $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

            $respuesta = new Respuesta();
            $respuesta->setSuccess(false);
            $respuesta->setMensaje('Error interno del servidor. Contacte al administrador.');
            $this->responder($respuesta, 500);
        }
    }

    protected function responder(Respuesta $respuesta, int $codigoHttp = 200): void
    {
        http_response_code($codigoHttp);
        echo $respuesta->toJson();
        exit;
    }
}
