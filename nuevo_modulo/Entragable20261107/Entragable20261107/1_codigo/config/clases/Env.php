<?php

declare(strict_types=1);

namespace Config\Clases;

class Env
{
    /** @var string */
    private $ruta;
    /** @var array<string, string>|null */
    private $valores;

    public function __construct(?string $ruta = null)
    {
        $this->ruta = $ruta ?? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
    }

    public function obtener(string $clave, string $porDefecto = ''): string
    {
        if ($this->valores === null) {
            $this->cargar();
        }

        return $this->valores[$clave] ?? $porDefecto;
    }

    private function cargar(): void
    {
        $this->valores = [];

        if (!is_file($this->ruta)) {
            return;
        }

        $lineas = file($this->ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false) {
            return;
        }

        foreach ($lineas as $linea) {
            $linea = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $linea));
            if ($linea === '' || $linea[0] === '#' || strpos($linea, '=') === false) {
                continue;
            }

            list($clave, $valor) = explode('=', $linea, 2);
            $valor = trim($valor);
            if (strlen($valor) >= 2 && ($valor[0] === '"' || $valor[0] === "'") && substr($valor, -1) === $valor[0]) {
                $valor = substr($valor, 1, -1);
            }

            $this->valores[trim($clave)] = $valor;
        }
    }
}
