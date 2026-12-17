<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Datos\Helper;

use DateTime;

class DatosEjecucionHelper
{
    public function fechaValida(string $fecha): ?DateTime
    {
        $objeto = DateTime::createFromFormat('!Y-m-d', $fecha);

        return $objeto !== false && $objeto->format('Y-m-d') === $fecha ? $objeto : null;
    }

    public function terminacion(DateTime $inicio, int $meses, int $dias): DateTime
    {
        $fin = clone $inicio;

        if ($meses > 0) {
            $diaOriginal = (int) $fin->format('j');
            $fin->modify('first day of this month');
            $fin->modify("+{$meses} months");
            $ultimo = (int) $fin->format('t');
            $fin->setDate((int) $fin->format('Y'), (int) $fin->format('n'), min($diaOriginal, $ultimo));
        }

        if ($dias > 0) {
            $fin->modify("+{$dias} days");
        }

        $fin->modify('-1 day');

        return $fin;
    }

    public function plazoTexto(int $meses, int $dias): string
    {
        $partes = [];
        if ($meses > 0) {
            $partes[] = $meses . ($meses === 1 ? ' mes' : ' meses');
        }
        if ($dias > 0) {
            $partes[] = $dias . ($dias === 1 ? ' día' : ' días');
        }

        return implode(' y ', $partes);
    }

    public function plazoConFin(array $contrato): string
    {
        $texto = $this->plazoTexto((int) $contrato['plazo_meses'], (int) $contrato['plazo_dias']);
        $fin   = $this->fechaCorta((string) $contrato['fecha_terminacion']);

        return $texto . ($fin !== '' ? ' · hasta ' . $fin : '');
    }

    public function pesos(string $valor): string
    {
        return '$ ' . number_format((float) $valor, 0, ',', '.');
    }

    public function fechaCorta(string $fecha): string
    {
        $objeto = $this->fechaValida($fecha);

        return $objeto === null ? '' : $objeto->format('d/m/Y');
    }

    /**
     * @param object $letras NumeroLetrasHelper
     */
    public function valores(array $fila, $letras): array
    {
        $meses = (int) $fila['plazo_meses'];
        $dias  = (int) $fila['plazo_dias'];
        $valor = (string) (int) round((float) $fila['valor_contrato']);

        return [
            'FECHA_TERMINACION_EJECUCION'     => (string) $letras->fechaEnLetras((string) $fila['fecha_terminacion']),
            'PLAZO_EJECUCION'                 => $this->plazoTexto($meses, $dias),
            'VALOR_CONTRATO_EJECUCION_LETRAS' => (string) $letras->valorEnLetras($valor),
        ];
    }

    public function formatear(?array $fila): array
    {
        if ($fila === null) {
            return ['registrado' => false];
        }

        $meses = (int) $fila['plazo_meses'];
        $dias  = (int) $fila['plazo_dias'];

        return [
            'registrado'        => true,
            'fecha_inicio'      => (string) $fila['fecha_inicio'],
            'fecha_inicio_texto' => $this->fechaCorta((string) $fila['fecha_inicio']),
            'plazo_meses'       => $meses,
            'plazo_dias'        => $dias,
            'plazo_texto'       => $this->plazoTexto($meses, $dias),
            'fecha_terminacion' => (string) $fila['fecha_terminacion'],
            'fecha_terminacion_texto' => $this->fechaCorta((string) $fila['fecha_terminacion']),
            'valor_contrato'    => (string) (int) round((float) $fila['valor_contrato']),
            'valor_texto'       => $this->pesos((string) $fila['valor_contrato']),
            'numero_cuotas'     => (int) $fila['numero_cuotas'],
            'actualizado'       => (string) ($fila['fec_act'] ?? $fila['fec_reg']),
            'usuario'           => (string) ($fila['usuario_act'] ?? $fila['usuario_reg'] ?? ''),
        ];
    }
}
