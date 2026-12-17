<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposCierre\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class TiposCierreHelper
{
    /** @var array<string, string> */
    private $clases = ['TERMINACION' => 'Terminación', 'LIQUIDACION' => 'Liquidación'];

    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function clases(): array
    {
        return $this->clases;
    }

    public function esClaseValida(string $clase): bool
    {
        return isset($this->clases[$clase]);
    }

    public function nombreClase(string $clase): string
    {
        return $this->clases[$clase] ?? $clase;
    }

    public function normalizarCodigo(string $nombre): string
    {
        $limpio = strtr(mb_strtoupper(trim($nombre)), ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
        $limpio = (string) preg_replace('/[^A-Z0-9]+/', '_', $limpio);

        return mb_substr(trim($limpio, '_'), 0, 40);
    }

    public function filaTabla(array $tipo, bool $puedeModificar): array
    {
        $id     = (int) $tipo['id'];
        $activo = (int) $tipo['estado'] === 1;

        return [
            'id'           => $id,
            'codigo'       => $this->tabla->codigo((string) $tipo['codigo']),
            'clase'        => '<span class="badge bg-warning-subtle text-warning-emphasis">' . $this->tabla->escapar($this->nombreClase((string) $tipo['clase'])) . '</span>',
            'clase_valor'  => (string) $tipo['clase'],
            'nombre'       => '<span class="fw-semibold">' . $this->tabla->escapar((string) $tipo['nombre']) . '</span>',
            'estado'       => $this->tabla->estado($activo),
            'estado_valor' => $activo ? 1 : 0,
            'creacion'     => $this->tabla->auditoria($tipo['usuario_reg'] ?? null, $tipo['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($tipo['usuario_act'] ?? null, $tipo['fec_act'] ?? null),
            'botones'      => $this->tabla->acciones($id, $activo, $puedeModificar, 'Cierre', 'tipo de cierre'),
        ];
    }
}
