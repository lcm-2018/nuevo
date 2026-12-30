<?php

declare(strict_types=1);

namespace Src\Contratacion\Terceros\Manager;

use Config\Clases\Conexion;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Terceros\Helper\TercerosHelper;
use Src\Contratacion\Terceros\Repositorio\TercerosRepositorio;
use Src\Contratacion\Terceros\Repositorio\TiposDocumentoRepositorio;
use Throwable;

class TercerosManager
{
    /** @var string */
    private $modulo = 'Terceros';
    /** @var int */
    private $maxDocumentos = 2000;
    /** @var int */
    private $minBusqueda = 3;
    /** @var int */
    private $maxBusqueda = 20;
    /** @var string */
    private $mensajeError = 'No fue posible consultar los terceros. Contacte al administrador.';

    /** @var TercerosRepositorio */
    private $repositorio;
    /** @var TiposDocumentoRepositorio */
    private $tipos;
    /** @var TercerosHelper */
    private $helper;
    /** @var LogEventosManager */
    private $logger;

    public function __construct()
    {
        $conexion          = Conexion::getConexion();
        $this->repositorio = new TercerosRepositorio($conexion);
        $this->tipos       = new TiposDocumentoRepositorio($conexion);
        $this->helper      = new TercerosHelper();
        $this->logger      = new LogEventosManager($conexion);
    }

    public function buscar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $termino = trim((string) ($datos['termino'] ?? ''));
            if (mb_strlen($termino) < $this->minBusqueda) {
                $respuesta->setSuccess(true);
                $respuesta->setMensaje('Escriba al menos ' . $this->minBusqueda . ' caracteres.');
                $respuesta->setDatos([]);
                return $respuesta;
            }

            $termino = mb_substr($termino, 0, 100);
            $items   = [];
            foreach ($this->repositorio->buscar($termino, $this->maxBusqueda) as $fila) {
                $documento = (string) $fila['nit_tercero'];
                $dv        = trim((string) ($fila['dv'] ?? ''));
                $items[]   = [
                    'id'   => $documento,
                    'text' => $documento . ($dv !== '' ? '-' . $dv : '') . ' · ' . trim((string) $fila['nom_tercero']),
                ];
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Búsqueda realizada correctamente.');
            $respuesta->setDatos($items);
        } catch (Throwable $e) {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje($this->mensajeError);
            $respuesta->setDatos([]);
            $this->logger->error($this->modulo, 'buscar', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        }

        return $respuesta;
    }

    public function consultar(array $datos): Respuesta
    {
        $respuesta = new Respuesta();

        try {
            $documentos = array_values(array_unique(array_map('strval', (array) ($datos['documentos'] ?? []))));
            if (count($documentos) > $this->maxDocumentos) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje("Se pueden consultar hasta {$this->maxDocumentos} documentos por vez.");
                $this->logger->advertencia($this->modulo, 'consultar', 'Consulta rechazada por exceder ' . $this->maxDocumentos . ' documentos: ' . count($documentos));
                return $respuesta;
            }

            $codigos = [];
            foreach ($this->tipos->listar() as $tipo) {
                $codigos[(int) $tipo['id_tipodoc']] = (string) $tipo['codigo_ne'];
            }

            $terceros = $this->repositorio->porDocumentos($documentos);
            $resultado = [];
            foreach ($documentos as $documento) {
                $tercero = $terceros[$documento] ?? null;
                $activo  = $tercero !== null && (string) $tercero['estado'] === '1';

                $resultado[$documento] = [
                    'existe'   => $activo,
                    'inactivo' => $tercero !== null && !$activo,
                    'dv'       => $tercero !== null ? trim((string) ($tercero['dv'] ?? '')) : '',
                    'tipo'     => $tercero !== null ? ($codigos[(int) ($tercero['tipo_doc'] ?? 0)] ?? '') : '',
                    'valores'  => $activo ? $this->helper->valores($tercero) : [],
                ];
            }

            $respuesta->setSuccess(true);
            $respuesta->setMensaje('Terceros consultados correctamente.');
            $respuesta->setDatos($resultado);
        } catch (Throwable $e) {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje($this->mensajeError);
            $respuesta->setDatos([]);
            $this->logger->error($this->modulo, 'consultar', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        }

        return $respuesta;
    }
}
