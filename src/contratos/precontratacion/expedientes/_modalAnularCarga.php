<?php

$modalAnularCarga = <<<HTML
<div class="modal fade cfg-modal" id="modalAnularCarga" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-ban me-2"></i>Anular carga</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAnularCarga" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="small text-muted mb-2" id="textoAnularCarga"></div>
                    <label for="motivoAnularCarga" class="form-label">Motivo de la anulación <span class="text-danger">*</span></label>
                    <textarea class="form-control form-control-sm" id="motivoAnularCarga" rows="3" maxlength="300"></textarea>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm" id="btnConfirmarAnularCarga"><i class="fas fa-ban me-1"></i>Anular</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;
