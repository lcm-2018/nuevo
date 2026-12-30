<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';
$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

use Src\Common\Php\Clases\Permisos;

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);

$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;
$limit = "";
if ($length != -1) {
    $limit = "LIMIT $start, $length";
}
$col = $_POST['order'][0]['column'] + 1;
$dir = $_POST['order'][0]['dir'];

$where = "WHERE tb_homologacion_pre.id_homo<>0";
if (isset($_POST['nombre']) && $_POST['nombre']) {
    $where .= " AND CONCAT(tb_regimenes.descripcion_reg,tb_cobertura.nom_cobertura,tb_modalidad.nom_modalidad) LIKE '%" . $_POST['nombre'] . "%'";
}

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    //Consulta el total de registros de la tabla
    $sql = "SELECT COUNT(*) AS total FROM tb_homologacion_pre WHERE id_homo<>0";
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecords = $total['total'] ?? 0;

    //Consulta el total de registros aplicando el filtro
    $sql = "SELECT COUNT(*) AS total FROM tb_homologacion_pre
            INNER JOIN tb_regimenes ON (tb_regimenes.id_regimen=tb_homologacion_pre.id_regimen)
            INNER JOIN tb_cobertura ON (tb_cobertura.id_cobertura=tb_homologacion_pre.id_cobertura)
            INNER JOIN tb_modalidad ON (tb_modalidad.id_modalidad=tb_homologacion_pre.id_modalidad) $where";
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecordsFilter = $total['total'] ?? 0;

    //Consulta los datos para listarlos en la tabla
    $sql = "SELECT tb_homologacion_pre.id_homo,tb_regimenes.descripcion_reg AS nom_regimen,
	            tb_cobertura.nom_cobertura,tb_modalidad.nom_modalidad,tb_homologacion_pre.fecha_vigencia,
                c_presto.cod_pptal AS cta_presupuesto,
                c_presto_ant.cod_pptal AS cta_presupuesto_ant,
                IF(c.id IS NULL,'','X') AS vigente,
	            IF(tb_homologacion_pre.estado=1,'ACTIVO','INACTIVO') AS estado
            FROM tb_homologacion_pre
            INNER JOIN tb_regimenes ON (tb_regimenes.id_regimen=tb_homologacion_pre.id_regimen)
            INNER JOIN tb_cobertura ON (tb_cobertura.id_cobertura=tb_homologacion_pre.id_cobertura)
            INNER JOIN tb_modalidad ON (tb_modalidad.id_modalidad=tb_homologacion_pre.id_modalidad)
            LEFT JOIN pto_cargue  AS c_presto ON (c_presto.id_cargue=tb_homologacion_pre.id_cta_presupuesto)
            LEFT JOIN pto_cargue  AS c_presto_ant ON (c_presto_ant.id_cargue=tb_homologacion_pre.id_cta_presupuesto_ant)
            LEFT JOIN (SELECT MAX(id_homo) AS id FROM tb_homologacion_pre
                        WHERE estado=1 AND fecha_vigencia<=DATE_FORMAT(NOW(), '%Y-%m-%d')
                        GROUP BY id_regimen,id_cobertura,id_modalidad) AS c ON (c.id=tb_homologacion_pre.id_homo)
            $where ORDER BY $col $dir $limit";

    $rs = $cmd->query($sql);
    $objs = $rs ? $rs->fetchAll() : [];
    $rs->closeCursor();
    unset($rs);
    $cmd = null;
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage();
}

$editar = NULL;
$eliminar = NULL;
$data = [];
if (!empty($objs)) {
    foreach ($objs as $obj) {
        $id = $obj['id_homo'];
        /*Permisos del usuario
            5507-Opcion [Otros][Cuentas Facturación]
            1-Consultar, 2-Adicionar, 3-Modificar, 4-Eliminar, 5-Anular, 6-Imprimir
        */
        if ($permisos->PermisosUsuario($opciones, 5507, 3) || $id_rol == 1) {
            $editar = '<a value="' . $id . '" class="btn btn-outline-primary btn-xs rounded-circle me-1 shadow btn_editar" title="Editar"><span class="fas fa-pencil-alt "></span></a>';
        }
        if ($permisos->PermisosUsuario($opciones, 5507, 4) || $id_rol == 1) {
            $eliminar =  '<a value="' . $id . '" class="btn btn-outline-danger btn-xs rounded-circle me-1 shadow btn_eliminar" title="Eliminar"><span class="fas fa-trash-alt "></span></a>';
        }
        $data[] = [
            "id_homo" => $id,
            "nom_regimen" => mb_strtoupper($obj['nom_regimen']),
            "nom_cobertura" => mb_strtoupper($obj['nom_cobertura']),
            "nom_modalidad" => mb_strtoupper($obj['nom_modalidad']),
            "fecha_vigencia" => $obj['fecha_vigencia'],
            "cta_presupuesto" => $obj['cta_presupuesto'],
            "cta_presupuesto_ant" => $obj['cta_presupuesto_ant'],
            "vigente" => $obj['vigente'],
            "estado" => $obj['estado'],
            "botones" => '<div class="text-center centro-vertical">' . $editar . $eliminar . '</div>',
        ];
    }
}
$datos = [
    "data" => $data,
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $totalRecordsFilter
];

echo json_encode($datos);
