<?php

namespace Src\Common\Php\Clases;

require_once dirname(__DIR__, 4) . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use Src\Usuarios\Login\Php\Clases\Usuario;
use Config\Clases\Plantilla;

/**
 * Clase GeneradorPDF - Generación eficiente de PDFs usando DOMPDF
 * 
 * Esta clase proporciona métodos para generar PDFs de manera rápida y eficiente,
 * ideal para envíos masivos donde el rendimiento es crítico.
 * 
 * @package Src\Common\Php\Clases
 */
class GeneradorPDF
{
    private $dompdf;
    private $options;
    private $empresa;
    private $host;

    /**
     * Constructor de la clase GeneradorPDF
     * 
     * @param string $tamanoPapel Tamaño del papel (letter, A4, legal, etc.)
     * @param string $orientacion Orientación del papel (portrait, landscape)
     */
    public function __construct($tamanoPapel = 'letter', $orientacion = 'portrait')
    {
        // Configurar opciones de DOMPDF
        $this->options = new Options();
        $this->options->set('isHtml5ParserEnabled', true);
        $this->options->set('isRemoteEnabled', true);
        $this->options->set('defaultFont', 'Arial');
        $this->options->set('isPhpEnabled', true);
        $this->options->set('chroot', dirname(__DIR__, 4));

        // Crear instancia de DOMPDF
        $this->dompdf = new Dompdf($this->options);
        $this->dompdf->setPaper($tamanoPapel, $orientacion);

        // Obtener datos de la empresa
        $usuario = new Usuario();
        $this->empresa = $usuario->getEmpresa();
        $this->host = Plantilla::getHost();
    }

    /**
     * Genera un PDF a partir de contenido HTML
     * 
     * @param string $html Contenido HTML a convertir
     * @return string Contenido binario del PDF
     */
    public function generarDesdeHTML($html)
    {
        $this->dompdf->loadHtml($html);
        $this->dompdf->render();
        return $this->dompdf->output();
    }

    /**
     * Guarda el PDF en un archivo
     * 
     * @param string $html Contenido HTML a convertir
     * @param string $rutaArchivo Ruta donde guardar el PDF
     * @return bool True si se guardó correctamente
     */
    public function guardarPDF($html, $rutaArchivo)
    {
        $pdfContent = $this->generarDesdeHTML($html);
        return file_put_contents($rutaArchivo, $pdfContent) !== false;
    }

