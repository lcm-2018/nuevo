<?php

$seccionNovedades = <<<HTML
<div class="card shadow-sm cfg-tarjeta mt-3 d-none seccion-colapsable" id="seccionNovedades" data-abierta="0">
    <div class="card-header py-2 d-flex justify-content-between align-items-center gap-2">
        <button type="button" class="btn-seccion" data-bs-toggle="collapse" data-bs-target="#cuerpoNovedades" aria-expanded="false" aria-controls="cuerpoNovedades"><span class="fw-bold">Novedades y modificaciones contractuales</span><span class="badge rounded-pill bg-info-subtle text-info-emphasis" id="conteoNovedades">0</span><i class="fas fa-chevron-down icono-colapso"></i></button>
        <span id="envolturaNuevaNovedad" class="d-inline-block"><button type="button" class="btn btn-sofia btn-sm d-none" id="btnNuevaNovedad"><i class="fas fa-plus me-1"></i>Nueva novedad</button></span>
    </div>
    <div class="collapse" id="cuerpoNovedades">
    <div class="card-body p-2 table-responsive tabla-limitada">
        <table id="tablaNovedades" class="table table-hover table-sm align-middle w-100 cfg-tabla">
            <thead>
                <tr>
                    <th>Novedad</th>
                    <th>Detalle</th>
                    <th class="text-center">Estado</th>
                    <th>Última modificación</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <div class="cfg-secundario d-none p-2" id="vacioNovedades">Este contrato no tiene novedades registradas.</div>
    </div>
    </div>
</div>
HTML;

$seccionInformes = <<<HTML
<div class="card shadow-sm cfg-tarjeta mt-3 d-none seccion-colapsable" id="seccionInformes" data-abierta="0">
    <div class="card-header py-2 d-flex justify-content-between align-items-center gap-2">
        <button type="button" class="btn-seccion" data-bs-toggle="collapse" data-bs-target="#cuerpoInformes" aria-expanded="false" aria-controls="cuerpoInformes"><span class="fw-bold">Informes de supervisión</span><span class="badge rounded-pill bg-info-subtle text-info-emphasis" id="conteoInformes">0</span><i class="fas fa-chevron-down icono-colapso"></i></button>
        <span id="envolturaNuevoInforme" class="d-inline-block"><button type="button" class="btn btn-sofia btn-sm d-none" id="btnNuevoInforme"><i class="fas fa-plus me-1"></i>Nuevo informe</button></span>
    </div>
    <div class="collapse" id="cuerpoInformes">
    <div class="card-body p-2 table-responsive tabla-limitada">
        <table id="tablaInformes" class="table table-hover table-sm align-middle w-100 cfg-tabla">
            <thead>
                <tr>
                    <th>Informe</th>
                    <th>Detalle</th>
                    <th class="text-center">Estado</th>
                    <th>Última modificación</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <div class="cfg-secundario d-none p-2" id="vacioInformes">Este contrato no tiene informes de supervisión.</div>
    </div>
    </div>
</div>
HTML;

