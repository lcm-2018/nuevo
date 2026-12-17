<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Helper;

use Src\Contratacion\Terceros\Helper\TercerosHelper;

class ResolutorValoresHelper
{
    /** @var NumeroLetrasHelper */
    private $letras;
    /** @var TercerosHelper */
    private $tercero;

    public function __construct()
    {
        $this->letras  = new NumeroLetrasHelper();
        $this->tercero = new TercerosHelper();
    }

    /**
     * @param array<int, array> $derivadas  variables del catálogo con origen AUTOMATICA o CALCULADA
     * @param array<string, string> $contexto  codigo, vigencia, modalidad, perfil, fecha_emision
     * @param array<string, string> $comunes
     * @param array<string, string> $datos
     * @return array{valores: array<string, string>, faltantes: array<int, array{tag:string, motivo:string}>}
     */
    public function resolver(array $derivadas, array $contexto, array $comunes, array $datos): array
    {
        $valores = [];
        foreach (array_merge($comunes, $datos) as $tag => $valor) {
            $valores[strtoupper((string) $tag)] = trim((string) $valor);
        }

        $faltantes = [];

        foreach ($derivadas as $variable) {
            $tag = strtoupper((string) $variable['tag']);

            if ($variable['origen'] === 'AUTOMATICA') {
                $valor = $this->automatica((string) $variable['regla'], $contexto);
                $valores[$tag] = $valor;
                if ($valor === '') {
                    $motivo      = $this->tercero->esReglaDeTercero((string) $variable['regla'])
                        ? 'El tercero no existe o no tiene este dato.'
                        : 'El sistema no tiene el dato para esta variable automática.';
                    $faltantes[] = ['tag' => $tag, 'motivo' => $motivo];
                }
            }
        }

        foreach ($derivadas as $variable) {
            $tag = strtoupper((string) $variable['tag']);

            if ($variable['origen'] !== 'CALCULADA') {
                continue;
            }

            $fuente = strtoupper((string) $variable['tag_origen']);
            $origen = $valores[$fuente] ?? '';
            $valor  = $origen === '' ? null : $this->calculada((string) $variable['regla'], $origen);

            if ($valor === null) {
                $valores[$tag] = '';
                $faltantes[] = ['tag' => $tag, 'motivo' => $origen === '' ? "Falta el valor de {$fuente}." : "No se pudo calcular desde {$fuente} ({$origen})."];
                continue;
            }

            $valores[$tag] = $valor;
        }

        return ['valores' => $valores, 'faltantes' => $faltantes];
    }

    private function automatica(string $regla, array $contexto): string
    {
        switch ($regla) {
            case 'CODIGO_EXPEDIENTE':
                return (string) ($contexto['codigo'] ?? '');
            case 'VIGENCIA':
                return (string) ($contexto['vigencia'] ?? '');
            case 'FECHA_EMISION':
                return (string) ($contexto['fecha_emision'] ?? '');
            case 'MODALIDAD':
                return (string) ($contexto['modalidad'] ?? '');
            case 'PERFIL':
                return (string) ($contexto['perfil'] ?? '');
            default:
                $clave = $this->tercero->claveDeRegla($regla);

                return $clave !== '' ? (string) ($contexto['tercero'][$clave] ?? '') : '';
        }
    }

    private function calculada(string $regla, string $origen): ?string
    {
        switch ($regla) {
            case 'VALOR_EN_LETRAS':
                return $this->letras->valorEnLetras($origen);
            case 'NUMERO_EN_LETRAS':
                return $this->letras->numeroEnLetras($origen);
            case 'FECHA_EN_LETRAS':
                return $this->letras->fechaEnLetras($origen);
            default:
                return null;
        }
    }
}
