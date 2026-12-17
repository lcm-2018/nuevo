<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Bandeja\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use RuntimeException;
use ZipArchive;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Contratacion\Bandeja\Helper\BandejaHelper;
use Src\Contratacion\Contratacion\Expediente\Helper\ExpedienteContractualHelper;
use Src\Contratacion\Contratacion\Bandeja\Repositorio\BandejaRepositorio;
use Src\Contratacion\Ejecucion\Bandeja\Helper\AlertasEjecucionHelper;
use Src\Contratacion\Postcontratacion\Bandeja\Helper\LiquidacionHelper;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedienteEmisionManager;
use Throwable;

class BandejaManager
{
    /** @var string */
    private $modulo = 'Bandeja de contratación';
    /** @var string */
    private $fase = 'III';
    /** @var array<string, array<string, mixed>> */
    private $configuracion = [
        'III' => ['modulo' => 'Bandeja de contratación', 'etapas' => ['ACTIVA' => 'En contratación', 'FORMALIZADO' => 'Formalizado']],
        'IV'  => ['modulo' => 'Bandeja de ejecución', 'etapas' => ['ACTIVA' => 'En ejecución', 'FORMALIZADO' => 'Ejecución cerrada']],
        'V'   => ['modulo' => 'Bandeja de postcontratación', 'etapas' => ['ACTIVA' => 'En postcontratación', 'FORMALIZADO' => 'Cerrado']],
    ];
    /** @var int */
    private $maxLote = 200;
    /** @var int */
    private $maxZip = 26214400;
    /** @var string */
    private $carpetaSoportes = 'soportes';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var BandejaRepositorio */
    private $repositorio;
    /** @var BandejaHelper */
    private $helper;
    /** @var AlertasEjecucionHelper */
    private $alertas;
    /** @var LiquidacionHelper */
    private $liquidacion;
    /** @var ArchivosHelper */
    private $archivos;
    /** @var ExpedienteContractualHelper */
    private $nombres;
    /** @var LogEventosManager */
    private $logger;

