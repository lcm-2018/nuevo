<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Variables\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Categorias\Repositorio\CategoriasRepositorio;
use Src\Contratacion\Configuracion\Variables\Helper\ReglasVariablesHelper;
use Src\Contratacion\Configuracion\Variables\Helper\VariablesHelper;
use Src\Contratacion\Configuracion\Variables\Repositorio\VariablesRepositorio;
use Throwable;

class VariablesManager
{
    /** @var string */
    private $modulo = 'Variables';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxTag = 60;
    /** @var int */
    private $maxDescripcion = 200;
    /** @var string */
    private $formatoTag = '/^[A-Z][A-Z0-9_]*$/';
    /** @var int */
    private $maxOpciones = 30;
    /** @var int */
    private $maxOpcion = 40;
    /** @var int */
    private $maxTextoOpciones = 500;
    /** @var string[] */
    private $tiposDato =['TEXTO', 'TEXTO_LARGO', 'NUMERO', 'FECHA'];
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var VariablesRepositorio */
    private $repositorio;
    /** @var CategoriasRepositorio */
    private $categorias;
    /** @var LogEventosManager */
    private $logger;
    /** @var VariablesHelper */
    private $helper;
    /** @var ReglasVariablesHelper */
    private $reglas;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new VariablesRepositorio($conexion);
        $this->categorias  = new CategoriasRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->helper      = new VariablesHelper();
        $this->reglas      = new ReglasVariablesHelper();
    }

    public function reglas(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Reglas consultadas correctamente.');
            $respuesta->setDatos([
                'automaticas' => $this->reglas->automaticas(),
                'calculadas'  => $this->reglas->calculadas(),
                'manuales'    => $this->repositorio->listarManualesActivas(),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'reglas', $e);
        }

        return $respuesta;
    }

    public function categorias(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Categorías consultadas correctamente.');
            $respuesta->setDatos($this->categorias->listarTodas());
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'categorias', $e);
        }

        return $respuesta;
    }

    public function listar(): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $puedeModificar = $this->tienePermiso(3);

            $filas = array_map(
                function (array $variable) use ($puedeModificar): array {
                    return $this->helper->filaTabla($variable, $puedeModificar);
                },
                $this->repositorio->listar()
            );

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Variables consultadas correctamente.');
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
            $variable = $this->repositorio->obtenerPorId($id);

            if ($variable === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La variable no existe.');
            } else {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Variable consultada correctamente.');
                $respuesta->setDatos($variable);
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
            $variable = $this->normalizar($datos);

            $error = $this->validar($variable);
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error);
                return $respuesta;
            }

            if ($this->repositorio->existeTag($variable['tag'])) {
                $this->rechazar($respuesta, 'guardar', "Ya existe la variable {{{$variable['tag']}}}.");
                return $respuesta;
            }

            $id = $this->repositorio->insertar($variable, $this->idUsuario());

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Variable registrada correctamente.');
            $respuesta->setDatos(['id' => $id]);
            $this->logger->info($this->modulo, 'guardar', "Creó la variable {$id} ({$variable['tag']}).");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardar', $e);
        }

        return $respuesta;
    }

    public function actualizar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id       = (int) ($datos['id'] ?? 0);
            $variable = $this->normalizar($datos);

            $actual = $this->repositorio->obtenerPorId($id);
            if ($actual === null) {
                $this->rechazar($respuesta, 'actualizar', 'La variable no existe.', "id {$id}");
                return $respuesta;
            }

            if ((int) $actual['estado'] !== 1) {
                $this->rechazar($respuesta, 'actualizar', 'La variable está inactiva. Actívela para poder editarla.', "id {$id}");
                return $respuesta;
            }

            $error = $this->validar($variable, (int) $actual['id_categoria']);
            if ($error !== null) {
                $this->rechazar($respuesta, 'actualizar', $error, "id {$id}");
                return $respuesta;
            }

            if ($this->repositorio->existeTag($variable['tag'], $id)) {
                $this->rechazar($respuesta, 'actualizar', "Ya existe otra variable {{{$variable['tag']}}}.", "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->actualizar($id, $variable, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No se realizaron cambios en la variable.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Variable actualizada correctamente.');
            $this->logger->info($this->modulo, 'actualizar', "Actualizó la variable {$id}: {$actual['tag']} → {$variable['tag']}.");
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

            $variable = $this->repositorio->obtenerPorId($id);
            if ($variable === null) {
                $this->rechazar($respuesta, 'cambiarEstado', 'La variable no existe.', "id {$id}");
                return $respuesta;
            }

            if (!$this->repositorio->cambiarEstado($id, $estado, $this->idUsuario())) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La variable ya tiene ese estado.');
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($estado === 1 ? 'Variable activada correctamente.' : 'Variable inactivada correctamente.');
            $this->logger->info(
                $this->modulo,
                'cambiarEstado',
                ($estado === 1 ? 'Activó' : 'Inactivó') . " la variable {$id} ({$variable['tag']})."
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
        $tag = mb_strtoupper(trim((string) ($datos['tag'] ?? '')));
        $tag = (string) preg_replace(['/^\{\{\s*/', '/\s*\}\}$/', '/\s+/'], ['', '', '_'], $tag);

        $origen = (string) ($datos['origen'] ?? 'MANUAL');
        $regla  = trim((string) ($datos['regla'] ?? ''));
        $fuente = mb_strtoupper(trim((string) ($datos['tag_origen'] ?? '')));

        return [
            'tag'          => $tag,
            'descripcion'  => trim((string) ($datos['descripcion'] ?? '')),
            'id_categoria' => (int) ($datos['id_categoria'] ?? 0),
            'origen'       => $origen,
            'ambito'       => in_array((string) ($datos['ambito'] ?? 'CONTRATO'), ['COMUN', 'CONTRATO'], true) ? (string) $datos['ambito'] : 'CONTRATO',
            'regla'        => $origen === 'MANUAL' || $regla === '' ? null : $regla,
            'tag_origen'   => $origen === 'CALCULADA' && $fuente !== '' ? $fuente : null,
            'opciones'     => $origen === 'MANUAL' ? $this->normalizarOpciones((string) ($datos['opciones'] ?? '')) : null,
            'tipo_dato'    => $origen === 'MANUAL' && in_array((string) ($datos['tipo_dato'] ?? ''), $this->tiposDato, true) ? (string) $datos['tipo_dato'] : 'TEXTO',
        ];
    }

    private function validar(array $variable, int $categoriaActual = 0): ?string
    {
        if ($variable['tag'] === '') {
            return 'El nombre de la variable es obligatorio.';
        }
        if (mb_strlen($variable['tag']) > $this->maxTag) {
            return "La variable no puede superar {$this->maxTag} caracteres.";
        }
        if (!preg_match($this->formatoTag, $variable['tag'])) {
            return 'La variable solo admite letras mayúsculas, números y guion bajo, y debe iniciar con letra (ej. NUMERO_CDP).';
        }
        if ($variable['descripcion'] === '') {
            return 'La descripción es obligatoria.';
        }
        if (mb_strlen($variable['descripcion']) > $this->maxDescripcion) {
            return "La descripción no puede superar {$this->maxDescripcion} caracteres.";
        }
        $idCategoria = $variable['id_categoria'];
        if ($idCategoria <= 0 || ($idCategoria !== $categoriaActual && !$this->categorias->estaActiva($idCategoria))) {
            return 'Seleccione una categoría válida.';
        }

        return $this->validarOrigen($variable);
    }

    private function validarOrigen(array $variable): ?string
    {
        if (!isset($this->reglas->origenes()[$variable['origen']])) {
            return 'El tipo de variable no es válido.';
        }

        if ($variable['origen'] === 'AUTOMATICA' && !isset($this->reglas->automaticas()[(string) $variable['regla']])) {
            return 'Seleccione de dónde toma el valor la variable automática.';
        }

        if ($variable['origen'] === 'CALCULADA') {
            if (!isset($this->reglas->calculadas()[(string) $variable['regla']])) {
                return 'Seleccione la regla de cálculo.';
            }
            if ($variable['tag_origen'] === null) {
                return 'Seleccione la variable de la que se calcula.';
            }
            if ($variable['tag_origen'] === $variable['tag']) {
                return 'Una variable no puede calcularse a partir de sí misma.';
            }
            $fuente = $this->repositorio->obtenerPorTag($variable['tag_origen']);
            if ($fuente === null || (int) $fuente['estado'] !== 1 || $fuente['origen'] !== 'MANUAL') {
                return 'La variable de origen debe existir, estar activa y ser manual.';
            }
            if ($this->repositorio->dependientes($variable['tag']) > 0) {
                return 'Otras variables se calculan a partir de esta; no puede ser calculada.';
            }
        }

        if ($variable['origen'] !== 'CALCULADA' && $this->repositorio->dependientes($variable['tag']) > 0 && $variable['origen'] !== 'MANUAL') {
            return 'Otras variables se calculan a partir de esta; debe seguir siendo manual.';
        }

        if ($variable['opciones'] !== null && $variable['tipo_dato'] !== 'TEXTO') {
            return 'La lista de opciones solo aplica a campos de tipo texto.';
        }

        if ($variable['origen'] === 'MANUAL' && $variable['opciones'] !== null) {
            $opciones = explode('|', $variable['opciones']);
            if (count($opciones) > $this->maxOpciones) {
                return "La lista admite hasta {$this->maxOpciones} opciones.";
            }
            foreach ($opciones as $opcion) {
                if (mb_strlen($opcion) > $this->maxOpcion) {
                    return "Cada opción admite hasta {$this->maxOpcion} caracteres.";
                }
            }
            if (mb_strlen($variable['opciones']) > $this->maxTextoOpciones) {
                return 'La lista de opciones es demasiado larga.';
            }
        }

        return null;
    }

    private function normalizarOpciones(string $texto): ?string
    {
        $partes = preg_split('/[|\r\n,;]+/', $texto) ?: [];
        $limpias = [];

        foreach ($partes as $parte) {
            $parte = trim(str_replace('"', '', $parte));
            if ($parte !== '' && !in_array($parte, $limpias, true)) {
                $limpias[] = $parte;
            }
        }

        return count($limpias) > 0 ? implode('|', $limpias) : null;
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
