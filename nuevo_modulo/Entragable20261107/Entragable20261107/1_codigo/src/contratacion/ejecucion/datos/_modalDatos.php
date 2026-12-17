<?php

$seccionDatosEjecucion = <<<HTML
<div class="card shadow-sm cfg-tarjeta mt-3 d-none seccion-colapsable" id="seccionDatosEjecucion" data-abierta="1">
    <div class="card-header py-2">
        <button type="button" class="btn-seccion" data-bs-toggle="collapse" data-bs-target="#cuerpoDatosEjecucion" aria-expanded="true" aria-controls="cuerpoDatosEjecucion"><span class="fw-bold">Datos de ejecución del contrato</span><i class="fas fa-chevron-down icono-colapso"></i></button>
    </div>
    <div class="collapse show" id="cuerpoDatosEjecucion">
    <div class="card-body p-3">
        <div class="cfg-secundario" id="vacioDatosEjecucion"><i class="fas fa-info-circle me-1"></i>Se toman del formulario del Acta de Inicio. Diligencie la fecha de inicio, el plazo, el valor y el número de cuotas con el botón de formulario de ese documento.</div>
        <div class="row g-3 d-none" id="resumenDatosEjecucion">
            <div class="col-6 col-lg-3"><div class="cfg-secundario">Fecha de inicio</div><div class="fw-semibold" id="datoFechaInicio"></div></div>
            <div class="col-6 col-lg-3"><div class="cfg-secundario">Plazo</div><div class="fw-semibold" id="datoPlazo"></div></div>
            <div class="col-6 col-lg-3"><div class="cfg-secundario">Fecha de terminación</div><div class="fw-semibold" id="datoFechaTerminacion"></div></div>
            <div class="col-6 col-lg-3"><div class="cfg-secundario">Cuotas</div><div class="fw-semibold" id="datoCuotas"></div></div>
            <div class="col-6 col-lg-3"><div class="cfg-secundario">Valor del contrato</div><div class="fw-semibold" id="datoValor"></div></div>
            <div class="col-12 col-lg-9"><div class="cfg-secundario" id="datoActualizado"></div></div>
        </div>
    </div>
    </div>
</div>
HTML;

$modalDatosEjecucion = '';
