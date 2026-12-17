<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Helper;

use Config\Clases\Conexion;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Variables\Repositorio\VariablesRepositorio;
use Src\Contratacion\Ejecucion\Datos\Helper\DatosEjecucionHelper;
use Src\Contratacion\Ejecucion\Datos\Repositorio\DatosEjecucionRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteCargaRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteEmisionRepositorio;
use Src\Contratacion\Terceros\Helper\TercerosHelper;
use Src\Contratacion\Terceros\Manager\TercerosManager;
use Throwable;

class ValoresContratoHelper
{
    /** @var string */
    private $modulo = 'Valores del contrato';

    /** @var ExpedienteEmisionRepositorio */
    private $emisiones;
    /** @var ExpedienteCargaRepositorio */
    private $cargas;
    /** @var VariablesRepositorio */
    private $catalogo;
    /** @var ResolutorValoresHelper */
    private $resolutor;
    /** @var NumeroLetrasHelper */
    private $letras;
    /** @var CargaExcelHelper */
    private $validador;
    /** @var TercerosManager */
    private $terceros;
    /** @var TercerosHelper */
    private $tercerosHelper;
    /** @var DatosEjecucionRepositorio */
    private $ejecucion;
    /** @var DatosEjecucionHelper */
    private $ejecucionHelper;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion             = Conexion::getConexion();
        $this->emisiones      = new ExpedienteEmisionRepositorio($conexion);
        $this->cargas         = new ExpedienteCargaRepositorio($conexion);
        $this->catalogo       = new VariablesRepositorio($conexion);
        $this->resolutor      = new ResolutorValoresHelper();
        $this->letras         = new NumeroLetrasHelper();
        $this->validador      = new CargaExcelHelper();
        $this->terceros       = new TercerosManager();
        $this->tercerosHelper = new TercerosHelper();
        $this->ejecucion       = new DatosEjecucionRepositorio($conexion);
        $this->ejecucionHelper = new DatosEjecucionHelper();
        $this->logger         = new LogEventosManager($conexion);
    }

    public function deContrato(int $idExpediente, int $idContrato, array $formulario = []): ?array
    {
        try {
            $emision = $this->emisiones->obtenerVigente($idExpediente);
            $carga   = $this->cargas->obtenerVigente($idExpediente);
            if ($emision === null || $carga === null || (int) $carga['id'] !== (int) $emision['id_carga']) {
                return null;
            }

            $contrato = $this->cargas->obtenerContrato((int) $carga['id'], $idContrato);
            if ($contrato === null) {
                return null;
            }

            $snapshot = $this->decodificar((string) $emision['snapshot']);
            $contexto = (array) ($snapshot['expediente'] ?? []);
            $contexto['fecha_emision'] = (string) $this->letras->fechaEnLetras(substr((string) $emision['fec_reg'], 0, 10));

            $derivadas = array_values(array_filter($this->catalogo->listarActivas(), function (array $variable): bool {
                return (string) ($variable['origen'] ?? 'MANUAL') !== 'MANUAL';
            }));
            $datos     = array_merge($this->decodificar((string) $contrato['datos']), $formulario);
            $contexto['tercero'] = $this->valoresDeTercero($derivadas, (string) $contrato['cc']);

            $resuelto = $this->resolutor->resolver($derivadas, $contexto, $this->decodificar((string) $carga['comunes']), $datos);

            return [
                'valores'         => array_merge($resuelto['valores'], $this->valoresDeEjecucion($idContrato)),
                'numero_contrato' => $this->numeroContrato($datos, (int) $contrato['numero']),
            ];
        } catch (Throwable $e) {
            $this->logger->error($this->modulo, 'deContrato', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

            return null;
        }
    }

    private function valoresDeEjecucion(int $idContrato): array
    {
        try {
            $fila = $this->ejecucion->deContrato($idContrato);

            return $fila === null ? [] : $this->ejecucionHelper->valores($fila, $this->letras);
        } catch (Throwable $e) {
            $this->logger->error($this->modulo, 'valoresDeEjecucion', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

            return [];
        }
    }

    private function valoresDeTercero(array $derivadas, string $documento): array
    {
        if (!$this->usaTerceros($derivadas)) {
            return [];
        }

        $normalizado = $this->validador->normalizarDocumento($documento);
        $consulta    = $this->terceros->consultar(['documentos' => [$normalizado]]);
        $mapa        = $consulta->getSuccess() ? $consulta->getDatos() : null;
        $tercero     = $mapa[$normalizado] ?? null;

        return $tercero !== null && $tercero['existe'] ? $tercero['valores'] : [];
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

    private function numeroContrato(array $datos, int $fila): string
    {
        $numero = trim((string) ($datos['NUMERO_CONTRATO'] ?? ''));

        return $numero !== '' ? $numero : 'contrato-' . $fila;
    }

    private function decodificar(string $json): array
    {
        $datos = json_decode($json, true);

        return is_array($datos) ? $datos : [];
    }
}
