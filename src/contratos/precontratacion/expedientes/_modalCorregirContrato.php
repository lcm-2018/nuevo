<?php

$modalCorregirContrato = <<<HTML
<div class="modal fade cfg-modal" id="modalCorregirContrato" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloCorregirContrato"><i class="fas fa-pencil-alt me-2"></i>Corregir contrato</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCorregirContrato" autocomplete="off" novalidate>
                <div class="modal-body bg-light">
                    <div class="alert alert-info py-2 small">
                        <i class="fas fa-info-circle me-1"></i>Al guardar se regeneran los documentos de este contrato; la versión anterior queda como historial. Los datos comunes a todos los contratos no se editan aquí.
                    </div>
                    <div class="row g-3" id="camposCorreccion"></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sofia btn-sm" id="btnGuardarCorreccion"><i class="fas fa-save me-1"></i>Guardar y regenerar</button>
                </div>
            </form>
        </div>
    </div>
</div>
HTML;
