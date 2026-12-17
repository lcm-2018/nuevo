<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Bandeja\Manager;

use Config\Clases\Conexion;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Contratacion\Bandeja\Helper\BandejaHelper;
use Src\Contratacion\Contratacion\Bandeja\Repositorio\BandejaRepositorio;
use Src\Contratacion\Ejecucion\Bandeja\Helper\AlertasEjecucionHelper;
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
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var BandejaRepositorio */
    private $repositorio;
    /** @var BandejaHelper */
    private $helper;
    /** @var AlertasEjecucionHelper */
    private $alertas;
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
        $this->logger      = new LogEventosManager($conexion);
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $finales    = $this->finales();
            $porContrato = [];
            foreach ($this->repositorio->documentosDeContratos($this->fase) as $documento) {
                $porContrato[(int) $documento['id_contractual']][] = $documento;
            }

            $filas = array_map(function (array $contrato) use ($porContrato, $finales): array {
                $avance = $this->helper->avance($porContrato[(int) $contrato['id']] ?? [], $finales);

                return $this->helper->fila($contrato, $avance, $this->fase === 'IV' ? $this->alertas->evaluar($contrato, $avance) : null);
            }, $this->repositorio->listar($this->fase));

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
            $contadores = $this->repositorio->contadores($this->fase);
            $activos    = $contadores['ACTIVA'] ?? ['contratos' => 0, 'expedientes' => 0];

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Resumen consultado correctamente.');
            $respuesta->setDatos([
                'activos'     => $activos['contratos'],
                'expedientes' => $activos['expedientes'],
                'devueltos'   => ($contadores['DEVUELTO']['contratos'] ?? 0),
                'formalizados' => ($contadores['FORMALIZADO']['contratos'] ?? 0),
                'con_alertas' => $this->contarConAlertas(),
                'catalogos'   => $this->repositorio->catalogos($this->fase),
                'estados'     => $this->repositorio->estadosDocumento(),
                'documentos'  => $this->documentosResumen(),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'resumen', $e);
        }

        return $respuesta;
    }

    private function contarConAlertas(): int
    {
        if ($this->fase !== 'IV') {
            return 0;
        }

        $finales     = $this->finales();
        $porContrato = [];
        foreach ($this->repositorio->documentosDeContratos($this->fase, 'ACTIVA') as $documento) {
            $porContrato[(int) $documento['id_contractual']][] = $documento;
        }

        $cantidad = 0;
        foreach ($this->repositorio->listar($this->fase) as $contrato) {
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

            $contratos = $this->repositorio->contratosPorIds($ids, $this->fase);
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

    private function documentosResumen(): array
    {
        $documentos = [];
        foreach ($this->repositorio->documentosDeContratos($this->fase, 'ACTIVA') as $fila) {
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
