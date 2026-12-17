<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Helper;

class CambiosHelper
{
    /** @var int */
    private $maxCambios = 50;
    /** @var int */
    private $maxTexto = 500;

    public function mapa(array $filas, string $campoTexto): array
    {
        $mapa = [];
        foreach ($filas as $fila) {
            $mapa[(string) $fila['tag']] = (string) ($fila[$campoTexto] ?? '');
        }

        return $mapa;
    }

    public function variables(array $antes, array $despues): array
    {
        $agregadas   = [];
        $quitadas    = [];
        $modificadas = [];

        foreach ($despues as $tag => $texto) {
            if (!array_key_exists($tag, $antes)) {
                $agregadas[] = ['tag' => (string) $tag, 'texto' => $this->recortar($texto)];
            } elseif ($antes[$tag] !== $texto) {
                $modificadas[] = ['tag' => (string) $tag, 'antes' => $this->recortar($antes[$tag]), 'despues' => $this->recortar($texto)];
            }
        }
        foreach ($antes as $tag => $texto) {
            if (!array_key_exists($tag, $despues)) {
                $quitadas[] = ['tag' => (string) $tag, 'texto' => $this->recortar($texto)];
            }
        }

        $cambios = [];
        foreach (['agregadas' => $agregadas, 'quitadas' => $quitadas, 'modificadas' => $modificadas] as $clave => $lista) {
            if (count($lista) > 0) {
                $cambios[$clave] = array_slice($lista, 0, $this->maxCambios);
            }
        }

        return $cambios;
    }

    public function parrafos(array $cambios, int $omitidos): array
    {
        $lista = [];
        foreach (array_slice($cambios, 0, $this->maxCambios) as $cambio) {
            $lista[] = ['antes' => $this->recortar((string) $cambio['original']), 'despues' => $this->recortar((string) $cambio['nuevo'])];
        }

        return ['parrafos' => $lista, 'enviados' => count($cambios), 'omitidos' => $omitidos];
    }

    public function archivo(string $antes, string $despues): array
    {
        $cambios = [];
        if ($antes !== '') {
            $cambios['archivo_anterior'] = $this->recortar($antes);
        }
        if ($despues !== '') {
            $cambios['archivo_nuevo'] = $this->recortar($despues);
        }

        return $cambios;
    }

    private function recortar(string $texto): string
    {
        return mb_strlen($texto) > $this->maxTexto ? mb_substr($texto, 0, $this->maxTexto) . '…' : $texto;
    }
}
