<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Novedades\Helper;

use DateTime;
use Src\Contratacion\Configuracion\TiposCierre\Repositorio\TiposCierreRepositorio;
use Src\Contratacion\Ejecucion\Datos\Helper\DatosEjecucionHelper;
use Src\Contratacion\Ejecucion\Datos\Repositorio\DatosEjecucionRepositorio;
use Src\Contratacion\Ejecucion\Novedades\Repositorio\NovedadesRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Helper\CargaExcelHelper;
use Src\Contratacion\Precontratacion\Expedientes\Helper\NumeroLetrasHelper;
use Src\Contratacion\Terceros\Manager\TercerosManager;

class ReglasClaseHelper
{
    /** @var int */
    private $maxDigitosValor = 15;
    /** @var int */
    private $maxNombreTercero = 150;

    /** @var NovedadesRepositorio */
    private $repositorio;
    /** @var DatosEjecucionRepositorio */
    private $ejecucion;
    /** @var TiposCierreRepositorio */
    private $cierres;
    /** @var DatosEjecucionHelper */
    private $fechas;
    /** @var ClaseNovedadHelper */
    private $clases;
    /** @var NumeroLetrasHelper */
    private $letras;
    /** @var CargaExcelHelper */
    private $documentos;
    /** @var TercerosManager|null */
    private $terceros;

    public function __construct(NovedadesRepositorio $repositorio, DatosEjecucionRepositorio $ejecucion, TiposCierreRepositorio $cierres)
    {
        $this->cierres     = $cierres;
        $this->repositorio = $repositorio;
        $this->ejecucion   = $ejecucion;
        $this->fechas      = new DatosEjecucionHelper();
        $this->clases      = new ClaseNovedadHelper();
        $this->letras      = new NumeroLetrasHelper();
        $this->documentos  = new CargaExcelHelper();
    }

    /**
     * @return array{error:?string, campos:array<string, mixed>, valores:array<string, string>}
     */
    public function evaluar(string $clase, array $datos, array $contrato, int $idContractual): array
    {
        $campos = [
            'fecha_inicio' => null, 'fecha_fin' => null, 'fecha_evento' => null, 'id_novedad_ref' => null,
            'nit_cesionario' => null, 'nombre_cesionario' => null, 'tipo_cierre' => null,
            'valor_favor_entidad' => null, 'valor_favor_contratista' => null, 'avance' => null,
        ];
        $valores = [
            'FECHA_INICIO_SUSPENSION' => '', 'FECHA_FIN_SUSPENSION' => '', 'CODIGO_SUSPENSION_REFERIDA' => '', 'FECHA_EVENTO_NOVEDAD' => '',
            'NIT_CESIONARIO' => '', 'NOMBRE_CESIONARIO' => '', 'TIPO_CIERRE' => '',
            'VALOR_FAVOR_ENTIDAD' => '', 'VALOR_FAVOR_ENTIDAD_LETRAS' => '', 'VALOR_FAVOR_CONTRATISTA' => '', 'VALOR_FAVOR_CONTRATISTA_LETRAS' => '',
            'PERIODO_INFORME' => '', 'FECHA_INICIO_PERIODO_INFORME' => '', 'FECHA_FIN_PERIODO_INFORME' => '', 'AVANCE_INFORME' => '',
        ];

        if ($clase === 'GENERAL') {
            return ['error' => null, 'campos' => $campos, 'valores' => $valores];
        }

        $ejecucion = $this->ejecucion->obtener($idContractual);
        $minimo    = $ejecucion === null ? null : $this->fechas->fechaValida((string) $ejecucion['fecha_inicio']);

        if ($this->clases->unicaPorContrato($clase) && $this->repositorio->existeClase($idContractual, $clase)) {
            return $this->error('El contrato ya tiene una novedad de este tipo en curso o aprobada.', $campos, $valores);
        }

        $metodo = 'clase' . ucfirst(strtolower($clase));

        return $this->{$metodo}($datos, $contrato, $idContractual, $minimo, $campos, $valores);
    }

