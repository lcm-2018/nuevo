<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../index.php");
    exit();
}

include_once '../../../../config/autoloader.php';

$vigencia = $_SESSION['vigencia'];
$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;
$col = $_POST['order'][0]['column'] + 1;
$dir = $_POST['order'][0]['dir'];

$filtros = [];

foreach ($_POST as $clave => $valor) {
    if (strpos($clave, 'filter_') === 0) {
        $filtros[$clave] = $valor;
    }
}

$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];


use Config\Clases\Conexion;
use Src\Common\Php\Clases\NominaFlujo;
use Src\Nomina\Liquidado\Php\Clases\Liquidado;
use Src\Common\Php\Clases\Permisos;

$ptoActivo = isset($_SESSION['pto']) && $_SESSION['pto'] == 1;
$cnxFlujo = Conexion::getConexion();


$sql = new Liquidado();
$permisos = new Permisos();

$opciones = $permisos->PermisoOpciones($id_user);
$obj = $sql->getRegistrosDT($start, $length, $filtros, $col, $dir);
$totalRecordsFilter = $sql->getRegistrosFilter($filtros);
$totalRecords = $sql->getRegistrosTotal($filtros);

$datos = [];
if (!empty($obj)) {
    foreach ($obj as $o) {
        $id = $o['id_nomina'];
        $detalles = $dropdown_acciones = $imprimir1 = $imprimir2 = $imprimir3 = $estado = $reportes = $editar = '';
        if ($o['estado'] >= 2) {
            $estado = '<span class="badge bg-success">DEFINITIVA</span>';
        } elseif ($o['estado'] == 1) {
            $estado = '<span class="badge bg-warning text-dark">PENDIENTE</span>';
        } else if ($o['estado'] == 0) {
            $estado = '<span class="badge bg-secondary text-dark">ANULADO</span>';
        }
        if ($permisos->PermisosUsuario($opciones, 5101, 1) || $id_rol == 1) {
            $detalles = '<button data-id="' . $id . '" class="btn btn-outline-warning btn-xs rounded-circle shadow me-1 detalles" title="Ver detalles"><span class="fas fa-eye fa-sm"></span></button>';
        }
        if (($permisos->PermisosUsuario($opciones, 5101, 3) || $id_rol == 1) && $o['estado'] == 1) {
            $editar = '<button data-id="' . $id . '" class="btn btn-outline-primary btn-xs rounded-circle shadow me-1 editar" title="Editar Registro"><span class="fas fa-pencil-alt fa-sm"></span></button>';
        }
        $opciones_dropdown = '';

        if (($permisos->PermisosUsuario($opciones, 5101, 3) || $id_rol == 1) && $o['estado'] == 1) {
            $opciones_dropdown .= '<li><a data-id="' . $id . '" class="dropdown-item cargar_planilla sombra" href="javascript:void(0);"><span class="fas fa-file-upload fa-sm text-primary"></span> Cargar Planilla</a></li>';
        }
        if (($permisos->PermisosUsuario($opciones, 5101, 5) || $id_rol == 1) && $o['estado'] == 1) {
            $opciones_dropdown .= '<li><a data-id="' . $id . '" class="dropdown-item anular sombra" href="javascript:void(0);"><span class="fas fa-ban fa-sm text-secondary"></span> Anular Registro</a></li>';
        }
        if (($permisos->PermisosUsuario($opciones, 5101, 4) || $id_rol == 1) && $o['estado'] == 1) {
            $opciones_dropdown .= '<li><a data-id="' . $id . '" class="dropdown-item borrar sombra" href="javascript:void(0);"><span class="fas fa-trash-alt fa-sm text-danger"></span> Borrar Registro</a></li>';
        }
        $planillaEstado = intval($o['planilla'] ?? $o['estado']);
        $estadoNum = intval($o['estado']);
        $esAdmin = intval($id_rol) === 1;
        $candidataReabrir = $esAdmin
            ? ($estadoNum > 1 || ($estadoNum > 0 && $planillaEstado > 1))
            : (($ptoActivo && $estadoNum === 2 && $planillaEstado === 2) || (!$ptoActivo && $estadoNum === 3 && $planillaEstado === 3));
        if ($candidataReabrir && ($permisos->PermisosUsuario($opciones, 5101, 5) || $permisos->PermisosUsuario($opciones, 5101, 3) || $esAdmin)) {
            $puedeReabrir = $esAdmin ? true : NominaFlujo::puedeReabrirNomina($cnxFlujo, intval($id), $ptoActivo)['ok'];
            if ($puedeReabrir) {
                $opciones_dropdown .= '<li><a data-id="' . $id . '" class="dropdown-item abrir_nomina sombra" href="javascript:void(0);"><span class="fas fa-unlock fa-sm text-warning"></span> Abrir Nómina</a></li>';
            }
        }

        if ($opciones_dropdown != '') {
            $dropdown_acciones = '
            <div class="dropdown d-inline-block">
                <button class="btn btn-outline-secondary btn-xs rounded-circle shadow me-1" type="button" data-bs-toggle="dropdown" data-bs-boundary="window" data-bs-popper-config=\'{"strategy":"fixed"}\' aria-expanded="false" title="Más opciones">
                    <span class="fas fa-ellipsis-v fa-sm"></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    ' . $opciones_dropdown . '
                </ul>
            </div>';
        }
        if (($permisos->PermisosUsuario($opciones, 5101, 6) || $id_rol == 1) && $o['estado'] >= 2) {
            $imprimir1 = '<button data-id="' . $id . '" text="M" class="btn btn-outline-success btn-xs rounded-circle shadow me-1 imprimir" title="Solicitud de CDP"><span class="fas fa-print fa-sm"></span></button>';
            $imprimir2 = '<button data-id="' . $id . '" text="P" class="btn btn-outline-info btn-xs rounded-circle shadow me-1 imprimir" title="Solicitud de CDP Patronal"><span class="fas fa-print fa-sm"></span></button>';
            //$pdfPatronal = '<button data-id="' . $id . '" text="P" class="btn btn-outline-dark btn-xs rounded-circle shadow me-1 descargar-pdf" title="Descargar PDF CDP Patronal"><span class="fas fa-download fa-sm"></span></button>';
        }

        if (($permisos->PermisosUsuario($opciones, 5101, 6) || $id_rol == 1)) {
            $imprimir3 = '<button data-id="' . $id . '" text="N" class="btn btn-outline-primary btn-xs rounded-circle shadow me-1 imprimir" title="Imprimir Nómina"><span class="fas fa-print fa-sm"></span></button>';
        }

        if (($permisos->PermisosUsuario($opciones, 5105, 1) || $id_rol == 1)) {
            $reportes = '<button data-id="' . $id . '" class="btn btn-outline-dark btn-xs rounded-circle shadow me-1 reportes" title="Reportes"><span class="fas fa-chart-bar fa-sm"></span></button>';
        }

        $datos[] = [
            'id' => $id,
            'descripcion' => mb_strtoupper($o['descripcion']),
            'mes' => mb_strtoupper($o['nom_mes']),
            'tipo' => mb_strtoupper($o['tipo']),
            'fecha' => '<div class="text-center">' . ($o['fecha'] ?? '') . '</div>',
            'estado' => '<div class="text-center">' . $estado . '</div>',
            'accion' => '<div class="text-center">' . $editar . $detalles . $imprimir1 . $imprimir2 . $imprimir3 . $dropdown_acciones . $reportes . '</div>',
        ];
    }
}
$data = [
    'data' => $datos,
    'recordsFiltered' => $totalRecordsFilter,
    'recordsTotal' => $totalRecords,
];
echo json_encode($data);
