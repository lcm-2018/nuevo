<?php

declare(strict_types=1);

namespace Src\Contratacion\Postcontratacion\Bandeja\Helper;

class LiquidacionHelper
{
    /** @var int */
    private $documentosRequeridos = 3;
    /** @var array<string, array{texto:string, clase:string}> */
    private $estados = [
        'PENDIENTE_TERMINACION' => ['texto' => 'Pendiente acta de terminación', 'clase' => 'bg-warning-subtle text-warning-emphasis'],
        'EN_LIQUIDACION'        => ['texto' => 'En liquidación', 'clase' => 'bg-info-subtle text-info-emphasis'],
        'LIQUIDADA'             => ['texto' => 'Liquidada, pendiente de cierre', 'clase' => 'bg-primary-subtle text-primary-emphasis'],
        'LISTO_CIERRE'          => ['texto' => 'Listo para cerrar', 'clase' => 'bg-success-subtle text-success-emphasis'],
        'CONFIG_INCOMPLETA'     => ['texto' => 'Configuración incompleta', 'clase' => 'bg-danger-subtle text-danger-emphasis'],
        'CERRADO'               => ['texto' => 'Cerrado', 'clase' => 'bg-secondary-subtle text-secondary-emphasis'],
    ];

    /**
     * @param array<int, array<string, mixed>> $documentos
     * @param array<string, bool> $finales
     */
    public function estado(array $documentos, array $finales, string $etapa): array
    {
        $codigo = 'LISTO_CIERRE';
        if ($etapa === 'FORMALIZADO') {
            $codigo = 'CERRADO';
        } elseif (count($documentos) < $this->documentosRequeridos) {
            $codigo = 'CONFIG_INCOMPLETA';
        } else {
            $completos = array_map(function (array $documento) use ($finales): bool {
                return !empty($finales[(string) $documento['estado']]);
            }, array_values($documentos));

            if (isset($completos[0]) && !$completos[0]) {
                $codigo = 'PENDIENTE_TERMINACION';
            } elseif (isset($completos[1]) && !$completos[1]) {
                $codigo = 'EN_LIQUIDACION';
            } elseif (in_array(false, $completos, true)) {
                $codigo = 'LIQUIDADA';
            }
        }

        return ['codigo' => $codigo, 'texto' => $this->estados[$codigo]['texto'], 'clase' => $this->estados[$codigo]['clase']];
    }

    public function celda(array $estado): string
    {
        return '<span class="badge ' . $estado['clase'] . '">' . htmlspecialchars((string) $estado['texto'], ENT_QUOTES, 'UTF-8') . '</span>';
    }

    /**
     * @param array<int, string> $codigos
     * @return array<string, int>
     */
    public function conteos(array $codigos): array
    {
        $conteos = ['pendiente_terminacion' => 0, 'terminadas' => 0, 'en_liquidacion' => 0, 'liquidadas' => 0, 'listos' => 0, 'cerrados' => 0];
        foreach ($codigos as $codigo) {
            if ($codigo === 'CONFIG_INCOMPLETA') {
                continue;
            }
            if ($codigo === 'PENDIENTE_TERMINACION') {
                $conteos['pendiente_terminacion']++;
            } else {
                $conteos['terminadas']++;
            }
            if ($codigo === 'EN_LIQUIDACION') {
                $conteos['en_liquidacion']++;
            }
            if ($codigo === 'LIQUIDADA' || $codigo === 'LISTO_CIERRE' || $codigo === 'CERRADO') {
                $conteos['liquidadas']++;
            }
            if ($codigo === 'LISTO_CIERRE') {
                $conteos['listos']++;
            }
            if ($codigo === 'CERRADO') {
                $conteos['cerrados']++;
            }
        }

        return $conteos;
    }
}
