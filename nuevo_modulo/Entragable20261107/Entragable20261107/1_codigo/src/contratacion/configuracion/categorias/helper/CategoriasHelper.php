<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Categorias\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class CategoriasHelper
{
    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function filaTabla(array $categoria, bool $puedeModificar): array
    {
        $id     = (int) $categoria['id'];
        $activo = (int) $categoria['estado'] === 1;

        return [
            'id'                => $id,
            'nombre'            => '<span class="cfg-categoria">' . $this->tabla->escapar((string) $categoria['nombre']) . '</span>',
            'descripcion'       => $categoria['descripcion']
                ? '<span class="text-wrap">' . $this->tabla->escapar((string) $categoria['descripcion']) . '</span>'
                : '<span class="text-muted small">Sin descripción</span>',
            'variables'         => $this->tabla->conteo((int) $categoria['variables'], 'variable', 'variables')
                . '<div class="cfg-secundario mt-1">' . (int) $categoria['variables_activas'] . ' activas</div>',
            'variables_activas' => (int) $categoria['variables_activas'],
            'estado'            => $this->tabla->estado($activo),
            'estado_valor'      => $activo ? 1 : 0,
            'creacion'          => $this->tabla->auditoria($categoria['usuario_reg'] ?? null, $categoria['fec_reg'] ?? null),
            'modificacion'      => $this->tabla->auditoria($categoria['usuario_act'] ?? null, $categoria['fec_act'] ?? null),
            'botones'           => $this->tabla->acciones($id, $activo, $puedeModificar, 'Categoria', 'categoría'),
        ];
    }
}
