<?php

$modalDocumentosContrato = <<<HTML
<div class="modal fade cfg-modal" id="modalDocumentosContrato" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloDocumentosContrato"><i class="fas fa-folder-open me-2"></i>Documentos del contrato</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="table-responsive">
                    <table class="table table-sm align-middle cfg-tabla bg-white mb-0">
                        <thead>
                            <tr>
                                <th>Documento</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoDocumentosContrato"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-sofia btn-sm" id="btnZipContrato"><i class="fas fa-file-archive me-1"></i>Descargar todo el contrato (.zip)</button>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
HTML;
