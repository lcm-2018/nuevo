<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Helper;

use Config\Clases\Env;
use SimpleXLSX\SimpleXLSX;

class CargaExcelHelper
{
    /** @var string */
    private $hojaCarga = 'Carga';
    /** @var string */
    private $hojaControl = '_control';
    /** @var int */
    private $maxContratos = 1000;
    /** @var int */
    private $maxValor = 2000;
    /** @var int */
    private $maxErrores = 100;
    /** @var string */
    private $tagNombre = 'NOMBRE_CONTRATADO';
    /** @var string */
    private $tagNumeroContrato = 'NUMERO_CONTRATO';
    /** @var string */
    private $formatoNumeroContrato = '/^[\p{L}\p{N}][\p{L}\p{N} \-\/\.]*$/u';
    /** @var int */
    private $maxNumeroContrato = 60;
    /** @var string */
    private $tagCc = 'CC_CONTRATADO';
    /** @var string */
    private $tagCorreo = 'CORREO_CONTRATADO';
    /** @var string */
    private $tagTelefono = 'TELEFONO_CONTRATADO';
    /** @var string */
    private $tagTipo = 'TIPO_IDENTIFICACION';
    /** @var NumeroLetrasHelper|null */
    private $letras;
    /** @var string */
    private $porDefinir = '';

    public function __construct()
    {
        $this->porDefinir = trim((new Env())->obtener('POR_DEFINIR'));
        if (!class_exists(SimpleXLSX::class, false)) {
            require_once dirname(__DIR__, 5) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'SimpleXLSX' . DIRECTORY_SEPARATOR . 'simpleXLSX.php';
        }
    }

    public function analizar(string $ruta, array $esperadas, int $idExpediente, string $huella): array
    {
        $errores = [];
        $avisos  = [];
        $vacio   = ['errores' => [], 'avisos' => [], 'comunes' => [], 'contratos' => [], 'resumen' => ['contratos' => 0, 'comunes' => 0, 'vacios' => 0, 'total_errores' => 0]];

        $excel = $this->abrir($ruta);
        if ($excel === null) {
            return $this->resultado($vacio, [$this->error(0, '', 'El archivo no es un Excel válido o está dañado.')], []);
        }

        $nombres  = $excel->sheetNames();
        $indiceCarga   = array_search($this->hojaCarga, $nombres, true);
        $indiceControl = array_search($this->hojaControl, $nombres, true);

        if ($indiceCarga === false || $indiceControl === false) {
            return $this->resultado($vacio, [$this->error(0, '', 'El archivo no es la plantilla de carga: faltan hojas. Descargue la plantilla de nuevo.')], []);
        }

        $errorControl = $this->validarControl($excel->rows((int) $indiceControl), $idExpediente, $huella);
        if ($errorControl !== null) {
            return $this->resultado($vacio, [$this->error(0, '', $errorControl)], []);
        }

        $filas = $excel->rows((int) $indiceCarga);
        if (!is_array($filas) || count($filas) === 0) {
            return $this->resultado($vacio, [$this->error(0, '', 'La hoja de carga está vacía.')], []);
        }

        $errorEncabezado = $this->validarEncabezado((array) $filas[0], $esperadas);
        if ($errorEncabezado !== null) {
            return $this->resultado($vacio, [$this->error(1, '', $errorEncabezado)], []);
        }

        $contratos = [];
        $comunes   = [];
        $origenComun = [];
        $vacios    = 0;
        $vaciosPorColumna = [];
        $cedulas   = [];
        $correos   = [];

        for ($i = 1, $total = count($filas); $i < $total; $i++) {
            $numeroFila = $i + 1;
            $valores    = $this->valoresDeFila((array) $filas[$i], count($esperadas));

            if ($this->filaVacia($valores)) {
                continue;
            }

            if (count($contratos) >= $this->maxContratos) {
                $errores[] = $this->error($numeroFila, '', "Se admiten hasta {$this->maxContratos} contratos por carga.");
                break;
            }

            $datos = [];
            foreach ($esperadas as $c => $variable) {
                $tag   = (string) $variable['tag'];
                $valor = $valores[$c];

                if ($variable['ambito'] === 'DOCUMENTOS') {
                    if ($valor === '') {
                        continue;
                    }
                    if (!isset($comunes[$tag])) {
                        $comunes[$tag] = $valor;
                        $origenComun[$tag] = $numeroFila;
                    } elseif ($comunes[$tag] !== $valor) {
                        $errores[] = $this->error($numeroFila, $tag, "Valor distinto al de la fila {$origenComun[$tag]}: es un dato común a todos los contratos.");
                    }
                    $this->validarLista($variable, $valor, $numeroFila, $errores);
                    continue;
                }

                if ($valor === '') {
                    if (!empty($variable['fija'])) {
                        $errores[] = $this->error($numeroFila, $tag, 'Dato obligatorio.');
                    } else {
                        $vacios++;
                        $vaciosPorColumna[$tag] = ($vaciosPorColumna[$tag] ?? 0) + 1;
                    }
                    $datos[$tag] = '';
                    continue;
                }

                $this->validarLista($variable, $valor, $numeroFila, $errores);
                $datos[$tag] = $valor;
            }

            $contrato = [
                'numero'   => $numeroFila,
                'nombre'   => (string) ($datos[$this->tagNombre] ?? ''),
                'cc'       => (string) ($datos[$this->tagCc] ?? ''),
                'correo'   => (string) ($datos[$this->tagCorreo] ?? ''),
                'telefono' => (string) ($datos[$this->tagTelefono] ?? ''),
                'tipo'     => strtoupper((string) ($datos[$this->tagTipo] ?? '')),
                'datos'    => $datos,
            ];

            $this->validarContratado($contrato, $numeroFila, $cedulas, $correos, $errores);
            $documento      = $this->separarDocumento($contrato['cc']);
            $contrato['cc'] = $documento['numero'];
            $contrato['dv'] = $documento['dv'];
            $contratos[] = $contrato;
        }

        if (count($contratos) === 0 && count($errores) === 0) {
            $errores[] = $this->error(2, '', 'El Excel no trae ningún contrato: diligencie al menos una fila desde la fila 2.');
        }

        foreach ($esperadas as $variable) {
            if ($variable['ambito'] === 'DOCUMENTOS' && !isset($comunes[$variable['tag']]) && count($contratos) > 0) {
                $vacios++;
                $avisos[] = ['fila' => 0, 'columna' => (string) $variable['tag'], 'mensaje' => 'Dato común sin valor.'];
            }
        }
        foreach ($vaciosPorColumna as $tag => $cantidad) {
            $avisos[] = ['fila' => 0, 'columna' => (string) $tag, 'mensaje' => "{$cantidad} contrato(s) sin valor."];
        }

        $resultado = $this->resultado($vacio, $errores, $avisos);
        $resultado['comunes']   = $comunes;
        $resultado['contratos'] = $contratos;
        $resultado['resumen']   = [
            'contratos'     => count($contratos),
            'comunes'       => count($comunes),
            'vacios'        => $vacios,
            'total_errores' => count($errores),
        ];

        return $resultado;
    }

