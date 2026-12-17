<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Zonas\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class ZonasHelper
{
    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function filaTabla(array $zona, bool $puedeModificar): array
    {
        $id     = (int) $zona['id'];
        $activo = (int) $zona['estado'] === 1;

        return [
            'id'           => $id,
            'codigo'       => $this->tabla->codigo((string) $zona['codigo']),
            'descripcion'  => '<span class="fw-semibold">' . $this->tabla->escapar((string) $zona['descripcion']) . '</span>',
            'estado'       => $this->tabla->estado($activo),
            'estado_valor' => $activo ? 1 : 0,
            'creacion'     => $this->tabla->auditoria($zona['usuario_reg'] ?? null, $zona['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($zona['usuario_act'] ?? null, $zona['fec_act'] ?? null),
            'botones'      => $this->tabla->acciones($id, $activo, $puedeModificar, 'Zona', 'zona'),
        ];
    }
}
