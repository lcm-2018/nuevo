<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Manager;

use Config\Clases\Conexion;
use Src\Common\Comunes\ControlAcceso;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\ExtractorRepositorio;
use Src\Contratacion\Configuracion\Paquetes\Repositorio\PaquetesRepositorio;
use Src\Contratacion\Configuracion\Variables\Helper\ReglasVariablesHelper;
use Src\Contratacion\Configuracion\Variables\Repositorio\VariablesRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Helper\ExcelCargaHelper;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedienteDocumentosRepositorio;
use Src\Contratacion\Precontratacion\Expedientes\Repositorio\ExpedientesRepositorio;
use Throwable;

class ExpedienteExcelManager
{
    /** @var string */
    private $modulo = 'Carga masiva del expediente';
    /** @var int */
    private $opcion = 5302;
    /** @var ControlAcceso|null */
    private $acceso;
    /** @var string */
    private $categoriaGenerales = 'Generales';
    /** @var string */
    private $categoriaFormulario = 'formulario';
    /** @var string */
    private $tipoExcel = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ExpedientesRepositorio */
    private $expedientes;
    /** @var string[] */
    private $fasesContratacion = ['III'];
    /** @var ExpedienteDocumentosRepositorio */
    private $decisiones;
    /** @var PaquetesRepositorio */
    private $paquetes;
    /** @var ExtractorRepositorio */
    private $documentos;
    /** @var VariablesRepositorio */
    private $catalogo;
    /** @var ExcelCargaHelper */
    private $excel;
    /** @var ReglasVariablesHelper */
    private $reglas;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->expedientes = new ExpedientesRepositorio($conexion);
        $this->decisiones  = new ExpedienteDocumentosRepositorio($conexion);
        $this->paquetes    = new PaquetesRepositorio($conexion);
        $this->documentos  = new ExtractorRepositorio($conexion);
        $this->catalogo    = new VariablesRepositorio($conexion);
        $this->excel       = new ExcelCargaHelper();
        $this->reglas      = new ReglasVariablesHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function hojas(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $plan = $this->plan((int) ($datos['id'] ?? 0), $respuesta, 'hojas');
            if ($plan === null) {
                return $respuesta;
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Hojas consultadas correctamente.');
            $respuesta->setDatos([
                'contrato'             => $plan['contrato'] !== null ? $this->resumen($plan['contrato']) : null,
                'documentos'           => array_map([$this, 'resumen'], $plan['documentos']),
                'sin_decidir'          => $plan['sin_decidir'],
                'sin_variables'        => $plan['sin_variables'],
                'puedeCargar'          => $plan['expediente']['estado'] === 'BORRADOR' && $this->tienePermiso(3),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'hojas', $e);
        }

        return $respuesta;
    }

    public function plantilla(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $id   = (int) ($datos['id'] ?? 0);
            $plan = $this->plan($id, $respuesta, 'plantilla');
            if ($plan === null) {
                return $respuesta;
            }

            $grupos = $this->grupos($plan);

            $expediente = $plan['expediente'];
            $contenido  = $this->excel->construir([
                'id'       => $expediente['id'],
                'codigo'   => $expediente['codigo'],
                'generado' => date('Y-m-d H:i'),
            ], $grupos);

            $nombre = 'plantilla_carga_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $expediente['codigo']) . '.xlsx';

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Excel generado correctamente.');
            $respuesta->setDatos([
                'nombre'    => $nombre,
                'tipo'      => $this->tipoExcel,
                'contenido' => base64_encode($contenido),
            ]);
            $this->logger->info($this->modulo, 'plantilla', "Excel de carga generado para el expediente {$id} ({$expediente['codigo']}) con " . count($grupos) . ' hoja(s) de carga.');
        } catch (Throwable $e) {
            $this->fallo($respuesta, 'plantilla', $e);
        }

        return $respuesta;
    }

    public function esperadas(int $id, string $accion): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $plan = $this->plan($id, $respuesta, $accion);
            if ($plan === null) {
                return $respuesta;
            }

