<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Helper;

class MontoHelper
{
    /** @var int */
    private $maxDigitos = 15;

    public function entero(string $texto): ?string
    {
        $limpio = str_replace([' ', '$'], '', trim($texto));
        if ($limpio === '') {
            return null;
        }

        if (!preg_match('/^\d+$/', $limpio) && !preg_match('/^\d{1,3}([.,]\d{3})+$/', $limpio)) {
            return null;
        }

        $digitos = (string) preg_replace('/\D/', '', $limpio);
        if (strlen($digitos) > $this->maxDigitos) {
            return null;
        }

        return (string) (int) $digitos;
    }

    public function mensaje(): string
    {
        return 'Escriba el valor en pesos como un número entero, sin decimales ni otros caracteres.';
    }
}
