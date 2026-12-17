<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Helper;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class PlantillaWordHelper
{
    /** @var XmlSeguroHelper|null */
    private $xml;
    /** @var string */
    private $namespaceWord = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    /** @var string */
    private $patronPartes = '#^word/(document|header\d*|footer\d*)\.xml$#';
    /** @var string */
    private $patronCuerpo = '#^word/document\.xml$#';
    /** @var string */
    private $patronMarcador = '/\{\{\s*([A-Za-z][A-Za-z0-9_]*)\s*\}\}/u';
    /** @var int */
    private $maxParteXml = 52428800;

    /**
     * @return string[]
     */
    private function xml(): XmlSeguroHelper
    {
        if ($this->xml === null) {
            $this->xml = new XmlSeguroHelper();
        }

        return $this->xml;
    }

    public function marcadores(string $ruta): array
    {
        $marcadores = [];
        $this->recorrer($ruta, function (DOMDocument $dom, DOMXPath $xpath) use (&$marcadores): bool {
            foreach ($this->parrafos($xpath) as $parrafo) {
                if (preg_match_all($this->patronMarcador, $this->textoParrafo($parrafo['nodos']), $coincidencias)) {
                    foreach ($coincidencias[1] as $tag) {
                        $marcadores[strtoupper($tag)] = true;
                    }
                }
            }
            return false;
        });

        $lista = array_map('strval', array_keys($marcadores));
        sort($lista);

        return $lista;
    }

    /**
     * @param string[] $textos
     * @return array<string, int>
     */
    public function contar(string $ruta, array $textos): array
    {
        $conteo = array_fill_keys($textos, 0);
        $patron = $this->patron($textos);
        if ($patron === null) {
            return $conteo;
        }

        $this->recorrer($ruta, function (DOMDocument $dom, DOMXPath $xpath) use ($patron, &$conteo): bool {
            foreach ($this->parrafos($xpath) as $parrafo) {
                foreach ($this->coincidencias($patron, $this->textoParrafo($parrafo['nodos'])) as $coincidencia) {
                    $conteo[$this->textoOriginal($coincidencia[0], array_keys($conteo))]++;
                }
            }
            return false;
        });

        return $conteo;
    }

    /**
     * @param array<string, string> $pares
     * @return array<string, int>
     */
    public function aplicar(string $origen, string $destino, array $pares): array
    {
        if (!copy($origen, $destino)) {
            throw new RuntimeException('No se pudo copiar la plantilla Word.');
        }

        $conteo = array_fill_keys(array_keys($pares), 0);
        $patron = $this->patron(array_keys($pares));
        if ($patron === null) {
            return $conteo;
        }

        $this->recorrer($destino, function (DOMDocument $dom, DOMXPath $xpath) use ($patron, $pares, &$conteo): bool {
            $cambio = false;
            foreach ($this->parrafos($xpath) as $parrafo) {
                $nodos        = $parrafo['nodos'];
                $coincidencias = $this->coincidencias($patron, $this->textoParrafo($nodos));
                foreach (array_reverse($coincidencias) as $coincidencia) {
                    $texto = $this->textoOriginal($coincidencia[0], array_keys($pares));
                    $this->reemplazar($nodos, $coincidencia[1], $coincidencia[1] + strlen($coincidencia[0]), '{{' . $pares[$texto] . '}}');
                    $conteo[$texto]++;
                    $cambio = true;
                }
            }
            return $cambio;
        }, true);

        return $conteo;
    }

    /**
     * @param array<string, string> $valores
     * @return array{colocados:int, faltantes:string[]}
     */
    public function rellenar(string $origen, string $destino, array $valores): array
    {
        if (!copy($origen, $destino)) {
            throw new RuntimeException('No se pudo copiar la plantilla Word.');
        }

        $mapa      = [];
        foreach ($valores as $tag => $valor) {
            $mapa[strtoupper((string) $tag)] = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $valor)));
        }

        $colocados = 0;
        $faltantes = [];

        $this->recorrer($destino, function (DOMDocument $dom, DOMXPath $xpath) use ($mapa, &$colocados, &$faltantes): bool {
            $cambio = false;
            foreach ($this->parrafos($xpath) as $parrafo) {
                $nodos = $parrafo['nodos'];
                if (!preg_match_all($this->patronMarcador, $this->textoParrafo($nodos), $encontrados, PREG_OFFSET_CAPTURE)) {
                    continue;
                }

                for ($i = count($encontrados[0]) - 1; $i >= 0; $i--) {
                    $tag = strtoupper($encontrados[1][$i][0]);
                    if (!isset($mapa[$tag]) || $mapa[$tag] === '') {
                        $faltantes[$tag] = true;
                        continue;
                    }

                    $inicio = $encontrados[0][$i][1];
                    $this->reemplazar($nodos, $inicio, $inicio + strlen($encontrados[0][$i][0]), $mapa[$tag]);
                    $colocados++;
                    $cambio = true;
                }
            }

            return $cambio;
        }, true);

        $lista = array_map('strval', array_keys($faltantes));
        sort($lista);

        return ['colocados' => $colocados, 'faltantes' => $lista];
    }

    /**
     * @param array<int, array{original:string, ordinal:int, nuevo:string}> $cambios
     * @return array{aplicados:int, omitidos:int}
     */
    public function corregirTextos(string $origen, string $destino, array $cambios): array
    {
        if (!copy($origen, $destino)) {
            throw new RuntimeException('No se pudo copiar la plantilla Word.');
        }

        $pendientes = [];
        foreach ($cambios as $cambio) {
            $pendientes[(string) $cambio['original']][$cambio['ordinal']] = $cambio['nuevo'];
        }
        $aplicados = 0;

        $this->recorrer($destino, function (DOMDocument $dom, DOMXPath $xpath) use (&$pendientes, &$aplicados): bool {
            $vistos = [];
            $cambio = false;
            foreach ($this->parrafos($xpath, true) as $parrafo) {
                $texto   = $this->textoParrafo($parrafo['nodos']);
                $ordinal = $vistos[$texto] = isset($vistos[$texto]) ? $vistos[$texto] + 1 : 0;
                if (!isset($pendientes[$texto][$ordinal])) {
                    continue;
                }

                $this->corregir($parrafo['elemento'], $parrafo['nodos'], $texto, (string) $pendientes[$texto][$ordinal]);
                unset($pendientes[$texto][$ordinal]);
                $aplicados++;
                $cambio = true;
            }
            return $cambio;
        }, true, $this->patronCuerpo);

        return ['aplicados' => $aplicados, 'omitidos' => count($cambios) - $aplicados];
    }

    /**
     * @param DOMElement[] $nodos
     */
    private function corregir(DOMElement $parrafo, array $nodos, string $original, string $nuevo): void
    {
        if (count($nodos) === 0) {
            if ($nuevo !== '') {
                $this->agregarTexto($parrafo, $nuevo);
            }
            return;
        }

        $largoOriginal = mb_strlen($original);
        $largoNuevo    = mb_strlen($nuevo);
        $prefijo       = 0;
        while ($prefijo < $largoOriginal && $prefijo < $largoNuevo && mb_substr($original, $prefijo, 1) === mb_substr($nuevo, $prefijo, 1)) {
            $prefijo++;
        }
        $sufijo = 0;
        while ($sufijo < $largoOriginal - $prefijo && $sufijo < $largoNuevo - $prefijo
            && mb_substr($original, $largoOriginal - 1 - $sufijo, 1) === mb_substr($nuevo, $largoNuevo - 1 - $sufijo, 1)) {
            $sufijo++;
        }

        $inicio = strlen(mb_substr($original, 0, $prefijo));
        $fin    = strlen($original) - strlen(mb_substr($original, $largoOriginal - $sufijo));
        $this->reemplazar($nodos, $inicio, $fin, mb_substr($nuevo, $prefijo, $largoNuevo - $prefijo - $sufijo));
    }

    private function agregarTexto(DOMElement $parrafo, string $texto): void
    {
        $documento = $parrafo->ownerDocument;
        $corrida   = $documento->createElementNS($this->namespaceWord, 'w:r');
        foreach ($parrafo->getElementsByTagNameNS($this->namespaceWord, 'pPr') as $propiedades) {
            foreach ($propiedades->getElementsByTagNameNS($this->namespaceWord, 'rPr') as $formato) {
                $corrida->appendChild($formato->cloneNode(true));
                break 2;
            }
        }
        $nodo = $documento->createElementNS($this->namespaceWord, 'w:t');
        $nodo->setAttribute('xml:space', 'preserve');
        $nodo->appendChild($documento->createTextNode($texto));
        $corrida->appendChild($nodo);
        $parrafo->appendChild($corrida);
    }

    private function recorrer(string $ruta, callable $accion, bool $escribir = false, string $patronPartes = ''): void
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el documento Word.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $info = $zip->statIndex($i);
                if ($info === false || !preg_match($patronPartes !== '' ? $patronPartes : $this->patronPartes, (string) $info['name'])) {
                    continue;
                }
                if ((int) $info['size'] > $this->maxParteXml) {
                    throw new RuntimeException('El documento Word supera el tamaño permitido.');
                }

                $dom = new DOMDocument();
                if (!$this->xml()->cargar($dom, (string) $zip->getFromIndex($i))) {
                    continue;
                }
                $xpath = new DOMXPath($dom);
                $xpath->registerNamespace('w', $this->namespaceWord);

                if ($accion($dom, $xpath) && $escribir) {
                    $zip->addFromString((string) $info['name'], (string) $dom->saveXML());
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, array{elemento: DOMElement, nodos: DOMElement[]}>
     */
    private function parrafos(DOMXPath $xpath, bool $incluirVacios = false): array
    {
        $parrafos = [];
        foreach ($xpath->query('//w:p') as $parrafo) {
            $nodos = [];
            foreach ($xpath->query('.//w:t', $parrafo) as $nodo) {
                if ($nodo instanceof DOMElement && $this->parrafoDe($nodo) === $parrafo) {
                    $nodos[] = $nodo;
                }
            }
            if ($parrafo instanceof DOMElement && ($incluirVacios || count($nodos) > 0)) {
                $parrafos[] = ['elemento' => $parrafo, 'nodos' => $nodos];
            }
        }

        return $parrafos;
    }

    private function parrafoDe(DOMNode $nodo): ?DOMNode
    {
        for ($padre = $nodo->parentNode; $padre !== null; $padre = $padre->parentNode) {
            if ($padre->localName === 'p' && $padre->namespaceURI === $this->namespaceWord) {
                return $padre;
            }
        }

        return null;
    }

    /**
     * @param DOMElement[] $nodos
     */
    private function textoParrafo(array $nodos): string
    {
        $texto = '';
        foreach ($nodos as $nodo) {
            $texto .= $nodo->textContent;
        }

        return $texto;
    }

    /**
     * @param string[] $textos
     */
    private function patron(array $textos): ?string
    {
        $textos = array_values(array_filter(array_map('strval', $textos), function (string $texto): bool {
            return trim($texto) !== '';
        }));
        if (count($textos) === 0) {
            return null;
        }

        usort($textos, function (string $a, string $b): int {
            return strlen($b) - strlen($a);
        });

        $alternativas = array_map(function (string $texto): string {
            $partes = preg_split('/\s+/u', trim($texto)) ?: [];
            return implode('[\s\x{00A0}]+', array_map(function (string $parte): string {
                return preg_quote($parte, '/');
            }, $partes));
        }, $textos);

        return '/' . implode('|', $alternativas) . '/u';
    }

    /**
     * @return array<int, array{0: string, 1: int}>
     */
    private function coincidencias(string $patron, string $texto): array
    {
        if ($texto === '' || !preg_match_all($patron, $texto, $resultado, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        return $resultado[0];
    }

    /**
     * @param string[] $textos
     */
    private function textoOriginal(string $encontrado, array $textos): string
    {
        $normalizado = (string) preg_replace('/[\s\x{00A0}]+/u', ' ', $encontrado);
        foreach (array_map('strval', $textos) as $texto) {
            if ((string) preg_replace('/\s+/u', ' ', trim($texto)) === $normalizado) {
                return $texto;
            }
        }

        return (string) $textos[0];
    }

    /**
     * @param DOMElement[] $nodos
     */
    private function reemplazar(array $nodos, int $inicio, int $fin, string $reemplazo): void
    {
        if ($inicio === $fin) {
            $this->insertar($nodos, $inicio, $reemplazo);
            return;
        }

        $posicion = 0;
        $puesto   = false;
        foreach ($nodos as $nodo) {
            $valor  = $nodo->textContent;
            $largo  = strlen($valor);
            $desde  = $posicion;
            $hasta  = $posicion + $largo;
            $posicion = $hasta;

            if ($hasta <= $inicio || $desde >= $fin) {
                continue;
            }

            $antes   = $inicio > $desde ? substr($valor, 0, $inicio - $desde) : '';
            $despues = $fin < $hasta ? substr($valor, $fin - $desde) : '';
            $nuevo   = $antes . (!$puesto ? $reemplazo : '') . $despues;
            $puesto  = true;

            $this->fijarTexto($nodo, $nuevo);
        }
    }

    /**
     * @param DOMElement[] $nodos
     */
    private function insertar(array $nodos, int $posicion, string $texto): void
    {
        if ($texto === '') {
            return;
        }

        $desde = 0;
        foreach ($nodos as $indice => $nodo) {
            $valor = $nodo->textContent;
            $hasta = $desde + strlen($valor);
            if ($posicion <= $hasta || $indice === count($nodos) - 1) {
                $corte = max(0, min(strlen($valor), $posicion - $desde));
                $this->fijarTexto($nodo, substr($valor, 0, $corte) . $texto . substr($valor, $corte));
                return;
            }
            $desde = $hasta;
        }
    }

    private function fijarTexto(DOMElement $nodo, string $texto): void
    {
        $nodo->nodeValue = '';
        $nodo->appendChild($nodo->ownerDocument->createTextNode($texto));
        $nodo->setAttribute('xml:space', 'preserve');
    }
}
