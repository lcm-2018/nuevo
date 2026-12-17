<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Novedades\Manager;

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
use Src\Contratacion\Ejecucion\Novedades\Repositorio\NovedadesRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Helper\NumeroLetrasHelper;
use Src\Contratacion\Precontratacion\Expedientes\Helper\ValoresContratoHelper;
use Throwable;

class FormularioNovedadManager
{
    /** @var string */
    private $modulo = 'Formulario de novedades';
    /** @var string */
    private $fase = 'IV';
    /** @var int */
    private $opcion = 5306;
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

    /** @var NovedadesRepositorio */
    private $novedades;
    /** @var ExpedienteContractualRepositorio */
    private $contractual;
    /** @var FormularioContractualRepositorio */
    private $formulario;
    /** @var ExpedienteContractualHelper */
    private $helper;
    /** @var FormularioCamposHelper */
    private $campos;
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

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->novedades   = new NovedadesRepositorio($conexion);
        $this->contractual = new ExpedienteContractualRepositorio($conexion);
        $this->formulario  = new FormularioContractualRepositorio($conexion, 'ctt_contractual_novedades_formulario_contratacion', 'id_novedad');
        $this->helper      = new ExpedienteContractualHelper();
        $this->campos      = new FormularioCamposHelper();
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

            $guardados  = $this->formulario->valores($contexto['id_novedad']);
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
                'documento' => ['id' => $contexto['id_novedad'], 'nombre' => (string) $contexto['novedad']['codigo'], 'version' => (int) $contexto['novedad']['version_actual']],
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

            $id        = $contexto['id'];
            $idNovedad = $contexto['id_novedad'];
            $codigo    = (string) $contexto['novedad']['codigo'];
            $detalle   = "contrato {$id}, novedad {$idNovedad}";

            if ((string) $contexto['contrato']['etapa'] !== 'ACTIVA') {
                $this->rechazar($respuesta, 'guardar', 'El contrato no admite cambios en su etapa actual.', $detalle);
                return $respuesta;
            }
            if (!$contexto['editable']) {
                $this->rechazar($respuesta, 'guardar', 'La novedad no admite cambios: reábrala si está en un estado final.', $detalle);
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

            $guardados  = $this->formulario->valores($idNovedad);
            $finales    = $guardados;
            foreach ($nuevos as $tag => $valor) {
                $finales[$tag] = $valor;
            }
            $pendientes = $this->pendientesEnWord($contexto);

            $cambios    = [];
            $porAplicar = [];
            $regenerar  = false;
            foreach ($campos as $tag => $campo) {
                $previo = (string) ($guardados[$tag] ?? '');
                $nuevo  = (string) ($finales[$tag] ?? '');
                if ($nuevo !== $previo) {
                    $cambios[] = $tag;
                }
                if ($nuevo !== '' && isset($pendientes[$tag])) {
                    $porAplicar[] = $tag;
                }
                if ($nuevo !== $previo && $previo !== '' && !isset($pendientes[$tag])) {
                    $regenerar = true;
                }
            }

            if (count($cambios) === 0 && count($porAplicar) === 0) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('No hay cambios para aplicar en la minuta.');
                return $respuesta;
            }

