<?php

$modalWord = <<<HTML
<div class="modal fade cfg-modal" id="modalWordExpediente" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-ancho">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div class="overflow-hidden">
                    <h5 class="modal-title mb-0 text-truncate" id="tituloWordExpediente"><i class="fas fa-file-word me-2"></i>Documento</h5>
                    <div class="small opacity-75" id="origenWordExpediente"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="row g-3">
                    <div class="col-12 col-lg-3">
                        <div class="info-word" id="infoWordExpediente"></div>
                    </div>
                    <div class="col-12 col-lg-9">
                        <div class="alert alert-secondary py-2 small d-none" id="avisoWordLectura">
                            <i class="fas fa-lock me-1"></i>El expediente no está en borrador o no tiene permiso de modificación: el documento se muestra en modo consulta.
                        </div>
                        <div class="small text-muted mb-2" id="ayudaWordExpediente">
                            <i class="fas fa-info-circle me-1"></i>Los cambios se guardan en una <b>copia propia de este expediente</b>; la plantilla de la configuración no se modifica. Solo se puede escribir y borrar texto.
                        </div>
                        <div class="editor-word" id="editorWordExpediente"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <span class="badge bg-warning-subtle text-warning-emphasis me-auto d-none" id="avisoCambiosWord"><i class="fas fa-circle fa-xs me-1"></i>Cambios sin guardar</span>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnRestaurarWord"><i class="fas fa-undo me-1"></i>Restaurar la versión de la configuración</button>
                <button type="button" class="btn btn-sofia btn-sm d-none" id="btnGuardarWord" disabled><i class="fas fa-save me-1"></i>Guardar</button>
            </div>
        </div>
    </div>
</div>
HTML;
