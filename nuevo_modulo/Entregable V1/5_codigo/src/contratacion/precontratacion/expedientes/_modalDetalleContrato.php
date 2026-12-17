<?php

$modalDetalleContrato = <<<HTML
<div class="modal fade cfg-modal" id="modalDetalleContrato" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" id="tituloDetalleContrato"><i class="fas fa-file-signature me-2"></i>Detalle del contrato</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="small text-muted mb-3" id="subtituloDetalleContrato"></div>
                <div class="fw-semibold mb-1">Datos del contrato</div>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle cfg-tabla bg-white">
                        <thead>
                            <tr>
                                <th>Variable</th>
                                <th>Descripción</th>
                                <th>Valor</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoDetalleContrato"></tbody>
                    </table>
                </div>
                <div class="fw-semibold mb-1">Datos comunes</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle cfg-tabla bg-white">
                        <thead>
                            <tr>
                                <th>Variable</th>
                                <th>Descripción</th>
                                <th>Valor</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoDetalleComunes"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
HTML;
