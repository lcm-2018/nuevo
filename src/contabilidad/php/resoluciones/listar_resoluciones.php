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

$orderColumns = [
    0 => 'r.id_resol',
    1 => 'r.no_resol',
    2 => 'r.prefijo',
    3 => 'r.consecutivo',
    4 => 'r.fin_concecutivo',
    5 => 'r.fec_inicia',
    6 => 'r.fec_termina',
    7 => 'r.tipo',
    8 => 'r.entorno',
    9 => 'es_activa',
];
$colIdx = isset($_POST['order'][0]['column']) ? intval($_POST['order'][0]['column']) : 0;
$col = $orderColumns[$colIdx] ?? 'r.id_resol';
$dir = (isset($_POST['order'][0]['dir']) && strtoupper($_POST['order'][0]['dir']) === 'ASC') ? 'ASC' : 'DESC';

$where = "WHERE r.id_empresa = 1";
$params = [];
if (isset($_POST['nombre']) && trim($_POST['nombre']) !== '') {
    $where .= " AND (r.no_resol LIKE :nombre OR r.prefijo LIKE :nombre)";
    $params[':nombre'] = '%' . trim($_POST['nombre']) . '%';
}

$totalRecords = 0;
$totalRecordsFilter = 0;
$objs = [];

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    // Total de registros de la tabla
    $sql = "SELECT COUNT(*) AS total FROM nom_resoluciones WHERE id_empresa = 1";
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecords = $total['total'] ?? 0;

    // Total de registros aplicando el filtro
    $sql = "SELECT COUNT(*) AS total FROM nom_resoluciones AS r $where";
    $stmt = $cmd->prepare($sql);
    $stmt->execute($params);
    $total = $stmt->fetch();
    $totalRecordsFilter = $total['total'] ?? 0;

    // Datos paginados identificando la resolución más reciente por tipo
    $sql = "SELECT r.id_resol, r.id_empresa, r.no_resol, r.prefijo, r.consecutivo,
                   r.fin_concecutivo, r.fec_inicia, r.fec_termina, r.tipo, r.entorno,
                   IF(act.id_activa IS NOT NULL, 1, 0) AS es_activa
            FROM nom_resoluciones AS r
            LEFT JOIN (
                SELECT MAX(id_resol) AS id_activa
                FROM nom_resoluciones
                WHERE id_empresa = 1
                GROUP BY tipo
            ) AS act ON act.id_activa = r.id_resol
            $where
            ORDER BY $col $dir $limit";
    $stmt = $cmd->prepare($sql);
    $stmt->execute($params);
    $objs = $stmt->fetchAll();
    $stmt->closeCursor();
    unset($stmt);
    $cmd = null;
} catch (PDOException $e) {
    echo json_encode([
        "data" => [],
        "recordsTotal" => 0,
        "recordsFiltered" => 0,
        "error" => $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage()
    ]);
    exit();
}

$data = [];
if (!empty($objs)) {
    foreach ($objs as $obj) {
        $id = $obj['id_resol'];
        $es_activa = intval($obj['es_activa']) === 1;
        $editar = '';
        $eliminar = '';

        /*Permisos del usuario
            5513-Opcion [Mas][Resoluciones]
            1-Consultar, 2-Adicionar, 3-Modificar, 4-Eliminar, 5-Anular, 6-Imprimir
        */
        if ($es_activa) {
            if ($permisos->PermisosUsuario($opciones, 5513, 3) || $id_rol == 1) {
                $editar = '<a value="' . $id . '" class="btn btn-outline-primary btn-xs rounded-circle me-1 shadow btn_editar" title="Editar"><span class="fas fa-pencil-alt "></span></a>';
            }
            if ($permisos->PermisosUsuario($opciones, 5513, 4) || $id_rol == 1) {
                $eliminar = '<a value="' . $id . '" class="btn btn-outline-danger btn-xs rounded-circle me-1 shadow btn_eliminar" title="Eliminar"><span class="fas fa-trash-alt "></span></a>';
            }
        }

        $estado = $es_activa
            ? '<span class="badge bg-success">Activa</span>'
            : '<span class="badge bg-secondary">Inactiva</span>';

        $tipo = intval($obj['tipo']) === 1
            ? 'Factura'
            : (intval($obj['tipo']) === 2 ? 'Doc Equivalente' : htmlspecialchars((string)$obj['tipo']));

        $entorno_raw = strtolower(trim((string)$obj['entorno']));
        $entorno = $entorno_raw === 'prod'
            ? 'PRODUCCIÓN'
            : ($entorno_raw === 'test' ? 'PRUEBAS' : htmlspecialchars((string)$obj['entorno']));

        $data[] = [
            "id_resol" => $id,
            "no_resol" => htmlspecialchars((string)$obj['no_resol']),
            "prefijo" => htmlspecialchars((string)$obj['prefijo']),
            "consecutivo" => htmlspecialchars((string)$obj['consecutivo']),
            "fin_concecutivo" => htmlspecialchars((string)$obj['fin_concecutivo']),
            "fec_inicia" => htmlspecialchars((string)$obj['fec_inicia']),
            "fec_termina" => htmlspecialchars((string)$obj['fec_termina']),
            "tipo" => $tipo,
            "entorno" => $entorno,
            "estado" => $estado,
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
