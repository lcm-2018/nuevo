<?php

$modalWordGenerado = <<<HTML
<div class="modal fade cfg-modal" id="modalWordGenerado" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-ancho">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div class="overflow-hidden">
                    <h5 class="modal-title mb-0 text-truncate" id="tituloWordGenerado"><i class="fas fa-file-word me-2"></i>Documento</h5>
                    <div class="small opacity-75" id="origenWordGenerado"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="row g-3">
                    <div class="col-12 col-lg-3">
                        <ul class="nav nav-pills nav-fill small mb-2">
                            <li class="nav-item"><button type="button" class="nav-link active" id="pestanaResumenGenerado" data-bs-toggle="tab" data-bs-target="#tabResumenGenerado">Resumen</button></li>
                            <li class="nav-item"><button type="button" class="nav-link" id="pestanaTrazaGenerado" data-bs-toggle="tab" data-bs-target="#tabTrazaGenerado">Trazabilidad</button></li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="tabResumenGenerado">
                                <div class="info-word" id="infoWordGenerado"></div>
                            </div>
                            <div class="tab-pane fade" id="tabTrazaGenerado">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted">Versiones y ediciones del documento</span>
                                    <button type="button" class="btn btn-outline-sofia btn-sm" id="btnRecargarTrazaGenerado" title="Recargar"><i class="fas fa-sync-alt"></i></button>
                                </div>
                                <div class="traza-generado" id="listaTrazaGenerado"></div>
                                <div class="cfg-secundario d-none" id="vacioTrazaGenerado">Sin versiones registradas.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-9">
                        <div class="alert alert-secondary py-2 small d-none align-items-center justify-content-between gap-2" id="avisoWordGenerado">
                            <span><i class="fas fa-lock me-1"></i><span id="textoAvisoWordGenerado"></span></span>
                            <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnLiberarWordGenerado"><i class="fas fa-unlock me-1"></i>Liberar</button>
                        </div>
                        <div class="small text-muted mb-2" id="ayudaWordGenerado">
                            <i class="fas fa-info-circle me-1"></i>Cada guardado crea una <b>versión nueva</b> y la anterior queda en la trazabilidad. Solo se puede escribir y borrar texto; los datos del contrato en la carga no cambian.
                        </div>
                        <div class="editor-word" id="editorWordGenerado"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 flex-wrap">
                <span class="badge bg-warning-subtle text-warning-emphasis me-auto d-none" id="avisoCambiosWordGenerado"><i class="fas fa-circle fa-xs me-1"></i>Cambios sin guardar</span>
                <div class="flex-grow-1 d-none" id="grupoNotaWordGenerado">
                    <input type="text" class="form-control form-control-sm" id="notaWordGenerado" maxlength="500" placeholder="Nota de la edición (obligatoria, de 10 a 500 caracteres)">
                </div>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-sofia btn-sm d-none" id="btnGuardarWordGenerado" disabled><i class="fas fa-save me-1"></i>Guardar nueva versión</button>
            </div>
        </div>
    </div>
</div>
HTML;
