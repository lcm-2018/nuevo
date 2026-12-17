<?php

declare(strict_types=1);

namespace Src\Contratacion\Contratacion\Expediente\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use RuntimeException;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Configuracion\Paquetes\Helper\PlantillaWordHelper;
use Src\Contratacion\Contratacion\Expediente\Helper\ExpedienteContractualHelper;
use Src\Contratacion\Contratacion\Expediente\Helper\FormularioCamposHelper;
use Src\Contratacion\Contratacion\Expediente\Repositorio\ExpedienteContractualRepositorio;
use Src\Contratacion\Contratacion\Expediente\Repositorio\FormularioContractualRepositorio;
use Src\Contratacion\Ejecucion\Datos\Helper\EjecucionFormularioHelper;
use Src\Contratacion\Ejecucion\Datos\Repositorio\DatosEjecucionRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Helper\NumeroLetrasHelper;
use Src\Contratacion\Precontratacion\Expedientes\Helper\ValoresContratoHelper;
use Throwable;

class FormularioContractualManager
{
    /** @var array<string, string> */
    private $modulos = ['III' => 'Formulario de Contratación', 'IV' => 'Formulario de Ejecución', 'V' => 'Formulario de Postcontratación'];
    /** @var string */
    private $fase;
    /** @var string */
    private $modulo;
    /** @var array<string, int> */
    private $opciones = ['III' => 5305, 'IV' => 5306, 'V' => 5305];
    /** @var int */
    private $opcion = 5305;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var string */
    private $carpetaSoportes = 'soportes';
    /** @var string */
    private $carpetaPlantillas = 'plantillas';
    /** @var int */
    private $maxFaltantesNota = 8;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedienteContractualRepositorio */
    private $repositorio;
    /** @var FormularioContractualRepositorio */
    private $formulario;
    /** @var ExpedienteContractualHelper */
    private $helper;
    /** @var FormularioCamposHelper */
    private $campos;
    /** @var EjecucionFormularioHelper */
    private $ejecucion;
    /** @var ArchivosHelper */
    private $archivos;
    /** @var PlantillaWordHelper */
    private $word;
    /** @var NumeroLetrasHelper */
    private $letras;
    /** @var LogEventosManager */
    private $logger;
    /** @var ValoresContratoHelper|null */
    private $valores;

