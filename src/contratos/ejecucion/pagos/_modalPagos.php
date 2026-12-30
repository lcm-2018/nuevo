<?php

$seccionPagos = <<<HTML
<div class="card shadow-sm cfg-tarjeta mt-3 d-none seccion-colapsable" id="seccionPagos" data-abierta="0">
    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <button type="button" class="btn-seccion" data-bs-toggle="collapse" data-bs-target="#cuerpoPagos" aria-expanded="false" aria-controls="cuerpoPagos"><span class="fw-bold">Control de pagos</span><span class="badge rounded-pill bg-info-subtle text-info-emphasis" id="conteoPagos">0 cuotas</span><span class="small text-muted fw-normal" id="resumenPagosCabecera"></span><i class="fas fa-chevron-down icono-colapso"></i></button>
        <span id="envolturaCalendario" class="d-inline-block"><button type="button" class="btn btn-sofia btn-sm d-none" id="btnGenerarCalendario"><i class="fas fa-calendar-alt me-1"></i>Generar calendario</button></span>
    </div>
    <div class="collapse" id="cuerpoPagos">
    <div class="card-body p-2">
        <div class="d-none" id="resumenPagos">
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="chip-resumen"><b id="pagosPagadas">0</b> de <b id="pagosTotal">0</b> cuotas pagadas</span>
                <span class="chip-resumen">Pagado <b id="pagosValorPagado">—</b></span>
                <span class="chip-resumen">Saldo <b id="pagosSaldo">—</b> de <b id="pagosValorTotal">—</b></span>
            </div>
        </div>
        <div class="table-responsive tabla-limitada">
            <table id="tablaPagos" class="table table-hover table-sm align-middle w-100 cfg-tabla">
                <thead>
                    <tr>
                        <th class="text-center">Cuota</th>
                        <th class="text-end">Valor</th>
                        <th>Fecha prevista</th>
                        <th class="text-center">Estado</th>
                        <th>Informe que la certifica</th>
                        <th>Pago</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="cfg-secundario p-2" id="vacioPagos"></div>
    </div>
    </div>
</div>
HTML;

$modalCuotaPago = <<<HTML
<div class="modal fade cfg-modal" id="modalCuotaPago" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-pencil-alt me-2"></i>Editar cuota <span id="numeroCuotaEditar"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCuotaPago" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="valorCuotaPago" class="form-label">Valor de la cuota (COP) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="valorCuotaPago" inputmode="numeric" maxlength="18">
                    </div>
                    <div class="mb-2">
                        <label for="fechaCuotaPago" class="form-label">Fecha prevista <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="fechaCuotaPago">
                    </div>
                    <div class="small text-muted"><i class="fas fa-info-circle me-1"></i>La suma de las cuotas no puede superar el valor del contrato.</div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarCuotaPago"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$modalCertificarPago = <<<HTML
<div class="modal fade cfg-modal" id="modalCertificarPago" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-stamp me-2"></i>Certificar cuota <span id="numeroCuotaCertificar"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCertificarPago" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="informePago" class="form-label">Informe de supervisión aprobado <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm js-select2" id="informePago" data-placeholder="Seleccione el informe"></select>
                    </div>
                    <div class="mb-2">
                        <label for="observacionCertificar" class="form-label">Observación <span class="text-muted fw-normal">(opcional)</span></label>
                        <textarea class="form-control form-control-sm" id="observacionCertificar" rows="3" maxlength="500"></textarea>
                    </div>
                    <div class="small text-muted"><i class="fas fa-info-circle me-1"></i>Solo aparecen los informes aprobados que aún no certifican otra cuota.</div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarCertificar"><i class="fas fa-check me-1"></i>Certificar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$modalRegistroPago = <<<HTML
<div class="modal fade cfg-modal" id="modalRegistroPago" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-money-bill-wave me-2"></i>Registrar pago de la cuota <span id="numeroCuotaPago"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formRegistroPago" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="fechaPagoRegistro" class="form-label">Fecha del pago <span class="text-danger">*</span></label>
                        <input type="date" class="form-control form-control-sm" id="fechaPagoRegistro">
                    </div>
                    <div class="mb-3">
                        <label for="valorPagoRegistro" class="form-label">Valor pagado (COP) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="valorPagoRegistro" inputmode="numeric" maxlength="18">
                    </div>
                    <div class="mb-2">
                        <label for="referenciaPagoRegistro" class="form-label">Referencia del pago <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="referenciaPagoRegistro" maxlength="60" placeholder="Número de comprobante o transferencia">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarRegistroPago"><i class="fas fa-save me-1"></i>Registrar pago</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;

$modalDescertificarPago = <<<HTML
<div class="modal fade cfg-modal" id="modalDescertificarPago" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-undo me-2"></i>Quitar la certificación de la cuota <span id="numeroCuotaDescertificar"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formDescertificarPago" autocomplete="off" novalidate>
                <div class="modal-body">
                    <label for="motivoDescertificar" class="form-label">Motivo <span class="text-danger">*</span></label>
                    <textarea class="form-control form-control-sm" id="motivoDescertificar" rows="3" maxlength="500" placeholder="Mínimo 10 caracteres"></textarea>
                    <div class="small text-muted mt-2"><i class="fas fa-info-circle me-1"></i>El informe queda libre para certificar otra cuota.</div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarDescertificar"><i class="fas fa-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;
