<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../index.php");
    exit();
}

include_once '../../../../config/autoloader.php';
include __DIR__ . '/_modalAnular.php';
include __DIR__ . '/_modalAnularCarga.php';
include __DIR__ . '/_modalEliminarContrato.php';
include __DIR__ . '/_modalDetalleContrato.php';
include __DIR__ . '/_modalDocumentosContrato.php';
include __DIR__ . '/_modalCorregirContrato.php';
include __DIR__ . '/_modalExpediente.php';
include __DIR__ . '/_modalWord.php';
include __DIR__ . '/_modalWordGenerado.php';

use Config\Clases\Plantilla;
use Src\Common\Comunes\ControlAcceso;

(new ControlAcceso())->exigirConsulta(5302);
$host     = Plantilla::getHost();
$vEstilos = filemtime(__DIR__ . '/../../configuracion/comun/css/configuracion.css');

$content = <<<HTML
<div class="card w-100">
    <div class="card-header bg-sofia text-white">
        <b>EXPEDIENTES DE CONTRATACIÓN</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Expedientes de la vigencia. Cada uno parte de un esquema, una modalidad y un perfil contractual, y avanza por los pasos de preparación hasta su emisión.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevoExpediente">
                <i class="fas fa-plus-circle me-1"></i>Nuevo Expediente
            </button>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-8">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarExpediente" placeholder="Buscar por código, esquema, modalidad o perfil...">
                    </div>
                </div>
                <div class="col-12 col-md-4 d-flex align-items-center gap-2">
                    <label for="filtroEstadoExpediente" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoExpediente">
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Expedientes registrados
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoExpedientes">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaExpedientes" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Esquema</th>
                            <th>Modalidad</th>
                            <th>Perfil</th>
                            <th class="text-center">Estado</th>
                            <th>Creación</th>
                            <th>Última modificación</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
HTML;

$plantilla = new Plantilla($content, 2);
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/comun/css/configuracion.css?v={$vEstilos}");
$plantilla->addCssFile("{$host}/src/contratacion/precontratacion/expedientes/css/expedientes.css?v=" . filemtime(__DIR__ . '/css/expedientes.css'));
$plantilla->addModal($modalExpediente . $modalWord . $modalAnular . $modalAnularCarga . $modalEliminarContrato . $modalDetalleContrato . $modalDocumentosContrato . $modalCorregirContrato . $modalWordGenerado);
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/assets/js/jszip.min.js");
$plantilla->addScriptFile("{$host}/assets/js/docx-preview.min.js");
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/paquetes/js/editor-word.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/word-expediente.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/word-generado.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/anulacion.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/paso-documentos.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/carga-excel.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/paso-carga.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/paso-emision.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/expediente-modal.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/precontratacion/expedientes/js/expedientes.js?v=" . date("YmdHis"));
echo $plantilla->render();
