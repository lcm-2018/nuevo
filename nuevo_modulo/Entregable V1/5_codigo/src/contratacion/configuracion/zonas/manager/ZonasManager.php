<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Zonas\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\Zonas\Helper\ZonasHelper;
use Src\Contratacion\Configuracion\Zonas\Repositorio\ZonasRepositorio;
use Throwable;

class ZonasManager
{
    /** @var string */
    private $modulo = 'Zonas';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxCodigo = 20;
    /** @var int */
    private $maxDescripcion = 150;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ZonasRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var ZonasHelper */
    private $helper;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new ZonasRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new ZonasHelper();
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $puedeModificar = $this->tienePermiso(3);

            $filas = array_map(
                function (array $zona) use ($puedeModificar): array {
                    return $this->helper->filaTabla($zona, $puedeModificar);
                },
                $this->repositorio->listar()
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Zonas consultadas correctamente.');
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
            $zona = $this->repositorio->obtenerPorId($id);

            if ($zona === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La zona no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Zona consultada correctamente.');
                $respuesta->setDatos($zona);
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
            $codigo      = $this->normalizarCodigo((string) ($datos['codigo'] ?? ''));
            $descripcion = (string) ($datos['descripcion'] ?? '');

            $error = $this->validar($codigo, $descripcion);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error);
                return $respuesta;
            }

            if ($this->repositorio->existeCodigo($codigo)) {
                $this->rechazar($respuesta, 'guardar', "Ya existe una zona con el código {$codigo}.");
                return $respuesta;
            }

            $id = $this->repositorio->insertar($codigo, $descripcion, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Zona registrada correctamente.');
            $respuesta->setDatos(['id' => $id]);
            $this->logger->info($this->modulo, 'guardar', "Creó la zona {$id} ({$codigo} - {$descripcion}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
    }

    public function actualizar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id          = (int) ($datos['id'] ?? 0);
            $codigo      = $this->normalizarCodigo((string) ($datos['codigo'] ?? ''));
            $descripcion = (string) ($datos['descripcion'] ?? '');

            $zona = $this->repositorio->obtenerPorId($id);
            if ($zona === null) {
                $this->rechazar($respuesta, 'actualizar', 'La zona no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $zona['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'La zona está inactiva. Actívela para poder editarla.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar($codigo, $descripcion);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if ($this->repositorio->existeCodigo($codigo, $id)) {
                $this->rechazar($respuesta, 'actualizar', "Ya existe otra zona con el código {$codigo}.", "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $codigo, $descripcion, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en la zona.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Zona actualizada correctamente.');
            $this->logger->info(
                $this->modulo,
                'actualizar',
                "Actualizó la zona {$id}: {$zona['codigo']} - {$zona['descripcion']} → {$codigo} - {$descripcion}."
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

            $zona = $this->repositorio->obtenerPorId($id);
            if ($zona === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'La zona no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La zona ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Zona activada correctamente.' : 'Zona inactivada correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " la zona {$id} ({$zona['codigo']})."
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

    private function validar(string $codigo, string $descripcion): ?string
    {
        if ($codigo === '') {
            return 'El código es obligatorio.';
        }
        if (mb_strlen($codigo) > $this->maxCodigo) {
            return 'El código no puede superar ' . $this->maxCodigo . ' caracteres.';
        }
        if ($descripcion === '') {
            return 'La descripción es obligatoria.';
        }
        if (mb_strlen($descripcion) > $this->maxDescripcion) {
            return 'La descripción no puede superar ' . $this->maxDescripcion . ' caracteres.';
        }

        return null;
    }

    private function normalizarCodigo(string $codigo): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/', '', $codigo));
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
