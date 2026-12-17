<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Novedades\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PlantillaWordHelper;
use Src\Contratacion\Contratacion\Expediente\Helper\ExpedienteContractualHelper;
use Src\Contratacion\Contratacion\Expediente\Helper\LlavesDoblesHelper;
use Src\Contratacion\Contratacion\Expediente\Helper\MontoHelper;
use Src\Contratacion\Contratacion\Expediente\Repositorio\ExpedienteContractualRepositorio;
use Src\Contratacion\Contratacion\Expediente\Repositorio\FormularioContractualRepositorio;
use Src\Contratacion\Configuracion\TiposCierre\Repositorio\TiposCierreRepositorio;
use Src\Contratacion\Ejecucion\Datos\Helper\DatosEjecucionHelper;
use Src\Contratacion\Ejecucion\Datos\Repositorio\DatosEjecucionRepositorio;
use Src\Contratacion\Ejecucion\Novedades\Helper\ReglasClaseHelper;
use Src\Contratacion\Ejecucion\Novedades\Repositorio\NovedadesRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Helper\NumeroLetrasHelper;
use Src\Contratacion\Precontratacion\Expedientes\Helper\ValoresContratoHelper;
use Throwable;

class NovedadesManager
{
    /** @var string */
    private $modulo = 'Novedades de ejecución';
    /** @var string */
    private $fase = 'IV';
    /** @var int */
    private $opcion = 5306;
    /** @var int */
    private $minTexto = 10;
    /** @var int */
    private $maxJustificacion = 1000;
    /** @var int */
    private $maxNota = 500;
    /** @var int */
    private $maxMeses = 60;
    /** @var int */
    private $maxCambios = 500;
    /** @var int */
    private $maxParrafo = 4000;
    /** @var int */
    private $maxDetalle = 30;
    /** @var int */
    private $maxTextoDetalle = 200;
    /** @var int */
    private $maxFaltantesNota = 10;
    /** @var string */
    private $carpetaSoportes = 'soportes';
    /** @var string */
    private $carpetaPlantillas = 'plantillas';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var NovedadesRepositorio */
    private $repositorio;
    /** @var ExpedienteContractualRepositorio */
    private $contractual;
    /** @var FormularioContractualRepositorio */
    private $formulario;
    /** @var TiposCierreRepositorio */
    private $cierres;
    /** @var ReglasClaseHelper */
    private $reglas;
    /** @var DatosEjecucionHelper */
    private $fechasDetalle;
    /** @var LlavesDoblesHelper */
    private $llaves;
    /** @var MontoHelper */
    private $montos;
    /** @var ExpedienteContractualHelper */
    private $helper;
    /** @var ArchivosHelper */
    private $archivos;
    /** @var PlantillaWordHelper */
    private $word;
    /** @var NumeroLetrasHelper */
    private $letras;
    /** @var LogEventosManager */
    private $logger;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var ValoresContratoHelper|null */
    private $valores;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new NovedadesRepositorio($conexion);
        $this->contractual = new ExpedienteContractualRepositorio($conexion);
        $this->formulario  = new FormularioContractualRepositorio($conexion, 'ctt_contractual_novedades_formulario_contratacion', 'id_novedad');
        $this->fechasDetalle = new DatosEjecucionHelper();
        $this->llaves      = new LlavesDoblesHelper();
        $this->montos      = new MontoHelper();
        $this->cierres     = new TiposCierreRepositorio($conexion);
        $this->reglas      = new ReglasClaseHelper($this->repositorio, new DatosEjecucionRepositorio($conexion), $this->cierres);
        $this->helper      = new ExpedienteContractualHelper();
        $this->archivos    = new ArchivosHelper();
        $this->word        = new PlantillaWordHelper();
        $this->letras      = new NumeroLetrasHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function listar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $this->cargarCatalogo();
            $id       = (int) ($datos['id'] ?? 0);
            $contrato = $this->contractual->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'listar', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }

            $editable = $this->editable($contrato);
            $novedades = [];
            $camposPorTipo = [];
            foreach ($this->repositorio->listar($id) as $novedad) {
                $fila = $this->formatear($novedad, $editable);
                $idTipo = (int) $novedad['id_tipo'];
                if (!isset($camposPorTipo[$idTipo])) {
                    $idDocumento = $this->repositorio->documentoDelTipo($idTipo);
                    $paquete     = $idDocumento > 0 ? $this->contractual->plantillaDelPaquete($id, $idDocumento) : null;
                    $camposPorTipo[$idTipo] = $paquete === null ? [] : array_column($this->formulario->camposDelPaquete((int) $paquete['id']), 'tag');
                }
                $guardados = count($camposPorTipo[$idTipo]) > 0 ? $this->formulario->valores((int) $novedad['id']) : [];
                $fila['formulario_total']  = count($camposPorTipo[$idTipo]);
                $fila['formulario_llenos'] = count(array_filter($camposPorTipo[$idTipo], function (string $tag) use ($guardados): bool {
                    return ($guardados[$tag] ?? '') !== '';
                }));
                $novedades[] = $fila;
            }

            $tipos = array_map(function (array $tipo): array {
                return ['id' => (int) $tipo['id'], 'codigo' => (string) $tipo['codigo'], 'nombre' => (string) $tipo['nombre'], 'pide_prorroga' => (int) $tipo['pide_prorroga'] === 1, 'pide_adicion' => (int) $tipo['pide_adicion'] === 1, 'clase' => (string) $tipo['clase']];
            }, $this->repositorio->tipos());

            $suspensiones = [];
            foreach ($this->repositorio->suspensiones($id) as $suspension) {
                if (!$this->repositorio->tieneReinicio((int) $suspension['id'])) {
                    $suspensiones[] = ['id' => (int) $suspension['id'], 'codigo' => (string) $suspension['codigo'], 'inicio' => (string) $suspension['fecha_inicio'], 'fin' => (string) $suspension['fecha_fin']];
                }
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Novedades consultadas correctamente.');
            $respuesta->setDatos(['editable' => $editable, 'tipos' => $tipos, 'suspensiones' => $suspensiones, 'cierres' => ['TERMINACION' => $this->cierres->mapa('TERMINACION', true), 'LIQUIDACION' => $this->cierres->mapa('LIQUIDACION', true)], 'novedades' => $novedades]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'listar', $e);
        }

        return $respuesta;
    }

    public function crear(array $datos): Respuesta
    {
        $respuesta  = new Respuesta();
        $guardado   = '';
        $temporales = [];
        $bloqueado  = 0;

        try {
            $this->cargarCatalogo();
            $id       = (int) ($datos['id'] ?? 0);
            $contrato = $this->contractual->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'crear', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }
            if (!$this->editable($contrato)) {
                $this->rechazar($respuesta, 'crear', 'El contrato no admite cambios en su etapa actual.', "id {$id}, etapa {$contrato['etapa']}");
                return $respuesta;
            }

            if (!$this->repositorio->bloquearRadicacion($id)) {
                $this->rechazar($respuesta, 'crear', 'Hay otra radicación en curso para este contrato. Intente de nuevo en unos segundos.', "id {$id}");
                return $respuesta;
            }
            $bloqueado = $id;

            $tipo = $this->repositorio->tipo((int) ($datos['id_tipo'] ?? 0));
            if ($tipo === null) {
                $this->rechazar($respuesta, 'crear', 'El tipo de novedad no es válido.', "contrato {$id}");
                return $respuesta;
            }

            $meses = null;
            if ((int) $tipo['pide_prorroga'] === 1) {
                $meses = (int) ($datos['prorroga_meses'] ?? 0);
                if ($meses < 1 || $meses > $this->maxMeses) {
                    $this->rechazar($respuesta, 'crear', "Indique la prórroga en meses (de 1 a {$this->maxMeses}).", "contrato {$id}");
                    return $respuesta;
                }
            }

            $valor = null;
            if ((int) $tipo['pide_adicion'] === 1) {
                $digitos = $this->montos->entero((string) ($datos['valor_adicional'] ?? ''));
                if ($digitos === null || (int) $digitos < 1) {
                    $this->rechazar($respuesta, 'crear', 'Indique el valor adicional en pesos, mayor a cero. ' . $this->montos->mensaje(), "contrato {$id}");
                    return $respuesta;
                }
                $valor = $digitos;
            }

            $justificacion = trim((string) ($datos['justificacion'] ?? ''));
            if (mb_strlen($justificacion) < $this->minTexto || mb_strlen($justificacion) > $this->maxJustificacion) {
                $this->rechazar($respuesta, 'crear', "La justificación debe tener entre {$this->minTexto} y {$this->maxJustificacion} caracteres.", "contrato {$id}");
                return $respuesta;
            }
            if ($this->llaves->contiene($justificacion)) {
                $this->rechazar($respuesta, 'crear', $this->llaves->mensaje(), "contrato {$id}");
                return $respuesta;
            }

            $regla = $this->reglas->evaluar((string) $tipo['clase'], $datos, $contrato, $id);
            if ($regla['error'] !== null) {
                $this->rechazar($respuesta, 'crear', (string) $regla['error'], "contrato {$id}, clase {$tipo['clase']}");
                return $respuesta;
            }

            $paquete = $this->contractual->plantillaDelPaquete($id, (int) $tipo['id_documento']);
            if ($paquete === null || !$this->archivos->existe($this->carpetaPlantillas, (string) $paquete['plantilla_archivo'])) {
                $this->rechazar($respuesta, 'crear', 'La modalidad del contrato no tiene la plantilla de «' . $tipo['nombre'] . '» en su paquete documental: cárguela en Modalidades.', "contrato {$id}, tipo {$tipo['id']}");
                return $respuesta;
            }

            $resuelto = $this->valores()->deContrato((int) $contrato['id_expediente'], (int) $contrato['id_contrato']);
            if ($resuelto === null) {
                $this->rechazar($respuesta, 'crear', 'No se encontró la emisión vigente del expediente del contrato.', "contrato {$id}");
                return $respuesta;
            }

            $numero = $this->repositorio->siguienteNumero($id);
            $codigo = ((string) $tipo['clase'] === 'INFORME' ? 'INF-' : 'NOV-') . $this->helper->nombreSeguro((string) $contrato['numero_contrato']) . '-' . str_pad((string) $numero, 2, '0', STR_PAD_LEFT);

            $valores = array_merge($resuelto['valores'], $regla['valores'], [
                'NUMERO_NOVEDAD'         => (string) $numero,
                'CODIGO_NOVEDAD'         => $codigo,
                'TIPO_NOVEDAD'           => (string) $tipo['nombre'],
                'PRORROGA_MESES'         => $meses === null ? '' : (string) $meses,
                'PRORROGA_MESES_LETRAS'  => $meses === null ? '' : (string) $this->letras->numeroEnLetras((string) $meses),
                'VALOR_ADICIONAL'        => $valor === null ? '' : number_format((float) $valor, 0, ',', '.'),
                'VALOR_ADICIONAL_LETRAS' => $valor === null ? '' : (string) $this->letras->valorEnLetras($valor),
                'JUSTIFICACION_NOVEDAD'  => $justificacion,
                'ACTIVIDADES_INFORME'    => (string) $tipo['clase'] === 'INFORME' ? $justificacion : '',
                'NUMERO_INFORME'         => (string) $tipo['clase'] === 'INFORME' ? (string) $numero : '',
                'CODIGO_INFORME'         => (string) $tipo['clase'] === 'INFORME' ? $codigo : '',
                'FECHA_NOVEDAD'          => $this->letras->fechaHoy(),
            ]);

            $pares = [];
            foreach ($this->contractual->paresDelPaquete((int) $paquete['id']) as $fila) {
                $texto = trim((string) ($fila['texto_ejemplo'] ?? ''));
                if ($texto !== '') {
                    $pares[$texto] = (string) $fila['tag'];
                }
            }

            $base   = $this->archivos->ruta($this->carpetaPlantillas, (string) $paquete['plantilla_archivo']);
            $origen = $base;
            if (count($pares) > 0) {
                $conPares     = $this->archivos->temporal('docx');
                $temporales[] = $conPares;
                $this->word->aplicar($base, $conPares, $pares);
                $origen = $conPares;
            }

            $salida       = $this->archivos->temporal('docx');
            $temporales[] = $salida;
            $resultado    = $this->word->rellenar($origen, $salida, $valores);
            $guardado     = $this->archivos->guardarGenerado($salida, $this->carpetaSoportes, 'docx');

            $faltantes = $resultado['faltantes'];
            $nota      = 'Minuta generada desde la plantilla.';
            if (count($faltantes) > 0) {
                $nota .= ' Sin valor: ' . implode(', ', array_slice($faltantes, 0, $this->maxFaltantesNota)) . (count($faltantes) > $this->maxFaltantesNota ? ', …' : '') . '.';
            }

            $actor         = $this->actor();
            $nombreArchivo = $this->helper->nombreSeguro($codigo) . '.docx';
            $idNovedad     = $this->repositorio->crear([
                'id_contractual' => $id,
                'id_tipo'        => (int) $tipo['id'],
                'numero'         => $numero,
                'codigo'         => $codigo,
                'prorroga_meses' => $meses,
                'valor_adicional' => $valor,
                'campos'         => $regla['campos'],
                'justificacion'  => $justificacion,
                'archivo'        => $guardado,
                'nombre_archivo' => $nombreArchivo,
                'nota'           => $nota,
                'id_user'        => $this->idUsuario(),
                'actor'          => $actor,
            ], [
                'accion'  => 'NOVEDAD',
                'resumen' => "Novedad {$codigo} ({$tipo['nombre']}) radicada; minuta versión 1 generada.",
                'cambios' => array_merge(['codigo' => $codigo, 'tipo' => (string) $tipo['codigo'], 'prorroga_meses' => $meses, 'valor_adicional' => $valor], array_filter($regla['campos'], function ($campo) {
                    return $campo !== null;
                })),
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ]);
            if ($idNovedad === 0) {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
                $guardado = '';
                $this->rechazar($respuesta, 'crear', 'El contrato ya no admite cambios. Actualice la pantalla e intente de nuevo.', "contrato {$id}");
                return $respuesta;
            }
            $guardado = '';

            $this->logger->info($this->modulo, 'crear', "Contrato {$contrato['numero_contrato']} (id {$id}): novedad {$codigo} ({$tipo['nombre']}) radicada. " . (count($faltantes) > 0 ? count($faltantes) . ' variable(s) sin valor.' : 'Minuta completa.'));
            $respuesta->setSuccess(true);
            $respuesta->setMensaje(count($faltantes) > 0
                ? "Se radicó la novedad {$codigo}; " . count($faltantes) . ' variable(s) de la minuta quedaron sin valor y se ven en el documento.'
                : "Se radicó la novedad {$codigo} y se generó su minuta.");
            $respuesta->setDatos(['id' => $idNovedad, 'codigo' => $codigo, 'faltantes' => count($faltantes)]);
        } catch (Throwable $e) {
            if ($guardado !== '') {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
            }
            $this->fallo($respuesta, 'crear', $e);
        } finally {
            if ($bloqueado > 0) {
                $this->repositorio->liberarRadicacion($bloqueado);
            }
            foreach ($temporales as $temporal) {
                if (is_file($temporal)) {
                    unlink($temporal);
                }
            }
        }

        return $respuesta;
    }

    public function versiones(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id        = (int) ($datos['id'] ?? 0);
            $idNovedad = (int) ($datos['id_novedad'] ?? 0);
            $novedad   = $this->contractual->contrato($id, $this->fase) === null ? null : $this->repositorio->obtener($id, $idNovedad);
            if ($novedad === null) {
                $this->rechazar($respuesta, 'versiones', 'La novedad no está disponible.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $lista = [];
            foreach ($this->repositorio->versiones($idNovedad) as $version) {
                $lista[] = [
                    'version' => (int) $version['version'],
                    'origen'  => (string) $version['origen'],
                    'archivo' => (string) $version['nombre_archivo'],
                    'nota'    => (string) $version['nota'],
                    'usuario' => (string) $version['usuario'],
                    'fecha'   => (string) $version['fec_reg'],
                    'vigente' => (int) $version['version'] === (int) $novedad['version_actual'],
                ];
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Versiones consultadas correctamente.');
            $respuesta->setDatos(['novedad' => (string) $novedad['codigo'], 'versiones' => $lista]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'versiones', $e);
        }

        return $respuesta;
    }

    public function descargar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id        = (int) ($datos['id'] ?? 0);
            $idNovedad = (int) ($datos['id_novedad'] ?? 0);
            $version   = (int) ($datos['version'] ?? 0);
            $novedad   = $this->contractual->contrato($id, $this->fase) === null ? null : $this->repositorio->obtener($id, $idNovedad);
            $fila      = $novedad === null ? null : $this->repositorio->version($idNovedad, $version > 0 ? $version : (int) $novedad['version_actual']);
            if ($fila === null || !$this->archivos->existe($this->carpetaSoportes, (string) $fila['archivo'])) {
                $this->rechazar($respuesta, 'descargar', 'El archivo de la novedad no está disponible.', "contrato {$id}, novedad {$idNovedad}, versión {$version}");
                return $respuesta;
            }

            $nombre = $this->helper->nombreSeguro((string) $novedad['codigo']) . '_v' . (int) $fila['version'] . '.' . $this->archivos->extension((string) $fila['archivo']);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Minuta descargada correctamente.');
            $respuesta->setDatos($this->archivos->descarga($this->carpetaSoportes, (string) $fila['archivo'], $nombre));
            $this->logger->info($this->modulo, 'descargar', "Descargó la minuta de la novedad {$novedad['codigo']} (versión {$fila['version']}) del contrato id {$id}.");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descargar', $e);
        }

        return $respuesta;
    }

    public function contenido(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $this->cargarCatalogo();
            $id        = (int) ($datos['id'] ?? 0);
            $idNovedad = (int) ($datos['id_novedad'] ?? 0);
            $version   = (int) ($datos['version'] ?? 0);

            $contrato = $this->contractual->contrato($id, $this->fase);
            $novedad  = $contrato === null ? null : $this->repositorio->obtener($id, $idNovedad);
            if ($novedad === null) {
                $this->rechazar($respuesta, 'contenido', 'La novedad no está disponible.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $vigente = (int) $novedad['version_actual'];
            $buscada = $version > 0 ? $version : $vigente;
            $fila    = $this->repositorio->version($idNovedad, $buscada);
            $ruta    = $fila === null ? '' : $this->archivos->ruta($this->carpetaSoportes, (string) $fila['archivo']);
            if ($fila === null || !$this->archivos->existe($this->carpetaSoportes, (string) $fila['archivo']) || !$this->archivos->esDocx($ruta)) {
                $this->rechazar($respuesta, 'contenido', 'La minuta no se puede abrir en línea. Descárguela para verla.', "contrato {$id}, novedad {$idNovedad}, versión {$buscada}");
                return $respuesta;
            }

            $esVigente = $buscada === $vigente;
            $editable  = $esVigente && $this->editable($contrato) && !$this->helper->esFinal((string) $novedad['estado']);
            $descarga  = $this->archivos->descarga($this->carpetaSoportes, (string) $fila['archivo'], (string) $fila['nombre_archivo']);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documento cargado correctamente.');
            $respuesta->setDatos([
                'contenido'  => $descarga['contenido'],
                'nombre'     => (string) $novedad['codigo'],
                'contrato'   => (string) $contrato['numero_contrato'],
                'version'    => $buscada,
                'vigente'    => $vigente,
                'es_vigente' => $esVigente,
                'origen'     => (string) $fila['origen'],
                'nota'       => (string) $fila['nota'],
                'editable'   => $editable,
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'contenido', $e);
        }

        return $respuesta;
    }

    public function editar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $nuevo     = '';
        $temporal  = '';

        try {
            $this->cargarCatalogo();
            $id        = (int) ($datos['id'] ?? 0);
            $idNovedad = (int) ($datos['id_novedad'] ?? 0);

            $contrato = $this->contractual->contrato($id, $this->fase);
            if ($contrato === null || !$this->editable($contrato)) {
                $this->rechazar($respuesta, 'editar', 'El contrato no admite cambios en su etapa actual.', "id {$id}");
                return $respuesta;
            }

            $novedad = $this->repositorio->obtener($id, $idNovedad);
            if ($novedad === null) {
                $this->rechazar($respuesta, 'editar', 'La novedad no está disponible.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }
            if ($this->helper->esFinal((string) $novedad['estado'])) {
                $this->rechazar($respuesta, 'editar', 'La novedad está en un estado final (' . $this->helper->textoEstado((string) $novedad['estado']) . '): reábrala antes de cambiarla.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }
            if ((int) ($datos['version_base'] ?? 0) !== (int) $novedad['version_actual']) {
                $this->rechazar($respuesta, 'editar', 'La minuta cambió mientras la editaba. Ciérrela y vuelva a abrirla.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $nota = trim((string) ($datos['nota'] ?? ''));
            if (mb_strlen($nota) < $this->minTexto || mb_strlen($nota) > $this->maxNota) {
                $this->rechazar($respuesta, 'editar', "La nota de la edición debe tener entre {$this->minTexto} y {$this->maxNota} caracteres.", "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $cambios = $this->normalizarCambios($datos['cambios'] ?? []);
            if (is_string($cambios) || count($cambios) === 0) {
                $this->rechazar($respuesta, 'editar', is_string($cambios) ? $cambios : 'No hay cambios para guardar.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $vigente = $this->repositorio->version($idNovedad, (int) $novedad['version_actual']);
            $origen  = $vigente === null ? '' : $this->archivos->ruta($this->carpetaSoportes, (string) $vigente['archivo']);
            if ($vigente === null || !$this->archivos->existe($this->carpetaSoportes, (string) $vigente['archivo']) || !$this->archivos->esDocx($origen)) {
                $this->rechazar($respuesta, 'editar', 'La minuta vigente no se puede editar en línea.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $temporal  = $this->archivos->temporal('docx');
            $resultado = $this->word->corregirTextos($origen, $temporal, $cambios);
            if ($resultado['aplicados'] === 0) {
                $this->rechazar($respuesta, 'editar', 'No fue posible aplicar los cambios en el documento.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $nuevo  = $this->archivos->guardarGenerado($temporal, $this->carpetaSoportes, 'docx');
            $actor  = $this->actor();
            $evento = [
                'accion'  => 'NOVEDAD_VERSION',
                'resumen' => "Novedad {$novedad['codigo']}: minuta versión {version} editada en línea.",
                'cambios' => ['codigo' => (string) $novedad['codigo'], 'nota' => $nota, 'cambios_aplicados' => $resultado['aplicados'], 'detalle' => $this->detalleCambios($cambios)],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            $version = $this->repositorio->registrarVersion($id, $idNovedad, $nuevo, $this->helper->nombreSeguro((string) $novedad['codigo']) . '.docx', $nota, 'GENERADO', $this->idUsuario(), $actor, $evento, (int) ($datos['version_base'] ?? 0));
            if ($version === -1) {
                $this->archivos->borrar($this->carpetaSoportes, $nuevo);
                $nuevo = '';
                $this->rechazar($respuesta, 'editar', 'El documento cambió mientras lo editaba. Ciérrelo y vuelva a abrirlo.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }
            if ($version === 0) {
                $this->archivos->borrar($this->carpetaSoportes, $nuevo);
                $nuevo = '';
                $this->rechazar($respuesta, 'editar', 'La novedad no admite versiones.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }
            $nuevo = '';

            $this->logger->info($this->modulo, 'editar', "Novedad {$novedad['codigo']} (contrato id {$id}): versión {$version} editada en línea con {$resultado['aplicados']} cambio(s). Nota: {$nota}");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje($resultado['omitidos'] > 0
                ? "Se guardó la versión {$version} con {$resultado['aplicados']} cambio(s); {$resultado['omitidos']} no se pudieron ubicar en el documento."
                : "Se guardó la versión {$version} con {$resultado['aplicados']} cambio(s).");
            $respuesta->setDatos(['version' => $version, 'aplicados' => $resultado['aplicados'], 'omitidos' => $resultado['omitidos']]);
        } catch (Throwable $e) {
            if ($nuevo !== '') {
                $this->archivos->borrar($this->carpetaSoportes, $nuevo);
            }
            $this->fallo($respuesta, 'editar', $e);
        } finally {
            if ($temporal !== '' && is_file($temporal)) {
                unlink($temporal);
            }
        }

        return $respuesta;
    }

    public function cambiarEstado(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $this->cargarCatalogo();
            $id          = (int) ($datos['id'] ?? 0);
            $idNovedad   = (int) ($datos['id_novedad'] ?? 0);
            $hasta       = (string) ($datos['estado'] ?? '');
            $observacion = trim((string) ($datos['observacion'] ?? ''));

            $contrato = $this->contractual->contrato($id, $this->fase);
            if ($contrato === null || !$this->editable($contrato)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El contrato no admite cambios en su etapa actual.', "id {$id}");
                return $respuesta;
            }

            $novedad = $this->repositorio->obtener($id, $idNovedad);
            if ($novedad === null || !$this->helper->estadoValido($hasta)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'La novedad o el estado indicado no son válidos.', "contrato {$id}, novedad {$idNovedad}, estado {$hasta}");
                return $respuesta;
            }

            $desde = (string) $novedad['estado'];
            if (!$this->helper->transicionValida($desde, $hasta)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'La novedad no puede pasar de ' . $this->helper->textoEstado($desde) . ' a ' . $this->helper->textoEstado($hasta) . '.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }
            if ($this->helper->exigeObservacion($desde, $hasta) && $observacion === '') {
                $this->rechazar($respuesta, 'cambiarEstado', 'Indique la observación del cambio de estado.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }
            if (mb_strlen($observacion) > $this->maxNota) {
                $this->rechazar($respuesta, 'cambiarEstado', "La observación no puede superar {$this->maxNota} caracteres.", "contrato {$id}");
                return $respuesta;
            }
            if ($this->helper->exigeArchivo($hasta) && (string) $novedad['archivo'] === '') {
                $this->rechazar($respuesta, 'cambiarEstado', 'La novedad no tiene minuta para enviarla a revisión o aprobarla.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $actor  = $this->actor();
            $evento = [
                'accion'  => 'NOVEDAD_ESTADO',
                'resumen' => "Novedad {$novedad['codigo']}: " . $this->helper->textoEstado($desde) . ' → ' . $this->helper->textoEstado($hasta) . '.',
                'cambios' => ['codigo' => (string) $novedad['codigo'], 'de' => $desde, 'a' => $hasta, 'observacion' => $observacion],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            if (!$this->repositorio->cambiarEstado($id, $idNovedad, $desde, $hasta, $observacion !== '' ? $observacion : null, $this->idUsuario(), $evento)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'La novedad cambió mientras la editaba. Actualice la pantalla e intente de nuevo.', "contrato {$id}, novedad {$idNovedad}");
                return $respuesta;
            }

            $this->logger->info($this->modulo, 'cambiarEstado', "Contrato {$contrato['numero_contrato']} (id {$id}): {$evento['resumen']}");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Estado actualizado correctamente.');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'cambiarEstado', $e);
        }

        return $respuesta;
    }

    private function detalleClase(array $novedad): array
    {
        $fecha = function ($valor): string {
            return $valor === null ? '' : $this->fechasDetalle->fechaCorta((string) $valor);
        };
        $pesos = function ($valor): string {
            return $this->fechasDetalle->pesos((string) $valor);
        };

        switch ((string) $novedad['clase']) {
            case 'INFORME':
                return ['Periodo: ' . $fecha($novedad['fecha_inicio']) . ' al ' . $fecha($novedad['fecha_fin']), 'Avance: ' . (int) $novedad['avance'] . '%'];
            case 'SUSPENSION':
                return ['Del ' . $fecha($novedad['fecha_inicio']) . ' al ' . $fecha($novedad['fecha_fin'])];
            case 'REINICIO':
                return ['Reinicia ' . (string) $novedad['codigo_ref'], 'Fecha: ' . $fecha($novedad['fecha_evento'])];
            case 'CESION':
                return ['Cesionario: ' . (string) $novedad['nombre_cesionario'] . ' (' . (string) $novedad['nit_cesionario'] . ')', 'Fecha: ' . $fecha($novedad['fecha_evento'])];
            case 'TERMINACION':
                return [$this->cierres->mapa('TERMINACION', false)[(string) $novedad['tipo_cierre']] ?? (string) $novedad['tipo_cierre'], 'Fecha: ' . $fecha($novedad['fecha_evento'])];
            case 'LIQUIDACION':
                return [
                    ($this->cierres->mapa('LIQUIDACION', false)[(string) $novedad['tipo_cierre']] ?? (string) $novedad['tipo_cierre']) . ' · ' . $fecha($novedad['fecha_evento']),
                    'A favor de la entidad: ' . $pesos($novedad['valor_favor_entidad']),
                    'A favor del contratista: ' . $pesos($novedad['valor_favor_contratista']),
                ];
            default:
                return [];
        }
    }

    private function formatear(array $novedad, bool $editable): array
    {
        $estado = (string) $novedad['estado'];
        $valor  = $novedad['valor_adicional'];

        return [
            'id'             => (int) $novedad['id'],
            'numero'         => (int) $novedad['numero'],
            'codigo'         => (string) $novedad['codigo'],
            'tipo'           => (string) $novedad['tipo'],
            'prorroga_meses' => $novedad['prorroga_meses'] === null ? null : (int) $novedad['prorroga_meses'],
            'valor_adicional' => $valor === null ? '' : number_format((float) $valor, 0, ',', '.'),
            'clase'          => (string) $novedad['clase'],
            'avance'         => $novedad['avance'] === null ? null : (int) $novedad['avance'],
            'detalle_clase'  => $this->detalleClase($novedad),
            'justificacion'  => (string) $novedad['justificacion'],
            'estado'         => $estado,
            'estado_texto'   => $this->helper->textoEstado($estado),
            'estado_clase'   => $this->helper->claseEstado($estado),
            'es_final'       => $this->helper->esFinal($estado),
            'observacion'    => (string) ($novedad['observacion'] ?? ''),
            'version'        => (int) $novedad['version_actual'],
            'actualizado'    => (string) ($novedad['fec_act'] ?? $novedad['fec_reg']),
            'usuario'        => (string) ($novedad['usuario_act'] ?? $novedad['usuario_reg'] ?? ''),
            'puede_editar'   => $editable && !$this->helper->esFinal($estado),
            'transiciones'   => $editable ? $this->helper->siguientes($estado) : [],
        ];
    }

    /**
     * @param mixed $cambios
     * @return array|string
     */
    private function normalizarCambios($cambios)
    {
        if (!is_array($cambios) || count($cambios) > $this->maxCambios) {
            return 'La lista de cambios no es válida.';
        }

        $lista = [];
        foreach ($cambios as $cambio) {
            if (!is_array($cambio) || !isset($cambio['original'], $cambio['nuevo'], $cambio['ordinal'])) {
                return 'La lista de cambios no es válida.';
            }

            $original = (string) $cambio['original'];
            $nuevo    = (string) preg_replace('/[\r\n\t]+/u', ' ', (string) $cambio['nuevo']);
            $ordinal  = (int) $cambio['ordinal'];
            if ($ordinal < 0 || mb_strlen($original) > $this->maxParrafo || mb_strlen($nuevo) > $this->maxParrafo) {
                return "Un párrafo supera el tamaño permitido ({$this->maxParrafo} caracteres).";
            }
            if ($this->llaves->introduce($original, $nuevo)) {
                return $this->llaves->mensaje();
            }

            $lista[] = ['original' => $original, 'ordinal' => $ordinal, 'nuevo' => $nuevo];
        }

        return $lista;
    }

    private function detalleCambios(array $cambios): array
    {
        $detalle = [];
        foreach (array_slice($cambios, 0, $this->maxDetalle) as $cambio) {
            $detalle[] = [
                'antes'   => mb_substr((string) $cambio['original'], 0, $this->maxTextoDetalle),
                'despues' => mb_substr((string) $cambio['nuevo'], 0, $this->maxTextoDetalle),
            ];
        }

        return $detalle;
    }

    private function valores(): ValoresContratoHelper
    {
        if ($this->valores === null) {
            $this->valores = new ValoresContratoHelper();
        }

        return $this->valores;
    }

    private function cargarCatalogo(): void
    {
        $this->helper->cargar($this->contractual->estados(), $this->contractual->transiciones());
    }

    private function editable(array $contrato): bool
    {
        return (string) $contrato['etapa'] === 'ACTIVA' && $this->tienePermiso(3);
    }

    private function tienePermiso(int $tipo): bool
    {
        if ($this->acceso === null) {
            $this->acceso = new ControlAcceso();
        }

        return $this->acceso->puede($this->opcion, $tipo);
    }

    private function actor(): array
    {
        return ['usuario' => (string) (Sesion::User() ?: 'Sistema'), 'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')];
    }

    private function idUsuario(): int
    {
        return (int) Sesion::IdUser();
    }

    private function rechazar(Respuesta $respuesta, string $accion, string $mensaje, string $detalle = ''): void
    {
        $respuesta->setSuccess(false);
        $respuesta->setMensaje($mensaje);
        $this->logger->advertencia($this->modulo, $accion, $detalle !== '' ? "{$mensaje} ({$detalle})" : $mensaje);
    }

    private function fallo(Respuesta $respuesta, string $accion, Throwable $e): void
    {
        $respuesta->setSuccess(false);
        $respuesta->setMensaje($this->mensajeError);
        $respuesta->setDatos([]);
        $this->logger->error($this->modulo, $accion, $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    }
}
