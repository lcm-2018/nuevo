<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Manager;

use Config\Clases\Conexion;
use Config\Clases\Env;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Contratacion\Expediente\Repositorio\ExpedienteContractualRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedienteEmisionManager;
use Src\Contratacion\Terceros\Manager\TercerosManager;
use Throwable;

class CambioContratistaManager
{
    /** @var string */
    private $modulo = 'Cambio de contratista';
    /** @var string */
    private $fase = 'III';
    /** @var int */
    private $minMotivo = 10;
    /** @var int */
    private $maxMotivo = 400;
    /** @var string */
    private $porDefinir = '';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedienteContractualRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var TercerosManager */
    private $terceros;
    /** @var ExpedienteContractualManager */
    private $contractual;
    /** @var ExpedienteEmisionManager */
    private $emision;

    public function __construct()
    {
        $this->porDefinir = trim((new Env())->obtener('POR_DEFINIR'));
        $conexion          = Conexion::getConexion();
        $this->repositorio = new ExpedienteContractualRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->terceros    = new TercerosManager();
        $this->contractual = new ExpedienteContractualManager($this->fase);
        $this->emision     = new ExpedienteEmisionManager();
    }

    public function buscar(array $datos): Respuesta
    {
        return $this->terceros->buscar($datos);
    }

    public function cambiar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id        = (int) ($datos['id'] ?? 0);
            $documento = trim((string) ($datos['documento'] ?? ''));
            $motivo    = trim((string) ($datos['motivo'] ?? ''));

            $contrato = $this->repositorio->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }
            if ((string) $contrato['etapa'] !== 'ACTIVA') {
                $this->rechazar($respuesta, 'Solo se puede cambiar el contratista de un contrato activo en Contratación.', "id {$id}, etapa {$contrato['etapa']}");
                return $respuesta;
            }
            if ($documento === '') {
                $this->rechazar($respuesta, 'Seleccione el nuevo contratista.', "id {$id}");
                return $respuesta;
            }
            if ($documento === trim((string) $contrato['cc'])) {
                $this->rechazar($respuesta, 'El contratista seleccionado es el mismo del contrato.', "id {$id}, documento {$documento}");
                return $respuesta;
            }

            if ($this->porDefinir !== '' && preg_replace('/\D/', '', $documento) === $this->porDefinir) {
                $this->rechazar($respuesta, 'Seleccione un tercero real: el contratista «por definir» no se puede asignar en este cambio.', "id {$id}");
                return $respuesta;
            }

            $largo = mb_strlen($motivo);
            if ($largo < $this->minMotivo || $largo > $this->maxMotivo) {
                $this->rechazar($respuesta, "El motivo del cambio debe tener entre {$this->minMotivo} y {$this->maxMotivo} caracteres.", "id {$id}");
                return $respuesta;
            }

            foreach ($this->repositorio->documentos($id, $this->fase) as $fila) {
                if ((string) $fila['estado'] === 'APROBADO') {
                    $this->rechazar($respuesta, 'El contrato tiene documentos aprobados. Devuélvalo a Precontratación para cambiar el contratista.', "id {$id}");
                    return $respuesta;
                }
            }

            $consulta = $this->terceros->consultar(['documentos' => [$documento]]);
            if (!$consulta->getSuccess()) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje($consulta->getMensaje());
                $respuesta->setDatos([]);
                return $respuesta;
            }
            $tercero = $consulta->getDatos()[$documento] ?? null;
            if ($tercero === null || !$tercero['existe']) {
                $this->rechazar($respuesta, $tercero !== null && $tercero['inactivo'] ? 'El tercero seleccionado está inactivo.' : 'El tercero seleccionado no existe.', "id {$id}, documento {$documento}");
                return $respuesta;
            }

            $contexto = ['id' => (int) $contrato['id_expediente'], 'id_contrato' => (int) $contrato['id_contrato']];

            $devuelto = $this->contractual->devolver(['id' => $id, 'motivo' => "Cambio de contratista a {$documento}: {$motivo}"]);
            if (!$devuelto->getSuccess()) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje($devuelto->getMensaje());
                $respuesta->setDatos([]);
                return $respuesta;
            }

            $valores = ['CC_CONTRATADO' => $documento];
            if ((string) $tercero['tipo'] !== '') {
                $valores['TIPO_IDENTIFICACION'] = (string) $tercero['tipo'];
            }

            $corregido = $this->emision->corregirDesdeContratacion($contexto + ['valores' => $valores, 'confirmar' => '1']);
            if (!$corregido->getSuccess()) {
                $this->emision->reenviarDesdeContratacion($contexto);
                $respuesta->setSuccess(false);
                $respuesta->setMensaje($corregido->getMensaje() . ' El contrato volvió a Contratación sin cambios.');
                $respuesta->setDatos([]);
                $this->logger->advertencia($this->modulo, 'cambiar', "No se cambió el contratista del contrato {$contrato['numero_contrato']} (id {$id}): " . $corregido->getMensaje());
                return $respuesta;
            }

            $reenviado = $this->emision->reenviarDesdeContratacion($contexto);
            if (!$reenviado->getSuccess()) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El contratista se cambió, pero el contrato no pudo volver a Contratación: ' . $reenviado->getMensaje() . ' Reenvíelo desde Precontratación.');
                $respuesta->setDatos([]);
                $this->logger->error($this->modulo, 'cambiar', "Contrato {$contrato['numero_contrato']} (id {$id}) cambiado a {$documento} pero sin reenviar: " . $reenviado->getMensaje());
                return $respuesta;
            }

            $regenerados = $this->contractual->regenerarPorCambioDeContratista($id);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Contratista cambiado y documentos regenerados.');
            $respuesta->setDatos(['regenerados' => $regenerados]);
            $this->logger->info($this->modulo, 'cambiar', "Cambió el contratista del contrato {$contrato['numero_contrato']} (id {$id}) de {$contrato['cc']} a {$documento}. Motivo: {$motivo}. Documentos regenerados: {$regenerados}.");
        } catch (Throwable $e) {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje($this->mensajeError);
            $respuesta->setDatos([]);
            $this->logger->error($this->modulo, 'cambiar', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        }

        return $respuesta;
    }

    private function rechazar(Respuesta $respuesta, string $mensaje, string $detalle): void
    {
        $respuesta->setSuccess(false);
        $respuesta->setMensaje($mensaje);
        $respuesta->setDatos([]);
        $this->logger->advertencia($this->modulo, 'cambiar', "{$mensaje} ({$detalle})");
    }
}
