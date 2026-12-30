<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PlantillaWordHelper;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\ExtractorRepositorio;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\PaquetesRepositorio;
use Src\Contratacion\Configuracion\Variables\Repositorio\VariablesRepositorio;
use Src\Contratacion\Contratacion\Bandeja\Repositorio\BandejaRepositorio;
use Src\Contratacion\Contratacion\Expediente\Manager\ExpedienteContractualManager;
use Src\Contratacion\Precontratacion\Expedientes\Helper\CargaExcelHelper;
use Src\Contratacion\Precontratacion\Expedientes\Helper\NumeroLetrasHelper;
use Src\Contratacion\Precontratacion\Expedientes\Helper\ResolutorValoresHelper;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteCargaRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteDocumentosRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteEmisionRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteGeneradosRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientePlantillasRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientesRepositorio;
use Src\Contratacion\Terceros\Helper\TercerosHelper;
use Src\Contratacion\Terceros\Manager\TercerosManager;
use Throwable;
use ZipArchive;

class ExpedienteEmisionManager
{
    /** @var string */
    private $modulo = 'Emisión del expediente';
    /** @var int */
    private $opcion = 5302;
    /** @var int */
    private $opcionContratacion = 5305;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var string */
    private $carpetaBase = 'plantillas';
    /** @var string */
    private $carpetaEmitidos = 'emitidos';
    /** @var string */
    private $tipoWord = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    /** @var string */
    private $tipoZip = 'application/zip';
    /** @var int */
    private $maxZip = 26214400;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedientesRepositorio */
    private $expedientes;
    /** @var ExpedienteEmisionRepositorio */
    private $repositorio;
    /** @var ExpedienteCargaRepositorio */
    private $cargas;
    /** @var ExpedienteDocumentosRepositorio */
    private $decisiones;
    /** @var ExpedientePlantillasRepositorio */
    private $copias;
    /** @var PaquetesRepositorio */
    private $paquetes;
    /** @var ExtractorRepositorio */
    private $extractor;
    /** @var VariablesRepositorio */
    private $catalogo;
    /** @var array<string, bool>|null */
    private $tagsDeFormulario;
    /** @var ExpedienteExcelManager */
    private $excel;
    /** @var ResolutorValoresHelper */
    private $resolutor;
    /** @var NumeroLetrasHelper */
    private $letras;
    /** @var CargaExcelHelper */
    private $validador;
    /** @var BandejaRepositorio */
    private $bandeja;
    /** @var ExpedienteGeneradosRepositorio */
    private $generados;
    /** @var string */
    private $faseContratacion = 'III';
    /** @var PlantillaWordHelper */
    private $word;
    /** @var ArchivosHelper */
    private $archivos;
    /** @var TercerosManager */
    private $terceros;
    /** @var TercerosHelper */
    private $tercerosHelper;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->expedientes = new ExpedientesRepositorio($conexion);
        $this->repositorio = new ExpedienteEmisionRepositorio($conexion);
        $this->cargas      = new ExpedienteCargaRepositorio($conexion);
        $this->decisiones  = new ExpedienteDocumentosRepositorio($conexion);
        $this->copias      = new ExpedientePlantillasRepositorio($conexion);
        $this->paquetes    = new PaquetesRepositorio($conexion);
        $this->extractor   = new ExtractorRepositorio($conexion);
        $this->catalogo    = new VariablesRepositorio($conexion);
        $this->excel       = new ExpedienteExcelManager();
        $this->resolutor   = new ResolutorValoresHelper();
        $this->letras      = new NumeroLetrasHelper();
        $this->validador   = new CargaExcelHelper();
        $this->bandeja     = new BandejaRepositorio($conexion);
        $this->generados   = new ExpedienteGeneradosRepositorio($conexion);
        $this->word        = new PlantillaWordHelper();
        $this->archivos    = new ArchivosHelper();
        $this->terceros    = new TercerosManager();
        $this->tercerosHelper = new TercerosHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function validar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id = (int) ($datos['id'] ?? 0);
            $expediente = $this->expedienteEditable($id, ['BORRADOR', 'VALIDADO'], $respuesta, 'validar');
            if ($expediente === null) {
                return $respuesta;
            }

            $preparacion = $this->preparar($id, $expediente, $respuesta, 'validar');
            if ($preparacion === null) {
                return $respuesta;
            }

            $informe = $this->informe($preparacion);
            $estado  = (string) $expediente['estado'];

            if (count($informe['bloqueantes']) === 0 && $estado === 'BORRADOR') {
                $this->sincronizarTerceros($preparacion);
                $this->repositorio->cambiarEstado($id, 'BORRADOR', 'VALIDADO', $this->idUsuario());
                $estado = 'VALIDADO';
                $this->logger->info($this->modulo, 'validar', "Validó el expediente {$id} ({$expediente['codigo']}): {$informe['resumen']['contratos']} contrato(s).");
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje(count($informe['bloqueantes']) === 0 ? 'El expediente está listo para emitir.' : 'El expediente tiene puntos por corregir antes de emitir.');
            $respuesta->setDatos(['estado' => $estado, 'informe' => $informe]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'validar', $e);
        }

