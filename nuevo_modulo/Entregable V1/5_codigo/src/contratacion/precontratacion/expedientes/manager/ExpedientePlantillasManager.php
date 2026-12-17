<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PlantillaWordHelper;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\ExtractorRepositorio;
use Src\Contratacion\Configuracion\Variables\Repositorio\VariablesRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientePlantillasRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientesRepositorio;
use Throwable;

class ExpedientePlantillasManager
{
    /** @var string */
    private $modulo = 'Plantillas del expediente';
    /** @var int */
    private $opcion = 5302;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var string */
    private $carpeta = 'plantillas';
    /** @var int */
    private $maxCambios = 2000;
    /** @var int */
    private $maxParrafo = 20000;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedientesRepositorio */
    private $expedientes;
    /** @var ExpedientePlantillasRepositorio */
    private $repositorio;
    /** @var ExtractorRepositorio */
    private $documentos;
    /** @var VariablesRepositorio */
    private $catalogo;
    /** @var PlantillaWordHelper */
    private $word;
    /** @var ArchivosHelper */
    private $archivos;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->expedientes = new ExpedientesRepositorio($conexion);
        $this->repositorio = new ExpedientePlantillasRepositorio($conexion);
        $this->documentos  = new ExtractorRepositorio($conexion);
        $this->catalogo    = new VariablesRepositorio($conexion);
        $this->word        = new PlantillaWordHelper();
        $this->archivos    = new ArchivosHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function contenido(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'contenido', false);
            if ($contexto === null) {
                return $respuesta;
            }

            $copia   = $this->repositorio->obtener($contexto['id'], $contexto['tipo'], $contexto['id_documento']);
            $archivo = $copia !== null ? (string) $copia['plantilla_archivo'] : $contexto['base_archivo'];
            $nombre  = $copia !== null ? (string) $copia['plantilla_nombre'] : $contexto['base_nombre'];

            if ($archivo === '' || !$this->archivos->existe($this->carpeta, $archivo)) {
                $this->rechazar($respuesta, 'contenido', 'El documento aún no tiene archivo cargado en la configuración.', $contexto['ambito']);
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documento consultado correctamente.');
            $respuesta->setDatos([
                'contenido'   => base64_encode((string) file_get_contents($this->archivos->ruta($this->carpeta, $archivo))),
                'nombre'      => $nombre,
                'es_copia'    => $copia !== null,
                'puedeEditar' => $contexto['puedeEditar'],
                'variables'   => $contexto['variables'],
                'expediente'  => $contexto['codigo'],
                'vigencia'    => $contexto['vigencia'],
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'contenido', $e);
        }

        return $respuesta;
    }

