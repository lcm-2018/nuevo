<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Modalidades\Manager;

use Config\Clases\Conexion;
use Config\Clases\Env;
use Config\Clases\Sesion;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Configuracion\Esquemas\Repositorio\EsquemasRepositorio;
use Src\Contratacion\Configuracion\Modalidades\Helper\ModalidadesHelper;
use Src\Contratacion\Configuracion\Modalidades\Repositorio\ModalidadesRepositorio;
use Throwable;

class ModalidadesManager
{
    /** @var string */
    private $modulo = 'Modalidades';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxPrefijo = 14;
    /** @var string */
    private $claveEnvPrefijo = 'MODALIDAD_PREFIJO';
    /** @var int */
    private $maxNombre = 150;
    /** @var int */
    private $maxCuantia = 100;
    /** @var string */
    private $formatoCodigo = '/^[A-Z0-9]+(-[A-Z0-9]+)*$/';
    /** @var string */
    private $mensajePrefijo = 'No está configurado el prefijo de las modalidades (MODALIDAD_PREFIJO en el archivo .env).';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ModalidadesRepositorio */
    private $repositorio;
    /** @var EsquemasRepositorio */
    private $esquemas;
    /** @var LogEventosManager */
    private $logger;
    /** @var ModalidadesHelper */
    private $helper;
    /** @var Env */
    private $env;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new ModalidadesRepositorio($conexion);
        $this->esquemas    = new EsquemasRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new ModalidadesHelper();
        $this->env         = new Env();
    }

    public function esquemas(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Esquemas consultados correctamente.');
            $respuesta->setDatos($this->esquemas->listarActivos((int) Sesion::IdVigencia()));
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'esquemas', $e);
        }

        return $respuesta;
    }

    public function listar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta);
            if ($contexto === null) {
                return $respuesta;
            }
            $idEsquema = (int) $contexto['id'];

            $puedeModificar = $this->tienePermiso(3);

            $filas = array_map(
                function (array $modalidad) use ($puedeModificar): array {
                    return $this->helper->filaTabla($modalidad, $puedeModificar);
                },
                $this->repositorio->listar($idEsquema)
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Modalidades consultadas correctamente.');
            $respuesta->setDatos($filas);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'listar', $e);
        }

        return $respuesta;
    }

    public function resumen(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta);
            if ($contexto === null) {
                return $respuesta;
            }
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Resumen consultado correctamente.');
            $respuesta->setDatos($this->repositorio->contarPorEstado((int) $contexto['id']));
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'resumen', $e);
        }

        return $respuesta;
    }

    public function obtener(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta);
            if ($contexto === null) {
                return $respuesta;
            }
            $modalidad = $this->repositorio->obtenerPorId((int) ($datos['id'] ?? 0), (int) $contexto['id']);

            if ($modalidad === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La modalidad no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Modalidad consultada correctamente.');
                $respuesta->setDatos($modalidad);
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
            $contexto = $this->contexto($datos, $respuesta);
            if ($contexto === null) {
                $this->logger->advertencia($this->modulo, 'guardar', $respuesta->getMensaje());
                return $respuesta;
            }
            $idEsquema = (int) $contexto['id'];
            $ambito    = $this->ambito($contexto);

            $modalidad = $this->normalizar($datos);

            $error = $this->validar($modalidad);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error, $ambito);
                return $respuesta;
            }

            $prefijo = $this->prefijo();
            if ($prefijo === null) {
                $this->rechazar($respuesta, 'guardar', $this->mensajePrefijo, $ambito);
                return $respuesta;
            }

            $creada = $this->repositorio->insertarConCodigo($modalidad, $idEsquema, $prefijo, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Modalidad registrada correctamente con el código {$creada['codigo']}.");
            $respuesta->setDatos($creada);
            $this->logger->info(
                $this->modulo,
                'guardar',
                "Creó la modalidad {$creada['id']} ({$creada['codigo']} - {$modalidad['nombre']}) en {$ambito}."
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
            $contexto = $this->contexto($datos, $respuesta);
            if ($contexto === null) {
                $this->logger->advertencia($this->modulo, 'actualizar', $respuesta->getMensaje());
                return $respuesta;
            }
            $idEsquema = (int) $contexto['id'];
            $id        = (int) ($datos['id'] ?? 0);
            $ambito    = "id {$id}, " . $this->ambito($contexto);
            $modalidad = $this->normalizar($datos);

            $actual = $this->repositorio->obtenerPorId($id, $idEsquema);
            if ($actual === null) {
                $this->rechazar($respuesta, 'actualizar', 'La modalidad no existe.', $ambito);
                return $respuesta;
            }

            if ((int) $actual['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'La modalidad está inactiva. Actívela para poder editarla.', $ambito);
                return $respuesta;
            }

            $error = $this->validar($modalidad);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, $ambito);
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $idEsquema, $modalidad, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en la modalidad.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Modalidad actualizada correctamente.');
            $this->logger->info(
                $this->modulo,
                'actualizar',
                "Actualizó la modalidad {$id} ({$actual['codigo']}): {$actual['nombre']} → {$modalidad['nombre']} ({$ambito})."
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
            $contexto = $this->contexto($datos, $respuesta);
            if ($contexto === null) {
                $this->logger->advertencia($this->modulo, 'cambiarEstado', $respuesta->getMensaje());
                return $respuesta;
            }
            $idEsquema = (int) $contexto['id'];
            $id        = (int) ($datos['id'] ?? 0);
            $estado    = (int) ($datos['estado'] ?? -1);
            $ambito    = "id {$id}, " . $this->ambito($contexto);

            if (!in_array($estado, [0, 1], true)) {
                $this->rechazar($respuesta, 'cambiarEstado', 'Estado no válido.', $ambito);
                return $respuesta;
            }

            $modalidad = $this->repositorio->obtenerPorId($id, $idEsquema);
            if ($modalidad === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'La modalidad no existe.', $ambito);
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $idEsquema, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La modalidad ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Modalidad activada correctamente.' : 'Modalidad inactivada correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " la modalidad {$modalidad['codigo']} ({$ambito})."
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

    private function contexto(array $datos, Respuesta $respuesta): ?array
    {
        $esquema = $this->esquemas->obtenerPorId((int) ($datos['id_esquema'] ?? 0));
        $mensaje = null;

        if ($esquema === null) {
            $mensaje = 'Seleccione un esquema.';
        } elseif ((int) $esquema['id_vigencia'] !== (int) Sesion::IdVigencia()) {
            $mensaje = 'El esquema no pertenece a la vigencia seleccionada.';
        } elseif ((int) $esquema['estado'] !== 1) {
            $mensaje = 'El esquema está inactivo. Actívelo para trabajar con sus modalidades.';
        }

        if ($mensaje !== null) {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje($mensaje);
            return null;
        }

        return $esquema;
    }

    private function ambito(array $esquema): string
    {
        return "esquema {$esquema['id']} ({$esquema['codigo']}), vigencia {$esquema['vigencia']}";
    }

    private function normalizar(array $datos): array
    {
        $aplica = filter_var($datos['aplica_limite_cuantia'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        $minima = trim((string) ($datos['cuantia_minima'] ?? ''));
        $maxima = trim((string) ($datos['cuantia_maxima'] ?? ''));

        return [
            'nombre'                => trim((string) ($datos['nombre'] ?? '')),
            'aplica_limite_cuantia' => $aplica,
            'cuantia_minima'        => $aplica === 1 && $minima !== '' ? $minima : null,
            'cuantia_maxima'        => $aplica === 1 && $maxima !== '' ? $maxima : null,
        ];
    }

    private function prefijo(): ?string
    {
        $prefijo = mb_strtoupper(trim($this->env->obtener($this->claveEnvPrefijo)));

        if ($prefijo === '' || mb_strlen($prefijo) > $this->maxPrefijo || !preg_match($this->formatoCodigo, $prefijo)) {
            return null;
        }

        return $prefijo;
    }

    private function validar(array $modalidad): ?string
    {
        if ($modalidad['nombre'] === '') {
            return 'El nombre de la modalidad es obligatorio.';
        }
        if (mb_strlen($modalidad['nombre']) > $this->maxNombre) {
            return 'El nombre no puede superar ' . $this->maxNombre . ' caracteres.';
        }

        if ($modalidad['aplica_limite_cuantia'] === 1) {
            if ($modalidad['cuantia_minima'] === null && $modalidad['cuantia_maxima'] === null) {
                return 'Si aplica límite de cuantía debe diligenciar el mínimo o el máximo.';
            }
            foreach (['cuantia_minima' => 'mínimo', 'cuantia_maxima' => 'máximo'] as $campo => $etiqueta) {
                if ($modalidad[$campo] !== null && mb_strlen($modalidad[$campo]) > $this->maxCuantia) {
                    return "El {$etiqueta} no puede superar " . $this->maxCuantia . ' caracteres.';
                }
            }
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
