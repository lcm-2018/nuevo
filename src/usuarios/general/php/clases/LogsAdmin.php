<?php

namespace Src\Usuarios\General\Php\Clases;

use Config\Clases\Logs;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use ZipArchive;

/**
 * Gestión y descarga segura de archivos de logs del sistema.
 */
class LogsAdmin
{
    private const FILE_PATTERN = '/^(\d{4})(\d{2})\.log$/';

    private const MESES = [
        '01' => 'Enero',
        '02' => 'Febrero',
        '03' => 'Marzo',
        '04' => 'Abril',
        '05' => 'Mayo',
        '06' => 'Junio',
        '07' => 'Julio',
        '08' => 'Agosto',
        '09' => 'Septiembre',
        '10' => 'Octubre',
        '11' => 'Noviembre',
        '12' => 'Diciembre',
    ];

    /** @var string */
    private $logsDir;

    public function __construct()
    {
        $this->logsDir = Logs::getLogsDir();
    }

    /**
     * Lista los archivos YYYYMM.log disponibles, ordenados del más reciente al más antiguo.
     */
    public function listarLogs(string $anioFiltro = ''): array
    {
        if (!is_dir($this->logsDir)) {
            return [];
        }

        $items = @scandir($this->logsDir);
        if ($items === false) {
            return [];
        }

        $tz = new DateTimeZone('America/Bogota');
        $resultado = [];

        foreach ($items as $nombre) {
            if (!preg_match(self::FILE_PATTERN, $nombre, $m)) {
                continue;
            }

            $anio = $m[1];
            $mes = $m[2];

            if ($anioFiltro !== '' && $anio !== $anioFiltro) {
                continue;
            }

            $ruta = $this->logsDir . $nombre;
            if (!is_file($ruta)) {
                continue;
            }

            $bytes = @filesize($ruta);
            $mtime = @filemtime($ruta);
            if ($bytes === false || $mtime === false) {
                continue;
            }
            $fechaMod = (new DateTimeImmutable('@' . $mtime))->setTimezone($tz)->format('Y-m-d H:i:s');
            $nombreMes = self::MESES[$mes] ?? $mes;

            $resultado[] = [
                'archivo' => $nombre,
                'anio' => $anio,
                'mes' => $mes,
                'periodo' => "{$anio}-{$mes} ({$nombreMes})",
                'tamano_bytes' => $bytes,
                'tamano' => $this->formatearTamano($bytes),
                'fecha_mod' => $fechaMod,
            ];
        }

        usort($resultado, static function (array $a, array $b): int {
            return strcmp($b['archivo'], $a['archivo']);
        });

        return $resultado;
    }

    /**
     * Devuelve los años únicos disponibles en los archivos .log.
     */
    public function obtenerAniosDisponibles(): array
    {
        $logs = $this->listarLogs();
        $anios = array_values(array_unique(array_column($logs, 'anio')));
        rsort($anios, SORT_STRING);
        return $anios;
    }

    /**
     * Valida y resuelve la ruta real de un archivo de log evitando path traversal.
     */
    public function resolverArchivoSeguro(string $archivo): ?string
    {
        $archivo = basename(trim($archivo));
        if (!preg_match(self::FILE_PATTERN, $archivo)) {
            return null;
        }

        $baseReal = realpath($this->logsDir);
        if ($baseReal === false || !is_dir($baseReal)) {
            return null;
        }

        $archivoReal = realpath($baseReal . DIRECTORY_SEPARATOR . $archivo);
        if ($archivoReal === false || !is_file($archivoReal)) {
            return null;
        }

        $prefijo = rtrim($baseReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($archivoReal, $prefijo) !== 0) {
            return null;
        }

        $handle = @fopen($archivoReal, 'rb');
        if ($handle === false) {
            return null;
        }
        fclose($handle);

        return $archivoReal;
    }

    /**
     * Envía un archivo .log individual (plano o comprimido en .zip).
     */
    public function descargarArchivo(string $archivo, bool $comprimir = false): void
    {
        $rutaReal = $this->resolverArchivoSeguro($archivo);
        if ($rutaReal === null) {
            throw new RuntimeException('El archivo de log solicitado no existe o no es válido.');
        }

        $nombreSeguro = basename($rutaReal);
        if ($comprimir) {
            $zipNombre = pathinfo($nombreSeguro, PATHINFO_FILENAME) . '.zip';
            $this->descargarMultiplesZip([$nombreSeguro], $zipNombre);
            return;
        }

        Logs::guardaLog("Descarga de archivo log: {$nombreSeguro}");
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $this->enviarArchivoHttp(
            $rutaReal,
            $nombreSeguro,
            'text/plain; charset=UTF-8'
        );
    }

    /**
     * Empaqueta varios archivos .log en un ZIP temporal y lo envía al navegador.
     */
    public function descargarMultiplesZip(array $archivos, string $zipNombre = ''): void
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZipArchive no está habilitada en PHP.');
        }

        $rutasValidas = [];
        foreach ($archivos as $nombre) {
            if (!is_string($nombre)) {
                continue;
            }
            $ruta = $this->resolverArchivoSeguro($nombre);
            if ($ruta !== null) {
                $rutasValidas[basename($ruta)] = $ruta;
            }
        }

        if (empty($rutasValidas)) {
            throw new RuntimeException('No se encontraron archivos de log válidos para descargar.');
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'logs_');
        if ($tmpZip === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para compresión.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpZip);
            throw new RuntimeException('No se pudo inicializar el paquete ZIP.');
        }

        foreach ($rutasValidas as $nombre => $ruta) {
            $zip->addFile($ruta, $nombre);
        }

        if (!$zip->close()) {
            @unlink($tmpZip);
            throw new RuntimeException('Error al generar el archivo ZIP de logs.');
        }

        $nombreDescarga = preg_replace('/[^A-Za-z0-9._-]/', '_', $zipNombre);
        if ($nombreDescarga === '' || $nombreDescarga === null) {
            $nombreDescarga = 'logs_sistema_' . date('Ymd_His') . '.zip';
        } elseif (strtolower(substr($nombreDescarga, -4)) !== '.zip') {
            $nombreDescarga .= '.zip';
        }

        $lista = implode(', ', array_keys($rutasValidas));
        Logs::guardaLog("Descarga ZIP de logs ({$nombreDescarga}): {$lista}");

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        try {
            $this->enviarArchivoHttp($tmpZip, $nombreDescarga, 'application/zip');
        } finally {
            if (is_file($tmpZip)) {
                @unlink($tmpZip);
            }
        }
    }

    private function enviarArchivoHttp(string $rutaArchivo, string $nombreDescarga, string $contentType): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $nombreDescarga . '"');
        header('Content-Length: ' . filesize($rutaArchivo));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        readfile($rutaArchivo);
    }

    private function formatearTamano(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 2, '.', ',') . ' KB';
        }
        return number_format($bytes / 1048576, 2, '.', ',') . ' MB';
    }
}