    public function validarContrato(array $esperadas, array $valores, array $otros): array
    {
        $errores = [];

        foreach ($esperadas as $variable) {
            if (($variable['ambito'] ?? '') !== 'CONTRATOS') {
                continue;
            }

            $tag   = (string) $variable['tag'];
            $valor = trim((string) ($valores[$tag] ?? ''));

            if ($valor === '') {
                if (!empty($variable['fija'])) {
                    $errores[] = $this->error(0, $tag, 'Dato obligatorio.');
                }
                continue;
            }

            $this->validarLista($variable, $valor, 0, $errores);
        }

        $contrato = [
            'nombre'   => trim((string) ($valores[$this->tagNombre] ?? '')),
            'cc'       => trim((string) ($valores[$this->tagCc] ?? '')),
            'correo'   => trim((string) ($valores[$this->tagCorreo] ?? '')),
            'telefono' => trim((string) ($valores[$this->tagTelefono] ?? '')),
            'tipo'     => strtoupper(trim((string) ($valores[$this->tagTipo] ?? ''))),
        ];
        $cedulas = (array) ($otros['cc'] ?? []);
        $correos = (array) ($otros['correo'] ?? []);
        $this->validarContratado($contrato, 0, $cedulas, $correos, $errores);

        return array_map(function (array $error): array {
            return ['columna' => $error['columna'], 'mensaje' => $error['mensaje']];
        }, $errores);
    }

    public function esPorDefinir(string $documento): bool
    {
        return $this->porDefinir !== '' && $this->separarDocumento($documento)['numero'] === $this->porDefinir;
    }

    public function normalizarDocumento(string $documento): string
    {
        return $this->separarDocumento($documento)['numero'];
    }

