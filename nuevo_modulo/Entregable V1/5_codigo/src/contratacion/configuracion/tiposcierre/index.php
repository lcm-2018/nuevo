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
        <b>TIPOS DE CIERRE</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Opciones al radicar una terminación o una liquidación. Se inactivan, no se borran.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevoCierre">
                <i class="fas fa-plus-circle me-1"></i>Nuevo Tipo de Cierre
            </button>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarCierre" placeholder="Buscar por código o nombre...">
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroClaseCierre" class="small text-muted text-nowrap mb-0">Clase:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroClaseCierre">
                        <option value="">Todas</option>
                        <option value="TERMINACION">Terminación</option>
                        <option value="LIQUIDACION">Liquidación</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroEstadoCierre" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoCierre">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Tipos registrados
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoCierres">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaCierres" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Clase</th>
                            <th>Nombre</th>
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

$modalCierre = <<<HTML
<div class="modal fade cfg-modal" id="modalCierre" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloModalCierre"><i class="fas fa-plus-circle me-2"></i>Nuevo Tipo de Cierre</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCierre" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idCierre" name="id" value="0">
                    <div class="mb-3">
                        <label for="claseCierre" class="form-label">Clase <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="claseCierre" name="clase" data-placeholder="Seleccione la clase">
                            <option value=""></option>
                            <option value="TERMINACION">Terminación</option>
                            <option value="LIQUIDACION">Liquidación</option>
                        </select>
                        <div class="form-text d-none" id="avisoClaseCierre">La clase no se puede cambiar una vez creado el tipo.</div>
                    </div>
                    <div class="mb-2">
                        <label for="nombreCierre" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="nombreCierre" name="nombre" maxlength="80" placeholder="Ej: Mutuo acuerdo" required>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarCierre"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$plantilla = new Plantilla($content, 2);
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/comun/css/configuracion.css?v={$vEstilos}");
$plantilla->addModal($modalCierre);
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/tiposcierre/js/tiposcierre.js?v=" . date("YmdHis"));
echo $plantilla->render();
