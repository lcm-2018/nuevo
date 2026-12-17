<?php

$modalEliminarContrato = <<<HTML
<div class="modal fade cfg-modal" id="modalEliminarContrato" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-trash-alt me-2"></i>Quitar contrato de la carga</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEliminarContrato" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="small text-muted mb-2" id="textoEliminarContrato"></div>
                    <label for="motivoEliminarContrato" class="form-label">Motivo <span class="text-danger">*</span></label>
                    <textarea class="form-control form-control-sm" id="motivoEliminarContrato" rows="3" maxlength="300" placeholder="Ej: el tercero no existe en la base de terceros (mínimo 10 caracteres)"></textarea>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm" id="btnConfirmarEliminarContrato"><i class="fas fa-trash-alt me-1"></i>Quitar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;
