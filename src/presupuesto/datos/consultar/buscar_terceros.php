<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';
$id_rol = $_SESSION['rol'] ?? null;
$id_user = $_SESSION['id_user'] ?? null;

use Src\Common\Php\Clases\Permisos;

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);

$terceros = [];
try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $sql = "SELECT
                `id_tercero_api`, `nit_tercero`, `nom_tercero`
            FROM
                `tb_terceros`";
    $rs = $cmd->query($sql);
    if ($rs) {
        $terceros = $rs->fetchAll(PDO::FETCH_ASSOC);
        $rs->closeCursor();
        unset($rs);
    }
    $cmd = null;
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getMessage();
}
$data = [];
$buscar = mb_strtoupper((string) ($_POST['term'] ?? ''), 'UTF-8');
if ($buscar == '%%') {
    foreach ($terceros as $s) {
        $nom_tercero = mb_strtoupper((string) ($s['nom_tercero'] ?? ''), 'UTF-8');
        $data[] = [
            'id' => $s['id_tercero_api'],
            'label' => $nom_tercero,
        ];
    }
} else {
    foreach ($terceros as $s) {
        $nom_raw = (string) ($s['nom_tercero'] ?? '');
        $nit_raw = (string) ($s['nit_tercero'] ?? '');
        $nom_tercero = mb_strtoupper($nom_raw . ' -> ' . $nit_raw, 'UTF-8');
        $pos = $buscar !== '' ? strpos($nom_tercero, $buscar) : false;
        $nit = $buscar !== '' ? strpos($nit_raw, $buscar) : false;
        if ($pos !== false || $nit !== false) {
            $data[] = [
                'id' => $s['id_tercero_api'],
                'label' => $nom_tercero,
            ];
        }
    }
}

if (empty($data)) {
    $data = [
        [
            'id' => '0',
            'label' => 'No hay coincidencias...',
        ]
    ];
}
echo json_encode($data);
