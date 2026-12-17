<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Documentos\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Documentos\Helper\DocumentosHelper;
use Src\Contratacion\Configuracion\Documentos\Repositorio\DocumentosRepositorio;
use Src\Contratacion\Configuracion\Fases\Repositorio\FasesRepositorio;
use Throwable;

class DocumentosManager
{
    /** @var string */
    private $modulo = 'Documentos';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxNombre = 200;
    /** @var int */
    private $maxResponsable = 150;
    /** @var int */
    private $maxDescripcion = 500;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var DocumentosRepositorio */
    private $repositorio;
    /** @var FasesRepositorio */
    private $fases;
    /** @var LogEventosManager */
    private $logger;
    /** @var DocumentosHelper */
    private $helper;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new DocumentosRepositorio($conexion);
        $this->fases       = new FasesRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new DocumentosHelper();
    }

    public function catalogos(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Catálogos consultados correctamente.');
            $respuesta->setDatos([
                'fases'      => $this->fases->listarActivas(),
                'caracteres' => $this->helper->caracteres(),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'catalogos', $e);
        }

        return $respuesta;
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $puedeModificar = $this->tienePermiso(3);

            $filas = array_map(
                function (array $documento) use ($puedeModificar): array {
                    return $this->helper->filaTabla($documento, $puedeModificar);
                },
                $this->repositorio->listar((int) Sesion::IdVigencia())
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documentos consultados correctamente.');
            $respuesta->setDatos($filas);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'listar', $e);
        }

        return $respuesta;
    }

    public function usos(int $id): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $documento = $this->repositorio->obtenerPorId($id);
            if ($documento === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El documento no existe.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Uso del documento consultado correctamente.');
            $respuesta->setDatos([
                'documento' => (string) $documento['nombre'],
                'vigencia'  => (string) Sesion::Vigencia(),
                'usos'      => $this->helper->usos($this->repositorio->usos($id, (int) Sesion::IdVigencia())),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'usos', $e);
        }

        return $respuesta;
    }

    public function obtener(int $id): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $documento = $this->repositorio->obtenerPorId($id);

            if ($documento === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El documento no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Documento consultado correctamente.');
                $respuesta->setDatos($documento);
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
            $documento = $this->normalizar($datos);

            $error = $this->validar($documento);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error);
                return $respuesta;
            }

            if ($this->repositorio->existeNombreEnFase($documento['nombre'], $documento['id_fase'])) {
                $this->rechazar($respuesta, 'guardar', 'Ya existe un documento con ese nombre en la fase seleccionada.');
                return $respuesta;
            }

            $id = $this->repositorio->insertar($documento, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documento registrado correctamente.');
            $respuesta->setDatos(['id' => $id]);
            $this->logger->info($this->modulo, 'guardar', "Creó el documento {$id} ({$documento['nombre']}) en la fase {$documento['id_fase']}.");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
    }

    public function actualizar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id        = (int) ($datos['id'] ?? 0);
            $documento = $this->normalizar($datos);

            $actual = $this->repositorio->obtenerPorId($id);
            if ($actual === null) {
                $this->rechazar($respuesta, 'actualizar', 'El documento no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $actual['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'El documento está inactivo. Actívelo para poder editarlo.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar($documento);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if ($this->repositorio->existeNombreEnFase($documento['nombre'], $documento['id_fase'], $id)) {
                $this->rechazar($respuesta, 'actualizar', 'Ya existe otro documento con ese nombre en la fase seleccionada.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $documento, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en el documento.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documento actualizado correctamente.');
            $this->logger->info($this->modulo, 'actualizar', "Actualizó el documento {$id}: {$actual['nombre']} → {$documento['nombre']}.");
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

            $documento = $this->repositorio->obtenerPorId($id);
            if ($documento === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El documento no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El documento ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Documento activado correctamente.' : 'Documento inactivado correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " el documento {$id} ({$documento['nombre']})."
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
        $responsable = trim((string) ($datos['responsable'] ?? ''));
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));
        $caracter    = (string) ($datos['caracter'] ?? '');

        return [
            'id_fase'     => (int) ($datos['id_fase'] ?? 0),
            'orden'       => (int) ($datos['orden'] ?? 0),
            'nombre'      => trim((string) ($datos['nombre'] ?? '')),
            'responsable' => $responsable !== '' ? $responsable : null,
            'caracter'    => $caracter !== '' ? $caracter : null,
            'descripcion' => $descripcion !== '' ? $descripcion : null,
        ];
    }

    private function validar(array $documento): ?string
    {
        if ($documento['id_fase'] <= 0 || !$this->fases->estaActiva($documento['id_fase'])) {
            return 'Seleccione una fase activa.';
        }
        if ($documento['orden'] < 1 || $documento['orden'] > 9999) {
            return 'El orden debe ser un número entre 1 y 9999.';
        }
        if ($documento['nombre'] === '') {
            return 'El nombre del documento es obligatorio.';
        }
        if (mb_strlen($documento['nombre']) > $this->maxNombre) {
            return "El nombre no puede superar {$this->maxNombre} caracteres.";
        }
        if ($documento['responsable'] !== null && mb_strlen($documento['responsable']) > $this->maxResponsable) {
            return "El responsable no puede superar {$this->maxResponsable} caracteres.";
        }
        if ($documento['caracter'] !== null && !array_key_exists($documento['caracter'], $this->helper->caracteres())) {
            return 'El carácter seleccionado no es válido.';
        }
        if ($documento['descripcion'] !== null && mb_strlen($documento['descripcion']) > $this->maxDescripcion) {
            return "La descripción no puede superar {$this->maxDescripcion} caracteres.";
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
