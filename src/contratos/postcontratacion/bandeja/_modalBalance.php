<?php

$seccionBalance = <<<HTML
<div class="card shadow-sm cfg-tarjeta mb-3 d-none" id="seccionBalance">
    <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold">Balance contractual para la liquidación</span>
        <span class="badge rounded-pill d-none" id="estadoBalance"></span>
    </div>
    <div class="card-body p-3">
        <div class="row g-2">
            <div class="col-6 col-md-4 col-xl-2"><div class="balance-celda"><div class="cfg-secundario">Valor inicial</div><div class="fw-semibold" id="balanceInicial">—</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="balance-celda"><div class="cfg-secundario">Adiciones aprobadas</div><div class="fw-semibold" id="balanceAdiciones">—</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="balance-celda"><div class="cfg-secundario">Valor total</div><div class="fw-semibold" id="balanceTotal">—</div></div></div>
            <div class="col-6 col-md-4 col-xl-2"><div class="balance-celda balance-pagado"><div class="cfg-secundario">Pagado</div><div class="fw-semibold" id="balancePagado">—</div><div class="cfg-secundario" id="balanceCuotas">—</div></div></div>
            <div class="col-12 col-md-8 col-xl-4"><div class="balance-celda balance-saldo"><div class="cfg-secundario">Saldo por pagar</div><div class="fw-semibold" id="balanceSaldo">—</div></div></div>
        </div>
        <div class="progress mt-3" style="height: 8px;">
            <div class="progress-bar bg-success" id="barraBalance" role="progressbar" style="width: 0%;"></div>
        </div>
        <div class="d-flex justify-content-between small text-muted mt-1">
            <span>Pagado frente al valor total</span>
            <span id="textoBalance">0 %</span>
        </div>
    </div>
</div>
HTML;
