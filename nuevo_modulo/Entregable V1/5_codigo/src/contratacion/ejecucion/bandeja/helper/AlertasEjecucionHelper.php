<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Bandeja\Helper;

use DateTime;

class AlertasEjecucionHelper
{
    /** @var int */
    private $diasPorVencer = 30;
    /** @var int */
    private $diasSinActa = 15;
    /** @var int */
    private $diasSinMovimiento = 15;
    /** @var int */
    private $diasRevision = 10;

    /**
     * @return array<int, array{clave:string, texto:string, nivel:string}>
     */
    public function evaluar(array $contrato, array $avance, ?DateTime $hoy = null): array
    {
        if ((string) $contrato['etapa'] !== 'ACTIVA') {
            return [];
        }

        $hoy     = $hoy ?? new DateTime('today');
        $alertas = [];

        $terminacion = $this->fecha($contrato['fecha_terminacion'] ?? null);
        if ($terminacion !== null) {
            $dias = $this->diferencia($hoy, $terminacion);
            if ($dias < 0) {
                $alertas[] = $this->alerta('vencido', 'Plazo vencido hace ' . $this->dias(-$dias), 'alta');
            } elseif ($dias <= $this->diasPorVencer) {
                $alertas[] = $this->alerta('por_vencer', $dias === 0 ? 'El plazo vence hoy' : 'El plazo vence en ' . $this->dias($dias), 'media');
            }
        } else {
            $desde = $this->fecha($contrato['fec_etapa'] ?? null);
            if ($desde !== null && $this->diferencia($desde, $hoy) >= $this->diasSinActa) {
                $alertas[] = $this->alerta('sin_acta', 'Sin datos del acta de inicio hace ' . $this->dias($this->diferencia($desde, $hoy)), 'media');
            }
        }

        $cuota = $this->fecha($contrato['cuota_pendiente_desde'] ?? null);
        if ($cuota !== null && $cuota < $hoy) {
            $alertas[] = $this->alerta('cuota', 'Cuotas vencidas sin certificar (la más antigua hace ' . $this->dias($this->diferencia($cuota, $hoy)) . ')', 'alta');
        }

        $devueltos = (int) ($avance['devueltos'] ?? 0);
        if ($devueltos > 0) {
            $alertas[] = $this->alerta('devueltos', $devueltos . ($devueltos === 1 ? ' documento devuelto' : ' documentos devueltos'), 'media');
        }

        $revision = $this->fecha($contrato['revision_desde'] ?? null);
        if ($revision !== null && $this->diferencia($revision, $hoy) >= $this->diasRevision) {
            $alertas[] = $this->alerta('revision', 'Novedad o informe en revisión hace ' . $this->dias($this->diferencia($revision, $hoy)), 'media');
        }

        $movimiento = $this->fecha($contrato['ultimo_fecha'] ?? null);
        if ($movimiento !== null && $this->diferencia($movimiento, $hoy) >= $this->diasSinMovimiento) {
            $alertas[] = $this->alerta('movimiento', 'Sin movimiento hace ' . $this->dias($this->diferencia($movimiento, $hoy)), 'media');
        }

        return $alertas;
    }

    /**
     * @param mixed $valor
     */
    private function fecha($valor): ?DateTime
    {
        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }

        $fecha = DateTime::createFromFormat('!Y-m-d', substr($texto, 0, 10));

        return $fecha === false ? null : $fecha;
    }

    private function diferencia(DateTime $desde, DateTime $hasta): int
    {
        return (int) $desde->diff($hasta)->format('%r%a');
    }

    private function dias(int $cantidad): string
    {
        return $cantidad . ($cantidad === 1 ? ' día' : ' días');
    }

    private function alerta(string $clave, string $texto, string $nivel): array
    {
        return ['clave' => $clave, 'texto' => $texto, 'nivel' => $nivel];
    }
}
