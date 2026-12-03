<?php

namespace Src\Common\Php\Clases;

use RuntimeException;
use ZipArchive;

/**
 * Escritor ligero de archivos .xlsx en modo streaming usando fwrite + ZipArchive.
 * Evita instanciar objetos por celda en memoria, manteniendo uso constante de RAM
 * incluso con cientos de miles de filas.
 */
class XlsxStreamWriter
{
    public const STYLE_NORMAL = 0;
    public const STYLE_BOLD = 1;
    public const STYLE_NUMBER = 2;
    public const STYLE_NUMBER_BOLD = 3;
    public const STYLE_HEADER = 4;

    private const MAX_ROWS_PER_SHEET = 1048576;
    private const MAX_CELL_CHARS = 32767;
    private const BUFFER_FLUSH_BYTES = 65536;

    /** @var string */
    private $baseSheetName;
    /** @var array<int, float> */
    private $columnWidths = [];
    /** @var array<int, array{name: string, path: string}> */
    private $sheets = [];
    /** @var resource|null */
    private $currentHandle = null;
    /** @var int */
    private $currentRow = 0;
    /** @var string */
    private $buffer = '';
    /** @var bool */
    private $closed = false;
    /** @var string|null */
    private $zipPath = null;
    /** @var array<int, string> */
    private static $colLettersCache = [];