$modalNuevaNovedad = <<<HTML
<div class="modal fade cfg-modal" id="modalNuevaNovedad" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i><span id="tituloNuevaNovedad">Radicar nueva novedad</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formNuevaNovedad" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="tipoNovedad" class="form-label"><span id="rotuloTipoNovedad">Tipo de modificación</span> <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="tipoNovedad" data-placeholder="Seleccione el tipo"></select>
                    </div>
                    <div class="mb-3 d-none" id="grupoProrroga">
                        <label for="prorrogaMeses" class="form-label">Prórroga en meses <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-sm" id="prorrogaMeses" min="1" max="60" step="1">
                    </div>
                    <div class="mb-3 d-none" id="grupoAdicion">
                        <label for="valorAdicional" class="form-label">Valor adicional en pesos (COP) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="valorAdicional" inputmode="numeric" maxlength="18" placeholder="Ej: 12000000">
                    </div>
                    <div class="row g-2 mb-3 d-none" id="grupoSuspension">
                        <div class="col-6">
                            <label for="fechaInicioNovedad" class="form-label"><span id="rotuloInicioNovedad">Inicio de la suspensión</span> <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="fechaInicioNovedad">
                        </div>
                        <div class="col-6">
                            <label for="fechaFinNovedad" class="form-label"><span id="rotuloFinNovedad">Fin de la suspensión</span> <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="fechaFinNovedad">
                        </div>
                    </div>
                    <div class="mb-3 d-none" id="grupoAvance">
                        <label for="avanceNovedad" class="form-label">Avance de ejecución (%) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-sm" id="avanceNovedad" min="0" max="100" step="1" placeholder="0 a 100">
                    </div>
                    <div class="mb-3 d-none" id="grupoReinicio">
                        <label for="suspensionNovedad" class="form-label">Suspensión que se reinicia <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="suspensionNovedad" data-placeholder="Seleccione la suspensión"></select>
                    </div>
                    <div class="mb-3 d-none" id="grupoCesion">
                        <label for="nitCesionario" class="form-label">Documento del cesionario <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="nitCesionario" maxlength="20" placeholder="NIT o cédula del tercero registrado">
                    </div>
                    <div class="mb-3 d-none" id="grupoCierre">
                        <label for="tipoCierreNovedad" class="form-label"><span id="rotuloTipoCierre">Tipo</span> <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="tipoCierreNovedad" data-placeholder="Seleccione el tipo"></select>
                    </div>
                    <div class="mb-3 d-none" id="grupoFechaEvento">
                        <label for="fechaEventoNovedad" class="form-label"><span id="rotuloFechaEvento">Fecha</span> <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="fechaEventoNovedad">
                    </div>
                    <div class="row g-2 mb-3 d-none" id="grupoLiquidacion">
                        <div class="col-6">
                            <label for="valorEntidadNovedad" class="form-label">A favor de la entidad (COP)</label>
                            <input type="text" class="form-control form-control-sm" id="valorEntidadNovedad" inputmode="numeric" maxlength="18" placeholder="0">
                        </div>
                        <div class="col-6">
                            <label for="valorContratistaNovedad" class="form-label">A favor del contratista (COP)</label>
                            <input type="text" class="form-control form-control-sm" id="valorContratistaNovedad" inputmode="numeric" maxlength="18" placeholder="0">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label for="justificacionNovedad" class="form-label"><span id="rotuloJustificacion">Justificación</span> <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" id="justificacionNovedad" rows="4" maxlength="1000" placeholder="Motivo técnico de la novedad (mínimo 10 caracteres)"></textarea>
                    </div>
                    <div class="small text-muted"><i class="fas fa-info-circle me-1"></i>Al radicarla se genera la minuta desde la plantilla de la modalidad; después se puede editar y versionar.</div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGenerarNovedad"><i class="fas fa-file-word me-1"></i><span id="textoBtnGenerar">Generar minuta de novedad</span></button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$modalEstadoNovedad = <<<HTML
<div class="modal fade cfg-modal" id="modalEstadoNovedad" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-exchange-alt me-2"></i>Cambiar estado de la novedad</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEstadoNovedad" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="fw-semibold mb-2" id="nombreNovedadEstado">—</div>
                    <div class="mb-3">
                        <label for="estadoNovedadDestino" class="form-label">Nuevo estado <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="estadoNovedadDestino"></select>
                    </div>
                    <div class="mb-2">
                        <label for="observacionNovedad" class="form-label">Observación <span class="text-danger" id="marcaObservacionNovedad">*</span></label>
                        <textarea class="form-control form-control-sm" id="observacionNovedad" rows="3" maxlength="500" placeholder="Motivo o comentario del cambio"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarEstadoNovedad"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$modalVersionesNovedad = <<<HTML
<div class="modal fade cfg-modal" id="modalVersionesNovedad" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-history me-2"></i>Versiones de la minuta</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="fw-semibold mb-2" id="nombreNovedadVersiones">—</div>
                <table class="table table-sm align-middle w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th class="text-center">Versión</th>
                            <th>Archivo y nota</th>
                            <th>Quién y cuándo</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpoVersionesNovedad"></tbody>
                </table>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
HTML;