    private function claseInforme(array $datos, array $contrato, int $idContractual, ?DateTime $minimo, array $campos, array $valores): array
    {
        $desde = $this->fechas->fechaValida(trim((string) ($datos['fecha_inicio'] ?? '')));
        $hasta = $this->fechas->fechaValida(trim((string) ($datos['fecha_fin'] ?? '')));
        if ($desde === null || $hasta === null) {
            return $this->error('Indique el inicio y el fin del periodo del informe.', $campos, $valores);
        }
        if ($desde > $hasta) {
            return $this->error('El inicio del periodo no puede ser posterior a su fin.', $campos, $valores);
        }
        if ($minimo !== null && $desde < $minimo) {
            return $this->error('El periodo no puede empezar antes de la fecha de inicio del contrato (' . $minimo->format('d/m/Y') . ').', $campos, $valores);
        }

        $texto = trim((string) ($datos['avance'] ?? ''));
        if (preg_match('/^\d{1,3}$/', $texto) !== 1 || (int) $texto > 100) {
            return $this->error('El avance debe ser un número entero entre 0 y 100.', $campos, $valores);
        }

        foreach ($this->repositorio->informes($idContractual) as $otro) {
            if ($desde->format('Y-m-d') <= (string) $otro['fecha_fin'] && (string) $otro['fecha_inicio'] <= $hasta->format('Y-m-d')) {
                return $this->error("El periodo se cruza con el informe {$otro['codigo']}.", $campos, $valores);
            }
        }

        $campos['fecha_inicio'] = $desde->format('Y-m-d');
        $campos['fecha_fin']    = $hasta->format('Y-m-d');
        $campos['avance']       = (int) $texto;
        $valores['FECHA_INICIO_PERIODO_INFORME'] = (string) $this->letras->fechaEnLetras($campos['fecha_inicio']);
        $valores['FECHA_FIN_PERIODO_INFORME']    = (string) $this->letras->fechaEnLetras($campos['fecha_fin']);
        $valores['PERIODO_INFORME']              = 'del ' . $valores['FECHA_INICIO_PERIODO_INFORME'] . ' al ' . $valores['FECHA_FIN_PERIODO_INFORME'];
        $valores['AVANCE_INFORME']               = (string) $campos['avance'];

        return ['error' => null, 'campos' => $campos, 'valores' => $valores];
    }

    private function claseSuspension(array $datos, array $contrato, int $idContractual, ?DateTime $minimo, array $campos, array $valores): array
    {
        $inicio = $this->fechas->fechaValida(trim((string) ($datos['fecha_inicio'] ?? '')));
        $fin    = $this->fechas->fechaValida(trim((string) ($datos['fecha_fin'] ?? '')));
        if ($inicio === null || $fin === null) {
            return $this->error('Indique la fecha de inicio y la fecha de fin de la suspensión.', $campos, $valores);
        }
        if ($inicio >= $fin) {
            return $this->error('La fecha de inicio de la suspensión debe ser anterior a la fecha de fin.', $campos, $valores);
        }
        if ($minimo !== null && $inicio < $minimo) {
            return $this->error('La suspensión no puede empezar antes de la fecha de inicio del contrato (' . $minimo->format('d/m/Y') . ').', $campos, $valores);
        }
        foreach ($this->repositorio->suspensiones($idContractual) as $otra) {
            if ($inicio->format('Y-m-d') <= (string) $otra['fecha_fin'] && (string) $otra['fecha_inicio'] <= $fin->format('Y-m-d')) {
                return $this->error("Las fechas se cruzan con la suspensión {$otra['codigo']}.", $campos, $valores);
            }
        }

        $campos['fecha_inicio'] = $inicio->format('Y-m-d');
        $campos['fecha_fin']    = $fin->format('Y-m-d');
        $valores['FECHA_INICIO_SUSPENSION'] = (string) $this->letras->fechaEnLetras($campos['fecha_inicio']);
        $valores['FECHA_FIN_SUSPENSION']    = (string) $this->letras->fechaEnLetras($campos['fecha_fin']);

        return ['error' => null, 'campos' => $campos, 'valores' => $valores];
    }

