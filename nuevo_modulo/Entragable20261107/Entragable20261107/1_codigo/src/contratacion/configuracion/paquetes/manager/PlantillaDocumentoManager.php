<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\CambiosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PlantillasHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PlantillaWordHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\TrazabilidadHelper;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\ExtractorRepositorio;
use Throwable;

class PlantillaDocumentoManager
{
    /** @var string */
    private $modulo = 'Plantilla de documento';
    /** @var string */
    private $carpeta = 'plantillas';
    /** @var int */
    private $maxCambios = 2000;
    /** @var int */
    private $maxParrafo = 20000;
    /** @var string */
    private $tipoWord = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExtractorRepositorio */
    private $repositorio;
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
    /** @var PlantillaWordHelper */
    private $word;
    /** @var ArchivosHelper */
    private $archivos;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new ExtractorRepositorio($conexion);
        $this->contexto    = new ContextoModalidad($conexion);
        $this->logger      = new LogEventosManager($conexion);
        $this->trazabilidad = new TrazabilidadHelper($conexion);
        $this->cambios      = new CambiosHelper();
        $this->helper      = new PlantillasHelper();
        $this->word        = new PlantillaWordHelper();
        $this->archivos    = new ArchivosHelper();
    }

    public function contenido(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $item = $this->itemConArchivo($datos, $respuesta, 'contenido');
            if ($item === null) {
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Plantilla consultada correctamente.');
            $respuesta->setDatos(['contenido' => base64_encode((string) file_get_contents($this->archivos->ruta($this->carpeta, (string) $item['plantilla_archivo'])))]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'contenido', $e);
        }

        return $respuesta;
    }

    public function subirWord(array $datos, array $archivo): Respuesta
    {
        $respuesta = new Respuesta();
        $nuevo     = '';

        try {
            $contexto = $this->item($datos, $respuesta, 'subirWord', true);
            if ($contexto === null) {
                return $respuesta;
            }

            list($modalidad, $item) = $contexto;
            $ambito = $this->ambito($modalidad, $item);
            $error  = $this->archivos->validar($archivo, ['docx']);
            if ($error !== null) {
                $this->rechazar($respuesta, 'subirWord', $error, $ambito);
                return $respuesta;
            }

            $nombre = $this->archivos->nombreOriginal((string) $archivo['name']);
            $nuevo  = $this->archivos->guardar((string) $archivo['tmp_name'], $this->carpeta, 'docx');
            $this->repositorio->guardarPlantilla((int) $item['id'], $nombre, $nuevo, $this->idUsuario());
            $nuevo = '';

            $anterior = (string) ($item['plantilla_archivo'] ?? '');
            if ($anterior !== '' && !$this->archivos->borrar($this->carpeta, $anterior)) {
                $this->logger->advertencia($this->modulo, 'subirWord', "No se pudo borrar el archivo anterior {$anterior}.");
            }

            $guardado = $this->repositorio->obtenerItem($modalidad['id'], (int) $item['id_documento']);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($anterior !== '' ? 'Documento reemplazado. Las variables se conservan.' : 'Documento cargado correctamente.');
            $respuesta->setDatos($this->helper->plantillaDocumento($guardado !== null ? $guardado : $item));
            $this->logger->info($this->modulo, 'subirWord', ($anterior !== '' ? 'Reemplazó' : 'Cargó') . " el documento \"{$nombre}\" de {$ambito}.");
            $this->trazabilidad->registrarDocumento($modalidad, $item, 'subirWord', ($anterior !== '' ? 'Reemplazó' : 'Cargó') . " el documento \"{$nombre}\".", $this->cambios->archivo((string) ($item['plantilla_nombre'] ?? ''), $nombre));
        } catch (Throwable $e) {
            if ($nuevo !== '') {
                $this->archivos->borrar($this->carpeta, $nuevo);
            }
            $this->fallo($respuesta, 'subirWord', $e);
        }

        return $respuesta;
    }

    public function guardarTexto(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $temporal  = '';
        $nuevo     = '';

        try {
            $contexto = $this->item($datos, $respuesta, 'guardarTexto', true);
            if ($contexto === null) {
                return $respuesta;
            }

            list($modalidad, $item) = $contexto;
            $ambito  = $this->ambito($modalidad, $item);
            $archivo = (string) ($item['plantilla_archivo'] ?? '');
            if ($archivo === '' || !$this->archivos->existe($this->carpeta, $archivo)) {
                $this->rechazar($respuesta, 'guardarTexto', 'El documento no tiene archivo cargado.', $ambito);
                return $respuesta;
            }

            $cambios = $this->normalizarCambios($datos['cambios'] ?? []);
            if (is_string($cambios)) {
                $this->rechazar($respuesta, 'guardarTexto', $cambios, $ambito);
                return $respuesta;
            }

            $temporal  = $this->archivos->temporal('docx');
            $resultado = $this->word->corregirTextos($this->archivos->ruta($this->carpeta, $archivo), $temporal, $cambios);
            if ($resultado['aplicados'] > 0) {
                $nuevo = $this->archivos->guardarGenerado($temporal, $this->carpeta, 'docx');
                $this->repositorio->guardarPlantilla((int) $item['id'], (string) $item['plantilla_nombre'], $nuevo, $this->idUsuario());
                $nuevo = '';
                if (!$this->archivos->borrar($this->carpeta, $archivo)) {
                    $this->logger->advertencia($this->modulo, 'guardarTexto', "No se pudo borrar el archivo anterior {$archivo}.");
                }
            }

            $guardado = $this->repositorio->obtenerItem($modalidad['id'], (int) $item['id_documento']);

            $respuesta->setSuccess($resultado['aplicados'] > 0 || count($cambios) === 0);
            $respuesta->setMensaje(
                $resultado['omitidos'] > 0
                    ? "Se guardaron {$resultado['aplicados']} corrección(es); {$resultado['omitidos']} no se pudieron ubicar en el documento."
                    : "Se guardaron {$resultado['aplicados']} corrección(es) del texto."
            );
            $respuesta->setDatos(array_merge($this->helper->plantillaDocumento($guardado !== null ? $guardado : $item), ['resultado' => $resultado]));
            $this->logger->info($this->modulo, 'guardarTexto', "Corrigió el texto de {$ambito}: {$resultado['aplicados']} párrafo(s), {$resultado['omitidos']} omitido(s).");
            if ($resultado['aplicados'] > 0) {
                $this->trazabilidad->registrarDocumento($modalidad, $item, 'guardarTexto', "Corrigió {$resultado['aplicados']} párrafo(s); {$resultado['omitidos']} omitido(s).", $this->cambios->parrafos($cambios, (int) $resultado['omitidos']));
            }
        } catch (Throwable $e) {
            if ($nuevo !== '') {
                $this->archivos->borrar($this->carpeta, $nuevo);
            }
            $this->fallo($respuesta, 'guardarTexto', $e);
        } finally {
            if ($temporal !== '' && is_file($temporal)) {
                @unlink($temporal);
            }
        }

        return $respuesta;
    }

    public function eliminar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->item($datos, $respuesta, 'eliminar', true);
            if ($contexto === null) {
                return $respuesta;
            }

            list($modalidad, $item) = $contexto;
            $archivo = (string) ($item['plantilla_archivo'] ?? '');
            if ($archivo === '') {
                $this->rechazar($respuesta, 'eliminar', 'El documento no tiene archivo cargado.', $this->ambito($modalidad, $item));
                return $respuesta;
            }

            $this->repositorio->quitarPlantilla((int) $item['id'], $this->idUsuario());
            if (!$this->archivos->borrar($this->carpeta, $archivo)) {
                $this->logger->advertencia($this->modulo, 'eliminar', "No se pudo borrar el archivo {$archivo}.");
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documento eliminado. Las variables se conservan.');
            $respuesta->setDatos($this->helper->plantillaDocumento([]));
            $this->logger->info($this->modulo, 'eliminar', "Eliminó el documento de {$this->ambito($modalidad, $item)}.");
            $this->trazabilidad->registrarDocumento($modalidad, $item, 'eliminar', 'Eliminó el documento.', $this->cambios->archivo((string) ($item['plantilla_nombre'] ?? ''), ''));
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'eliminar', $e);
        }

        return $respuesta;
    }

    public function descargarWord(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $temporal  = '';

        try {
            $item = $this->itemConArchivo($datos, $respuesta, 'descargarWord');
            if ($item === null) {
                return $respuesta;
            }

            $pares = [];
            foreach ($this->repositorio->variables((int) $item['id']) as $variable) {
                $texto = trim((string) ($variable['texto_ejemplo'] ?? ''));
                if ($texto !== '') {
                    $pares[$texto] = (string) $variable['tag'];
                }
            }

            $temporal = $this->archivos->temporal('docx');
            $this->word->aplicar($this->archivos->ruta($this->carpeta, (string) $item['plantilla_archivo']), $temporal, $pares);
            $nombre = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '_', $this->sinTildes((string) $item['documento'])), '_');

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Plantilla del documento descargada correctamente.');
            $respuesta->setDatos([
                'nombre'    => 'Plantilla_' . substr($nombre !== '' ? $nombre : 'documento', 0, 60) . '.docx',
                'tipo'      => $this->tipoWord,
                'contenido' => base64_encode((string) file_get_contents($temporal)),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descargarWord', $e);
        } finally {
            if ($temporal !== '' && is_file($temporal)) {
                @unlink($temporal);
            }
        }

        return $respuesta;
    }

    /**
     * @return array|null
     */
    private function item(array $datos, Respuesta $respuesta, string $accion, bool $edicion): ?array
    {
        $modalidad = $this->contexto->resolver($datos, $respuesta);
        if ($modalidad === null) {
            $this->logger->advertencia($this->modulo, $accion, $respuesta->getMensaje());
            return null;
        }

        if ($edicion && $modalidad['estado'] !== 1) {
            $this->rechazar($respuesta, $accion, 'La modalidad está inactiva. Actívela para modificar la plantilla del documento.', "modalidad {$modalidad['id']}");
            return null;
        }

        $item = $this->repositorio->obtenerItem($modalidad['id'], (int) ($datos['id_documento'] ?? 0));
        if ($item === null) {
            $this->rechazar($respuesta, $accion, 'El documento no está guardado en el paquete. Guarde la configuración e intente de nuevo.', "modalidad {$modalidad['id']}");
            return null;
        }

        return [$modalidad, $item];
    }

    private function itemConArchivo(array $datos, Respuesta $respuesta, string $accion): ?array
    {
        $contexto = $this->item($datos, $respuesta, $accion, false);
        if ($contexto === null) {
            return null;
        }

        list($modalidad, $item) = $contexto;
        $archivo = (string) ($item['plantilla_archivo'] ?? '');
        if ($archivo === '') {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje('El documento aún no tiene archivo cargado.');
            return null;
        }

        if (!$this->archivos->existe($this->carpeta, $archivo)) {
            $this->rechazar($respuesta, $accion, 'El documento no se encuentra en el servidor. Cárguelo de nuevo.', $this->ambito($modalidad, $item) . ", archivo {$archivo}");
            return null;
        }

        return $item;
    }

    /**
     * @param mixed $cambios
     * @return array|string
     */
    private function normalizarCambios($cambios)
    {
        if (!is_array($cambios) || count($cambios) > $this->maxCambios) {
            return 'La lista de correcciones no es válida.';
        }

        $lista = [];
        foreach ($cambios as $cambio) {
            if (!is_array($cambio) || !isset($cambio['original'], $cambio['nuevo'], $cambio['ordinal'])) {
                return 'La lista de correcciones no es válida.';
            }

            $original = (string) $cambio['original'];
            $nuevo    = (string) preg_replace('/[\r\n\t]+/u', ' ', (string) $cambio['nuevo']);
            $ordinal  = (int) $cambio['ordinal'];
            if ($ordinal < 0 || mb_strlen($original) > $this->maxParrafo || mb_strlen($nuevo) > $this->maxParrafo) {
                return "Un párrafo supera el tamaño permitido ({$this->maxParrafo} caracteres).";
            }

            $lista[] = ['original' => $original, 'ordinal' => $ordinal, 'nuevo' => $nuevo];
        }

        return $lista;
    }

    private function sinTildes(string $texto): string
    {
        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'ü' => 'u', 'Ü' => 'U']);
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

    private function idUsuario(): int
    {
        return (int) Sesion::IdUser();
    }
}