    public function guardarTexto(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $temporal  = '';
        $nuevo     = '';

        try {
            $contexto = $this->contexto($datos, $respuesta, 'guardarTexto', true);
            if ($contexto === null) {
                return $respuesta;
            }

            $cambios = $this->normalizarCambios($datos['cambios'] ?? []);
            if (is_string($cambios)) {
                $this->rechazar($respuesta, 'guardarTexto', $cambios, $contexto['ambito']);
                return $respuesta;
            }
            if (count($cambios) === 0) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No hay cambios para guardar.');
                return $respuesta;
            }

            $copia   = $this->repositorio->obtener($contexto['id'], $contexto['tipo'], $contexto['id_documento']);
            $origen  = $copia !== null ? (string) $copia['plantilla_archivo'] : $contexto['base_archivo'];
            $nombre  = $copia !== null ? (string) $copia['plantilla_nombre'] : $contexto['base_nombre'];

            if ($origen === '' || !$this->archivos->existe($this->carpeta, $origen)) {
                $this->rechazar($respuesta, 'guardarTexto', 'El documento aún no tiene archivo cargado en la configuración.', $contexto['ambito']);
                return $respuesta;
            }

            $temporal  = $this->archivos->temporal('docx');
            $resultado = $this->word->corregirTextos($this->archivos->ruta($this->carpeta, $origen), $temporal, $cambios);

            if ($resultado['aplicados'] > 0) {
                $nuevo = $this->archivos->guardarGenerado($temporal, $this->carpeta, 'docx');
                $this->repositorio->guardar($contexto['id'], $contexto['tipo'], $contexto['id_documento'], $nombre, $nuevo, $this->idUsuario());
                $nuevo = '';

                if ($copia !== null && !$this->archivos->borrar($this->carpeta, (string) $copia['plantilla_archivo'])) {
                    $this->logger->advertencia($this->modulo, 'guardarTexto', "No se pudo borrar el archivo anterior {$copia['plantilla_archivo']}.");
                }
            }

            $respuesta->setSuccess($resultado['aplicados'] > 0);
            $respuesta->setMensaje(
                $resultado['aplicados'] === 0
                    ? 'No fue posible aplicar las correcciones en el documento.'
                    : ($resultado['omitidos'] > 0
                        ? "Se guardaron {$resultado['aplicados']} corrección(es); {$resultado['omitidos']} no se pudieron ubicar en el documento."
                        : "Se guardaron {$resultado['aplicados']} corrección(es) en la copia del expediente.")
            );
            $respuesta->setDatos(['resultado' => $resultado, 'es_copia' => $resultado['aplicados'] > 0 || $copia !== null]);

            if ($resultado['aplicados'] > 0) {
                $this->logger->info(
                    $this->modulo,
                    'guardarTexto',
                    "Corrigió el texto de {$contexto['ambito']}: {$resultado['aplicados']} párrafo(s), {$resultado['omitidos']} omitido(s)."
                );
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

    public function restaurar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'restaurar', true);
            if ($contexto === null) {
                return $respuesta;
            }

            $copia = $this->repositorio->obtener($contexto['id'], $contexto['tipo'], $contexto['id_documento']);
            if ($copia === null) {
                $this->rechazar($respuesta, 'restaurar', 'El documento no tiene una copia propia del expediente.', $contexto['ambito']);
                return $respuesta;
            }

            $this->repositorio->eliminar($contexto['id'], $contexto['tipo'], $contexto['id_documento']);
            if (!$this->archivos->borrar($this->carpeta, (string) $copia['plantilla_archivo'])) {
                $this->logger->advertencia($this->modulo, 'restaurar', "No se pudo borrar el archivo {$copia['plantilla_archivo']}.");
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Se restauró la versión de la configuración.');
            $this->logger->info($this->modulo, 'restaurar', "Descartó la copia propia de {$contexto['ambito']}.");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'restaurar', $e);
        }

        return $respuesta;
    }

    /**
     * @return array|null
     */
    private function contexto(array $datos, Respuesta $respuesta, string $accion, bool $edicion): ?array
    {
        $id         = (int) ($datos['id'] ?? 0);
        $tipo       = (string) ($datos['tipo'] ?? '');
        $idDocumento = (int) ($datos['id_documento'] ?? 0);

        $expediente = $this->expedientes->obtenerPorId($id);
        if ($expediente === null) {
            $this->rechazar($respuesta, $accion, 'El expediente no existe.', "id {$id}");
            return null;
        }

        if ($tipo !== 'DOCUMENTO') {
            $this->rechazar($respuesta, $accion, 'El tipo de documento no es válido.', "expediente {$id}");
            return null;
        }

        $puedeEditar = $expediente['estado'] === 'BORRADOR' && $this->tienePermiso(3);
        if ($edicion && !$puedeEditar) {
            $this->rechazar($respuesta, $accion, 'El expediente no está en borrador o no tiene permiso de modificación.', "expediente {$id}");
            return null;
        }

        $idModalidad = (int) $expediente['id_modalidad'];

        $item = $idDocumento > 0 ? $this->documentos->obtenerItem($idModalidad, $idDocumento) : null;
        if ($item === null) {
            $this->rechazar($respuesta, $accion, 'El documento no pertenece al paquete de la modalidad del expediente.', "expediente {$id}, documento {$idDocumento}");
            return null;
        }

        return [
            'id'           => $id,
            'tipo'         => $tipo,
            'id_documento' => $idDocumento,
            'base_archivo' => (string) ($item['plantilla_archivo'] ?? ''),
            'base_nombre'  => (string) ($item['plantilla_nombre'] ?? ''),
            'variables'    => $this->conDescripcion(array_column($this->documentos->variables((int) $item['id']), 'tag')),
            'codigo'       => (string) $expediente['codigo'],
            'vigencia'     => (string) $expediente['vigencia'],
            'puedeEditar'  => $puedeEditar,
            'ambito'       => "el documento {$idDocumento} ({$item['documento']}) del expediente {$id} ({$expediente['codigo']})",
        ];
    }

    private function conDescripcion(array $tags): array
    {
        $descripciones = [];
        foreach ($this->catalogo->listarActivas() as $variable) {
            $descripciones[(string) $variable['tag']] = (string) $variable['descripcion'];
        }

        return array_map(
            function (string $tag) use ($descripciones): array {
                return ['tag' => $tag, 'descripcion' => $descripciones[$tag] ?? ''];
            },
            array_values(array_unique(array_map('strval', $tags)))
        );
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