    /**
     * @return array{numero:string, dv:string}
     */
    private function separarDocumento(string $documento): array
    {
        $sinEspacios = strtoupper((string) preg_replace('/[\s.]+/', '', $documento));

        if (preg_match('/^(\d+)-(\d)$/', $sinEspacios, $partes) === 1) {
            return ['numero' => $partes[1], 'dv' => $partes[2]];
        }

        return ['numero' => (string) preg_replace('/-+/', '', $sinEspacios), 'dv' => ''];
    }

    private function calculable(string $calculo, string $valor): bool
    {
        if ($this->letras === null) {
            $this->letras = new NumeroLetrasHelper();
        }

        switch ($calculo) {
            case 'VALOR_EN_LETRAS':
                return $this->letras->valorEnLetras($valor) !== null;
            case 'NUMERO_EN_LETRAS':
                return $this->letras->numeroEnLetras($valor) !== null;
            case 'FECHA_EN_LETRAS':
                return $this->letras->fechaEnLetras($valor) !== null;
            default:
                return true;
        }
    }

    private function mensajeCalculo(string $calculo): string
    {
        switch ($calculo) {
            case 'VALOR_EN_LETRAS':
                return 'Valor no válido: escríbalo solo con números, por ejemplo 12000000 o 12.000.000.';
            case 'NUMERO_EN_LETRAS':
                return 'Número no válido: escríbalo solo con dígitos.';
            default:
                return 'Fecha no válida: use AAAA-MM-DD o DD/MM/AAAA con una fecha que exista.';
        }
    }

    private function abrir(string $ruta): ?SimpleXLSX
    {
        $anterior = null;
        if (PHP_VERSION_ID < 80000 && function_exists('libxml_disable_entity_loader')) {
            $anterior = libxml_disable_entity_loader(true);
        }

        try {
            $excel = SimpleXLSX::parse($ruta);
        } finally {
            if ($anterior !== null) {
                libxml_disable_entity_loader($anterior);
            }
        }

        return $excel instanceof SimpleXLSX ? $excel : null;
    }

    private function validarControl($filas, int $idExpediente, string $huella): ?string
    {
        if (!is_array($filas)) {
            return 'La hoja de control no se puede leer. Descargue la plantilla de nuevo.';
        }

        $control = [];
        foreach ($filas as $fila) {
            if (isset($fila[0], $fila[1]) && in_array($fila[0], ['expediente', 'huella'], true)) {
                $control[(string) $fila[0]] = (string) $fila[1];
            }
        }

        if (($control['expediente'] ?? '') !== (string) $idExpediente) {
            return 'Este Excel corresponde a otro expediente.';
        }

        if (($control['huella'] ?? '') !== $huella) {
            return 'La plantilla está desactualizada: las variables del expediente cambiaron. Descargue la plantilla de nuevo.';
        }

        return null;
    }

    private function validarEncabezado(array $encabezado, array $esperadas): ?string
    {
        $encontradas = [];
        foreach ($encabezado as $celda) {
            $celda = trim((string) $celda);
            if ($celda === '') {
                continue;
            }
            $encontradas[] = preg_match('/^([A-Z][A-Z0-9_]*)/', $celda, $m) === 1 ? $m[1] : $celda;
        }

        $tags = array_map(function (array $variable): string {
            return (string) $variable['tag'];
        }, $esperadas);

        if ($encontradas !== $tags) {
            return 'Los encabezados no coinciden con la plantilla. No cambie, mueva ni borre columnas; descargue la plantilla de nuevo.';
        }

        return null;
    }

