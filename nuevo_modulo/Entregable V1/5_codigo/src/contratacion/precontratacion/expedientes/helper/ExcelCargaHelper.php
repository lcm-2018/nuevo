<?php

declare(strict_types=1);

namespace Src\Contratacion\Precontratacion\Expedientes\Helper;

use RuntimeException;
use ZipArchive;

class ExcelCargaHelper
{
    /** @var string */
    private $hojaCarga = 'Carga';
    /** @var string */
    private $hojaDiccionario = 'Diccionario';
    /** @var string */
    private $hojaControl = '_control';

    /**
     * @param array $expediente  id, codigo, generado
     * @param array $grupos      en orden de columnas, cada uno: modo (CONTRATOS o DOCUMENTOS), documentos[titulo, tipo, id_documento, columnas[tag, descripcion, categoria, fija]]
     * @return string contenido binario del .xlsx
     */
    public function construir(array $expediente, array $grupos): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión zip de PHP no está disponible.');
        }

        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($ruta === false) {
            throw new RuntimeException('No fue posible crear el archivo temporal.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($ruta, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No fue posible abrir el archivo temporal.');
            }

            $variables = $this->variables($grupos);

            if (count($variables) === 0) {
                throw new RuntimeException('No hay variables para generar el Excel.');
            }

            $partes = [
                [$this->hojaCarga, $this->hojaCargaXml($variables), 'visible'],
                [$this->hojaDiccionario, $this->hojaDiccionarioXml($variables), 'visible'],
                [$this->hojaControl, $this->hojaControlXml($expediente, $variables), 'veryHidden'],
            ];

            $zip->addFromString('[Content_Types].xml', $this->contentTypes(count($partes)));
            $zip->addFromString('_rels/.rels', $this->relacionesRaiz());
            $zip->addFromString('xl/workbook.xml', $this->libro($partes));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relacionesLibro(count($partes)));
            $zip->addFromString('xl/styles.xml', $this->estilos());
            foreach ($partes as $i => $parte) {
                $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $parte[1]);
            }

            if (!$zip->close()) {
                throw new RuntimeException('No fue posible cerrar el archivo Excel.');
            }

            $contenido = file_get_contents($ruta);
            if ($contenido === false) {
                throw new RuntimeException('No fue posible leer el archivo Excel generado.');
            }

            return $contenido;
        } finally {
            if (is_file($ruta)) {
                unlink($ruta);
            }
        }
    }

    public function variables(array $grupos): array
    {
        $variables = [];

        foreach ($grupos as $grupo) {
            foreach ($this->unir($grupo['documentos']) as $variable) {
                $variable['ambito'] = (string) $grupo['modo'];
                $variables[] = $variable;
            }
        }

        return $variables;
    }

    private function unir(array $documentos): array
    {
        $variables = [];

        foreach ($documentos as $documento) {
            foreach ($documento['columnas'] as $columna) {
                $tag = (string) $columna['tag'];
                if (!isset($variables[$tag])) {
                    $variables[$tag] = [
                        'tag'         => $tag,
                        'descripcion' => (string) $columna['descripcion'],
                        'categoria'   => (string) ($columna['categoria'] ?? ''),
                        'fija'        => !empty($columna['fija']),
                        'opciones'    => $columna['opciones'] ?? [],
                        'calculo'     => '',
                        'pos'         => count($variables),
                        'usos'        => [],
                    ];
                }
                if (!empty($columna['calculo']) && $variables[$tag]['calculo'] === '') {
                    $variables[$tag]['calculo'] = (string) $columna['calculo'];
                }
                $variables[$tag]['usos'][] = [
                    'titulo'       => (string) $documento['titulo'],
                    'tipo'         => (string) $documento['tipo'],
                    'id_documento' => (int) $documento['id_documento'],
                ];
            }
        }

        uasort($variables, function (array $a, array $b): int {
            if ($a['fija'] !== $b['fija']) {
                return $a['fija'] ? -1 : 1;
            }

            if ($a['fija']) {
                return $a['pos'] <=> $b['pos'];
            }

            $porCategoria = strcmp($a['categoria'], $b['categoria']);

            return $porCategoria !== 0 ? $porCategoria : strcmp($a['tag'], $b['tag']);
        });

        return array_values($variables);
    }

    private function hojaCargaXml(array $variables): string
    {
        $encabezado = [];
        $anchos = [];

        foreach ($variables as $variable) {
            $texto = $variable['fija'] ? $variable['tag'] . ' *' : $variable['tag'];
            $texto .= $variable['descripcion'] !== '' ? ' (' . $variable['descripcion'] . ')' : '';
            $texto .= "\n" . $this->origen($variable);
            $encabezado[] = [$texto, 1];
            $anchos[] = ['ancho' => 34, 'estilo' => 3];
        }

        return $this->hoja($this->filasXml([$encabezado]), $anchos, true, count($encabezado), $this->validaciones($variables));
    }

    private function validaciones(array $variables): string
    {
        $xml = '';
        $n   = 0;

        foreach ($variables as $i => $variable) {
            $lista = implode(',', $variable['opciones']);
            if ($lista === '' || strlen($lista) > 250) {
                continue;
            }

            $letra = $this->columna($i);
            $xml  .= '<dataValidation type="list" allowBlank="1" showErrorMessage="1" errorTitle="Valor no válido" error="Seleccione un valor de la lista." sqref="' . $letra . '2:' . $letra . '2000"><formula1>"' . $this->texto($lista) . '"</formula1></dataValidation>';
            $n++;
        }

        return $n > 0 ? '<dataValidations count="' . $n . '">' . $xml . '</dataValidations>' : '';
    }

    public function huella(array $variables): string
    {
        $firma = array_map(function (array $variable): string {
            return $variable['ambito'] . ':' . $variable['tag'];
        }, $variables);

        return sha1(implode('|', $firma));
    }

    private function origen(array $variable): string
    {
        if ($variable['fija']) {
            return 'Dato fijo del contratado';
        }

        return implode(', ', array_unique(array_column($variable['usos'], 'titulo')));
    }

    private function hojaDiccionarioXml(array $variables): string
    {
        $filas = [[['Variable', 1], ['Descripción', 1], ['Categoría', 1], ['Tipo de dato', 1]]];

        foreach ($variables as $variable) {
            $filas[] = [[$variable['tag'], 5], [$variable['descripcion'], 5], [$variable['categoria'], 5], [$this->origen($variable), 5]];
        }

        $anchos = [['ancho' => 34, 'estilo' => 0], ['ancho' => 55, 'estilo' => 0], ['ancho' => 22, 'estilo' => 0], ['ancho' => 70, 'estilo' => 0]];

        return $this->hoja($this->filasXml($filas), $anchos, false);
    }

    private function hojaControlXml(array $expediente, array $variables): string
    {
        $filas = [
            [['expediente', 0], [(string) $expediente['id'], 0]],
            [['codigo', 0], [(string) $expediente['codigo'], 0]],
            [['generado', 0], [(string) $expediente['generado'], 0]],
            [['huella', 0], [$this->huella($variables), 0]],
        ];

        foreach ($variables as $variable) {
            $usos = array_map(function (array $uso): string {
                return $uso['tipo'] . ':' . $uso['id_documento'];
            }, $variable['usos']);
            $filas[] = [['variable', 0], [$variable['tag'], 0], [$variable['ambito'], 0], [implode('|', $usos), 0]];
        }

        return $this->hoja($this->filasXml($filas), [], false);
    }
    private function hoja(string $filas, array $anchos, bool $congelar, int $columnasProtegidas = 0, string $validaciones = ''): string
    {
        $cols = '';
        foreach ($anchos as $i => $ancho) {
            $n = $i + 1;
            $cols .= '<col min="' . $n . '" max="' . $n . '" width="' . $ancho['ancho'] . '" style="' . $ancho['estilo'] . '" customWidth="1"/>';
        }

        if ($columnasProtegidas > 0 && count($anchos) < 16384) {
            $cols .= '<col min="' . (count($anchos) + 1) . '" max="16384" width="9" style="3"/>';
        }

        $vista = $congelar
            ? '<sheetViews><sheetView workbookViewId="0"><pane xSplit="1" ySplit="1" topLeftCell="B2" activePane="bottomRight" state="frozen"/></sheetView></sheetViews>'
            : '<sheetViews><sheetView workbookViewId="0"/></sheetViews>';

        $proteccion = '';
        if ($columnasProtegidas > 0) {
            $proteccion = '<sheetProtection sheet="1" objects="1" scenarios="1" formatCells="0" formatColumns="0" formatRows="0" insertRows="0" deleteRows="0" sort="0" autoFilter="0"/>'
                . '<autoFilter ref="A1:' . $this->columna($columnasProtegidas - 1) . '1"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $vista
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . ($cols !== '' ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . $filas . '</sheetData>'
            . $proteccion
            . $validaciones
            . '</worksheet>';
    }

    private function filasXml(array $filas): string
    {
        $xml = '';

        foreach ($filas as $i => $celdas) {
            $n = $i + 1;
            $xml .= '<row r="' . $n . '">';
            foreach ($celdas as $j => $celda) {
                $xml .= '<c r="' . $this->columna($j) . $n . '" s="' . (int) $celda[1] . '" t="inlineStr"><is><t xml:space="preserve">' . $this->texto((string) $celda[0]) . '</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml;
    }

    private function columna(int $indice): string
    {
        $letras = '';
        $indice++;

        while ($indice > 0) {
            $resto = ($indice - 1) % 26;
            $letras = chr(65 + $resto) . $letras;
            $indice = intdiv($indice - 1, 26);
        }

        return $letras;
    }

    private function texto(string $valor): string
    {
        $valor = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $valor);

        return htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypes(int $hojas): string
    {
        $partes = '';
        for ($i = 1; $i <= $hojas; $i++) {
            $partes .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $partes
            . '</Types>';
    }

    private function relacionesRaiz(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function libro(array $partes): string
    {
        $hojas = '';
        foreach ($partes as $i => $parte) {
            $n = $i + 1;
            $estado = $parte[2] === 'visible' ? '' : ' state="' . $parte[2] . '"';
            $hojas .= '<sheet name="' . $this->texto((string) $parte[0]) . '" sheetId="' . $n . '"' . $estado . ' r:id="rId' . $n . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView activeTab="0"/></bookViews>'
            . '<sheets>' . $hojas . '</sheets>'
            . '</workbook>';
    }

    private function relacionesLibro(int $hojas): string
    {
        $xml = '';
        for ($i = 1; $i <= $hojas; $i++) {
            $xml .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $xml .= '<Relationship Id="rId' . ($hojas + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $xml . '</Relationships>';
    }

    private function estilos(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '<font><sz val="10"/><name val="Consolas"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF1F2937"/><name val="Consolas"/></font>'
            . '<font><sz val="9"/><color rgb="FF6B7280"/><name val="Consolas"/></font>'
            . '<font><b/><sz val="12"/><name val="Consolas"/></font>'
            . '<font><b/><sz val="10"/><name val="Consolas"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F6FA"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F3F5"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FF94A3B8"/></left><right style="thin"><color rgb="FF94A3B8"/></right><top style="thin"><color rgb="FF94A3B8"/></top><bottom style="thin"><color rgb="FF94A3B8"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="49" fontId="2" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyProtection="1"><protection locked="0"/></xf>'
            . '<xf numFmtId="49" fontId="3" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="49" fontId="4" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
