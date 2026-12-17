<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Helper\ArchivosHelper;
use Src\Contratacion\Precontratacion\Expedientes\Helper\CargaExcelHelper;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteCargaRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientesRepositorio;
use Src\Contratacion\Terceros\Manager\TercerosManager;
use Throwable;

class ExpedienteCargaManager
{
    /** @var string */
    private $modulo = 'Carga masiva del expediente';
    /** @var int */
    private $opcion = 5302;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var string */
    private $carpeta = 'cargas';
    /** @var int */
    private $maxMotivo = 300;
    /** @var int */
    private $minMotivo = 10;
    /** @var int */
    private $maxAvisos = 100;
    /** @var string */
    private $tagNombre = 'NOMBRE_CONTRATADO';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedientesRepositorio */
    private $expedientes;
    /** @var ExpedienteCargaRepositorio */
    private $repositorio;
    /** @var ExpedienteExcelManager */
    private $excel;
    /** @var CargaExcelHelper */
    private $lector;
    /** @var ArchivosHelper */
    private $archivos;
    /** @var TercerosManager */
    private $terceros;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->expedientes = new ExpedientesRepositorio($conexion);
        $this->repositorio = new ExpedienteCargaRepositorio($conexion);
        $this->excel       = new ExpedienteExcelManager();
        $this->lector      = new CargaExcelHelper();
        $this->archivos    = new ArchivosHelper();
        $this->terceros    = new TercerosManager();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function cargar(array $datos, array $archivo): Respuesta
    {
        $respuesta = new Respuesta();
        $guardado  = '';

        try {
            $id        = (int) ($datos['id'] ?? 0);
            $confirmar = (int) ($datos['confirmar'] ?? 0) === 1;

            $expediente = $this->expedientes->obtenerPorId($id);
            if ($expediente === null) {
                $this->rechazar($respuesta, 'cargar', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            if ($expediente['estado'] !== 'BORRADOR' || !$this->tienePermiso(3)) {
                $this->rechazar($respuesta, 'cargar', 'El expediente no está en borrador o no tiene permiso de modificación.', "id {$id}");
                return $respuesta;
            }

            $error = $this->archivos->validar($archivo, ['xlsx']);
            if ($error !== null) {
                $this->rechazar($respuesta, 'cargar', $error, "expediente {$id}");
                return $respuesta;
            }

            $consulta = $this->excel->esperadas($id, 'cargar');
            if (!$consulta->getSuccess()) {
                return $consulta;
            }
            $esperadas = $consulta->getDatos();

            $analisis = $this->lector->analizar((string) $archivo['tmp_name'], $esperadas['variables'], $id, $esperadas['huella']);
            $this->completarConTerceros($analisis, $esperadas['variables']);
            $resumen  = $analisis['resumen'];
            $guardar  = $confirmar && $resumen['total_errores'] === 0 && $resumen['contratos'] > 0;
            $reemplaza = $this->repositorio->obtenerVigente($id) !== null;

            if ($guardar) {
                $nombre   = $this->archivos->nombreOriginal((string) $archivo['name']);
                $guardado = $this->archivos->guardar((string) $archivo['tmp_name'], $this->carpeta, 'xlsx');
                $this->repositorio->reemplazar($id, [
                    'archivo_nombre' => $nombre,
                    'archivo'        => $guardado,
                    'huella'         => $esperadas['huella'],
                    'comunes'        => $analisis['comunes'],
                    'vacios'         => $resumen['vacios'],
                ], $analisis['contratos'], $this->idUsuario());
                $guardado = '';
                $this->logger->info($this->modulo, 'cargar', ($reemplaza ? 'Reemplazó' : 'Registró') . " la carga del expediente {$id} ({$expediente['codigo']}): {$resumen['contratos']} contrato(s).");
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($guardar ? 'Carga guardada correctamente.' : ($resumen['total_errores'] === 0 ? 'El Excel es válido.' : 'El Excel tiene errores por corregir.'));
            $respuesta->setDatos([
                'guardado'  => $guardar,
                'reemplaza' => $reemplaza,
                'resumen'   => $resumen,
                'errores'   => $analisis['errores'],
                'avisos'    => $analisis['avisos'],
            ]);
        } catch (Throwable $e) {
            if ($guardado !== '') {
                $this->archivos->borrar($this->carpeta, $guardado);
            }
            $this->fallo($respuesta, 'cargar', $e);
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
                $this->rechazar($respuesta, 'anular', 'El motivo de la anulación es obligatorio.', "expediente {$id}");
                return $respuesta;
            }
            if (mb_strlen($motivo) > $this->maxMotivo) {
                $this->rechazar($respuesta, 'anular', 'El motivo no puede superar ' . $this->maxMotivo . ' caracteres.', "expediente {$id}");
                return $respuesta;
            }

            $expediente = $this->expedientes->obtenerPorId($id);
            if ($expediente === null) {
                $this->rechazar($respuesta, 'anular', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            if ($expediente['estado'] !== 'BORRADOR' || !$this->tienePermiso(5)) {
                $this->rechazar($respuesta, 'anular', 'El expediente no está en borrador o no tiene permiso de anulación.', "id {$id}");
                return $respuesta;
            }

            $carga = $this->repositorio->obtenerVigente($id);
            if ($carga === null || !$this->repositorio->anularVigente($id, $motivo, $this->idUsuario())) {
                $this->rechazar($respuesta, 'anular', 'El expediente no tiene una carga vigente para anular.', "id {$id}");
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Carga anulada correctamente.');
            $this->logger->info($this->modulo, 'anular', "Anuló la carga {$carga['id']} del expediente {$id} ({$expediente['codigo']}), {$carga['total_contratos']} contrato(s). Motivo: {$motivo}");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'anular', $e);
        }

        return $respuesta;
    }

    public function eliminarContrato(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id         = (int) ($datos['id'] ?? 0);
            $idContrato = (int) ($datos['id_contrato'] ?? 0);
            $motivo     = trim((string) ($datos['motivo'] ?? ''));
            $detalle    = "expediente {$id}, contrato {$idContrato}";

            if (mb_strlen($motivo) < $this->minMotivo || mb_strlen($motivo) > $this->maxMotivo) {
                $this->rechazar($respuesta, 'eliminarContrato', "El motivo debe tener entre {$this->minMotivo} y {$this->maxMotivo} caracteres.", $detalle);
                return $respuesta;
            }

            $expediente = $this->expedientes->obtenerPorId($id);
            if ($expediente === null) {
                $this->rechazar($respuesta, 'eliminarContrato', 'El expediente no existe.', $detalle);
                return $respuesta;
            }

            if ($expediente['estado'] !== 'BORRADOR' || !$this->tienePermiso(5)) {
                $this->rechazar($respuesta, 'eliminarContrato', 'El expediente no está en borrador o no tiene permiso para eliminar contratos.', $detalle);
                return $respuesta;
            }

            $carga = $this->repositorio->obtenerVigente($id);
            if ($carga === null) {
                $this->rechazar($respuesta, 'eliminarContrato', 'El expediente no tiene una carga vigente.', $detalle);
                return $respuesta;
            }

            $contrato = $this->repositorio->obtenerContrato((int) $carga['id'], $idContrato);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'eliminarContrato', 'El contrato no pertenece a la carga vigente.', $detalle);
                return $respuesta;
            }

            $documento = $this->lector->normalizarDocumento((string) $contrato['cc']);
            $consulta  = $this->terceros->consultar(['documentos' => [$documento]]);
            if (!$consulta->getSuccess()) {
                $this->rechazar($respuesta, 'eliminarContrato', 'No fue posible consultar los terceros. Intente de nuevo.', $detalle);
                return $respuesta;
            }

            $tercero = $consulta->getDatos()[$documento] ?? null;
            if ($tercero !== null && $tercero['existe']) {
                $this->rechazar($respuesta, 'eliminarContrato', 'Solo se pueden quitar contratos cuyo tercero no existe o está inactivo.', $detalle);
                return $respuesta;
            }

            if ($this->repositorio->contarContratos((int) $carga['id']) <= 1) {
                $this->rechazar($respuesta, 'eliminarContrato', 'No se puede quitar el único contrato de la carga: anule la carga.', $detalle);
                return $respuesta;
            }

            if (!$this->repositorio->eliminarContrato((int) $carga['id'], $idContrato, $this->idUsuario())) {
                $this->rechazar($respuesta, 'eliminarContrato', 'El contrato ya no está en la carga.', $detalle);
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Contrato quitado de la carga.');
            $this->logger->info(
                $this->modulo,
                'eliminarContrato',
                "Quitó de la carga {$carga['id']} del expediente {$id} ({$expediente['codigo']}) el contrato de la fila {$contrato['numero']}, documento {$documento}, por tercero inexistente o inactivo. Motivo: {$motivo}"
            );
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'eliminarContrato', $e);
        }

        return $respuesta;
    }

    public function resumen(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id         = (int) ($datos['id'] ?? 0);
            $expediente = $this->expedientes->obtenerPorId($id);
            if ($expediente === null) {
                $this->rechazar($respuesta, 'resumen', 'El expediente no existe.', "id {$id}");
                return $respuesta;
            }

            $carga = $this->repositorio->obtenerVigente($id);

            $desactualizada = false;
            $esperadas      = null;
            if ($carga !== null) {
                $consulta       = $this->excel->esperadas($id, 'resumen');
                $esperadas      = $consulta->getSuccess() ? $consulta->getDatos() : null;
                $desactualizada = $esperadas !== null && $esperadas['huella'] !== (string) $carga['huella'];
            }

            $filasContratos = $carga === null ? [] : $this->repositorio->listarContratos((int) $carga['id']);
            $estadosTercero = $this->estadosDeTerceros($filasContratos, $esperadas !== null ? $esperadas['variables'] : []);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Carga consultada correctamente.');
            $respuesta->setDatos([
                'vigente'     => $carga === null ? null : [
                    'archivo'   => (string) $carga['archivo_nombre'],
                    'fecha'     => (string) $carga['fec_reg'],
                    'usuario'   => (string) $carga['usuario'],
                    'contratos' => (int) $carga['total_contratos'],
                    'vacios'    => (int) $carga['vacios'],
                    'desactualizada' => $desactualizada,
                ],
                'contratos'   => $this->contratosParaResumen($filasContratos, $estadosTercero),
                'puedeCargar' => $expediente['estado'] === 'BORRADOR' && $this->tienePermiso(3),
                'puedeAnular' => $carga !== null && $expediente['estado'] === 'BORRADOR' && $this->tienePermiso(5),
                'puedeEliminar' => $carga !== null && $expediente['estado'] === 'BORRADOR' && $this->tienePermiso(5),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'resumen', $e);
        }

        return $respuesta;
    }

    public function detalle(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id         = (int) ($datos['id'] ?? 0);
            $idContrato = (int) ($datos['id_contrato'] ?? 0);

            $carga = $this->repositorio->obtenerVigente($id);
            if ($carga === null) {
                $this->rechazar($respuesta, 'detalle', 'El expediente no tiene una carga vigente.', "id {$id}");
                return $respuesta;
            }

            $contrato = $this->repositorio->obtenerContrato((int) $carga['id'], $idContrato);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'detalle', 'El contrato no pertenece a la carga vigente.', "expediente {$id}, contrato {$idContrato}");
                return $respuesta;
            }

