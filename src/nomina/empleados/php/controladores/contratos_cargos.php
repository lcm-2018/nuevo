<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../../index.php");
    exit();
}

$action = isset($_POST['action']) ? $_POST['action'] : exit('Acción no definida.');
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

include_once '../../../../../config/autoloader.php';

use Src\Nomina\Configuracion\Php\Clases\Cargos;
use Src\Nomina\Empleados\Php\Clases\ContratosCargos;

$ContratosCargos = new ContratosCargos();
$res = ['status' => 'error', 'msg' => 'Acción no válida.'];

switch ($action) {
    case 'form':
        $id_empleado = isset($_POST['id_empleado']) ? intval($_POST['id_empleado']) : 0;
        $id_contrato = isset($_POST['id_contrato']) ? intval($_POST['id_contrato']) : 0;
        $res['status'] = 'ok';
        $res['msg'] = $ContratosCargos->getFormulario($id, $id_empleado, $id_contrato);
        break;
    case 'add':
        $data = $ContratosCargos->addRegistro($_POST);
        if ($data === 'si') {
            $res['status'] = 'ok';
            $res['cargo'] = (new Cargos())->getCargoEmpleado(intval($_POST['id_empleado'] ?? 0));
        } else {
            $res['msg'] = $data;
        }
        break;
    case 'edit':
        $data = $ContratosCargos->editRegistro($_POST);
        if ($data === 'si') {
            $res['status'] = 'ok';
            $res['cargo'] = (new Cargos())->getCargoEmpleado(intval($_POST['id_empleado'] ?? 0));
        } else {
            $res['msg'] = $data;
        }
        break;
    case 'del':
        $id_empleado = isset($_POST['id_empleado']) ? intval($_POST['id_empleado']) : 0;
        $data = $ContratosCargos->delRegistro($id);
        if ($data === 'si') {
            $res['status'] = 'ok';
            $res['cargo'] = $id_empleado > 0 ? (new Cargos())->getCargoEmpleado($id_empleado) : '';
        } else {
            $res['msg'] = $data;
        }
        break;
    default:
        break;
}

echo json_encode($res);
