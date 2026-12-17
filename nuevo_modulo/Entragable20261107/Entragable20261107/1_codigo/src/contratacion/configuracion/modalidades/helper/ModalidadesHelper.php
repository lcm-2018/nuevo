<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Modalidades\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class ModalidadesHelper
{
    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function filaTabla(array $modalidad, bool $puedeModificar): array
    {
        $id     = (int) $modalidad['id'];
        $activo = (int) $modalidad['estado'] === 1;

        return [
            'id'           => $id,
            'codigo'       => $this->tabla->codigo((string) $modalidad['codigo']),
            'nombre'       => '<span class="fw-semibold">' . $this->escapar((string) $modalidad['nombre']) . '</span>',
            'cuantia'      => $this->cuantia($modalidad),
            'estado'       => $this->tabla->estado($activo),
            'docs'         => '<div class="text-center text-nowrap">' . $this->botonDocs($id, $activo, (int) ($modalidad['documentos'] ?? 0)) . '</div>',
            'creacion'     => $this->tabla->auditoria($modalidad['usuario_reg'] ?? null, $modalidad['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($modalidad['usuario_act'] ?? null, $modalidad['fec_act'] ?? null),
            'botones'      => $this->tabla->acciones($id, $activo, $puedeModificar, 'Modalidad', 'modalidad'),
            'estado_valor' => $activo ? 1 : 0,
            'nombre_plano' => (string) $modalidad['nombre'],
        ];
    }

    private function cuantia(array $modalidad): string
    {
        if ((int) $modalidad['aplica_limite_cuantia'] !== 1) {
            return $this->bloqueCuantia('Sin límite de cuantía', 'No restringe rangos presupuestales');
        }

        $minima = trim((string) $modalidad['cuantia_minima']);
        $maxima = trim((string) $modalidad['cuantia_maxima']);

        if ($minima !== '' && $maxima !== '') {
            $principal = $this->escapar($minima) . ' <span class="text-muted">–</span> ' . $this->escapar($maxima);
        } elseif ($minima !== '') {
            $principal = 'Desde ' . $this->escapar($minima);
        } else {
            $principal = 'Hasta ' . $this->escapar($maxima);
        }

        return $this->bloqueCuantia($principal, 'Rango económico habilitado', true);
    }

    private function bloqueCuantia(string $principal, string $nota, bool $html = false): string
    {
        $principal = $html ? $principal : $this->escapar($principal);

        return '<div class="cuantia-principal">' . $principal . '</div>'
            . '<div class="cuantia-nota">' . $this->escapar($nota) . '</div>';
    }

    private function botonDocs(int $id, bool $activo, int $documentos): string
    {
        $conteo = '<span class="badge-docs me-2">' . $documentos
            . ($documentos === 1 ? ' documento' : ' documentos') . '</span>';

        if (!$activo) {
            $texto = 'Ver Docs';
            $clase = 'btn-docs';
            $icono = 'fa-eye';
        } else {
            $texto = 'Configuración';
            $clase = $documentos > 0 ? 'btn-docs-configurado' : 'btn-docs';
            $icono = 'fa-cog';
        }

        return $conteo . '<button type="button" class="btn ' . $clase . ' btn-sm btnDocsModalidad" data-id="' . $id . '">'
            . '<i class="fas ' . $icono . ' me-1"></i>' . $texto . '</button>';
    }

    private function escapar(string $valor): string
    {
        return $this->tabla->escapar($valor);
    }
}
