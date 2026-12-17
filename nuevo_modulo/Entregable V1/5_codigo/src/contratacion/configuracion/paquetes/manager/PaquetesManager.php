<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Documentos\Repositorio\DocumentosRepositorio;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PaquetesHelper;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\PaquetesRepositorio;
use Throwable;

class PaquetesManager
{
    /** @var string */
    private $modulo = 'Paquetes documentales';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxRegla = 500;
    /** @var int */
    private $maxDocumentos = 200;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var PaquetesRepositorio */
    private $repositorio;
    /** @var ContextoModalidad */
    private $contexto;
    /** @var DocumentosRepositorio */
    private $documentos;
    /** @var LogEventosManager */
    private $logger;
    /** @var PaquetesHelper */
    private $helper;
    /** @var ArchivosHelper */
    private $archivos;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new PaquetesRepositorio($conexion);
        $this->contexto    = new ContextoModalidad($conexion);
        $this->documentos  = new DocumentosRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new PaquetesHelper();
        $this->archivos    = new ArchivosHelper();
    }

    public function obtener(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $modalidad = $this->contexto->resolver($datos, $respuesta);
            if ($modalidad === null) {
                return $respuesta;
            }

            $paquete = array_map(
                function (array $fila): array {
                    return $this->helper->itemPaquete($fila);
                },
                $this->repositorio->listarPorModalidad((int) $modalidad['id'])
            );

            $disponibles = array_map(
                function (array $fila): array {
                    return $this->helper->documentoDisponible($fila);
                },
                $this->documentos->listarActivos()
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Paquete documental consultado correctamente.');
            $respuesta->setDatos([
                'modalidad'     => $modalidad,
                'paquete'       => $paquete,
                'disponibles'   => $disponibles,
                'tipos'         => $this->helper->tipos(),
                'puedeEditar'   => (int) $modalidad['estado'] === 1 && $this->tienePermiso(3),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'obtener', $e);
        }

        return $respuesta;
    }

    public function guardar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $modalidad = $this->contexto->resolver($datos, $respuesta);
            if ($modalidad === null) {
                $this->logger->advertencia($this->modulo, 'guardar', $respuesta->getMensaje());
                return $respuesta;
            }

            $idModalidad = (int) $modalidad['id'];
            $ambito      = "modalidad {$idModalidad} ({$modalidad['codigo']})";

            if ((int) $modalidad['estado'] !== 1) {
                $this->rechazar($respuesta, 'guardar', 'La modalidad está inactiva. Actívela para configurar su paquete documental.', $ambito);
                return $respuesta;
            }

            $items = $this->normalizarItems($datos['documentos'] ?? []);
            if (is_string($items)) {
                $this->rechazar($respuesta, 'guardar', $items, $ambito);
                return $respuesta;
            }

            $permitidos = array_unique(array_merge(
                $this->documentos->idsActivos(array_column($items, 'id_documento')),
                $this->repositorio->idsDocumentos($idModalidad)
            ));
            foreach ($items as $item) {
                if (!in_array($item['id_documento'], $permitidos, true)) {
                    $this->rechazar($respuesta, 'guardar', 'Uno de los documentos no existe o está inactivo. Recargue la página e intente de nuevo.', $ambito);
                    return $respuesta;
                }
            }

            $archivos = $this->repositorio->reemplazar($idModalidad, $items, $this->idUsuario());
            $this->borrarArchivos($archivos);
            $eliminados = count($archivos['plantillas']);

            $obligatorios  = count(array_filter($items, function (array $item): bool {
                return $item['tipo'] === 'OBLIGATORIO';
            }));
            $condicionales = count($items) - $obligatorios;

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Paquete documental guardado correctamente.');
            $respuesta->setDatos(['obligatorios' => $obligatorios, 'condicionales' => $condicionales]);
            $this->logger->info(
                $this->modulo,
                'guardar',
                "Guardó el paquete de la {$ambito}: {$obligatorios} obligatorios, {$condicionales} condicionales"
                . ($eliminados > 0 ? ', ' . $eliminados . ' archivo(s) eliminado(s).' : '.')
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
    }

    /**
     * @param mixed $documentos
     * @return array|string
     */
    private function normalizarItems($documentos)
    {
        if (!is_array($documentos)) {
            return 'La lista de documentos no es válida.';
        }

        if (count($documentos) > $this->maxDocumentos) {
            return "El paquete no puede superar {$this->maxDocumentos} documentos.";
        }

        $tipos    = array_keys($this->helper->tipos());
        $items    = [];
        $vistos   = [];
        $contador = ['OBLIGATORIO' => 0, 'CONDICIONAL' => 0];

        foreach ($documentos as $documento) {
            $idDocumento = (int) ($documento['id_documento'] ?? 0);
            $tipo        = (string) ($documento['tipo'] ?? '');
            $regla       = trim((string) ($documento['regla'] ?? ''));

            if ($idDocumento <= 0) {
                return 'Hay un documento sin identificar en el paquete.';
            }
            if (isset($vistos[$idDocumento])) {
                return 'Un documento está repetido en el paquete.';
            }
            if (!in_array($tipo, $tipos, true)) {
                return 'El tipo de un documento no es válido.';
            }
            if (mb_strlen($regla) > $this->maxRegla) {
                return "Las observaciones de un documento no pueden superar {$this->maxRegla} caracteres.";
            }

            $vistos[$idDocumento] = true;
            $contador[$tipo]++;

            $items[] = [
                'id_documento' => $idDocumento,
                'tipo'         => $tipo,
                'orden'        => $contador[$tipo],
                'regla'        => $regla !== '' ? $regla : null,
            ];
        }

        return $items;
    }

    /**
     * @param array<string, string[]> $archivos
     */
    private function borrarArchivos(array $archivos): void
    {
        foreach ($archivos as $carpeta => $nombres) {
            foreach ($nombres as $archivo) {
                if (!$this->archivos->borrar((string) $carpeta, (string) $archivo)) {
                    $this->logger->advertencia($this->modulo, 'guardar', "No se pudo borrar el archivo {$carpeta}/{$archivo}.");
                }
            }
        }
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
