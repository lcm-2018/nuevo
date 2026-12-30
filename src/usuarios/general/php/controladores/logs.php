<?php

session_start();

include_once '../../../../../config/autoloader.php';

use Config\Clases\Sesion;
use Src\Usuarios\General\Php\Clases\LogsAdmin;

if (!isset($_SESSION['user']) || Sesion::Rol() != 1) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'msg' => 'Acceso no permitido.']);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$logsAdmin = new LogsAdmin();

try {
    switch ($action) {
        case 'listar':
            $anio = trim((string) ($_POST['anio'] ?? ''));
            if ($anio !== '' && !preg_match('/^\d{4}$/', $anio)) {
                $anio = '';
            }
            $datos = $logsAdmin->listarLogs($anio);
            $anios = $logsAdmin->obtenerAniosDisponibles();

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'ok',
                'data' => $datos,
                'anios' => $anios,
            ]);
            break;

        case 'descargar':
            $archivo = (string) ($_POST['archivo'] ?? $_GET['archivo'] ?? '');
            $zip = ($_POST['zip'] ?? $_GET['zip'] ?? '0') === '1';
            $logsAdmin->descargarArchivo($archivo, $zip);
            break;

        case 'descargar_zip':
            $archivosRaw = $_POST['archivos'] ?? [];
            if (is_string($archivosRaw)) {
                $decoded = json_decode($archivosRaw, true);
                $archivos = is_array($decoded) ? $decoded : [];
            } elseif (is_array($archivosRaw)) {
                $archivos = $archivosRaw;
            } else {
                $archivos = [];
            }

            $anio = trim((string) ($_POST['anio'] ?? ''));
            if (empty($archivos)) {
                $filtroAnio = preg_match('/^\d{4}$/', $anio) ? $anio : '';
                $listado = $logsAdmin->listarLogs($filtroAnio);
                $archivos = array_column($listado, 'archivo');
                $zipNombre = $filtroAnio !== ''
                    ? "logs_{$filtroAnio}_" . date('Ymd_His') . '.zip'
                    : 'logs_todos_' . date('Ymd_His') . '.zip';
            } else {
                $zipNombre = 'logs_seleccionados_' . date('Ymd_His') . '.zip';
            }

            $logsAdmin->descargarMultiplesZip($archivos, $zipNombre);
            break;

        default:
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'msg' => 'Acción no válida.']);
            break;
    }
} catch (\Throwable $e) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
}
