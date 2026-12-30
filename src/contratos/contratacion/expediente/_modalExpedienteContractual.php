<?php

$modalExpedienteContractual = <<<HTML
<div class="modal fade cfg-modal" id="modalExpedienteContractual" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-folder-open me-2"></i>Expediente contractual</h5>
                <span class="badge bg-light text-dark ms-3" id="encEtapa">—</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="alert alert-warning py-2 small d-none" id="avisoDevuelto">
                    <i class="fas fa-undo me-1"></i><span id="textoDevuelto"></span>
                </div>
                <div class="card shadow-sm cfg-tarjeta mb-3">
                    <div class="card-body p-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-lg-4">
                                <div class="cfg-secundario">Contrato</div>
                                <div class="fw-semibold fs-5" id="encNumero">—</div>
                                <div class="cfg-secundario" id="encExpediente">—</div>
                            </div>
                            <div class="col-12 col-lg-5">
                                <div class="cfg-secundario">Contratista</div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="fw-semibold" id="encContratista">—</div>
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 d-none" id="btnCambiarContratista" title="Cambiar contratista"><i class="fas fa-user-edit"></i></button>
                                </div>
                                <div class="cfg-secundario" id="encPerfil">—</div>
                            </div>
                            <div class="col-12 col-lg-3">
                                <div class="cfg-secundario">Valor</div>
                                <div class="fw-semibold" id="encValor">—</div>
                                <div class="cfg-secundario" id="encPlazo">—</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Avance de la fase</span>
                                <span class="fw-semibold" id="textoAvance">0 de 0 completados</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" id="barraAvance" role="progressbar" style="width: 0%; background-color: #1a659d;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="contenedorBalance"></div>

                <div class="row g-3">
                    <div class="col-12" id="columnaDocumentosFase">
                        <div class="card shadow-sm cfg-tarjeta">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center gap-2">
                                <span class="fw-bold">Documentos de la fase</span>
                                <button type="button" class="btn btn-outline-sofia btn-sm" id="btnAlternarTrazabilidad"><i class="fas fa-history me-1"></i><span id="textoAlternarTrazabilidad">Mostrar trazabilidad</span></button>
                            </div>
                            <div class="card-body p-2 table-responsive">
                                <table id="tablaDocumentosFase" class="table table-hover table-sm align-middle w-100 cfg-tabla">
                                    <thead>
                                        <tr>
                                            <th class="text-center">#</th>
                                            <th>Documento</th>
                                            <th>Responsable</th>
                                            <th class="text-center">Estado</th>
                                            <th>Soporte</th>
                                            <th>Última modificación</th>
                                            <th class="text-center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-xl-4 d-none" id="columnaTrazabilidad">
                        <div class="card shadow-sm cfg-tarjeta">
                            <div class="card-header py-2">
                                <span class="fw-bold">Trazabilidad</span>
                            </div>
                            <div class="card-body p-3">
                                <ul class="list-unstyled mb-0 linea-tiempo" id="listaEventos"></ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="contenedorDatosEjecucion"></div>
                <div id="contenedorInformes"></div>
                <div id="contenedorPagos"></div>
                <div id="contenedorNovedades"></div>
            </div>
            <div class="modal-footer py-2">
                <span class="small text-muted me-auto d-none" id="avisoFormalizar"><i class="fas fa-info-circle me-1"></i><span id="textoFormalizar"></span></span>
                <button type="button" class="btn btn-outline-warning btn-sm d-none" id="btnDevolverContrato"><i class="fas fa-undo me-1"></i>Devolver a Precontratación</button>
                <span id="envolturaFormalizar" class="d-inline-block"><button type="button" class="btn btn-sofia btn-sm d-none" id="btnFormalizarContrato"><i class="fas fa-check-double me-1"></i><span id="textoBtnFormalizar">Formalizar contrato</span></button></span>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
HTML;

$modalEstadoDocumento = <<<HTML
<div class="modal fade cfg-modal" id="modalEstadoDocumento" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-exchange-alt me-2"></i>Cambiar estado</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEstadoDocumento" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="fw-semibold mb-2" id="nombreDocumentoEstado">—</div>
                    <div class="mb-3">
                        <label for="estadoDestino" class="form-label">Nuevo estado <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="estadoDestino"></select>
                    </div>
                    <div class="mb-2">
                        <label for="observacionEstado" class="form-label">Observación <span class="text-danger" id="marcaObservacion">*</span></label>
                        <textarea class="form-control form-control-sm" id="observacionEstado" rows="3" maxlength="500" placeholder="Motivo o comentario del cambio"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarEstado"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$modalVersionesDocumento = <<<HTML
<div class="modal fade cfg-modal" id="modalVersionesDocumento" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-history me-2"></i>Versiones del documento</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="fw-semibold mb-2" id="nombreDocumentoVersiones">—</div>
                <table class="table table-sm align-middle w-100 cfg-tabla">
                    <thead>
                        <tr>
                            <th class="text-center">Versión</th>
                            <th>Archivo y nota</th>
                            <th>Quién y cuándo</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpoVersiones"></tbody>
                </table>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
HTML;

