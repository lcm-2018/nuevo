<?php

namespace Src\Common\Php\Clases;

use DOMDocument;
use DOMElement;
use DOMXPath;

require_once __DIR__ . '/XlsxStreamWriter.php';

/**
 * Convierte tablas HTML (incluyendo colspan, rowspan y formatos numericos)
 * en un archivo .xlsx real utilizando XlsxStreamWriter.
 */
class XlsxHtmlConverter
{
    /**
     * Genera y descarga un archivo .xlsx a partir de un fragmento HTML con tablas.
     */
    public static function downloadFromHtml(string $html, string $filename = 'reporte.xlsx', string $sheetName = 'Reporte'): void
    {
        $parsedRows = self::parseHtmlTables($html);

        $xlsx = new XlsxStreamWriter($sheetName);
        if (!empty($parsedRows['widths'])) {
            $xlsx->setColumnWidths($parsedRows['widths']);
        }

        if (empty($parsedRows['rows'])) {
            $xlsx->addRow(['Sin datos para exportar']);
        } else {
            foreach ($parsedRows['rows'] as $rowInfo) {
                $xlsx->addRow($rowInfo['values'], $rowInfo['style'], $rowInfo['cellStyles']);
            }
        }

        $safeName = preg_replace('/[^A-Za-z0-9_\-.]/', '_', $filename) ?: 'reporte.xlsx';
        if (strtolower(substr($safeName, -5)) !== '.xlsx') {
            $safeName = preg_replace('/\.xls$/i', '', $safeName) . '.xlsx';
        }
        $xlsx->download($safeName);
    }

    /**
     * Parsea las tablas HTML de nivel superior en filas normalizadas con anchos de columna.
     *
     * @return array{rows: array<int, array{values: array<int, mixed>, style: int, cellStyles: array<int, int>}>, widths: array<int, int>}
     */
    public static function parseHtmlTables(string $html): array
    {
        $html = trim($html);
        if ($html === '') {
            return ['rows' => [], 'widths' => []];
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"/></head><body>'
            . $html . '</body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $xpath = new DOMXPath($dom);
        $tables = $xpath->query('//table[not(ancestor::table)]');

        $allRows = [];
        $colMaxLens = [];

        if ($tables !== false && $tables->length > 0) {
            foreach ($tables as $tIdx => $tableNode) {
                if (!$tableNode instanceof DOMElement) {
                    continue;
                }
                if ($tIdx > 0 && !empty($allRows)) {
                    $allRows[] = ['values' => [], 'style' => XlsxStreamWriter::STYLE_NORMAL, 'cellStyles' => []];
                }
                $tableRows = self::extractTableRows($xpath, $tableNode);
                foreach ($tableRows as $row) {
                    foreach ($row['values'] as $cIdx => $val) {
                        $len = mb_strlen((string) $val, 'UTF-8');
                        if (!isset($colMaxLens[$cIdx]) || $len > $colMaxLens[$cIdx]) {
                            $colMaxLens[$cIdx] = $len;
                        }
                    }
                    $allRows[] = $row;
                }
            }
        }

        $widths = [];
        foreach ($colMaxLens as $cIdx => $maxLen) {
            $widths[$cIdx] = max(10, min(55, (int) ceil($maxLen * 1.15) + 2));
        }

        return ['rows' => $allRows, 'widths' => $widths];
    }

    /**
     * Extrae filas de una tabla HTML respetando colspan, rowspan y tablas anidadas.
     *
     * @return array<int, array{values: array<int, mixed>, style: int, cellStyles: array<int, int>}>
     */
    private static function extractTableRows(DOMXPath $xpath, DOMElement $tableNode): array
    {
        $directRows = [];
        foreach ($tableNode->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if ($tag === 'tr') {
                $directRows[] = $child;
            } elseif ($tag === 'thead' || $tag === 'tbody' || $tag === 'tfoot') {
                foreach ($child->childNodes as $sub) {
                    if ($sub instanceof DOMElement && strtolower($sub->tagName) === 'tr') {
                        $directRows[] = $sub;
                    }
                }
            }
        }

        $rowsOut = [];
        $occupied = [];
        $rIdx = 0;

        foreach ($directRows as $tr) {
            $nestedRowsToAppend = [];
            $rowValues = [];
            $cellStyles = [];
            $cIdx = 0;
            $hasTh = false;
            $hasTd = false;
            $inThead = $tr->parentNode instanceof DOMElement && strtolower($tr->parentNode->tagName) === 'thead';
            $inTfoot = $tr->parentNode instanceof DOMElement && strtolower($tr->parentNode->tagName) === 'tfoot';

            foreach ($tr->childNodes as $cell) {
                if (!$cell instanceof DOMElement) {
                    continue;
                }
                $cellTag = strtolower($cell->tagName);
                if ($cellTag !== 'td' && $cellTag !== 'th') {
                    continue;
                }
                if ($cellTag === 'th') {
                    $hasTh = true;
                } else {
                    $hasTd = true;
                }

                // Si una celda contiene tablas anidadas sin otro texto relevante, extraer sus filas aparte
                $nestedTables = $xpath->query('./table', $cell);
                if ($nestedTables !== false && $nestedTables->length > 0) {
                    foreach ($nestedTables as $nt) {
                        if ($nt instanceof DOMElement) {
                            foreach (self::extractTableRows($xpath, $nt) as $nRow) {
                                $nestedRowsToAppend[] = $nRow;
                            }
                        }
                    }
                    continue;
                }

                while (isset($occupied[$rIdx][$cIdx])) {
                    $rowValues[$cIdx] = '';
                    $cIdx++;
                }

                $colspan = max(1, (int) ($cell->getAttribute('colspan') ?: 1));
                $rowspan = max(1, (int) ($cell->getAttribute('rowspan') ?: 1));

                $rawText = self::extractCellText($cell);
                $forceText = self::shouldForceText($cell);
                $parsedValue = $forceText ? $rawText : self::parseNumericIfApplicable($rawText);

                $rowValues[$cIdx] = $parsedValue;
                if ($cellTag === 'th') {
                    $cellStyles[$cIdx] = XlsxStreamWriter::STYLE_HEADER;
                }

                // Evitar expandir colspans exagerados (ej. colspan="99" en encabezados)
                $effectiveColspan = $colspan > 40 ? 1 : $colspan;

                for ($rr = 0; $rr < $rowspan; $rr++) {
                    for ($cc = 0; $cc < $effectiveColspan; $cc++) {
                        if ($rr === 0 && $cc === 0) {
                            continue;
                        }
                        $occupied[$rIdx + $rr][$cIdx + $cc] = true;
                        if ($rr === 0) {
                            $rowValues[$cIdx + $cc] = '';
                            if ($cellTag === 'th') {
                                $cellStyles[$cIdx + $cc] = XlsxStreamWriter::STYLE_HEADER;
                            }
                        }
                    }
                }

                $cIdx += $effectiveColspan;
            }

            if (!empty($rowValues)) {
                ksort($rowValues);
                $maxCol = (int) max(array_keys($rowValues));
                $normalizedValues = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalizedValues[] = $rowValues[$i] ?? '';
                }
                // Recortar celdas vacias al final de la fila (ej. colspans de titulo)
                while (!empty($normalizedValues) && end($normalizedValues) === '') {
                    array_pop($normalizedValues);
                }

                if (!empty($normalizedValues)) {
                    $defaultStyle = XlsxStreamWriter::STYLE_NORMAL;
                    if (($inThead && $hasTh) || ($hasTh && !$hasTd)) {
                        $defaultStyle = XlsxStreamWriter::STYLE_HEADER;
                        $cellStyles = [];
                    } elseif ($inThead && !$hasTh) {
                        $defaultStyle = XlsxStreamWriter::STYLE_BOLD;
                    } elseif ($inTfoot || self::looksLikeTotalRow($normalizedValues)) {
                        $defaultStyle = XlsxStreamWriter::STYLE_BOLD;
                    } elseif ($hasTh && $hasTd) {
                        foreach ($cellStyles as $k => $_) {
                            $cellStyles[$k] = XlsxStreamWriter::STYLE_BOLD;
                        }
                    }

                    $rowsOut[] = [
                        'values' => $normalizedValues,
                        'style' => $defaultStyle,
                        'cellStyles' => $cellStyles,
                    ];
                }
                $rIdx++;
            }

            foreach ($nestedRowsToAppend as $nRow) {
                $rowsOut[] = $nRow;
                $rIdx++;
            }
        }

        return $rowsOut;
    }

