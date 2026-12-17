<?php

declare(strict_types=1);

namespace Src\Contratacion\Ejecucion\Pagos\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Contratacion\Expediente\Repositorio\ExpedienteContractualRepositorio;
use Src\Contratacion\Ejecucion\Datos\Repositorio\DatosEjecucionRepositorio;
use Src\Contratacion\Ejecucion\Pagos\Helper\PagosHelper;
use Src\Contratacion\Ejecucion\Pagos\Repositorio\PagosRepositorio;
use Throwable;

class PagosManager
{
    /** @var string */
    private $modulo = 'Control de pagos';
    /** @var string */
    private $fase = 'IV';
    /** @var int */
    private $opcion = 5306;
    /** @var int */
    private $maxNota = 500;
    /** @var int */
    private $minReferencia = 3;
    /** @var int */
    private $maxReferencia = 60;
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var PagosRepositorio */
    private $repositorio;
    /** @var ExpedienteContractualRepositorio */
    private $contractual;
    /** @var DatosEjecucionRepositorio */
    private $ejecucion;
    /** @var PagosHelper */
    private $helper;
    /** @var LogEventosManager */
    private $logger;
    /** @var ControlAcceso|null */
    private $acceso;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new PagosRepositorio($conexion);
        $this->contractual = new ExpedienteContractualRepositorio($conexion);
        $this->ejecucion   = new DatosEjecucionRepositorio($conexion);
        $this->helper      = new PagosHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function listar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id       = (int) ($datos['id'] ?? 0);
            $contrato = $this->contractual->contrato($id, $this->fase);
            if ($contrato === null) {
                $this->rechazar($respuesta, 'listar', 'El contrato no está disponible.', "id {$id}");
                return $respuesta;
            }

            $editable  = $this->editable($contrato);
            $ejecucion = $this->ejecucion->obtener($id);
            $filas     = $this->repositorio->listar($id);

            $cuotas   = [];
            $pagadas  = 0;
            $pendientesAntes = false;
            foreach ($filas as $fila) {
                $cuotas[] = $this->helper->cuota($fila, $editable, $pendientesAntes);
                if ((string) $fila['estado'] === 'PAGADA') {
                    $pagadas++;
                }
                if ((string) $fila['estado'] === 'PENDIENTE') {
                    $pendientesAntes = true;
                }
            }

            $total  = $ejecucion === null ? '0' : (string) (int) round((float) $ejecucion['valor_contrato']);
            $pagado = (string) (int) round((float) $this->repositorio->totalPagado($id));

            $informes = array_map(function (array $informe): array {
                return [
                    'id'      => (int) $informe['id'],
                    'codigo'  => (string) $informe['codigo'],
                    'periodo' => $this->helper->fecha((string) $informe['fecha_inicio']) . ' a ' . $this->helper->fecha((string) $informe['fecha_fin']),
                    'avance'  => (int) $informe['avance'],
                ];
            }, $this->repositorio->informesDisponibles($id));

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Pagos consultados correctamente.');
            $respuesta->setDatos([
                'editable'          => $editable,
                'hay_datos'         => $ejecucion !== null,
                'puede_generar'     => $editable && $ejecucion !== null && !$this->repositorio->hayCuotasCerradas($id),
                'motivo_generar'    => $this->motivoGenerar($editable, $ejecucion !== null, $this->repositorio->hayCuotasCerradas($id)),
                'cuotas'            => $cuotas,
                'informes'          => $informes,
                'resumen'           => [
                    'total_cuotas' => count($cuotas),
                    'pagadas'      => $pagadas,
                    'valor_total'  => $this->helper->pesos($total),
                    'valor_pagado' => $this->helper->pesos($pagado),
                    'saldo'        => $this->helper->pesos((string) max(0, (int) $total - (int) $pagado)),
                ],
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'listar', $e);
        }

