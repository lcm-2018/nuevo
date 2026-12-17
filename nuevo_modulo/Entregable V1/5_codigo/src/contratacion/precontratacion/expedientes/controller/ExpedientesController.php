<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Controller;

include_once __DIR__ . '/../../../../../config/autoloader.php';

use Src\Common\Comunes\ControladorBase;
use Src\Common\Comunes\Respuesta;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedienteCargaManager;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedienteDocumentosManager;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedienteEmisionManager;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedienteExcelManager;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedienteGeneradosManager;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedientePlantillasManager;
use Src\Contratacion\Precontratacion\Expedientes\Manager\ExpedientesManager;

class ExpedientesController extends ControladorBase
{
    protected $acciones = [
        'listar'            => [5302, 1],
        'obtener'           => [5302, 1],
        'catalogos'         => [5302, 1],
        'guardar'           => [5302, 2],
        'actualizar'        => [5302, 3],
        'anular'            => [5302, 5],
        'documentos'        => [5302, 1],
        'guardarDocumentos' => [5302, 3],
        'contenidoWord'     => [5302, 1],
        'guardarTextoWord'  => [5302, 3],
        'restaurarWord'     => [5302, 3],
        'hojasExcel'        => [5302, 1],
        'descargarExcel'    => [5302, 1],
        'cargarExcel'       => [5302, 3],
        'resumenCarga'      => [5302, 1],
        'anularCarga'       => [5302, 5],
        'eliminarContrato'  => [5302, 5],
        'detalleContrato'   => [5302, 1],
        'validarExpediente' => [5302, 3],
        'reabrirExpediente' => [5302, 3],
        'emitirExpediente'  => [5302, 3],
        'resumenEmision'    => [5302, 1],
        'documentosContrato' => [5302, 1],
        'descargarGenerado' => [5302, 1],
        'descargarEmision'  => [5302, 1],
        'datosContrato'     => [5302, 1],
        'corregirContrato'  => [5302, 3],
        'enviarContratacion' => [5302, 3],
        'reenviarContratacion' => [5302, 3],
        'contenidoGenerado' => [5302, 1],
        'guardarGenerado'   => [5302, 3],
        'restaurarGenerado' => [5302, 3],
        'trazabilidadGenerado' => [5302, 1],
        'descargarVersionGenerado' => [5302, 1],
        'renovarGenerado'   => [5302, 3],
        'liberarGenerado'   => [5302, 3],
        'forzarLiberarGenerado' => [5302, 5],
    ];

    /** @var ExpedientesManager */
    private $manager;
    /** @var ExpedienteDocumentosManager */
    private $documentosManager;
    /** @var ExpedientePlantillasManager */
    private $plantillasManager;
    /** @var ExpedienteExcelManager */
    private $excelManager;
    /** @var ExpedienteCargaManager */
    private $cargaManager;
    /** @var ExpedienteEmisionManager */
    private $emisionManager;
    /** @var ExpedienteGeneradosManager */
    private $generadosManager;

    public function __construct()
    {
        $this->manager           = new ExpedientesManager();
        $this->documentosManager = new ExpedienteDocumentosManager();
        $this->plantillasManager = new ExpedientePlantillasManager();
        $this->excelManager      = new ExpedienteExcelManager();
        $this->cargaManager      = new ExpedienteCargaManager();
        $this->emisionManager    = new ExpedienteEmisionManager();
        $this->generadosManager  = new ExpedienteGeneradosManager();
    }

    protected function cargarExcel(array $datos): Respuesta
    {
        return $this->cargaManager->cargar($datos, $this->archivo('archivo'));
    }

    protected function validarExpediente(array $datos): Respuesta
    {
        return $this->emisionManager->validar($datos);
    }

    protected function reabrirExpediente(array $datos): Respuesta
    {
        return $this->emisionManager->reabrir($datos);
    }

    protected function emitirExpediente(array $datos): Respuesta
    {
        return $this->emisionManager->emitir($datos);
    }

    protected function resumenEmision(array $datos): Respuesta
    {
        return $this->emisionManager->resumen($datos);
    }

