<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Helper;

class PlantillasHelper
{
    /** @var string */
    private $patronTag = '/^[A-Z][A-Z0-9_]*$/';

    public function tagValido(string $tag): bool
    {
        return (bool) preg_match($this->patronTag, $tag);
    }

    public function plantillaDocumento(array $item): array
    {
        return $this->archivo($item);
    }

    public function extractor(array $item, array $variables): array
    {
        return [
            'documento' => (string) $item['documento'],
            'plantilla' => $this->plantillaDocumento($item),
            'variables' => array_map(
                function (array $variable): array {
                    return [
                        'tag'         => (string) $variable['tag'],
                        'texto'       => (string) ($variable['texto_ejemplo'] ?? ''),
                        'descripcion' => (string) ($variable['descripcion'] ?? ''),
                        'categoria'   => (string) ($variable['categoria'] ?? ''),
                    ];
                },
                $variables
            ),
        ];
    }

    public function historial(array $filas, bool $conDetalle = true): array
    {
        $etiquetas = [
            'subirWord'        => 'Documento cargado',
            'guardarTexto'     => 'Texto corregido',
            'eliminar'         => 'Documento eliminado',
            'guardarVariables' => 'Variables guardadas',
            'guardarAsignadas' => 'Variables asignadas',
        ];

        return array_map(
            function (array $fila) use ($etiquetas, $conDetalle): array {
                $accion  = (string) ($fila['accion'] ?? '');
                $cambios = !empty($fila['cambios']) ? json_decode((string) $fila['cambios'], true) : null;

                return [
                    'cambios' => $conDetalle && is_array($cambios) ? $cambios : null,
                    'id'      => (int) $fila['id'],
                    'fecha'   => date('d/m/Y H:i', (int) strtotime((string) $fila['fecha'])),
                    'nivel'   => $accion === 'eliminar' ? 'error' : 'info',
                    'accion'  => $etiquetas[$accion] ?? $accion,
                    'evento'  => (string) $fila['resumen'],
                    'usuario' => (string) $fila['usuario'],
                ];
            },
            $filas
        );
    }

    private function archivo(array $fila): array
    {
        $archivo = (string) ($fila['plantilla_archivo'] ?? '');

        return [
            'tiene'  => $archivo !== '',
            'nombre' => (string) ($fila['plantilla_nombre'] ?? ''),
            'fecha'  => (string) ($fila['plantilla_fecha'] ?? ''),
        ];
    }
}
