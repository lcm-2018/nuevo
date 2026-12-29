<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PlantillaWordHelper;
use Src\Contratacion\Contratacion\Expediente\Helper\ExpedienteContractualHelper;
use Src\Contratacion\Contratacion\Expediente\Helper\LlavesDoblesHelper;
use Src\Contratacion\Contratacion\Expediente\Repositorio\ExpedienteContractualRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Helper\ValoresContratoHelper;
use Throwable;

class ExpedienteContractualManager
{
    /** @var string */
    private $modulo = 'Expediente contractual';
    /** @var string */
    private $fase = 'III';
    /** @var int */
    private $opcion = 5305;
    /** @var string */
    private $siguiente = '';
    /** @var bool */
    private $puedeDevolver = false;
    /** @var array<string, string> */
    private $textos = [];
    /** @var array<string, array<string, mixed>> */
    private $configuracion = [
        'III' => [
            'opcion' => 5305, 'modulo' => 'Expediente contractual', 'siguiente' => 'IV', 'devolver' => true,
            'etapas' => ['ACTIVA' => 'En contratación', 'FORMALIZADO' => 'Formalizado'],
            'textos' => [
                'nombre' => 'Fase III', 'cierre' => 'Formalizar contrato', 'confirmar' => '¿Formalizar el contrato?', 'detalleConfirmar' => 'Ya no se podrán cambiar sus documentos ni su estado, y pasará a Ejecución.',
                'aviso' => 'para formalizar el contrato', 'avisoCorto' => 'para formalizar', 'cierreHecho' => 'El contrato fue formalizado.', 'evento' => 'Contrato formalizado',
                'envio' => 'Pasó a Ejecución al formalizar el contrato.',
            ],
        ],
        'IV' => [
            'opcion' => 5306, 'modulo' => 'Expediente de ejecución', 'siguiente' => 'V', 'devolver' => false,
            'etapas' => ['ACTIVA' => 'En ejecución', 'FORMALIZADO' => 'Ejecución cerrada'],
            'textos' => [
                'nombre' => 'Fase IV', 'cierre' => 'Cerrar ejecución', 'confirmar' => '¿Cerrar la ejecución del contrato?', 'detalleConfirmar' => 'Ya no se podrán cambiar sus documentos ni su estado, y pasará a Postcontratación.',
                'aviso' => 'para cerrar la ejecución', 'avisoCorto' => 'para cerrar la ejecución', 'cierreHecho' => 'La ejecución del contrato fue cerrada y pasó a Postcontratación.', 'evento' => 'Ejecución cerrada',
                'envio' => 'Pasó a Postcontratación al cerrar la ejecución.',
            ],
        ],
        'V' => [
            'opcion' => 5307, 'modulo' => 'Expediente de postcontratación', 'siguiente' => '', 'devolver' => false,
            'etapas' => ['ACTIVA' => 'En postcontratación', 'FORMALIZADO' => 'Cerrado'],
            'textos' => [
                'nombre' => 'Fase V', 'cierre' => 'Cerrar contrato', 'confirmar' => '¿Cerrar el contrato?', 'detalleConfirmar' => 'Ya no se podrán cambiar sus documentos ni su estado.',
                'aviso' => 'para cerrar el contrato', 'avisoCorto' => 'para cerrar el contrato', 'cierreHecho' => 'El contrato fue cerrado.', 'evento' => 'Contrato cerrado',
                'envio' => '',
            ],
        ],
    ];
    /** @var int */
    private $maxObservacion = 500;
    /** @var int */
    private $minMotivo = 10;
    /** @var string */
    private $notaInicial = 'Versión inicial';
    /** @var int */
    private $maxEventos = 50;
    /** @var string */
    private $carpetaSoportes = 'soportes';
    /** @var string */
    private $carpetaPlantillas = 'plantillas';
    /** @var int */
    private $maxFaltantesNota = 10;
    /** @var bool */
    private $automatico = false;
    /** @var bool */
    private $regenerando = false;
    /** @var int */
    private $maxCambios = 500;
    /** @var int */
    private $maxParrafo = 4000;
    /** @var int */
    private $maxDetalle = 30;
    /** @var int */
    private $maxTextoDetalle = 200;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedienteContractualRepositorio */
    private $repositorio;
    /** @var ExpedienteContractualHelper */
    private $helper;
    /** @var ArchivosHelper */
    private $archivos;
    /** @var LogEventosManager */
    private $logger;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var PlantillaWordHelper */
    private $word;
    /** @var LlavesDoblesHelper */
    private $llaves;
    /** @var ValoresContratoHelper|null */
    private $valores;