    private static function extractCellText(DOMElement $cell): string
    {
        $text = $cell->textContent ?? '';
        $text = str_replace(["\xC2\xA0", '&nbsp;'], ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }

    private static function shouldForceText(DOMElement $cell): bool
    {
        $class = strtolower($cell->getAttribute('class'));
        if (preg_match('/\b(text|texto|texto-center)\b/', $class)) {
            return true;
        }
        $style = strtolower($cell->getAttribute('style'));
        if (strpos($style, 'mso-number-format') !== false && strpos($style, '@') !== false) {
            return true;
        }
        return false;
    }

    private static function looksLikeTotalRow(array $values): bool
    {
        foreach ($values as $v) {
            if (!is_string($v)) {
                continue;
            }
            $upper = mb_strtoupper(trim($v), 'UTF-8');
            if ($upper === 'TOTAL' || $upper === 'TOTALES' || $upper === 'TOTALES:' || strpos($upper, 'TOTAL ') === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Convierte textos numéricos/monetarios formateados a float sin alterar códigos o fechas.
     *
     * @return float|string
     */
    private static function parseNumericIfApplicable(string $text)
    {
        if ($text === '') {
            return '';
        }

        // Conservar fechas, porcentajes o códigos con guiones o múltiples puntos (ej. 2.1.1.01, 2026-01-15)
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $text) || strpos($text, '%') !== false) {
            return $text;
        }

        $clean = trim(str_replace(['$', ' '], '', $text));
        if ($clean === '' || $clean === '-' || $clean === '---') {
            return $text;
        }

        // Formato US con miles por coma y decimales por punto: 1,234,567.89 o -1,234.50
        if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $clean)) {
            return round((float) str_replace(',', '', $clean), 2);
        }

        // Formato europeo/colombiano con miles por punto y decimales por coma: 1.234.567,89
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d{1,4})$/', $clean)) {
            $normalized = str_replace(['.', ','], ['', '.'], $clean);
            return round((float) $normalized, 2);
        }

        // Decimal simple con punto (ej. 12345.67 o -0.50), evitando códigos con ceros a la izquierda (01.5)
        if (preg_match('/^-?(0|[1-9]\d*)\.\d{1,4}$/', $clean)) {
            return round((float) $clean, 2);
        }

        // Entero con signo o cero explícito (evita códigos contables largos o con cero inicial)
        if (preg_match('/^-\d+$/', $clean) || $clean === '0') {
            return (float) $clean;
        }

        // Si traía símbolo '$' explícito y dígitos decimales/enteros
        if (strpos($text, '$') !== false && preg_match('/^-?\d+(\.\d+)?$/', $clean)) {
            return round((float) $clean, 2);
        }

        return $text;
    }
}
