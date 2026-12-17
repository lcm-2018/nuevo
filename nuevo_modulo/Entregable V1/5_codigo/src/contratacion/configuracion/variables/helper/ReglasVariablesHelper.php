<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Variables\Helper;

class ReglasVariablesHelper
{
    /** @var array<string, string> */
    private $origenes = [
        'MANUAL'     => 'Manual',
        'AUTOMATICA' => 'Automática',
        'CALCULADA'  => 'Calculada',
    ];

    /** @var array<string, string> */
    private $automaticas = [
        'CODIGO_EXPEDIENTE' => 'Código del expediente',
        'VIGENCIA'          => 'Vigencia',
        'FECHA_EMISION'     => 'Fecha de emisión',
        'MODALIDAD'         => 'Modalidad de contratación',
        'PERFIL'            => 'Perfil contractual',
        'TERCERO_NOMBRE'    => 'Nombre del tercero',
        'TERCERO_CORREO'    => 'Correo del tercero',
        'TERCERO_TELEFONO'  => 'Teléfono del tercero',
        'TERCERO_DIRECCION' => 'Dirección del tercero',
    ];

    /** @var array<string, string> */
    private $calculadas = [
        'VALOR_EN_LETRAS'  => 'Valor en letras',
        'NUMERO_EN_LETRAS' => 'Número en letras',
        'FECHA_EN_LETRAS'  => 'Fecha en letras',
    ];

    public function origenes(): array
    {
        return $this->origenes;
    }

    public function automaticas(): array
    {
        return $this->automaticas;
    }

    public function calculadas(): array
    {
        return $this->calculadas;
    }

    public function etiqueta(string $origen, ?string $regla): string
    {
        if ($origen === 'AUTOMATICA' && $regla !== null && isset($this->automaticas[$regla])) {
            return 'Automática: ' . $this->automaticas[$regla];
        }

        if ($origen === 'CALCULADA' && $regla !== null && isset($this->calculadas[$regla])) {
            return 'Calculada: ' . $this->calculadas[$regla];
        }

        return $this->origenes[$origen] ?? 'Manual';
    }

    public function listaOpciones(?string $opciones): array
    {
        if ($opciones === null || trim($opciones) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode('|', $opciones)), function (string $opcion): bool {
            return $opcion !== '';
        }));
    }
}
