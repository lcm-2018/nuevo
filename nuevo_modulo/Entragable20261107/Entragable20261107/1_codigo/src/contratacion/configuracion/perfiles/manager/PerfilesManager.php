<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Perfiles\Manager;

use Config\Clases\Conexion;
use Config\Clases\Env;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Perfiles\Helper\PerfilesHelper;
use Src\Contratacion\Configuracion\Perfiles\Repositorio\PerfilesRepositorio;
use Src\Contratacion\Configuracion\TiposServicio\Repositorio\TiposServicioRepositorio;
use Throwable;

class PerfilesManager
{
    /** @var string */
    private $modulo = 'Perfiles contractuales';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxPrefijo = 14;
    /** @var string */
    private $claveEnvPrefijo = 'PERFIL_PREFIJO';
    /** @var string */
    private $claveEnvBase = 'ESQUEMA_PREFIJO';
    /** @var string */
    private $formatoPrefijo = '/^[A-Z0-9]+(-[A-Z0-9]+)*$/';
    /** @var int */
    private $maxNombre = 150;
    /** @var int */
    private $maxObjeto = 1000;
    /** @var int */
    private $maxCodigoUnspsc = 10;
    /** @var int */
    private $minTerminoUnspsc = 3;
    /** @var int */
    private $maxTerminoUnspsc = 100;
    /** @var int */
    private $maxPalabrasUnspsc = 5;
    /** @var int */
    private $maxResultadosUnspsc = 20;
    /** @var string */
    private $mensajePrefijo = 'No están configurados los prefijos de los perfiles (ESQUEMA_PREFIJO y PERFIL_PREFIJO en el archivo .env).';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var PerfilesRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var PerfilesHelper */
    private $helper;
    /** @var TiposServicioRepositorio */
    private $tipos;
    /** @var Env */
    private $env;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new PerfilesRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new PerfilesHelper();
        $this->tipos       = new TiposServicioRepositorio($conexion);
        $this->env         = new Env();
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $puedeModificar = $this->tienePermiso(3);

            $filas = array_map(
                function (array $perfil) use ($puedeModificar): array {
                    return $this->helper->filaTabla($perfil, $puedeModificar);
                },
                $this->repositorio->listar((int) Sesion::IdVigencia())
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Perfiles consultados correctamente.');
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
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Catálogos consultados correctamente.');
            $respuesta->setDatos(['tipos' => $this->tipos->activos(), 'tiposFiltro' => $this->tipos->listar()]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'catalogos', $e);
        }

