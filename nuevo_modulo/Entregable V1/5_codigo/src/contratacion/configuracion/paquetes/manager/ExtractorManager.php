<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\CambiosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PlantillasHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\TrazabilidadHelper;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\ExtractorRepositorio;
use Src\Contratacion\Configuracion\Categorias\Repositorio\CategoriasRepositorio;
use Src\Contratacion\Configuracion\Variables\Repositorio\VariablesRepositorio;
use Throwable;

class ExtractorManager
{
    /** @var string */
    private $modulo = 'Extractor de variables';
    /** @var int */
    private $opcion = 5301;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var int */
    private $maxVariables = 100;
    /** @var int */
    private $maxTag = 60;
    /** @var int */
    private $maxTexto = 1000;
    /** @var int */
    private $maxDescripcion = 200;
    /** @var int */
    private $maxHistorial = 200;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExtractorRepositorio */
    private $repositorio;
    /** @var VariablesRepositorio */
    private $variables;
    /** @var ContextoModalidad */
    private $contexto;
    /** @var LogEventosManager */
    private $logger;
    /** @var TrazabilidadHelper */
    private $trazabilidad;
    /** @var CambiosHelper */
    private $cambios;
    /** @var PlantillasHelper */
    private $helper;
    /** @var CategoriasRepositorio */
    private $categorias;
    /** @var string[] */
    private $tiposDato = ['TEXTO', 'TEXTO_LARGO', 'NUMERO', 'FECHA'];
    /** @var int */
    private $maxOpciones = 30;
    /** @var int */
    private $maxOpcion = 40;
    /** @var int */
    private $maxTextoOpciones = 500;

    public function __construct()
    {
        $conexion              = Conexion::getConexion();
        $this->repositorio     = new ExtractorRepositorio($conexion);
        $this->variables       = new VariablesRepositorio($conexion);
        $this->contexto        = new ContextoModalidad($conexion);
        $this->logger          = new LogEventosManager($conexion);
        $this->trazabilidad    = new TrazabilidadHelper($conexion);
        $this->cambios         = new CambiosHelper();
        $this->helper          = new PlantillasHelper();
        $this->categorias      = new CategoriasRepositorio($conexion);
    }

