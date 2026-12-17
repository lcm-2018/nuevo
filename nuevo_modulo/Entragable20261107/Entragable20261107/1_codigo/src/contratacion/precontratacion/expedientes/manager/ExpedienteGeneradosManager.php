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
use Src\Contratacion\Contratacion\Bandeja\Repositorio\BandejaRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteCargaRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteEmisionRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteGeneradosRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientesRepositorio;
use Throwable;

class ExpedienteGeneradosManager
{
    /** @var string */
    private $modulo = 'Documentos generados';
    /** @var int */
    private $opcion = 5302;
    /** @var string */
    private $faseContratacion = 'III';
    /** @var string */
    private $carpeta = 'emitidos';
    /** @var int */
    private $minutosReserva = 10;
    /** @var int */
    private $maxCambios = 2000;
    /** @var int */
    private $maxParrafo = 20000;
    /** @var int */
    private $minNota = 10;
    /** @var int */
    private $maxNota = 500;
    /** @var int */
    private $maxDetalle = 200;
    /** @var int */
    private $maxTextoDetalle = 200;
    /** @var string */
    private $tipoWord = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedientesRepositorio */
    private $expedientes;
    /** @var ExpedienteEmisionRepositorio */
    private $emisiones;
    /** @var ExpedienteCargaRepositorio */
    private $cargas;
    /** @var ExpedienteGeneradosRepositorio */
    private $repositorio;
    /** @var BandejaRepositorio */
    private $bandeja;
    /** @var ArchivosHelper */
    private $archivos;
    /** @var PlantillaWordHelper */
    private $word;
    /** @var LogEventosManager */
    private $logger;
    /** @var ControlAcceso|null */
    private $acceso;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->expedientes = new ExpedientesRepositorio($conexion);
        $this->emisiones   = new ExpedienteEmisionRepositorio($conexion);
        $this->cargas      = new ExpedienteCargaRepositorio($conexion);
        $this->repositorio = new ExpedienteGeneradosRepositorio($conexion);
        $this->bandeja     = new BandejaRepositorio($conexion);
        $this->archivos    = new ArchivosHelper();
        $this->word        = new PlantillaWordHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function contenido(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'contenido');
            if ($contexto === null) {
                return $respuesta;
            }

