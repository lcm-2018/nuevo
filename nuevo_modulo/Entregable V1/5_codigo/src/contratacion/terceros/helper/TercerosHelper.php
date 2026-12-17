<?php

declare(strict_types=1);

namespace Src\Contratacion\Terceros\Helper;

class TercerosHelper
{
    /** @var array<string, string> */
    private $reglas = [
        'TERCERO_NOMBRE'    => 'NOMBRE_CONTRATADO',
        'TERCERO_CORREO'    => 'CORREO_CONTRATADO',
        'TERCERO_TELEFONO'  => 'TELEFONO_CONTRATADO',
        'TERCERO_DIRECCION' => 'DIRECCION_CONTRATADO',
    ];

    /**
     * @return array<string, string>
     */
    public function valores(array $tercero): array
    {
        return [
            'NOMBRE_CONTRATADO'    => trim((string) ($tercero['nom_tercero'] ?? '')),
            'CORREO_CONTRATADO'    => trim((string) ($tercero['email'] ?? '')),
            'TELEFONO_CONTRATADO'  => trim((string) ($tercero['tel_tercero'] ?? '')),
            'DIRECCION_CONTRATADO' => trim((string) ($tercero['dir_tercero'] ?? '')),
        ];
    }

    public function claveDeRegla(string $regla): string
    {
        return $this->reglas[$regla] ?? '';
    }

    public function esReglaDeTercero(string $regla): bool
    {
        return isset($this->reglas[$regla]);
    }
}
