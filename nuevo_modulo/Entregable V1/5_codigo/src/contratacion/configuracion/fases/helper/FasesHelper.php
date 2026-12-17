<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Fases\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class FasesHelper
{
    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function filaTabla(array $fase, bool $puedeModificar): array
    {
        $id     = (int) $fase['id'];
        $activo = (int) $fase['estado'] === 1;

        return [
            'id'           => $id,
            'orden'        => (int) $fase['orden'],
            'codigo'       => $this->tabla->codigo('FASE ' . $fase['codigo']),
            'nombre'       => '<span class="fw-semibold">' . $this->tabla->escapar((string) $fase['nombre']) . '</span>',
            'documentos'   => $this->tabla->conteo((int) $fase['documentos'], 'documento', 'documentos')
                . '<div class="cfg-secundario mt-1">' . (int) ($fase['en_uso'] ?? 0) . ' en uso</div>',
            'estado'       => $this->tabla->estado($activo),
            'estado_valor' => $activo ? 1 : 0,
            'creacion'     => $this->tabla->auditoria($fase['usuario_reg'] ?? null, $fase['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($fase['usuario_act'] ?? null, $fase['fec_act'] ?? null),
            'botones'      => $this->tabla->acciones($id, $activo, $puedeModificar, 'Fase', 'fase'),
        ];
    }
}