            $consulta = $this->excel->esperadas($id, 'detalle');
            if (!$consulta->getSuccess()) {
                return $consulta;
            }
            $esperadas = $consulta->getDatos();

            $valores = $this->decodificar((string) $contrato['datos']);
            $comunes = $this->decodificar((string) $carga['comunes']);
            $delContrato = [];
            $delComun    = [];

            foreach ($esperadas['variables'] as $variable) {
                $tag = (string) $variable['tag'];
                if ($variable['ambito'] === 'CONTRATOS') {
                    $delContrato[] = ['tag' => $tag, 'descripcion' => (string) $variable['descripcion'], 'valor' => (string) ($valores[$tag] ?? '')];
                } else {
                    $delComun[] = ['tag' => $tag, 'descripcion' => (string) $variable['descripcion'], 'valor' => (string) ($comunes[$tag] ?? '')];
                }
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Detalle consultado correctamente.');
            $respuesta->setDatos([
                'contrato' => ['numero' => (int) $contrato['numero'], 'nombre' => (string) $contrato['nombre'], 'cc' => (string) $contrato['cc']],
                'valores'  => $delContrato,
                'comunes'  => $delComun,
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'detalle', $e);
        }

        return $respuesta;
    }

    private function contratosParaResumen(array $filas, array $estadosTercero = []): array
    {
        return array_map(function (array $fila) use ($estadosTercero): array {
            $datos      = $this->decodificar((string) $fila['datos']);
            $pendientes = count(array_filter($datos, function ($valor): bool {
                return trim((string) $valor) === '';
            }));
            unset($fila['datos']);
            $fila['numero']     = (int) $fila['numero'];
            $fila['pendientes'] = $pendientes;
            $fila['tercero']    = $estadosTercero[$this->lector->normalizarDocumento((string) $fila['cc'])] ?? '';

            return $fila;
        }, $filas);
    }

