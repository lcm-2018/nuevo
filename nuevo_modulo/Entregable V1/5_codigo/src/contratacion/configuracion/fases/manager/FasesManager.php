<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Fases\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Fases\Helper\FasesHelper;
use Src\Contratacion\Configuracion\Fases\Repositorio\FasesRepositorio;
use Throwable;

class FasesManager
{
    /** @var string */
    private $modulo = 'Fases';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxCodigo = 10;
    /** @var int */
    private $maxNombre = 150;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var FasesRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var FasesHelper */
    private $helper;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new FasesRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new FasesHelper();
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $puedeModificar = $this->tienePermiso(3);

            $filas = array_map(
                function (array $fase) use ($puedeModificar): array {
                    return $this->helper->filaTabla($fase, $puedeModificar);
                },
                $this->repositorio->listar((int) Sesion::IdVigencia())
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Fases consultadas correctamente.');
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
            $fase = $this->repositorio->obtenerPorId($id);

            if ($fase === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La fase no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Fase consultada correctamente.');
                $respuesta->setDatos($fase);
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
            $fase = $this->normalizar($datos);

            $error = $this->validar($fase);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error);
                return $respuesta;
            }

            if ($this->repositorio->existeCodigo($fase['codigo'])) {
                $this->rechazar($respuesta, 'guardar', "Ya existe una fase con el código {$fase['codigo']}.");
                return $respuesta;
            }

            $id = $this->repositorio->insertar($fase, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Fase registrada correctamente.');
            $respuesta->setDatos(['id' => $id]);
            $this->logger->info($this->modulo, 'guardar', "Creó la fase {$id} ({$fase['codigo']} - {$fase['nombre']}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
    }

    public function actualizar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id   = (int) ($datos['id'] ?? 0);
            $fase = $this->normalizar($datos);

            $actual = $this->repositorio->obtenerPorId($id);
            if ($actual === null) {
                $this->rechazar($respuesta, 'actualizar', 'La fase no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $actual['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'La fase está inactiva. Actívela para poder editarla.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar($fase);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if ($this->repositorio->existeCodigo($fase['codigo'], $id)) {
                $this->rechazar($respuesta, 'actualizar', "Ya existe otra fase con el código {$fase['codigo']}.", "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $fase, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en la fase.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Fase actualizada correctamente.');
            $this->logger->info(
                $this->modulo,
                'actualizar',
                "Actualizó la fase {$id}: {$actual['codigo']} - {$actual['nombre']} → {$fase['codigo']} - {$fase['nombre']}."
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

            $fase = $this->repositorio->obtenerPorId($id);
            if ($fase === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'La fase no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La fase ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Fase activada correctamente.' : 'Fase inactivada correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " la fase {$id} ({$fase['codigo']})."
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

    private function normalizar(array $datos): array
    {
        return [
            'codigo' => mb_strtoupper((string) preg_replace('/\s+/', '', (string) ($datos['codigo'] ?? ''))),
            'nombre' => trim((string) ($datos['nombre'] ?? '')),
            'orden'  => (int) ($datos['orden'] ?? 0),
        ];
    }

    private function validar(array $fase): ?string
    {
        if ($fase['codigo'] === '') {
            return 'El código de la fase es obligatorio.';
        }
        if (mb_strlen($fase['codigo']) > $this->maxCodigo) {
            return "El código no puede superar {$this->maxCodigo} caracteres.";
        }
        if ($fase['nombre'] === '') {
            return 'El nombre de la fase es obligatorio.';
        }
        if (mb_strlen($fase['nombre']) > $this->maxNombre) {
            return "El nombre no puede superar {$this->maxNombre} caracteres.";
        }
        if ($fase['orden'] < 1 || $fase['orden'] > 255) {
            return 'El orden debe ser un número entre 1 y 255.';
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