            if ($regenerar && empty($datos['regenerar'])) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('Cambió un dato que ya está escrito en el documento. Para aplicarlo se regenerará la minuta desde la plantilla y se perderán las ediciones manuales de la versión actual (la versión anterior queda guardada en el historial).');
                $respuesta->setDatos(['confirmar' => true]);
                return $respuesta;
            }

            $actor = $this->actor();
            $modo  = $regenerar ? 'version' : (count($porAplicar) > 0 ? 'sitio' : 'datos');

            if ($modo === 'datos') {
                $this->formulario->guardar($idNovedad, array_intersect_key($finales, $campos), $this->idUsuario());
                $this->contractual->registrarEvento($id, [
                    'accion'  => 'NOVEDAD_FORMULARIO',
                    'resumen' => "Novedad {$codigo}: datos del formulario guardados.",
                    'cambios' => ['codigo' => $codigo, 'campos' => $cambios],
                    'usuario' => $actor['usuario'],
                    'ip'      => $actor['ip'],
                ], $this->idUsuario());
                $this->logger->info($this->modulo, 'guardar', "Contrato {$contexto['contrato']['numero_contrato']} (id {$id}): novedad {$codigo}, datos del formulario guardados sin cambios en el documento.");
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Datos del formulario guardados. El documento no tenía etiquetas pendientes para estos datos.');
                $respuesta->setDatos(['version' => (int) $contexto['novedad']['version_actual'], 'nueva_version' => false]);
                return $respuesta;
            }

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
            $valoresMinuta = array_merge($resuelto['valores'], $this->valoresDeNovedad($contexto['novedad']), $valoresResolver);

            $salida       = $this->archivos->temporal('docx');
            $temporales[] = $salida;

            if ($regenerar) {
                $pares = [];
                foreach ($this->contractual->paresDelPaquete((int) $contexto['paquete']['id']) as $fila) {
                    $texto = trim((string) ($fila['texto_ejemplo'] ?? ''));
                    if ($texto !== '') {
                        $pares[$texto] = (string) $fila['tag'];
                    }
                }
                $base   = $this->archivos->ruta($this->carpetaPlantillas, (string) $contexto['paquete']['plantilla_archivo']);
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
            $this->formulario->guardar($idNovedad, array_intersect_key($finales, $campos), $this->idUsuario());

            $resultado = $this->word->rellenar($origen, $salida, $valoresMinuta);

            if ($modo === 'sitio') {
                if (!copy($salida, $contexto['archivo_vigente']) || filesize($contexto['archivo_vigente']) === 0) {
                    throw new RuntimeException('No se pudo escribir el formulario en la minuta vigente.');
                }
                $anterior       = null;
                $versionVigente = (int) $contexto['novedad']['version_actual'];
                $this->contractual->registrarEvento($id, [
                    'accion'  => 'NOVEDAD_FORMULARIO',
                    'resumen' => "Novedad {$codigo}: formulario diligenciado en la versión {$versionVigente}.",
                    'cambios' => ['codigo' => $codigo, 'campos' => $porAplicar, 'version' => $versionVigente],
                    'usuario' => $actor['usuario'],
                    'ip'      => $actor['ip'],
                ], $this->idUsuario());
                $this->logger->info($this->modulo, 'guardar', "Contrato {$contexto['contrato']['numero_contrato']} (id {$id}): novedad {$codigo}, formulario diligenciado en la versión {$versionVigente} (" . implode(', ', $porAplicar) . ').');
                $respuesta->setSuccess(true);
                $respuesta->setMensaje("Formulario guardado: los datos se escribieron en la versión {$versionVigente} de la minuta.");
                $respuesta->setDatos(['version' => $versionVigente, 'nueva_version' => false, 'faltantes' => count($resultado['faltantes'])]);
                return $respuesta;
            }

            $guardado  = $this->archivos->guardarGenerado($salida, $this->carpetaSoportes, 'docx');
            $aplicados = array_keys(array_filter($finales, function ($valor, $tag) use ($campos): bool {
                return isset($campos[$tag]) && (string) $valor !== '';
            }, ARRAY_FILTER_USE_BOTH));
            $nota = 'Formulario modificado y minuta regenerada desde la plantilla: ' . implode(', ', array_slice($aplicados, 0, $this->maxFaltantesNota)) . (count($aplicados) > $this->maxFaltantesNota ? ', …' : '') . '.';

            $evento = [
                'accion'  => 'NOVEDAD_VERSION',
                'resumen' => "Novedad {$codigo}: minuta versión {version} regenerada por un cambio en el formulario.",
                'cambios' => ['codigo' => $codigo, 'nota' => $nota, 'origen' => 'GENERADO'],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ];

            $version = $this->novedades->registrarVersion($id, $idNovedad, $guardado, $this->helper->nombreSeguro($codigo) . '.docx', $nota, 'GENERADO', $this->idUsuario(), $actor, $evento);
            if ($version === 0) {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
                $guardado = '';
                $this->formulario->guardar($idNovedad, $anterior, $this->idUsuario());
                $anterior = null;
                $this->rechazar($respuesta, 'guardar', 'No fue posible registrar la nueva versión de la minuta.', $detalle);
                return $respuesta;
            }
            $guardado = '';
            $anterior = null;

            $this->logger->info($this->modulo, 'guardar', "Contrato {$contexto['contrato']['numero_contrato']} (id {$id}): novedad {$codigo}, versión {$version} regenerada por un cambio en el formulario.");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Formulario guardado: se creó la versión {$version} de la minuta.");
            $respuesta->setDatos(['version' => $version, 'nueva_version' => true, 'faltantes' => count($resultado['faltantes'])]);
        } catch (Throwable $e) {
            if ($guardado !== '') {
                $this->archivos->borrar($this->carpetaSoportes, $guardado);
            }
            if ($anterior !== null && $contexto !== null) {
                try {
                    $this->formulario->guardar($contexto['id_novedad'], $anterior, $this->idUsuario());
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
        $this->helper->cargar($this->contractual->estados(), $this->contractual->transiciones());

        $id        = (int) ($datos['id'] ?? 0);
        $idNovedad = (int) ($datos['id_novedad'] ?? 0);
        $detalle   = "contrato {$id}, novedad {$idNovedad}";

        $contrato = $this->contractual->contrato($id, $this->fase);
        if ($contrato === null) {
            $this->rechazar($respuesta, $accion, 'El contrato no está disponible.', $detalle);
            return null;
        }

        $novedad = $this->novedades->obtener($id, $idNovedad);
        if ($novedad === null) {
            $this->rechazar($respuesta, $accion, 'La novedad no está disponible.', $detalle);
            return null;
        }

        $idDocumento = $this->novedades->documentoDelTipo((int) $novedad['id_tipo']);
        $paquete     = $idDocumento > 0 ? $this->contractual->plantillaDelPaquete($id, $idDocumento) : null;
        if ($paquete === null || !$this->archivos->existe($this->carpetaPlantillas, (string) $paquete['plantilla_archivo'])) {
            $this->rechazar($respuesta, $accion, 'La modalidad del contrato no tiene la plantilla de este tipo de novedad en su paquete documental.', $detalle);
            return null;
        }

        $campos = $this->formulario->camposDelPaquete((int) $paquete['id']);
        if (count($campos) === 0) {
            $this->rechazar($respuesta, $accion, 'La minuta no tiene variables de formulario.', $detalle);
            return null;
        }

        $vigente = $this->novedades->version($idNovedad, (int) $novedad['version_actual']);
        if ($vigente === null || !$this->archivos->existe($this->carpetaSoportes, (string) $vigente['archivo'])
            || !$this->archivos->esDocx($this->archivos->ruta($this->carpetaSoportes, (string) $vigente['archivo']))) {
            $this->rechazar($respuesta, $accion, 'La minuta vigente no es un archivo .docx: no se puede aplicar el formulario.', $detalle);
            return null;
        }

        return [
            'id'              => $id,
            'id_novedad'      => $idNovedad,
            'contrato'        => $contrato,
            'novedad'         => $novedad,
            'paquete'         => $paquete,
            'campos'          => $campos,
            'archivo_vigente' => $this->archivos->ruta($this->carpetaSoportes, (string) $vigente['archivo']),
            'editable'        => (string) $contrato['etapa'] === 'ACTIVA' && $this->tienePermiso(3) && !$this->helper->esFinal((string) $novedad['estado']),
        ];
    }

    private function pendientesEnWord(array $contexto): array
    {
        return array_fill_keys($this->word->marcadores($contexto['archivo_vigente']), true);
    }

    private function valoresDeNovedad(array $novedad): array
    {
        $meses = $novedad['prorroga_meses'] === null ? null : (int) $novedad['prorroga_meses'];
        $valor = $novedad['valor_adicional'] === null ? null : (string) (int) round((float) $novedad['valor_adicional']);

        return [
            'NUMERO_NOVEDAD'         => (string) (int) $novedad['numero'],
            'CODIGO_NOVEDAD'         => (string) $novedad['codigo'],
            'TIPO_NOVEDAD'           => (string) $novedad['tipo'],
            'PRORROGA_MESES'         => $meses === null ? '' : (string) $meses,
            'PRORROGA_MESES_LETRAS'  => $meses === null ? '' : (string) $this->letras->numeroEnLetras((string) $meses),
            'VALOR_ADICIONAL'        => $valor === null ? '' : number_format((float) $valor, 0, ',', '.'),
            'VALOR_ADICIONAL_LETRAS' => $valor === null ? '' : (string) $this->letras->valorEnLetras($valor),
            'JUSTIFICACION_NOVEDAD'  => (string) $novedad['justificacion'],
            'FECHA_NOVEDAD'          => (string) $this->letras->fechaEnLetras(substr((string) $novedad['fec_reg'], 0, 10)),
        ];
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
