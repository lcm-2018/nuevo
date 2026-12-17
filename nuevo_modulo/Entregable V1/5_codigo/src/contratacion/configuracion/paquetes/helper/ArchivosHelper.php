<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Helper;

use finfo;
use RuntimeException;
use ZipArchive;

class ArchivosHelper
{
    /** @var int */
    private $maxBytes = 5242880;
    /** @var array<string, string[]> */
    private $mimesPermitidos = [
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
        'pdf'  => ['application/pdf'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream',
        ],
    ];
    /** @var int */
    private $maxEntradasZip = 200;
    /** @var int */
    private $maxBytesDescomprimidos = 52428800;
    /** @var array<string, string> */
    private $mimesDescarga = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pdf'  => 'application/pdf',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];
    /** @var string */
    private $raiz;

    public function __construct()
    {
        $this->raiz = dirname(__DIR__, 5) . DIRECTORY_SEPARATOR . 'archivos' . DIRECTORY_SEPARATOR . 'contratacion' . DIRECTORY_SEPARATOR;
    }

    /**
     * @param string[] $extensiones
     */
    public function validar(array $archivo, array $extensiones): ?string
    {
        $permitidas = implode(' o ', array_map(function (string $extension): string {
            return '.' . $extension;
        }, $extensiones));
        $error = isset($archivo['error']) ? (int) $archivo['error'] : UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE || empty($archivo['tmp_name'])) {
            return 'Seleccione el archivo a cargar.';
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return 'El archivo supera el tamaño máximo permitido (5 MB).';
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $archivo['tmp_name'])) {
            return 'No fue posible recibir el archivo. Intente de nuevo.';
        }

        $tamano = (int) ($archivo['size'] ?? 0);
        if ($tamano <= 0) {
            return 'El archivo está vacío.';
        }
        if ($tamano > $this->maxBytes) {
            return 'El archivo supera el tamaño máximo permitido (5 MB).';
        }

        $extension = $this->extension((string) ($archivo['name'] ?? ''));
        if (!in_array($extension, $extensiones, true)) {
            return "Solo se admiten archivos {$permitidas}.";
        }

        $ruta = (string) $archivo['tmp_name'];
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($ruta);
        if (!in_array($mime, $this->mimesPermitidos[$extension], true) || !$this->estructuraValida($ruta, $extension)) {
            return "El archivo no es un {$permitidas} válido.";
        }

        return null;
    }

    public function extension(string $nombre): string
    {
        return strtolower((string) pathinfo($nombre, PATHINFO_EXTENSION));
    }

    public function nombreOriginal(string $nombre): string
    {
        $nombre = basename(str_replace('\\', '/', $nombre));
        $nombre = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $nombre);

        return mb_substr(trim($nombre), 0, 255);
    }

    public function guardar(string $temporal, string $carpeta, string $extension): string
    {
        $directorio = $this->raiz . $carpeta . DIRECTORY_SEPARATOR;
        if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
            throw new RuntimeException("No se pudo crear la carpeta {$directorio}.");
        }

        $nombre = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($temporal, $directorio . $nombre)) {
            throw new RuntimeException("No se pudo guardar el archivo en {$directorio}.");
        }

        return $nombre;
    }

    public function copiar(string $carpeta, string $archivo): string
    {
        $nuevo = bin2hex(random_bytes(16)) . '.' . $this->extension($archivo);
        if (!is_file($this->ruta($carpeta, $archivo)) || !copy($this->ruta($carpeta, $archivo), $this->ruta($carpeta, $nuevo))) {
            throw new RuntimeException("No se pudo copiar el archivo {$carpeta}/{$archivo}.");
        }

        return $nuevo;
    }

    public function guardarGenerado(string $origen, string $carpeta, string $extension): string
    {
        $directorio = $this->raiz . $carpeta . DIRECTORY_SEPARATOR;
        if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
            throw new RuntimeException("No se pudo crear la carpeta {$directorio}.");
        }

        $nombre = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!copy($origen, $directorio . $nombre)) {
            throw new RuntimeException("No se pudo guardar el archivo en {$directorio}.");
        }

        return $nombre;
    }

    public function temporal(string $extension): string
    {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ctt_' . bin2hex(random_bytes(8)) . '.' . $extension;
    }

    public function ruta(string $carpeta, string $archivo): string
    {
        return $this->raiz . $carpeta . DIRECTORY_SEPARATOR . basename($archivo);
    }

    public function existe(string $carpeta, string $archivo): bool
    {
        return $archivo !== '' && is_file($this->ruta($carpeta, $archivo));
    }

    public function borrar(string $carpeta, string $archivo): bool
    {
        $ruta = $this->ruta($carpeta, $archivo);

        return !is_file($ruta) || @unlink($ruta);
    }

    public function descarga(string $carpeta, string $archivo, string $nombre): array
    {
        return [
            'nombre'    => $nombre,
            'tipo'      => $this->mimesDescarga[$this->extension($archivo)] ?? 'application/octet-stream',
            'contenido' => base64_encode((string) file_get_contents($this->ruta($carpeta, $archivo))),
        ];
    }

    public function esDocx(string $ruta): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            return false;
        }

        $valido = $zip->locateName('[Content_Types].xml') !== false
            && $zip->locateName('word/document.xml') !== false
            && $this->dentroDeTopes($zip);
        $zip->close();

        return $valido;
    }

    private function esXlsx(string $ruta): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            return false;
        }

        $valido = $zip->locateName('[Content_Types].xml') !== false
            && $zip->locateName('xl/workbook.xml') !== false
            && $this->dentroDeTopes($zip);

        $zip->close();

        return $valido;
    }

    private function dentroDeTopes(ZipArchive $zip): bool
    {
        if ($zip->numFiles > $this->maxEntradasZip) {
            return false;
        }

        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entrada = $zip->statIndex($i);
            $total  += $entrada === false ? 0 : (int) $entrada['size'];
            if ($total > $this->maxBytesDescomprimidos) {
                return false;
            }
        }

        return true;
    }

    private function estructuraValida(string $ruta, string $extension): bool
    {
        if ($extension === 'docx') {
            return $this->esDocx($ruta);
        }

        if ($extension === 'xlsx') {
            return $this->esXlsx($ruta);
        }

        $tamano   = (int) filesize($ruta);
        $cabecera = (string) file_get_contents($ruta, false, null, 0, 5);
        $final    = (string) file_get_contents($ruta, false, null, max(0, $tamano - 1024));

        return $cabecera === '%PDF-' && strpos($final, '%%EOF') !== false;
    }
}