            $vigente = $this->repositorio->vigente($contexto['id_emision'], $contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento']);
            if ($vigente === null) {
                $this->rechazar($respuesta, 'contenido', 'El documento no está disponible.', $contexto['detalle']);
                return $respuesta;
            }

            $version = (int) ($datos['version'] ?? 0);
            $fila    = $version > 0 && $version !== (int) $vigente['version']
                ? $this->repositorio->porVersion($contexto['id_emision'], $contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento'], $version)
                : $vigente;
            if ($fila === null || !$this->archivos->existe($this->carpeta, (string) $fila['archivo'])) {
                $this->rechazar($respuesta, 'contenido', 'El archivo del documento no está disponible.', $contexto['detalle']);
                return $respuesta;
            }

            $esVigente = (int) $fila['id'] === (int) $vigente['id'];
            $motivo    = $this->motivoSoloLectura($contexto);
            $bloqueo   = null;
            $liberar   = false;

            if ($motivo === null && !$esVigente) {
                $motivo = 'Está viendo una versión anterior: solo consulta.';
            }

            if ($motivo === null) {
                $token = $this->token($datos);
                if ($token === '') {
                    $this->rechazar($respuesta, 'contenido', 'La solicitud no es válida.', $contexto['detalle']);
                    return $respuesta;
                }

                $ocupado = $this->repositorio->tomarBloqueo($contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento'], $this->idUsuario(), $this->actor()['usuario'], $token, $this->minutosReserva);
                if ($ocupado !== null) {
                    $motivo  = "El documento está en edición por {$ocupado['usuario']} hasta las " . substr($ocupado['vence'], 11, 5) . '.';
                    $bloqueo = ['usuario' => $ocupado['usuario'], 'vence' => $ocupado['vence']];
                    $liberar = $this->tienePermiso(5);
                }
            }

            $faltantes = json_decode((string) $fila['faltantes'], true);

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Documento consultado correctamente.');
            $respuesta->setDatos([
                'nombre'         => (string) $fila['nombre'],
                'version'        => (int) $fila['version'],
                'origen'         => (string) $fila['origen'],
                'es_vigente'     => $esVigente,
                'editable'       => $motivo === null,
                'motivo'         => (string) $motivo,
                'bloqueo'        => $bloqueo,
                'puede_liberar'  => $liberar,
                'minutos'        => $this->minutosReserva,
                'contenido'      => base64_encode((string) file_get_contents($this->archivos->ruta($this->carpeta, (string) $fila['archivo']))),
                'expediente'     => (string) $contexto['expediente']['codigo'],
                'contrato'       => $contexto['numero_contrato'],
                'contratista'    => (string) $contexto['contrato']['nombre'],
                'faltantes'      => array_map('strval', is_array($faltantes) ? $faltantes : []),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'contenido', $e);
        }

        return $respuesta;
    }

    public function guardar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();
        $temporal  = '';
        $nuevo     = '';

        try {
            $contexto = $this->contexto($datos, $respuesta, 'guardar');
            if ($contexto === null) {
                return $respuesta;
            }

            $motivo = $this->motivoSoloLectura($contexto);
            if ($motivo !== null) {
                $this->rechazar($respuesta, 'guardar', $motivo, $contexto['detalle']);
                return $respuesta;
            }

            $token = $this->token($datos);
            if ($token === '' || !$this->repositorio->renovarBloqueo($contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento'], $this->idUsuario(), $token, $this->minutosReserva)) {
                $this->rechazar($respuesta, 'guardar', 'Perdió la reserva del documento: vuelva a abrirlo para continuar.', $contexto['detalle']);
                return $respuesta;
            }

            $error = $this->validarNota((string) ($datos['nota'] ?? ''));
            if ($error !== null) {
                $this->rechazar($respuesta, 'guardar', $error, $contexto['detalle']);
                return $respuesta;
            }
            $nota = trim((string) $datos['nota']);

            $cambios = $this->normalizarCambios($datos['cambios'] ?? []);
            if (is_string($cambios)) {
                $this->rechazar($respuesta, 'guardar', $cambios, $contexto['detalle']);
                return $respuesta;
            }
            if (count($cambios) === 0) {
                $this->rechazar($respuesta, 'guardar', 'No hay cambios para guardar.', $contexto['detalle']);
                return $respuesta;
            }

            $vigente = $this->repositorio->vigente($contexto['id_emision'], $contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento']);
            if ($vigente === null || (int) $vigente['version'] !== (int) ($datos['version_base'] ?? 0)) {
                $this->rechazar($respuesta, 'guardar', 'El documento cambió mientras lo editaba. Ciérrelo y vuelva a abrirlo.', $contexto['detalle']);
                return $respuesta;
            }
            if (!$this->archivos->existe($this->carpeta, (string) $vigente['archivo'])) {
                $this->rechazar($respuesta, 'guardar', 'El archivo del documento no está disponible.', $contexto['detalle']);
                return $respuesta;
            }

            $temporal  = $this->archivos->temporal('docx');
            $resultado = $this->word->corregirTextos($this->archivos->ruta($this->carpeta, (string) $vigente['archivo']), $temporal, $cambios);
            if ($resultado['aplicados'] === 0) {
                $this->rechazar($respuesta, 'guardar', 'No fue posible aplicar los cambios en el documento.', $contexto['detalle']);
                return $respuesta;
            }

            $nuevo     = $this->archivos->guardarGenerado($temporal, $this->carpeta, 'docx');
            $faltantes = $this->word->marcadores($this->archivos->ruta($this->carpeta, $nuevo));

            $idNuevo = $this->repositorio->registrarVersion(
                (int) $vigente['id'],
                (int) $vigente['id'],
                $nuevo,
                $faltantes,
                'EDICION',
                $nota,
                $this->detalleCambios($cambios, $resultado),
                $this->idUsuario(),
                $this->actor()
            );
            if ($idNuevo === 0) {
                $this->archivos->borrar($this->carpeta, $nuevo);
                $nuevo = '';
                $this->rechazar($respuesta, 'guardar', 'El documento cambió mientras lo editaba. Ciérrelo y vuelva a abrirlo.', $contexto['detalle']);
                return $respuesta;
            }
            $nuevo = '';

            $respuesta->setSuccess(true);
            $respuesta->setMensaje($resultado['omitidos'] > 0
                ? "Se guardó una versión nueva con {$resultado['aplicados']} cambio(s); {$resultado['omitidos']} no se pudieron ubicar en el documento."
                : "Se guardó una versión nueva con {$resultado['aplicados']} cambio(s).");
            $respuesta->setDatos(['aplicados' => $resultado['aplicados'], 'omitidos' => $resultado['omitidos'], 'faltantes' => count($faltantes)]);
            $this->logger->info($this->modulo, 'guardar', "Editó «{$vigente['nombre']}» del contrato {$contexto['numero_contrato']} (expediente {$contexto['expediente']['codigo']}): {$resultado['aplicados']} cambio(s), versión posterior a {$vigente['version']}. Nota: {$nota}");
        } catch (Throwable $e) {
            if ($nuevo !== '') {
                $this->archivos->borrar($this->carpeta, $nuevo);
            }
            $this->fallo($respuesta, 'guardar', $e);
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
        $nuevo     = '';

        try {
            $contexto = $this->contexto($datos, $respuesta, 'restaurar');
            if ($contexto === null) {
                return $respuesta;
            }

            $motivo = $this->motivoSoloLectura($contexto);
            if ($motivo !== null) {
                $this->rechazar($respuesta, 'restaurar', $motivo, $contexto['detalle']);
                return $respuesta;
            }

            $token = $this->token($datos);
            if ($token === '' || !$this->repositorio->renovarBloqueo($contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento'], $this->idUsuario(), $token, $this->minutosReserva)) {
                $this->rechazar($respuesta, 'restaurar', 'Perdió la reserva del documento: vuelva a abrirlo para continuar.', $contexto['detalle']);
                return $respuesta;
            }

            $error = $this->validarNota((string) ($datos['nota'] ?? ''));
            if ($error !== null) {
                $this->rechazar($respuesta, 'restaurar', $error, $contexto['detalle']);
                return $respuesta;
            }
            $nota = trim((string) $datos['nota']);

            $vigente = $this->repositorio->vigente($contexto['id_emision'], $contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento']);
            $destino = $this->repositorio->porVersion($contexto['id_emision'], $contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento'], (int) ($datos['version'] ?? 0));
            if ($vigente === null || $destino === null || (int) $destino['id'] === (int) $vigente['id'] || !$this->archivos->existe($this->carpeta, (string) $destino['archivo'])) {
                $this->rechazar($respuesta, 'restaurar', 'La versión indicada no se puede restaurar.', $contexto['detalle']);
                return $respuesta;
            }
            if ((int) $vigente['version'] !== (int) ($datos['version_base'] ?? 0)) {
                $this->rechazar($respuesta, 'restaurar', 'El documento cambió mientras lo editaba. Ciérrelo y vuelva a abrirlo.', $contexto['detalle']);
                return $respuesta;
            }

            $nuevo     = $this->archivos->copiar($this->carpeta, (string) $destino['archivo']);
            $faltantes = json_decode((string) $destino['faltantes'], true);

            $idNuevo = $this->repositorio->registrarVersion(
                (int) $vigente['id'],
                (int) $destino['id'],
                $nuevo,
                array_map('strval', is_array($faltantes) ? $faltantes : []),
                'RESTAURACION',
                $nota,
                ['restaurada' => (int) $destino['version'], 'sobre' => (int) $vigente['version']],
                $this->idUsuario(),
                $this->actor()
            );
            if ($idNuevo === 0) {
                $this->archivos->borrar($this->carpeta, $nuevo);
                $nuevo = '';
                $this->rechazar($respuesta, 'restaurar', 'El documento cambió mientras lo editaba. Ciérrelo y vuelva a abrirlo.', $contexto['detalle']);
                return $respuesta;
            }
            $nuevo = '';

            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Se restauró la versión {$destino['version']} como una versión nueva.");
            $respuesta->setDatos([]);
            $this->logger->info($this->modulo, 'restaurar', "Restauró la versión {$destino['version']} de «{$vigente['nombre']}» del contrato {$contexto['numero_contrato']} (expediente {$contexto['expediente']['codigo']}). Nota: {$nota}");
        } catch (Throwable $e) {
            if ($nuevo !== '') {
                $this->archivos->borrar($this->carpeta, $nuevo);
            }
            $this->fallo($respuesta, 'restaurar', $e);
        }

        return $respuesta;
    }

    public function trazabilidad(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'trazabilidad');
            if ($contexto === null) {
                return $respuesta;
            }

            $lista = [];
            foreach ($this->repositorio->versiones($contexto['id_emision'], $contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento']) as $fila) {
                $detalle = $fila['cambios'] !== null ? json_decode((string) $fila['cambios'], true) : null;
                $lista[] = [
                    'version'        => (int) $fila['version'],
                    'origen'         => (string) $fila['origen'],
                    'accion'         => $fila['accion'] !== null ? (string) $fila['accion'] : (string) $fila['origen'],
                    'vigente'        => (int) $fila['vigente'] === 1,
                    'nota'           => (string) ($fila['nota'] ?? ''),
                    'usuario'        => (string) ($fila['usuario_traza'] ?? $fila['usuario_reg'] ?? ''),
                    'fecha'          => (string) $fila['fec_reg'],
                    'version_origen' => $fila['version_origen'] !== null ? (int) $fila['version_origen'] : null,
                    'detalle'        => is_array($detalle) ? $detalle : null,
                ];
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Trazabilidad consultada correctamente.');
            $respuesta->setDatos($lista);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'trazabilidad', $e);
        }

        return $respuesta;
    }

    public function descargarVersion(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'descargarVersion');
            if ($contexto === null) {
                return $respuesta;
            }

            $fila = $this->repositorio->porVersion($contexto['id_emision'], $contexto['id_contrato'], $contexto['tipo'], $contexto['id_documento'], (int) ($datos['version'] ?? 0));
            if ($fila === null || !$this->archivos->existe($this->carpeta, (string) $fila['archivo'])) {
                $this->rechazar($respuesta, 'descargarVersion', 'La versión no está disponible.', $contexto['detalle']);
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Versión descargada correctamente.');
            $respuesta->setDatos([
                'nombre'    => $this->nombreSeguro($contexto['numero_contrato']) . '_' . $this->nombreSeguro((string) $fila['nombre']) . '_v' . (int) $fila['version'] . '.docx',
                'tipo'      => $this->tipoWord,
                'contenido' => base64_encode((string) file_get_contents($this->archivos->ruta($this->carpeta, (string) $fila['archivo']))),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descargarVersion', $e);
        }

        return $respuesta;
    }

    public function renovar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $referencia = $this->referencia($datos);
            $token      = $this->token($datos);
            $renovado   = $referencia !== null && $token !== ''
                && $this->repositorio->renovarBloqueo($referencia['id_contrato'], $referencia['tipo'], $referencia['id_documento'], $this->idUsuario(), $token, $this->minutosReserva);

            $respuesta->setSuccess($renovado);
            $respuesta->setMensaje($renovado ? 'Reserva renovada.' : 'Perdió la reserva del documento.');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'renovar', $e);
        }

        return $respuesta;
    }

    public function liberar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $referencia = $this->referencia($datos);
            $token      = $this->token($datos);
            if ($referencia !== null && $token !== '') {
                $this->repositorio->liberarBloqueo($referencia['id_contrato'], $referencia['tipo'], $referencia['id_documento'], $this->idUsuario(), $token);
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Reserva liberada.');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'liberar', $e);
        }

        return $respuesta;
    }

    public function forzarLiberacion(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $referencia = $this->referencia($datos);
            if ($referencia === null) {
                $this->rechazar($respuesta, 'forzarLiberacion', 'La solicitud no es válida.', '');
                return $respuesta;
            }

            $usuario = $this->repositorio->forzarLiberacion($referencia['id_contrato'], $referencia['tipo'], $referencia['id_documento']);
            if ($usuario === null) {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('El documento ya estaba libre.');
                $respuesta->setDatos([]);
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje("Se liberó la reserva de {$usuario}.");
            $respuesta->setDatos([]);
            $this->logger->advertencia($this->modulo, 'forzarLiberacion', "Liberó la reserva de {$usuario} sobre el documento {$referencia['tipo']}:{$referencia['id_documento']} del contrato {$referencia['id_contrato']}.");
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'forzarLiberacion', $e);
        }

        return $respuesta;
    }

    private function referencia(array $datos): ?array
    {
        $tipo = (string) ($datos['tipo'] ?? '');
        if ($tipo !== 'DOCUMENTO') {
            return null;
        }

        $idContrato = (int) ($datos['id_contrato'] ?? 0);
        if ($idContrato <= 0) {
            return null;
        }

        return ['id_contrato' => $idContrato, 'tipo' => $tipo, 'id_documento' => (int) ($datos['id_documento'] ?? 0)];
    }

    private function contexto(array $datos, Respuesta $respuesta, string $accion): ?array
    {
        $referencia = $this->referencia($datos);
        $id         = (int) ($datos['id'] ?? 0);
        if ($referencia === null || $id <= 0) {
            $this->rechazar($respuesta, $accion, 'La solicitud no es válida.', "expediente {$id}");
            return null;
        }

        $detalle    = "expediente {$id}, contrato {$referencia['id_contrato']}, {$referencia['tipo']}:{$referencia['id_documento']}";
        $expediente = $this->expedientes->obtenerPorId($id);
        if ($expediente === null || (string) $expediente['estado'] !== 'EMITIDO') {
            $this->rechazar($respuesta, $accion, 'Solo se pueden consultar y editar los documentos de un expediente emitido.', $detalle);
            return null;
        }

        $emision = $this->emisiones->obtenerVigente($id);
        $carga   = $this->cargas->obtenerVigente($id);
        if ($emision === null || $carga === null || (int) $carga['id'] !== (int) $emision['id_carga']) {
            $this->rechazar($respuesta, $accion, 'No se encontró la emisión vigente del expediente.', $detalle);
            return null;
        }

        $contrato = $this->cargas->obtenerContrato((int) $carga['id'], $referencia['id_contrato']);
        if ($contrato === null) {
            $this->rechazar($respuesta, $accion, 'El contrato no pertenece a la carga del expediente.', $detalle);
            return null;
        }

        $valores = json_decode((string) $contrato['datos'], true);
        $numero  = is_array($valores) ? trim((string) ($valores['NUMERO_CONTRATO'] ?? '')) : '';

        return [
            'id'              => $id,
            'id_emision'      => (int) $emision['id'],
            'id_contrato'     => $referencia['id_contrato'],
            'tipo'            => $referencia['tipo'],
            'id_documento'    => $referencia['id_documento'],
            'expediente'      => $expediente,
            'contrato'        => $contrato,
            'numero_contrato' => $numero !== '' ? $numero : 'fila' . (int) $contrato['numero'],
            'detalle'         => $detalle,
        ];
    }

    private function motivoSoloLectura(array $contexto): ?string
    {
        if (!$this->tienePermiso(3)) {
            return 'No tiene permiso de modificación: el documento se muestra en modo consulta.';
        }

        $etapa = $this->bandeja->etapaDeContrato($contexto['id_contrato'], $this->faseContratacion);
        if ($etapa !== null && $etapa !== 'DEVUELTO') {
            return 'El contrato está en Contratación: solo se puede consultar. Se edita desde allí o después de devolverlo.';
        }

        return null;
    }

    private function validarNota(string $nota): ?string
    {
        $largo = mb_strlen(trim($nota));
        if ($largo < $this->minNota || $largo > $this->maxNota) {
            return "La nota de la edición debe tener entre {$this->minNota} y {$this->maxNota} caracteres.";
        }

        return null;
    }

    /**
     * @param mixed $cambios
     * @return array|string
     */
    private function normalizarCambios($cambios)
    {
        if (!is_array($cambios) || count($cambios) > $this->maxCambios) {
            return 'La lista de cambios no es válida.';
        }

        $lista = [];
        foreach ($cambios as $cambio) {
            if (!is_array($cambio) || !isset($cambio['original'], $cambio['nuevo'], $cambio['ordinal'])) {
                return 'La lista de cambios no es válida.';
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

    private function detalleCambios(array $cambios, array $resultado): array
    {
        $detalle = [];
        foreach (array_slice($cambios, 0, $this->maxDetalle) as $cambio) {
            $detalle[] = [
                'antes'   => mb_substr((string) $cambio['original'], 0, $this->maxTextoDetalle),
                'despues' => mb_substr((string) $cambio['nuevo'], 0, $this->maxTextoDetalle),
            ];
        }

        return ['total' => count($cambios), 'aplicados' => $resultado['aplicados'], 'omitidos' => $resultado['omitidos'], 'detalle' => $detalle];
    }

    private function token(array $datos): string
    {
        $token = (string) ($datos['token'] ?? '');

        return preg_match('/^[a-f0-9]{32}$/', $token) === 1 ? $token : '';
    }

    private function nombreSeguro(string $texto): string
    {
        $mapa  = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'Ü' => 'U'];
        $texto = (string) preg_replace('/[^A-Za-z0-9_\-]+/', '_', strtr($texto, $mapa));
        $texto = substr(trim($texto, '_'), 0, 80);

        return $texto !== '' ? $texto : 'archivo';
    }

    private function rechazar(Respuesta $respuesta, string $accion, string $mensaje, string $detalle): void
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

    private function actor(): array
    {
        return ['usuario' => (string) (Sesion::User() ?: 'Sistema'), 'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')];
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
