<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../index.php");
    exit();
}

include_once '../../../../config/autoloader.php';

use Config\Clases\Plantilla;
use Src\Common\Comunes\ControlAcceso;
use Config\Clases\Sesion;

(new ControlAcceso())->exigirConsulta(5301);
$host     = Plantilla::getHost();
$vigencia = htmlspecialchars((string) Sesion::Vigencia(), ENT_QUOTES, 'UTF-8');

$content = <<<HTML
<div class="card w-100">
    <div class="card-header bg-sofia text-white">
        <b>MODALIDADES DE CONTRATACIÓN PÚBLICA</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Administra y parametriza las modalidades de contratación y el límite de cuantía asociado a cada una.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevaModalidad" disabled>
                <i class="fas fa-plus-circle me-1"></i>Nueva Modalidad
            </button>
        </div>

        <input type="hidden" id="vigenciaActual" value="{$vigencia}">
        <div class="contexto-modalidad mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-6 d-flex align-items-center gap-2">
                    <label for="filtroEsquema" class="small fw-bold text-nowrap mb-0">Esquema:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEsquema" data-placeholder="Seleccione un esquema"></select>
                </div>
                <div class="col-12 col-lg-6 d-flex flex-wrap justify-content-lg-end gap-1">
                    <span class="chip-kpi" title="Modalidades activas del esquema"><i class="fas fa-circle text-success"></i><b id="kpiActivas">0</b> activas</span>
                    <span class="chip-kpi" title="Modalidades inactivas del esquema"><i class="far fa-circle text-secondary"></i><b id="kpiInactivas">0</b> inactivas</span>
                    <span class="chip-kpi" title="Vigencia fiscal">{$vigencia}</span>
                </div>
            </div>
            <div class="alert alert-warning py-2 px-3 mt-2 mb-0 small d-none" id="avisoSinEsquemas">
                <i class="fas fa-exclamation-triangle me-1"></i>No hay esquemas activos en la vigencia {$vigencia}. Cree uno en
                <a href="{$host}/src/contratacion/configuracion/esquemas/index.php" class="alert-link">Configuración ▸ Esquemas</a> para parametrizar modalidades.
            </div>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarModalidad" placeholder="Buscar por código o modalidad...">
                    </div>
                </div>
                <div class="col-6 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroEstado" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstado">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-6 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroModalidad" class="small text-muted text-nowrap mb-0">Modalidad:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroModalidad">
                        <option value="">Todas las modalidades</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Modalidades parametrizadas
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="badgeRegistros">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaModalidades" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Modalidad</th>
                            <th>Límite cuantía / Regla</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Configuración</th>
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
<div class="modal fade" id="modalModalidad" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2 bg-sofia text-white">
                <div>
                    <h5 class="modal-title mb-0" id="tituloModalModalidad"><i class="fas fa-plus-circle me-2"></i>Nueva Modalidad de Contratación</h5>
                    <div class="small mt-1"><i class="fas fa-map-marked-alt me-1"></i><span id="contextoModalModalidad"></span></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formModalidad" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idModalidad" value="0">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4 d-none" id="grupoCodigoModalidad">
                            <label for="codigoModalidad" class="form-label small fw-bold">Código de la Modalidad</label>
                            <input type="text" class="form-control form-control-sm font-monospace" id="codigoModalidad" readonly>
                        </div>
                        <div class="col-12" id="grupoNombreModalidad">
                            <label for="nombreModalidad" class="form-label small fw-bold">Nombre de la Modalidad <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="nombreModalidad" maxlength="150" placeholder="Ej: Contratación Directa (General)">
                        </div>
                    </div>
                    <div class="small text-muted mb-3" id="avisoCodigoModalidad"><i class="fas fa-info-circle me-1"></i>El código se genera automáticamente (prefijo y consecutivo).</div>
                    <div class="bloque-cuantia">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold small">¿Aplica límite de cuantía?</div>
                                <small class="text-muted">Define si la modalidad restringe rangos presupuestales</small>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="aplicaLimiteCuantia">
                            </div>
                        </div>
                        <div id="camposCuantia" class="d-none">
                            <hr class="my-2">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label for="cuantiaMinima" class="form-label small fw-bold">Mínimo</label>
                                    <input type="text" class="form-control form-control-sm" id="cuantiaMinima" maxlength="100" placeholder="0 SMLMV">
                                </div>
                                <div class="col-6">
                                    <label for="cuantiaMaxima" class="form-label small fw-bold">Máximo</label>
                                    <input type="text" class="form-control form-control-sm" id="cuantiaMaxima" maxlength="100" placeholder="Hasta 50 SMLMV">
                                </div>
                            </div>
                            <div class="alert alert-info py-1 px-2 mt-2 mb-0 small">
                                <i class="fas fa-info-circle me-1"></i>Define el rango económico habilitado para esta modalidad de contratación pública.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarModalidad"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

include __DIR__ . '/../paquetes/modal.php';

$plantilla = new Plantilla($content, 2);
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/comun/css/configuracion.css?v=" . filemtime(__DIR__ . '/../comun/css/configuracion.css'));
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/modalidades/css/modalidades.css?v=" . filemtime(__DIR__ . '/css/modalidades.css'));
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/paquetes/css/paquetes.css?v=" . filemtime(__DIR__ . '/../paquetes/css/paquetes.css'));
$plantilla->addModal($modal);
$plantilla->addModal($modalPaquete);
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/assets/js/Sortable.min.js");
$plantilla->addScriptFile("{$host}/assets/js/jszip.min.js");
$plantilla->addScriptFile("{$host}/assets/js/docx-preview.min.js");
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/paquetes/js/editor-word.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/paquetes/js/historial.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/paquetes/js/extractor.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/paquetes/js/paquetes.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/modalidades/js/modalidades.js?v=" . date("YmdHis"));
echo $plantilla->render();