    public function __construct(string $fase = 'III')
    {
        $this->fase          = isset($this->configuracion[$fase]) ? $fase : 'III';
        $etapa               = $this->configuracion[$this->fase];
        $this->opcion        = (int) $etapa['opcion'];
        $this->modulo        = (string) $etapa['modulo'];
        $this->siguiente     = (string) $etapa['siguiente'];
        $this->puedeDevolver = (bool) $etapa['devolver'];
        $this->textos        = $etapa['textos'];

        $conexion          = Conexion::getConexion();
        $this->repositorio = new ExpedienteContractualRepositorio($conexion);
        $this->helper      = new ExpedienteContractualHelper();
        $this->helper->definirEtapas($etapa['etapas']);
        $this->archivos    = new ArchivosHelper();
        $this->word        = new PlantillaWordHelper();
        $this->llaves      = new LlavesDoblesHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function obtener(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $this->cargarCatalogo();
            $id       = (int) ($datos['id'] ?? 0);
            $contrato = $this->repositorio->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'obtener', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }

            if ($this->tienePermiso(3)) {
                $this->repositorio->sincronizar($id, $this->fase, $this->idUsuario());
                if ((string) $contrato['etapa'] === 'ACTIVA') {
                    $this->generarPendientes($id);
                }
            }

            $editable   = $this->editable($contrato);
            $documentos = [];
            $faltan     = 0;
            $aprobados  = 0;
            $crudos     = $this->repositorio->documentos($id, $this->fase);
            foreach ($crudos as $documento) {
                $documentos[] = $this->helper->documento($documento, $editable);
                if ((string) $documento['estado'] === 'APROBADO') {
                    $aprobados++;
                }
                if (!$this->helper->esFinal((string) $documento['estado'])) {
                    $faltan++;
                }
            }

            $pendientes = $this->fase === 'IV' ? $this->repositorio->novedadesPendientes($id) : 0;
            $avisoCierre = '';
            if ($this->fase === 'IV') {
                $cuotas = $this->repositorio->cuotasSinPagar($id);
                if ($cuotas['sin_pagar'] > 0) {
                    $avisoCierre = 'Hay ' . $cuotas['sin_pagar'] . ' de ' . $cuotas['total'] . ' cuota(s) sin pagar.';
                }
            }
            $balance    = null;
            if ($this->fase === 'V') {
                $datosBalance = $this->repositorio->balance((int) $contrato['id_contrato']);
                $balance      = $datosBalance === null ? null : $this->helper->balance($datosBalance);
            }

            $eventos = array_map(function (array $evento): array {
                return $this->helper->evento($evento);
            }, $this->repositorio->eventos($id, $this->maxEventos));

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Expediente contractual consultado correctamente.');
            $respuesta->setDatos([
                'contrato'   => $this->helper->encabezado($contrato),
                'documentos' => $documentos,
                'eventos'    => $eventos,
                'editable'   => $editable,
                'textos'     => $this->textos,
                'novedades'  => $this->fase === 'IV',
                'balance'    => $balance,
                'acciones'   => ['devolver' => $editable && $this->puedeDevolver, 'cambiar_contratista' => $editable && $this->puedeDevolver && $aprobados === 0 && $this->fase === 'III', 'formalizar' => $editable && count($crudos) > 0 && $faltan === 0 && $pendientes === 0, 'faltan' => $faltan, 'novedades_pendientes' => $pendientes, 'aviso_cierre' => $avisoCierre],
                'devolucion' => (string) $contrato['etapa'] === 'DEVUELTO' ? $this->devolucion($id) : null,
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'obtener', $e);
        }

        return $respuesta;
    }

    public function descargarSoporte(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id          = (int) ($datos['id'] ?? 0);
            $idDocumento = (int) ($datos['id_documento'] ?? 0);
            $contrato    = $this->repositorio->contrato($id, $this->fase);
            $documento   = $contrato === null ? null : $this->repositorio->documento($id, $idDocumento, $this->fase);
            $version     = (int) ($datos['version'] ?? 0);

            $archivoSoporte = $documento === null ? '' : (string) $documento['archivo'];
            if ($documento !== null && $version > 0) {
                $historica      = $this->repositorio->version($id, $idDocumento, $version);
                $archivoSoporte = $historica === null ? '' : (string) $historica['archivo'];
            }

            if ($documento === null || !$this->archivos->existe($this->carpetaSoportes, $archivoSoporte)) {
                $this->rechazar($respuesta, 'descargarSoporte', 'El soporte no está disponible.', "contrato {$id}, documento {$idDocumento}, versión {$version}");
                return $respuesta;
            }

            $extension = $this->archivos->extension($archivoSoporte);
            $sufijo    = $version > 0 ? '_v' . $version : '';
            $nombre    = $this->helper->nombreSeguro((string) $contrato['numero_contrato']) . '_' . $this->helper->nombreSeguro((string) $documento['nombre']) . $sufijo . '.' . $extension;

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Soporte descargado correctamente.');
            $respuesta->setDatos($this->archivos->descarga($this->carpetaSoportes, $archivoSoporte, $nombre));
            $this->logger->info($this->modulo, 'descargarSoporte', "Descargó el soporte '{$documento['nombre']}'" . ($version > 0 ? " (versión {$version})" : '') . " del contrato {$contrato['numero_contrato']} (id {$id}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descargarSoporte', $e);
        }

        return $respuesta;
    }

