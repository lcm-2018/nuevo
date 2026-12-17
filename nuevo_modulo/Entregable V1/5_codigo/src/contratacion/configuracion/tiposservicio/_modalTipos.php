<?php

$modalTipos = <<<HTML
<div class="modal fade cfg-modal" id="modalTiposServicio" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-cog me-2"></i>Tipos de servicio</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <p class="text-muted mb-0 small">Catálogo general de tipos de servicio que se asignan a los perfiles contractuales. Un tipo en uso no se elimina: se inactiva.</p>
                    <button type="button" class="btn btn-sofia btn-sm" id="btnNuevoTipoServicio"><i class="fas fa-plus-circle me-1"></i>Nuevo tipo</button>
                </div>

                <form id="formTipoServicio" class="card card-body bg-light mb-3 d-none" autocomplete="off" novalidate>
                    <input type="hidden" id="idTipoServicio" value="0">
                    <div class="row g-2">
                        <div class="col-12 col-md-4">
                            <label for="codigoTipoServicio" class="form-label">Código <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm text-uppercase font-monospace" id="codigoTipoServicio" maxlength="20" placeholder="Ej: PROFESIONAL">
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="nombreTipoServicio" class="form-label">Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="nombreTipoServicio" maxlength="100" placeholder="Ej: Servicios profesionales">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-light btn-sm" id="btnCancelarTipoServicio">Cancelar</button>
                        <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarTipoServicio"><i class="fas fa-save me-1"></i>Guardar</button>
                    </div>
                </form>

                <table class="table table-hover table-sm align-middle cfg-tabla mb-0">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th class="text-center">Perfiles</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpoTiposServicio"></tbody>
                </table>
                <div class="text-muted small text-center py-3 d-none" id="vacioTiposServicio">Aún no hay tipos de servicio registrados.</div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
HTML;
