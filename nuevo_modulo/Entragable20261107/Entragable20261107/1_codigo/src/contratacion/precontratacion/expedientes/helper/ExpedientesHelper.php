<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class ExpedientesHelper
{
    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function estados(): array
    {
        return [
            'BORRADOR' => 'Borrador',
            'VALIDADO' => 'Validado',
            'EMITIDO'  => 'Emitido',
            'ANULADO'  => 'Anulado',
        ];
    }

    public function codigo(int $anio, string $codigoEsquema, int $consecutivo): string
    {
        return 'EXP-' . $anio . '-' . $codigoEsquema . '-' . str_pad((string) $consecutivo, 3, '0', STR_PAD_LEFT);
    }

    public function filaTabla(array $expediente, bool $puedeModificar, bool $puedeAnular): array
    {
        $id     = (int) $expediente['id'];
        $estado = (string) $expediente['estado'];

        return [
            'id'           => $id,
            'codigo'       => $this->tabla->codigo((string) $expediente['codigo']),
            'esquema'      => $this->doble((string) $expediente['esquema_nombre'], (string) $expediente['esquema_codigo']),
            'modalidad'    => $this->doble((string) $expediente['modalidad_nombre'], (string) $expediente['modalidad_codigo']),
            'perfil'       => $this->doble((string) $expediente['perfil_nombre'], (string) $expediente['perfil_codigo']),
            'estado'       => $this->insigniaEstado($estado),
            'estado_valor' => $estado,
            'creacion'     => $this->tabla->auditoria($expediente['usuario_reg'] ?? null, $expediente['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($expediente['usuario_act'] ?? null, $expediente['fec_act'] ?? null),
            'botones'      => $this->botones($id, $estado, $puedeAnular),
        ];
    }

    private function doble(string $principal, string $secundario): string
    {
        return '<span class="fw-semibold">' . $this->tabla->escapar($principal) . '</span>'
            . '<div class="cfg-secundario">' . $this->tabla->escapar($secundario) . '</div>';
    }

    private function insigniaEstado(string $estado): string
    {
        $clases = [
            'BORRADOR' => 'bg-warning-subtle text-warning-emphasis',
            'VALIDADO' => 'bg-info-subtle text-info-emphasis',
            'EMITIDO'  => 'bg-success-subtle text-success-emphasis',
            'ANULADO'  => 'bg-secondary-subtle text-secondary-emphasis',
        ];

        return '<span class="badge ' . ($clases[$estado] ?? 'bg-light text-dark') . '">'
            . $this->tabla->escapar($this->estados()[$estado] ?? $estado) . '</span>';
    }

    private function botones(int $id, string $estado, bool $puedeAnular): string
    {
        $botones = '<button type="button" class="btn btn-editar me-1 btnAbrirExpediente" data-id="' . $id . '" data-principal="1" title="Abrir expediente (o doble clic en la fila)"><span class="fas fa-folder-open"></span></button>';

        if ($puedeAnular && $estado === 'BORRADOR') {
            $botones .= '<button type="button" class="btn btn-estado btnAnularExpediente" data-id="' . $id . '" title="Anular expediente"><span class="fas fa-ban text-danger"></span></button>';
        }

        return '<div class="text-center text-nowrap cfg-acciones">' . $botones . '</div>';
    }
}