    public function __construct(string $fase = 'III')
    {
        $this->fase   = isset($this->modulos[$fase]) ? $fase : 'III';
        $this->modulo = $this->modulos[$this->fase];
        $this->opcion = $this->opciones[$this->fase];

        $conexion          = Conexion::getConexion();
        $this->repositorio = new ExpedienteContractualRepositorio($conexion);
        $this->formulario  = new FormularioContractualRepositorio($conexion);
        $this->helper      = new ExpedienteContractualHelper();
        $this->campos      = new FormularioCamposHelper();
        $this->ejecucion   = new EjecucionFormularioHelper(new DatosEjecucionRepositorio($conexion));
        $this->archivos    = new ArchivosHelper();
        $this->word        = new PlantillaWordHelper();
        $this->letras      = new NumeroLetrasHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function obtener(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'obtener');
            if ($contexto === null) {
                return $respuesta;
            }

            $guardados  = $this->formulario->valores($contexto['id']);
            $pendientes = $this->pendientesEnWord($contexto);
            $campos     = [];

            foreach ($contexto['campos'] as $campo) {
                $tag      = (string) $campo['tag'];
                $valor    = (string) ($guardados[$tag] ?? '');
                $campos[] = [
                    'tag'      => $tag,
                    'etiqueta' => (string) $campo['descripcion'],
                    'tipo'     => (string) $campo['tipo_dato'],
                    'opciones' => $this->campos->opciones($campo),
                    'valor'    => $valor,
                    'aplicado' => $valor !== '' && !isset($pendientes[$tag]),
                ];
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Formulario consultado correctamente.');
            $respuesta->setDatos([
                'documento' => ['id' => $contexto['id_documento'], 'nombre' => (string) $contexto['documento']['nombre'], 'version' => (int) $contexto['documento']['version_actual']],
                'editable'  => $contexto['editable'],
                'campos'    => $campos,
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'obtener', $e);
        }

        return $respuesta;
    }

    public function guardar(array $datos): Respuesta
    {
        $respuesta  = new Respuesta();
        $guardado   = '';
        $temporales = [];
        $anterior   = null;
        $contexto   = null;

        try {
            $contexto = $this->contexto($datos, $respuesta, 'guardar');
            if ($contexto === null) {
                return $respuesta;
            }

            $id          = $contexto['id'];
            $idDocumento = $contexto['id_documento'];
            $detalle     = "contrato {$id}, documento {$idDocumento}";

            if ((string) $contexto['contrato']['etapa'] !== 'ACTIVA') {
                $this->rechazar($respuesta, 'guardar', 'El contrato no admite cambios en su etapa actual.', $detalle);
                return $respuesta;
            }

            if (!$contexto['editable']) {
                $this->rechazar($respuesta, 'guardar', 'El documento no admite cambios: reábralo si está en un estado final.', $detalle);
                return $respuesta;
            }

            $recibidos = isset($datos['valores']) && is_array($datos['valores']) ? $datos['valores'] : [];
            $campos    = [];
            foreach ($contexto['campos'] as $campo) {
                $campos[(string) $campo['tag']] = $campo;
            }

            $nuevos = [];
            foreach ($campos as $tag => $campo) {
                if (!array_key_exists($tag, $recibidos)) {
                    continue;
                }
                $resultado = $this->campos->normalizar($campo, (string) $recibidos[$tag]);
                if ($resultado['error'] !== null) {
                    $this->rechazar($respuesta, 'guardar', $resultado['error'], $detalle);
                    return $respuesta;
                }
                $nuevos[$tag] = $resultado['valor'];
            }

            $guardados  = $this->formulario->valores($id);
            $finales    = $guardados;
            foreach ($nuevos as $tag => $valor) {
                $finales[$tag] = $valor;
            }
            $ejecucion = $this->fase === 'IV' ? $this->ejecucion->evaluar($finales) : ['error' => null, 'campos' => null];
            if ($ejecucion['error'] !== null) {
                $this->rechazar($respuesta, 'guardar', (string) $ejecucion['error'], $detalle);
                return $respuesta;
            }

            $pendientes = $this->pendientesEnWord($contexto);
            $sinVersion = (int) $contexto['documento']['version_actual'] === 0;

            $cambios      = [];
            $porAplicar   = [];
            $regenerar    = $sinVersion;
            foreach ($campos as $tag => $campo) {
                $previo = (string) ($guardados[$tag] ?? '');
                $nuevo  = (string) ($finales[$tag] ?? '');
                if ($nuevo !== $previo) {
                    $cambios[] = $tag;
                }
                if ($nuevo !== '' && isset($pendientes[$tag])) {
                    $porAplicar[] = $tag;
                }
                if (!$sinVersion && $nuevo !== $previo && $previo !== '' && !isset($pendientes[$tag])) {
                    $regenerar = true;
                }
            }

            if (count($cambios) === 0 && count($porAplicar) === 0) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No hay cambios para aplicar en el documento.');
                return $respuesta;
            }

            $confirmado = !empty($datos['regenerar']);
            if ($regenerar && !$sinVersion && !$confirmado) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('Cambió un dato que ya está escrito en el documento. Para aplicarlo se regenerará el documento desde la plantilla y se perderán las ediciones manuales de la versión actual (la versión anterior queda guardada en el historial).');
                $respuesta->setDatos(['confirmar' => true]);
                return $respuesta;
            }

            $modo = $regenerar ? 'version' : (count($porAplicar) > 0 ? 'sitio' : 'datos');
            $actor = $this->actor();

            if ($ejecucion['campos'] !== null) {
                $this->ejecucion->registrar($id, $ejecucion['campos'], $this->idUsuario(), $actor);
            }

            if ($modo === 'datos') {
                $anterior = array_intersect_key($guardados, $campos);
                $this->formulario->guardar($id, array_intersect_key($finales, $campos), $this->idUsuario());
                $anterior = null;
                $this->repositorio->registrarEvento($id, [
                    'accion'  => 'DOC_FORMULARIO',
                    'resumen' => "{$contexto['documento']['nombre']}: datos del formulario guardados.",
                    'cambios' => ['id_documento' => $idDocumento, 'documento' => (string) $contexto['documento']['nombre'], 'campos' => $cambios],
                    'usuario' => $actor['usuario'],
                    'ip'      => $actor['ip'],
                ], $this->idUsuario());
                $this->logger->info($this->modulo, 'guardar', "Contrato {$contexto['contrato']['numero_contrato']} (id {$id}): {$contexto['documento']['nombre']}, datos del formulario guardados sin cambios en el documento.");
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Datos del formulario guardados. El documento no tenía etiquetas pendientes para estos datos.');
                $respuesta->setDatos(['version' => (int) $contexto['documento']['version_actual'], 'nueva_version' => false]);
                return $respuesta;
            }

            $paquete = $contexto['paquete'];
            $valoresResolver = [];
            foreach ($campos as $tag => $campo) {
                $valor = (string) ($finales[$tag] ?? '');
                $valoresResolver[$tag] = $valor !== '' && (string) $campo['tipo_dato'] === 'FECHA' ? (string) $this->letras->fechaEnLetras($valor) : $valor;
            }
            foreach ($finales as $tag => $valor) {
                if (!isset($valoresResolver[$tag])) {
                    $valoresResolver[$tag] = (string) $valor;
                }
            }

            $resuelto = $this->valores()->deContrato((int) $contexto['contrato']['id_expediente'], (int) $contexto['contrato']['id_contrato'], $valoresResolver);
            if ($resuelto === null) {
                $this->rechazar($respuesta, 'guardar', 'No se encontró la emisión vigente del expediente del contrato.', $detalle);
                return $respuesta;
            }

            $salida       = $this->archivos->temporal('docx');
            $temporales[] = $salida;

            if ($regenerar) {
                $pares = [];
                foreach ($this->repositorio->paresDelPaquete((int) $paquete['id']) as $fila) {
                    $texto = trim((string) ($fila['texto_ejemplo'] ?? ''));
                    if ($texto !== '') {
                        $pares[$texto] = (string) $fila['tag'];
                    }
                }
                $base   = $this->archivos->ruta($this->carpetaPlantillas, (string) $paquete['plantilla_archivo']);
                $origen = $base;
                if (count($pares) > 0) {
                    $conPares     = $this->archivos->temporal('docx');
                    $temporales[] = $conPares;
                    $this->word->aplicar($base, $conPares, $pares);
                    $origen = $conPares;
                }
            } else {
                $origen = $contexto['archivo_vigente'];
            }

            $anterior = array_intersect_key($guardados, $campos);
            $this->formulario->guardar($id, array_intersect_key($finales, $campos), $this->idUsuario());

            $resultado = $this->word->rellenar($origen, $salida, $resuelto['valores']);

            if ($modo === 'sitio') {
                if (!copy($salida, $contexto['archivo_vigente']) || filesize($contexto['archivo_vigente']) === 0) {
                    throw new RuntimeException('No se pudo escribir el formulario en el documento vigente.');
                }
                $anterior = null;
                $versionVigente = (int) $contexto['documento']['version_actual'];
                $this->repositorio->registrarEvento($id, [
                    'accion'  => 'DOC_FORMULARIO',
                    'resumen' => "{$contexto['documento']['nombre']}: formulario diligenciado en la versión {$versionVigente}.",
                    'cambios' => ['id_documento' => $idDocumento, 'documento' => (string) $contexto['documento']['nombre'], 'campos' => $porAplicar, 'version' => $versionVigente],
                    'usuario' => $actor['usuario'],
                    'ip'      => $actor['ip'],
                ], $this->idUsuario());
                $this->logger->info($this->modulo, 'guardar', "Contrato {$contexto['contrato']['numero_contrato']} (id {$id}): {$contexto['documento']['nombre']}, formulario diligenciado en la versión {$versionVigente} (" . implode(', ', $porAplicar) . ').');
                $respuesta->setSuccess(true);
                $respuesta->setMensaje("Formulario guardado: los datos se escribieron en la versión {$versionVigente} del documento.");
                $respuesta->setDatos(['version' => $versionVigente, 'nueva_version' => false, 'faltantes' => count($resultado['faltantes'])]);
                return $respuesta;
            }

            $guardado  = $this->archivos->guardarGenerado($salida, $this->carpetaSoportes, 'docx');

            $aplicados = $regenerar ? array_keys(array_filter($finales, function ($valor, $tag) use ($campos): bool {
                return isset($campos[$tag]) && (string) $valor !== '';
            }, ARRAY_FILTER_USE_BOTH)) : $porAplicar;
            $nota = ($sinVersion ? 'Documento generado con el formulario diligenciado: ' : 'Formulario modificado y documento regenerado desde la plantilla: ') . implode(', ', array_slice($aplicados, 0, $this->maxFaltantesNota)) . (count($aplicados) > $this->maxFaltantesNota ? ', …' : '') . '.';
            if (mb_strlen($nota) > 500) {
                $nota = mb_substr($nota, 0, 497) . '…';
            }

            $nombreArchivo = $this->helper->nombreSeguro((string) $contexto['contrato']['numero_contrato']) . '_' . $this->helper->nombreSeguro((string) $contexto['documento']['nombre']) . '.docx';
            $evento        = [
                'accion'  => 'DOC_SOPORTE',
                'resumen' => "{$contexto['documento']['nombre']}: versión {version} " . ($sinVersion ? 'generada con el formulario diligenciado.' : 'regenerada por un cambio en el formulario.'),
                'cambios' => ['id_documento' => $idDocumento, 'documento' => (string) $contexto['documento']['nombre'], 'archivo' => $nombreArchivo, 'nota' => $nota, 'origen' => 'GENERADO'],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            $version = $this->repositorio->registrarVersion($id, $idDocumento, $guardado, $nombreArchivo, $nota, $this->idUsuario(), $actor, $evento, 'GENERADO', $sinVersion);
            if ($version === 0) {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
                $guardado = '';
                $this->formulario->guardar($id, $anterior, $this->idUsuario());
                $anterior = null;
                $this->rechazar($respuesta, 'guardar', 'No fue posible registrar la nueva versión del documento.', $detalle);
                return $respuesta;
            }
            $guardado = '';
            $anterior = null;

            $faltantes = $resultado['faltantes'];
            $this->logger->info($this->modulo, 'guardar', "Contrato {$contexto['contrato']['numero_contrato']} (id {$id}): {$contexto['documento']['nombre']}, versión {$version} con el formulario diligenciado (" . ($sinVersion ? 'generado' : 'regenerado') . ').');

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($sinVersion ? "Formulario guardado: se generó la versión {$version} del documento." : "Formulario guardado: se creó la versión {$version} del documento.");
            $respuesta->setDatos(['version' => $version, 'nueva_version' => true, 'faltantes' => count($faltantes)]);
        } catch (Throwable $e) {
            if ($guardado !== '') {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
            }
            if ($anterior !== null && $contexto !== null) {
                try {
                    $this->formulario->guardar($contexto['id'], $anterior, $this->idUsuario());
                } catch (Throwable $ignorado) {
                    $this->logger->error($this->modulo, 'guardar', 'No se pudieron restaurar los valores del formulario: ' . $ignorado->getMessage());
                }
            }
            $this->fallo($respuesta, 'guardar', $e);
        } finally {
            foreach ($temporales as $temporal) {
                if (is_file($temporal)) {
                    @unlink($temporal);
                }
            }
        }

        return $respuesta;
    }

