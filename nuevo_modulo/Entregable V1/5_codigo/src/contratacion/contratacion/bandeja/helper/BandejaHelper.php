<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Bandeja\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;
use Src\Contratacion\Ejecucion\Datos\Helper\DatosEjecucionHelper;

class BandejaHelper
{
    /** @var TablaHelper */
    private $tabla;
    /** @var array<string, array{texto:string, clase:string}> */
    private $etapas = [
        'ACTIVA'      => ['texto' => 'En contratación', 'clase' => 'bg-info-subtle text-info-emphasis'],
        'DEVUELTO'    => ['texto' => 'Devuelto', 'clase' => 'bg-warning-subtle text-warning-emphasis'],
        'FORMALIZADO' => ['texto' => 'Formalizado', 'clase' => 'bg-success-subtle text-success-emphasis'],
    ];

    /**
     * @param array<string, string> $textosEtapa
     */
    public function __construct(array $textosEtapa = [])
    {
        $this->tabla = new TablaHelper();
        foreach ($textosEtapa as $etapa => $texto) {
            if (isset($this->etapas[$etapa])) {
                $this->etapas[$etapa]['texto'] = $texto;
            }
        }
    }

    /**
     * @param array<int, array<string, mixed>> $documentos
     * @param array<string, bool> $finales
     */
    public function avance(array $documentos, array $finales): array
    {
        $avance = ['total' => 0, 'completos' => 0, 'revision' => 0, 'devueltos' => 0, 'estados' => []];
        foreach ($documentos as $documento) {
            $estado = (string) $documento['estado'];
            $avance['estados'][(int) $documento['id_documento']] = $estado;
            $avance['total']++;
            if (!empty($finales[$estado])) {
                $avance['completos']++;
            }
            if ($estado === 'EN_REVISION') {
                $avance['revision']++;
            } elseif ($estado === 'DEVUELTO') {
                $avance['devueltos']++;
            }
        }

        return $avance;
    }

    public function celdaAlertas(array $alertas): string
    {
        if (count($alertas) === 0) {
            return '<span class="text-muted">—</span>';
        }

        $html = '';
        foreach (array_slice($alertas, 0, 2) as $alerta) {
            $clase = $alerta['nivel'] === 'alta' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-warning-subtle text-warning-emphasis';
            $html .= '<div><span class="badge alerta-bandeja ' . $clase . '">' . $this->tabla->escapar((string) $alerta['texto']) . '</span></div>';
        }
        if (count($alertas) > 2) {
            $resto = array_map(function (array $alerta): string {
                return (string) $alerta['texto'];
            }, array_slice($alertas, 2));
            $html .= '<div><span class="badge bg-light text-dark border" title="' . $this->tabla->escapar(implode(' · ', $resto)) . '">+' . count($resto) . ' más</span></div>';
        }

        return $html;
    }