        return $respuesta;
    }

    public function generarCalendario(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'generarCalendario');
            if ($contexto === null) {
                return $respuesta;
            }
            [$id, $contrato] = $contexto;

            $ejecucion = $this->ejecucion->obtener($id);
            if ($ejecucion === null) {
                $this->rechazar($respuesta, 'generarCalendario', 'Registre primero los datos de ejecución en el formulario del Acta de Inicio.', "id {$id}");
                return $respuesta;
            }
            if ($this->repositorio->hayCuotasCerradas($id)) {
                $this->rechazar($respuesta, 'generarCalendario', 'Ya hay cuotas certificadas o pagadas: el calendario no se puede regenerar.', "id {$id}");
                return $respuesta;
            }

            $cuotas = $this->helper->calendario($ejecucion);
            if (count($cuotas) === 0) {
                $this->rechazar($respuesta, 'generarCalendario', 'Los datos de ejecución no permiten calcular las cuotas.', "id {$id}");
                return $respuesta;
            }

            $actor = $this->actor();
            $generado = $this->repositorio->reemplazarCalendario($id, $cuotas, $this->idUsuario(), [
                'accion'  => 'PAGO_CALENDARIO',
                'resumen' => 'Calendario de pagos generado: ' . count($cuotas) . ' cuota(s) por ' . $this->helper->pesos((string) (int) round((float) $ejecucion['valor_contrato'])) . '.',
                'cambios' => ['cuotas' => count($cuotas), 'valor_contrato' => (string) (int) round((float) $ejecucion['valor_contrato'])],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ]);
            if (!$generado) {
                $this->rechazar($respuesta, 'generarCalendario', 'Ya hay cuotas certificadas o pagadas, o el contrato cambió: el calendario no se puede regenerar. Actualice la pantalla.', "id {$id}");
                return $respuesta;
            }

            $this->logger->info($this->modulo, 'generarCalendario', "Contrato {$contrato['numero_contrato']} (id {$id}): calendario de " . count($cuotas) . ' cuota(s) generado.');
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Se generó el calendario de ' . count($cuotas) . ' cuota(s).');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'generarCalendario', $e);
        }

        return $respuesta;
    }

    public function editar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'editar');
            if ($contexto === null) {
                return $respuesta;
            }
            [$id, $contrato] = $contexto;

            $cuota = $this->repositorio->obtener($id, (int) ($datos['id_cuota'] ?? 0));
            if ($cuota === null || (string) $cuota['estado'] !== 'PENDIENTE') {
                $this->rechazar($respuesta, 'editar', 'Solo se puede editar una cuota pendiente.', "contrato {$id}");
                return $respuesta;
            }

            $valor = $this->helper->enteroPositivo((string) ($datos['valor'] ?? ''));
            $fecha = $this->helper->fechaValida(trim((string) ($datos['fecha_prevista'] ?? '')));
            if ($valor === null || $fecha === null) {
                $this->rechazar($respuesta, 'editar', 'Indique un valor entero mayor que cero, sin decimales, y una fecha prevista válida.', "contrato {$id}");
                return $respuesta;
            }

            $ejecucion = $this->ejecucion->obtener($id);
            $limite    = null;
            if ($ejecucion !== null) {
                $total  = (int) round((float) $ejecucion['valor_contrato']);
                $limite = $total;
                $suma  = (int) round((float) $this->repositorio->sumaValores($id, (int) $cuota['id'])) + (int) $valor;
                if ($suma > $total) {
                    $this->rechazar($respuesta, 'editar', 'La suma de las cuotas (' . $this->helper->pesos((string) $suma) . ') supera el valor del contrato (' . $this->helper->pesos((string) $total) . ').', "contrato {$id}");
                    return $respuesta;
                }
                $inicio = $this->helper->fechaValida((string) $ejecucion['fecha_inicio']);
                if ($inicio !== null && $fecha < $inicio) {
                    $this->rechazar($respuesta, 'editar', 'La fecha prevista no puede ser anterior al inicio de la ejecución (' . $inicio->format('d/m/Y') . ').', "contrato {$id}");
                    return $respuesta;
                }
            }

            $actor = $this->actor();
            $ok = $this->repositorio->editar($id, (int) $cuota['id'], $valor, $fecha->format('Y-m-d'), $this->idUsuario(), [
                'accion'  => 'PAGO_EDICION',
                'resumen' => "Cuota {$cuota['numero_cuota']} editada: " . $this->helper->pesos($valor) . ', prevista ' . $fecha->format('d/m/Y') . '.',
                'cambios' => ['cuota' => (int) $cuota['numero_cuota'], 'antes' => ['valor' => (string) (int) round((float) $cuota['valor']), 'fecha' => (string) $cuota['fecha_prevista']], 'despues' => ['valor' => $valor, 'fecha' => $fecha->format('Y-m-d')]],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ], $limite);
            if (!$ok) {
                $this->rechazar($respuesta, 'editar', 'La cuota cambió mientras la editaba. Actualice la pantalla e intente de nuevo.', "contrato {$id}");
                return $respuesta;
            }

            $this->logger->info($this->modulo, 'editar', "Contrato {$contrato['numero_contrato']} (id {$id}): cuota {$cuota['numero_cuota']} editada.");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Cuota actualizada correctamente.');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'editar', $e);
        }

        return $respuesta;
    }

    public function certificar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'certificar');
            if ($contexto === null) {
                return $respuesta;
            }
            [$id, $contrato] = $contexto;

            $cuota = $this->repositorio->obtener($id, (int) ($datos['id_cuota'] ?? 0));
            if ($cuota === null || (string) $cuota['estado'] !== 'PENDIENTE') {
                $this->rechazar($respuesta, 'certificar', 'Solo se puede certificar una cuota pendiente.', "contrato {$id}");
                return $respuesta;
            }
            if ($this->repositorio->pendientesAnteriores($id, (int) $cuota['numero_cuota']) > 0) {
                $this->rechazar($respuesta, 'certificar', 'Certifique antes las cuotas anteriores.', "contrato {$id}, cuota {$cuota['numero_cuota']}");
                return $respuesta;
            }

            $idInforme = (int) ($datos['id_informe'] ?? 0);
            if ($idInforme <= 0 || !$this->repositorio->informeDisponible($id, $idInforme)) {
                $this->rechazar($respuesta, 'certificar', 'Seleccione un informe de supervisión aprobado que no esté usado en otra cuota.', "contrato {$id}");
                return $respuesta;
            }

            $observacion = trim((string) ($datos['observacion'] ?? ''));
            if (mb_strlen($observacion) > $this->maxNota) {
                $this->rechazar($respuesta, 'certificar', "La observación no puede superar {$this->maxNota} caracteres.", "contrato {$id}");
                return $respuesta;
            }

            $actor = $this->actor();
            $ok = $this->repositorio->certificar($id, (int) $cuota['id'], $idInforme, $observacion !== '' ? $observacion : null, $this->idUsuario(), [
                'accion'  => 'PAGO_CERTIFICACION',
                'resumen' => "Cuota {$cuota['numero_cuota']} certificada con el informe {$idInforme}.",
                'cambios' => ['cuota' => (int) $cuota['numero_cuota'], 'id_informe' => $idInforme, 'observacion' => $observacion],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ]);
            if (!$ok) {
                $this->rechazar($respuesta, 'certificar', 'La cuota cambió mientras la editaba. Actualice la pantalla e intente de nuevo.', "contrato {$id}");
                return $respuesta;
            }

            $this->logger->info($this->modulo, 'certificar', "Contrato {$contrato['numero_contrato']} (id {$id}): cuota {$cuota['numero_cuota']} certificada.");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Cuota certificada correctamente.');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'certificar', $e);
        }

        return $respuesta;
    }

    public function descertificar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'descertificar');
            if ($contexto === null) {
                return $respuesta;
            }
            [$id, $contrato] = $contexto;

            $cuota = $this->repositorio->obtener($id, (int) ($datos['id_cuota'] ?? 0));
            if ($cuota === null || (string) $cuota['estado'] !== 'CERTIFICADA') {
                $this->rechazar($respuesta, 'descertificar', 'Solo se puede quitar la certificación de una cuota certificada y sin pagar.', "contrato {$id}");
                return $respuesta;
            }

            $observacion = trim((string) ($datos['observacion'] ?? ''));
            if (mb_strlen($observacion) < 10 || mb_strlen($observacion) > $this->maxNota) {
                $this->rechazar($respuesta, 'descertificar', "Indique el motivo (entre 10 y {$this->maxNota} caracteres).", "contrato {$id}");
                return $respuesta;
            }

            $actor = $this->actor();
            $ok = $this->repositorio->descertificar($id, (int) $cuota['id'], $observacion, $this->idUsuario(), [
                'accion'  => 'PAGO_DESCERTIFICACION',
                'resumen' => "Cuota {$cuota['numero_cuota']}: se quitó la certificación.",
                'cambios' => ['cuota' => (int) $cuota['numero_cuota'], 'motivo' => $observacion],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ]);
            if (!$ok) {
                $this->rechazar($respuesta, 'descertificar', 'La cuota cambió mientras la editaba. Actualice la pantalla e intente de nuevo.', "contrato {$id}");
                return $respuesta;
            }

            $this->logger->info($this->modulo, 'descertificar', "Contrato {$contrato['numero_contrato']} (id {$id}): cuota {$cuota['numero_cuota']} sin certificación.");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Se quitó la certificación de la cuota.');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'descertificar', $e);
        }

        return $respuesta;
    }

    public function registrarPago(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $contexto = $this->contexto($datos, $respuesta, 'registrarPago');
            if ($contexto === null) {
                return $respuesta;
            }
            [$id, $contrato] = $contexto;

            $cuota = $this->repositorio->obtener($id, (int) ($datos['id_cuota'] ?? 0));
            if ($cuota === null || (string) $cuota['estado'] !== 'CERTIFICADA') {
                $this->rechazar($respuesta, 'registrarPago', 'Solo se puede registrar el pago de una cuota certificada.', "contrato {$id}");
                return $respuesta;
            }

            $fecha = $this->helper->fechaValida(trim((string) ($datos['fecha_pago'] ?? '')));
            $valor = $this->helper->enteroPositivo((string) ($datos['valor_pagado'] ?? ''));
            $referencia = trim((string) ($datos['referencia'] ?? ''));
            if ($fecha === null || $valor === null) {
                $this->rechazar($respuesta, 'registrarPago', 'Indique una fecha de pago válida y un valor pagado entero mayor que cero, sin decimales.', "contrato {$id}");
                return $respuesta;
            }
            if (mb_strlen($referencia) < $this->minReferencia || mb_strlen($referencia) > $this->maxReferencia) {
                $this->rechazar($respuesta, 'registrarPago', "La referencia del pago debe tener entre {$this->minReferencia} y {$this->maxReferencia} caracteres.", "contrato {$id}");
                return $respuesta;
            }

            $ejecucion = $this->ejecucion->obtener($id);
            $limite    = null;
            if ($ejecucion !== null) {
                $total  = (int) round((float) $ejecucion['valor_contrato']);
                $limite = $total;
                $suma  = (int) round((float) $this->repositorio->totalPagado($id)) + (int) $valor;
                if ($suma > $total) {
                    $this->rechazar($respuesta, 'registrarPago', 'Lo pagado (' . $this->helper->pesos((string) $suma) . ') superaría el valor del contrato (' . $this->helper->pesos((string) $total) . ').', "contrato {$id}");
                    return $respuesta;
                }
            }

            $actor = $this->actor();
            $ok = $this->repositorio->pagar($id, (int) $cuota['id'], $fecha->format('Y-m-d'), $valor, $referencia, $this->idUsuario(), [
                'accion'  => 'PAGO_REGISTRO',
                'resumen' => "Cuota {$cuota['numero_cuota']} pagada: " . $this->helper->pesos($valor) . ", referencia {$referencia}.",
                'cambios' => ['cuota' => (int) $cuota['numero_cuota'], 'fecha_pago' => $fecha->format('Y-m-d'), 'valor_pagado' => $valor, 'referencia' => $referencia],
                'usuario' => $actor['usuario'],
                'ip'      => $actor['ip'],
            ], $limite);
            if (!$ok) {
                $this->rechazar($respuesta, 'registrarPago', 'La cuota cambió mientras la editaba. Actualice la pantalla e intente de nuevo.', "contrato {$id}");
                return $respuesta;
            }

            $this->logger->info($this->modulo, 'registrarPago', "Contrato {$contrato['numero_contrato']} (id {$id}): pago de la cuota {$cuota['numero_cuota']} registrado.");
            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Pago registrado correctamente.');
            $respuesta->setDatos([]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'registrarPago', $e);
        }

        return $respuesta;
    }

    /**
     * @return array{0:int, 1:array}|null
     */
    private function contexto(array $datos, Respuesta $respuesta, string $accion): ?array
    {
        $id       = (int) ($datos['id'] ?? 0);
        $contrato = $this->contractual->contrato($id, $this->fase);
        if ($contrato === null) {
            $this->rechazar($respuesta, $accion, 'El contrato no está disponible.', "id {$id}");
            return null;
        }
        if (!$this->editable($contrato)) {
            $this->rechazar($respuesta, $accion, 'El contrato no admite cambios en su etapa actual.', "id {$id}, etapa {$contrato['etapa']}");
            return null;
        }

        return [$id, $contrato];
    }

    private function motivoGenerar(bool $editable, bool $hayDatos, bool $hayCerradas): string
    {
        if (!$editable) {
            return 'El contrato no admite cambios (etapa cerrada o sin permiso).';
        }
        if (!$hayDatos) {
            return 'Registre primero la fecha de inicio, el plazo, el valor y las cuotas en el formulario del Acta de Inicio.';
        }

        return $hayCerradas ? 'Ya hay cuotas certificadas o pagadas: el calendario no se puede regenerar.' : '';
    }

    private function editable(array $contrato): bool
    {
        return (string) $contrato['etapa'] === 'ACTIVA' && $this->tienePermiso(3);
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
}
