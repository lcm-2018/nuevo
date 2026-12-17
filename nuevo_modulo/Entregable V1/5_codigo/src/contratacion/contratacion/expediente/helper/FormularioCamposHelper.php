<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Helper;

use DateTime;

class FormularioCamposHelper
{
    /** @var int */
    private $maxTexto = 500;
    /** @var int */
    private $maxTextoLargo = 4000;
    /** @var LlavesDoblesHelper */
    private $llaves;

    public function __construct()
    {
        $this->llaves = new LlavesDoblesHelper();
    }

    public function opciones(array $campo): array
    {
        $opciones = (string) ($campo['opciones'] ?? '');

        return $opciones === '' ? [] : array_values(array_filter(explode('|', $opciones), function (string $opcion): bool {
            return $opcion !== '';
        }));
    }

    public function normalizar(array $campo, string $valor): array
    {
        $valor = trim($valor);
        $tipo  = (string) $campo['tipo_dato'];
        $etiqueta = (string) $campo['descripcion'];

        if ($valor === '') {
            return ['valor' => '', 'error' => null];
        }

        if ($tipo === 'FECHA') {
            $fecha = DateTime::createFromFormat('Y-m-d', $valor);
            if ($fecha === false || $fecha->format('Y-m-d') !== $valor) {
                return ['valor' => '', 'error' => "«{$etiqueta}»: la fecha no es válida."];
            }

            return ['valor' => $valor, 'error' => null];
        }

        if ($tipo === 'NUMERO') {
            $numero = str_replace(' ', '', $valor);
            if (strpos($numero, ',') !== false) {
                $numero = str_replace(',', '.', str_replace('.', '', $numero));
            } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $numero)) {
                $numero = str_replace('.', '', $numero);
            }
            if (!preg_match('/^-?\d{1,15}(\.\d{1,4})?$/', $numero)) {
                return ['valor' => '', 'error' => "«{$etiqueta}»: escriba un número válido (solo dígitos y, si aplica, decimales)."];
            }

            return ['valor' => $numero, 'error' => null];
        }

        if ($this->llaves->contiene($valor)) {
            return ['valor' => '', 'error' => "«{$etiqueta}»: " . lcfirst($this->llaves->mensaje())];
        }

        $maximo = $tipo === 'TEXTO_LARGO' ? $this->maxTextoLargo : $this->maxTexto;
        if (mb_strlen($valor) > $maximo) {
            return ['valor' => '', 'error' => "«{$etiqueta}» no puede superar {$maximo} caracteres."];
        }

        $opciones = $this->opciones($campo);
        if ($tipo === 'TEXTO' && count($opciones) > 0 && !in_array($valor, $opciones, true)) {
            return ['valor' => '', 'error' => "«{$etiqueta}»: seleccione una de las opciones de la lista."];
        }

        return ['valor' => $valor, 'error' => null];
    }
}
