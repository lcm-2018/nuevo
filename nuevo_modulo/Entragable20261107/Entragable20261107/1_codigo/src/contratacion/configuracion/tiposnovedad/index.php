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
        <b>TIPOS DE NOVEDAD</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Modificaciones que se radican sobre un contrato en ejecución; cada tipo genera su minuta.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevoTipo">
                <i class="fas fa-plus-circle me-1"></i>Nuevo Tipo de Novedad
            </button>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-8">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarTipo" placeholder="Buscar por código, nombre o documento...">
                    </div>
                </div>
                <div class="col-12 col-md-4 d-flex align-items-center gap-2">
                    <label for="filtroEstadoTipo" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoTipo">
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
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoTipos">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaTipos" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Documento de la minuta</th>
                            <th>Solicita</th>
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

$modalTipo = <<<HTML
<div class="modal fade cfg-modal" id="modalTipo" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloModalTipo"><i class="fas fa-plus-circle me-2"></i>Nuevo Tipo de Novedad</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTipo" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idTipo" name="id" value="0">
                    <div class="mb-3">
                        <label for="nombreTipo" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="nombreTipo" name="nombre" maxlength="120" placeholder="Ej: Prórroga de tiempo" required>
                    </div>
                    <div class="mb-3">
                        <label for="descripcionTipo" class="form-label">Descripción</label>
                        <input type="text" class="form-control form-control-sm" id="descripcionTipo" name="descripcion" maxlength="255" placeholder="Ej: Amplía el plazo de ejecución del contrato.">
                    </div>
                    <div class="mb-3">
                        <label for="documentoTipo" class="form-label">Documento de la minuta (Fase IV) <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="documentoTipo" name="id_documento" data-placeholder="Seleccione el documento"></select>
                        <div class="form-text">Cree el documento en Configuración › Documentos (Fase IV) y cargue su documento de plantilla en el paquete de la modalidad.</div>
                    </div>
                    <div class="mb-3">
                        <label for="claseTipo" class="form-label">Clase de novedad <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="claseTipo" name="clase" data-placeholder="Seleccione la clase">
                            <option value="GENERAL">General (prórroga, adición u otra)</option>
                            <option value="SUSPENSION">Suspensión (pide fecha de inicio y fin)</option>
                            <option value="REINICIO">Reinicio (de una suspensión)</option>
                            <option value="CESION">Cesión (pide el cesionario)</option>
                            <option value="TERMINACION">Terminación (pide tipo y fecha)</option>
                            <option value="LIQUIDACION">Liquidación (pide tipo, fecha y valores)</option>
                            <option value="INFORME">Informe de supervisión (pide periodo y avance)</option>
                        </select>
                    </div>
                    <div class="mb-2" id="grupoSolicita">
                        <label class="form-label d-block">La novedad solicita</label>
                        <div class="form-check form-switch form-check-inline">
                            <input class="form-check-input" type="checkbox" id="prorrogaTipo" name="pide_prorroga">
                            <label class="form-check-label" for="prorrogaTipo">Prórroga (meses)</label>
                        </div>
                        <div class="form-check form-switch form-check-inline">
                            <input class="form-check-input" type="checkbox" id="adicionTipo" name="pide_adicion">
                            <label class="form-check-label" for="adicionTipo">Adición (valor)</label>
                        </div>
                        <div class="form-text d-none" id="avisoConNovedades">Ya hay novedades radicadas con este tipo: el documento y lo que solicita no se pueden cambiar.</div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarTipo"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$plantilla = new Plantilla($content, 2);
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/comun/css/configuracion.css?v={$vEstilos}");
$plantilla->addModal($modalTipo);
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/tiposnovedad/js/tiposnovedad.js?v=" . date("YmdHis"));
echo $plantilla->render();
