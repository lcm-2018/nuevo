<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\PaquetesHelper;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\PaquetesRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteDocumentosRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientePlantillasRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientesRepositorio;
use Throwable;

class ExpedienteDocumentosManager
{
    /** @var string */
    private $modulo = 'Documentos del expediente';
    /** @var int */
    private $opcion = 5302;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedientesRepositorio */
    private $expedientes;
    /** @var ExpedienteDocumentosRepositorio */
    private $repositorio;
    /** @var ExpedientePlantillasRepositorio */
    private $copias;
    /** @var PaquetesRepositorio */
    private $paquetes;
    /** @var PaquetesHelper */
    private $helper;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->expedientes = new ExpedientesRepositorio($conexion);
        $this->repositorio = new ExpedienteDocumentosRepositorio($conexion);
        $this->copias      = new ExpedientePlantillasRepositorio($conexion);
        $this->paquetes    = new PaquetesRepositorio($conexion);
        $this->helper      = new PaquetesHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function documentos(int $id): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $expediente = $this->expedientes->obtenerPorId($id);
            if ($expediente === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El expediente no existe.');
                return $respuesta;
            }

            $idModalidad = (int) $expediente['id_modalidad'];
            $decisiones  = $this->repositorio->decisiones($id);
            $copias      = $this->copias->listar($id);
            $documentos  = [];

            foreach ($this->paquetes->listarPorModalidad($idModalidad, $this->repositorio->fasesPrecontratacion()) as $fila) {
                $item = $this->helper->itemPaquete($fila);
                if (!$item['activo']) {
                    continue;
                }

                $obligatorio = $item['tipo'] === 'OBLIGATORIO';
                $documentos[] = [
                    'id_documento' => $item['id_documento'],
                    'nombre'       => $item['nombre'],
                    'fase'         => $item['fase'],
                    'tipo'         => $item['tipo'],
                    'regla'        => $item['regla'],
                    'variables'    => $item['variables'],
                    'tiene_word'   => $item['plantilla'] !== '',
                    'es_copia'     => isset($copias['DOCUMENTO:' . $item['id_documento']]),
                    'aplica'     => $obligatorio ? true : (array_key_exists($item['id_documento'], $decisiones) ? $decisiones[$item['id_documento']] === 1 : null),
                ];
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documentos consultados correctamente.');
            $respuesta->setDatos([
                'documentos'  => $documentos,
                'puedeEditar' => $expediente['estado'] === 'BORRADOR' && $this->tienePermiso(3),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'documentos', $e);
        }

        return $respuesta;
    }

    public function guardar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id         = (int) ($datos['id'] ?? 0);
            $expediente = $this->expedientes->obtenerPorId($id);

            if ($expediente === null) {
                $this->rechazar($respuesta, 'guardar', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            if ($expediente['estado'] !== 'BORRADOR') {
                $this->rechazar($respuesta, 'guardar', 'Solo se pueden modificar los documentos de un expediente en borrador.', "id {$id}");
                return $respuesta;
            }

            $aplican = $datos['aplican'] ?? [];
            if (!is_array($aplican)) {
                $this->rechazar($respuesta, 'guardar', 'La lista de documentos no es válida.', "id {$id}");
                return $respuesta;
            }
            $aplican = array_map('intval', $aplican);

            $condicionales = [];
            foreach ($this->paquetes->listarPorModalidad((int) $expediente['id_modalidad'], $this->repositorio->fasesPrecontratacion()) as $fila) {
                $item = $this->helper->itemPaquete($fila);
                if ($item['activo'] && $item['tipo'] === 'CONDICIONAL') {
                    $condicionales[] = $item['id_documento'];
                }
            }

            if (count(array_diff($aplican, $condicionales)) > 0) {
                $this->rechazar($respuesta, 'guardar', 'Hay documentos que no son condicionales del paquete de la modalidad. Recargue e intente de nuevo.', "id {$id}");
                return $respuesta;
            }

            $decisiones = [];
            foreach ($condicionales as $idDocumento) {
                $decisiones[$idDocumento] = in_array($idDocumento, $aplican, true) ? 1 : 0;
            }

            $this->repositorio->guardarDecisiones($id, $decisiones, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documentos del expediente guardados correctamente.');
            $this->logger->info(
                $this->modulo,
                'guardar',
                "Definió los documentos del expediente {$id} ({$expediente['codigo']}): "
                . count($aplican) . ' de ' . count($condicionales) . ' condicionales aplican.'
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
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
