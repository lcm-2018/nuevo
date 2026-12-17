<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Variables\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class VariablesHelper
{
    /** @var TablaHelper */
    private $tabla;
    /** @var ReglasVariablesHelper */
    private $reglas;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
        $this->reglas = new ReglasVariablesHelper();
    }

    private function tipo(array $variable): string
    {
        $origen = (string) ($variable['origen'] ?? 'MANUAL');
        $clases = ['MANUAL' => 'bg-secondary-subtle text-secondary-emphasis', 'AUTOMATICA' => 'bg-info-subtle text-info-emphasis', 'CALCULADA' => 'bg-warning-subtle text-warning-emphasis'];
        $html   = '<span class="badge ' . ($clases[$origen] ?? $clases['MANUAL']) . '">' . $this->tabla->escapar($this->reglas->etiqueta($origen, $variable['regla'] ?? null)) . '</span>';

        if ($origen === 'MANUAL' && ($variable['ambito'] ?? 'CONTRATO') === 'COMUN') {
            $html .= ' <span class="badge bg-light text-dark border">Común</span>';
        }

        $tiposDato = ['TEXTO_LARGO' => 'Texto largo', 'NUMERO' => 'Número', 'FECHA' => 'Fecha'];
        if ($origen === 'MANUAL' && isset($tiposDato[(string) ($variable['tipo_dato'] ?? '')])) {
            $html .= ' <span class="badge bg-success-subtle text-success-emphasis">' . $tiposDato[(string) $variable['tipo_dato']] . '</span>';
        }

        if (!empty($variable['opciones'])) {
            $html .= ' <span class="badge bg-primary-subtle text-primary-emphasis">Lista</span>';
        }

        return $html;
    }

    public function filaTabla(array $variable, bool $puedeModificar): array
    {
        $id     = (int) $variable['id'];
        $activo = (int) $variable['estado'] === 1;

        return [
            'id'              => $id,
            'tag'             => '<span class="cfg-tag">{{' . $this->tabla->escapar((string) $variable['tag']) . '}}</span>',
            'descripcion'     => $this->tabla->escapar((string) $variable['descripcion']),
            'categoria'       => '<span class="cfg-categoria">' . $this->tabla->escapar((string) $variable['categoria']) . '</span>',
            'categoria_valor' => (int) $variable['id_categoria'],
            'tipo'            => $this->tipo($variable),
            'estado'          => $this->tabla->estado($activo),
            'estado_valor'    => $activo ? 1 : 0,
            'creacion'        => $this->tabla->auditoria($variable['usuario_reg'] ?? null, $variable['fec_reg'] ?? null),
            'modificacion'    => $this->tabla->auditoria($variable['usuario_act'] ?? null, $variable['fec_act'] ?? null),
            'botones'         => $this->tabla->acciones($id, $activo, $puedeModificar, 'Variable', 'variable'),
        ];
    }
}
