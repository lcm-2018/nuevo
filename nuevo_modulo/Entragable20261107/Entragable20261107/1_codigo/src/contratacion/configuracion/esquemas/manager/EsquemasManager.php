<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Esquemas\Manager;

use Config\Clases\Conexion;
use Config\Clases\Env;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Esquemas\Helper\EsquemasHelper;
use Src\Contratacion\Configuracion\Esquemas\Repositorio\EsquemasRepositorio;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Throwable;

class EsquemasManager
{
    /** @var string */
    private $modulo = 'Esquemas';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxPrefijo = 14;
    /** @var string */
    private $claveEnvPrefijo = 'ESQUEMA_PREFIJO';
    /** @var int */
    private $maxNombre = 150;
    /** @var int */
    private $maxDescripcion = 500;
    /** @var string */
    private $formatoCodigo = '/^[A-Z0-9]+([-_][A-Z0-9]+)*$/';
    /** @var string */
    private $mensajePrefijo = 'No está configurado el prefijo de los esquemas (ESQUEMA_PREFIJO en el archivo .env).';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var EsquemasRepositorio */
    private $repositorio;
    /** @var LogEventosManager */
    private $logger;
    /** @var EsquemasHelper */
    private $helper;
    /** @var Env */
    private $env;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new EsquemasRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new EsquemasHelper();
        $this->env         = new Env();
    }

    public function catalogos(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Catálogos consultados correctamente.');
            $respuesta->setDatos([
                'vigencias' => $this->repositorio->vigencias(),
                'vigencia'  => (int) Sesion::IdVigencia(),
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
            $puedeCrear     = $this->tienePermiso(2);

            $filas = array_map(
                function (array $esquema) use ($puedeModificar, $puedeCrear): array {
                    return $this->helper->filaTabla($esquema, $puedeModificar, $puedeCrear);
                },
                $this->repositorio->listar((int) Sesion::IdVigencia())
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Esquemas consultados correctamente.');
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
            $esquema = $this->repositorio->obtenerPorId($id);

            if ($esquema === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El esquema no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Esquema consultado correctamente.');
                $respuesta->setDatos($esquema);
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
            $esquema    = $this->normalizar($datos);

            $error = $this->validarVigencia($idVigencia) ?? $this->validar($esquema);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error, "vigencia {$idVigencia}");
                return $respuesta;
            }

            $prefijo = $this->prefijo();
            if ($prefijo === null) {
                $this->rechazar($respuesta, 'guardar', $this->mensajePrefijo, "vigencia {$idVigencia}");
                return $respuesta;
            }

            $creado = $this->repositorio->insertarConCodigo($esquema, $idVigencia, $prefijo, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Esquema registrado correctamente con el código {$creado['codigo']}.");
            $respuesta->setDatos($creado);
            $this->logger->info($this->modulo, 'guardar', "Creó el esquema {$creado['id']} ({$creado['codigo']} - {$esquema['nombre']}) en la vigencia {$idVigencia}.");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
    }

    public function actualizar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id      = (int) ($datos['id'] ?? 0);
            $esquema = $this->normalizar($datos);

            $actual = $this->repositorio->obtenerPorId($id);
            if ($actual === null) {
                $this->rechazar($respuesta, 'actualizar', 'El esquema no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $actual['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'El esquema está inactivo. Actívelo para poder editarlo.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar($esquema);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $esquema, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en el esquema.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Esquema actualizado correctamente.');
            $this->logger->info(
                $this->modulo,
                'actualizar',
                "Actualizó el esquema {$id} ({$actual['codigo']}): {$actual['nombre']} → {$esquema['nombre']}."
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

            $esquema = $this->repositorio->obtenerPorId($id);
            if ($esquema === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'El esquema no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El esquema ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Esquema activado correctamente.' : 'Esquema inactivado correctamente.');
            $this->logger->info($this->modulo, 'cambiarEstado', ($estado === 1 ? 'Activó' : 'Inactivó') . " el esquema {$id} ({$esquema['codigo']}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'cambiarEstado', $e);
        }

        return $respuesta;
    }

    public function duplicar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $archivos  = new ArchivosHelper();
        $copiados  = [];

        try {
            $idOrigen   = (int) ($datos['id'] ?? 0);
            $idVigencia = (int) ($datos['id_vigencia'] ?? 0);
            $destino    = $this->normalizar($datos);

            $origen = $this->repositorio->obtenerPorId($idOrigen);
            if ($origen === null) {
                $this->rechazar($respuesta, 'duplicar', 'El esquema a duplicar no existe.', "id {$idOrigen}");
                return $respuesta;
            }

            $ambito = "origen {$idOrigen} ({$origen['codigo']}) → vigencia {$idVigencia}";
            $error  = $this->validarVigencia($idVigencia) ?? $this->validar($destino);
            if ($error !== null) {
                $this->rechazar($respuesta, 'duplicar', $error, $ambito);
                return $respuesta;
            }

            $prefijo = $this->prefijo();
            if ($prefijo === null) {
                $this->rechazar($respuesta, 'duplicar', $this->mensajePrefijo, $ambito);
                return $respuesta;
            }

            $conteo = $this->repositorio->duplicar(
                $idOrigen,
                array_merge($destino, ['id_vigencia' => $idVigencia]),
                $prefijo,
                $this->idUsuario(),
                function (string $archivo) use ($archivos): string {
                    return $archivos->copiar('plantillas', $archivo);
                },
                $copiados
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje(
                "Esquema duplicado con el código {$conteo['codigo']}: {$conteo['modalidades']} modalidad(es), {$conteo['documentos']} documento(s) de paquete, "
                . "{$conteo['variables']} variable(s) y {$conteo['plantillas']} plantilla(s)."
            );
            $respuesta->setDatos($conteo);
            $this->logger->info(
                $this->modulo,
                'duplicar',
                "Duplicó el esquema {$ambito} como {$conteo['id']} ({$conteo['codigo']}): {$conteo['modalidades']} modalidades, "
                . "{$conteo['documentos']} documentos, {$conteo['variables']} variables, {$conteo['plantillas']} plantillas."
            );
        } catch (Throwable $e) {
            foreach ($copiados as $copiado) {
                $archivos->borrar('plantillas', $copiado);
            }
            $this->fallo($respuesta, 'duplicar', $e);
        }

        return $respuesta;
    }

    private function validarVigencia(int $idVigencia): ?string
    {
        if ($idVigencia <= 0 || !$this->repositorio->existeVigencia($idVigencia)) {
            return 'Seleccione una vigencia válida.';
        }

        return null;
    }

    private function normalizar(array $datos): array
    {
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));

        return [
            'nombre'      => trim((string) ($datos['nombre'] ?? '')),
            'descripcion' => $descripcion !== '' ? $descripcion : null,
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

    private function validar(array $esquema): ?string
    {
        if ($esquema['nombre'] === '') {
            return 'El nombre del esquema es obligatorio.';
        }
        if (mb_strlen($esquema['nombre']) > $this->maxNombre) {
            return 'El nombre no puede superar ' . $this->maxNombre . ' caracteres.';
        }
        if ($esquema['descripcion'] !== null && mb_strlen($esquema['descripcion']) > $this->maxDescripcion) {
            return 'La descripción no puede superar ' . $this->maxDescripcion . ' caracteres.';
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
