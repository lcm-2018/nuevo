<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Helper;

class PaquetesHelper
{
    /** @var array<string, string> */
    private $tipos = [
        'OBLIGATORIO' => 'Obligatorio',
        'CONDICIONAL' => 'Condicional',
    ];

    /** @var array<string, string> */
    private $caracteres = [
        'TRANSVERSAL'   => 'Transversal común',
        'DIFERENCIADOR' => 'Diferenciador',
    ];

    public function tipos(): array
    {
        return $this->tipos;
    }

    public function itemPaquete(array $fila): array
    {
        return [
            'id_documento'  => (int) $fila['id_documento'],
            'tipo'          => (string) $fila['tipo'],
            'regla'         => (string) ($fila['regla'] ?? ''),
            'nombre'        => (string) $fila['nombre'],
            'responsable'   => (string) ($fila['responsable'] ?? ''),
            'caracter'      => $this->caracter($fila['caracter'] ?? null),
            'descripcion'   => (string) ($fila['descripcion'] ?? ''),
            'fase'          => 'Fase ' . $fila['fase_codigo'] . ' · ' . $fila['fase_nombre'],
            'activo'        => (int) $fila['documento_estado'] === 1,
            'plantilla'     => (string) ($fila['plantilla_fecha'] ?? ''),
            'variables'     => (int) $fila['variables'],
        ];
    }

    public function documentoDisponible(array $fila): array
    {
        return [
            'id_documento' => (int) $fila['id'],
            'nombre'       => (string) $fila['nombre'],
            'responsable'  => (string) ($fila['responsable'] ?? ''),
            'caracter'     => $this->caracter($fila['caracter'] ?? null),
            'descripcion'  => (string) ($fila['descripcion'] ?? ''),
            'fase'         => 'Fase ' . $fila['fase_codigo'] . ' · ' . $fila['fase_nombre'],
        ];
    }

    private function caracter(?string $caracter): string
    {
        return $caracter !== null && isset($this->caracteres[$caracter]) ? $this->caracteres[$caracter] : '';
    }
}
