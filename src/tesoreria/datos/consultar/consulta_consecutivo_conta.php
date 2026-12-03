<?php
session_start();
// Busca consecutivos del tipo de documento recibido para sugerir un numero 
include '../../../../config/autoloader.php';
$cmd = \Config\Clases\Conexion::getConexion();
$_post = json_decode(file_get_contents('php://input') ?: '{}', true);

$fecha = $_post['fecha'] ?? date('Y-m-d');
$documento = trim((string)($_post['documento'] ?? ''));
$id_vigencia = (int)($_SESSION['id_vigencia'] ?? 0);

// Si llega un código de fuente (ej. 'CEVA') en lugar del id numérico, resolver id_doc_fuente
if ($documento !== '' && !ctype_digit($documento)) {
    $stmtTipo = $cmd->prepare("SELECT id_doc_fuente FROM ctb_fuente WHERE cod = :cod LIMIT 1");
    $stmtTipo->execute([':cod' => $documento]);
    $idTipo = $stmtTipo->fetchColumn();
    $documento = $idTipo !== false ? (string)$idTipo : '0';
}
$id_tipo_doc = (int)$documento;

$whereVigencia = $id_vigencia > 0 ? " AND id_vigencia = :vigencia" : "";
$paramsMax = [':fecha' => $fecha, ':documento' => $id_tipo_doc];
if ($id_vigencia > 0) {
    $paramsMax[':vigencia'] = $id_vigencia;
}

$sql = "SELECT MAX(id_manu) AS id_manu FROM ctb_doc WHERE CAST(fecha AS DATE) <= :fecha AND id_tipo_doc = :documento{$whereVigencia}";
$stmt = $cmd->prepare($sql);
$stmt->execute($paramsMax);
$row = $stmt ? $stmt->fetch() : null;
$id_manu = (int)($row['id_manu'] ?? 0);

// Buscar espacios libres hacia adelante
$stmtCheck = $cmd->prepare("SELECT COUNT(*) AS total FROM ctb_doc WHERE id_manu = :id_manu AND id_tipo_doc = :documento{$whereVigencia}");
do {
    $id_manu++;
    $paramsCheck = [':id_manu' => $id_manu, ':documento' => $id_tipo_doc];
    if ($id_vigencia > 0) {
        $paramsCheck[':vigencia'] = $id_vigencia;
    }
    $stmtCheck->execute($paramsCheck);
    $num = (int)$stmtCheck->fetchColumn();
} while ($num > 0);

$response[] = array("numero" => $id_manu);
echo json_encode($response);
exit;