$modalEditorDocumento = <<<HTML
<div class="modal fade cfg-modal" id="modalEditorDocumento" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-ancho">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div class="overflow-hidden">
                    <h5 class="modal-title mb-0 text-truncate" id="tituloEditorDocumento"><i class="fas fa-file-word me-2"></i>Documento</h5>
                    <div class="small opacity-75" id="origenEditorDocumento"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="alert alert-secondary py-2 small d-none" id="avisoEditorDocumento"><i class="fas fa-lock me-1"></i><span id="textoAvisoEditorDocumento"></span></div>
                <div class="small text-muted mb-2 d-none" id="ayudaEditorDocumento">
                    <i class="fas fa-info-circle me-1"></i>Cada guardado crea una <b>versión nueva</b> y la anterior se conserva en el historial. Solo se puede escribir y borrar texto; para cambiar la estructura descargue el documento, edítelo y cargue una versión nueva.
                </div>
                <div class="editor-word" id="editorWordContractual"></div>
            </div>
            <div class="modal-footer py-2 flex-wrap">
                <span class="badge bg-warning-subtle text-warning-emphasis me-auto d-none" id="avisoCambiosEditorDocumento"><i class="fas fa-circle fa-xs me-1"></i>Cambios sin guardar</span>
                <div class="flex-grow-1 d-none" id="grupoNotaEditorDocumento">
                    <input type="text" class="form-control form-control-sm" id="notaEditorDocumento" maxlength="500" placeholder="Nota de la edición (obligatoria, de 10 a 500 caracteres)">
                </div>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-sofia btn-sm d-none" id="btnGuardarEditorDocumento" disabled><i class="fas fa-save me-1"></i>Guardar nueva versión</button>
            </div>
        </div>
    </div>
</div>
HTML;

$modalFormularioDocumento = <<<HTML
<div class="modal fade cfg-modal" id="modalFormularioDocumento" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div class="overflow-hidden">
                    <h5 class="modal-title mb-0 text-truncate" id="tituloFormularioDocumento"><i class="fas fa-list-alt me-2"></i>Formulario</h5>
                    <div class="small opacity-75" id="subtituloFormularioDocumento"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formFormularioDocumento" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="alert alert-secondary py-2 small d-none" id="avisoFormularioDocumento"><i class="fas fa-lock me-1"></i>El documento no admite cambios: solo puede consultar los datos.</div>
                    <div class="small text-muted mb-3"><i class="fas fa-info-circle me-1"></i>Al guardar, los datos nuevos se escriben en el documento de la versión actual. Si cambia un dato que ya está escrito, se crea una <b>versión nueva</b> y la anterior queda en el historial.</div>
                    <div class="row g-3" id="camposFormularioDocumento"></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarFormularioDocumento"><i class="fas fa-save me-1"></i>Guardar y aplicar al documento</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$modalDevolverContrato = <<<HTML
<div class="modal fade cfg-modal" id="modalDevolverContrato" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-undo me-2"></i>Devolver a Precontratación</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formDevolverContrato" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 small">
                        <i class="fas fa-exclamation-triangle me-1"></i>El contrato quedará como devuelto y se podrá corregir en Precontratación. Mientras tanto no se puede modificar aquí.
                    </div>
                    <div class="mb-2">
                        <label for="motivoDevolucion" class="form-label">Motivo de la devolución <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" id="motivoDevolucion" rows="4" maxlength="500" placeholder="Explique qué debe corregirse (mínimo 10 caracteres)"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-sm" id="btnConfirmarDevolucion"><i class="fas fa-undo me-1"></i>Devolver</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade cfg-modal" id="modalCambiarContratista" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Cambiar contratista</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCambiarContratista" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 small">
                        <i class="fas fa-exclamation-triangle me-1"></i>Los documentos del contrato se regenerarán con los datos del nuevo contratista. Las versiones anteriores quedan en el historial.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contratista actual</label>
                        <div class="form-control form-control-sm bg-light" id="contratistaActual">—</div>
                    </div>
                    <div class="mb-3">
                        <label for="nuevoContratista" class="form-label">Nuevo contratista <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="nuevoContratista" data-placeholder="Buscar por cédula o nombre"></select>
                    </div>
                    <div class="mb-2">
                        <label for="motivoContratista" class="form-label">Motivo del cambio <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" id="motivoContratista" rows="3" maxlength="400" placeholder="Explique por qué se cambia el contratista (mínimo 10 caracteres)"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnConfirmarContratista"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$modalSoporteDocumento = <<<HTML
<div class="modal fade cfg-modal" id="modalSoporteDocumento" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-paperclip me-2"></i><span id="tituloSoporte">Adjuntar soporte</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formSoporteDocumento" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="fw-semibold mb-2" id="nombreDocumentoSoporte">—</div>
                    <div class="alert alert-warning py-2 small d-none" id="motivoSubsanar"><i class="fas fa-undo me-1"></i><b>Motivo de la devolución:</b> <span id="textoMotivoSubsanar"></span></div>
                    <div class="mb-2">
                        <label for="archivoSoporte" class="form-label">Archivo (.pdf o .docx, máx. 5 MB) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control form-control-sm" id="archivoSoporte" accept=".pdf,.docx">
                    </div>
                    <div class="mb-2 d-none" id="grupoNotaSoporte">
                        <label for="notaSoporte" class="form-label">Nota de la versión <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" id="notaSoporte" rows="3" maxlength="500" placeholder="Qué cambió en esta versión (mínimo 10 caracteres)"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarSoporte"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;
