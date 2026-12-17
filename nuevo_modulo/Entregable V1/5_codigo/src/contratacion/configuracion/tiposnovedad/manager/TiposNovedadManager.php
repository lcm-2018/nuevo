<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposNovedad\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\TiposNovedad\Helper\TiposNovedadHelper;
use Src\Contratacion\Configuracion\TiposNovedad\Repositorio\TiposNovedadRepositorio;
use Src\Contratacion\Ejecucion\Novedades\Helper\ClaseNovedadHelper;
use Throwable;

class TiposNovedadManager
{
    /** @var string */
    private $modulo = 'Tipos de novedad';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxNombre = 120;
    /** @var int */
    private $maxDescripcion = 255;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var TiposNovedadRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var TiposNovedadHelper */
    private $helper;
    /** @var ClaseNovedadHelper */
    private $clases;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new TiposNovedadRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new TiposNovedadHelper();
        $this->clases      = new ClaseNovedadHelper();
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $puedeModificar = $this->tienePermiso(3);

            $filas = array_map(
                function (array $tipo) use ($puedeModificar): array {
                    return $this->helper->filaTabla($tipo, $puedeModificar);
                },
                $this->repositorio->listar()
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Tipos de novedad consultados correctamente.');
            $respuesta->setDatos($filas);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'listar', $e);
        }

        return $respuesta;
    }

    public function obtener(int $id): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $tipo = $this->repositorio->obtenerPorId($id);

            if ($tipo === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El tipo de novedad no existe.');
            } else {
                $tipo['tiene_novedades'] = $this->repositorio->tieneNovedades($id);
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Tipo de novedad consultado correctamente.');
                $respuesta->setDatos($tipo);
            }
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'obtener', $e);
        }

        return $respuesta;
    }

    public function catalogos(int $id): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $tipo = $id > 0 ? $this->repositorio->obtenerPorId($id) : null;

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documentos consultados correctamente.');
            $respuesta->setDatos([
                'documentos' => $this->repositorio->documentosDisponibles($tipo !== null ? (int) $tipo['id_documento'] : 0),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'catalogos', $e);
        }

        return $respuesta;
    }

    public function guardar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $campos = $this->campos($datos);

            $error = $this->validar($campos, 0);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error);
                return $respuesta;
            }

            $campos['codigo'] = $this->repositorio->siguienteCodigo();
            $campos['orden']  = $this->repositorio->siguienteOrden();

            $id = $this->repositorio->insertar($campos, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Tipo de novedad registrado correctamente.');
            $respuesta->setDatos(['id' => $id, 'codigo' => $campos['codigo']]);
            $this->logger->info($this->modulo, 'guardar', "Creó el tipo de novedad {$id} ({$campos['codigo']} - {$campos['nombre']}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
    }

    public function actualizar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id     = (int) ($datos['id'] ?? 0);
            $campos = $this->campos($datos);

            $tipo = $this->repositorio->obtenerPorId($id);
            if ($tipo === null) {
                $this->rechazar($respuesta, 'actualizar', 'El tipo de novedad no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $tipo['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'El tipo de novedad está inactivo. Actívelo para poder editarlo.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar($campos, $id);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if ($this->repositorio->tieneNovedades($id) && $this->cambiaConfiguracion($tipo, $campos)) {
                $this->rechazar(
                    $respuesta,
                    'actualizar',
                    'El tipo ya tiene novedades radicadas: solo se puede cambiar el nombre y la descripción.',
                    "id {$id}"
                );
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $campos, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en el tipo de novedad.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Tipo de novedad actualizado correctamente.');
            $this->logger->info($this->modulo, 'actualizar', "Actualizó el tipo de novedad {$id} ({$tipo['codigo']}): {$tipo['nombre']} → {$campos['nombre']}.");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'actualizar', $e);
        }

        return $respuesta;
    }

    public function cambiarEstado(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id     = (int) ($datos['id'] ?? 0);
            $estado = (int) ($datos['estado'] ?? -1);

            if (!in_array($estado, [0, 1], true)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'Estado no válido.', "id {$id}");
                return $respuesta;
            }

            $tipo = $this->repositorio->obtenerPorId($id);
            if ($tipo === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El tipo de novedad no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El tipo de novedad ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Tipo de novedad activado correctamente.' : 'Tipo de novedad inactivado correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " el tipo de novedad {$id} ({$tipo['codigo']})."
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'cambiarEstado', $e);
        }

        return $respuesta;
    }

    private function campos(array $datos): array
    {
        $clase   = trim((string) ($datos['clase'] ?? 'GENERAL'));
        $general = $clase === 'GENERAL';

        return [
            'clase'         => $clase,
            'nombre'        => trim((string) ($datos['nombre'] ?? '')),
            'descripcion'   => trim((string) ($datos['descripcion'] ?? '')),
            'id_documento'  => (int) ($datos['id_documento'] ?? 0),
            'pide_prorroga' => $general && !empty($datos['pide_prorroga']) ? 1 : 0,
            'pide_adicion'  => $general && !empty($datos['pide_adicion']) ? 1 : 0,
        ];
    }

    private function cambiaConfiguracion(array $tipo, array $campos): bool
    {
        return (int) $tipo['id_documento'] !== $campos['id_documento']
            || (string) $tipo['clase'] !== $campos['clase']
            || (int) $tipo['pide_prorroga'] !== $campos['pide_prorroga']
            || (int) $tipo['pide_adicion'] !== $campos['pide_adicion'];
    }

    private function validar(array $campos, int $excluirId): ?string
    {
        if ($campos['nombre'] === '') {
            return 'El nombre es obligatorio.';
        }
        if (mb_strlen($campos['nombre']) > $this->maxNombre) {
            return 'El nombre no puede superar ' . $this->maxNombre . ' caracteres.';
        }
        if (mb_strlen($campos['descripcion']) > $this->maxDescripcion) {
            return 'La descripción no puede superar ' . $this->maxDescripcion . ' caracteres.';
        }
        if (!$this->clases->esValida($campos['clase'])) {
            return 'Seleccione la clase de novedad.';
        }
        if ($campos['id_documento'] <= 0) {
            return 'Seleccione el documento de la Fase IV con el que se genera la minuta.';
        }
        if (!$this->repositorio->documentoValido($campos['id_documento'], $excluirId)) {
            return 'El documento no es válido: debe ser un documento activo de la Fase IV que no esté asignado a otro tipo.';
        }
        if ($this->repositorio->existeNombre($campos['nombre'], $excluirId)) {
            return 'Ya existe un tipo de novedad con ese nombre.';
        }

        return null;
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
