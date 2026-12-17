<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Pagos\Helper;

use Src\Contratacion\Contratacion\Expediente\Helper\MontoHelper;
use Src\Contratacion\Ejecucion\Datos\Helper\DatosEjecucionHelper;

class PagosHelper
{
    /** @var array<string, array{texto:string, clase:string}> */
    private $estados = [
        'PENDIENTE'   => ['texto' => 'Pendiente', 'clase' => 'bg-secondary-subtle text-secondary-emphasis'],
        'CERTIFICADA' => ['texto' => 'Certificada', 'clase' => 'bg-info-subtle text-info-emphasis'],
        'PAGADA'      => ['texto' => 'Pagada', 'clase' => 'bg-success-subtle text-success-emphasis'],
    ];

    /** @var DatosEjecucionHelper */
    private $fechas;
    /** @var MontoHelper */
    private $montos;

    public function __construct()
    {
        $this->fechas = new DatosEjecucionHelper();
        $this->montos = new MontoHelper();
    }

    public function fechaValida(string $fecha): ?\DateTime
    {
        return $this->fechas->fechaValida($fecha);
    }

    public function calendario(array $ejecucion): array
    {
        $cuotas = (int) $ejecucion['numero_cuotas'];
        $total  = (int) round((float) $ejecucion['valor_contrato']);
        $inicio = $this->fechas->fechaValida((string) $ejecucion['fecha_inicio']);
        if ($cuotas < 1 || $total < 1 || $inicio === null) {
            return [];
        }

        $base  = intdiv($total, $cuotas);
        $resto = $total - $base * $cuotas;
        $lista = [];
        for ($i = 1; $i <= $cuotas; $i++) {
            $lista[] = [
                'numero' => $i,
                'valor'  => (string) ($base + ($i === $cuotas ? $resto : 0)),
                'fecha'  => $this->fechas->terminacion($inicio, $i, 0)->format('Y-m-d'),
            ];
        }

        return $lista;
    }

    public function enteroPositivo(string $texto): ?string
    {
        $limpio = $this->montos->entero($texto);
        if ($limpio === null || (int) $limpio <= 0) {
            return null;
        }

        return $limpio;
    }

    public function pesos(string $valor): string
    {
        return $this->fechas->pesos($valor);
    }

    public function fecha(?string $fecha): string
    {
        return $fecha === null || $fecha === '' ? '' : $this->fechas->fechaCorta(substr($fecha, 0, 10));
    }

    public function cuota(array $fila, bool $editable, bool $anterioresPendientes): array
    {
        $estado = (string) $fila['estado'];

        return [
            'id'              => (int) $fila['id'],
            'numero'          => (int) $fila['numero_cuota'],
            'valor'           => (string) (int) round((float) $fila['valor']),
            'valor_texto'     => $this->pesos((string) $fila['valor']),
            'fecha_prevista'  => (string) $fila['fecha_prevista'],
            'fecha_texto'     => $this->fecha((string) $fila['fecha_prevista']),
            'estado'          => $estado,
            'estado_texto'    => $this->estados[$estado]['texto'] ?? $estado,
            'estado_clase'    => $this->estados[$estado]['clase'] ?? 'bg-secondary-subtle text-secondary-emphasis',
            'informe'         => (string) ($fila['codigo_informe'] ?? ''),
            'informe_periodo' => $fila['codigo_informe'] === null ? '' : $this->fecha((string) $fila['informe_desde']) . ' a ' . $this->fecha((string) $fila['informe_hasta']),
            'certificada_en'  => $this->fecha((string) ($fila['fecha_certificacion'] ?? '')),
            'pago_fecha'      => $this->fecha((string) ($fila['fecha_pago'] ?? '')),
            'pago_valor'      => $fila['valor_pagado'] === null ? '' : $this->pesos((string) $fila['valor_pagado']),
            'pago_referencia' => (string) ($fila['referencia_pago'] ?? ''),
            'observacion'     => (string) ($fila['observacion'] ?? ''),
            'puede_editar'    => $editable && $estado === 'PENDIENTE',
            'puede_certificar' => $editable && $estado === 'PENDIENTE' && !$anterioresPendientes,
            'puede_pagar'     => $editable && $estado === 'CERTIFICADA',
            'puede_descertificar' => $editable && $estado === 'CERTIFICADA',
        ];
    }
}
