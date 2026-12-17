<?php

$modalAnular = <<<HTML
<div class="modal fade cfg-modal" id="modalAnularExpediente" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-ban me-2"></i>Anular expediente</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAnularExpediente" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="small text-muted mb-2" id="textoAnularExpediente"></div>
                    <label for="motivoAnularExpediente" class="form-label">Motivo de la anulación <span class="text-danger">*</span></label>
                    <textarea class="form-control form-control-sm" id="motivoAnularExpediente" rows="3" maxlength="500"></textarea>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm" id="btnConfirmarAnulacion"><i class="fas fa-ban me-1"></i>Anular</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;
