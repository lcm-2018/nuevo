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

$where = "WHERE far_subgrupos.id_subgrupo<>0";
if (isset($_POST['nombre']) && $_POST['nombre']) {
    $where .= " AND far_subgrupos.nom_subgrupo LIKE '" . $_POST['nombre'] . "%'";
}

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    //Consulta el total de registros de la tabla
    $sql = "SELECT COUNT(*) AS total FROM far_subgrupos WHERE id_subgrupo<>0";
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecords = $total['total'] ?? 0;

    //Consulta el total de registros aplicando el filtro
    $sql = "SELECT COUNT(*) AS total FROM far_subgrupos $where";
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecordsFilter = $total['total'] ?? 0;

    //Consulta los datos para listarlos en la tabla
    $sql = "SELECT far_subgrupos.id_subgrupo,far_subgrupos.cod_subgrupo,far_subgrupos.nom_subgrupo,
                far_subgrupos.vida_util,far_grupos.nom_grupo,
                IF(far_subgrupos.id_grupo IN (1,2),IF(far_subgrupos.consumo_controlado=1,'SI','NO'),'') AS consumo_controlado,
                IF(far_subgrupos.id_grupo IN (1,2),IF(far_subgrupos.lote_xdef=1,'SI','NO'),'') AS lote_xdef,
                IF(far_subgrupos.es_clinico=1,'SI','NO') AS es_clinico,
                IF(far_subgrupos.estado=1,'ACTIVO','INACTIVO') AS estado
            FROM far_subgrupos
            INNER JOIN far_grupos ON (far_grupos.id_grupo=far_subgrupos.id_grupo)
            $where ORDER BY $col $dir $limit";
    $rs = $cmd->query($sql);
    $objs = $rs ? $rs->fetchAll() : [];
    $rs->closeCursor();
    unset($rs);
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage();
}

$editar = NULL;
$eliminar = NULL;
$data = [];
if (!empty($objs)) {
    foreach ($objs as $obj) {
        $id = $obj['id_subgrupo'];
        /*Permisos del usuario
            5509-Opcion [General][Subgrupos]
            1-Consultar, 2-Adicionar, 3-Modificar, 4-Eliminar, 5-Anular, 6-Imprimir
        */
        if ($permisos->PermisosUsuario($opciones, 5509, 3) || $id_rol == 1) {
            $editar = '<a value="' . $id . '" class="btn btn-outline-primary btn-xs rounded-circle me-1 shadow btn_editar" title="Editar"><span class="fas fa-pencil-alt "></span></a>';
        }
        if ($permisos->PermisosUsuario($opciones, 5509, 4) || $id_rol == 1) {
            $eliminar =  '<a value="' . $id . '" class="btn btn-outline-danger btn-xs rounded-circle me-1 shadow btn_eliminar" title="Eliminar"><span class="fas fa-trash-alt "></span></a>';
        }

        $sql = "SELECT CACT.cuenta
                FROM far_subgrupos_cta AS SBG
                INNER JOIN ctb_pgcp AS CACT ON (CACT.id_pgcp=SBG.id_cuenta)            
                WHERE SBG.estado=1 AND SBG.fecha_vigencia<=DATE_FORMAT(NOW(), '%Y-%m-%d') AND SBG.id_subgrupo=$id
                ORDER BY SBG.fecha_vigencia DESC LIMIT 1";
        $rs = $cmd->query($sql);
        $objs_cta = $rs ? $rs->fetch() : null;
        $cuenta_cs = isset($objs_cta['cuenta']) ? $objs_cta['cuenta'] : '';

        $sql = "SELECT CACT.cuenta AS cuenta_af,
                    CDEP.cuenta AS cuenta_dep,CGAS.cuenta AS cuenta_gas
                FROM far_subgrupos_cta_af AS SBG
                INNER JOIN ctb_pgcp AS CACT ON (CACT.id_pgcp=SBG.id_cuenta)
                INNER JOIN ctb_pgcp AS CDEP ON (CDEP.id_pgcp=SBG.id_cuenta_dep)
                INNER JOIN ctb_pgcp AS CGAS ON (CGAS.id_pgcp=SBG.id_cuenta_gas)
                WHERE SBG.estado=1 AND SBG.fecha_vigencia<=DATE_FORMAT(NOW(), '%Y-%m-%d') AND SBG.id_subgrupo=$id
                ORDER BY SBG.fecha_vigencia DESC LIMIT 1";
        $rs = $cmd->query($sql);
        $objs_cta = $rs ? $rs->fetch() : null;
        $cuenta_af = isset($objs_cta['cuenta_af']) ? $objs_cta['cuenta_af'] : '';
        $cuenta_dep = isset($objs_cta['cuenta_dep']) ? $objs_cta['cuenta_dep'] : '';
        $cuenta_gas = isset($objs_cta['cuenta_gas']) ? $objs_cta['cuenta_gas'] : '';

        $data[] = [
            "id_subgrupo" => $id,
            "cod_subgrupo" => $obj['cod_subgrupo'],
            "nom_subgrupo" => mb_strtoupper($obj['nom_subgrupo']),
            "cuenta_cs" => $cuenta_cs,
            "cuenta_af" => $cuenta_af,
            "cuenta_dep" => $cuenta_dep,
            "cuenta_gas" => $cuenta_gas,
            "vida_util" => $obj['vida_util'],
            "nom_grupo" => mb_strtoupper($obj['nom_grupo']),
            "consumo_controlado" => $obj['consumo_controlado'],
            "lote_xdef" => $obj['lote_xdef'],
            "es_clinico" => $obj['es_clinico'],
            "estado" => $obj['estado'],
            "botones" => '<div class="text-center centro-vertical">' . $editar . $eliminar . '</div>',
        ];
    }
}
$cmd = null;
$datos = [
    "data" => $data,
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $totalRecordsFilter
];

echo json_encode($datos);
