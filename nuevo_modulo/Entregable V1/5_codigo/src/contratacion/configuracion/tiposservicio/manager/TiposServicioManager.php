<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\TiposServicio\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\TiposServicio\Repositorio\TiposServicioRepositorio;
use Throwable;

class TiposServicioManager
{
    /** @var string */
    private $modulo = 'Tipos de servicio';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxCodigo = 20;
    /** @var int */
    private $maxNombre = 100;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var TiposServicioRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new TiposServicioRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Tipos de servicio consultados correctamente.');
            $respuesta->setDatos([
                'tipos'          => $this->repositorio->listar(),
                'puedeModificar' => $this->tienePermiso(3),
                'puedeCrear'     => $this->tienePermiso(2),
            ]);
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
                $respuesta->setMensaje('El tipo de servicio no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Tipo de servicio consultado correctamente.');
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
            $codigo = $this->normalizarCodigo((string) ($datos['codigo'] ?? ''));
            $nombre = trim((string) ($datos['nombre'] ?? ''));

            $error = $this->validar($codigo, $nombre);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error);
                return $respuesta;
            }

            if ($this->repositorio->existeCodigo($codigo)) {
                $this->rechazar($respuesta, 'guardar', "Ya existe un tipo de servicio con el código {$codigo}.");
                return $respuesta;
            }

            $id = $this->repositorio->insertar($codigo, $nombre, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Tipo de servicio registrado correctamente.');
            $respuesta->setDatos(['id' => $id]);
            $this->logger->info($this->modulo, 'guardar', "Creó el tipo de servicio {$id} ({$codigo} - {$nombre}).");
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
            $codigo = $this->normalizarCodigo((string) ($datos['codigo'] ?? ''));
            $nombre = trim((string) ($datos['nombre'] ?? ''));

            $actual = $this->repositorio->obtenerPorId($id);
            if ($actual === null) {
                $this->rechazar($respuesta, 'actualizar', 'El tipo de servicio no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $actual['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'El tipo de servicio está inactivo. Actívelo para poder editarlo.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar($codigo, $nombre);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if ($this->repositorio->existeCodigo($codigo, $id)) {
                $this->rechazar($respuesta, 'actualizar', "Ya existe otro tipo de servicio con el código {$codigo}.", "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $codigo, $nombre, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en el tipo de servicio.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Tipo de servicio actualizado correctamente.');
            $this->logger->info(
                $this->modulo,
                'actualizar',
                "Actualizó el tipo de servicio {$id}: {$actual['codigo']} - {$actual['nombre']} → {$codigo} - {$nombre}."
            );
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
                $this->rechazar($respuesta, 'cambiarEstado', 'El tipo de servicio no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El tipo de servicio ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Tipo de servicio activado correctamente.' : 'Tipo de servicio inactivado correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " el tipo de servicio {$id} ({$tipo['codigo']})."
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'cambiarEstado', $e);
        }

        return $respuesta;
    }

    private function validar(string $codigo, string $nombre): ?string
    {
        if ($codigo === '') {
            return 'El código es obligatorio.';
        }
        if (mb_strlen($codigo) > $this->maxCodigo) {
            return 'El código no puede superar ' . $this->maxCodigo . ' caracteres.';
        }
        if ($nombre === '') {
            return 'El nombre es obligatorio.';
        }
        if (mb_strlen($nombre) > $this->maxNombre) {
            return 'El nombre no puede superar ' . $this->maxNombre . ' caracteres.';
        }

        return null;
    }

    private function normalizarCodigo(string $codigo): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/', '', $codigo));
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
