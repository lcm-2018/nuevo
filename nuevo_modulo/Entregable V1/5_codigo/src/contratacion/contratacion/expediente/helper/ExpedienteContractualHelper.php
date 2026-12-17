<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Helper;

use Src\Contratacion\Ejecucion\Datos\Helper\DatosEjecucionHelper;

class ExpedienteContractualHelper
{
    /** @var array<string, array<string, mixed>> */
    private $estados = [];
    /** @var array<string, array<string, bool>> */
    private $transiciones = [];
    /** @var array<string, string> */
    private $etapas = [
        'ACTIVA'      => 'En contratación',
        'DEVUELTO'    => 'Devuelto',
        'FORMALIZADO' => 'Formalizado',
    ];

    /**
     * @param array<string, string> $etapas
     */
    public function definirEtapas(array $etapas): void
    {
        $this->etapas = array_merge($this->etapas, $etapas);
    }

    /**
     * @param array<int, array<string, mixed>> $estados
     * @param array<int, array<string, mixed>> $transiciones
     */
    public function cargar(array $estados, array $transiciones): void
    {
        $this->estados      = [];
        $this->transiciones = [];

        foreach ($estados as $estado) {
            $this->estados[(string) $estado['codigo']] = $estado;
        }
        foreach ($transiciones as $transicion) {
            $this->transiciones[(string) $transicion['origen']][(string) $transicion['destino']] = (int) $transicion['exige_observacion'] === 1;
        }
    }

    public function estadoValido(string $estado): bool
    {
        return isset($this->estados[$estado]);
    }

    public function transicionValida(string $desde, string $hasta): bool
    {
        return isset($this->transiciones[$desde][$hasta]) && isset($this->estados[$hasta]);
    }

    public function exigeObservacion(string $desde, string $hasta): bool
    {
        return isset($this->transiciones[$desde][$hasta]) && $this->transiciones[$desde][$hasta];
    }

    public function exigeArchivo(string $hasta): bool
    {
        return isset($this->estados[$hasta]) && (int) $this->estados[$hasta]['exige_archivo'] === 1;
    }

    public function esFinal(string $estado): bool
    {
        return isset($this->estados[$estado]) && (int) $this->estados[$estado]['es_final'] === 1;
    }

    public function claseEstado(string $estado): string
    {
        return isset($this->estados[$estado]) ? (string) $this->estados[$estado]['clase'] : 'bg-secondary-subtle text-secondary-emphasis';
    }

    public function textoEstado(string $estado): string
    {
        return isset($this->estados[$estado]) ? (string) $this->estados[$estado]['nombre'] : $estado;
    }
    public function balance(array $datos): array
    {
        $ejecucion = new DatosEjecucionHelper();
        $inicial   = (float) $datos['valor_inicial'];
        $adiciones = (float) $datos['adiciones'];
        $total     = $inicial + $adiciones;
        $pagado    = (float) $datos['valor_pagado'];
        $saldo     = $total - $pagado;
        $porcentaje = $total > 0 ? (int) round($pagado * 100 / $total) : 0;

        return [
            'valor_inicial' => $ejecucion->pesos((string) $inicial),
            'adiciones'     => $ejecucion->pesos((string) $adiciones),
            'valor_total'   => $ejecucion->pesos((string) $total),
            'pagado'        => $ejecucion->pesos((string) $pagado),
            'saldo'         => $ejecucion->pesos((string) $saldo),
            'cuotas'        => (int) $datos['cuotas'],
            'pagadas'       => (int) $datos['pagadas'],
            'porcentaje'    => max(0, min(100, $porcentaje)),
            'conciliado'    => $saldo <= 0 && $total > 0,
        ];
    }

