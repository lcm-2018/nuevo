<?php

$modalPaquete = <<<HTML
<div class="modal fade" id="modalPaquete" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2 bg-sofia text-white align-items-start">
                <div class="d-flex align-items-start gap-3">
                    <div class="icono-paquete"><i class="fas fa-folder-open"></i></div>
                    <div>
                        <div class="fw-bold">Configuración de Paquete Documental: <span id="nombreModalidadPaquete">—</span></div>
                        <div class="small opacity-75">
                            <span class="badge-codigo-claro" id="codigoModalidadPaquete">—</span>
                            <span class="ms-2"><i class="fas fa-sitemap me-1"></i><span id="esquemaPaquete">—</span></span>
                            <span class="ms-2">Vigencia <span id="vigenciaPaquete">—</span></span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="alert alert-secondary py-2 small d-none" id="avisoSoloLectura">
                    <i class="fas fa-lock me-1"></i>La modalidad está inactiva o no tiene permiso de modificación: el paquete se muestra en modo consulta.
                </div>

                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabObligatorios" type="button" id="pestanaObligatorios">
                            <i class="fas fa-check-circle me-1 text-success"></i>Obligatorios (<span id="conteoObligatorios">0</span>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCondicionales" type="button" id="pestanaCondicionales">
                            <i class="fas fa-random me-1 text-warning"></i>Condicionales (<span id="conteoCondicionales">0</span>)
                        </button>
                    </li>
                </ul>

                <div class="bg-white border border-top-0 rounded-bottom p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="small fw-bold text-muted"><i class="fas fa-list-ol me-1"></i>SECUENCIA Y REQUISITOS DEL EXPEDIENTE
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1"><span id="conteoTotal">0</span> documentos configurados</span>
                        </div>
                        <button type="button" class="btn btn-outline-sofia btn-sm" id="btnAgregarDocumento" disabled>
                            <i class="fas fa-plus-circle me-1"></i>Agregar Documento al Paquete
                        </button>
                    </div>

                    <div class="panel-documento d-none mb-3" id="panelDocumento">
                        <form id="formDocumentoPaquete" autocomplete="off" novalidate>
                            <input type="hidden" id="editandoDocumento" value="0">
                            <div class="fw-bold small mb-2" id="tituloPanelDocumento"><i class="fas fa-plus-circle me-1"></i>Agregar documento</div>
                            <div class="row g-2">
                                <div class="col-12 col-lg-6" id="grupoSelectorDocumento">
                                    <label for="selectorDocumento" class="form-label small fw-bold mb-1">Documento <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm js-select2" id="selectorDocumento" data-placeholder="Buscar documento por nombre o fase">
                                        <option value=""></option>
                                    </select>
                                </div>
                                <div class="col-12 col-lg-6 d-none" id="grupoNombreDocumento">
                                    <label class="form-label small fw-bold mb-1">Documento</label>
                                    <div class="form-control form-control-sm bg-light" id="nombreDocumentoEditado"></div>
                                </div>
                                <div class="col-12 col-lg-2">
                                    <label for="tipoDocumentoPaquete" class="form-label small fw-bold mb-1">Exigibilidad <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm js-select2" id="tipoDocumentoPaquete"></select>
                                </div>
                                <div class="col-12 col-lg-4">
                                    <label for="reglaDocumentoPaquete" class="form-label small fw-bold mb-1">Observaciones</label>
                                    <input type="text" class="form-control form-control-sm" id="reglaDocumentoPaquete" maxlength="500" placeholder="Ej: Solo si el valor supera 850 SMMLV">
                                </div>
                            </div>
                            <div class="small text-muted mt-2" id="detalleDocumento"></div>
                            <div class="text-end mt-2">
                                <button type="button" class="btn btn-light btn-sm" id="btnCancelarPanel">Cancelar</button>
                                <button type="submit" class="btn btn-sofia btn-sm"><i class="fas fa-check me-1"></i>Aplicar</button>
                            </div>
                        </form>
                    </div>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tabObligatorios">
                            <div class="lista-paquete" id="listaObligatorios"></div>
                            <div class="text-center text-muted small py-4 d-none" id="vacioObligatorios">No hay documentos obligatorios en el paquete.</div>
                        </div>
                        <div class="tab-pane fade" id="tabCondicionales">
                            <div class="lista-paquete" id="listaCondicionales"></div>
                            <div class="text-center text-muted small py-4 d-none" id="vacioCondicionales">No hay documentos condicionales en el paquete.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <span class="badge bg-warning-subtle text-warning-emphasis me-auto d-none" id="avisoCambios"><i class="fas fa-circle fa-xs me-1"></i>Cambios sin guardar</span>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-sofia btn-sm" id="btnGuardarPaquete" disabled><i class="fas fa-save me-1"></i>Guardar Configuración</button>
            </div>
        </div>
    </div>
</div>
HTML;

$modalPaquete .= <<<HTML
<div class="modal fade" id="modalExtractor" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-ancho">
        <div class="modal-content">
            <div class="modal-header py-2 bg-sofia text-white">
                <div class="overflow-hidden">
                    <div class="fw-bold"><i class="fas fa-highlighter me-2"></i>Configuración de Plantilla / Gestión de Variables</div>
                    <div class="small opacity-75 text-truncate" id="documentoExtractor">—</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="alert alert-secondary py-2 small d-none" id="avisoExtractorLectura">
                    <i class="fas fa-lock me-1"></i>La modalidad está inactiva o no tiene permiso de modificación: se muestra en modo consulta.
                </div>
                <div class="paneles-extractor" id="panelesExtractor">
                    <div class="panel-extractor-izquierdo">
                        <div class="bloque-plantilla">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <div class="flex-grow-1 small overflow-hidden">
                                    <span class="fw-bold text-muted"><i class="fas fa-file-word me-1"></i>PLANTILLA DEL DOCUMENTO</span>
                                    <span class="text-muted ms-2" id="estadoPlantillaDocumento">Sin documento cargado</span>
                                </div>
                                <label for="archivoPlantillaDocumento" class="btn btn-outline-sofia btn-sm mb-0" id="btnSubirPlantillaDocumento" title="Cargar o reemplazar el archivo (.docx) del documento">
                                    <i class="fas fa-file-upload"></i>
                                </label>
                                <input type="file" class="d-none" id="archivoPlantillaDocumento" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                                <button type="button" class="btn btn-outline-sofia btn-sm" id="btnTomarVariables" title="Tomar variables: agrega a la lista las {{VARIABLES}} que ya están escritas en el documento">
                                    <i class="fas fa-tags"></i>
                                </button>
                                <button type="button" class="btn btn-outline-sofia btn-sm" id="btnDescargarPlantillaDocumento" title="Descargar plantilla (.docx) con las {{VARIABLES}}">
                                    <i class="fas fa-download"></i>
                                </button>
                                <button type="button" class="btn btn-light btn-sm text-danger" id="btnEliminarPlantillaDocumento" title="Eliminar el documento"><i class="fas fa-trash-alt"></i></button>
                            </div>
                            <label for="archivoPlantillaDocumento" class="zona-carga d-none" id="zonaCargaDocumento">
                                <i class="fas fa-cloud-upload-alt fa-2x mb-2"></i>
                                <span class="fw-bold">Arrastre aquí el documento o haga clic para seleccionarlo</span>
                                <span class="small text-muted">Documento (.docx) · máximo 5 MB</span>
                            </label>
                            <div class="text-center text-muted small py-4 d-none" id="sinWordDocumento">El documento no tiene archivo cargado.</div>
                            <div class="editor-word d-none" id="editorDocumento"></div>
                            <div class="small text-muted mt-2 d-none" id="ayudaPlantillaDocumento">
                                <i class="fas fa-mouse-pointer me-1"></i>Edite el documento directamente. Seleccione con el mouse el dato que cambia en cada contrato y pulse <b>+ Variable</b>.
                            </div>
                        </div>
                    </div>
                    <div class="divisor-paneles" id="divisorExtractor" title="Arrastre para cambiar el ancho de los paneles (doble clic: restablecer)"></div>
                    <div class="panel-extractor-derecho">
                        <div class="bloque-plantilla">
                            <ul class="nav nav-pills nav-fill small mb-2" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active py-1" data-bs-toggle="tab" data-bs-target="#tabVariablesExtractor" type="button" id="pestanaVariablesExtractor">
                                        <i class="fas fa-tags me-1"></i>Variables
                                        <span class="badge rounded-pill bg-light text-dark ms-1" id="conteoVariablesExtractor">0</span>
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link py-1" data-bs-toggle="tab" data-bs-target="#tabHistorialExtractor" type="button" id="pestanaHistorialExtractor">
                                        <i class="fas fa-history me-1"></i>Historial
                                    </button>
                                </li>
                            </ul>
                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="tabVariablesExtractor">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="small fw-bold text-muted">VARIABLES QUE APORTA</div>
                                        <button type="button" class="btn btn-outline-sofia btn-sm" id="btnAgregarManual" title="Agregar una variable que no aparece en el documento"><i class="fas fa-plus me-1"></i>Manual</button>
                                    </div>
                                    <div class="lista-tarjetas" id="tarjetasVariables"></div>
                                    <div class="text-muted small py-3 text-center" id="vacioTarjetas">Aún no hay variables. Cargue el documento, seleccione un dato y pulse + Variable.</div>
                                    <datalist id="sugerenciasVariables"></datalist>
                                </div>
                                <div class="tab-pane fade" id="tabHistorialExtractor">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="small fw-bold text-muted">HISTORIAL DEL DOCUMENTO</div>
                                        <button type="button" class="btn btn-outline-sofia btn-sm" id="btnRecargarHistorial" title="Actualizar el historial"><i class="fas fa-sync-alt"></i></button>
                                    </div>
                                    <div class="lista-historial" id="listaHistorial"></div>
                                    <div class="text-muted small py-3 text-center" id="vacioHistorial">Este documento aún no tiene movimientos registrados.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <span class="badge bg-warning-subtle text-warning-emphasis me-auto d-none" id="avisoCambiosExtractor"><i class="fas fa-circle fa-xs me-1"></i>Cambios sin guardar</span>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-sofia btn-sm" id="btnGuardarExtractor" disabled><i class="fas fa-save me-1"></i>Guardar</button>
            </div>
        </div>
    </div>
</div>
HTML;

