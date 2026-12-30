<?php
session_start();
if (!isset($_SESSION['user'])) {
    echo '<script>window.location.replace("../../../index.php");</script>';
    exit();
}
include '../../../../config/autoloader.php';


use Src\Common\Php\Clases\Permisos;

$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);
include '../common/funciones_generales.php';

$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;
$limit = "";
if ($length != -1) {
    $limit = "LIMIT $start, $length";
}
$col = $_POST['order'][0]['column'] + 1;
$dir = $_POST['order'][0]['dir'];

$where = "";
if (isset($_POST['search']['value']) && $_POST['search']['value']) {
    $search = $_POST['search']['value'];
    $where .= " AND (FM.nom_medicamento LIKE '%$search%' OR HV.placa LIKE '$search%')";
}

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    //Consulta el total de registros de la tabla
    $sql = "SELECT COUNT(*) AS total FROM acf_traslado_detalle WHERE id_traslado=" . $_POST['id_traslado'];
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecords = $total['total'] ?? 0;

    //Consulta el total de registros aplicando el filtro
    $sql = "SELECT COUNT(*) AS total 
            FROM acf_traslado_detalle AS TD
            INNER JOIN acf_hojavida AS HV ON (HV.id_activo_fijo = TD.id_activo_fijo)
            INNER JOIN far_medicamentos AS FM ON (FM.id_med = HV.id_articulo)
            WHERE TD.id_traslado=" . $_POST['id_traslado'] . $where;
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecordsFilter = $total['total'] ?? 0;

    //Consulta los datos para listarlos en la tabla
    $sql = "SELECT TD.id_traslado_detalle,TD.id_detalle_pri,HV.id_activo_fijo,
                IF(TD.id_detalle_pri IS NULL,CONCAT('P-',TD.id_traslado_detalle),CONCAT('c-',TD.id_detalle_pri)) AS equipo,
                HV.placa,FM.nom_medicamento AS nom_articulo,
                HV.des_activo,TD.observacion,
                CASE TD.estado_general WHEN 1 THEN 'BUENO' WHEN 2 THEN 'REGULAR' WHEN 3 THEN 'MALO' WHEN 4 THEN 'SIN SERVICIO' END AS estado_general
            FROM acf_traslado_detalle AS TD
            INNER JOIN acf_hojavida AS HV ON (HV.id_activo_fijo = TD.id_activo_fijo)
            INNER JOIN far_medicamentos AS FM ON (FM.id_med = HV.id_articulo)
            WHERE TD.id_traslado=" . $_POST['id_traslado'] . $where . " ORDER BY $col $dir $limit";
    $rs = $cmd->query($sql);
    $objs = $rs ? $rs->fetchAll() : [];
    $rs->closeCursor();
    unset($rs);
    $cmd = null;
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage();
}

$data = [];
if (!empty($objs)) {
    foreach ($objs as $obj) {
        $editar = NULL;
        $eliminar = NULL;
        $imprimir = NULL;
        $id = $obj['id_traslado_detalle'];
        $id_detalle_pri = $obj['id_detalle_pri'];
        $id_activo_fijo = $obj['id_activo_fijo'];
        //Permite crear botones en la cuadricula si tiene permisos de 1-Consultar,2-Crear,3-Editar,4-Eliminar,5-Anular,6-Imprimir
        if (($permisos->PermisosUsuario($opciones, 5708, 3) || $id_rol == 1) && $id_detalle_pri === null) {
            $editar = '<a value="' . $id . '" class="btn btn-outline-primary btn-xs rounded-circle me-1 shadow btn_editar" title="Editar"><span class="fas fa-pencil-alt "></span></a>';
        }
        if (($permisos->PermisosUsuario($opciones, 5708, 4) || $id_rol == 1) && $id_detalle_pri === null) {
            $eliminar =  '<a value="' . $id . '" class="btn btn-outline-danger btn-xs rounded-circle me-1 shadow btn_eliminar" title="Eliminar"><span class="fas fa-trash-alt "></span></a>';
        }
        if ($permisos->PermisosUsuario($opciones, 5708, 1) || $id_rol == 1) {
            $imprimir =  '<a value="' . $id_activo_fijo . '" class="btn btn-outline-success btn-xs rounded-circle me-1 shadow btn_imprimir" title="Imprimir"><span class="fas fa-print "></span></a>';
        }
        $data[] = [
            "id_traslado_detalle" => $id,
            "equipo" => $obj['equipo'],
            "placa" => $obj['placa'],
            "nom_articulo" => $obj['nom_articulo'],
            "des_activo" => $obj['des_activo'],
            "estado_general" => $obj['estado_general'],
            "observacion" => $obj['observacion'],
            "botones" => '<div class="text-center">' . $editar . $eliminar . $imprimir . '</div>',
        ];
    }
}
$datos = [
    "data" => $data,
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $totalRecordsFilter
];

echo json_encode($datos);