    public function obtener(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->item($datos, $respuesta, false);
            if ($contexto === null) {
                return $respuesta;
            }

            list($modalidad, $item) = $contexto;

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Extractor consultado correctamente.');
            $respuesta->setDatos(array_merge(
                $this->helper->extractor($item, $this->repositorio->variables((int) $item['id'])),
                [
                    'catalogo'    => $this->variables->listarActivas(),
                    'categorias'  => $this->categorias->listarActivas(),
                    'puedeEditar' => $modalidad['estado'] === 1 && $this->tienePermiso(3),
                ]
            ));
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'obtener', $e);
        }

        return $respuesta;
    }

    public function historial(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->item($datos, $respuesta, false);
            if ($contexto === null) {
                return $respuesta;
            }

            list($modalidad, $item) = $contexto;

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Historial consultado correctamente.');
            $respuesta->setDatos([
                'eventos' => $this->helper->historial(
                    $this->trazabilidad->documento((int) $modalidad['id'], (int) $item['id_documento'], $this->maxHistorial),
                    $this->tienePermiso(3)
                ),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'historial', $e);
        }

        return $respuesta;
    }

    public function guardarVariables(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->item($datos, $respuesta, true);
            if ($contexto === null) {
                $this->logger->advertencia($this->modulo, 'guardarVariables', $respuesta->getMensaje());
                return $respuesta;
            }

            list($modalidad, $item) = $contexto;
            $ambito = $this->ambito($modalidad, $item);

            $variables = $this->normalizarVariables($datos['variables'] ?? []);
            if (is_string($variables)) {
                $this->rechazar($respuesta, 'guardarVariables', $variables, $ambito);
                return $respuesta;
            }

            $estados = $this->repositorio->estadosCatalogo(array_column($variables, 'tag'));
            $nuevas  = [];
            foreach ($variables as $variable) {
                $tag = $variable['tag'];
                if (isset($estados[$tag]) && $estados[$tag] !== 1) {
                    $this->rechazar($respuesta, 'guardarVariables', "La variable {{{$tag}}} está inactiva en el catálogo. Actívela o use otro nombre.", $ambito);
                    return $respuesta;
                }
                if (!isset($estados[$tag])) {
                    $error = $this->validarNueva($variable);
                    if ($error !== null) {
                        $this->rechazar($respuesta, 'guardarVariables', $error, $ambito);
                        return $respuesta;
                    }
                    $formulario = $this->formularioDeNueva($variable);
                    if ($formulario['error'] !== null) {
                        $this->rechazar($respuesta, 'guardarVariables', $formulario['error'], $ambito);
                        return $respuesta;
                    }
                    $nuevas[] = ['tag' => $tag, 'descripcion' => $variable['descripcion'], 'id_categoria' => $variable['id_categoria'], 'tipo_dato' => $formulario['tipo_dato'], 'opciones' => $formulario['opciones']];
                }
            }

            $antes = $this->cambios->mapa($this->repositorio->variables((int) $item['id']), 'texto_ejemplo');
            $this->repositorio->guardarVariables((int) $item['id'], $variables, $nuevas, $this->idUsuario());
            $despues   = $this->cambios->mapa($variables, 'texto');
            $agregadas = array_diff(array_keys($despues), array_keys($antes));
            $quitadas  = array_diff(array_keys($antes), array_keys($despues));

            $respuesta->setSuccess(true);
            $respuesta->setMensaje(
                count($nuevas) > 0
                    ? 'Variables guardadas. ' . count($nuevas) . ' variable(s) nueva(s) agregada(s) al catálogo.'
                    : 'Variables guardadas correctamente.'
            );
            $respuesta->setDatos(['total' => count($variables), 'nuevas' => count($nuevas)]);
            $this->logger->info(
                $this->modulo,
                'guardarVariables',
                'Guardó ' . count($variables) . " variable(s) en {$ambito}"
                . (count($nuevas) > 0 ? '; nuevas en catálogo: ' . implode(', ', array_column($nuevas, 'tag')) . '.' : '.')
            );
            $this->trazabilidad->registrarDocumento(
                $modalidad,
                $item,
                'guardarVariables',
                'Guardó ' . count($variables) . ' variable(s)'
                . (count($agregadas) > 0 ? '; agregó: ' . implode(', ', $agregadas) : '')
                . (count($quitadas) > 0 ? '; quitó: ' . implode(', ', $quitadas) : '')
                . (count($nuevas) > 0 ? '; nuevas en catálogo: ' . implode(', ', array_column($nuevas, 'tag')) : '')
                . '.',
                $this->cambios->variables($antes, $despues)
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'guardarVariables', $e);
        }

        return $respuesta;
    }

    /**
     * @param mixed $variables
     * @return array|string
     */
    private function normalizarVariables($variables)
    {
        if (!is_array($variables)) {
            return 'La lista de variables no es válida.';
        }
        if (count($variables) > $this->maxVariables) {
            return "Un documento no puede aportar más de {$this->maxVariables} variables.";
        }

        $lista  = [];
        $vistos = [];

        foreach ($variables as $variable) {
            if (!is_array($variable)) {
                return 'La lista de variables no es válida.';
            }

            $tag   = mb_strtoupper(trim(str_replace(['{', '}'], '', (string) ($variable['tag'] ?? ''))));
            $texto = trim((string) ($variable['texto'] ?? ''));

            if ($tag === '') {
                return 'Hay una variable sin nombre.';
            }
            if (mb_strlen($tag) > $this->maxTag || !$this->helper->tagValido($tag)) {
                return "El nombre {{{$tag}}} no es válido: use mayúsculas, números y guion bajo, iniciando con letra (máx. {$this->maxTag}).";
            }
            if (isset($vistos[$tag])) {
                return "La variable {{{$tag}}} está repetida en el documento.";
            }
            if (mb_strlen($texto) > $this->maxTexto) {
                return "El texto de ejemplo de {{{$tag}}} no puede superar {$this->maxTexto} caracteres.";
            }

            $vistos[$tag] = true;
            $lista[]      = [
                'tag'          => $tag,
                'texto'        => $texto !== '' ? $texto : null,
                'descripcion'  => trim((string) ($variable['descripcion'] ?? '')),
                'id_categoria' =>(int) ($variable['id_categoria'] ?? 0),
                'tipo_dato'    => trim((string) ($variable['tipo_dato'] ?? 'TEXTO')),
                'opciones'     => trim((string) ($variable['opciones'] ?? '')),
            ];
        }

        return $lista;
    }

    private function formularioDeNueva(array $variable): array
    {
        $categoria    = $this->categorias->obtenerPorId((int) $variable['id_categoria']);
        $esFormulario = $categoria !== null && mb_strtolower(trim((string) $categoria['nombre'])) === 'formulario';
        if (!$esFormulario) {
            return ['tipo_dato' => 'TEXTO', 'opciones' => null, 'error' => null];
        }

        $tag  = $variable['tag'];
        $tipo = $variable['tipo_dato'] === '' ? 'TEXTO' : $variable['tipo_dato'];
        if (!in_array($tipo, $this->tiposDato, true)) {
            return ['tipo_dato' => 'TEXTO', 'opciones' => null, 'error' => "Seleccione el tipo de campo de la variable nueva {{{$tag}}}."];
        }

        $opciones = null;
        if ($tipo === 'TEXTO') {
            $limpias = [];
            foreach ((preg_split('/[|\r\n,;]+/', (string) $variable['opciones']) ?: []) as $parte) {
                $parte = trim(str_replace('"', '', $parte));
                if ($parte !== '' && !in_array($parte, $limpias, true)) {
                    $limpias[] = $parte;
                }
            }
            if (count($limpias) > $this->maxOpciones) {
                return ['tipo_dato' => $tipo, 'opciones' => null, 'error' => "La lista de {{{$tag}}} admite hasta {$this->maxOpciones} opciones."];
            }
            foreach ($limpias as $opcion) {
                if (mb_strlen($opcion) > $this->maxOpcion) {
                    return ['tipo_dato' => $tipo, 'opciones' => null, 'error' => "Cada opción de {{{$tag}}} admite hasta {$this->maxOpcion} caracteres."];
                }
            }
            $opciones = count($limpias) > 0 ? implode('|', $limpias) : null;
            if ($opciones !== null && mb_strlen($opciones) > $this->maxTextoOpciones) {
                return ['tipo_dato' => $tipo, 'opciones' => null, 'error' => "La lista de opciones de {{{$tag}}} es demasiado larga."];
            }
        }

        return ['tipo_dato' => $tipo, 'opciones' => $opciones, 'error' => null];
    }

    private function validarNueva(array $variable): ?string
    {
        $tag = $variable['tag'];

        if ($variable['id_categoria'] <= 0 || !$this->categorias->estaActiva($variable['id_categoria'])) {
            return "Seleccione la categoría de la variable nueva {{{$tag}}}.";
        }
        if ($variable['descripcion'] === '') {
            return "Escriba la descripción de la variable nueva {{{$tag}}}.";
        }
        if (mb_strlen($variable['descripcion']) > $this->maxDescripcion) {
            return "La descripción de {{{$tag}}} no puede superar {$this->maxDescripcion} caracteres.";
        }

        return null;
    }

    /**
     * @return array|null
     */
    private function item(array $datos, Respuesta $respuesta, bool $edicion): ?array
    {
        $modalidad = $this->contexto->resolver($datos, $respuesta);
        if ($modalidad === null) {
            return null;
        }

        if ($edicion && $modalidad['estado'] !== 1) {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje('La modalidad está inactiva. Actívela para modificar el extractor.');
            return null;
        }

        $item = $this->repositorio->obtenerItem($modalidad['id'], (int) ($datos['id_documento'] ?? 0));
        if ($item === null) {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje('El documento no está guardado en el paquete. Guarde la configuración e intente de nuevo.');
            return null;
        }

        return [$modalidad, $item];
    }

    private function ambito(array $modalidad, array $item): string
    {
        return "documento {$item['id_documento']} ({$item['documento']}) de la modalidad {$modalidad['id']} ({$modalidad['codigo']})";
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
