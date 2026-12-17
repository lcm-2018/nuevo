<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Esquemas\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class EsquemasHelper
{
    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function filaTabla(array $esquema, bool $puedeModificar, bool $puedeCrear): array
    {
        $id       = (int) $esquema['id'];
        $activo   = (int) $esquema['estado'] === 1;
        $duplicar = $puedeCrear
            ? '<button type="button" class="btn btn-editar me-1 btnDuplicarEsquema" data-id="' . $id . '" title="Duplicar esquema"><span class="fas fa-copy"></span></button>'
            : '';

        return [
            'id'           => $id,
            'codigo'       => $this->tabla->codigo((string) $esquema['codigo']),
            'nombre'       => '<span class="fw-semibold">' . $this->tabla->escapar((string) $esquema['nombre']) . '</span>'
                . ($esquema['descripcion'] !== null && $esquema['descripcion'] !== ''
                    ? '<div class="cfg-secundario text-wrap">' . $this->tabla->escapar((string) $esquema['descripcion']) . '</div>'
                    : ''),
            'modalidades'  => $this->tabla->conteo((int) $esquema['modalidades'], 'modalidad', 'modalidades'),
            'estado'       => $this->tabla->estado($activo),
            'estado_valor' => $activo ? 1 : 0,
            'creacion'     => $this->tabla->auditoria($esquema['usuario_reg'] ?? null, $esquema['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($esquema['usuario_act'] ?? null, $esquema['fec_act'] ?? null),
            'botones'      => $this->tabla->acciones($id, $activo, $puedeModificar, 'Esquema', 'esquema', $duplicar),
        ];
    }
}
