<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Comun\Helper;

class TablaHelper
{
    public function estado(bool $activo): string
    {
        return $activo
            ? '<span class="cfg-estado activo"><i class="fas fa-circle"></i>Activo</span>'
            : '<span class="cfg-estado inactivo"><i class="fas fa-circle"></i>Inactivo</span>';
    }

    public function codigo(string $codigo): string
    {
        return '<span class="badge-codigo">' . $this->escapar($codigo) . '</span>';
    }

    public function conteo(int $cantidad, string $singular, string $plural): string
    {
        return '<span class="cfg-conteo">' . $cantidad . ' ' . ($cantidad === 1 ? $singular : $plural) . '</span>';
    }

    public function auditoria(?string $usuario, ?string $fecha): string
    {
        if ($fecha === null || $fecha === '') {
            return '<span class="text-muted small">—</span>';
        }

        return '<div class="cfg-auditoria"><div class="usuario">' . $this->escapar($usuario !== null && $usuario !== '' ? $usuario : '—') . '</div>'
            . '<div class="fecha">' . $this->escapar($fecha) . '</div></div>';
    }

    public function acciones(int $id, bool $activo, bool $puedeModificar, string $entidad, string $nombre, string $extra = ''): string
    {
        if (!$puedeModificar && $extra === '') {
            return '<div class="text-center text-muted small">—</div>';
        }

        $botones = '';
        if ($puedeModificar) {
            $botones .= $activo
                ? '<button type="button" class="btn btn-editar me-1 btnEditar' . $entidad . '" data-id="' . $id . '" data-principal="1" title="Editar (o doble clic en la fila)"><span class="fas fa-pencil-alt"></span></button>'
                : '<button type="button" class="btn btn-editar me-1" title="' . $this->escapar(ucfirst($nombre)) . ' inactivo(a): actívelo(a) para editar" disabled><span class="fas fa-pencil-alt"></span></button>';
        }

        $botones .= $extra;

        if ($puedeModificar) {
            $botones .= '<button type="button" class="btn btn-estado btnEstado' . $entidad . '" data-id="' . $id . '" data-estado="' . ($activo ? 0 : 1) . '" title="' . ($activo ? 'Inactivar' : 'Activar') . '">'
                . '<span class="fas ' . ($activo ? 'fa-toggle-on text-success' : 'fa-toggle-off text-secondary') . ' fa-lg"></span></button>';
        }

        return '<div class="text-center text-nowrap cfg-acciones">' . $botones . '</div>';
    }

    public function escapar(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
    }
}