    public function cambiarEstado(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $this->cargarCatalogo();
            $id          = (int) ($datos['id'] ?? 0);
            $idDocumento = (int) ($datos['id_documento'] ?? 0);
            $hasta       = (string) ($datos['estado'] ?? '');
            $observacion = trim((string) ($datos['observacion'] ?? ''));

            $contrato = $this->repositorio->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }
            if (!$this->editable($contrato)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El contrato no admite cambios en su etapa actual.', "id {$id}, etapa {$contrato['etapa']}");
                return $respuesta;
            }

            $documento = $this->repositorio->documento($id, $idDocumento, $this->fase);
            if ($documento === null || !$this->helper->estadoValido($hasta)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El documento o el estado indicado no son válidos.', "contrato {$id}, documento {$idDocumento}, estado {$hasta}");
                return $respuesta;
            }

            $desde = (string) $documento['estado'];
            if (!$this->helper->transicionValida($desde, $hasta)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El documento no puede pasar de ' . $this->helper->textoEstado($desde) . ' a ' . $this->helper->textoEstado($hasta) . '.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if ($this->helper->exigeObservacion($desde, $hasta) && $observacion === '') {
                $this->rechazar($respuesta, 'cambiarEstado', 'Indique la observación del cambio de estado.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if (mb_strlen($observacion) > $this->maxObservacion) {
                $this->rechazar($respuesta, 'cambiarEstado', "La observación no puede superar {$this->maxObservacion} caracteres.", "contrato {$id}");
                return $respuesta;
            }
            if ($this->helper->exigeArchivo($hasta) && (string) $documento['archivo'] === '') {
                $this->rechazar($respuesta, 'cambiarEstado', 'Adjunte el soporte del documento antes de enviarlo a revisión o aprobarlo.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $actor  = $this->actor();
            $evento = [
                'accion'  => 'DOC_ESTADO',
                'resumen' => "{$documento['nombre']}: " . $this->helper->textoEstado($desde) . ' → ' . $this->helper->textoEstado($hasta) . '.',
                'cambios' => ['id_documento' => $idDocumento, 'documento' => (string) $documento['nombre'], 'de' => $desde, 'a' => $hasta, 'observacion' => $observacion],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            $aplicado = $this->repositorio->cambiarEstado($id, $idDocumento, $desde, $hasta, $observacion !== '' ? $observacion : null, $this->idUsuario(), $evento);
            if (!$aplicado) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El documento cambió mientras lo editaba. Actualice la pantalla e intente de nuevo.', "contrato {$id}, documento {$idDocumento}");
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

    public function generarAlEnviar(array $idsContractuales): Respuesta
    {
        $respuesta = new Respuesta();
        $generados = 0;

        try {
            foreach ($idsContractuales as $idContractual) {
                $id = (int) $idContractual;
                try {
                    $contrato = $this->repositorio->contrato($id, $this->fase);
                    if ($contrato === null || (string) $contrato['etapa'] !== 'ACTIVA') {
                        continue;
                    }
                    $this->repositorio->sincronizar($id, $this->fase, $this->idUsuario());
                    $generados += $this->generarPendientes($id);
                } catch (Throwable $e) {
                    $this->logger->error($this->modulo, 'generarAlEnviar', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
                }
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documentos generados correctamente.');
            $respuesta->setDatos(['generados' => $generados]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'generarAlEnviar', $e);
        }

        return $respuesta;
    }

    public function regenerarPorCambioDeContratista(int $id): int
    {
        $regenerados = 0;
        $this->automatico  = true;
        $this->regenerando = true;
        try {
            $this->cargarCatalogo();
            foreach ($this->repositorio->documentos($id, $this->fase) as $documento) {
                if ((int) $documento['tiene_plantilla'] !== 1 || $this->helper->esFinal((string) $documento['estado'])) {
                    continue;
                }
                if ($this->generarDocumento(['id' => $id, 'id_documento' => (int) $documento['id']])->getSuccess()) {
                    $regenerados++;
                }
            }
        } finally {
            $this->automatico  = false;
            $this->regenerando = false;
        }

        return $regenerados;
    }

    private function generarPendientes(int $id): int
    {
        $generados = 0;
        $this->automatico = true;
        try {
            foreach ($this->repositorio->documentos($id, $this->fase) as $documento) {
                if ((int) $documento['tiene_plantilla'] !== 1 || (int) $documento['version_actual'] > 0 || $this->helper->esFinal((string) $documento['estado'])) {
                    continue;
                }
                if ($this->generarDocumento(['id' => $id, 'id_documento' => (int) $documento['id']])->getSuccess()) {
                    $generados++;
                }
            }
        } catch (Throwable $e) {
            $this->logger->error($this->modulo, 'generarPendientes', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        } finally {
            $this->automatico = false;
        }

        return $generados;
    }

    public function generarDocumento(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $guardado  = '';
        $temporales = [];

        try {
            $this->cargarCatalogo();
            $id          = (int) ($datos['id'] ?? 0);
            $idDocumento = (int) ($datos['id_documento'] ?? 0);

            $contrato = $this->repositorio->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'generarDocumento', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }
            if (!$this->editable($contrato)) {
                $this->rechazar($respuesta, 'generarDocumento', 'El contrato no admite cambios en su etapa actual.', "id {$id}, etapa {$contrato['etapa']}");
                return $respuesta;
            }

            $documento = $this->repositorio->documento($id, $idDocumento, $this->fase);
            if ($documento === null) {
                $this->rechazar($respuesta, 'generarDocumento', 'El documento indicado no está en el paquete de la modalidad.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if ($this->helper->esFinal((string) $documento['estado'])) {
                $this->rechazar($respuesta, 'generarDocumento', 'El documento está en un estado final (' . $this->helper->textoEstado((string) $documento['estado']) . '): reábralo antes de cambiarlo.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if (!$this->regenerando && (int) $documento['version_actual'] > 0) {
                $this->rechazar($respuesta, 'generarDocumento', 'El documento ya tiene versiones: cargue una versión nueva.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $paquete = $this->repositorio->plantillaDelPaquete($id, $idDocumento);
            if ($paquete === null || !$this->archivos->existe($this->carpetaPlantillas, (string) $paquete['plantilla_archivo'])) {
                $this->rechazar($respuesta, 'generarDocumento', 'El documento no tiene una plantilla disponible en el paquete de la modalidad.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $resuelto = $this->valores()->deContrato((int) $contrato['id_expediente'], (int) $contrato['id_contrato']);
            if ($resuelto === null) {
                $this->rechazar($respuesta, 'generarDocumento', 'No se encontró la emisión vigente del expediente del contrato.', "contrato {$id}");
                return $respuesta;
            }

            $pares = [];
            foreach ($this->repositorio->paresDelPaquete((int) $paquete['id']) as $fila) {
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
            $resultado    = $this->word->rellenar($origen, $salida, $resuelto['valores']);
            $guardado     = $this->archivos->guardarGenerado($salida, $this->carpetaSoportes, 'docx');

            $faltantes = $resultado['faltantes'];
            $nota      = $this->regenerando ? 'Regenerada por cambio de contratista.' : 'Generada desde la plantilla.';
            if (count($faltantes) > 0) {
                $nota .= ' Sin valor: ' . implode(', ', array_slice($faltantes, 0, $this->maxFaltantesNota)) . (count($faltantes) > $this->maxFaltantesNota ? ', …' : '') . '.';
            }

            $nombreArchivo = $this->helper->nombreSeguro((string) $resuelto['numero_contrato']) . '_' . $this->helper->nombreSeguro((string) $documento['nombre']) . '.docx';
            $actor         = $this->actor();
            $evento        = [
                'accion'  => 'DOC_SOPORTE',
                'resumen' => "{$documento['nombre']}: versión {version} " . ($this->regenerando ? 'regenerada por cambio de contratista.' : 'generada desde la plantilla.'),
                'cambios' => ['id_documento' => $idDocumento, 'documento' => (string) $documento['nombre'], 'archivo' => $nombreArchivo, 'nota' => $nota, 'origen' => 'GENERADO'],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            $version = $this->repositorio->registrarVersion($id, $idDocumento, $guardado, $nombreArchivo, $nota, $this->idUsuario(), $actor, $evento, 'GENERADO', !$this->regenerando);
            if ($version === 0) {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
                $guardado = '';
                $this->rechazar($respuesta, 'generarDocumento', 'El documento ya tiene versiones o no admite versiones.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            $guardado = '';

            $this->logger->info($this->modulo, 'generarDocumento', "Contrato {$contrato['numero_contrato']} (id {$id}): {$documento['nombre']}, versión {$version} generada desde la plantilla. " . (count($faltantes) > 0 ? count($faltantes) . ' variable(s) sin valor.' : 'Completa.'));
            $respuesta->setSuccess(true);
            $respuesta->setMensaje(count($faltantes) > 0
                ? "Se generó la versión {$version} del documento; " . count($faltantes) . ' variable(s) quedaron sin valor y se ven en el documento.'
                : "Se generó la versión {$version} del documento con todos sus datos.");
            $respuesta->setDatos(['version' => $version, 'faltantes' => count($faltantes)]);
        } catch (Throwable $e) {
            if ($guardado !== '') {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
            }
            $this->fallo($respuesta, 'generarDocumento', $e);
        } finally {
            foreach ($temporales as $temporal) {
                if (is_file($temporal)) {
                    unlink($temporal);
                }
            }
        }

        return $respuesta;
    }

    public function contenidoDocumento(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $this->cargarCatalogo();
            $id          = (int) ($datos['id'] ?? 0);
            $idDocumento = (int) ($datos['id_documento'] ?? 0);
            $version     = (int) ($datos['version'] ?? 0);

            $contrato  = $this->repositorio->contrato($id, $this->fase);
            $documento = $contrato === null ? null : $this->repositorio->documento($id, $idDocumento, $this->fase);
            if ($documento === null || (int) $documento['version_actual'] === 0) {
                $this->rechazar($respuesta, 'contenidoDocumento', 'El documento no está disponible.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $vigente = (int) $documento['version_actual'];
            $buscada = $version > 0 ? $version : $vigente;
            $fila    = $this->repositorio->version($id, $idDocumento, $buscada);
            if ($fila === null || !$this->archivos->existe($this->carpetaSoportes, (string) $fila['archivo'])
                || !$this->archivos->esDocx($this->archivos->ruta($this->carpetaSoportes, (string) $fila['archivo']))) {
                $this->rechazar($respuesta, 'contenidoDocumento', 'El documento no se puede abrir en línea. Descárguelo para verlo.', "contrato {$id}, documento {$idDocumento}, versión {$buscada}");
                return $respuesta;
            }

            $esVigente = $buscada === $vigente;
            $editable  = $esVigente && $this->editable($contrato) && !$this->helper->esFinal((string) $documento['estado']);
            $descarga  = $this->archivos->descarga($this->carpetaSoportes, (string) $fila['archivo'], (string) $fila['nombre_archivo']);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documento cargado correctamente.');
            $respuesta->setDatos([
                'contenido'  => $descarga['contenido'],
                'nombre'     => (string) $documento['nombre'],
                'contrato'   => (string) $contrato['numero_contrato'],
                'version'    => $buscada,
                'vigente'    => $vigente,
                'es_vigente' => $esVigente,
                'origen'     => (string) $fila['origen'],
                'nota'       => (string) $fila['nota'],
                'editable'   => $editable,
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'contenidoDocumento', $e);
        }

        return $respuesta;
    }

    public function editarDocumento(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $nuevo     = '';
        $temporal  = '';

        try {
            $this->cargarCatalogo();
            $id          = (int) ($datos['id'] ?? 0);
            $idDocumento = (int) ($datos['id_documento'] ?? 0);

            $contrato = $this->repositorio->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'editarDocumento', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }
            if (!$this->editable($contrato)) {
                $this->rechazar($respuesta, 'editarDocumento', 'El contrato no admite cambios en su etapa actual.', "id {$id}, etapa {$contrato['etapa']}");
                return $respuesta;
            }

            $documento = $this->repositorio->documento($id, $idDocumento, $this->fase);
            if ($documento === null || (int) $documento['version_actual'] === 0) {
                $this->rechazar($respuesta, 'editarDocumento', 'El documento no está disponible.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if ($this->helper->esFinal((string) $documento['estado'])) {
                $this->rechazar($respuesta, 'editarDocumento', 'El documento está en un estado final (' . $this->helper->textoEstado((string) $documento['estado']) . '): reábralo antes de cambiarlo.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if ((int) ($datos['version_base'] ?? 0) !== (int) $documento['version_actual']) {
                $this->rechazar($respuesta, 'editarDocumento', 'El documento cambió mientras lo editaba. Ciérrelo y vuelva a abrirlo.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $nota = trim((string) ($datos['nota'] ?? ''));
            if (mb_strlen($nota) < $this->minMotivo || mb_strlen($nota) > $this->maxObservacion) {
                $this->rechazar($respuesta, 'editarDocumento', "La nota de la edición debe tener entre {$this->minMotivo} y {$this->maxObservacion} caracteres.", "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $cambios = $this->normalizarCambios($datos['cambios'] ?? []);
            if (is_string($cambios) || count($cambios) === 0) {
                $this->rechazar($respuesta, 'editarDocumento', is_string($cambios) ? $cambios : 'No hay cambios para guardar.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $vigente = $this->repositorio->version($id, $idDocumento, (int) $documento['version_actual']);
            $origen  = $vigente === null ? '' : $this->archivos->ruta($this->carpetaSoportes, (string) $vigente['archivo']);
            if ($vigente === null || !$this->archivos->existe($this->carpetaSoportes, (string) $vigente['archivo']) || !$this->archivos->esDocx($origen)) {
                $this->rechazar($respuesta, 'editarDocumento', 'El archivo vigente no se puede editar en línea.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $temporal  = $this->archivos->temporal('docx');
            $resultado = $this->word->corregirTextos($origen, $temporal, $cambios);
            if ($resultado['aplicados'] === 0) {
                $this->rechazar($respuesta, 'editarDocumento', 'No fue posible aplicar los cambios en el documento.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $nuevo         = $this->archivos->guardarGenerado($temporal, $this->carpetaSoportes, 'docx');
            $nombreArchivo = $this->helper->nombreSeguro((string) $contrato['numero_contrato']) . '_' . $this->helper->nombreSeguro((string) $documento['nombre']) . '.docx';
            $actor         = $this->actor();
            $evento        = [
                'accion'  => 'DOC_SOPORTE',
                'resumen' => "{$documento['nombre']}: versión {version} editada en línea.",
                'cambios' => ['id_documento' => $idDocumento, 'documento' => (string) $documento['nombre'], 'archivo' => $nombreArchivo, 'nota' => $nota, 'origen' => 'GENERADO', 'cambios_aplicados' => $resultado['aplicados'], 'detalle' => $this->detalleCambios($cambios)],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            $version = $this->repositorio->registrarVersion($id, $idDocumento, $nuevo, $nombreArchivo, $nota, $this->idUsuario(), $actor, $evento, 'GENERADO', false, (int) ($datos['version_base'] ?? 0));
            if ($version === -1) {
                $this->archivos->borrar($this->carpetaSoportes, $nuevo);
                $nuevo = '';
                $this->rechazar($respuesta, 'editarDocumento', 'El documento cambió mientras lo editaba. Ciérrelo y vuelva a abrirlo.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if ($version === 0) {
                $this->archivos->borrar($this->carpetaSoportes, $nuevo);
                $nuevo = '';
                $this->rechazar($respuesta, 'editarDocumento', 'El documento indicado no admite versiones.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            $nuevo = '';

            $this->logger->info($this->modulo, 'editarDocumento', "Contrato {$contrato['numero_contrato']} (id {$id}): {$documento['nombre']}, versión {$version} editada en línea con {$resultado['aplicados']} cambio(s). Nota: {$nota}");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje($resultado['omitidos'] > 0
                ? "Se guardó la versión {$version} con {$resultado['aplicados']} cambio(s); {$resultado['omitidos']} no se pudieron ubicar en el documento."
                : "Se guardó la versión {$version} con {$resultado['aplicados']} cambio(s).");
            $respuesta->setDatos(['version' => $version, 'aplicados' => $resultado['aplicados'], 'omitidos' => $resultado['omitidos']]);
        } catch (Throwable $e) {
            if ($nuevo !== '') {
                $this->archivos->borrar($this->carpetaSoportes, $nuevo);
            }
            $this->fallo($respuesta, 'editarDocumento', $e);
        } finally {
            if ($temporal !== '' && is_file($temporal)) {
                unlink($temporal);
            }
        }

        return $respuesta;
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

    public function versiones(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id          = (int) ($datos['id'] ?? 0);
            $idDocumento = (int) ($datos['id_documento'] ?? 0);
            $contrato    = $this->repositorio->contrato($id, $this->fase);
            $documento   = $contrato === null ? null : $this->repositorio->documento($id, $idDocumento, $this->fase);
            if ($documento === null) {
                $this->rechazar($respuesta, 'versiones', 'El documento no está disponible.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $actual = (int) $documento['version_actual'];
            $lista  = array_map(function (array $fila) use ($actual): array {
                return [
                    'version' => (int) $fila['version'],
                    'origen'  => (string) $fila['origen'],
                    'archivo' => (string) $fila['nombre_archivo'],
                    'nota'    => (string) $fila['nota'],
                    'usuario' => (string) $fila['usuario'],
                    'fecha'   => (string) $fila['fec_reg'],
                    'vigente' => (int) $fila['version'] === $actual,
                ];
            }, $this->repositorio->versiones($id, $idDocumento));

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Versiones consultadas correctamente.');
            $respuesta->setDatos(['documento' => (string) $documento['nombre'], 'versiones' => $lista]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'versiones', $e);
        }

        return $respuesta;
    }

    public function subirSoporte(array $datos, array $archivo): Respuesta
    {
        $respuesta = new Respuesta();
        $guardado  = '';

        try {
            $this->cargarCatalogo();
            $id          = (int) ($datos['id'] ?? 0);
            $idDocumento = (int) ($datos['id_documento'] ?? 0);

            $contrato = $this->repositorio->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'subirSoporte', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }
            if (!$this->editable($contrato)) {
                $this->rechazar($respuesta, 'subirSoporte', 'El contrato no admite cambios en su etapa actual.', "id {$id}, etapa {$contrato['etapa']}");
                return $respuesta;
            }

            $documento = $this->repositorio->documento($id, $idDocumento, $this->fase);
            if ($documento === null) {
                $this->rechazar($respuesta, 'subirSoporte', 'El documento indicado no admite soporte adjunto.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if ($this->helper->esFinal((string) $documento['estado'])) {
                $this->rechazar($respuesta, 'subirSoporte', 'El documento está en un estado final (' . $this->helper->textoEstado((string) $documento['estado']) . '): reábralo antes de cambiar el soporte.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $error = $this->archivos->validar($archivo, ['pdf', 'docx']);
            if ($error !== null) {
                $this->rechazar($respuesta, 'subirSoporte', $error, "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $nota = trim((string) ($datos['nota'] ?? ''));
            if ((int) $documento['version_actual'] > 0) {
                $largo = mb_strlen($nota);
                if ($largo < $this->minMotivo || $largo > $this->maxObservacion) {
                    $this->rechazar($respuesta, 'subirSoporte', "La nota de la nueva versión debe tener entre {$this->minMotivo} y {$this->maxObservacion} caracteres.", "contrato {$id}, documento {$idDocumento}");
                    return $respuesta;
                }
            } elseif (mb_strlen($nota) > $this->maxObservacion) {
                $this->rechazar($respuesta, 'subirSoporte', "La nota no puede superar {$this->maxObservacion} caracteres.", "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            $nota = $nota !== '' ? $nota : $this->notaInicial;

            $extension = $this->archivos->extension((string) $archivo['name']);
            $original  = $this->archivos->nombreOriginal((string) $archivo['name']);
            $guardado  = $this->archivos->guardar((string) $archivo['tmp_name'], $this->carpetaSoportes, $extension);

            $actor  = $this->actor();
            $evento = [
                'accion'  => 'DOC_SOPORTE',
                'resumen' => "{$documento['nombre']}: versión {version} cargada ({$original}).",
                'cambios' => ['id_documento' => $idDocumento, 'documento' => (string) $documento['nombre'], 'archivo' => $original, 'nota' => $nota],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            $version = $this->repositorio->registrarVersion($id, $idDocumento, $guardado, $original, $nota, $this->idUsuario(), $actor, $evento);
            if ($version === 0) {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
                $guardado = '';
                $this->rechazar($respuesta, 'subirSoporte', 'El documento indicado no admite soporte adjunto.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            $guardado = '';

            $this->logger->info($this->modulo, 'subirSoporte', "Contrato {$contrato['numero_contrato']} (id {$id}): {$documento['nombre']}, versión {$version} cargada ({$original}). Nota: {$nota}");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Se cargó la versión {$version} del documento.");
            $respuesta->setDatos(['version' => $version]);
        } catch (Throwable $e) {
            if ($guardado !== '') {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
            }
            $this->fallo($respuesta, 'subirSoporte', $e);
        }

        return $respuesta;
    }

    public function subsanar(array $datos, array $archivo): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $this->cargarCatalogo();
            $id          = (int) ($datos['id'] ?? 0);
            $idDocumento = (int) ($datos['id_documento'] ?? 0);
            $nota        = trim((string) ($datos['nota'] ?? ''));

            $contrato  = $this->repositorio->contrato($id, $this->fase);
            $documento = $contrato === null ? null : $this->repositorio->documento($id, $idDocumento, $this->fase);
            if ($documento === null) {
                $this->rechazar($respuesta, 'subsanar', 'El documento no está disponible.', "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }
            if ((string) $documento['estado'] !== 'DEVUELTO') {
                $this->rechazar($respuesta, 'subsanar', 'Solo se puede subsanar un documento devuelto.', "contrato {$id}, documento {$idDocumento}, estado {$documento['estado']}");
                return $respuesta;
            }
            if (mb_strlen($nota) < $this->minMotivo || mb_strlen($nota) > $this->maxObservacion) {
                $this->rechazar($respuesta, 'subsanar', "Explique la corrección en la nota (entre {$this->minMotivo} y {$this->maxObservacion} caracteres).", "contrato {$id}, documento {$idDocumento}");
                return $respuesta;
            }

            $carga = $this->subirSoporte($datos, $archivo);
            if (!$carga->getSuccess()) {
                return $carga;
            }

            $cambio = $this->cambiarEstado(['id' => $id, 'id_documento' => $idDocumento, 'estado' => 'EN_REVISION', 'observacion' => $nota]);
            if (!$cambio->getSuccess()) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('Se cargó la corrección, pero no se pudo enviar a revisión: cambie el estado del documento desde el botón Estado.');
                $this->logger->advertencia($this->modulo, 'subsanar', "Contrato {$contrato['numero_contrato']} (id {$id}): {$documento['nombre']} se cargó pero no pasó a revisión.");
                return $respuesta;
            }

            $datosCarga = $carga->getDatos();
            $version    = is_array($datosCarga) ? (int) ($datosCarga['version'] ?? 0) : 0;
            $this->logger->info($this->modulo, 'subsanar', "Contrato {$contrato['numero_contrato']} (id {$id}): {$documento['nombre']} subsanado con la versión {$version} y enviado a revisión.");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Documento subsanado: se cargó la versión {$version} y quedó en revisión.");
            $respuesta->setDatos(['version' => $version]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'subsanar', $e);
        }

        return $respuesta;
    }

    public function devolver(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id     = (int) ($datos['id'] ?? 0);
            $motivo = trim((string) ($datos['motivo'] ?? ''));

            if (!$this->puedeDevolver) {
                $this->rechazar($respuesta, 'devolver', 'Esta etapa no permite devolver el contrato.', "id {$id}");
                return $respuesta;
            }

            $contrato = $this->repositorio->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'devolver', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }
            if (!$this->editable($contrato)) {
                $this->rechazar($respuesta, 'devolver', 'El contrato no admite cambios en su etapa actual.', "id {$id}, etapa {$contrato['etapa']}");
                return $respuesta;
            }

            $largo = mb_strlen($motivo);
            if ($largo < $this->minMotivo || $largo > $this->maxObservacion) {
                $this->rechazar($respuesta, 'devolver', "El motivo de la devolución debe tener entre {$this->minMotivo} y {$this->maxObservacion} caracteres.", "id {$id}");
                return $respuesta;
            }

            $actor  = $this->actor();
            $evento = [
                'accion'  => 'DEVOLUCION',
                'resumen' => "Devuelto a Precontratación: {$motivo}",
                'cambios' => ['de' => 'ACTIVA', 'a' => 'DEVUELTO', 'motivo' => $motivo],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            if (!$this->repositorio->cambiarEtapa($id, 'ACTIVA', 'DEVUELTO', $this->idUsuario(), $evento)) {
                $this->rechazar($respuesta, 'devolver', 'El contrato cambió mientras lo editaba. Actualice la pantalla e intente de nuevo.', "id {$id}");
                return $respuesta;
            }

            $this->logger->info($this->modulo, 'devolver', "Devolvió a Precontratación el contrato {$contrato['numero_contrato']} (id {$id}). Motivo: {$motivo}");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('El contrato fue devuelto a Precontratación.');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'devolver', $e);
        }

        return $respuesta;
    }

    public function formalizar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $this->cargarCatalogo();
            $id = (int) ($datos['id'] ?? 0);

            $contrato = $this->repositorio->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'formalizar', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }
            if (!$this->editable($contrato)) {
                $this->rechazar($respuesta, 'formalizar', 'El contrato no admite cambios en su etapa actual.', "id {$id}, etapa {$contrato['etapa']}");
                return $respuesta;
            }

            $this->repositorio->sincronizar($id, $this->fase, $this->idUsuario());
            $documentos = $this->repositorio->documentos($id, $this->fase);
            $faltan     = 0;
            foreach ($documentos as $documento) {
                if (!$this->helper->esFinal((string) $documento['estado'])) {
                    $faltan++;
                }
            }
            if (count($documentos) === 0 || $faltan > 0) {
                $this->rechazar($respuesta, 'formalizar', $faltan > 0 ? "Faltan {$faltan} documento(s) por completar {$this->textos['aviso']}." : 'La modalidad del contrato no tiene documentos de la ' . $this->textos['nombre'] . ' en su paquete documental: configúrelos en Modalidades.', "id {$id}");
                return $respuesta;
            }

            $pendientes = $this->fase === 'IV' ? $this->repositorio->novedadesPendientes($id) : 0;
            if ($pendientes > 0) {
                $this->rechazar($respuesta, 'formalizar', "Hay {$pendientes} novedad(es) o informe(s) sin aprobar o sin aplicar: resuélvalos antes de {$this->textos['aviso']}.", "id {$id}");
                return $respuesta;
            }

            $actor  = $this->actor();
            $evento = [
                'accion'  => 'FORMALIZACION',
                'resumen' => $this->textos['evento'] . ' con ' . count($documentos) . ' documento(s) completados.',
                'cambios' => ['de' => 'ACTIVA', 'a' => 'FORMALIZADO', 'documentos' => count($documentos)],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            $siguiente = $this->siguiente !== '' ? ['fase' => $this->siguiente, 'resumen' => $this->textos['envio']] : null;
            if (!$this->repositorio->cambiarEtapa($id, 'ACTIVA', 'FORMALIZADO', $this->idUsuario(), $evento, $siguiente)) {
                $this->rechazar($respuesta, 'formalizar', 'El contrato cambió mientras lo editaba. Actualice la pantalla e intente de nuevo.', "id {$id}");
                return $respuesta;
            }

            $this->logger->info($this->modulo, 'formalizar', "Formalizó el contrato {$contrato['numero_contrato']} (id {$id}).");
            $respuesta->setSuccess(true);
            if ($this->siguiente !== '') {
                $this->generarEnSiguiente($id);
            }
            $respuesta->setMensaje($this->textos['cierreHecho']);
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'formalizar', $e);
        }

        return $respuesta;
    }

    private function generarEnSiguiente(int $id): void
    {
        try {
            $idSiguiente = $this->repositorio->idEnFase($id, $this->siguiente);
            if ($idSiguiente > 0) {
                (new ExpedienteContractualManager($this->siguiente))->generarAlEnviar([$idSiguiente]);
            }
        } catch (Throwable $e) {
            $this->logger->error($this->modulo, 'generarEnSiguiente', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        }
    }

    private function devolucion(int $id): ?array
    {
        $fila = $this->repositorio->ultimaDevolucion($id);
        if ($fila === null) {
            return null;
        }

        $cambios = json_decode((string) $fila['cambios'], true);

        return [
            'motivo'  => is_array($cambios) ? (string) ($cambios['motivo'] ?? '') : '',
            'usuario' => (string) $fila['usuario'],
            'fecha'   => (string) $fila['fecha'],
        ];
    }

    private function cargarCatalogo(): void
    {
        $this->helper->cargar($this->repositorio->estados(), $this->repositorio->transiciones());
    }

    private function editable(array $contrato): bool
    {
        return (string) $contrato['etapa'] === 'ACTIVA' && ($this->automatico || $this->tienePermiso(3));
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
