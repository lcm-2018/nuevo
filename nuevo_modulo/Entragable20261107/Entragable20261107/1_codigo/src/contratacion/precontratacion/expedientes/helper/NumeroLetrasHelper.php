<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Helper;

class NumeroLetrasHelper
{
    /** @var string[] */
    private $unidades = [
        'cero', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez',
        'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte',
        'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve',
    ];
    /** @var string[] */
    private $decenas = [3 => 'treinta', 4 => 'cuarenta', 5 => 'cincuenta', 6 => 'sesenta', 7 => 'setenta', 8 => 'ochenta', 9 => 'noventa'];
    /** @var string[] */
    private $centenas = [1 => 'ciento', 2 => 'doscientos', 3 => 'trescientos', 4 => 'cuatrocientos', 5 => 'quinientos', 6 => 'seiscientos', 7 => 'setecientos', 8 => 'ochocientos', 9 => 'novecientos'];
    /** @var string[] */
    private $meses = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];
    /** @var int */
    private $maximo = 999999999999;

    public function numeroEnLetras(string $entrada): ?string
    {
        $numero = $this->aEntero($entrada);

        return $numero === null ? null : $this->cardinal($numero);
    }

    public function valorEnLetras(string $entrada): ?string
    {
        $numero = $this->aEntero($entrada);
        if ($numero === null) {
            return null;
        }

        $enteroExacto = $numero >= 1000000 && $numero % 1000000 === 0;

        $moneda = $numero === 1 ? ' PESO M/CTE' : ($enteroExacto ? ' DE PESOS M/CTE' : ' PESOS M/CTE');

        return mb_strtoupper($this->cardinal($numero, true), 'UTF-8') . $moneda;
    }

    public function fechaEnLetras(string $entrada): ?string
    {
        $entrada = trim($entrada);
        $dia = $mes = $anio = 0;

        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $entrada, $m)) {
            list($anio, $mes, $dia) = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})/', $entrada, $m)) {
            list($dia, $mes, $anio) = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        if (!checkdate($mes, $dia, $anio)) {
            return null;
        }

        return $dia . ' de ' . $this->meses[$mes] . ' de ' . $anio;
    }

    public function fechaHoy(): string
    {
        return (int) date('j') . ' de ' . $this->meses[(int) date('n')] . ' de ' . date('Y');
    }

    private function cardinal(int $numero, bool $apocope = false): string
    {
        if ($numero < 0 || $numero > $this->maximo) {
            return '';
        }
        if ($numero === 0) {
            return 'cero';
        }

        $millones = intdiv($numero, 1000000);
        $resto    = $numero % 1000000;
        $partes   = [];

        if ($millones > 0) {
            $partes[] = $millones === 1 ? 'un millón' : $this->hastaMillon($millones, true) . ' millones';
        }
        if ($resto > 0) {
            $partes[] = $this->hastaMillon($resto, $apocope);
        }

        return implode(' ', $partes);
    }

    private function hastaMillon(int $numero, bool $apocope): string
    {
        $miles = intdiv($numero, 1000);
        $resto = $numero % 1000;
        $partes = [];

        if ($miles > 0) {
            $partes[] = $miles === 1 ? 'mil' : $this->hastaMil($miles, true) . ' mil';
        }
        if ($resto > 0) {
            $partes[] = $this->hastaMil($resto, $apocope);
        }

        return implode(' ', $partes);
    }

    private function hastaMil(int $numero, bool $apocope): string
    {
        if ($numero === 100) {
            return 'cien';
        }

        $centena = intdiv($numero, 100);
        $resto   = $numero % 100;
        $partes  = [];

        if ($centena > 0) {
            $partes[] = $this->centenas[$centena];
        }
        if ($resto > 0) {
            $partes[] = $this->hastaCien($resto, $apocope);
        }

        return implode(' ', $partes);
    }

    private function hastaCien(int $numero, bool $apocope): string
    {
        if ($numero < 30) {
            $texto = $this->unidades[$numero];

            return $apocope ? $this->apocopar($texto) : $texto;
        }

        $decena   = intdiv($numero, 10);
        $unidad   = $numero % 10;
        $texto    = $this->decenas[$decena];
        if ($unidad === 0) {
            return $texto;
        }

        $sufijo = $this->unidades[$unidad];

        return $texto . ' y ' . ($apocope ? $this->apocopar($sufijo) : $sufijo);
    }

    private function apocopar(string $texto): string
    {
        if ($texto === 'uno') {
            return 'un';
        }
        if ($texto === 'veintiuno') {
            return 'veintiún';
        }

        return $texto;
    }

    private function aEntero(string $entrada): ?int
    {
        $texto = trim((string) preg_replace('/[^0-9.,\-]/', '', $entrada));
        if ($texto === '' || strpos($texto, '-') !== false) {
            return null;
        }

        $puntos = substr_count($texto, '.');
        $comas  = substr_count($texto, ',');

        if ($puntos > 0 && $comas > 0) {
            $ultimaComa  = strrpos($texto, ',');
            $ultimoPunto = strrpos($texto, '.');
            if ($ultimaComa > $ultimoPunto) {
                $texto = str_replace('.', '', $texto);
                $texto = substr($texto, 0, (int) strrpos($texto, ','));
            } else {
                $texto = str_replace(',', '', $texto);
                $texto = substr($texto, 0, (int) strrpos($texto, '.'));
            }
        } elseif ($puntos > 0) {
            $texto = preg_match('/^\d{1,3}(\.\d{3})+$/', $texto) ? str_replace('.', '', $texto) : substr($texto, 0, (int) strrpos($texto, '.'));
        } elseif ($comas > 0) {
            $texto = preg_match('/^\d{1,3}(,\d{3})+$/', $texto) ? str_replace(',', '', $texto) : substr($texto, 0, (int) strrpos($texto, ','));
        }

        $texto = preg_replace('/\D/', '', $texto);
        if ($texto === '' || strlen($texto) > 12) {
            return null;
        }

        return (int) $texto;
    }
}
