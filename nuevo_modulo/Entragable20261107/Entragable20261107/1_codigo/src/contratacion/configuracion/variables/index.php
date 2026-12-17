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
        <b>VARIABLES DE PLANTILLA</b>
    </div>
    <div class="card-body p-3 bg-wiev">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <p class="text-muted mb-0 small cfg-descripcion">
                Datos que cambian en cada contrato. En los documentos del paquete se escriben como <code>{{NOMBRE_VARIABLE}}</code>.
            </p>
            <button type="button" class="btn btn-sofia btn-sm shadow" id="btnNuevaVariable">
                <i class="fas fa-plus-circle me-1"></i>Nueva Variable
            </button>
        </div>

        <div class="cfg-filtros mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" class="form-control" id="buscarVariable" placeholder="Buscar por variable o descripción...">
                    </div>
                </div>
                <div class="col-6 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroCategoria" class="small text-muted text-nowrap mb-0">Categoría:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroCategoria">
                        <option value="">Todas</option>
                    </select>
                </div>
                <div class="col-6 col-lg-3 d-flex align-items-center gap-2">
                    <label for="filtroEstadoVariable" class="small text-muted text-nowrap mb-0">Estado:</label>
                    <select class="form-select form-select-sm js-select2" id="filtroEstadoVariable">
                        <option value="1" selected>Activo</option>
                        <option value="0">Inactivo</option>
                        <option value="">Todos</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card shadow-sm cfg-tarjeta">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <span class="fw-bold">Variables registradas
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1" id="conteoVariables">0 registros</span>
                </span>
            </div>
            <div class="card-body p-2">
                <table id="tablaVariables" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Variable</th>
                            <th>Descripción</th>
                            <th class="text-center">Categoría</th>
                            <th class="text-center">Tipo</th>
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
<div class="modal fade cfg-modal" id="modalVariable" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloModalVariable"><i class="fas fa-plus-circle me-2"></i>Nueva Variable</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formVariable" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" id="idVariable" value="0">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="tagVariable" class="form-label">Variable <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text font-monospace">{{</span>
                                <input type="text" class="form-control font-monospace text-uppercase" id="tagVariable" maxlength="60" placeholder="NUMERO_CDP">
                                <span class="input-group-text font-monospace">}}</span>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label for="categoriaVariable" class="form-label">Categoría <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-select2" id="categoriaVariable" data-placeholder="Seleccione la categoría">
                                <option value=""></option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="descripcionVariable" class="form-label">Descripción <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="descripcionVariable" maxlength="200" placeholder="Ej: Certificado de Disponibilidad Presupuestal">
                        </div>
                        <div class="col-md-6">
                            <label for="origenVariable" class="form-label">Tipo de variable <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-select2" id="origenVariable">
                                <option value="MANUAL">Manual: se digita en el Excel</option>
                                <option value="AUTOMATICA">Automática: la completa el sistema</option>
                                <option value="CALCULADA">Calculada: se deriva de otra variable</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="grupoAmbito">
                            <label for="ambitoVariable" class="form-label">Se diligencia <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-select2" id="ambitoVariable">
                                <option value="CONTRATO">Por contrato: cambia en cada fila del Excel</option>
                                <option value="COMUN">Una vez para todos: igual en todos los contratos</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-none" id="grupoReglaAutomatica">
                            <label for="reglaAutomatica" class="form-label">Valor que toma <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-select2" id="reglaAutomatica" data-placeholder="Seleccione el valor">
                                <option value=""></option>
                            </select>
                        </div>
                        <div class="col-12 d-none" id="grupoReglaCalculada">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="reglaCalculada" class="form-label">Regla de cálculo <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm js-select2" id="reglaCalculada" data-placeholder="Seleccione la regla">
                                        <option value=""></option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="fuenteCalculada" class="form-label">Se calcula a partir de <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm js-select2" id="fuenteCalculada" data-placeholder="Seleccione la variable">
                                        <option value=""></option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5 d-none" id="grupoTipoDato">
                            <label for="tipoDatoVariable" class="form-label">Tipo de campo en el formulario <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-select2" id="tipoDatoVariable">
                                <option value="TEXTO">Texto corto (o lista de opciones)</option>
                                <option value="TEXTO_LARGO">Texto largo</option>
                                <option value="NUMERO">Número</option>
                                <option value="FECHA">Fecha</option>
                            </select>
                            <div class="cfg-secundario mt-1">No va en el Excel: se diligencia en Contratación.</div>
                        </div>
                        <div class="col-12 col-md" id="grupoOpciones">
                            <label for="opcionesVariable" class="form-label">Lista de opciones <span class="text-muted fw-normal">(opcional)</span></label>
                            <textarea class="form-control form-control-sm" id="opcionesVariable" rows="2" maxlength="500" placeholder="CC | CE | NIT"></textarea>
                            <div class="cfg-secundario mt-1">Separe con | o con saltos de línea. El Excel mostrará una lista desplegable.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarVariable"><i class="fas fa-save me-1"></i>Guardar</button>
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
$plantilla->addScriptFile("{$host}/src/contratacion/configuracion/variables/js/variables.js?v=" . date("YmdHis"));
echo $plantilla->render();