    private function usaTerceros(array $variables): bool
    {
        return !in_array($this->tagNombre, array_column($variables, 'tag'), true);
    }

    private function completarConTerceros(array &$analisis, array $variables): void
    {
        $analisis['resumen']['sin_tercero'] = 0;
        if (!$this->usaTerceros($variables) || count($analisis['contratos']) === 0) {
            return;
        }

        $consulta = $this->terceros->consultar(['documentos' => array_column($analisis['contratos'], 'cc')]);
        if (!$consulta->getSuccess()) {
            $analisis['avisos'][] = ['fila' => 0, 'columna' => '', 'mensaje' => 'No fue posible consultar los terceros: se omitió esa verificación.'];
            return;
        }

        $mapa = $consulta->getDatos();
        $sin  = 0;
        foreach ($analisis['contratos'] as $i => $contrato) {
            $tercero = $mapa[$contrato['cc']] ?? null;
            $avisos  = [];

            if ($tercero === null || !$tercero['existe']) {
                $sin++;
                $avisos[] = ($tercero !== null && $tercero['inactivo'] ? 'Tercero inactivo' : 'Tercero no existe') . " (documento {$contrato['cc']}).";
            } else {
                $valores = $tercero['valores'];
                $analisis['contratos'][$i]['nombre']   = $valores['NOMBRE_CONTRATADO'] !== '' ? $valores['NOMBRE_CONTRATADO'] : $contrato['nombre'];
                $analisis['contratos'][$i]['correo']   = $valores['CORREO_CONTRATADO'] !== '' ? $valores['CORREO_CONTRATADO'] : $contrato['correo'];
                $analisis['contratos'][$i]['telefono'] = $valores['TELEFONO_CONTRATADO'] !== '' ? $valores['TELEFONO_CONTRATADO'] : $contrato['telefono'];

                if ($contrato['tipo'] !== '' && $tercero['tipo'] !== '' && $contrato['tipo'] !== strtoupper($tercero['tipo'])) {
                    $avisos[] = "El tipo de documento no coincide con el del tercero ({$tercero['tipo']}).";
                }
                if ($contrato['dv'] !== '' && $tercero['dv'] !== '' && $contrato['dv'] !== $tercero['dv']) {
                    $avisos[] = 'El dígito de verificación no coincide con el del tercero.';
                }
            }

            foreach ($avisos as $mensaje) {
                if (count($analisis['avisos']) < $this->maxAvisos) {
                    $analisis['avisos'][] = ['fila' => (int) $contrato['numero'], 'columna' => 'CC_CONTRATADO', 'mensaje' => $mensaje];
                }
            }
        }

        $analisis['resumen']['sin_tercero'] = $sin;
    }

    private function estadosDeTerceros(array $filas, array $variables): array
    {
        if (count($filas) === 0 || !$this->usaTerceros($variables)) {
            return [];
        }

        $documentos = array_map(function (array $fila): string {
            return $this->lector->normalizarDocumento((string) $fila['cc']);
        }, $filas);

        $consulta = $this->terceros->consultar(['documentos' => $documentos]);
        if (!$consulta->getSuccess()) {
            return [];
        }

        $estados = [];
        foreach ($consulta->getDatos() as $documento => $tercero) {
            $estados[(string) $documento] = $tercero['existe'] ? 'existe' : ($tercero['inactivo'] ? 'inactivo' : 'no_existe');
        }

        return $estados;
    }

    private function decodificar(string $json): array
    {
        $datos = json_decode($json, true);

        return is_array($datos) ? $datos : [];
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
