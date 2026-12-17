<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Categorias\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Categorias\Helper\CategoriasHelper;
use Src\Contratacion\Configuracion\Categorias\Repositorio\CategoriasRepositorio;
use Throwable;

class CategoriasManager
{
    /** @var string */
    private $modulo = 'Categorías de variables';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxNombre = 50;
    /** @var int */
    private $maxDescripcion = 200;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var CategoriasRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var CategoriasHelper */
    private $helper;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new CategoriasRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new CategoriasHelper();
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $puedeModificar = $this->tienePermiso(3);

            $filas = array_map(
                function (array $categoria) use ($puedeModificar): array {
                    return $this->helper->filaTabla($categoria, $puedeModificar);
                },
                $this->repositorio->listar()
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Categorías consultadas correctamente.');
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
            $categoria = $this->repositorio->obtenerPorId($id);

            if ($categoria === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La categoría no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Categoría consultada correctamente.');
                $respuesta->setDatos($categoria);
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
            list($nombre, $descripcion) = $this->normalizar($datos);

            $error = $this->validar($nombre, $descripcion);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error);
                return $respuesta;
            }

            if ($this->repositorio->existeNombre($nombre)) {
                $this->rechazar($respuesta, 'guardar', "Ya existe la categoría {$nombre}.");
                return $respuesta;
            }

            $id = $this->repositorio->insertar($nombre, $descripcion, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Categoría registrada correctamente.');
            $respuesta->setDatos(['id' => $id]);
            $this->logger->info($this->modulo, 'guardar', "Creó la categoría {$id} ({$nombre}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
    }

    public function actualizar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id                         = (int) ($datos['id'] ?? 0);
            list($nombre, $descripcion) = $this->normalizar($datos);

            $categoria = $this->repositorio->obtenerPorId($id);
            if ($categoria === null) {
                $this->rechazar($respuesta, 'actualizar', 'La categoría no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $categoria['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'La categoría está inactiva. Actívela para poder editarla.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar($nombre, $descripcion);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if ($this->repositorio->existeNombre($nombre, $id)) {
                $this->rechazar($respuesta, 'actualizar', "Ya existe otra categoría {$nombre}.", "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $nombre, $descripcion, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en la categoría.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Categoría actualizada correctamente.');
            $this->logger->info($this->modulo, 'actualizar', "Actualizó la categoría {$id}: {$categoria['nombre']} → {$nombre}.");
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

            $categoria = $this->repositorio->obtenerPorId($id);
            if ($categoria === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'La categoría no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La categoría ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Categoría activada correctamente.' : 'Categoría inactivada correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " la categoría {$id} ({$categoria['nombre']})."
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'cambiarEstado', $e);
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

    /**
     * @return array{0:string, 1:?string}
     */
    private function normalizar(array $datos): array
    {
        $nombre      = trim((string) preg_replace('/\s+/', ' ', (string) ($datos['nombre'] ?? '')));
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));

        return [$nombre, $descripcion !== '' ? $descripcion : null];
    }

    private function validar(string $nombre, ?string $descripcion): ?string
    {
        if ($nombre === '') {
            return 'El nombre es obligatorio.';
        }
        if (mb_strlen($nombre) > $this->maxNombre) {
            return 'El nombre no puede superar ' . $this->maxNombre . ' caracteres.';
        }
        if ($descripcion !== null && mb_strlen($descripcion) > $this->maxDescripcion) {
            return 'La descripción no puede superar ' . $this->maxDescripcion . ' caracteres.';
        }

        return null;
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
