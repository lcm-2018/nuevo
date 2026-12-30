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
    $where .= " AND (acf_hojavida.placa LIKE '%$search%' OR acf_hojavida.num_serial LIKE '%$search%' OR acf_hojavida.des_activo LIKE '%$search%' OR far_medicamentos.nom_medicamento LIKE '%$search%')";
}

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    //Consulta el total de registros de la tabla
    $sql = "SELECT COUNT(*) AS total FROM acf_hojavida_comp_acf WHERE id_activo_fijo=" . $_POST['id_hv'];
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecords = $total['total'] ?? 0;

    //Consulta el total de registros aplicando el filtro
    $sql = "SELECT COUNT(*) AS total 
            FROM acf_hojavida_comp_acf 
            INNER JOIN acf_hojavida ON (acf_hojavida.id_activo_fijo=acf_hojavida_comp_acf.id_actfij_comp)
            INNER JOIN far_medicamentos ON (far_medicamentos.id_med=acf_hojavida.id_articulo)
            WHERE acf_hojavida_comp_acf.id_activo_fijo =" . $_POST['id_hv'] . $where;
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecordsFilter = $total['total'] ?? 0;

    //Consulta los datos para listarlos en la tabla
    $sql = "SELECT acf_hojavida_comp_acf.id_componente,acf_hojavida_comp_acf.observaciones,
                far_medicamentos.nom_medicamento nom_articulo,
                acf_hojavida.placa,acf_hojavida.num_serial,acf_hojavida.modelo,
                acf_hojavida.des_activo,acf_marca.descripcion nom_marca                
            FROM acf_hojavida_comp_acf 
            INNER JOIN acf_hojavida ON (acf_hojavida.id_activo_fijo=acf_hojavida_comp_acf.id_actfij_comp)
            INNER JOIN far_medicamentos ON (far_medicamentos.id_med=acf_hojavida.id_articulo)
            INNER JOIN acf_marca ON (acf_marca.id = acf_hojavida.id_marca)
            WHERE acf_hojavida_comp_acf.id_activo_fijo =" . $_POST['id_hv'] . $where . " ORDER BY $col $dir $limit";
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
        $id = $obj['id_componente'];
        //Permite crear botones en la cuadricula si tiene permisos de 1-Consultar,2-Crear,3-Editar,4-Eliminar,5-Anular,6-Imprimir
        if ($permisos->PermisosUsuario($opciones, 5704, 3) || $id_rol == 1) {
            $editar = '<a value="' . $id . '" class="btn btn-outline-primary btn-xs rounded-circle me-1 shadow btn_editar" title="Editar"><span class="fas fa-pencil-alt "></span></a>';
        }
        if ($permisos->PermisosUsuario($opciones, 5704, 3) || $id_rol == 1) {
            $eliminar =  '<a value="' . $id . '" class="btn btn-outline-danger btn-xs rounded-circle me-1 shadow btn_eliminar" title="Eliminar"><span class="fas fa-trash-alt "></span></a>';
        }
        $data[] = [
            "id" => $id,
            "nom_articulo" => $obj['nom_articulo'],
            "des_activo" => $obj['des_activo'],
            "placa" => $obj['placa'],
            "num_serial" => $obj['num_serial'],
            "nom_marca" => $obj['nom_marca'],
            "modelo" => $obj['modelo'],            
            "observaciones" => $obj['observaciones'] ?? '',            
            "botones" => '<div class="text-center">' . $editar . $eliminar . '</div>',
        ];
    }
}
$datos = [
    "data" => $data,
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $totalRecordsFilter
];

echo json_encode($datos);
