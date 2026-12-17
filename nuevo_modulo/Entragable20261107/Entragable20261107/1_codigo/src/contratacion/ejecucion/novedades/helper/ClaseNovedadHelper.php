<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Novedades\Helper;

class ClaseNovedadHelper
{
    /** @var array<string, string> */
    private $clases = [
        'GENERAL'     => 'General (prórroga, adición u otra)',
        'SUSPENSION'  => 'Suspensión',
        'REINICIO'    => 'Reinicio',
        'CESION'      => 'Cesión',
        'TERMINACION' => 'Terminación',
        'LIQUIDACION' => 'Liquidación',
        'INFORME'     => 'Informe de supervisión',
    ];

    public function clases(): array
    {
        return $this->clases;
    }

    public function esValida(string $clase): bool
    {
        return isset($this->clases[$clase]);
    }

    public function nombre(string $clase): string
    {
        return $this->clases[$clase] ?? $clase;
    }

    public function unicaPorContrato(string $clase): bool
    {
        return in_array($clase, ['CESION', 'TERMINACION', 'LIQUIDACION'], true);
    }
}