    public function fila(array $contrato, array $avance = [], ?array $alertas = null, ?string $celdaEstado = null): array
    {
        $total     = (int) ($avance['total'] ?? 0);
        $completos = (int) ($avance['completos'] ?? 0);
        $porcentaje = $total > 0 ? (int) round($completos * 100 / $total) : 0;
        $celdaAvance = $total > 0
            ? '<div class="avance-bandeja"><div class="small"><span class="fw-semibold">' . $completos . '/' . $total . '</span> completos</div>'
                . '<div class="progress"><div class="progress-bar bg-success" style="width:' . $porcentaje . '%"></div></div>'
                . ((int) ($avance['devueltos'] ?? 0) > 0 ? '<span class="badge bg-warning-subtle text-warning-emphasis me-1">' . (int) $avance['devueltos'] . ' devuelto(s)</span>' : '')
                . ((int) ($avance['revision'] ?? 0) > 0 ? '<span class="badge bg-info-subtle text-info-emphasis">' . (int) $avance['revision'] . ' en revisión</span>' : '')
                . '</div>'
            : '<span class="text-muted">—</span>';

        $datos  = json_decode((string) $contrato['datos'], true);
        $datos  = is_array($datos) ? $datos : [];
        $etapa  = isset($this->etapas[$contrato['etapa']]) ? $contrato['etapa'] : 'ACTIVA';
        $id     = (int) $contrato['id'];
        $valor  = trim((string) ($datos['VALOR_TOTAL_NUMEROS'] ?? ''));
        $cuotas = trim((string) ($datos['NUMERO_PAGOS_MENSUALES'] ?? ''));
        $celdaValor = $valor !== '' ? '<span class="fw-semibold">' . $this->tabla->escapar($valor) . '</span>' : '<span class="text-muted">—</span>';
        $celdaPlazo = $cuotas !== '' ? '<span class="badge bg-light text-dark border">' . $this->tabla->escapar($cuotas) . ' cuotas</span>' : '<span class="text-muted">—</span>';
        if (!empty($contrato['fecha_inicio'])) {
            $ejecucion  = new DatosEjecucionHelper();
            $celdaValor = '<span class="fw-semibold">' . $ejecucion->pesos((string) $contrato['valor_contrato']) . '</span>'
                . '<div class="cfg-secundario">' . (int) $contrato['numero_cuotas'] . ' cuota(s)</div>';
            $celdaPlazo = '<div class="small">' . $this->tabla->escapar($ejecucion->plazoConFin($contrato)) . '</div>';
        }

        return [
            'id'               => $id,
            'seleccion'        => '<input type="checkbox" class="form-check-input chkContrato" value="' . $id . '">',
            'expediente'       => '<div class="fw-semibold">' . $this->tabla->codigo((string) $contrato['expediente']) . '</div>'
                . '<div class="cfg-secundario">Contrato ' . $this->tabla->escapar((string) $contrato['numero_contrato']) . '</div>',
            'contratista'      => '<div class="fw-semibold texto-recortado" title="' . $this->tabla->escapar((string) $contrato['nombre']) . '">' . $this->tabla->escapar((string) $contrato['nombre']) . '</div>'
                . '<div class="cfg-secundario">CC ' . $this->tabla->escapar((string) $contrato['cc']) . '</div>',
            'perfil'           => '<div class="fw-semibold">' . $this->tabla->escapar((string) $contrato['perfil']) . '</div>'
                . '<div class="cfg-secundario">' . $this->tabla->escapar((string) $contrato['modalidad']) . '</div>',
            'valor'            => $celdaValor,
            'plazo'            => $celdaPlazo,
            'avance'           => $celdaAvance,
            'documentos'       => (object) ($avance['estados'] ?? []),
            'etapa'            => $celdaEstado ?? '<span class="badge ' . $this->etapas[$etapa]['clase'] . '">' . $this->etapas[$etapa]['texto'] . '</span>',
            'ultima'           => $contrato['ultimo'] !== null
                ? '<div class="texto-recortado" title="' . $this->tabla->escapar((string) $contrato['ultimo']) . '">' . $this->tabla->escapar((string) $contrato['ultimo']) . '</div><div class="cfg-secundario">' . $this->tabla->escapar((string) $contrato['ultimo_fecha']) . '</div>'
                : '<span class="text-muted">—</span>',
            'acciones'         => '<button type="button" class="btn btn-outline-sofia btn-accion btnAbrirContrato" data-id="' . $id . '" title="Abrir el expediente contractual"><i class="fas fa-folder-open"></i></button>',
            'alertas'          => $alertas === null ? '' : $this->celdaAlertas($alertas),
            'alertas_valor'    => $alertas === null ? '' : (count($alertas) > 0 ? '1' : '0'),
            'modalidad_valor'  => (int) $contrato['id_modalidad'],
            'perfil_valor'     => (int) $contrato['id_perfil'],
            'estado_valor'     => $etapa,
        ];
    }
}
