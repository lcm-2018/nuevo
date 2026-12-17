<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Documentos\Helper;

use Src\Contratacion\Configuracion\Comun\Helper\TablaHelper;

class DocumentosHelper
{
    /** @var array<string, string> */
    private $caracteres = [
        'TRANSVERSAL'   => 'Transversal común',
        'DIFERENCIADOR' => 'Diferenciador',
    ];

    /** @var TablaHelper */
    private $tabla;

    public function __construct()
    {
        $this->tabla = new TablaHelper();
    }

    public function filaTabla(array $documento, bool $puedeModificar): array
    {
        $id     = (int) $documento['id'];
        $activo = (int) $documento['estado'] === 1;

        return [
            'id'           => $id,
            'fase'         => $this->tabla->codigo('FASE ' . $documento['fase_codigo'])
                . '<div class="cfg-secundario">' . $this->tabla->escapar((string) $documento['fase_nombre']) . '</div>',
            'orden'        => (int) $documento['orden'],
            'nombre'       => '<span class="fw-semibold">' . $this->tabla->escapar((string) $documento['nombre']) . '</span>'
                . ($documento['descripcion'] ? '<div class="cfg-secundario text-wrap">' . $this->tabla->escapar((string) $documento['descripcion']) . '</div>' : ''),
            'responsable'  => $documento['responsable']
                ? $this->tabla->escapar((string) $documento['responsable'])
                : '<span class="text-muted small">Sin definir</span>',
            'caracter'     => $this->badgeCaracter($documento['caracter']),
            'uso'          => $this->uso($id, (int) ($documento['usos'] ?? 0)),
            'usos'         => (int) ($documento['usos'] ?? 0),
            'estado'       => $this->tabla->estado($activo),
            'estado_valor' => $activo ? 1 : 0,
            'creacion'     => $this->tabla->auditoria($documento['usuario_reg'] ?? null, $documento['fec_reg'] ?? null),
            'modificacion' => $this->tabla->auditoria($documento['usuario_act'] ?? null, $documento['fec_act'] ?? null),
            'botones'      => $this->tabla->acciones($id, $activo, $puedeModificar, 'Documento', 'documento'),
            'id_fase'      => (int) $documento['id_fase'],
            'fase_orden'   => (int) $documento['fase_orden'],
        ];
    }

    public function caracteres(): array
    {
        return $this->caracteres;
    }

    public function usos(array $filas): array
    {
        return array_map(
            function (array $fila): array {
                return [
                    'esquema'   => $fila['esquema_codigo'] . ' - ' . $fila['esquema_nombre'],
                    'modalidad' => $fila['modalidad_codigo'] . ' - ' . $fila['modalidad_nombre'],
                    'tipo'      => $fila['tipo'] === 'CONDICIONAL' ? 'Condicional' : 'Obligatorio',
                    'regla'     => (string) ($fila['regla'] ?? ''),
                ];
            },
            $filas
        );
    }

    private function uso(int $id, int $usos): string
    {
        if ($usos === 0) {
            return '<span class="text-muted small">Sin uso</span>';
        }

        return '<button type="button" class="btn p-0 border-0 btnUsosDocumento" data-id="' . $id . '" title="Ver en qué modalidades se exige">'
            . $this->tabla->conteo($usos, 'modalidad', 'modalidades') . '</button>';
    }

    private function badgeCaracter(?string $caracter): string
    {
        if ($caracter === null || !isset($this->caracteres[$caracter])) {
            return '<span class="text-muted small">Sin definir</span>';
        }

        $clase = $caracter === 'DIFERENCIADOR' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-info-subtle text-info-emphasis';

        return '<span class="badge rounded-pill ' . $clase . '">' . $this->caracteres[$caracter] . '</span>';
    }
}
