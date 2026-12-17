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
        <b>FASES DEL PROCESO CONTRACTUAL</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Etapas del proceso contractual según la Resolución 692 de 2021. Cada documento del catálogo pertenece a una fase.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevaFase">
                <i class="fas fa-plus-circle me-1"></i>Nueva Fase
            </button>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-8">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarFase" placeholder="Buscar por código o nombre...">
                    </div>
                </div>
                <div class="col-12 col-md-4 d-flex align-items-center gap-2">
                    <label for="filtroEstadoFase" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoFase">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Fases registradas
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoFases">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaFases" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th class="text-center">Orden</th>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th class="text-center">Documentos</th>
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
<div class="modal fade cfg-modal" id="modalFase" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloModalFase"><i class="fas fa-plus-circle me-2"></i>Nueva Fase</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formFase" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idFase" value="0">
                    <div class="row g-2 mb-3">
                        <div class="col-8">
                            <label for="codigoFase" class="form-label">Código <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm text-uppercase font-monospace" id="codigoFase" maxlength="10" placeholder="Ej: I">
                        </div>
                        <div class="col-4">
                            <label for="ordenFase" class="form-label">Orden <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-sm" id="ordenFase" min="1" max="255">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label for="nombreFase" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="nombreFase" maxlength="150" placeholder="Ej: Planeación precontractual">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarFase"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$plantilla = new Plantilla($content, 2);
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/comun/css/configuracion.css?v={$vEstilos}");
$plantilla->addModal($modal);
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/fases/js/fases.js?v=" . date("YmdHis"));
echo $plantilla->render();
