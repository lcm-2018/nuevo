<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../index.php");
    exit();
}

include_once '../../../../config/autoloader.php';
include __DIR__ . '/../tiposservicio/_modalTipos.php';

use Config\Clases\Plantilla;
use Src\Common\Comunes\ControlAcceso;

(new ControlAcceso())->exigirConsulta(5301);
$host     = Plantilla::getHost();
$vEstilos = filemtime(__DIR__ . '/../comun/css/configuracion.css');

$content = <<<HTML
<div class="card w-100">
    <div class="card-header bg-sofia text-white">
        <b>PERFILES CONTRACTUALES</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Perfiles o necesidades del servicio de la vigencia, con su tipo de servicio y sus observaciones, que se aplican a los contratos del lote.
            </p>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-sofia btn-sm" id="btnTiposServicio">
                    <i class="fas fa-cog me-1"></i>Tipos de servicio
                </button>
                <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevoPerfil">
                    <i class="fas fa-plus-circle me-1"></i>Nuevo Perfil
                </button>
            </div>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarPerfil" placeholder="Buscar por código, nombre u observaciones...">
                    </div>
                </div>
                <div class="col-12 col-md-7 col-lg-4 d-flex align-items-center gap-2">
                    <label for="filtroTipoPerfil" class="small text-muted text-nowrap mb-0">Tipo de servicio:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroTipoPerfil">
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-12 col-md-5 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroEstadoPerfil" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoPerfil">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Perfiles registrados
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoPerfiles">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaPerfiles" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Perfil</th>
                            <th>Tipo de servicio</th>
                            <th>Código UNSPSC</th>
                            <th>Observaciones</th>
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
<div class="modal fade cfg-modal" id="modalPerfil" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloModalPerfil"><i class="fas fa-plus-circle me-2"></i>Nuevo Perfil</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formPerfil" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idPerfil" value="0">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-3 d-none" id="grupoCodigoPerfil">
                            <label for="codigoPerfil" class="form-label">Código</label>
                            <input type="text" class="form-control form-control-sm font-monospace" id="codigoPerfil" readonly>
                        </div>
                        <div class="col-12 col-md-8" id="grupoNombrePerfil">
                            <label for="nombrePerfil" class="form-label">Nombre del perfil <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="nombrePerfil" maxlength="150" placeholder="Ej: Auxiliar de enfermería">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="tipoPerfil" class="form-label">Tipo de servicio <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-select2" id="tipoPerfil" data-placeholder="Seleccione el tipo">
                                <option value=""></option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="unspscPerfil" class="form-label">Código UNSPSC <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="unspscPerfil" data-placeholder="Escriba el código o la descripción (mín. 3 caracteres)">
                            <option value=""></option>
                        </select>
                        <div class="form-text">Clasificación de bienes y servicios (Naciones Unidas). Escriba para buscar entre más de 49.000 códigos.</div>
                    </div>
                    <div class="mb-2">
                        <label for="objetoPerfil" class="form-label">Observaciones</label>
                        <textarea class="form-control form-control-sm" id="objetoPerfil" rows="3" maxlength="1000" placeholder="Observaciones del perfil o de la necesidad del servicio (opcional)"></textarea>
                    </div>
                    <div class="small text-muted mt-2" id="avisoCodigoPerfil"><i class="fas fa-info-circle me-1"></i>El código se genera automáticamente (prefijo y consecutivo).</div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarPerfil"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$plantilla = new Plantilla($content, 2);
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/comun/css/configuracion.css?v={$vEstilos}");
$plantilla->addModal($modal . $modalTipos);
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/tiposservicio/js/tipos-servicio.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/perfiles/js/perfiles.js?v=" . date("YmdHis"));
echo $plantilla->render();
