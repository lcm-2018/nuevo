<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../index.php");
    exit();
}

include_once '../../../../config/autoloader.php';

use Config\Clases\Plantilla;
use Src\Common\Comunes\ControlAcceso;

(new ControlAcceso())->exigirConsulta(5301);
$host     = Plantilla::getHost();
$vEstilos = filemtime(__DIR__ . '/../comun/css/configuracion.css');

$content = <<<HTML
<div class="card w-100">
    <div class="card-header bg-sofia text-white">
        <b>DOCUMENTOS DEL PROCESO CONTRACTUAL</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Catálogo de documentos que pueden exigirse en un expediente. Cada modalidad elige los suyos en su paquete documental.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevoDocumento">
                <i class="fas fa-plus-circle me-1"></i>Nuevo Documento
            </button>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarDocumento" placeholder="Buscar por documento, responsable o descripción...">
                    </div>
                </div>
                <div class="col-12 col-md-7 col-lg-4 d-flex align-items-center gap-2">
                    <label for="filtroFase" class="small text-muted text-nowrap mb-0">Fase:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroFase">
                        <option value="">Todas las fases</option>
                    </select>
                </div>
                <div class="col-12 col-md-5 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroEstadoDocumento" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoDocumento">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Documentos registrados
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoDocumentos">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaDocumentos" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fase</th>
                            <th class="text-center">Orden</th>
                            <th>Documento</th>
                            <th>Responsable</th>
                            <th class="text-center">Carácter</th>
                            <th class="text-center">Uso</th>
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

$modal = <<<HTML
<div class="modal fade cfg-modal" id="modalDocumento" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloModalDocumento"><i class="fas fa-plus-circle me-2"></i>Nuevo Documento</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formDocumento" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idDocumento" value="0">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-9">
                            <label for="faseDocumento" class="form-label">Fase <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-select2" id="faseDocumento" data-placeholder="Seleccione la fase">
                                <option value=""></option>
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="ordenDocumento" class="form-label">Orden <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-sm" id="ordenDocumento" min="1" max="9999">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="nombreDocumento" class="form-label">Nombre del documento / paso <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="nombreDocumento" maxlength="200" placeholder="Ej: Solicitud y expedición del CDP">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-7">
                            <label for="responsableDocumento" class="form-label">Responsable</label>
                            <input type="text" class="form-control form-control-sm" id="responsableDocumento" maxlength="150" placeholder="Ej: Presupuesto y Finanzas">
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="caracterDocumento" class="form-label">Carácter</label>
                            <select class="form-select form-select-sm js-select2" id="caracterDocumento">
                                <option value="">Sin definir</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label for="descripcionDocumento" class="form-label">Descripción / regla general</label>
                        <textarea class="form-control form-control-sm" id="descripcionDocumento" rows="2" maxlength="500"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarDocumento"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade cfg-modal" id="modalUsosDocumento" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div class="overflow-hidden">
                    <h5 class="modal-title mb-0"><i class="fas fa-balance-scale me-2"></i>Dónde se exige</h5>
                    <div class="small opacity-75 text-truncate" id="documentoUsos">—</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-2" id="notaUsos"></div>
                <table class="table table-sm align-middle cfg-tabla mb-0">
                    <thead>
                        <tr>
                            <th>Esquema</th>
                            <th>Modalidad</th>
                            <th class="text-center">Exigibilidad</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpoUsos"></tbody>
                </table>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
HTML;

$plantilla = new Plantilla($content, 2);
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/comun/css/configuracion.css?v={$vEstilos}");
$plantilla->addModal($modal);
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/documentos/js/documentos.js?v=" . date("YmdHis"));
echo $plantilla->render();