    public function __construct(string $sheetName = 'Datos')
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZipArchive de PHP no está habilitada.');
        }

        $sanitized = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName) ?? 'Datos';
        $sanitized = trim($sanitized);
        if ($sanitized === '') {
            $sanitized = 'Datos';
        }
        $this->baseSheetName = mb_substr($sanitized, 0, 26, 'UTF-8');
    }

    public function __destruct()
    {
        $this->cleanup();
    }

    /**
     * Define anchos de columna por índice base 0 (ej. [0 => 18, 7 => 60]).
     * Debe llamarse antes de escribir la primera fila.
     *
     * @param array<int, int|float> $widths
     */
    public function setColumnWidths(array $widths): void
    {
        $this->columnWidths = [];
        foreach ($widths as $idx => $width) {
            $colNum = (int) $idx;
            $w = (float) $width;
            if ($colNum >= 0 && $w > 0) {
                $this->columnWidths[$colNum] = $w;
            }
        }
    }

    /**
     * Inicia una nueva hoja en el libro con un nombre y anchos de columna opcionales.
     *
     * @param string $sheetName
     * @param array<int, int|float> $widths
     */
    public function addSheet(string $sheetName = '', array $widths = []): void
    {
        if ($this->closed) {
            throw new RuntimeException('No se pueden agregar hojas después de cerrar el libro.');
        }

        if ($sheetName !== '') {
            $sanitized = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName) ?? 'Datos';
            $sanitized = trim($sanitized);
            if ($sanitized !== '') {
                $this->baseSheetName = mb_substr($sanitized, 0, 26, 'UTF-8');
            }
        }

        if (!empty($widths)) {
            $this->setColumnWidths($widths);
        }

        $this->openNextSheet(true);
    }

    /**
     * Escribe una fila en la hoja activa.
     * Los valores int/float se escriben como números reales; los strings como inlineStr.
     *
     * @param array<int, mixed> $values
     * @param array<int, int> $cellStyles Mapa opcional [indiceCol => STYLE_*] que sobreescribe $defaultStyle.
     */
    public function addRow(array $values, int $defaultStyle = self::STYLE_NORMAL, array $cellStyles = []): void
    {
        if ($this->closed) {
            throw new RuntimeException('No se pueden agregar filas después de cerrar el libro.');
        }

        if ($this->currentHandle === null || $this->currentRow >= self::MAX_ROWS_PER_SHEET) {
            $this->openNextSheet();
        }

        $this->currentRow++;
        $rowNum = $this->currentRow;
        $rowXml = '<row r="' . $rowNum . '">';

        $colIndex = 0;
        foreach ($values as $value) {
            $style = $cellStyles[$colIndex] ?? $defaultStyle;
            $cellRef = self::columnLetter($colIndex) . $rowNum;

            if (is_int($value) || is_float($value)) {
                if (is_finite((float) $value)) {
                    if ($style === self::STYLE_NORMAL) {
                        $numStyle = self::STYLE_NUMBER;
                    } elseif ($style === self::STYLE_BOLD) {
                        $numStyle = self::STYLE_NUMBER_BOLD;
                    } else {
                        $numStyle = $style;
                    }
                    $rowXml .= '<c r="' . $cellRef . '" s="' . $numStyle . '"><v>' . $value . '</v></c>';
                }
            } elseif ($value !== null) {
                $text = self::sanitizeText((string) $value);
                if ($text !== '') {
                    $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $styleAttr = $style > 0 ? ' s="' . $style . '"' : '';
                    $spaceAttr = ($text[0] === ' ' || substr($text, -1) === ' ') ? ' xml:space="preserve"' : '';
                    $rowXml .= '<c r="' . $cellRef . '"' . $styleAttr . ' t="inlineStr"><is><t' . $spaceAttr . '>' . $escaped . '</t></is></c>';
                } elseif ($style > 0) {
                    $rowXml .= '<c r="' . $cellRef . '" s="' . $style . '"/>';
                }
            } elseif ($style > 0) {
                $rowXml .= '<c r="' . $cellRef . '" s="' . $style . '"/>';
            }

            $colIndex++;
        }

        $rowXml .= "</row>\n";
        $this->buffer .= $rowXml;

        if (strlen($this->buffer) >= self::BUFFER_FLUSH_BYTES) {
            $this->flushBuffer();
        }
    }

    /**
     * Cierra el XML y construye el archivo .xlsx en disco. Devuelve la ruta temporal del .xlsx.
     */
    public function saveToTempFile(): string
    {
        if ($this->zipPath !== null && file_exists($this->zipPath)) {
            return $this->zipPath;
        }

        if ($this->currentHandle === null && empty($this->sheets)) {
            $this->openNextSheet();
        }
        $this->closeCurrentSheet();
        $this->closed = true;

        $zipFile = $this->createTempPath('xlsx_out_');
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo .xlsx temporal.');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

        foreach ($this->sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $zip->addFile($sheet['path'], "xl/worksheets/sheet{$sheetNum}.xml");
        }

        if (!$zip->close()) {
            throw new RuntimeException('Error al empaquetar el archivo .xlsx.');
        }

        $this->removeSheetTempFiles();
        $this->zipPath = $zipFile;
        return $zipFile;
    }

    /**
     * Finaliza el .xlsx, envía encabezados HTTP y transmite el archivo al navegador.
     */
    public function download(string $filename): void
    {
        $path = $this->saveToTempFile();
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'reporte.xlsx';
        if (substr(strtolower($safeName), -5) !== '.xlsx') {
            $safeName .= '.xlsx';
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        readfile($path);
        $this->cleanup();
    }

    private function openNextSheet(bool $explicitSheet = false): void
    {
        $this->closeCurrentSheet();

        $index = count($this->sheets) + 1;
        if ($explicitSheet) {
            $sheetName = $this->baseSheetName;
            $existingNames = array_column($this->sheets, 'name');
            if (in_array($sheetName, $existingNames, true)) {
                $sheetName = $this->baseSheetName . ' ' . $index;
            }
        } else {
            $sheetName = $index === 1 ? $this->baseSheetName : ($this->baseSheetName . ' ' . $index);
        }
        $sheetPath = $this->createTempPath('xlsx_sheet_');

        $handle = fopen($sheetPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('No se pudo abrir archivo temporal para la hoja de cálculo.');
        }

        $this->sheets[] = ['name' => $sheetName, 'path' => $sheetPath];
        $this->currentHandle = $handle;
        $this->currentRow = 0;
        $this->buffer = '';

        $header = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";

        if (!empty($this->columnWidths)) {
            $header .= "<cols>\n";
            foreach ($this->columnWidths as $colIdx => $width) {
                $colNum = $colIdx + 1;
                $header .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>' . "\n";
            }
            $header .= "</cols>\n";
        }

        $header .= "<sheetData>\n";
        fwrite($handle, $header);
    }

    private function closeCurrentSheet(): void
    {
        if ($this->currentHandle !== null) {
            $this->flushBuffer();
            fwrite($this->currentHandle, "</sheetData>\n</worksheet>");
            fclose($this->currentHandle);
            $this->currentHandle = null;
        }
    }

    private function flushBuffer(): void
    {
        if ($this->buffer !== '' && $this->currentHandle !== null) {
            fwrite($this->currentHandle, $this->buffer);
            $this->buffer = '';
        }
    }

    private function createTempPath(string $prefix): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix);
        if ($path === false) {
            throw new RuntimeException('No se pudo crear archivo temporal en ' . sys_get_temp_dir());
        }
        return $path;
    }

    private function removeSheetTempFiles(): void
    {
        if ($this->currentHandle !== null) {
            @fclose($this->currentHandle);
            $this->currentHandle = null;
        }
        foreach ($this->sheets as $sheet) {
            if (isset($sheet['path']) && file_exists($sheet['path'])) {
                @unlink($sheet['path']);
            }
        }
    }

    private function cleanup(): void
    {
        $this->removeSheetTempFiles();
        if ($this->zipPath !== null && file_exists($this->zipPath)) {
            @unlink($this->zipPath);
            $this->zipPath = null;
        }
    }

    private static function columnLetter(int $index): string
    {
        if (isset(self::$colLettersCache[$index])) {
            return self::$colLettersCache[$index];
        }

        $n = $index;
        $letter = '';
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)) . $letter;
            $n = intdiv($n, 26) - 1;
        }

        self::$colLettersCache[$index] = $letter;
        return $letter;
    }

    private static function sanitizeText(string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\n", "\t", "\v", "\f", "\0"], ' ', $value);
        // Asegurar UTF-8 válido y eliminar caracteres de control no permitidos en XML 1.0
        if (!mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
        $value = trim($value);

        if (mb_strlen($value, 'UTF-8') > self::MAX_CELL_CHARS) {
            $value = mb_substr($value, 0, self::MAX_CELL_CHARS, 'UTF-8');
        }

        return $value;
    }

    private function buildContentTypesXml(): string
    {
        $overrides = '';
        foreach ($this->sheets as $idx => $_) {
            $sheetNum = $idx + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $sheetNum . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        $sheetsXml = '';
        foreach ($this->sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $name = htmlspecialchars($sheet['name'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sheetsXml .= '<sheet name="' . $name . '" sheetId="' . $sheetNum . '" r:id="rId' . $sheetNum . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        $relsXml = '';
        $nextId = 1;
        foreach ($this->sheets as $idx => $_) {
            $sheetNum = $idx + 1;
            $relsXml .= '<Relationship Id="rId' . $nextId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sheetNum . '.xml"/>';
            $nextId++;
        }
        $relsXml .= '<Relationship Id="rId' . $nextId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $relsXml
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEAECEE"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>'
            . '</cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="4" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1">'
            . '<cellStyle name="Normal" xfId="0" builtinId="0"/>'
            . '</cellStyles>'
            . '</styleSheet>';
    }
}
