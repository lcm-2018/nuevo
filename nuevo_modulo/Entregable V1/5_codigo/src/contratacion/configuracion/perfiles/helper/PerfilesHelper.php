<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Perfiles\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class PerfilesHelper
{
    /** @var int */
    private $maxObjetoTabla = 140;

    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function filaTabla(array $perfil, bool $puedeModificar): array
    {
        $id     = (int) $perfil['id'];
        $activo = (int) $perfil['estado'] === 1;
        $tipo   = (string) $perfil['id_tipo_servicio'];
        $objeto = (string) $perfil['objeto'];

        return [
            'id'           => $id,
            'codigo'       => $this->tabla->codigo((string) $perfil['codigo']),
            'nombre'       => '<span class="fw-semibold">' . $this->tabla->escapar((string) $perfil['nombre']) . '</span>',
            'tipo'         => $this->tabla->escapar((string) $perfil['tipo_nombre']),
            'unspsc'       => $this->unspsc((string) ($perfil['codigo_unspsc'] ?? ''), (string) ($perfil['descripcion_unspsc'] ?? '')),
            'objeto'       => '<span class="cfg-secundario" title="' . $this->tabla->escapar($objeto) . '">'
                . $this->tabla->escapar(mb_strlen($objeto) > $this->maxObjetoTabla ? mb_substr($objeto, 0, $this->maxObjetoTabla) . '…' : $objeto)
                . '</span>',
            'estado'       => $this->tabla->estado($activo),
            'estado_valor' => $activo ? 1 : 0,
            'tipo_valor'   => $tipo,
            'creacion'     => $this->tabla->auditoria($perfil['usuario_reg'] ?? null, $perfil['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($perfil['usuario_act'] ?? null, $perfil['fec_act'] ?? null),
            'botones'      => $this->tabla->acciones($id, $activo, $puedeModificar, 'Perfil', 'perfil'),
        ];
    }

    private function unspsc(string $codigo, string $descripcion): string
    {
        if ($codigo === '') {
            return '<span class="text-muted small">—</span>';
        }

        return '<span title="' . $this->tabla->escapar($descripcion) . '">' . $this->tabla->codigo($codigo) . '</span>';
    }
}