    private function claseReinicio(array $datos, array $contrato, int $idContractual, ?DateTime $minimo, array $campos, array $valores): array
    {
        $idSuspension = (int) ($datos['id_suspension'] ?? 0);
        $suspension   = null;
        foreach ($this->repositorio->suspensiones($idContractual) as $fila) {
            if ((int) $fila['id'] === $idSuspension) {
                $suspension = $fila;
            }
        }
        if ($suspension === null) {
            return $this->error('Seleccione la suspensión que se reinicia.', $campos, $valores);
        }
        if ($this->repositorio->tieneReinicio($idSuspension)) {
            return $this->error("La suspensión {$suspension['codigo']} ya tiene un reinicio.", $campos, $valores);
        }

        $fecha = $this->fechas->fechaValida(trim((string) ($datos['fecha_evento'] ?? '')));
        if ($fecha === null) {
            return $this->error('Indique la fecha del reinicio.', $campos, $valores);
        }
        $texto = $fecha->format('Y-m-d');
        if ($texto < (string) $suspension['fecha_inicio'] || $texto > (string) $suspension['fecha_fin']) {
            return $this->error('La fecha del reinicio debe estar dentro del periodo de la suspensión (' . $this->fechas->fechaCorta((string) $suspension['fecha_inicio']) . ' a ' . $this->fechas->fechaCorta((string) $suspension['fecha_fin']) . ').', $campos, $valores);
        }

        $campos['id_novedad_ref'] = $idSuspension;
        $campos['fecha_evento']   = $texto;
        $valores['CODIGO_SUSPENSION_REFERIDA'] = (string) $suspension['codigo'];
        $valores['FECHA_INICIO_SUSPENSION']    = (string) $this->letras->fechaEnLetras((string) $suspension['fecha_inicio']);
        $valores['FECHA_FIN_SUSPENSION']       = (string) $this->letras->fechaEnLetras((string) $suspension['fecha_fin']);
        $valores['FECHA_EVENTO_NOVEDAD']       = (string) $this->letras->fechaEnLetras($texto);

        return ['error' => null, 'campos' => $campos, 'valores' => $valores];
    }

    private function claseCesion(array $datos, array $contrato, int $idContractual, ?DateTime $minimo, array $campos, array $valores): array
    {
        $fecha = $this->fechaEvento($datos, $minimo);
        if ($fecha === null) {
            return $this->error($this->mensajeFecha('cesión', $minimo), $campos, $valores);
        }

        $nit = $this->documentos->normalizarDocumento(trim((string) ($datos['nit_cesionario'] ?? '')));
        if ($nit === '') {
            return $this->error('Indique el documento del cesionario.', $campos, $valores);
        }
        if ($nit === $this->documentos->normalizarDocumento((string) $contrato['cc'])) {
            return $this->error('El cesionario no puede ser el mismo contratista.', $campos, $valores);
        }

        $consulta = $this->terceros()->consultar(['documentos' => [$nit]]);
        $mapa     = $consulta->getSuccess() ? $consulta->getDatos() : null;
        if ($mapa === null) {
            return $this->error('No fue posible consultar el cesionario. Intente de nuevo.', $campos, $valores);
        }
        $tercero = $mapa[$nit] ?? null;
        if ($tercero === null || !$tercero['existe']) {
            return $this->error('El cesionario no está registrado como tercero activo.', $campos, $valores);
        }

        $nombre = mb_substr(trim((string) ($tercero['valores']['NOMBRE_CONTRATADO'] ?? '')), 0, $this->maxNombreTercero);
        $campos['fecha_evento']      = $fecha;
        $campos['nit_cesionario']    = $nit;
        $campos['nombre_cesionario'] = $nombre;
        $valores['FECHA_EVENTO_NOVEDAD'] = (string) $this->letras->fechaEnLetras($fecha);
        $valores['NIT_CESIONARIO']       = $nit;
        $valores['NOMBRE_CESIONARIO']    = $nombre;

        return ['error' => null, 'campos' => $campos, 'valores' => $valores];
    }