    /**
     * Genera el HTML completo de un documento con encabezado y estilos
     * 
     * @param string $titulo Título del documento
     * @param string $subtitulo Subtítulo o información adicional
     * @param string $contenido Contenido HTML del cuerpo
     * @param string $firmas HTML de las firmas (opcional)
     * @return string HTML completo listo para convertir a PDF
     */
    public function generarDocumentoHTML($titulo, $subtitulo, $contenido, $firmas = '')
    {
        $nombreEmpresa = $this->empresa['nombre'] ?? 'Empresa';
        $nitEmpresa = ($this->empresa['nit'] ?? '') . '-' . ($this->empresa['dv'] ?? '');

        // Convertir logo a base64 para que DOMPDF lo renderice correctamente
        $logoPath = $_SERVER['DOCUMENT_ROOT'] . $this->host . '/assets/images/logo.png';
        $logoBase64 = '';
        if (file_exists($logoPath)) {
            $logoData = file_get_contents($logoPath);
            $logoBase64 = 'data:image/png;base64,' . base64_encode($logoData);
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{$titulo}</title>
    <style>
        @page {
            margin: 15mm 15mm 15mm 15mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #333;
            margin: 0;
            padding: 0;
            line-height: 1.4;
        }
        .header-container {
            background-color: #16a085;
            padding: 20px 25px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        .header-table {
            width: 100%;
        }
        .header-logo {
            width: 70px;
            vertical-align: middle;
        }
        .header-logo img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: white;
            padding: 5px;
        }
        .header-title {
            text-align: center;
            vertical-align: middle;
            color: #ffffff;
        }
        .header-title h1 {
            margin: 0;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header-title .nit {
            font-size: 11px;
            margin-top: 5px;
            opacity: 0.9;
        }
        .document-title {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 6px;
        }
        .document-title h2 {
            margin: 0;
            font-size: 14px;
            color: #16a085;
            text-transform: uppercase;
        }
        .document-title .subtitle {
            font-size: 11px;
            color: #666;
            margin-top: 8px;
        }
        .content {
            margin-bottom: 20px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #ddd;
            padding: 6px 10px;
            text-align: left;
        }
        table.data-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bg-success { background-color: #d4edda; }
        .bg-danger { background-color: #f8d7da; }
        .bg-info { background-color: #cce5ff; }
        .bg-primary { background-color: #16a085; color: #fff; }
        .fw-bold { font-weight: bold; }
        .footer {
            margin-top: 30px;
            padding: 15px;
            font-size: 9px;
            text-align: center;
            color: #888;
            border-top: 1px solid #eee;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="header-container">
        <table class="header-table">
            <tr>
                <td class="header-logo">
                    <img src="{$logoBase64}" alt="Logo">
                </td>
                <td class="header-title">
                    <h1><strong>{$nombreEmpresa}</strong></h1>
                    <div class="nit">NIT {$nitEmpresa}</div>
                </td>
            </tr>
        </table>
    </div>
    
    <div class="document-title">
        <h2>{$titulo}</h2>
        <div class="subtitle">{$subtitulo}</div>
    </div>
    
    <div class="content">
        {$contenido}
    </div>
    
    {$firmas}
    
    <div class="footer">
        <p>Este es un documento generado automáticamente.</p>
        <p>© {$nombreEmpresa} - Todos los derechos reservados</p>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Genera el HTML de un desprendible de nómina
     * 
     * @param array $d Datos del empleado y su liquidación
     * @param object $detalles Instancia de Detalles para obtener discriminados (opcional)
     * @param int $id_nomina ID de la nómina (opcional)
     * @return string HTML del desprendible
     */
    public function generarDesprendibleHTML($d, $detalles = null, $id_nomina = null)
    {
        // Obtener detalles discriminados si se proporcionan los parámetros
        $detalle_horas = [];
        $detalle_libranzas = [];
        $detalle_embargos = [];
        $detalle_sindicatos = [];
        $detalle_otros_dctos = [];
        $detalle_viaticos = [];
        $detalle_otros_dev = [];

        $esRetroactivo = (($d['codigo_nomina'] ?? '') === 'RA');
        $itemsPendientes = [];
        $retencion_pendiente = 0;

        if ($detalles !== null && $id_nomina !== null) {
            $detalle_horas = $detalles->getDetalleHorasExtras($d['id_empleado'], $id_nomina);
            $detalle_libranzas = $detalles->getDetalleLibranzas($d['id_empleado'], $id_nomina);
            $detalle_embargos = $detalles->getDetalleEmbargos($d['id_empleado'], $id_nomina);
            $detalle_sindicatos = $detalles->getDetalleSindicatos($d['id_empleado'], $id_nomina);
            $detalle_otros_dctos = $detalles->getDetalleOtrosDescuentos($d['id_empleado'], $id_nomina);
            $detalle_viaticos = $detalles->getDetalleViaticos($d['id_empleado'], $id_nomina);
            $detalle_otros_dev = $detalles->getDetalleOtrosDevengados($d['id_empleado'], $id_nomina);

            $itemsPendientes = $detalles->getDescuentosPendientesEmpleado($d['id_empleado'], $id_nomina);
            $retencion_pendiente = 0;
            $pendientesPorConcepto = [];
            $pendientesMostrados = [];
            foreach ($itemsPendientes as $ip) {
                $idC = intval($ip['id_concepto']);
                $pendientesPorConcepto[$idC] = $ip;
                if ($idC === 19) {
                    $retencion_pendiente += floatval($ip['valor_pendiente']);
                }
            }
        }

        $valor_licencias = ($d['valor_luto'] ?? 0) + ($d['valor_mp'] ?? 0);

        $lbl_lab = (($d['dias_lab'] ?? 0) > 0) ? 'Salario Laborado (' . $d['dias_lab'] . ' días)' : 'Salario Laborado';
        $lbl_incap = (($d['dias_incapacidad'] ?? 0) > 0) ? 'Incapacidades (' . $d['dias_incapacidad'] . ' días)' : 'Incapacidades';
        $lbl_lic = (($d['dias_licencias'] ?? 0) > 0) ? 'Licencias (' . $d['dias_licencias'] . ' días)' : 'Licencias';
        $lbl_vac = (($d['dias_vacaciones'] ?? 0) > 0) ? 'Vacaciones (' . $d['dias_vacaciones'] . ' días)' : 'Vacaciones';
        $dias_pn = (float) ($d['dias_pn'] ?? 0);
        $lbl_pn = ($dias_pn > 0) ? 'Prima de Navidad (' . $dias_pn . ' días)' : 'Prima de Navidad';
        $lbl_indem = (($d['dias_indemniza'] ?? 0) > 0) ? 'Indemnización por Vacaciones (' . $d['dias_indemniza'] . ' días)' : 'Indemnización por Vacaciones';

        $devengados = [
            $lbl_lab => $d['valor_laborado'] ?? 0,
            'Compensatorio' => $d['val_compensa'] ?? 0,
            $lbl_incap => $d['valor_incap'] ?? 0,
            $lbl_lic => $valor_licencias,
            $lbl_vac => $d['valor_vacacion'] ?? 0,
            'Prima de Vacaciones' => $d['val_prima_vac'] ?? 0,
            'Bonificación Recreación' => $d['val_bon_recrea'] ?? 0,
            'Auxilio de Transporte' => $d['aux_tran'] ?? 0,
            'Auxilio de Alimentación' => $d['aux_alim'] ?? 0,
            'Bonificación Servicios Prestados' => $d['val_bsp'] ?? 0,
            'Gastos de Representación' => $d['g_representa'] ?? 0,
            'Prima de Servicios' => $d['valor_ps'] ?? 0,
            $lbl_pn => $d['valor_pv'] ?? 0,
            'Cesantías' => $d['val_cesantias'] ?? 0,
            'Intereses Cesantías' => $d['val_icesantias'] ?? 0,
            $lbl_indem => $d['val_indemniza'] ?? 0,
        ];

        // Agregar horas extras con su detalle si existe, o valor directo
        $total_horas = !empty($detalle_horas) ? array_sum(array_column($detalle_horas, 'valor')) : floatval($d['horas_ext'] ?? 0);
        if ($total_horas > 0) {
            $devengados['Horas Extras'] = $total_horas;
        }

        // Agregar viáticos con su detalle si existe, o valor directo
        $total_viaticos = !empty($detalle_viaticos) ? array_sum(array_column($detalle_viaticos, 'valor')) : floatval($d['valor_viatico'] ?? 0);
        if ($total_viaticos > 0) {
            $devengados['Viáticos'] = $total_viaticos;
        }

        // Agregar otros devengados con su detalle si existe, o valor directo
        $total_otros_dev = !empty($detalle_otros_dev) ? array_sum(array_column($detalle_otros_dev, 'valor')) : floatval($d['valor_otros'] ?? 0);
        if ($total_otros_dev > 0) {
            $devengados['Otros Devengados'] = $total_otros_dev;
        }

        $deducciones = [
            'Aporte Salud (4%)' => $d['valor_salud'] ?? 0,
            'Aporte Pensión (4%)' => $d['valor_pension'] ?? 0,
            'Pensión Solidaria' => $d['val_psolidaria'] ?? 0,
            'Retención en la Fuente' => $d['val_retencion'] ?? 0,
        ];

        // Agregar conceptos discriminados con fallback a valores acumulados
        $total_libranzas = !empty($detalle_libranzas) ? array_sum(array_column($detalle_libranzas, 'valor')) : floatval($d['valor_libranza'] ?? 0);
        if ($total_libranzas > 0) {
            $deducciones['Libranzas'] = $total_libranzas;
        }

        $total_embargos = !empty($detalle_embargos) ? array_sum(array_column($detalle_embargos, 'valor')) : floatval($d['valor_embargo'] ?? 0);
        if ($total_embargos > 0) {
            $deducciones['Embargos'] = $total_embargos;
        }

        $total_sindicatos = !empty($detalle_sindicatos) ? array_sum(array_column($detalle_sindicatos, 'valor')) : floatval($d['valor_sind'] ?? 0);
        if ($total_sindicatos > 0) {
            $deducciones['Sindicato'] = $total_sindicatos;
        }

        $total_otros = !empty($detalle_otros_dctos) ? array_sum(array_column($detalle_otros_dctos, 'valor')) : floatval($d['valor_dcto'] ?? 0);
        if ($total_otros > 0) {
            $deducciones['Otros Descuentos'] = $total_otros;
        }

        // Filtrar solo los que tienen valor > 0
        $devengados = array_filter($devengados, function ($v) {
            return $v > 0;
        });
        $deducciones = array_filter($deducciones, function ($v) {
            return $v > 0;
        });

        $total_devengado = array_sum($devengados);
        $total_deducciones = array_sum($deducciones);
        $neto_pagar = max(0, $total_devengado - $total_deducciones);

        $sal_base_fmt = number_format($d['sal_base'] ?? 0, 0, ',', '.');
        $total_devengado_fmt = number_format($total_devengado, 0, ',', '.');
        $total_deducciones_fmt = number_format($total_deducciones, 0, ',', '.');
        $neto_pagar_fmt = number_format($neto_pagar, 0, ',', '.');

        $filas_devengados = '';
        foreach ($devengados as $concepto => $valor) {
            $valor_fmt = number_format($valor, 0, ',', '.');
            $filas_devengados .= "<tr><td style='padding: 4px 8px;'>{$concepto}</td><td style='text-align: right; padding: 4px 8px;'>{$valor_fmt}</td></tr>";

            // Si es Horas Extras y tiene detalle, mostrar el desglose
            if ($concepto === 'Horas Extras' && !empty($detalle_horas)) {
                foreach ($detalle_horas as $hora) {
                    $valor_hora_fmt = number_format($hora['valor'], 0, ',', '.');
                    $filas_devengados .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #666;'>• {$hora['tipo']} ({$hora['cantidad']} hrs)</td><td style='text-align: right; padding: 2px 8px; color: #666;'>{$valor_hora_fmt}</td></tr>";
                }
            }

            // Si es Viáticos y tiene detalle, mostrar el desglose
            if ($concepto === 'Viáticos' && !empty($detalle_viaticos)) {
                foreach ($detalle_viaticos as $viatico) {
                    $valor_v_fmt = number_format($viatico['valor'], 0, ',', '.');
                    $filas_devengados .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #666;'>• Res: {$viatico['resolucion']} - Dest: {$viatico['destino']}</td><td style='text-align: right; padding: 2px 8px; color: #666;'>{$valor_v_fmt}</td></tr>";
                }
            }

            // Si es Otros Devengados y tiene detalle, mostrar el desglose
            if ($concepto === 'Otros Devengados' && !empty($detalle_otros_dev)) {
                foreach ($detalle_otros_dev as $otroDev) {
                    $valor_od_fmt = number_format($otroDev['valor'], 0, ',', '.');
                    $filas_devengados .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #666;'>• {$otroDev['tipo']}: {$otroDev['concepto']}</td><td style='text-align: right; padding: 2px 8px; color: #666;'>{$valor_od_fmt}</td></tr>";
                }
            }
        }

        $filas_deducciones = '';
        foreach ($deducciones as $concepto => $valor) {
            $valor_fmt = number_format($valor, 0, ',', '.');
            $filas_deducciones .= "<tr><td style='padding: 4px 8px;'>{$concepto}</td><td style='text-align: right; padding: 4px 8px;'>{$valor_fmt}</td></tr>";

            // Discriminar libranzas
            if ($concepto === 'Libranzas' && !empty($detalle_libranzas)) {
                foreach ($detalle_libranzas as $libranza) {
                    $valor_lib_fmt = number_format($libranza['valor'], 0, ',', '.');
                    $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #666;'>• {$libranza['entidad']}</td><td style='text-align: right; padding: 2px 8px; color: #666;'>{$valor_lib_fmt}</td></tr>";
                }
            }

            // Discriminar embargos
            if ($concepto === 'Embargos' && !empty($detalle_embargos)) {
                foreach ($detalle_embargos as $embargo) {
                    $valor_emb_fmt = number_format($embargo['valor'], 0, ',', '.');
                    $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #666;'>• {$embargo['descripcion']}</td><td style='text-align: right; padding: 2px 8px; color: #666;'>{$valor_emb_fmt}</td></tr>";
                }
            }

            // Discriminar sindicatos
            if ($concepto === 'Sindicato' && !empty($detalle_sindicatos)) {
                foreach ($detalle_sindicatos as $sindicato) {
                    $valor_sind_fmt = number_format($sindicato['valor'], 0, ',', '.');
                    $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #666;'>• {$sindicato['sindicato']}</td><td style='text-align: right; padding: 2px 8px; color: #666;'>{$valor_sind_fmt}</td></tr>";
                }
            }

            // Discriminar retención pendiente si aplica
            if ($concepto === 'Retención en la Fuente' && $retencion_pendiente > 0) {
                $pendientesMostrados[19] = true;
                $ret_pend_fmt = number_format($retencion_pendiente, 0, ',', '.');
                $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #856404; font-weight: bold;'>• Saldo pendiente por retener:</td><td style='text-align: right; padding: 2px 8px; color: #721c24; font-weight: bold;'>$ {$ret_pend_fmt}</td></tr>";
            }

            // Discriminar otros descuentos
            if ($concepto === 'Otros Descuentos' && !empty($detalle_otros_dctos)) {
                foreach ($detalle_otros_dctos as $otro) {
                    $valor_otro_fmt = number_format($otro['valor'], 0, ',', '.');
                    $descripcion = $otro['tipo'];
                    if (!empty($otro['concepto'])) {
                        $descripcion .= ': ' . $otro['concepto'];
                    }
                    $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #666;'>• {$descripcion}</td><td style='text-align: right; padding: 2px 8px; color: #666;'>{$valor_otro_fmt}</td></tr>";

                    // Verificar si este descuento tiene saldo pendiente asociado en retroactivo
                    $concUpper = mb_strtoupper($otro['concepto'] ?? '');
                    $saldo_pend_otro = 0;
                    if (isset($pendientesPorConcepto[3]) && strpos($concUpper, 'ALIMENTAC') !== false) {
                        $saldo_pend_otro = floatval($pendientesPorConcepto[3]['valor_pendiente']);
                        $pendientesMostrados[3] = true;
                    } elseif (isset($pendientesPorConcepto[2]) && strpos($concUpper, 'TRANS') !== false) {
                        $saldo_pend_otro = floatval($pendientesPorConcepto[2]['valor_pendiente']);
                        $pendientesMostrados[2] = true;
                    } elseif (isset($pendientesPorConcepto[5]) && strpos($concUpper, 'BSP') !== false) {
                        $saldo_pend_otro = floatval($pendientesPorConcepto[5]['valor_pendiente']);
                        $pendientesMostrados[5] = true;
                    }

                    if ($saldo_pend_otro > 0) {
                        $saldo_pend_fmt = number_format($saldo_pend_otro, 0, ',', '.');
                        $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 25px; color: #856404; font-weight: bold;'>• Saldo pendiente por descontar:</td><td style='text-align: right; padding: 2px 8px; color: #721c24; font-weight: bold;'>$ {$saldo_pend_fmt}</td></tr>";
                    }
                }
            }
        }

        // Si tiene otros reintegros pendientes pero valor descontado fue 0
        foreach ($itemsPendientes as $ip) {
            $idC = intval($ip['id_concepto']);
            if ($idC !== 19 && empty($pendientesMostrados[$idC]) && floatval($ip['valor_pendiente']) > 0) {
                $nom_concepto_pend = \Src\Nomina\Liquidado\Php\Clases\Detalles::getNombreConceptoPendiente($idC, $ip['nom_concepto_base']);
                $saldo_pend_fmt = number_format($ip['valor_pendiente'], 0, ',', '.');
                if (!isset($deducciones['Otros Descuentos'])) {
                    $filas_deducciones .= "<tr><td style='padding: 4px 8px;'>Otros Descuentos</td><td style='text-align: right; padding: 4px 8px;'>0</td></tr>";
                    $deducciones['Otros Descuentos'] = 0;
                }
                $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #666;'>• {$nom_concepto_pend}</td><td style='text-align: right; padding: 2px 8px; color: #666;'>0</td></tr>";
                $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 25px; color: #856404; font-weight: bold;'>• Saldo pendiente por descontar:</td><td style='text-align: right; padding: 2px 8px; color: #721c24; font-weight: bold;'>$ {$saldo_pend_fmt}</td></tr>";
            }
        }

        // Si tiene retención en la fuente pendiente pero valor descontado fue 0
        if ($retencion_pendiente > 0 && empty($pendientesMostrados[19])) {
            $ret_pend_fmt = number_format($retencion_pendiente, 0, ',', '.');
            $filas_deducciones .= "<tr><td style='padding: 4px 8px;'>Retención en la Fuente</td><td style='text-align: right; padding: 4px 8px;'>$ 0</td></tr>";
            $filas_deducciones .= "<tr style='font-size: 9px;'><td style='padding: 2px 8px 2px 20px; color: #856404; font-weight: bold;'>• Saldo pendiente por retener:</td><td style='text-align: right; padding: 2px 8px; color: #721c24; font-weight: bold;'>$ {$ret_pend_fmt}</td></tr>";
        }

        $tabla_pendientes = '';
        if (!empty($itemsPendientes)) {
            $filas_tabla_pendientes = '';
            $tot_ini = 0;
            $tot_desc = 0;
            $tot_pend = 0;
            foreach ($itemsPendientes as $item) {
                $nom_concepto_pend = \Src\Nomina\Liquidado\Php\Clases\Detalles::getNombreConceptoPendiente($item['id_concepto'], $item['nom_concepto_base']);
                $v_ini = floatval($item['valor_total']);
                $v_pend = floatval($item['valor_pendiente']);
                $v_desc = floatval($item['valor_descontado'] ?? ($v_ini - $v_pend));
                $tot_ini += $v_ini;
                $tot_desc += $v_desc;
                $tot_pend += $v_pend;
                $v_ini_fmt = number_format($v_ini, 0, ',', '.');
                $v_desc_fmt = number_format($v_desc, 0, ',', '.');
                $v_pend_fmt = number_format($v_pend, 0, ',', '.');

                $filas_tabla_pendientes .= "<tr>
                    <td style='padding: 4px 8px;'>{$nom_concepto_pend}</td>
                    <td style='text-align: right; padding: 4px 8px;'>$ {$v_ini_fmt}</td>
                    <td style='text-align: right; padding: 4px 8px;'>$ {$v_desc_fmt}</td>
                    <td style='text-align: right; padding: 4px 8px; font-weight: bold; color: #721c24;'>$ {$v_pend_fmt}</td>
                </tr>";
            }
            $tot_ini_fmt = number_format($tot_ini, 0, ',', '.');
            $tot_desc_fmt = number_format($tot_desc, 0, ',', '.');
            $tot_pend_fmt = number_format($tot_pend, 0, ',', '.');

            $tabla_pendientes = <<<PENDIENTES_HTML
<table class="data-table" style="margin-top: 15px;">
    <thead>
        <tr style="background-color: #fff3cd;">
            <th colspan="4" style="text-align: center; color: #856404;">
                DESCUENTOS Y RETENCIONES PENDIENTES POR APLICAR (RETROACTIVO)
            </th>
        </tr>
        <tr style="background-color: #fcf8e3; font-size: 9px; font-weight: bold;">
            <th style="padding: 4px 8px; width: 40%;">CONCEPTO</th>
            <th style="padding: 4px 8px; text-align: right; width: 20%;">VALOR TOTAL</th>
            <th style="padding: 4px 8px; text-align: right; width: 20%;">VALOR DESCONTADO</th>
            <th style="padding: 4px 8px; text-align: right; width: 20%; color: #856404;">VALOR PENDIENTE</th>
        </tr>
    </thead>
    <tbody>
        {$filas_tabla_pendientes}
        <tr style="background-color: #fff3cd; font-weight: bold; font-size: 10px;">
            <td style="padding: 5px 8px;">TOTAL PENDIENTE POR DESCONTAR</td>
            <td style="text-align: right; padding: 5px 8px;">$ {$tot_ini_fmt}</td>
            <td style="text-align: right; padding: 5px 8px;">$ {$tot_desc_fmt}</td>
            <td style="text-align: right; padding: 5px 8px; color: #721c24;">$ {$tot_pend_fmt}</td>
        </tr>
    </tbody>
</table>
<p style="font-size: 8px; color: #666; margin-top: 3px; margin-bottom: 5px; text-align: justify;">
    * Los valores relacionados corresponden a conceptos de descuento o retención que no pudieron ser aplicados en su totalidad en esta liquidación de retroactivo debido a que superaban el total devengado, garantizando que el neto a pagar no resultara negativo.
</p>
PENDIENTES_HTML;
        }

        return <<<HTML
<!-- Información del Empleado -->
<table class="data-table">
    <tr style="background-color: #f5f5f5;">
        <th colspan="4" style="text-align: center;">INFORMACIÓN DEL EMPLEADO</th>
    </tr>
    <tr>
        <td style="width: 15%; font-weight: bold;">Nombre:</td>
        <td style="width: 35%;">{$d['nombre']}</td>
        <td style="width: 15%; font-weight: bold;">Documento:</td>
        <td style="width: 35%;">{$d['no_documento']}</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">Cargo:</td>
        <td>{$d['descripcion_carg']}</td>
        <td style="font-weight: bold;">Sede:</td>
        <td>{$d['sede']}</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">Salario Base:</td>
        <td>$ {$sal_base_fmt}</td>
        <td style="font-weight: bold;">Días Laborados:</td>
        <td>{$d['dias_lab']}</td>
    </tr>
</table>

<!-- Devengados y Deducciones -->
<table style="width: 100%; border-collapse: collapse;">
    <tr>
        <td style="width: 50%; vertical-align: top; padding: 0;">
            <table class="data-table">
                <tr class="bg-success">
                    <th colspan="2" style="text-align: center;">DEVENGADOS</th>
                </tr>
                {$filas_devengados}
                <tr class="bg-success fw-bold">
                    <td style="padding: 6px 8px;">TOTAL DEVENGADO</td>
                    <td style="text-align: right; padding: 6px 8px;">$ {$total_devengado_fmt}</td>
                </tr>
            </table>
        </td>
        <td style="width: 50%; vertical-align: top; padding: 0;">
            <table class="data-table">
                <tr class="bg-danger">
                    <th colspan="2" style="text-align: center;">DEDUCCIONES</th>
                </tr>
                {$filas_deducciones}
                <tr class="bg-danger fw-bold">
                    <td style="padding: 6px 8px;">TOTAL DEDUCCIONES</td>
                    <td style="text-align: right; padding: 6px 8px;">$ {$total_deducciones_fmt}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<!-- Neto a Pagar -->
<table class="data-table" style="margin-top: 15px;">
    <tr class="bg-info">
        <td style="padding: 10px; font-size: 13px; font-weight: bold; text-align: center; width: 70%;">NETO A PAGAR</td>
        <td style="padding: 10px; font-size: 13px; font-weight: bold; text-align: right; width: 30%;">$ {$neto_pagar_fmt}</td>
    </tr>
</table>

{$tabla_pendientes}

<p style="font-size: 9px; text-align: center; margin-top: 15px; color: #666;">
    Este desprendible es un documento informativo. Para cualquier aclaración, dirigirse al área de Recursos Humanos.
</p>
HTML;
    }

    /**
     * Genera PDF de desprendible de nómina completo
     * 
     * @param array $datosEmpleado Datos del empleado
     * @param string $titulo Título del documento
     * @param string $subtitulo Subtítulo
     * @param string $firmas HTML de firmas (opcional)
     * @param object $detalles Instancia de Detalles para obtener discriminados (opcional)
     * @param int $id_nomina ID de la nómina (opcional)
     * @return string Contenido binario del PDF
     */
    public function generarDesprendiblePDF($datosEmpleado, $titulo, $subtitulo, $firmas = '', $detalles = null, $id_nomina = null)
    {
        $contenido = $this->generarDesprendibleHTML($datosEmpleado, $detalles, $id_nomina);
        $html = $this->generarDocumentoHTML($titulo, $subtitulo, $contenido, $firmas);
        return $this->generarDesdeHTML($html);
    }

    /**
     * Genera PDFs masivos de desprendibles (optimizado para envío masivo)
     * 
     * @param array $empleados Array de datos de empleados
     * @param string $titulo Título del documento
     * @param string $subtitulo Subtítulo
     * @param callable $callback Función callback para cada PDF generado: function($pdfContent, $empleado)
     * @return array Estadísticas del proceso
     */
    public function generarDesprendiblesMasivo($empleados, $titulo, $subtitulo, $callback = null)
    {
        $stats = ['total' => (is_array($empleados) || $empleados instanceof \Countable) ? count($empleados) : 0, 'exitosos' => 0, 'fallidos' => 0, 'errores' => []];

        foreach ($empleados as $empleado) {
            try {
                // Generar nuevo DOMPDF para cada documento (evita acumulación de memoria)
                $this->dompdf = new Dompdf($this->options);
                $this->dompdf->setPaper('letter', 'portrait');

                $pdfContent = $this->generarDesprendiblePDF($empleado, $titulo, $subtitulo);

                if ($callback && is_callable($callback)) {
                    $callback($pdfContent, $empleado);
                }

                $stats['exitosos']++;
            } catch (\Exception $e) {
                $stats['fallidos']++;
                $stats['errores'][] = [
                    'empleado' => $empleado['nombre'] ?? 'Desconocido',
                    'error' => $e->getMessage()
                ];
            }
        }

        return $stats;
    }
}