        return $respuesta;
    }

    public function buscarUnspsc(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $termino  = mb_substr(trim((string) ($datos['termino'] ?? '')), 0, $this->maxTerminoUnspsc);
            $palabras = array_slice(array_values(array_filter(preg_split('/\s+/', $termino) ?: [], 'strlen')), 0, $this->maxPalabrasUnspsc);

            $resultados = [];
            if (mb_strlen($termino) >= $this->minTerminoUnspsc) {
                foreach ($this->repositorio->buscarUnspsc($palabras, $this->maxResultadosUnspsc) as $fila) {
                    $codigo       = trim((string) $fila['codigo']);
                    $descripcion  = trim((string) $fila['descripcion']);
                    $resultados[] = ['id' => $codigo, 'text' => $codigo . ' - ' . $descripcion];
                }
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Búsqueda realizada correctamente.');
            $respuesta->setDatos($resultados);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'buscarUnspsc', $e);
        }

        return $respuesta;
    }

    public function obtener(int $id): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $perfil = $this->repositorio->obtenerPorId($id);

            if ($perfil === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El perfil no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Perfil consultado correctamente.');
                $respuesta->setDatos($perfil);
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
            $idVigencia = (int) Sesion::IdVigencia();
            $perfil     = $this->normalizar($datos);

            $error = $this->validar($perfil);
            if ($error === null) {
                $error = $this->completarUnspsc($perfil);
            }
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error, "vigencia {$idVigencia}");
                return $respuesta;
            }

            $prefijo = $this->prefijo();
            if ($prefijo === null) {
                $this->rechazar($respuesta, 'guardar', $this->mensajePrefijo, "vigencia {$idVigencia}");
                return $respuesta;
            }

            $creado = $this->repositorio->insertarConCodigo($idVigencia, $perfil, $prefijo, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Perfil registrado correctamente con el código {$creado['codigo']}.");
            $respuesta->setDatos($creado);
            $this->logger->info($this->modulo, 'guardar', "Creó el perfil {$creado['id']} ({$creado['codigo']} - {$perfil['nombre']}) en la vigencia {$idVigencia}.");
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
                $this->rechazar($respuesta, 'actualizar', 'El perfil no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $actual['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'El perfil está inactivo. Actívelo para poder editarlo.', "id {$id}");
                return $respuesta;
            }

            $perfil = $this->normalizar($datos);

            $error = $this->validar($perfil, (int) $actual['id_tipo_servicio']);
            if ($error === null) {
                $error = $this->completarUnspsc($perfil);
            }
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $perfil, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en el perfil.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Perfil actualizado correctamente.');
            $this->logger->info(
                $this->modulo,
                'actualizar',
                "Actualizó el perfil {$id} ({$actual['codigo']}): {$actual['nombre']} → {$perfil['nombre']}."
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'actualizar', $e);
        }

        return $respuesta;
    }

    public function uso(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id = (int) ($datos['id'] ?? 0);
            if ($this->repositorio->obtenerPorId($id) === null) {
                $this->rechazar($respuesta, 'uso', 'El perfil no existe.', "id {$id}");
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Uso del perfil consultado correctamente.');
            $respuesta->setDatos(['expedientes' => $this->repositorio->expedientesDelPerfil($id)]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'uso', $e);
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

            $perfil = $this->repositorio->obtenerPorId($id);
            if ($perfil === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El perfil no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El perfil ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Perfil activado correctamente.' : 'Perfil inactivado correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " el perfil {$id} ({$perfil['codigo']})."
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'cambiarEstado', $e);
        }

        return $respuesta;
    }

    private function normalizar(array $datos): array
    {
        return [
            'nombre'        => trim((string) ($datos['nombre'] ?? '')),
            'id_tipo_servicio' => (int) ($datos['id_tipo_servicio'] ?? 0),
            'objeto'        => trim((string) ($datos['objeto'] ?? '')),
            'codigo_unspsc' => (string) preg_replace('/\s+/', '', (string) ($datos['codigo_unspsc'] ?? '')),
            'descripcion_unspsc' => null,
        ];
    }

    private function completarUnspsc(array &$perfil): ?string
    {
        if ($perfil['codigo_unspsc'] === '') {
            return 'El código UNSPSC es obligatorio.';
        }
        if (mb_strlen($perfil['codigo_unspsc']) > $this->maxCodigoUnspsc) {
            return 'El código UNSPSC no es válido.';
        }

        $unspsc = $this->repositorio->obtenerUnspsc($perfil['codigo_unspsc']);
        if ($unspsc === null) {
            return 'El código UNSPSC no existe en el catálogo.';
        }

        $perfil['codigo_unspsc']      = trim((string) $unspsc['codigo']);
        $perfil['descripcion_unspsc'] = trim((string) $unspsc['descripcion']);

        return null;
    }

    private function prefijo(): ?string
    {
        $base    = mb_strtoupper(trim($this->env->obtener($this->claveEnvBase)));
        $propio  = mb_strtoupper(trim($this->env->obtener($this->claveEnvPrefijo)));
        $prefijo = $base . '-' . $propio;

        if ($base === '' || $propio === '' || mb_strlen($prefijo) > $this->maxPrefijo || !preg_match($this->formatoPrefijo, $prefijo)) {
            return null;
        }

        return $prefijo;
    }

    private function validar(array $perfil, int $tipoActual = 0): ?string
    {
        if ($perfil['nombre'] === '') {
            return 'El nombre del perfil es obligatorio.';
        }
        if (mb_strlen($perfil['nombre']) > $this->maxNombre) {
            return 'El nombre no puede superar ' . $this->maxNombre . ' caracteres.';
        }
        if ($perfil['id_tipo_servicio'] <= 0 || ($perfil['id_tipo_servicio'] !== $tipoActual && !$this->tipos->estaActivo($perfil['id_tipo_servicio']))) {
            return 'Seleccione un tipo de servicio válido.';
        }
        if (mb_strlen($perfil['objeto']) > $this->maxObjeto) {
            return 'Las observaciones no pueden superar ' . $this->maxObjeto . ' caracteres.';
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
