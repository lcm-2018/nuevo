<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Precontratacion\Expedientes\Helper\ExpedientesHelper;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientesRepositorio;
use Throwable;

class ExpedientesManager
{
    /** @var string */
    private $modulo = 'Expedientes de contratación';
    /** @var int */
    private $opcion = 5302;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxMotivo = 500;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedientesRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var ExpedientesHelper */
    private $helper;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new ExpedientesRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new ExpedientesHelper();
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $puedeModificar = $this->tienePermiso(3);
            $puedeAnular    = $this->tienePermiso(5);

            $filas = array_map(
                function (array $expediente) use ($puedeModificar, $puedeAnular): array {
                    return $this->helper->filaTabla($expediente, $puedeModificar, $puedeAnular);
                },
                $this->repositorio->listar((int) Sesion::IdVigencia())
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Expedientes consultados correctamente.');
            $respuesta->setDatos($filas);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'listar', $e);
        }

        return $respuesta;
    }

    public function catalogos(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $idVigencia = (int) Sesion::IdVigencia();

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Catálogos consultados correctamente.');
            $respuesta->setDatos([
                'vigencia'    => (string) Sesion::Vigencia(),
                'estados'     => $this->helper->estados(),
                'esquemas'    => $this->repositorio->esquemasActivos($idVigencia),
                'modalidades' => $this->repositorio->modalidadesActivas($idVigencia),
                'perfiles'    => $this->repositorio->perfilesActivos($idVigencia),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'catalogos', $e);
        }

        return $respuesta;
    }

    public function obtener(int $id): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $expediente = $this->repositorio->obtenerPorId($id);

            if ($expediente === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El expediente no existe.');
                return $respuesta;
            }

            $expediente['puedeEditar'] = $expediente['estado'] === 'BORRADOR' && $this->tienePermiso(3);
            $expediente['puedeAnular'] = $expediente['estado'] === 'BORRADOR' && $this->tienePermiso(5);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Expediente consultado correctamente.');
            $respuesta->setDatos($expediente);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'obtener', $e);
        }

        return $respuesta;
    }

    public function guardar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $idVigencia = (int) Sesion::IdVigencia();
            $anio       = (int) Sesion::Vigencia();
            $idEsquema  = (int) ($datos['id_esquema'] ?? 0);

            $esquema = $this->repositorio->esquemaActivo($idEsquema, $idVigencia);
            if ($esquema === null) {
                $this->rechazar($respuesta, 'guardar', 'Seleccione un esquema activo de la vigencia.', "vigencia {$idVigencia}");
                return $respuesta;
            }

            $parametros = $this->validarParametros($datos, $idVigencia, $idEsquema);
            if (is_string($parametros)) {
                $this->rechazar($respuesta, 'guardar', $parametros, "vigencia {$idVigencia}");
                return $respuesta;
            }

            $creado = $this->repositorio->insertar(
                array_merge($parametros, ['id_vigencia' => $idVigencia, 'id_esquema' => $idEsquema]),
                function (int $consecutivo) use ($anio, $esquema): string {
                    return $this->helper->codigo($anio, (string) $esquema['codigo'], $consecutivo);
                },
                $this->idUsuario()
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Expediente {$creado['codigo']} creado en borrador.");
            $respuesta->setDatos($creado);
            $this->logger->info(
                $this->modulo,
                'guardar',
                "Creó el expediente {$creado['id']} ({$creado['codigo']}): esquema {$idEsquema}, modalidad {$parametros['id_modalidad']}, perfil {$parametros['id_perfil']}."
            );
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
            $actual = $this->repositorio->obtenerPorId($id);

            if ($actual === null) {
                $this->rechazar($respuesta, 'actualizar', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            if ($actual['estado'] !== 'BORRADOR') {
                $this->rechazar($respuesta, 'actualizar', 'Solo se pueden modificar los expedientes en borrador.', "id {$id}");
                return $respuesta;
            }

            $parametros = $this->validarParametros($datos, (int) $actual['id_vigencia'], (int) $actual['id_esquema']);
            if (is_string($parametros)) {
                $this->rechazar($respuesta, 'actualizar', $parametros, "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $parametros, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en el expediente.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Parámetros del expediente guardados correctamente.');
            $this->logger->info(
                $this->modulo,
                'actualizar',
                "Actualizó el expediente {$id} ({$actual['codigo']}): modalidad {$actual['id_modalidad']} → {$parametros['id_modalidad']}, "
                . "perfil {$actual['id_perfil']} → {$parametros['id_perfil']}."
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'actualizar', $e);
        }

        return $respuesta;
    }

    public function anular(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id     = (int) ($datos['id'] ?? 0);
            $motivo = trim((string) ($datos['motivo'] ?? ''));

            if ($motivo === '') {
                $this->rechazar($respuesta, 'anular', 'El motivo de la anulación es obligatorio.', "id {$id}");
                return $respuesta;
            }
            if (mb_strlen($motivo) > $this->maxMotivo) {
                $this->rechazar($respuesta, 'anular', 'El motivo no puede superar ' . $this->maxMotivo . ' caracteres.', "id {$id}");
                return $respuesta;
            }

            $expediente = $this->repositorio->obtenerPorId($id);
            if ($expediente === null) {
                $this->rechazar($respuesta, 'anular', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            if ($expediente['estado'] !== 'BORRADOR') {
                $this->rechazar($respuesta, 'anular', 'Solo se pueden anular los expedientes en borrador.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->anular($id, $motivo, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No fue posible anular el expediente.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Expediente {$expediente['codigo']} anulado correctamente.");
            $this->logger->info($this->modulo, 'anular', "Anuló el expediente {$id} ({$expediente['codigo']}): {$motivo}");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'anular', $e);
        }

        return $respuesta;
    }

    /**
     * @return array|string
     */
    private function validarParametros(array $datos, int $idVigencia, int $idEsquema)
    {
        $idModalidad = (int) ($datos['id_modalidad'] ?? 0);
        $idPerfil    = (int) ($datos['id_perfil'] ?? 0);

        if ($idModalidad <= 0 || !$this->repositorio->modalidadActiva($idModalidad, $idEsquema)) {
            return 'Seleccione una modalidad activa del esquema.';
        }
        if ($idPerfil <= 0 || !$this->repositorio->perfilActivo($idPerfil, $idVigencia)) {
            return 'Seleccione un perfil activo de la vigencia.';
        }

        return ['id_modalidad' => $idModalidad, 'id_perfil' => $idPerfil];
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
