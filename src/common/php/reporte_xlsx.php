<?php
session_start();
ini_set('memory_limit', '-1');
ini_set('max_execution_time', '0');

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    exit('Sesión expirada');
}

require_once __DIR__ . '/clases/XlsxHtmlConverter.php';

use Src\Common\Php\Clases\XlsxHtmlConverter;

$html = isset($_POST['html']) ? (string) $_POST['html'] : '';
if ($html === '' && isset($_POST['xls'])) {
    $decoded = base64_decode((string) $_POST['xls'], true);
    if ($decoded !== false) {
        $html = $decoded;
    }
}

if (trim($html) === '') {
    exit('No hay datos para exportar');
}

$filename = isset($_POST['filename']) && trim((string) $_POST['filename']) !== ''
    ? trim((string) $_POST['filename'])
    : 'reporte_' . date('Y-m-d_H-i-s') . '.xlsx';

$sheetName = isset($_POST['sheet']) && trim((string) $_POST['sheet']) !== ''
    ? trim((string) $_POST['sheet'])
    : 'Reporte';

try {
    XlsxHtmlConverter::downloadFromHtml($html, $filename, $sheetName);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Error al generar el archivo Excel: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
