<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Helper;

class LlavesDoblesHelper
{
    public function contiene(string $texto): bool
    {
        return strpos($texto, '{{') !== false || strpos($texto, '}}') !== false;
    }

    public function introduce(string $original, string $nuevo): bool
    {
        return substr_count($nuevo, '{{') > substr_count($original, '{{') || substr_count($nuevo, '}}') > substr_count($original, '}}');
    }

    public function mensaje(): string
    {
        return 'No se permiten llaves dobles {{ }} en el valor.';
    }
}