    private function contexto(array $datos, Respuesta $respuesta, string $accion): ?array
    {
        $this->helper->cargar($this->repositorio->estados(), $this->repositorio->transiciones());

        $id          = (int) ($datos['id'] ?? 0);
        $idDocumento = (int) ($datos['id_documento'] ?? 0);
        $detalle     = "contrato {$id}, documento {$idDocumento}";

        $contrato = $this->repositorio->contrato($id, $this->fase);
        if ($contrato === null) {
            $this->rechazar($respuesta, $accion, 'El contrato no está disponible.', $detalle);
            return null;
        }

        $documento = $this->repositorio->documento($id, $idDocumento, $this->fase);
        if ($documento === null) {
            $this->rechazar($respuesta, $accion, 'El documento indicado no está en el paquete de la modalidad.', $detalle);
            return null;
        }

        $paquete = $this->repositorio->plantillaDelPaquete($id, $idDocumento);
        if ($paquete === null || !$this->archivos->existe($this->carpetaPlantillas, (string) $paquete['plantilla_archivo'])) {
            $this->rechazar($respuesta, $accion, 'El documento no tiene una plantilla disponible en el paquete de la modalidad.', $detalle);
            return null;
        }

        $campos = $this->formulario->camposDelPaquete((int) $paquete['id']);
        if (count($campos) === 0) {
            $this->rechazar($respuesta, $accion, 'El documento no tiene variables de formulario.', $detalle);
            return null;
        }

        $archivoVigente = '';
        if ((int) $documento['version_actual'] > 0) {
            $version = $this->repositorio->version($id, $idDocumento, (int) $documento['version_actual']);
            if ($version === null || !$this->archivos->existe($this->carpetaSoportes, (string) $version['archivo'])
                || !$this->archivos->esDocx($this->archivos->ruta($this->carpetaSoportes, (string) $version['archivo']))) {
                $this->rechazar($respuesta, $accion, 'El documento vigente no es un archivo .docx: no se puede aplicar el formulario.', $detalle);
                return null;
            }
            $archivoVigente = $this->archivos->ruta($this->carpetaSoportes, (string) $version['archivo']);
        }

        return [
            'id'              => $id,
            'id_documento'    => $idDocumento,
            'contrato'        => $contrato,
            'documento'       => $documento,
            'paquete'         => $paquete,
            'campos'          => $campos,
            'archivo_vigente' => $archivoVigente,
            'editable'        => (string) $contrato['etapa'] === 'ACTIVA' && $this->tienePermiso(3) && !$this->helper->esFinal((string) $documento['estado']),
        ];
    }

    private function pendientesEnWord(array $contexto): array
    {
        if ($contexto['archivo_vigente'] === '') {
            $todos = [];
            foreach ($contexto['campos'] as $campo) {
                $todos[(string) $campo['tag']] = true;
            }

            return $todos;
        }

        return array_fill_keys($this->word->marcadores($contexto['archivo_vigente']), true);
    }

    private function valores(): ValoresContratoHelper
    {
        if ($this->valores === null) {
            $this->valores = new ValoresContratoHelper();
        }

        return $this->valores;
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

    private function actor(): array
    {
        return ['usuario' => (string) (Sesion::User() ?: 'Sistema'), 'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')];
    }

    private function idUsuario(): int
    {
        return (int) Sesion::IdUser();
    }
}
