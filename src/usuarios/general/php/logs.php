<?php
session_start();

include_once '../../../../config/autoloader.php';

use Config\Clases\Sesion;
use Config\Clases\Plantilla;
use Src\Usuarios\General\Php\Clases\LogsAdmin;

if (!isset($_SESSION['user']) || Sesion::Rol() != 1) {
    header("Location: ../../../../index.php");
    exit();
}

$host = Plantilla::getHost();
$logsAdmin = new LogsAdmin();
$anios = $logsAdmin->obtenerAniosDisponibles();

$optionsAnios = '<option value="">Todos los años</option>';
foreach ($anios as $anio) {
    $anioEsc = htmlspecialchars($anio, ENT_QUOTES, 'UTF-8');
    $optionsAnios .= "<option value=\"{$anioEsc}\">{$anioEsc}</option>";
}

$content = <<<HTML
    <div class="card w-100">
        <div class="card-header bg-sofia text-white d-flex justify-content-between align-items-center">
            <div>
                <a class="btn btn-xs me-1 p-0" title="Regresar" href="{$host}/src/inicio.php"><i class="fas fa-arrow-left fa-lg"></i></a>
                <b>LOGS DEL SISTEMA</b>
            </div>
        </div>
        <div class="card-body p-2 bg-wiev">
            <div class="row g-2 align-items-center mb-2">
                <div class="col-auto">
                    <label for="filtroAnioLog" class="col-form-label col-form-label-sm fw-bold">Año:</label>
                </div>
                <div class="col-auto">
                    <select id="filtroAnioLog" class="form-select form-select-sm bg-input">
                        {$optionsAnios}
                    </select>
                </div>
                <div class="col-auto ms-auto d-flex gap-2">
                    <button type="button" id="btnDescargarSeleccionados" class="btn btn-primary btn-sm shadow" disabled>
                        <i class="fas fa-file-archive me-1"></i> Descargar seleccionados (.zip) <span id="badgeSeleccionLogs" class="badge bg-light text-primary ms-1">0</span>
                    </button>
                    <button type="button" id="btnDescargarTodo" class="btn btn-success btn-sm shadow">
                        <i class="fas fa-download me-1"></i> Descargar todo (.zip)
                    </button>
                </div>
            </div>
            <table id="tableLogs" class="table table-striped table-bordered table-sm nowrap table-hover shadow w-100">
                <thead>
                    <tr class="text-center">
                        <th class="bg-sofia" style="width: 36px;">
                            <input type="checkbox" class="form-check-input" id="chkTodosLogs" title="Seleccionar todos">
                        </th>
                        <th class="bg-sofia">PERÍODO</th>
                        <th class="bg-sofia">ARCHIVO</th>
                        <th class="bg-sofia">TAMAÑO</th>
                        <th class="bg-sofia">ÚLTIMA MODIFICACIÓN</th>
                        <th class="bg-sofia">ACCIONES</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
HTML;

$plantilla = new Plantilla($content, 2);
$plantilla->addScriptFile("{$host}/src/usuarios/general/js/logs.js?v=" . date("YmdHis"));
echo $plantilla->render();