    private function claseTerminacion(array $datos, array $contrato, int $idContractual, ?DateTime $minimo, array $campos, array $valores): array
    {
        return $this->cierre('TERMINACION', 'terminación', $datos, $minimo, $campos, $valores);
    }

    private function claseLiquidacion(array $datos, array $contrato, int $idContractual, ?DateTime $minimo, array $campos, array $valores): array
    {
        $resultado = $this->cierre('LIQUIDACION', 'liquidación', $datos, $minimo, $campos, $valores);
        if ($resultado['error'] !== null) {
            return $resultado;
        }

        $campos  = $resultado['campos'];
        $valores = $resultado['valores'];
        foreach (['valor_favor_entidad' => 'VALOR_FAVOR_ENTIDAD', 'valor_favor_contratista' => 'VALOR_FAVOR_CONTRATISTA'] as $campo => $tag) {
            $texto = trim((string) ($datos[$campo] ?? ''));
            if ($texto !== '' && preg_match('/^[\d.,\s$]+$/', $texto) !== 1) {
                return $this->error('Los valores a favor de las partes deben ser numéricos.', $campos, $valores);
            }
            $digitos = (string) preg_replace('/\D/', '', $texto);
            if (strlen($digitos) > $this->maxDigitosValor) {
                return $this->error('Un valor a favor de las partes es demasiado grande.', $campos, $valores);
            }
            $numero = $digitos === '' ? '0' : (string) (int) $digitos;
            $campos[$campo]      = $numero;
            $valores[$tag]       = number_format((float) $numero, 0, ',', '.');
            $valores[$tag . '_LETRAS'] = (string) $this->letras->valorEnLetras($numero);
        }

        return ['error' => null, 'campos' => $campos, 'valores' => $valores];
    }

    private function cierre(string $clase, string $nombre, array $datos, ?DateTime $minimo, array $campos, array $valores): array
    {
        $fecha = $this->fechaEvento($datos, $minimo);
        if ($fecha === null) {
            return $this->error($this->mensajeFecha($nombre, $minimo), $campos, $valores);
        }

        $tipos = $this->cierres->mapa($clase, true);
        $tipo  = trim((string) ($datos['tipo_cierre'] ?? ''));
        if (!isset($tipos[$tipo])) {
            return $this->error("Seleccione el tipo de {$nombre}.", $campos, $valores);
        }

        $campos['fecha_evento'] = $fecha;
        $campos['tipo_cierre']  = $tipo;
        $valores['FECHA_EVENTO_NOVEDAD'] = (string) $this->letras->fechaEnLetras($fecha);
        $valores['TIPO_CIERRE']          = $tipos[$tipo];

        return ['error' => null, 'campos' => $campos, 'valores' => $valores];
    }

    private function fechaEvento(array $datos, ?DateTime $minimo): ?string
    {
        $fecha = $this->fechas->fechaValida(trim((string) ($datos['fecha_evento'] ?? '')));
        if ($fecha === null || ($minimo !== null && $fecha < $minimo)) {
            return null;
        }

        return $fecha->format('Y-m-d');
    }

    private function mensajeFecha(string $nombre, ?DateTime $minimo): string
    {
        return "Indique una fecha válida para la {$nombre}" . ($minimo !== null ? ' (no anterior al inicio del contrato, ' . $minimo->format('d/m/Y') . ')' : '') . '.';
    }

    private function terceros(): TercerosManager
    {
        if ($this->terceros === null) {
            $this->terceros = new TercerosManager();
        }

        return $this->terceros;
    }

    private function error(string $mensaje, array $campos, array $valores): array
    {
        return ['error' => $mensaje, 'campos' => $campos, 'valores' => $valores];
    }
}
