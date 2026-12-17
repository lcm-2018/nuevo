<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Datos\Helper;

use Src\Contratacion\Ejecucion\Datos\Repositorio\DatosEjecucionRepositorio;

class EjecucionFormularioHelper
{
    /** @var array<string, string> */
    private $tags = [
        'fecha_inicio'   => 'FECHA_INICIO_EJECUCION',
        'plazo_meses'    => 'PLAZO_MESES_EJECUCION',
        'plazo_dias'     => 'PLAZO_DIAS_EJECUCION',
        'valor_contrato' => 'VALOR_CONTRATO_EJECUCION',
        'numero_cuotas'  => 'NUMERO_CUOTAS_EJECUCION',
    ];
    /** @var int */
    private $maxMeses = 120;
    /** @var int */
    private $maxDias = 30;
    /** @var int */
    private $maxCuotas = 120;
    /** @var int */
    private $maxDigitosValor = 15;

    /** @var DatosEjecucionRepositorio */
    private $repositorio;
    /** @var DatosEjecucionHelper */
    private $fechas;

    public function __construct(DatosEjecucionRepositorio $repositorio)
    {
        $this->repositorio = $repositorio;
        $this->fechas      = new DatosEjecucionHelper();
    }

    /**
     * @param array<string, string> $valores valores del formulario del contrato, por etiqueta
     * @return array{error:?string, campos:?array<string, mixed>}
     */
    public function evaluar(array $valores): array
    {
        $dato = [];
        foreach ($this->tags as $campo => $tag) {
            $dato[$campo] = trim((string) ($valores[$tag] ?? ''));
        }

        $meses = $dato['plazo_meses'] === '' ? '0' : $dato['plazo_meses'];
        $dias  = $dato['plazo_dias'] === '' ? '0' : $dato['plazo_dias'];
        $completo = $dato['fecha_inicio'] !== '' && $dato['valor_contrato'] !== '' && $dato['numero_cuotas'] !== '' && ((int) $meses + (int) $dias) > 0;
        if (!$completo) {
            return ['error' => null, 'campos' => null];
        }

        $inicio = $this->fechas->fechaValida($dato['fecha_inicio']);
        if ($inicio === null) {
            return $this->error('La fecha de inicio de la ejecución no es válida.');
        }
        foreach (['plazo_meses' => $meses, 'plazo_dias' => $dias, 'valor_contrato' => $dato['valor_contrato'], 'numero_cuotas' => $dato['numero_cuotas']] as $campo => $texto) {
            if (preg_match('/^\d{1,15}$/', $texto) !== 1) {
                return $this->error('«' . $this->tags[$campo] . '» debe ser un número entero, sin decimales.');
            }
        }
        if ((int) $meses > $this->maxMeses || (int) $dias > $this->maxDias) {
            return $this->error("El plazo admite hasta {$this->maxMeses} meses y {$this->maxDias} días.");
        }
        if (strlen($dato['valor_contrato']) > $this->maxDigitosValor || (int) $dato['valor_contrato'] <= 0) {
            return $this->error('El valor del contrato debe ser mayor que cero.');
        }
        if ((int) $dato['numero_cuotas'] < 1 || (int) $dato['numero_cuotas'] > $this->maxCuotas) {
            return $this->error("El número de cuotas debe estar entre 1 y {$this->maxCuotas}.");
        }

        return [
            'error'  => null,
            'campos' => [
                'fecha_inicio'      => $inicio->format('Y-m-d'),
                'plazo_meses'       => (int) $meses,
                'plazo_dias'        => (int) $dias,
                'fecha_terminacion' => $this->fechas->terminacion($inicio, (int) $meses, (int) $dias)->format('Y-m-d'),
                'valor_contrato'    => (string) (int) $dato['valor_contrato'],
                'numero_cuotas'     => (int) $dato['numero_cuotas'],
            ],
        ];
    }

    public function registrar(int $idContractual, array $campos, int $idUser, array $actor): bool
    {
        $antes = $this->repositorio->obtener($idContractual);
        $previo = $antes === null ? null : [
            'fecha_inicio'      => (string) $antes['fecha_inicio'],
            'plazo_meses'       => (int) $antes['plazo_meses'],
            'plazo_dias'        => (int) $antes['plazo_dias'],
            'fecha_terminacion' => (string) $antes['fecha_terminacion'],
            'valor_contrato'    => (string) (int) round((float) $antes['valor_contrato']),
            'numero_cuotas'     => (int) $antes['numero_cuotas'],
        ];
        if ($previo === $campos) {
            return false;
        }

        $this->repositorio->guardar($idContractual, $campos, $idUser, [
            'accion'  => 'EJECUCION_DATOS',
            'resumen' => ($previo === null ? 'Datos de ejecución registrados' : 'Datos de ejecución actualizados') . ' desde el formulario del Acta de Inicio'
                . ": inicio {$this->fechas->fechaCorta($campos['fecha_inicio'])}, plazo {$this->fechas->plazoTexto($campos['plazo_meses'], $campos['plazo_dias'])}, terminación {$this->fechas->fechaCorta($campos['fecha_terminacion'])}.",
            'cambios' => ['antes' => $previo, 'despues' => $campos],
            'usuario' => (string) $actor['usuario'],
            'ip'      => (string) $actor['ip'],
        ]);

        return true;
    }

    private function error(string $mensaje): array
    {
        return ['error' => $mensaje, 'campos' => null];
    }
}
