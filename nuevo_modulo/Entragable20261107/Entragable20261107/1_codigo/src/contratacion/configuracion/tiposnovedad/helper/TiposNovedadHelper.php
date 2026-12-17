<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposNovedad\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;
use Src\Contratacion\Ejecucion\Novedades\Helper\ClaseNovedadHelper;

class TiposNovedadHelper
{
    /** @var TablaHelper */
    private $tabla;
    /** @var ClaseNovedadHelper */
    private $clases;

    public function __construct()
    {
        $this->tabla  = new TablaHelper();
        $this->clases = new ClaseNovedadHelper();
    }

    public function filaTabla(array $tipo, bool $puedeModificar): array
    {
        $id     = (int) $tipo['id'];
        $activo = (int) $tipo['estado'] === 1;

        $nombre = '<span class="fw-semibold">' . $this->tabla->escapar((string) $tipo['nombre']) . '</span>';
        if (!empty($tipo['descripcion'])) {
            $nombre .= '<div class="cfg-secundario">' . $this->tabla->escapar((string) $tipo['descripcion']) . '</div>';
        }

        $pide = [];
        if ((int) $tipo['pide_prorroga'] === 1) {
            $pide[] = '<span class="badge bg-info-subtle text-info-emphasis me-1">Prórroga</span>';
        }
        if ((int) $tipo['pide_adicion'] === 1) {
            $pide[] = '<span class="badge bg-success-subtle text-success-emphasis me-1">Adición</span>';
        }

        if ((string) $tipo['clase'] !== 'GENERAL') {
            $pide[] = '<span class="badge bg-warning-subtle text-warning-emphasis me-1">' . $this->tabla->escapar($this->clases->nombre((string) $tipo['clase'])) . '</span>';
        }

        return [
            'id'           => $id,
            'codigo'       => $this->tabla->codigo((string) $tipo['codigo']),
            'nombre'       => $nombre,
            'documento'    => $this->tabla->escapar((string) $tipo['documento']),
            'pide'         => $pide ? implode('', $pide) : '<span class="text-muted">Solo justificación</span>',
            'estado'       => $this->tabla->estado($activo),
            'estado_valor' => $activo ? 1 : 0,
            'creacion'     => $this->tabla->auditoria($tipo['usuario_reg'] ?? null, $tipo['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($tipo['usuario_act'] ?? null, $tipo['fec_act'] ?? null),
            'botones'      => $this->tabla->acciones($id, $activo, $puedeModificar, 'Tipo', 'tipo de novedad'),
        ];
    }
}
