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
        <b>CATEGORÍAS DE VARIABLES</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Grupos para ordenar las variables de plantilla (contratista, contrato, presupuesto...). Se usan en el catálogo de variables, el extractor y el editor de la plantilla.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevaCategoria">
                <i class="fas fa-plus-circle me-1"></i>Nueva Categoría
            </button>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-8">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarCategoria" placeholder="Buscar por nombre o descripción...">
                    </div>
                </div>
                <div class="col-12 col-md-4 d-flex align-items-center gap-2">
                    <label for="filtroEstadoCategoria" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoCategoria">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Categorías registradas
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoCategorias">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaCategorias" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th class="text-center">Variables</th>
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
<div class="modal fade cfg-modal" id="modalCategoria" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloModalCategoria"><i class="fas fa-plus-circle me-2"></i>Nueva Categoría</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCategoria" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idCategoria" value="0">
                    <div class="mb-3">
                        <label for="nombreCategoria" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="nombreCategoria" maxlength="50" placeholder="Ej: Supervisión">
                    </div>
                    <div class="mb-2">
                        <label for="descripcionCategoria" class="form-label">Descripción</label>
                        <textarea class="form-control form-control-sm" id="descripcionCategoria" rows="2" maxlength="200" placeholder="Qué tipo de variables agrupa"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarCategoria"><i class="fas fa-save me-1"></i>Guardar</button>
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
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/categorias/js/categorias.js?v=" . date("YmdHis"));
echo $plantilla->render();
