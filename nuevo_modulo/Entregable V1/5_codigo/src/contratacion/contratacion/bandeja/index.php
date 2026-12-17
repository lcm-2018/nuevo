<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../index.php");
    exit();
}

include_once '../../../../config/autoloader.php';

use Config\Clases\Plantilla;
use Src\Common\Comunes\ControlAcceso;

(new ControlAcceso())->exigirConsulta(5305);

include __DIR__ . '/../expediente/_modalExpedienteContractual.php';

$host     = Plantilla::getHost();
$vEstilos = filemtime(__DIR__ . '/../../configuracion/comun/css/configuracion.css');

$content = <<<HTML
<div class="card w-100">
    <div class="card-header bg-sofia text-white">
        <b>BANDEJA DE GESTIÓN CONTRACTUAL</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <p class="text-muted mb-3 small cfg-descripcion">
            Contratos que llegan de la precontratación: revise, filtre y descargue los documentos de cada contrato o de un lote completo.
        </p>

        <div class="row g-2 mb-2">
            <div class="col-6 col-lg-3">
                <div class="kpi-bandeja">
                    <div class="etiqueta"><i class="fas fa-inbox me-1"></i>Bandeja activa</div>
                    <div class="valor" id="kpiActivos">0</div>
                    <div class="detalle">contratos en contratación</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-bandeja">
                    <div class="etiqueta"><i class="fas fa-folder-open me-1"></i>Expedientes</div>
                    <div class="valor" id="kpiExpedientes">0</div>
                    <div class="detalle">con contratos activos</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-bandeja">
                    <div class="etiqueta"><i class="fas fa-undo me-1"></i>Devueltos</div>
                    <div class="valor valor-alerta" id="kpiDevueltos">0</div>
                    <div class="detalle">regresaron a precontratación</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-bandeja">
                    <div class="etiqueta"><i class="fas fa-check-circle me-1"></i>Formalizados</div>
                    <div class="valor valor-ok" id="kpiFormalizados">0</div>
                    <div class="detalle">contratos cerrados</div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta mb-3">
            <div class="card-header py-2 fw-bold">Documentos de la fase
                <span class="small text-muted fw-normal ms-1">Pulse una cifra para ver esos contratos</span>
            </div>
            <div class="card-body p-2">
                <table id="tablaResumenDocs" class="table table-sm align-middle w-100 cfg-tabla mb-0">
                    <thead><tr id="encabezadoResumenDocs"><th>Documento</th></tr></thead>
                    <tbody></tbody>
                </table>
                <div class="cfg-secundario d-none p-2" id="vacioResumenDocs">No hay contratos en trámite.</div>
            </div>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarBandeja" placeholder="Buscar por expediente, contratista, cédula o contrato...">
                    </div>
                </div>
                <div class="col-12 col-md-4 col-lg-2 d-flex align-items-center gap-2">
                    <label for="filtroEtapa" class="small text-muted text-nowrap mb-0">Etapa:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEtapa">
                        <option value="ACTIVA" selected>En contratación</option>
                        <option value="DEVUELTO">Devueltos</option>
                        <option value="FORMALIZADO">Formalizados</option>
                        <option value="">Todas</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroModalidad" class="small text-muted text-nowrap mb-0">Modalidad:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroModalidad">
                        <option value="">Todas</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroPerfil" class="small text-muted text-nowrap mb-0">Perfil:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroPerfil">
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="fw-bold">Contratos en trámite
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoBandeja">0 registros</span>
                </span>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary-subtle text-primary-emphasis d-none" id="chipFiltroDoc"><span id="textoFiltroDoc"></span>
                        <button type="button" class="btn-close btn-sm ms-1" id="btnQuitarFiltroDoc" title="Quitar el filtro"></button></span>
                    <span class="small text-muted" id="textoSeleccion">Ningún contrato seleccionado</span>
                    <button type="button" class="btn btn-sofia btn-sm" id="btnDescargarLote" disabled><i class="fas fa-file-archive me-1"></i>Descargar lote (.zip)</button>
                </div>
            </div>
            <div class="card-body p-2">
                <table id="tablaBandeja" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla tabla-bandeja">
                    <thead>
                        <tr>
                            <th class="text-center"><input type="checkbox" class="form-check-input" id="chkTodosContratos" title="Seleccionar los de esta página"></th>
                            <th>Expediente</th>
                            <th>Contratista</th>
                            <th>Perfil / Modalidad</th>
                            <th class="text-end">Valor</th>
                            <th class="text-center">Plazo</th>
                            <th>Documentos</th>
                            <th class="text-center">Etapa</th>
                            <th>Última actuación</th>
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
$plantilla->addCssFile("{$host}/src/contratacion/contratacion/expediente/css/expediente.css?v=" . filemtime(__DIR__ . '/../expediente/css/expediente.css'));
$plantilla->addCssFile("{$host}/src/contratacion/contratacion/bandeja/css/bandeja.css?v=" . filemtime(__DIR__ . '/css/bandeja.css'));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addModal($modalExpedienteContractual . $modalEstadoDocumento . $modalSoporteDocumento . $modalDevolverContrato . $modalVersionesDocumento . $modalEditorDocumento . $modalFormularioDocumento);
$plantilla->addScriptFile("{$host}/assets/js/jszip.min.js");
$plantilla->addScriptFile("{$host}/assets/js/docx-preview.min.js");
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/paquetes/js/editor-word.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/contratacion/expediente/js/editor-documento.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/contratacion/expediente/js/formulario-documento.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/contratacion/expediente/js/expediente.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/contratacion/bandeja/js/bandeja.js?v=" . date("YmdHis"));
echo $plantilla->render();