    public function __construct(string $fase = 'III')
    {
        $this->fase   = isset($this->configuracion[$fase]) ? $fase : 'III';
        $this->modulo = (string) $this->configuracion[$this->fase]['modulo'];

        $conexion          = Conexion::getConexion();
        $this->repositorio = new BandejaRepositorio($conexion);
        $this->helper      = new BandejaHelper($this->configuracion[$this->fase]['etapas']);
        $this->alertas     = new AlertasEjecucionHelper();
        $this->liquidacion = new LiquidacionHelper();
        $this->archivos    = new ArchivosHelper();
        $this->nombres     = new ExpedienteContractualHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $finales    = $this->finales();
            $porContrato = [];
            foreach ($this->repositorio->documentosDeContratos($this->fase, $this->vigencia()) as $documento) {
                $porContrato[(int) $documento['id_contractual']][] = $documento;
            }

            $filas = array_map(function (array $contrato) use ($porContrato, $finales): array {
                $avance = $this->helper->avance($porContrato[(int) $contrato['id']] ?? [], $finales);
                $celda  = null;
                if ($this->fase === 'V') {
                    $celda = $this->liquidacion->celda($this->liquidacion->estado($porContrato[(int) $contrato['id']] ?? [], $finales, (string) $contrato['etapa']));
                }

                return $this->helper->fila($contrato, $avance, $this->fase === 'IV' ? $this->alertas->evaluar($contrato, $avance) : null, $celda);
            }, $this->repositorio->listar($this->fase, $this->vigencia()));

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Contratos consultados correctamente.');
            $respuesta->setDatos($filas);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'listar', $e);
        }

        return $respuesta;
    }

    public function resumen(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contadores = $this->repositorio->contadores($this->fase, $this->vigencia());
            $activos    = $contadores['ACTIVA'] ?? ['contratos' => 0, 'expedientes' => 0];
            $finales    = $this->finales();
            $contratos  = $this->repositorio->listar($this->fase, $this->vigencia());
            $etapas     = [];
            foreach ($contratos as $contrato) {
                $etapas[(int) $contrato['id']] = (string) $contrato['etapa'];
            }
            $porContrato     = [];
            $documentosActivos = [];
            foreach ($this->repositorio->documentosDeContratos($this->fase, $this->vigencia()) as $documento) {
                $porContrato[(int) $documento['id_contractual']][] = $documento;
                if (($etapas[(int) $documento['id_contractual']] ?? '') === 'ACTIVA') {
                    $documentosActivos[] = $documento;
                }
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Resumen consultado correctamente.');
            $respuesta->setDatos([
                'activos'     => $activos['contratos'],
                'expedientes' => $activos['expedientes'],
                'devueltos'   => ($contadores['DEVUELTO']['contratos'] ?? 0),
                'formalizados' => ($contadores['FORMALIZADO']['contratos'] ?? 0),
                'con_alertas' => $this->contarConAlertas($contratos, $porContrato, $finales),
                'liquidacion' => $this->fase === 'V' ? $this->conteosLiquidacion($contratos, $porContrato, $finales) : null,
                'catalogos'   => $this->repositorio->catalogos($this->fase, $this->vigencia()),
                'estados'     => $this->repositorio->estadosDocumento(),
                'documentos'  => $this->documentosResumen($documentosActivos),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'resumen', $e);
        }

        return $respuesta;
    }

    /**
     * @param array<int, array<string, mixed>> $contratos
     * @param array<int, array<int, array<string, mixed>>> $porContrato
     * @param array<string, bool> $finales
     */
    private function conteosLiquidacion(array $contratos, array $porContrato, array $finales): array
    {
        $codigos = [];
        foreach ($contratos as $contrato) {
            $codigos[] = $this->liquidacion->estado($porContrato[(int) $contrato['id']] ?? [], $finales, (string) $contrato['etapa'])['codigo'];
        }

        return $this->liquidacion->conteos($codigos);
    }

    /**
     * @param array<int, array<string, mixed>> $contratos
     * @param array<int, array<int, array<string, mixed>>> $porContrato
     * @param array<string, bool> $finales
     */
    private function contarConAlertas(array $contratos, array $porContrato, array $finales): int
    {
        if ($this->fase !== 'IV') {
            return 0;
        }

        $cantidad = 0;
        foreach ($contratos as $contrato) {
            if ((string) $contrato['etapa'] !== 'ACTIVA') {
                continue;
            }
            $avance = $this->helper->avance($porContrato[(int) $contrato['id']] ?? [], $finales);
            if (count($this->alertas->evaluar($contrato, $avance)) > 0) {
                $cantidad++;
            }
        }

        return $cantidad;
    }

    public function descargarLote(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $ids = isset($datos['ids']) && is_array($datos['ids']) ? array_values(array_unique(array_map('intval', $datos['ids']))) : [];
            $ids = array_values(array_filter($ids, function (int $id): bool {
                return $id > 0;
            }));

            if (count($ids) === 0) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('Seleccione al menos un contrato.');
                $this->logger->advertencia($this->modulo, 'descargarLote', 'Descarga por lote sin contratos seleccionados.');
                return $respuesta;
            }
            if (count($ids) > $this->maxLote) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje("Seleccione como máximo {$this->maxLote} contratos por descarga.");
                $this->logger->advertencia($this->modulo, 'descargarLote', 'Lote superior al máximo: ' . count($ids));
                return $respuesta;
            }

            if ($this->fase === 'IV' || $this->fase === 'V') {
                return $this->zipDeSoportes($ids);
            }

            $contratos = $this->repositorio->contratosPorIds($ids, $this->fase, $this->vigencia());
            $items     = array_map(function (array $contrato): array {
                return ['id_emision' => (int) $contrato['id_emision'], 'id_contrato' => (int) $contrato['id_contrato'], 'numero' => (string) $contrato['numero_contrato']];
            }, $contratos);

            $resultado = (new ExpedienteEmisionManager())->zipDeContratos($items, 'lote_contratos_' . date('Ymd_His') . '.zip');
            if ($resultado->getSuccess()) {
                $this->logger->info($this->modulo, 'descargarLote', 'Descargó el lote de ' . count($items) . ' contrato(s).');
            }

            return $resultado;
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descargarLote', $e);
        }

        return $respuesta;
    }

    private function zipDeSoportes(array $ids): Respuesta
    {
        $respuesta = new Respuesta();
        $temporal  = '';

        try {
            $archivos = [];
            $total    = 0;
            foreach ($this->repositorio->soportesDeContratos($ids, $this->fase, $this->vigencia()) as $soporte) {
                $ruta = $this->archivos->ruta($this->carpetaSoportes, (string) $soporte['archivo']);
                if (!is_file($ruta)) {
                    continue;
                }
                $carpeta    = $this->nombres->nombreSeguro((string) $soporte['numero_contrato']);
                $extension  = strtolower((string) pathinfo((string) $soporte['archivo'], PATHINFO_EXTENSION));
                $total     += (int) filesize($ruta);
                $archivos[] = ['ruta' => $ruta, 'entrada' => $carpeta . '/' . $carpeta . '_' . $this->nombres->nombreSeguro((string) $soporte['documento']) . '.' . ($extension !== '' ? $extension : 'docx')];
            }

            if (count($archivos) === 0) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('Los contratos seleccionados no tienen documentos para descargar.');
                $this->logger->advertencia($this->modulo, 'descargarLote', 'Lote sin documentos con soporte.');
                return $respuesta;
            }
            if ($total > $this->maxZip) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('Los documentos superan el tamaño máximo de una descarga. Seleccione menos contratos.');
                $this->logger->advertencia($this->modulo, 'descargarLote', 'Lote superior al tamaño máximo: ' . $total . ' bytes.');
                return $respuesta;
            }

            $temporal = $this->archivos->temporal('zip');
            $zip      = new ZipArchive();
            if ($zip->open($temporal, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo zip.');
            }
            foreach ($archivos as $archivo) {
                $zip->addFile($archivo['ruta'], $archivo['entrada']);
            }
            $zip->close();

            $this->logger->info($this->modulo, 'descargarLote', 'Descargó el lote de ' . count($ids) . ' contrato(s) con ' . count($archivos) . ' documento(s).');
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Descarga generada correctamente.');
            $respuesta->setDatos([
                'nombre'    => 'lote_fase_' . strtolower($this->fase) . '_' . date('Ymd_His') . '.zip',
                'tipo'      => 'application/zip',
                'contenido' => base64_encode((string) file_get_contents($temporal)),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descargarLote', $e);
        } finally {
            if ($temporal !== '' && is_file($temporal)) {
                unlink($temporal);
            }
        }

        return $respuesta;
    }

    private function vigencia(): int
    {
        return (int) Sesion::IdVigencia();
    }

    /**
     * @return array<string, bool>
     */
    private function finales(): array
    {
        $finales = [];
        foreach ($this->repositorio->estadosDocumento() as $estado) {
            $finales[(string) $estado['codigo']] = (int) $estado['es_final'] === 1;
        }

        return $finales;
    }

    /**
     * @param array<int, array<string, mixed>> $documentosActivos
     */
    private function documentosResumen(array $documentosActivos): array
    {
        $documentos = [];
        foreach ($documentosActivos as $fila) {
            $id = (int) $fila['id_documento'];
            if (!isset($documentos[$id])) {
                $documentos[$id] = ['id' => $id, 'nombre' => (string) $fila['nombre'], 'conteos' => []];
            }
            $estado = (string) $fila['estado'];
            $documentos[$id]['conteos'][$estado] = ($documentos[$id]['conteos'][$estado] ?? 0) + 1;
        }

        return array_values($documentos);
    }

    private function fallo(Respuesta $respuesta, string $accion, Throwable $e): void
    {
        $respuesta->setSuccess(false);
        $respuesta->setMensaje($this->mensajeError);
        $respuesta->setDatos([]);
        $this->logger->error($this->modulo, $accion, $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    }
}
