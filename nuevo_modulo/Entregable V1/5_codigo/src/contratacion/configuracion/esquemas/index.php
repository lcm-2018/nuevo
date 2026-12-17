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
$vEstilos = filemtime(__DIR__ . '/../comun/css/configuracion.css');
$vigencia = htmlspecialchars((string) Sesion::Vigencia(), ENT_QUOTES, 'UTF-8');

$content = <<<HTML
<div class="card w-100">
    <div class="card-header bg-sofia text-white">
        <b>ESQUEMAS DE CONTRATACIÓN</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Cada esquema agrupa una configuración de contratación (modalidades, paquetes documentales y plantillas) dentro de la vigencia.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevoEsquema">
                <i class="fas fa-plus-circle me-1"></i>Nuevo Esquema
            </button>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-6 col-lg-7">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarEsquema" placeholder="Buscar por código o nombre...">
                    </div>
                </div>
                <div class="col-8 col-md-4 col-lg-4 d-flex align-items-center gap-2">
                    <label for="filtroEstadoEsquema" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoEsquema">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                        <option value="">Todos</option>
                    </select>
                </div>
                <div class="col-4 col-md-2 col-lg-1 text-end">
                    <span class="badge rounded-pill bg-light text-dark border">{$vigencia}</span>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Esquemas de la vigencia {$vigencia}
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoEsquemas">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaEsquemas" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Esquema</th>
                            <th class="text-center">Modalidades</th>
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

$modalEsquema = <<<HTML
<div class="modal fade cfg-modal" id="modalEsquema" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloModalEsquema"><i class="fas fa-plus-circle me-2"></i>Nuevo Esquema</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEsquema" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idEsquema" value="0">
                    <div class="small text-muted mb-2">Vigencia {$vigencia}</div>
                    <div class="mb-3 d-none" id="grupoCodigoEsquema">
                        <label for="codigoEsquema" class="form-label">Código</label>
                        <input type="text" class="form-control form-control-sm" id="codigoEsquema" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="nombreEsquema" class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="nombreEsquema" maxlength="150" placeholder="Ej. Contratación general" required>
                    </div>
                    <div class="mb-2">
                        <label for="descripcionEsquema" class="form-label">Descripción</label>
                        <textarea class="form-control form-control-sm" id="descripcionEsquema" rows="3" maxlength="500" placeholder="Para qué contratación se usa este esquema"></textarea>
                    </div>
                    <div class="small text-muted" id="avisoCodigoEsquema"><i class="fas fa-info-circle me-1"></i>El código se genera automáticamente (prefijo y consecutivo).</div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarEsquema"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade cfg-modal" id="modalDuplicar" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div>
                    <h5 class="modal-title mb-0"><i class="fas fa-copy me-2"></i>Duplicar Esquema</h5>
                    <div class="small text-white opacity-75" id="origenDuplicar">—</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formDuplicar" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idOrigenDuplicar" value="0">
                    <div class="alert alert-info py-2 small">
                        <i class="fas fa-info-circle me-1"></i>Se copian las modalidades, su paquete documental, las variables y la plantilla de cada documento. El código del nuevo esquema se genera automáticamente.
                    </div>
                    <div class="mb-3">
                        <label for="vigenciaDuplicar" class="form-label">Vigencia destino <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="vigenciaDuplicar"></select>
                    </div>
                    <div class="mb-2">
                        <label for="nombreDuplicar" class="form-label">Nombre nuevo <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="nombreDuplicar" maxlength="150" required>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnDuplicarEsquema"><i class="fas fa-copy me-1"></i>Duplicar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$plantilla = new Plantilla($content, 2);
$plantilla->addCssFile("{$host}/src/contratacion/configuracion/comun/css/configuracion.css?v={$vEstilos}");
$plantilla->addModal($modalEsquema);
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/comun/js/tablas.js?v=" . date("YmdHis"));
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/esquemas/js/esquemas.js?v=" . date("YmdHis"));
echo $plantilla->render();