            $variables = $this->excel->variables($this->grupos($plan));

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Variables esperadas consultadas correctamente.');
            $respuesta->setDatos([
                'expediente' => $plan['expediente'],
                'variables'  => $variables,
                'huella'     => $this->excel->huella($variables),
            ]);
        } catch (Throwable $e) {
            $this->fallo($respuesta, $accion, $e);
        }

        return $respuesta;
    }

    private function grupos(array $plan): array
    {
        $documentos = array_values(array_filter($plan['documentos'], function (array $documento): bool {
            return count($documento['columnas']) > 0;
        }));

        $grupos = [['modo' => 'CONTRATOS', 'documentos' => $plan['contrato_docs']]];
        if (count($documentos) > 0) {
            $grupos[] = ['modo' => 'DOCUMENTOS', 'documentos' => $documentos];
        }

        return $grupos;
    }

    private function resumen(array $hoja): array
    {
        return [
            'nombre'    => $hoja['titulo'],
            'tipo'      => $hoja['tipo'],
            'variables' => count($hoja['columnas']),
            'detalle'   => array_map(function (array $columna): array {
                return ['tag' => $columna['tag'], 'descripcion' => $columna['descripcion'], 'categoria' => $columna['categoria'], 'fija' => !empty($columna['fija']), 'lista' => !empty($columna['opciones']), 'desde' => $columna['desde'] ?? []];
            }, $hoja['columnas']),
            'derivadas' => $hoja['derivadas'] ?? [],
        ];
    }

    private function plan(int $id, Respuesta $respuesta, string $accion): ?array
    {
        $expediente = $this->expedientes->obtenerPorId($id);
        if ($expediente === null) {
            $this->rechazar($respuesta, $accion, 'El expediente no existe.', "id {$id}");
            return null;
        }

        if ($expediente['estado'] === 'ANULADO') {
            $this->rechazar($respuesta, $accion, 'El expediente está anulado.', "id {$id}");
            return null;
        }

        $idModalidad = (int) $expediente['id_modalidad'];
        $descripcion = [];
        foreach ($this->catalogo->listarActivas() as $variable) {
            $descripcion[(string) $variable['tag']] = $variable;
        }

        $documentos   = [];
        $sinVariables = [];
        $sinDecidir   = 0;

        $columnasContrato = $this->columnasFijas();
        $propias          = array_column($columnasContrato, 'tag');
        $contrato         = ['titulo' => 'Datos del contratado', 'tipo' => 'CONTRATO', 'id_documento' => 0, 'columnas' => $columnasContrato, 'derivadas' => []];

        $extras     = [];
        $decisiones = $this->decisiones->decisiones($id);
        foreach ($this->paquetes->listarPorModalidad($idModalidad, array_merge($this->decisiones->fasesPrecontratacion(), $this->fasesContratacion)) as $fila) {
            if ((int) $fila['documento_estado'] !== 1) {
                continue;
            }

            $idDocumento = (int) $fila['id_documento'];
            $aplica      = in_array((string) $fila['fase_codigo'], $this->fasesContratacion, true) || $fila['tipo'] === 'OBLIGATORIO' || (isset($decisiones[$idDocumento]) && $decisiones[$idDocumento] === 1);

            if (!$aplica) {
                if ($fila['tipo'] !== 'OBLIGATORIO' && !isset($decisiones[$idDocumento])) {
                    $sinDecidir++;
                }
                continue;
            }

            $derivadas = [];
            $columnas  = $this->columnas($this->documentos->variables((int) $fila['id']), $descripcion, $derivadas);
            if (count($columnas) === 0 && count($derivadas) === 0) {
                $sinVariables[] = (string) $fila['nombre'];
                continue;
            }

            $porContrato = [];
            $comunes     = [];
            foreach ($columnas as $columna) {
                if ($columna['ambito'] === 'CONTRATO') {
                    $porContrato[] = $columna;
                } elseif (!in_array($columna['tag'], $propias, true)) {
                    $comunes[] = $columna;
                }
            }

            if (count($porContrato) > 0) {
                $extras[] = ['titulo' => (string) $fila['nombre'], 'tipo' => 'DOCUMENTO', 'id_documento' => $idDocumento, 'columnas' => $porContrato];
            }

            $documentos[] = [
                'titulo'       => (string) $fila['nombre'],
                'tipo'         => 'DOCUMENTO',
                'id_documento' => $idDocumento,
                'columnas'     => $comunes,
                'derivadas'    => array_values($derivadas),
            ];
        }

        $columnasVista = $contrato['columnas'];
        $tagsVista     = array_column($columnasVista, 'tag');
        foreach ($extras as $extra) {
            foreach ($extra['columnas'] as $columna) {
                $posicion = array_search($columna['tag'], $tagsVista, true);
                if ($posicion === false) {
                    $columna['desde'] = [$extra['titulo']];
                    $columnasVista[]  = $columna;
                    $tagsVista[]      = $columna['tag'];
                } else {
                    $columnasVista[$posicion]['desde'] = array_values(array_unique(array_merge($columnasVista[$posicion]['desde'] ?? [], [$extra['titulo']])));
                }
            }
        }
        $contratoVista             = $contrato;
        $contratoVista['columnas'] = $columnasVista;

        return [
            'expediente'    => $expediente,
            'contrato'      => $contratoVista,
            'contrato_docs' => array_merge([$contrato], $extras),
            'documentos'    => $documentos,
            'sin_decidir'   => $sinDecidir,
            'sin_variables' => $sinVariables,
        ];
    }

    private function columnasFijas(): array
    {
        $columnas = [];

        foreach ($this->catalogo->listarPorCategoria($this->categoriaGenerales) as $variable) {
            if ((string) ($variable['origen'] ?? 'MANUAL') !== 'MANUAL') {
                continue;
            }

            $columnas[] = $this->columna((string) $variable['tag'], $variable) + ['fija' => true];
        }

        $prioridad = ['CC_CONTRATADO' => 0, 'TIPO_IDENTIFICACION' => 1];
        $posiciones = array_flip(array_column($columnas, 'tag'));
        usort($columnas, function (array $a, array $b) use ($prioridad, $posiciones): int {
            $orden = ($prioridad[$a['tag']] ?? 2) <=> ($prioridad[$b['tag']] ?? 2);

            return $orden !== 0 ? $orden : $posiciones[$a['tag']] <=> $posiciones[$b['tag']];
        });

        return $columnas;
    }

    private function columnas(array $filas, array $catalogo, array &$derivadas = []): array
    {
        $columnas = [];

        foreach ($filas as $fila) {
            $tag = (string) $fila['tag'];
            if (!isset($catalogo[$tag])) {
                continue;
            }

            $variable = $catalogo[$tag];
            $origen   = (string) ($variable['origen'] ?? 'MANUAL');

            if ($this->esFormulario($variable)) {
                continue;
            }

            if ($origen === 'AUTOMATICA') {
                $derivadas[$tag] = ['tag' => $tag, 'etiqueta' => 'Automática: ' . $this->reglas->etiqueta($origen, $variable['regla'] ?? null)];
                continue;
            }

            if ($origen === 'CALCULADA') {
                $derivadas[$tag] = ['tag' => $tag, 'etiqueta' => 'Calculada de ' . (string) $variable['tag_origen']];
                $fuente = (string) $variable['tag_origen'];
                if (isset($catalogo[$fuente]) && ($catalogo[$fuente]['origen'] ?? 'MANUAL') === 'MANUAL' && !$this->esFormulario($catalogo[$fuente])) {
                    if (!isset($columnas[$fuente])) {
                        $columnas[$fuente] = $this->columna($fuente, $catalogo[$fuente]);
                    }
                    $columnas[$fuente]['calculo'] = (string) $variable['regla'];
                }
                continue;
            }

            if (!isset($columnas[$tag])) {
                $columnas[$tag] = $this->columna($tag, $variable);
            }
        }

        return array_values($columnas);
    }

    private function esFormulario(array $variable): bool
    {
        return mb_strtolower(trim((string) ($variable['categoria'] ?? ''))) === $this->categoriaFormulario;
    }

    private function columna(string $tag, array $variable): array
    {
        return [
            'tag'         => $tag,
            'descripcion' => (string) $variable['descripcion'],
            'categoria'   => (string) $variable['categoria'],
            'opciones'    => $this->reglas->listaOpciones($variable['opciones'] ?? null),
            'ambito'      => (string) ($variable['ambito'] ?? 'CONTRATO'),
        ];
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
}
