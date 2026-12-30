<?php

$modalExpediente = <<<HTML
<div class="modal fade cfg-modal" id="modalExpediente" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloExpediente"><i class="fas fa-folder-open me-2"></i>Nuevo expediente de contratación</h5>
                <span class="ms-3" id="estadoExpediente"></span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="pasos-expediente mb-3">
                    <div class="paso-expediente activo" data-paso="1">
                        <span class="numero-paso">1</span>
                        <div><div class="titulo-paso">Modalidad y Perfil</div><div class="detalle-paso">Parámetros del expediente</div></div>
                    </div>
                    <div class="paso-expediente bloqueado" data-paso="2" id="paso2Expediente">
                        <span class="numero-paso">2</span>
                        <div><div class="titulo-paso">Documentos Base</div><div class="detalle-paso">Paquete documental</div></div>
                        <i class="fas fa-lock ms-auto icono-bloqueo"></i>
                    </div>
                    <div class="paso-expediente bloqueado" data-paso="3" id="paso3Expediente">
                        <span class="numero-paso">3</span>
                        <div><div class="titulo-paso">Carga Masiva</div><div class="detalle-paso">Datos de los contratos</div></div>
                        <i class="fas fa-lock ms-auto icono-bloqueo"></i>
                    </div>
                    <div class="paso-expediente bloqueado" data-paso="4" id="paso4Expediente">
                        <span class="numero-paso">4</span>
                        <div><div class="titulo-paso">Validación y Emisión</div><div class="detalle-paso">Paso final</div></div>
                        <i class="fas fa-lock ms-auto icono-bloqueo"></i>
                    </div>
                </div>

                <div id="panelPaso1">
                    <div class="card shadow-sm cfg-tarjeta">
                        <div class="card-header py-2">
                            <span class="fw-bold"><span class="numero-paso me-2">1</span>Parámetros del Expediente y Perfil Contractual</span>
                            <div class="small text-muted ms-4">Esquema y modalidad habilitantes y tipología de la necesidad institucional.</div>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-secondary py-2 small d-none" id="avisoExpedienteLectura">
                                <i class="fas fa-lock me-1"></i>El expediente no está en borrador o no tiene permiso de modificación: se muestra en modo consulta.
                            </div>
                            <form id="formExpediente" autocomplete="off" novalidate>
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label for="esquemaExpediente" class="form-label">Esquema <span class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm js-select2" id="esquemaExpediente" data-placeholder="Seleccione el esquema">
                                            <option value=""></option>
                                        </select>
                                        <div class="form-text">Esquemas activos de la vigencia. No se puede cambiar después de guardar.</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="modalidadExpediente" class="form-label">Modalidad de contratación <span class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm js-select2" id="modalidadExpediente" data-placeholder="Seleccione la modalidad">
                                            <option value=""></option>
                                        </select>
                                        <div class="form-text">Modalidades activas del esquema elegido.</div>
                                    </div>
                                    <div class="col-12">
                                        <label for="perfilExpediente" class="form-label">Perfil o necesidad del servicio <span class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm js-select2" id="perfilExpediente" data-placeholder="Seleccione el perfil">
                                            <option value=""></option>
                                        </select>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div id="panelPaso2" class="d-none">
                    <div class="card shadow-sm cfg-tarjeta">
                        <div class="card-header py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold"><span class="numero-paso me-2">2</span>Documentos Base del Expediente</span>
                                <div class="small text-muted ms-4">Paquete documental de la modalidad. Marque cuáles de los documentos condicionales aplican a este expediente.</div>
                            </div>
                            <div class="d-flex flex-wrap gap-1" id="resumenDocumentos"></div>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-secondary py-2 small d-none" id="avisoDocumentosLectura">
                                <i class="fas fa-lock me-1"></i>El expediente no está en borrador o no tiene permiso de modificación: se muestra en modo consulta.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle cfg-tabla mb-0">
                                    <thead>
                                        <tr>
                                            <th>Fase</th>
                                            <th>Documento</th>
                                            <th class="text-center">Tipo</th>
                                            <th class="text-center">Variables</th>
                                            <th class="text-center">Estado del documento</th>
                                            <th class="text-center">Aplica</th>
                                            <th class="text-center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="cuerpoDocumentos"></tbody>
                                </table>
                            </div>
                            <div class="text-muted small text-center py-3 d-none" id="vacioDocumentos">La modalidad no tiene documentos activos en su paquete.</div>
                        </div>
                    </div>
                </div>
                <div id="panelPaso3" class="d-none">
                    <div class="card shadow-sm cfg-tarjeta">
                        <div class="card-header py-2">
                            <span class="fw-bold"><span class="numero-paso me-2">3</span>Carga Masiva de Datos</span>
                            <div class="small text-muted ms-4">Descargue la plantilla de Excel, diligénciela y cárguela. Una fila por contrato; los documentos se generan para cada contrato.</div>
                        </div>
                        <div class="card-body bg-light">
                            <div class="row g-3 align-items-start">
                                <div class="col-lg-6">
                                    <div class="tarjeta-carga">
                                        <div class="encabezado-carga">
                                            <span class="icono-carga"><i class="fas fa-columns"></i></span>
                                            <div class="flex-grow-1">
                                                <div class="titulo-carga">Plantilla de Excel</div>
                                                <div class="subtitulo-carga">Columnas que llevará el archivo</div>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#columnasExcel" aria-expanded="false" aria-controls="columnasExcel"><span class="texto-columnas-cerrado">Ver columnas</span><span class="texto-columnas-abierto">Ocultar columnas</span></button>
                                                <button type="button" class="btn btn-sofia btn-sm" id="btnDescargarExcel"><i class="fas fa-file-excel me-1"></i>Descargar</button>
                                            </div>
                                        </div>
                                        <div class="cuerpo-carga">
                                            <div class="alert alert-warning py-2 small d-none" id="avisoExcelSinDecidir"></div>
                                            <div class="alert alert-secondary py-2 small d-none" id="avisoExcelSinVariables"></div>
                                            <div class="collapse" id="columnasExcel">
                                            <div class="table-responsive">
                                                <table class="table table-sm align-middle cfg-tabla mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Origen</th>
                                                            <th class="text-center">Variables</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="cuerpoHojasExcel"></tbody>
                                                </table>
                                            </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="tarjeta-carga">
                                        <div class="encabezado-carga">
                                            <span class="icono-carga"><i class="fas fa-upload"></i></span>
                                            <div class="flex-grow-1">
                                                <div class="titulo-carga">Cargar Excel diligenciado</div>
                                                <div class="subtitulo-carga">Primero se valida y luego se confirma</div>
                                            </div>
                                        </div>
                                        <div class="cuerpo-carga">
                                            <div class="alert alert-secondary py-2 small d-none" id="avisoCargaLectura">
                                                <i class="fas fa-lock me-1"></i>El expediente no está en borrador o no tiene permiso de modificación: solo se puede consultar la carga.
                                            </div>
                                            <div id="controlesCarga">
                                                <input type="file" class="d-none" id="archivoCarga" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                                                <label for="archivoCarga" class="zona-carga" id="zonaCargaExcel">
                                                    <i class="fas fa-file-excel fa-2x mb-2"></i>
                                                    <span class="fw-bold" id="textoZonaExcel">Arrastre aquí el Excel diligenciado o haga clic para seleccionarlo</span>
                                                    <span class="small text-muted" id="detalleZonaExcel">Archivo Excel (.xlsx) · máximo 5 MB</span>
                                                </label>
                                                <div class="d-flex flex-wrap gap-2 mt-3">
                                                    <button type="button" class="btn btn-outline-sofia btn-sm" id="btnValidarCarga" disabled><i class="fas fa-check-double me-1"></i>Validar</button>
                                                    <button type="button" class="btn btn-sofia btn-sm d-none" id="btnConfirmarCarga"><i class="fas fa-save me-1"></i>Confirmar carga</button>
                                                </div>
                                            </div>
                                            <div class="mt-3 d-none" id="resultadoCarga">
                                                <div class="small mb-2" id="resumenResultadoCarga"></div>
                                                <div class="table-responsive d-none" id="contenedorErroresCarga">
                                                    <table class="table table-sm align-middle cfg-tabla mb-2">
                                                        <thead>
                                                            <tr>
                                                                <th class="text-center">Fila</th>
                                                                <th>Columna</th>
                                                                <th>Mensaje</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="erroresCarga"></tbody>
                                                    </table>
                                                </div>
                                                <div class="cfg-secundario" id="avisosCarga"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="tarjeta-carga">
                                        <div class="encabezado-carga">
                                            <span class="icono-carga"><i class="fas fa-check-circle"></i></span>
                                            <div class="flex-grow-1">
                                                <div class="titulo-carga">Carga vigente <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis ms-1" id="estadoCargaVigente">Sin carga</span></div>
                                                <div class="subtitulo-carga" id="descripcionCargaVigente">Aún no hay una carga guardada.</div>
                                            </div>
                                            <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnAnularCarga"><i class="fas fa-ban me-1"></i>Anular carga</button>
                                        </div>
                                        <div class="alert alert-warning py-2 small m-3 mb-0 d-none" id="avisoCargaDesactualizada">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Las variables del expediente cambiaron después de esta carga. Descargue la plantilla de nuevo, diligéncielo y vuelva a cargar para que los datos coincidan.
                                        </div>
                                        <div class="cuerpo-carga d-none" id="contenedorContratosCarga">
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                <div class="input-group input-group-sm" style="max-width: 340px;">
                                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                    <input type="text" class="form-control" id="buscarContratoCarga" placeholder="Buscar por nombre, documento o correo...">
                                                </div>
                                                <select class="form-select form-select-sm js-select2" id="filtroEstadoContratoCarga" style="width: 190px;">
                                                    <option value="">Todos los estados</option>
                                                    <option value="VALIDO">Válidos</option>
                                                    <option value="PENDIENTE">Con pendientes</option>
                                                </select>
                                                <span class="cfg-secundario ms-auto" id="resumenContratosCarga"></span>
                                            </div>
                                            <table id="tablaContratosCarga" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">N°</th>
                                                        <th>Contratista</th>
                                                        <th>Contacto</th>
                                                        <th class="text-center">Estado de mapeo</th>
                                                        <th class="text-center">Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="panelPaso4" class="d-none">
                    <div class="card shadow-sm cfg-tarjeta">
                        <div class="card-header py-2">
                            <span class="fw-bold"><span class="numero-paso me-2">4</span>Validación y Emisión</span>
                            <div class="small text-muted ms-4">Valide el expediente y emita los documentos: se genera el contrato y cada documento del paquete para cada fila de la carga.</div>
                        </div>
                        <div class="card-body bg-light">
                            <div class="row g-3">
                                <div class="col-lg-6">
                                    <div class="tarjeta-carga h-100">
                                        <div class="encabezado-carga">
                                            <span class="icono-carga"><i class="fas fa-clipboard-check"></i></span>
                                            <div class="flex-grow-1">
                                                <div class="titulo-carga">Validación <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis ms-1" id="estadoExpedienteEmision">Borrador</span></div>
                                                <div class="subtitulo-carga">Revisa la carga, los documentos y las variables</div>
                                            </div>
                                            <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="btnReabrirExpediente"><i class="fas fa-undo me-1"></i>Reabrir</button>
                                            <button type="button" class="btn btn-sofia btn-sm" id="btnValidarExpediente"><i class="fas fa-check-double me-1"></i>Validar</button>
                                        </div>
                                        <div class="cuerpo-carga">
                                            <div class="cfg-secundario" id="textoValidacionVacia">Pulse «Validar» para revisar el expediente antes de emitir.</div>
                                            <div class="d-none" id="resultadoValidacion">
                                                <div class="small mb-2" id="resumenValidacion"></div>
                                                <div class="alert alert-danger py-2 small d-none" id="bloqueantesValidacion"></div>
                                                <div class="alert alert-warning py-2 small d-none" id="avisosValidacion"></div>
                                                <div class="table-responsive d-none" id="contenedorFaltantesValidacion">
                                                    <table class="table table-sm align-middle cfg-tabla mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Contrato</th>
                                                                <th>Variables sin valor</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="cuerpoFaltantesValidacion"></tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="tarjeta-carga h-100">
                                        <div class="encabezado-carga">
                                            <span class="icono-carga"><i class="fas fa-file-signature"></i></span>
                                            <div class="flex-grow-1">
                                                <div class="titulo-carga">Emisión</div>
                                                <div class="subtitulo-carga" id="descripcionEmision">Aún no se han emitido documentos.</div>
                                            </div>
                                            <button type="button" class="btn btn-sofia btn-sm" id="btnEmitirExpediente" disabled><i class="fas fa-paper-plane me-1"></i>Emitir documentos</button>
                                            <button type="button" class="btn btn-outline-sofia btn-sm d-none" id="btnEnviarContratacion"><i class="fas fa-share-square me-1"></i>Enviar a Contratación</button>
                                        </div>
                                        <div class="cuerpo-carga">
                                            <div class="cfg-secundario" id="textoEmisionVacia">Se emite desde un expediente validado. Al emitir se guarda una copia fija de la configuración y se generan los documentos de cada contrato.</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 d-none" id="tarjetaGenerados">
                                    <div class="tarjeta-carga">
                                        <div class="encabezado-carga">
                                            <span class="icono-carga"><i class="fas fa-folder-open"></i></span>
                                            <div class="flex-grow-1">
                                                <div class="titulo-carga">Documentos generados <span class="badge rounded-pill bg-success-subtle text-success-emphasis ms-1" id="conteoGenerados">0</span></div>
                                                <div class="subtitulo-carga">Un juego de documentos por contrato</div>
                                            </div>
                                            <button type="button" class="btn btn-outline-sofia btn-sm" id="btnDescargarTodo"><i class="fas fa-file-archive me-1"></i>Descargar todo (.zip)</button>
                                        </div>
                                        <div class="cuerpo-carga">
                                            <div class="input-group input-group-sm mb-2" style="max-width: 340px;">
                                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                <input type="text" class="form-control" id="buscarGenerado" placeholder="Buscar por contrato, nombre o documento...">
                                            </div>
                                            <table id="tablaGenerados" class="table table-hover table-sm align-middle nowrap w-100 cfg-tabla">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center">N°</th>
                                                        <th>Contratista</th>
                                                        <th>N° de contrato</th>
                                                        <th class="text-center">Documentos</th>
                                                        <th class="text-center">Estado</th>
                                                        <th class="text-center">Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnAnularExpediente"><i class="fas fa-ban me-1"></i>Anular</button>
                <button type="submit" form="formExpediente" class="btn btn-sofia btn-sm" id="btnGuardarExpediente"><i class="fas fa-save me-1"></i>Guardar parámetros</button>
                <button type="button" class="btn btn-sofia btn-sm d-none" id="btnGuardarDocumentos"><i class="fas fa-save me-1"></i>Guardar documentos</button>
            </div>
        </div>
    </div>
</div>
HTML;
