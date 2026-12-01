<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../index.php");
    exit();
}

include_once '../../../../config/autoloader.php';

$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;
$val_busca = $_POST['search']['value'] ?? '';
$col = isset($_POST['order'][0]['column']) ? intval($_POST['order'][0]['column']) + 1 : 4;
$dir = $_POST['order'][0]['dir'] ?? 'desc';
$id_empleado = isset($_POST['id_empleado']) ? intval($_POST['id_empleado']) : 0;
$id_contrato = isset($_POST['id_contrato']) ? intval($_POST['id_contrato']) : 0;

$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

use Src\Common\Php\Clases\Permisos;
use Src\Nomina\Empleados\Php\Clases\ContratosCargos;

$sql = new ContratosCargos();
$permisos = new Permisos();

$opciones = $permisos->PermisoOpciones($id_user);
$obj = $sql->getRegistrosDT($start, $length, $val_busca, $col, $dir, $id_empleado, $id_contrato);
$totalRecordsFilter = $sql->getRegistrosFilter($val_busca, $id_empleado, $id_contrato);
$totalRecords = $sql->getRegistrosTotal($id_empleado, $id_contrato);

$datos = [];
if (!empty($obj)) {
    foreach ($obj as $o) {
        $id = (int) $o['id_cargo_ctt'];
        $actualizar = $eliminar = '';

        if ((int) $o['ctt_estado'] === 1) {
            if ($permisos->PermisosUsuario($opciones, 5101, 3) || $id_rol == 1) {
                $actualizar = '<button data-id="' . $id . '" class="btn btn-outline-primary btn-xs rounded-circle shadow me-1 actualizar" title="Actualizar Cargo"><span class="fas fa-pencil-alt fa-sm"></span></button>';
            }
            if ($permisos->PermisosUsuario($opciones, 5101, 4) || $id_rol == 1) {
                $eliminar = '<button data-id="' . $id . '" class="btn btn-outline-danger btn-xs rounded-circle shadow me-1 eliminar" title="Eliminar Cargo"><span class="fas fa-trash-alt fa-sm"></span></button>';
            }
        }

        $grado = !empty($o['grado']) ? $o['grado'] . ' - ' : '';
        $cargo = htmlspecialchars($grado . ($o['descripcion_carg'] ?? ''), ENT_QUOTES, 'UTF-8');
        $contratoTxt = '#' . $o['id_contrato'] . ' (' . $o['ctt_inicio'] . ')';
        $termina = !empty($o['fec_fin'])
            ? $o['fec_fin']
            : '<span class="badge bg-success-subtle text-success">Vigente</span>';

        if ((int) $o['estado'] === 1 && empty($o['fec_fin']) && (int) $o['ctt_estado'] === 1) {
            $estadoHtml = '<span class="badge bg-success">Actual</span>';
        } elseif ((int) $o['estado'] === 1) {
            $estadoHtml = '<span class="badge bg-secondary">Histórico</span>';
        } else {
            $estadoHtml = '<span class="badge bg-danger">Anulado</span>';
        }

        $datos[] = [
            'id' => $id,
            'contrato' => $contratoTxt,
            'cargo' => $cargo,
            'inicia' => $o['fec_inicio'],
            'termina' => $termina,
            'observacion' => htmlspecialchars((string) ($o['observacion'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'estado' => '<div class="text-center">' . $estadoHtml . '</div>',
            'acciones' => '<div class="text-center">' . $actualizar . $eliminar . '</div>',
        ];
    }
}

$data = [
    'data' => $datos,
    'recordsFiltered' => $totalRecordsFilter,
    'recordsTotal' => $totalRecords,
];
echo json_encode($data);
