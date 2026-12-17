<?php

declare(strict_types=1);

namespace Src\Common\Comunes;

class Respuesta
{
    /** @var mixed */
    private $datos = [];
    /** @var bool */
    private $success = false;
    /** @var string */
    private $mensaje = '';
    /** @var string */
    private $url = '';

    /**
     * @param mixed $datos
     */
    public function __construct(bool $success = false, string $mensaje = '', $datos = [], string $url = '')
    {
        $this->success = $success;
        $this->mensaje = $mensaje;
        $this->datos   = $datos;
        $this->url     = $url;
    }

    /**
     * @param mixed $datos
     */
    public function setDatos($datos): void
    {
        $this->datos = $datos;
    }

    public function setSuccess(bool $success): void
    {
        $this->success = $success;
    }

    public function setMensaje(string $mensaje): void
    {
        $this->mensaje = $mensaje;
    }

    public function setUrl(string $url): void
    {
        $this->url = $url;
    }

    public function getSuccess(): bool
    {
        return $this->success;
    }

    public function getMensaje(): string
    {
        return $this->mensaje;
    }

    /**
     * @return mixed
     */
    public function getDatos()
    {
        return $this->datos;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'mensaje' => $this->mensaje,
            'datos'   => $this->datos,
            'url'     => $this->url,
        ];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
