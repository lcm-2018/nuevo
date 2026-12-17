<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposCierre\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\TiposCierre\Helper\TiposCierreHelper;
use Src\Contratacion\Configuracion\TiposCierre\Repositorio\TiposCierreRepositorio;
use Throwable;

class TiposCierreManager
{
    /** @var string */
    private $modulo = 'Tipos de cierre';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxNombre = 80;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var TiposCierreRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var TiposCierreHelper */
    private $helper;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new TiposCierreRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new TiposCierreHelper();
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
            $respuesta->setMensaje('Tipos de cierre consultados correctamente.');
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
                $respuesta->setMensaje('El tipo de cierre no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Tipo de cierre consultado correctamente.');
                $respuesta->setDatos($tipo);
            }
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'obtener', $e);
        }

        return $respuesta;
    }

    public function guardar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $clase  = trim((string) ($datos['clase'] ?? ''));
            $nombre = trim((string) ($datos['nombre'] ?? ''));

            $error = $this->validar($clase, $nombre, 0);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error);
                return $respuesta;
            }

            $codigo = $this->helper->normalizarCodigo($nombre);
            if ($codigo === '') {
                $this->rechazar($respuesta, 'guardar', 'El nombre debe tener letras o números.');
                return $respuesta;
            }
            if ($this->repositorio->existeCodigo($clase, $codigo)) {
                $this->rechazar($respuesta, 'guardar', 'Ya existe un tipo de cierre con un nombre equivalente en esa clase.');
                return $respuesta;
            }

            $id = $this->repositorio->insertar([
                'clase'  => $clase,
                'codigo' => $codigo,
                'nombre' => $nombre,
                'orden'  => $this->repositorio->siguienteOrden($clase),
            ], $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Tipo de cierre registrado correctamente.');
            $respuesta->setDatos(['id' => $id, 'codigo' => $codigo]);
            $this->logger->info($this->modulo, 'guardar', "Creó el tipo de cierre {$id} ({$clase} - {$codigo}: {$nombre}).");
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
            $nombre = trim((string) ($datos['nombre'] ?? ''));

            $tipo = $this->repositorio->obtenerPorId($id);
            if ($tipo === null) {
                $this->rechazar($respuesta, 'actualizar', 'El tipo de cierre no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $tipo['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'El tipo de cierre está inactivo. Actívelo para poder editarlo.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar((string) $tipo['clase'], $nombre, $id);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $nombre, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en el tipo de cierre.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Tipo de cierre actualizado correctamente.');
            $this->logger->info($this->modulo, 'actualizar', "Actualizó el tipo de cierre {$id} ({$tipo['clase']} - {$tipo['codigo']}): {$tipo['nombre']} → {$nombre}.");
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
                $this->rechazar($respuesta, 'cambiarEstado', 'El tipo de cierre no existe.', "id {$id}");
                return $respuesta;
            }

            if ($estado === 0 && (int) $tipo['estado'] === 1 && $this->repositorio->activosDeClase((string) $tipo['clase']) <= 1) {
                $this->rechazar($respuesta, 'cambiarEstado', 'Debe quedar al menos un tipo de cierre activo en la clase ' . $this->helper->nombreClase((string) $tipo['clase']) . '.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El tipo de cierre ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Tipo de cierre activado correctamente.' : 'Tipo de cierre inactivado correctamente.');
            $this->logger->info($this->modulo, 'cambiarEstado', ($estado === 1 ? 'Activó' : 'Inactivó') . " el tipo de cierre {$id} ({$tipo['clase']} - {$tipo['codigo']}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'cambiarEstado', $e);
        }

        return $respuesta;
    }

    private function validar(string $clase, string $nombre, int $excluirId): ?string
    {
        if (!$this->helper->esClaseValida($clase)) {
            return 'Seleccione la clase: terminación o liquidación.';
        }
        if ($nombre === '') {
            return 'El nombre es obligatorio.';
        }
        if (mb_strlen($nombre) > $this->maxNombre) {
            return 'El nombre no puede superar ' . $this->maxNombre . ' caracteres.';
        }
        if ($this->repositorio->existeNombre($clase, $nombre, $excluirId)) {
            return 'Ya existe un tipo de cierre con ese nombre en esa clase.';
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