    protected function documentosContrato(array $datos): Respuesta
    {
        return $this->emisionManager->documentosDeContrato($datos);
    }

    protected function descargarGenerado(array $datos): Respuesta
    {
        return $this->emisionManager->descargarDocumento($datos);
    }

    protected function descargarEmision(array $datos): Respuesta
    {
        return $this->emisionManager->descargarZip($datos);
    }

    protected function contenidoGenerado(array $datos): Respuesta
    {
        return $this->generadosManager->contenido($datos);
    }

    protected function guardarGenerado(array $datos): Respuesta
    {
        return $this->generadosManager->guardar($datos);
    }

    protected function restaurarGenerado(array $datos): Respuesta
    {
        return $this->generadosManager->restaurar($datos);
    }

    protected function trazabilidadGenerado(array $datos): Respuesta
    {
        return $this->generadosManager->trazabilidad($datos);
    }

    protected function descargarVersionGenerado(array $datos): Respuesta
    {
        return $this->generadosManager->descargarVersion($datos);
    }

    protected function renovarGenerado(array $datos): Respuesta
    {
        return $this->generadosManager->renovar($datos);
    }

    protected function liberarGenerado(array $datos): Respuesta
    {
        return $this->generadosManager->liberar($datos);
    }

    protected function forzarLiberarGenerado(array $datos): Respuesta
    {
        return $this->generadosManager->forzarLiberacion($datos);
    }

    protected function enviarContratacion(array $datos): Respuesta
    {
        return $this->emisionManager->enviarAContratacion($datos);
    }

    protected function reenviarContratacion(array $datos): Respuesta
    {
        return $this->emisionManager->reenviarAContratacion($datos);
    }

    protected function datosContrato(array $datos): Respuesta
    {
        return $this->emisionManager->datosContrato($datos);
    }

    protected function corregirContrato(array $datos): Respuesta
    {
        return $this->emisionManager->corregirContrato($datos);
    }

    protected function detalleContrato(array $datos): Respuesta
    {
        return $this->cargaManager->detalle($datos);
    }

    protected function anularCarga(array $datos): Respuesta
    {
        return $this->cargaManager->anular($datos);
    }

    protected function eliminarContrato(array $datos): Respuesta
    {
        return $this->cargaManager->eliminarContrato($datos);
    }

    protected function resumenCarga(array $datos): Respuesta
    {
        return $this->cargaManager->resumen($datos);
    }

    protected function hojasExcel(array $datos): Respuesta
    {
        return $this->excelManager->hojas($datos);
    }

    protected function descargarExcel(array $datos): Respuesta
    {
        return $this->excelManager->plantilla($datos);
    }

    protected function contenidoWord(array $datos): Respuesta
    {
        return $this->plantillasManager->contenido($datos);
    }

    protected function guardarTextoWord(array $datos): Respuesta
    {
        return $this->plantillasManager->guardarTexto($datos);
    }

    protected function restaurarWord(array $datos): Respuesta
    {
        return $this->plantillasManager->restaurar($datos);
    }

    protected function documentos(array $datos): Respuesta
    {
        return $this->documentosManager->documentos((int) ($datos['id'] ?? 0));
    }

    protected function guardarDocumentos(array $datos): Respuesta
    {
        return $this->documentosManager->guardar($datos);
    }

    protected function listar(array $datos): Respuesta
    {
        return $this->manager->listar();
    }

    protected function obtener(array $datos): Respuesta
    {
        return $this->manager->obtener((int) ($datos['id'] ?? 0));
    }

    protected function catalogos(array $datos): Respuesta
    {
        return $this->manager->catalogos();
    }

    protected function guardar(array $datos): Respuesta
    {
        return $this->manager->guardar($datos);
    }

    protected function actualizar(array $datos): Respuesta
    {
        return $this->manager->actualizar($datos);
    }

    protected function anular(array $datos): Respuesta
    {
        return $this->manager->anular($datos);
    }

    private function archivo(string $campo): array
    {
        return isset($_FILES[$campo]) && is_array($_FILES[$campo]) ? $_FILES[$campo] : [];
    }
}

(new ExpedientesController())->manejarRequest();