    private function valoresDeFila(array $fila, int $columnas): array
    {
        $valores = [];
        for ($c = 0; $c < $columnas; $c++) {
            $valor = isset($fila[$c]) && !is_array($fila[$c]) ? (string) $fila[$c] : '';
            $valor = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $valor));
            $valores[] = mb_substr($valor, 0, $this->maxValor + 1);
        }

        return $valores;
    }

    private function filaVacia(array $valores): bool
    {
        foreach ($valores as $valor) {
            if ($valor !== '') {
                return false;
            }
        }

        return true;
    }

    private function validarLista(array $variable, string $valor, int $fila, array &$errores): void
    {
        if (mb_strlen($valor) > $this->maxValor) {
            $errores[] = $this->error($fila, (string) $variable['tag'], "El valor supera {$this->maxValor} caracteres.");
            return;
        }

        if (strpos($valor, '{{') !== false || strpos($valor, '}}') !== false) {
            $errores[] = $this->error($fila, (string) $variable['tag'], 'No se permiten llaves dobles {{ }} en el valor.');
            return;
        }

        if ((string) $variable['tag'] === $this->tagNumeroContrato && (mb_strlen($valor) > $this->maxNumeroContrato || !preg_match($this->formatoNumeroContrato, $valor))) {
            $errores[] = $this->error($fila, $this->tagNumeroContrato, 'Use solo letras, números, guion, barra, punto y espacio (máximo ' . $this->maxNumeroContrato . ' caracteres).');
            return;
        }

        $calculo = (string) ($variable['calculo'] ?? '');
        if ($calculo !== '' && !$this->calculable($calculo, $valor)) {
            $errores[] = $this->error($fila, (string) $variable['tag'], $this->mensajeCalculo($calculo));
            return;
        }

        $opciones = $variable['opciones'] ?? [];
        if (count($opciones) > 0 && !in_array(mb_strtolower($valor), array_map('mb_strtolower', $opciones), true)) {
            $errores[] = $this->error($fila, (string) $variable['tag'], 'Valor fuera de la lista: ' . implode(', ', $opciones) . '.');
        }
    }

    private function validarContratado(array $contrato, int $fila, array &$cedulas, array &$correos, array &$errores): void
    {
        if ($contrato['nombre'] !== '' && mb_strlen($contrato['nombre']) > 200) {
            $errores[] = $this->error($fila, $this->tagNombre, 'El nombre supera 200 caracteres.');
        }

        if ($contrato['cc'] !== '') {
            $partes    = $this->separarDocumento($contrato['cc']);
            $documento = $partes['numero'];
            $tipo      = (string) ($contrato['tipo'] ?? '');
            $porDefinir = $this->porDefinir !== '' && $documento === $this->porDefinir;
            if (!preg_match('/^[A-Za-z0-9.\-]{5,20}$/', $contrato['cc']) || strlen($documento) < 5) {
                $errores[] = $this->error($fila, $this->tagCc, 'Documento no válido: use de 5 a 20 letras, números, puntos o guiones.');
            } elseif ($partes['dv'] !== '' && $tipo !== '' && $tipo !== 'NIT') {
                $errores[] = $this->error($fila, $this->tagCc, 'El dígito de verificación (número-DV) solo aplica cuando el tipo de documento es NIT.');
            } elseif (!$porDefinir && isset($cedulas[$documento])) {
                $errores[] = $this->error($fila, $this->tagCc, "Documento repetido (también en la fila {$cedulas[$documento]}).");
            } elseif (!$porDefinir) {
                $cedulas[$documento] = $fila;
            }
        }

        $correoLibre = $this->porDefinir !== '' && $this->separarDocumento($contrato['cc'])['numero'] === $this->porDefinir;
        if ($contrato['correo'] !== '') {
            if (mb_strlen($contrato['correo']) > 150 || filter_var($contrato['correo'], FILTER_VALIDATE_EMAIL) === false) {
                $errores[] = $this->error($fila, $this->tagCorreo, 'Correo electrónico no válido.');
            } elseif (!$correoLibre && isset($correos[mb_strtolower($contrato['correo'])])) {
                $errores[] = $this->error($fila, $this->tagCorreo, "Correo repetido (también en la fila {$correos[mb_strtolower($contrato['correo'])]}).");
            } elseif (!$correoLibre) {
                $correos[mb_strtolower($contrato['correo'])] = $fila;
            }
        }

        if ($contrato['telefono'] !== '') {
            $digitos = (string) preg_replace('/\D/', '', $contrato['telefono']);
            if (!preg_match('/^[0-9+\s().\-]{7,30}$/', $contrato['telefono']) || strlen($digitos) < 7 || strlen($digitos) > 15) {
                $errores[] = $this->error($fila, $this->tagTelefono, 'Teléfono no válido: use de 7 a 15 dígitos.');
            }
        }
    }

    private function resultado(array $base, array $errores, array $avisos): array
    {
        $total = count($errores);
        $base['errores'] = array_slice($errores, 0, $this->maxErrores);
        $base['avisos']  = array_slice($avisos, 0, $this->maxErrores);
        $base['resumen']['total_errores'] = $total;

        return $base;
    }

    private function error(int $fila, string $columna, string $mensaje): array
    {
        return ['fila' => $fila, 'columna' => $columna, 'mensaje' => $mensaje];
    }
}