        return $respuesta;
    }

    public function reabrir(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id         = (int) ($datos['id'] ?? 0);
            $expediente = $this->expedienteEditable($id, ['VALIDADO'], $respuesta, 'reabrir');
            if ($expediente === null) {
                return $respuesta;
            }

            $this->repositorio->cambiarEstado($id, 'VALIDADO', 'BORRADOR', $this->idUsuario());
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('El expediente volvió a borrador.');
            $respuesta->setDatos(['estado' => 'BORRADOR']);
            $this->logger->info($this->modulo, 'reabrir', "Reabrió el expediente {$id} ({$expediente['codigo']}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'reabrir', $e);
        }

        return $respuesta;
    }

    public function emitir(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $creados   = [];

        try {
            $id = (int) ($datos['id'] ?? 0);
            $expediente = $this->expedienteEditable($id, ['VALIDADO'], $respuesta, 'emitir');
            if ($expediente === null) {
                return $respuesta;
            }

            $preparacion = $this->preparar($id, $expediente, $respuesta, 'emitir');
            if ($preparacion === null) {
                return $respuesta;
            }

            $informe = $this->informe($preparacion);
            if (count($informe['bloqueantes']) > 0) {
                $this->rechazar($respuesta, 'emitir', 'El expediente tiene puntos por corregir: valídelo de nuevo.', "id {$id}");
                return $respuesta;
            }

            set_time_limit(300);

            $snapshot  = $this->snapshot($expediente, $preparacion, $creados);
            $generados = $this->generar($preparacion, $creados);

            $conFaltantes = 0;
            foreach ($preparacion['contratos'] as $contrato) {
                if (count($contrato['faltantes']) > 0) {
                    $conFaltantes++;
                }
            }

            $this->repositorio->registrarEmision($id, [
                'numero'          => $this->repositorio->siguienteNumero($id),
                'id_carga'        => (int) $preparacion['carga']['id'],
                'huella'          => (string) $preparacion['huella'],
                'snapshot'        => $snapshot,
                'total_contratos' => count($preparacion['contratos']),
                'con_faltantes'   => $conFaltantes,
            ], $generados, $this->idUsuario());

            $creados = [];
            $this->sincronizarTerceros($preparacion);
            $this->repositorio->cambiarEstado($id, 'VALIDADO', 'EMITIDO', $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documentos emitidos correctamente.');
            $respuesta->setDatos(['estado' => 'EMITIDO', 'contratos' => count($preparacion['contratos']), 'documentos' => count($generados), 'con_faltantes' => $conFaltantes]);
            $this->logger->info($this->modulo, 'emitir', "Emitió el expediente {$id} ({$expediente['codigo']}): " . count($preparacion['contratos']) . ' contrato(s), ' . count($generados) . " documento(s), {$conFaltantes} con faltantes.");
        } catch (Throwable $e) {
            foreach ($creados as $archivo) {
                $this->archivos->borrar($this->carpetaEmitidos, $archivo);
            }
            $this->fallo($respuesta, 'emitir', $e);
        }

        return $respuesta;
    }

    public function resumen(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id = (int) ($datos['id'] ?? 0);
            $expediente = $this->expedientes->obtenerPorId($id);
            if ($expediente === null) {
                $this->rechazar($respuesta, 'resumen', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            $emision   = $this->repositorio->obtenerVigente($id);
            $contratos = [];

            if ($emision !== null) {
                $etapas      = $this->bandeja->etapasDeEmision((int) $emision['id'], $this->faseContratacion);
                $devoluciones = $this->bandeja->motivosDeDevolucion((int) $emision['id'], $this->faseContratacion);
                $porContrato = [];
                foreach ($this->repositorio->listarGenerados((int) $emision['id']) as $generado) {
                    $idContrato = (int) $generado['id_contrato'];
                    $porContrato[$idContrato]['documentos'] = ($porContrato[$idContrato]['documentos'] ?? 0) + 1;
                    $faltantes = json_decode((string) $generado['faltantes'], true);
                    foreach (is_array($faltantes) ? $faltantes : [] as $tag) {
                        $porContrato[$idContrato]['faltantes'][(string) $tag] = true;
                    }
                }

                foreach ($this->cargas->listarContratos((int) $emision['id_carga']) as $fila) {
                    $idContrato = (int) $fila['id'];
                    $valores    = $this->decodificar((string) $fila['datos']);
                    $contratos[] = [
                        'id'              => $idContrato,
                        'numero'          => (int) $fila['numero'],
                        'nombre'          => (string) $fila['nombre'],
                        'cc'              => (string) $fila['cc'],
                        'numero_contrato' => $this->numeroContrato($valores, (int) $fila['numero']),
                        'documentos'      => (int) ($porContrato[$idContrato]['documentos'] ?? 0),
                        'faltantes'       => array_map('strval', array_keys($porContrato[$idContrato]['faltantes'] ?? [])),
                        'etapa'           => $etapas[$idContrato] ?? '',
                        'devolucion'      => $devoluciones[$idContrato] ?? '',
                        'puede_modificar' => !isset($etapas[$idContrato]) || $etapas[$idContrato] === 'DEVUELTO',
                    ];
                }
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Emisión consultada correctamente.');
            $respuesta->setDatos([
                'estado'      => (string) $expediente['estado'],
                'puedeEditar' => $this->tienePermiso(3),
                'enviados'    => $emision === null ? 0 : $this->bandeja->enviados((int) $emision['id'], $this->faseContratacion),
                'emision'     => $emision === null ? null : [
                    'numero'     => (int) $emision['numero'],
                    'fecha'      => (string) $emision['fec_reg'],
                    'usuario'    => (string) $emision['usuario'],
                    'contratos'  => (int) $emision['total_contratos'],
                    'documentos' => (int) $emision['total_documentos'],
                    'faltantes'  => (int) $emision['con_faltantes'],
                ],
                'contratos'   => $contratos,
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'resumen', $e);
        }

        return $respuesta;
    }

    public function enviarAContratacion(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id         = (int) ($datos['id'] ?? 0);
            $expediente = $this->expedientes->obtenerPorId($id);
            if ($expediente === null) {
                $this->rechazar($respuesta, 'enviarAContratacion', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            if ($expediente['estado'] !== 'EMITIDO' || !$this->tienePermiso(3)) {
                $this->rechazar($respuesta, 'enviarAContratacion', 'Solo se puede enviar un expediente emitido y con permiso de modificación.', "id {$id}, estado {$expediente['estado']}");
                return $respuesta;
            }

            $emision = $this->repositorio->obtenerVigente($id);
            if ($emision === null) {
                $this->rechazar($respuesta, 'enviarAContratacion', 'El expediente no tiene documentos emitidos.', "id {$id}");
                return $respuesta;
            }

            if ($this->bandeja->enviados((int) $emision['id'], $this->faseContratacion) > 0) {
                $this->rechazar($respuesta, 'enviarAContratacion', 'El expediente ya fue enviado a Contratación.', "id {$id}");
                return $respuesta;
            }

            $contratos = [];
            foreach ($this->cargas->listarContratos((int) $emision['id_carga']) as $fila) {
                $contratos[] = ['id' => (int) $fila['id'], 'numero_contrato' => $this->numeroContrato($this->decodificar((string) $fila['datos']), (int) $fila['numero'])];
            }

            $cantidad = $this->bandeja->enviarEmision(
                $id,
                (int) $emision['id'],
                $this->faseContratacion,
                $contratos,
                $this->idUsuario(),
                ['usuario' => (string) (Sesion::User() ?: 'Sistema'), 'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')],
                "Enviado a Contratación desde el expediente {$expediente['codigo']} (emisión {$emision['numero']})."
            );

            $generados = $this->generarEnContratacion($this->bandeja->idsDeEmision((int) $emision['id'], $this->faseContratacion));

            $respuesta->setSuccess(true);
            $respuesta->setMensaje("{$cantidad} contrato(s) enviados a Contratación" . ($generados > 0 ? " con {$generados} documento(s) generados desde las plantillas." : '.'));
            $respuesta->setDatos(['enviados' => $cantidad, 'generados' => $generados]);
            $this->logger->info($this->modulo, 'enviarAContratacion', "Envió a Contratación {$cantidad} contrato(s) del expediente {$id} ({$expediente['codigo']}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'enviarAContratacion', $e);
        }

        return $respuesta;
    }

    private function generarEnContratacion(array $idsContractuales): int
    {
        try {
            return (int) ((new ExpedienteContractualManager())->generarAlEnviar($idsContractuales)->getDatos()['generados'] ?? 0);
        } catch (Throwable $e) {
            $this->logger->error($this->modulo, 'generarEnContratacion', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

            return 0;
        }
    }

    public function reenviarAContratacion(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id         = (int) ($datos['id'] ?? 0);
            $idContrato = (int) ($datos['id_contrato'] ?? 0);
            $expediente = $this->expedientes->obtenerPorId($id);
            if ($expediente === null) {
                $this->rechazar($respuesta, 'reenviarAContratacion', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            if ($expediente['estado'] !== 'EMITIDO' || !$this->tienePermiso(3)) {
                $this->rechazar($respuesta, 'reenviarAContratacion', 'Solo se puede reenviar desde un expediente emitido y con permiso de modificación.', "id {$id}, estado {$expediente['estado']}");
                return $respuesta;
            }

            $emision = $this->repositorio->obtenerVigente($id);
            $etapas  = $emision === null ? [] : $this->bandeja->etapasDeEmision((int) $emision['id'], $this->faseContratacion);
            if (($etapas[$idContrato] ?? '') !== 'DEVUELTO') {
                $this->rechazar($respuesta, 'reenviarAContratacion', 'Solo se puede reenviar un contrato devuelto de este expediente.', "expediente {$id}, contrato {$idContrato}");
                return $respuesta;
            }

            $reenviado = $this->bandeja->reenviar(
                $idContrato,
                $this->faseContratacion,
                $this->idUsuario(),
                ['usuario' => (string) (Sesion::User() ?: 'Sistema'), 'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')],
                "Reenviado a Contratación desde el expediente {$expediente['codigo']} (emisión {$emision['numero']})."
            );
            if (!$reenviado) {
                $this->rechazar($respuesta, 'reenviarAContratacion', 'El contrato cambió de etapa. Actualice la pantalla e intente de nuevo.', "expediente {$id}, contrato {$idContrato}");
                return $respuesta;
            }

            $this->generarEnContratacion([$this->bandeja->idDeContrato($idContrato, $this->faseContratacion)]);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('El contrato fue reenviado a Contratación.');
            $respuesta->setDatos([]);
            $this->logger->info($this->modulo, 'reenviarAContratacion', "Reenvió a Contratación el contrato {$idContrato} del expediente {$id} ({$expediente['codigo']}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'reenviarAContratacion', $e);
        }

        return $respuesta;
    }

    public function corregirDesdeContratacion(array $datos): Respuesta
    {
        return $this->conPermisoDeContratacion(function () use ($datos): Respuesta {
            return $this->corregirContrato($datos);
        });
    }

    public function reenviarDesdeContratacion(array $datos): Respuesta
    {
        return $this->conPermisoDeContratacion(function () use ($datos): Respuesta {
            return $this->reenviarAContratacion($datos);
        });
    }

    private function conPermisoDeContratacion(callable $accion): Respuesta
    {
        $anterior     = $this->opcion;
        $this->opcion = $this->opcionContratacion;

        try {
            return $accion();
        } finally {
            $this->opcion = $anterior;
        }
    }

    public function zipDeContratos(array $items, string $nombre): Respuesta
    {
        $respuesta = new Respuesta();
        $temporal  = '';

        try {
            $archivos = [];
            $total    = 0;
            foreach ($items as $item) {
                $carpeta = $this->nombreSeguro((string) $item['numero']);
                foreach ($this->repositorio->generadosDeContrato((int) $item['id_emision'], (int) $item['id_contrato']) as $generado) {
                    $ruta = $this->archivos->ruta($this->carpetaEmitidos, (string) $generado['archivo']);
                    if (!is_file($ruta)) {
                        continue;
                    }
                    $total += (int) filesize($ruta);
                    $archivos[] = ['ruta' => $ruta, 'entrada' => $carpeta . '/' . $carpeta . '_' . $this->nombreSeguro((string) $generado['nombre']) . '.docx'];
                }
            }

            if (count($archivos) === 0) {
                $this->rechazar($respuesta, 'zipDeContratos', 'No hay documentos para descargar.');
                return $respuesta;
            }
            if ($total > $this->maxZip) {
                $this->rechazar($respuesta, 'zipDeContratos', 'Los documentos superan el tamaño máximo de una descarga. Seleccione menos contratos.');
                return $respuesta;
            }

            $temporal = $this->archivos->temporal('zip');
            $zip      = new ZipArchive();
            if ($zip->open($temporal, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('No se pudo crear el archivo zip.');
            }
            foreach ($archivos as $archivo) {
                $zip->addFile($archivo['ruta'], $archivo['entrada']);
            }
            $zip->close();

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Descarga generada correctamente.');
            $respuesta->setDatos([
                'nombre'    => $this->nombreSeguro($nombre, '.'),
                'tipo'      => $this->tipoZip,
                'contenido' => base64_encode((string) file_get_contents($temporal)),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'zipDeContratos', $e);
        } finally {
            if ($temporal !== '' && is_file($temporal)) {
                @unlink($temporal);
            }
        }

        return $respuesta;
    }

    public function documentosDeContrato(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id = (int) ($datos['id'] ?? 0);
            $idContrato = (int) ($datos['id_contrato'] ?? 0);
            $emision    = $this->repositorio->obtenerVigente($id);
            if ($emision === null) {
                $this->rechazar($respuesta, 'documentosDeContrato', 'El expediente no tiene documentos emitidos.', "id {$id}");
                return $respuesta;
            }

            $lista = [];
            foreach ($this->repositorio->listarGenerados((int) $emision['id']) as $generado) {
                if ((int) $generado['id_contrato'] !== $idContrato) {
                    continue;
                }
                $faltantes = json_decode((string) $generado['faltantes'], true);
                $lista[] = [
                    'id'           => (int) $generado['id'],
                    'tipo'         => (string) $generado['tipo'],
                    'id_documento' => (int) $generado['id_documento'],
                    'nombre'       => (string) $generado['nombre'],
                    'version'      => (int) $generado['version'],
                    'origen'       => (string) $generado['origen'],
                    'faltantes'    => array_map('strval', is_array($faltantes) ? $faltantes : []),
                ];
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documentos consultados correctamente.');
            $respuesta->setDatos($lista);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'documentosDeContrato', $e);
        }

        return $respuesta;
    }

    public function descargarDocumento(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id = (int) ($datos['id'] ?? 0);
            $emision  = $this->repositorio->obtenerVigente($id);
            $generado = $emision === null ? null : $this->repositorio->obtenerGenerado((int) $emision['id'], (int) ($datos['id_generado'] ?? 0));

            if ($emision === null || $generado === null || !$this->archivos->existe($this->carpetaEmitidos, (string) $generado['archivo'])) {
                $this->rechazar($respuesta, 'descargarDocumento', 'El documento no está disponible.', "expediente {$id}");
                return $respuesta;
            }

            $numero = $this->numeroDeContrato((int) $emision['id_carga'], (int) $generado['id_contrato']);
            $nombre = $numero . '_' . $this->nombreSeguro((string) $generado['nombre']) . '.docx';

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documento descargado correctamente.');
            $respuesta->setDatos([
                'nombre'    => $nombre,
                'tipo'      => $this->tipoWord,
                'contenido' => base64_encode((string) file_get_contents($this->archivos->ruta($this->carpetaEmitidos, (string) $generado['archivo']))),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descargarDocumento', $e);
        }

        return $respuesta;
    }

    public function descargarZip(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $temporal  = '';

        try {
            $id = (int) ($datos['id'] ?? 0);
            $idContrato = (int) ($datos['id_contrato'] ?? 0);
            $emision    = $this->repositorio->obtenerVigente($id);
            if ($emision === null) {
                $this->rechazar($respuesta, 'descargarZip', 'El expediente no tiene documentos emitidos.', "id {$id}");
                return $respuesta;
            }

            $expediente = $this->expedientes->obtenerPorId($id);
            $numeros    = [];
            foreach ($this->cargas->listarContratos((int) $emision['id_carga']) as $fila) {
                $numeros[(int) $fila['id']] = $this->numeroContrato($this->decodificar((string) $fila['datos']), (int) $fila['numero']);
            }

            $archivos = [];
            $total    = 0;
            foreach ($this->repositorio->listarGenerados((int) $emision['id']) as $generado) {
                $idDeContrato = (int) $generado['id_contrato'];
                if ($idContrato > 0 && $idDeContrato !== $idContrato) {
                    continue;
                }
                $ruta = $this->archivos->ruta($this->carpetaEmitidos, (string) $generado['archivo']);
                if (!is_file($ruta)) {
                    continue;
                }
                $total += (int) filesize($ruta);
                $archivos[] = [
                    'ruta'    => $ruta,
                    'entrada' => ($idContrato > 0 ? '' : $this->nombreSeguro($numeros[$idDeContrato] ?? ('contrato-' . $idDeContrato)) . '/')
                        . $this->nombreSeguro($numeros[$idDeContrato] ?? ('contrato-' . $idDeContrato)) . '_' . $this->nombreSeguro((string) $generado['nombre']) . '.docx',
                ];
            }

            if (count($archivos) === 0) {
                $this->rechazar($respuesta, 'descargarZip', 'No hay documentos para descargar.', "id {$id}");
                return $respuesta;
            }
            if ($total > $this->maxZip) {
                $this->rechazar($respuesta, 'descargarZip', 'Los documentos superan el tamaño máximo de una descarga. Descargue por contrato.', "id {$id}");
                return $respuesta;
            }

            $temporal = $this->archivos->temporal('zip');
            $zip      = new ZipArchive();
            if ($zip->open($temporal, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('No se pudo crear el archivo zip.');
            }
            foreach ($archivos as $archivo) {
                $zip->addFile($archivo['ruta'], $archivo['entrada']);
            }
            $zip->close();

            $nombre = $idContrato > 0
                ? ($numeros[$idContrato] ?? 'contrato') . '.zip'
                : 'documentos_' . (string) $expediente['codigo'] . '.zip';

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Descarga generada correctamente.');
            $respuesta->setDatos([
                'nombre'    => $this->nombreSeguro($nombre, '.'),
                'tipo'      => $this->tipoZip,
                'contenido' => base64_encode((string) file_get_contents($temporal)),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descargarZip', $e);
        } finally {
            if ($temporal !== '' && is_file($temporal)) {
                @unlink($temporal);
            }
        }

        return $respuesta;
    }

    public function datosContrato(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id = (int) ($datos['id'] ?? 0);
            $idContrato = (int) ($datos['id_contrato'] ?? 0);
            $contexto   = $this->contextoCorreccion($id, $idContrato, $respuesta, 'datosContrato', false);
            if ($contexto === null) {
                return $respuesta;
            }

            $orden = array_flip(array_keys($contexto['reglas']));
            $lista = [];
            foreach ($contexto['valores'] as $tag => $valor) {
                $lista[] = [
                    'tag'         => (string) $tag,
                    'descripcion' => $contexto['descripciones'][$tag] ?? (string) $tag,
                    'valor'       => (string) $valor,
                    'fija'        => !empty($contexto['reglas'][$tag]['fija']),
                    'opciones'    => $contexto['reglas'][$tag]['opciones'] ?? [],
                ];
            }
            usort($lista, function (array $a, array $b) use ($orden): int {
                return ($orden[$a['tag']] ?? 9999) <=> ($orden[$b['tag']] ?? 9999);
            });

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Datos consultados correctamente.');
            $respuesta->setDatos([
                'contrato'  => ['numero' => (int) $contexto['contrato']['numero'], 'nombre' => (string) $contexto['contrato']['nombre'], 'cc' => (string) $contexto['contrato']['cc']],
                'variables' => $lista,
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'datosContrato', $e);
        }

        return $respuesta;
    }

    public function corregirContrato(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $creados   = [];

        try {
            $id         = (int) ($datos['id'] ?? 0);
            $idContrato = (int) ($datos['id_contrato'] ?? 0);
            $contexto   = $this->contextoCorreccion($id, $idContrato, $respuesta, 'corregirContrato', true);
            if ($contexto === null) {
                return $respuesta;
            }

            $etapa = $this->bandeja->etapaDeContrato($idContrato, $this->faseContratacion);
            if ($etapa !== null && $etapa !== 'DEVUELTO') {
                $this->rechazar($respuesta, 'corregirContrato', 'El contrato está en Contratación: solo se puede corregir si es devuelto a Precontratación.', "expediente {$id}, contrato {$idContrato}, etapa {$etapa}");
                return $respuesta;
            }

            $enEdicion = $this->generados->bloqueosActivos($idContrato);
            if (count($enEdicion) > 0) {
                $this->rechazar($respuesta, 'corregirContrato', 'Hay documentos de este contrato abiertos en edición por ' . $enEdicion[0]['usuario'] . '. Espere a que los cierre.', "expediente {$id}, contrato {$idContrato}");
                return $respuesta;
            }

            if ($this->generados->tieneEdiciones((int) $contexto['emision']['id'], $idContrato) && (string) ($datos['confirmar'] ?? '') !== '1') {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('Este contrato tiene ediciones manuales en sus documentos. Al regenerar se descartan de la versión vigente; quedan en el historial.');
                $respuesta->setDatos(['requiere_confirmacion' => true]);
                return $respuesta;
            }

            $nuevos = isset($datos['valores']) && is_array($datos['valores']) ? $datos['valores'] : [];
            $final  = $contexto['valores'];
            $cambios = [];

            foreach ($final as $tag => $anterior) {
                if (!array_key_exists($tag, $nuevos)) {
                    continue;
                }
                $valor = mb_substr(trim((string) $nuevos[$tag]), 0, 2000);
                if ($valor !== (string) $anterior) {
                    $cambios[] = "{$tag}: «" . mb_substr((string) $anterior, 0, 60) . '» → «' . mb_substr($valor, 0, 60) . '»';
                    $final[$tag] = $valor;
                }
            }

            if (count($cambios) === 0) {
                $this->rechazar($respuesta, 'corregirContrato', 'No hay cambios por guardar.', "expediente {$id}, contrato {$idContrato}");
                return $respuesta;
            }

            $errores = $this->validador->validarContrato($contexto['esperadas'], $final, $contexto['otros']);
            if (count($errores) > 0) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje($errores[0]['columna'] . ': ' . $errores[0]['mensaje']);
                $respuesta->setDatos(['errores' => $errores]);
                $this->logger->advertencia($this->modulo, 'corregirContrato', "Corrección rechazada del contrato {$idContrato}: " . $errores[0]['mensaje']);
                return $respuesta;
            }

            $snapshot = $contexto['snapshot'];
            $base     = [];
            foreach ((array) ($snapshot['documentos'] ?? []) as $documento) {
                if ((string) $documento['tipo'] !== 'DOCUMENTO') {
                    continue;
                }
                $ruta = $this->archivos->ruta($this->carpetaEmitidos, (string) $documento['base']);
                if (!is_file($ruta)) {
                    $this->rechazar($respuesta, 'corregirContrato', 'No se encuentra la copia del documento base de la emisión.', "expediente {$id}");
                    return $respuesta;
                }
                $base[] = [
                    'tipo'         => (string) $documento['tipo'],
                    'id_documento' => (int) $documento['id_documento'],
                    'nombre'       => (string) $documento['nombre'],
                    'ruta'         => $ruta,
                    'pares'        => (array) $documento['pares'],
                    'marcadores'   => (array) $documento['marcadores'],
                ];
            }

            $derivadas = array_values(array_filter((array) ($snapshot['variables'] ?? []), function (array $variable): bool {
                return (string) ($variable['origen'] ?? 'MANUAL') !== 'MANUAL';
            }));
            $contextoValores = (array) ($snapshot['expediente'] ?? []);
            $contextoValores['fecha_emision'] = (string) $this->letras->fechaEnLetras(substr((string) $contexto['emision']['fec_reg'], 0, 10));

            $contextoValores['tercero'] = $this->valoresDeTercero($derivadas, (string) ($final['CC_CONTRATADO'] ?? $contexto['contrato']['cc']));
            $resuelto  = $this->resolutor->resolver($derivadas, $contextoValores, $contexto['comunes'], $final);
            $generados = $this->generarContrato($base, $idContrato, $resuelto['valores'], $creados);

            $this->repositorio->registrarCorreccion((int) $contexto['emision']['id'], $id, $idContrato, [
                'nombre'   => (string) ($resuelto['valores']['NOMBRE_CONTRATADO'] ?? $final['NOMBRE_CONTRATADO'] ?? $contexto['contrato']['nombre']),
                'cc'       => $this->validador->normalizarDocumento((string) ($final['CC_CONTRATADO'] ?? $contexto['contrato']['cc'])),
                'correo'   => (string) ($resuelto['valores']['CORREO_CONTRATADO'] ?? $final['CORREO_CONTRATADO'] ?? $contexto['contrato']['correo']),
                'telefono' => (string) ($resuelto['valores']['TELEFONO_CONTRATADO'] ?? $final['TELEFONO_CONTRATADO'] ?? $contexto['contrato']['telefono']),
                'datos'    => $final,
            ], $generados, $this->idUsuario());
            $creados = [];

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Contrato corregido y documentos regenerados.');
            $respuesta->setDatos(['documentos' => count($generados)]);
            $this->logger->info($this->modulo, 'corregirContrato', "Corrigió el contrato {$idContrato} del expediente {$id}: " . implode('; ', $cambios));
        } catch (Throwable $e) {
            foreach ($creados as $archivo) {
                $this->archivos->borrar($this->carpetaEmitidos, $archivo);
            }
            $this->fallo($respuesta, 'corregirContrato', $e);
        }

        return $respuesta;
    }

    private function contextoCorreccion(int $id, int $idContrato, Respuesta $respuesta, string $accion, bool $escritura): ?array
    {
        $expediente = $this->expedientes->obtenerPorId($id);
        if ($expediente === null) {
            $this->rechazar($respuesta, $accion, 'El expediente no existe.', "id {$id}");
            return null;
        }

        if ($expediente['estado'] !== 'EMITIDO' || ($escritura && !$this->tienePermiso(3))) {
            $this->rechazar($respuesta, $accion, 'Solo se puede corregir un expediente emitido y con permiso de modificación.', "id {$id}, estado {$expediente['estado']}");
            return null;
        }

        $emision = $this->repositorio->obtenerVigente($id);
        $carga   = $this->cargas->obtenerVigente($id);
        if ($emision === null || $carga === null || (int) $carga['id'] !== (int) $emision['id_carga']) {
            $this->rechazar($respuesta, $accion, 'No se encontró la emisión vigente del expediente.', "id {$id}");
            return null;
        }

        $contrato = $this->cargas->obtenerContrato((int) $carga['id'], $idContrato);
        if ($contrato === null) {
            $this->rechazar($respuesta, $accion, 'El contrato no pertenece a la carga del expediente.', "expediente {$id}, contrato {$idContrato}");
            return null;
        }

        $snapshot      = $this->decodificar((string) $emision['snapshot']);
        $descripciones = [];
        foreach ((array) ($snapshot['variables'] ?? []) as $variable) {
            $descripciones[(string) $variable['tag']] = (string) $variable['descripcion'];
        }

        $consulta  = $this->excel->esperadas($id, $accion);
        $esperadas = $consulta->getSuccess() ? $consulta->getDatos() : null;
        $reglas    = [];
        $variables = [];
        foreach ($esperadas !== null ? $esperadas['variables'] : [] as $variable) {
            $reglas[(string) $variable['tag']] = ['fija' => !empty($variable['fija']), 'opciones' => $variable['opciones'] ?? []];
            $variables[] = $variable;
        }

        $otros = ['cc' => [], 'correo' => []];
        foreach ($this->cargas->listarContratos((int) $carga['id']) as $fila) {
            if ((int) $fila['id'] === $idContrato) {
                continue;
            }
            $otros['cc'][$this->validador->normalizarDocumento((string) $fila['cc'])] = (int) $fila['numero'];
            $otros['correo'][mb_strtolower((string) $fila['correo'])] = (int) $fila['numero'];
        }

        return [
            'emision'       => $emision,
            'contrato'      => $contrato,
            'snapshot'      => $snapshot,
            'comunes'       => $this->decodificar((string) $carga['comunes']),
            'valores'       => $this->decodificar((string) $contrato['datos']),
            'descripciones' => $descripciones,
            'reglas'        => $reglas,
            'esperadas'     => $variables,
            'otros'         => $otros,
        ];
    }

    private function expedienteEditable(int $id, array $estados, Respuesta $respuesta, string $accion): ?array
    {
        $expediente = $this->expedientes->obtenerPorId($id);
        if ($expediente === null) {
            $this->rechazar($respuesta, $accion, 'El expediente no existe.', "id {$id}");
            return null;
        }

        if (!in_array($expediente['estado'], $estados, true) || !$this->tienePermiso(3)) {
            $this->rechazar($respuesta, $accion, 'El estado del expediente no permite esta acción o no tiene permiso de modificación.', "id {$id}, estado {$expediente['estado']}");
            return null;
        }

        return $expediente;
    }

    private function preparar(int $id, array $expediente, Respuesta $respuesta, string $accion): ?array
    {
        $contexto = $this->repositorio->contexto($id);
        if ($contexto === null) {
            $this->rechazar($respuesta, $accion, 'No se pudo leer el contexto del expediente.', "id {$id}");
            return null;
        }
        $contexto['fecha_emision'] = $this->letras->fechaHoy();

        $bloqueantes = [];
        $avisos      = [];
        $carga       = $this->cargas->obtenerVigente($id);
        $consulta    = $this->excel->esperadas($id, $accion);
        $esperadas   = $consulta->getSuccess() ? $consulta->getDatos() : null;
        $contratos   = [];

        if ($carga === null) {
            $bloqueantes[] = 'El expediente no tiene una carga vigente: cargue el Excel diligenciado.';
        } elseif ($esperadas !== null && (string) $carga['huella'] !== $esperadas['huella']) {
            $bloqueantes[] = 'La carga está desactualizada: las variables cambiaron. Descargue la plantilla y vuelva a cargar.';
        }

        $documentos = $this->documentosBase($id, $expediente, $bloqueantes, $avisos);

        $catalogo  = $this->catalogo->listarActivas();
        $derivadas = array_values(array_filter($catalogo, function (array $variable): bool {
            return (string) ($variable['origen'] ?? 'MANUAL') !== 'MANUAL';
        }));

        if ($carga !== null) {
            $comunes      = $this->decodificar((string) $carga['comunes']);
            $filas        = $this->cargas->listarContratos((int) $carga['id']);
            $usaTerceros  = $this->usaTerceros($derivadas);
            $mapaTerceros = $usaTerceros ? $this->tercerosDe($filas) : [];
            $sinTercero   = [];

            if ($mapaTerceros === null) {
                $bloqueantes[] = 'No fue posible consultar los terceros. Intente de nuevo.';
            }

            foreach ($filas as $fila) {
                $datosFila      = $this->decodificar((string) $fila['datos']);
                $documento      = $this->validador->normalizarDocumento((string) $fila['cc']);
                $tercero        = $mapaTerceros[$documento] ?? null;
                $valoresTercero = $tercero !== null && $tercero['existe'] ? $tercero['valores'] : [];
                if ($usaTerceros && $mapaTerceros !== null && count($valoresTercero) === 0) {
                    $sinTercero[] = $documento;
                }
                $resuelto  = $this->resolutor->resolver($derivadas, $contexto + ['tercero' => $valoresTercero], $comunes, $datosFila);
                $faltantes = [];

                foreach ($resuelto['faltantes'] as $faltante) {
                    $faltantes[$faltante['tag']] = true;
                }
                foreach ($documentos as $documento) {
                    foreach ($documento['marcadores'] as $tag) {
                        if (($resuelto['valores'][$tag] ?? '') === '') {
                            $faltantes[$tag] = true;
                        }
                    }
                }
                $faltantes = array_diff_key($faltantes, $this->tagsFormulario());

                $contratos[] = [
                    'id'              => (int) $fila['id'],
                    'numero'          => (int) $fila['numero'],
                    'nombre'          => ($valoresTercero['NOMBRE_CONTRATADO'] ?? '') !== '' ? $valoresTercero['NOMBRE_CONTRATADO'] : (string) $fila['nombre'],
                    'cc'              => (string) $fila['cc'],
                    'numero_contrato' => $this->numeroContrato($datosFila, (int) $fila['numero']),
                    'tercero'         => $valoresTercero,
                    'valores'         => $resuelto['valores'],
                    'faltantes'       => array_map('strval', array_keys($faltantes)),
                ];
            }

            if (count($sinTercero) > 0) {
                $bloqueantes[] = count($sinTercero) . ' contrato(s) con tercero inexistente o inactivo (' . implode(', ', array_slice($sinTercero, 0, 10)) . (count($sinTercero) > 10 ? ', …' : '') . '): cree el tercero y valide de nuevo.';
            }

            if (count($contratos) === 0) {
                $bloqueantes[] = 'La carga vigente no tiene contratos.';
            }
        }

        return [
            'contexto'    => $contexto,
            'bloqueantes' => $bloqueantes,
            'avisos'      => $avisos,
            'carga'       => $carga,
            'huella'      => $esperadas !== null ? $esperadas['huella'] : '',
            'documentos'  => $documentos,
            'contratos'   => $contratos,
        ];
    }

    private function tagsFormulario(): array
    {
        if ($this->tagsDeFormulario === null) {
            $this->tagsDeFormulario = [];
            foreach ($this->catalogo->listarActivas() as $variable) {
                if (mb_strtolower(trim((string) ($variable['categoria'] ?? ''))) === 'formulario') {
                    $this->tagsDeFormulario[strtoupper((string) $variable['tag'])] = true;
                }
            }
        }

        return $this->tagsDeFormulario;
    }

    private function usaTerceros(array $derivadas): bool
    {
        foreach ($derivadas as $variable) {
            if ($this->tercerosHelper->esReglaDeTercero((string) ($variable['regla'] ?? ''))) {
                return true;
            }
        }

        return false;
    }

    private function tercerosDe(array $filas): ?array
    {
        $documentos = array_map(function (array $fila): string {
            return $this->validador->normalizarDocumento((string) $fila['cc']);
        }, $filas);

        $consulta = $this->terceros->consultar(['documentos' => $documentos]);

        return $consulta->getSuccess() ? $consulta->getDatos() : null;
    }

    private function valoresDeTercero(array $derivadas, string $documento): array
    {
        if (!$this->usaTerceros($derivadas)) {
            return [];
        }

        $mapa    = $this->tercerosDe([['cc' => $documento]]);
        $tercero = $mapa[$this->validador->normalizarDocumento($documento)] ?? null;

        return $tercero !== null && $tercero['existe'] ? $tercero['valores'] : [];
    }

    private function sincronizarTerceros(array $preparacion): void
    {
        foreach ($preparacion['contratos'] as $contrato) {
            $valores = $contrato['tercero'];
            if (count($valores) === 0) {
                continue;
            }

            $this->cargas->actualizarTercero((int) $contrato['id'], $valores['NOMBRE_CONTRATADO'], $valores['CORREO_CONTRATADO'], $valores['TELEFONO_CONTRATADO']);
        }
    }

    private function documentosBase(int $id, array $expediente, array &$bloqueantes, array &$avisos): array
    {
        $idModalidad = (int) $expediente['id_modalidad'];
        $documentos  = [];

        $decisiones = $this->decisiones->decisiones($id);
        $sinDecidir = 0;

        foreach ($this->paquetes->listarPorModalidad($idModalidad, $this->decisiones->fasesPrecontratacion()) as $fila) {
            if ((int) $fila['documento_estado'] !== 1) {
                continue;
            }

            $idDocumento = (int) $fila['id_documento'];
            $obligatorio = $fila['tipo'] === 'OBLIGATORIO';
            $aplica      = $obligatorio || (isset($decisiones[$idDocumento]) && $decisiones[$idDocumento] === 1);

            if (!$aplica) {
                if (!isset($decisiones[$idDocumento])) {
                    $sinDecidir++;
                }
                continue;
            }

            $item   = $this->extractor->obtenerItem($idModalidad, $idDocumento);
            $copia  = $this->copias->obtener($id, 'DOCUMENTO', $idDocumento);
            $nombre = (string) $fila['nombre'];
            $word   = $copia !== null ? (string) $copia['plantilla_archivo'] : (string) ($item['plantilla_archivo'] ?? '');

            if ($item === null || $word === '' || !$this->archivos->existe($this->carpetaBase, $word)) {
                $bloqueantes[] = "El documento «{$nombre}» no tiene el archivo cargado.";
                continue;
            }

            $pares = [];
            foreach ($this->extractor->variables((int) $item['id']) as $variable) {
                $texto = trim((string) ($variable['texto_ejemplo'] ?? ''));
                if ($texto !== '') {
                    $pares[$texto] = (string) $variable['tag'];
                }
            }

            $documentos[] = $this->especificar('DOCUMENTO', $idDocumento, $nombre, $word, $pares, $avisos);
        }

        if ($sinDecidir > 0) {
            $bloqueantes[] = "{$sinDecidir} documento(s) condicional(es) están sin decidir en el paso 2.";
        }

        if (count($documentos) === 0 && count($bloqueantes) === 0) {
            $bloqueantes[] = 'El paquete de la modalidad no tiene documentos de las fases I y II para generar.';
        }

        return $documentos;
    }

    private function especificar(string $tipo, int $idDocumento, string $nombre, string $archivo, array $pares, array &$avisos): array
    {
        $ruta      = $this->archivos->ruta($this->carpetaBase, $archivo);
        $temporal  = '';
        $origen    = $ruta;

        try {
            if (count($pares) > 0) {
                $conteo = $this->word->contar($ruta, array_keys($pares));
                foreach ($conteo as $texto => $veces) {
                    if ($veces === 0) {
                        $avisos[] = "«{$nombre}»: el texto de la variable {$pares[$texto]} ya no está en el documento, no se podrá colocar.";
                    }
                }
                $temporal = $this->archivos->temporal('docx');
                $this->word->aplicar($ruta, $temporal, $pares);
                $origen = $temporal;
            }

            $marcadores = array_map('strtoupper', $this->word->marcadores($origen));
        } finally {
            if ($temporal !== '' && is_file($temporal)) {
                @unlink($temporal);
            }
        }

        return [
            'tipo'         => $tipo,
            'id_documento' => $idDocumento,
            'nombre'       => $nombre,
            'archivo'      => $archivo,
            'ruta'         => $ruta,
            'pares'        => $pares,
            'marcadores'   => array_values(array_unique($marcadores)),
        ];
    }

    private function informe(array $preparacion): array
    {
        $avisos = $preparacion['avisos'];
        $conFaltantes = 0;
        $contratos    = [];

        foreach ($preparacion['contratos'] as $contrato) {
            if (count($contrato['faltantes']) > 0) {
                $conFaltantes++;
            }
            $contratos[] = [
                'id'              => $contrato['id'],
                'numero'          => $contrato['numero'],
                'nombre'          => $contrato['nombre'],
                'cc'              => $contrato['cc'],
                'numero_contrato' => $contrato['numero_contrato'],
                'faltantes'       => $contrato['faltantes'],
            ];
        }

        if ($conFaltantes > 0) {
            $avisos[] = "{$conFaltantes} contrato(s) tienen variables sin valor: sus marcadores quedarán visibles en el documento.";
        }

        return [
            'bloqueantes' => $preparacion['bloqueantes'],
            'avisos'      => $avisos,
            'documentos'  => array_map(function (array $documento): array {
                return ['nombre' => $documento['nombre'], 'tipo' => $documento['tipo'], 'marcadores' => count($documento['marcadores'])];
            }, $preparacion['documentos']),
            'contratos'   => $contratos,
            'resumen'     => [
                'contratos'    => count($contratos),
                'documentos'   => count($preparacion['documentos']),
                'con_faltantes' => $conFaltantes,
            ],
        ];
    }

    private function snapshot(array $expediente, array $preparacion, array &$creados): array
    {
        $documentos = [];
        foreach ($preparacion['documentos'] as $documento) {
            $copia      = $this->archivos->guardarGenerado($documento['ruta'], $this->carpetaEmitidos, 'docx');
            $creados[]  = $copia;
            $documentos[] = [
                'tipo'         => $documento['tipo'],
                'id_documento' => $documento['id_documento'],
                'nombre'       => $documento['nombre'],
                'base'         => $copia,
                'pares'        => $documento['pares'],
                'marcadores'   => $documento['marcadores'],
            ];
        }

        $variables = [];
        foreach ($this->catalogo->listarActivas() as $variable) {
            $variables[] = [
                'tag'         => (string) $variable['tag'],
                'descripcion' => (string) $variable['descripcion'],
                'origen'      => (string) ($variable['origen'] ?? 'MANUAL'),
                'ambito'      => (string) ($variable['ambito'] ?? 'CONTRATO'),
                'regla'       => $variable['regla'] ?? null,
                'tag_origen'  => $variable['tag_origen'] ?? null,
            ];
        }

        return [
            'expediente' => ['id' => (int) $expediente['id'], 'codigo' => (string) $expediente['codigo']] + $preparacion['contexto'],
            'documentos' => $documentos,
            'variables'  => $variables,
        ];
    }

    private function generar(array $preparacion, array &$creados): array
    {
        $generados = [];

        foreach ($preparacion['contratos'] as $contrato) {
            foreach ($this->generarContrato($preparacion['documentos'], $contrato['id'], $contrato['valores'], $creados) as $generado) {
                $generados[] = $generado;
            }
        }

        return $generados;
    }

    private function generarContrato(array $documentos, int $idContrato, array $valores, array &$creados): array
    {
        $generados = [];

        foreach ($documentos as $documento) {
            $temporalPares = '';
            $temporal      = $this->archivos->temporal('docx');

            try {
                $origen = $documento['ruta'];
                if (count($documento['pares']) > 0) {
                    $temporalPares = $this->archivos->temporal('docx');
                    $this->word->aplicar($documento['ruta'], $temporalPares, $documento['pares']);
                    $origen = $temporalPares;
                }

                $resultado = $this->word->rellenar($origen, $temporal, $valores);
                $archivo   = $this->archivos->guardarGenerado($temporal, $this->carpetaEmitidos, 'docx');
                $creados[] = $archivo;

                $usados = [];
                foreach ($documento['marcadores'] as $tag) {
                    $usados[$tag] = (string) ($valores[$tag] ?? '');
                }

                $generados[] = [
                    'id_contrato'  => $idContrato,
                    'tipo'         => $documento['tipo'],
                    'id_documento' => $documento['id_documento'],
                    'nombre'       => $documento['nombre'],
                    'archivo'      => $archivo,
                    'valores'      => $usados,
                    'faltantes'    => array_values(array_diff($resultado['faltantes'], array_keys($this->tagsFormulario()))),
                ];
            } finally {
                foreach ([$temporal, $temporalPares] as $ruta) {
                    if ($ruta !== '' && is_file($ruta)) {
                        @unlink($ruta);
                    }
                }
            }
        }

        return $generados;
    }

    private function numeroDeContrato(int $idCarga, int $idContrato): string
    {
        foreach ($this->cargas->listarContratos($idCarga) as $fila) {
            if ((int) $fila['id'] === $idContrato) {
                return $this->nombreSeguro($this->numeroContrato($this->decodificar((string) $fila['datos']), (int) $fila['numero']));
            }
        }

        return 'contrato-' . $idContrato;
    }

    private function numeroContrato(array $datos, int $fila): string
    {
        $numero = trim((string) ($datos['NUMERO_CONTRATO'] ?? ''));

        return $numero !== '' ? $numero : 'contrato-' . $fila;
    }

    private function nombreSeguro(string $texto, string $permitidos = ''): string
    {
        $mapa = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'Ü' => 'U'];
        $texto = strtr($texto, $mapa);
        $texto = (string) preg_replace('/[^A-Za-z0-9_\-' . preg_quote($permitidos, '/') . ']+/', '_', $texto);

        return substr(trim($texto, '_'), 0, 80) !== '' ? substr(trim($texto, '_'), 0, 80) : 'archivo';
    }

    private function decodificar(string $json): array
    {
        $datos = json_decode($json, true);

        return is_array($datos) ? $datos : [];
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

    private function tienePermiso(int $tipo): bool
    {
        if ($this->acceso === null) {
            $this->acceso = new ControlAcceso();
        }

        return $this->acceso->puede($this->opcion, $tipo);
    }

    private function idUsuario(): int
    {
        return (int) Sesion::IdUser();
    }
}