    public function encabezado(array $contrato): array
    {
        $datos = json_decode((string) $contrato['datos'], true);
        $datos = is_array($datos) ? $datos : [];
        $cuotas = trim((string) ($datos['NUMERO_PAGOS_MENSUALES'] ?? ''));
        $valor  = trim((string) ($datos['VALOR_TOTAL_NUMEROS'] ?? ''));
        $plazo  = $cuotas !== '' ? $cuotas . ' cuotas' : '';
        if (!empty($contrato['fecha_inicio'])) {
            $ejecucion = new DatosEjecucionHelper();
            $valor     = $ejecucion->pesos((string) $contrato['valor_contrato']);
            $plazo     = $ejecucion->plazoConFin($contrato);
        }

        return [
            'id'          => (int) $contrato['id'],
            'expediente'  => (string) $contrato['expediente'],
            'numero'      => (string) $contrato['numero_contrato'],
            'contratista' => (string) $contrato['nombre'],
            'cc'          => (string) $contrato['cc'],
            'perfil'      => (string) $contrato['perfil'],
            'modalidad'   => (string) $contrato['modalidad'],
            'valor'       => $valor,
            'plazo'       => $plazo,
            'etapa'       => (string) $contrato['etapa'],
            'etapa_texto' => $this->etapas[$contrato['etapa']] ?? (string) $contrato['etapa'],
        ];
    }

    public function documento(array $documento, bool $editable): array
    {
        $estado = (string) $documento['estado'];

        return [
            'id'            => (int) $documento['id'],
            'orden'         => (int) $documento['orden'],
            'nombre'        => (string) $documento['nombre'],
            'responsable'   => (string) ($documento['responsable'] ?? ''),
            'descripcion'   => (string) ($documento['descripcion'] ?? ''),
            'exigibilidad'  => (string) ($documento['exigibilidad'] ?? 'OBLIGATORIO'),
            'observaciones' => trim((string) ($documento['observaciones'] ?? '')),
            'estado'        => $estado,
            'estado_texto'  => $this->textoEstado($estado),
            'estado_clase'  => isset($this->estados[$estado]) ? (string) $this->estados[$estado]['clase'] : 'bg-secondary-subtle text-secondary-emphasis',
            'es_final'      => $this->esFinal($estado),
            'observacion'   => (string) ($documento['observacion'] ?? ''),
            'version'       => (int) ($documento['version_actual'] ?? 0),
            'editable'      => $editable,
            'tiene_plantilla' => (int) ($documento['tiene_plantilla'] ?? 0) === 1,
            'puede_subsanar' => $editable && $estado === 'DEVUELTO',
            'puede_generar' => $editable && (int) ($documento['tiene_plantilla'] ?? 0) === 1 && (int) ($documento['version_actual'] ?? 0) === 0 && !$this->esFinal($estado),
            'es_docx'       => (int) ($documento['version_actual'] ?? 0) > 0 && strtolower(pathinfo((string) ($documento['archivo'] ?? ''), PATHINFO_EXTENSION)) === 'docx',
            'tiene_archivo' => (string) ($documento['archivo'] ?? '') !== '',
            'nombre_archivo' => (string) ($documento['nombre_archivo'] ?? ''),
            'actualizado'   => (string) ($documento['fec_act'] ?? $documento['fec_reg'] ?? ''),
            'usuario'       => (string) ($documento['usuario_act'] ?? ''),
            'puede_adjuntar' => $editable && !$this->esFinal($estado),
            'formulario_total'  => (int) ($documento['formulario_total'] ?? 0),
            'formulario_llenos' => (int) ($documento['formulario_llenos'] ?? 0),
            'transiciones'  => $editable ? $this->siguientes($estado) : [],
        ];
    }

    public function evento(array $evento): array
    {
        return [
            'fecha'   => (string) $evento['fecha'],
            'accion'  => (string) $evento['accion'],
            'resumen' => (string) $evento['resumen'],
            'usuario' => (string) $evento['usuario'],
        ];
    }

    public function nombreSeguro(string $texto): string
    {
        $mapa  = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'Ü' => 'U'];
        $texto = (string) preg_replace('/[^A-Za-z0-9_\-]+/', '_', strtr($texto, $mapa));
        $texto = substr(trim($texto, '_'), 0, 80);

        return $texto !== '' ? $texto : 'archivo';
    }

    /**
     * @return array<int, array{estado:string, texto:string, exige_observacion:bool}>
     */
    public function siguientes(string $estado): array
    {
        $lista = [];
        foreach ($this->transiciones[$estado] ?? [] as $destino => $exigeObservacion) {
            if (isset($this->estados[$destino])) {
                $lista[] = ['estado' => (string) $destino, 'texto' => $this->textoEstado((string) $destino), 'exige_observacion' => $exigeObservacion];
            }
        }

        return $lista;
    }
}
