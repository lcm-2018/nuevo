<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Helper;

use DOMDocument;
use RuntimeException;

class XmlSeguroHelper
{
    public function cargar(DOMDocument $dom, string $xml): bool
    {
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $xml)) {
            throw new RuntimeException('El documento contiene declaraciones XML no permitidas.');
        }

        $anterior = null;
        if (PHP_VERSION_ID < 80000 && function_exists('libxml_disable_entity_loader')) {
            $anterior = libxml_disable_entity_loader(true);
        }

        try {
            return (bool) @$dom->loadXML($xml, LIBXML_NONET);
        } finally {
            if ($anterior !== null) {
                libxml_disable_entity_loader($anterior);
            }
        }
    }
}
