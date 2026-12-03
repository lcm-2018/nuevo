<?php

use Src\Common\Php\Clases\Imprimir;
use Src\Common\Php\Clases\Reportes as CReportes;
use Src\Common\Php\Clases\Valores;
use Src\Nomina\Liquidacion\Php\Clases\Nomina;
use Src\Nomina\Liquidado\Php\Clases\Detalles;
use Src\Usuarios\Login\Php\Clases\Usuario;

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../../../index.php");
    exit();
}

include_once '../../../../../config/autoloader.php';

// Obtener parámetros: id, tipo (E=Excel, P=PDF), id_concepto
$id_nomina = isset($_POST['id']) ? intval($_POST['id']) : exit('ID de nómina no proporcionado');
$tipo = isset($_POST['tipo']) ? strtoupper($_POST['tipo']) : 'P'; // Por defecto PDF
$id_concepto = isset($_POST['id_concepto']) ? intval($_POST['id_concepto']) : exit('ID de concepto no proporcionado');

// Validar tipo
if (!in_array($tipo, ['E', 'P'])) {
    exit('Tipo de reporte no válido. Use E para Excel o P para PDF');
}

// Obtener información de la nómina
$nomina = Nomina::getRegistro($id_nomina);
if (empty($nomina) || $nomina['id_nomina'] == 0) {
    exit('Nómina no encontrada');
}

$mes = mb_strtoupper(Valores::NombreMes($nomina['mes']));
$usuario = new Usuario();
$empresa = $usuario->getEmpresa();
$esRA = (isset($nomina['tipo']) && strtoupper(trim($nomina['tipo'])) === 'RA');

// Obtener nombre del concepto
if ($id_concepto == 90) {
    $nombreConcepto = 'CONSOLIDADO';
} else {
    $nombreConcepto = Detalles::getNombreConcepto($id_concepto);
}

// Obtener datos del reporte según el concepto
$detallesObj = new Detalles();

// Determinar el tipo de reporte y las columnas según el concepto
$columnas = [];
$datos = [];
$columnaExtra = '';
$nombreConceptoNorm = mb_strtoupper(trim($nombreConcepto));
$esOtrosDevengados = mb_stripos($nombreConceptoNorm, 'OTROS DEVENGADOS') !== false;

// Mapeo de conceptos según tabla nom_conceptos_liquidacion:
// 1=SUELDO BÁSICO, 2=AUXILIO DE TRANSPORTE, 3=AUXILIO DE ALIMENTACIÓN, 4=HORAS EXTRA,
// 5=BONIFICACIÓN POR SERVICIOS PRESTADOS, 6=VACACIONES, 7=PRIMA DE VACACIONES,
// 8=BONIFICACIÓN DE RECREACIÓN, 9=INCAPACIDAD, 10=LICENCIA REMUNERADA,
// 11=GASTOS DE REPRESENTACIÓN, 12=INDEMNIZACIÓN POR VACACIONES, 13=APORTE A SALUD,
// 14=APORTE A PENSIÓN, 15=APORTE A SOLIDARIDAD PENSIONAL, 16=LIBRANZA, 17=EMBARGO,
// 18=SINDICATO, 19=RETENCIÓN EN LA FUENTE, 20=NETO, 21=APORTE ARL, 22=CESANTÍAS,
// 23=INTERESES CESANTÍAS, 90=CONSOLIDADO
if ($esOtrosDevengados) {
    $datos = $detallesObj->getDatosReporteOtrosDevengados($id_nomina);
    $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'TIPO DEVENGADO', 'DESCRIPCIÓN', 'VALOR'];
    $columnaExtra = 'otros_devengados';
} else
    switch ($id_concepto) {
        case 1: // SUELDO BÁSICO
        case 2: // AUXILIO DE TRANSPORTE
        case 3: // AUXILIO DE ALIMENTACIÓN
        case 5: // BONIFICACIÓN POR SERVICIOS PRESTADOS
        case 11: // GASTOS DE REPRESENTACIÓN
        case 15: // APORTE A SOLIDARIDAD PENSIONAL
            // Conceptos generales con DOCUMENTO, NOMBRE, DIAS, VALOR
            $datos = $detallesObj->getDatosReporteGeneral($id_nomina, getColumnaPorConcepto($id_concepto), getTablaPorConcepto($id_concepto));
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'VALOR'];
            $columnaExtra = 'general';
            break;

        case 4: // HORAS EXTRA
            $datosOriginales = $detallesObj->getDatosReporteHorasExtras($id_nomina);
            if (empty($datosOriginales)) {
                // Fallback para nóminas retroactivas o nóminas donde las horas extras están en nom_liq_dlab_auxt
                $datos = $detallesObj->getDatosReporteGeneral($id_nomina, 'horas_ext', 'nom_liq_dlab_auxt');
                $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'VALOR'];
                $columnaExtra = 'general';
                break;
            }
            $empleados = [];
            $tiposHora = [];

            foreach ($datosOriginales as $row) {
                $doc = $row['documento'];
                $tipoHora = mb_strtoupper(trim($row['tipo_hora']));

                if (!isset($empleados[$doc])) {
                    $empleados[$doc] = [
                        'DOCUMENTO' => $row['documento'],
                        'NOMBRE' => $row['nombre'],
                        'DIAS' => $row['dias'],
                        'TOTAL VALOR' => 0
                    ];
                }

                if (!in_array($tipoHora, $tiposHora)) {
                    $tiposHora[] = $tipoHora;
                }

                $colCant = $tipoHora . ' CANT.';
                $colVal = $tipoHora . ' VALOR';

                if (!isset($empleados[$doc][$colCant])) {
                    $empleados[$doc][$colCant] = 0;
                    $empleados[$doc][$colVal] = 0;
                }

                $empleados[$doc][$colCant] += floatval($row['cantidad']);
                $empleados[$doc][$colVal] += floatval($row['valor']);
                $empleados[$doc]['TOTAL VALOR'] += floatval($row['valor']);
            }

            sort($tiposHora);

            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS'];
            foreach ($tiposHora as $th) {
                $columnas[] = $th . ' CANT.';
                $columnas[] = $th . ' VALOR';
            }
            $columnas[] = 'TOTAL VALOR';

            $datos = [];
            foreach ($empleados as $doc => $emp) {
                $row = [
                    'documento' => $emp['DOCUMENTO'],
                    'nombre' => $emp['NOMBRE'],
                    'dias' => $emp['DIAS'],
                    'valor' => $emp['TOTAL VALOR'], // Para que el total general funcione
                    'TOTAL VALOR' => $emp['TOTAL VALOR'],
                ];
                foreach ($tiposHora as $th) {
                    $row[$th . ' CANT.'] = $emp[$th . ' CANT.'] ?? 0;
                    $row[$th . ' VALOR'] = $emp[$th . ' VALOR'] ?? 0;
                }
                $datos[] = $row;
            }

            $columnaExtra = 'horas_extras_horizontal';
            break;

        case 10: // LICENCIA REMUNERADA (Luto, Maternidad, Paternidad)
            $datos = $detallesObj->getDatosReporteLicenciasRemuneradas($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'TIPO LICENCIA', 'PAGO EMPRESA', 'PAGO EPS', 'NOM. EPS', 'VALOR'];
            $columnaExtra = 'licencias';
            break;

        case 6: // VACACIONES
            $datos = $detallesObj->getDatosReporteVacaciones($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS INACTIVOS', 'VALOR'];
            $columnaExtra = 'vacaciones';
            break;

        case 7: // PRIMA DE VACACIONES
            $datos = $detallesObj->getDatosReporteVacaciones($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS HABILES', 'PRIMA VAC.'];
            $columnaExtra = 'prima_vacaciones';
            break;

        case 8: // BONIFICACIÓN DE RECREACIÓN
            $datos = $detallesObj->getDatosReporteVacaciones($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS BR', 'BON. RECREACIÓN'];
            $columnaExtra = 'bon_recreacion';
            break;

        case 9: // INCAPACIDAD
            $datos = $detallesObj->getDatosReporteIncapacidades($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'TIPO INCAPACIDAD', 'PAGO EMPRESA', 'PAGO EPS', 'NOM. EPS', 'PAGO ARL', 'NOM. ARL', 'VALOR'];
            $columnaExtra = 'incapacidades';
            break;

        case 12: // INDEMNIZACIÓN POR VACACIONES
            $datos = $detallesObj->getDatosReporteIndemnizacionVac($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'VALOR'];
            $columnaExtra = 'general';
            break;

        case 13: // APORTE A SALUD
            $datos = $detallesObj->getDatosReporteSeguridadSocial($id_nomina, 'salud');
            $columnas = ['DOCUMENTO', 'NOMBRE', 'NOM. EPS', 'NIT EPS', 'DIAS', 'VALOR'];
            $columnaExtra = 'seg_social';
            break;

        case 14: // APORTE A PENSIÓN
            $datos = $detallesObj->getDatosReporteSeguridadSocial($id_nomina, 'pension');
            $columnas = ['DOCUMENTO', 'NOMBRE', 'NOM. AFP', 'NIT AFP', 'DIAS', 'VALOR'];
            $columnaExtra = 'seg_social';
            break;

        case 16: // LIBRANZA
            $datos = $detallesObj->getDatosReporteLibranzas($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'BANCO', 'VALOR'];
            $columnaExtra = 'libranzas';
            break;

        case 17: // EMBARGO
            $datos = $detallesObj->getDatosReporteEmbargos($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'JUZGADO', 'VALOR'];
            $columnaExtra = 'embargos';
            break;

        case 18: // SINDICATO
            $datos = $detallesObj->getDatosReporteSindicatos($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'SINDICATO', 'VALOR'];
            $columnaExtra = 'sindicatos';
            break;

        case 19: // RETENCIÓN EN LA FUENTE
            $datos = $detallesObj->getDatosReporteRetencion($id_nomina);
            if ($esRA) {
                $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'BASE RETENCIÓN', 'VALOR DESCONTADO', 'VALOR PENDIENTE'];
            } else {
                $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'BASE RETENCIÓN', 'VALOR'];
            }
            $columnaExtra = 'retencion';
            break;

        case 20: // NETO
            $datos = $detallesObj->getDatosReporteConcepto($id_nomina, $id_concepto);
            $columnas = ['DOCUMENTO', 'MUNICIPIO', 'NOMBRE', 'BANCO', 'COD_BANCO', 'TIPO', 'CUENTA', 'DIAS LIQUIDADO', 'VALOR'];
            $columnaExtra = 'netos';
            break;

        case 90: // CONSOLIDADO
            $datos = $detallesObj->getDatosReporteConsolidado($id_nomina);
            $columnas = ['CONCEPTO', 'DEVENGADO', 'DEDUCIDO', 'PATRONAL'];
            $columnaExtra = 'consolidado';
            break;

        case 21: // APORTE ARL (RIESGO LABORAL)
            $datos = $detallesObj->getDatosReporteSeguridadSocial($id_nomina, 'arl');
            $columnas = ['DOCUMENTO', 'NOMBRE', 'NOM. ARL', 'NIT ARL', 'DIAS', 'VALOR'];
            $columnaExtra = 'seg_social';
            break;

        case 22: // CESANTÍAS
            $datos = $detallesObj->getDatosReporteCesantias($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'NOM. CESANTIAS', 'NIT CESANTIAS', 'DIAS', 'VALOR'];
            $columnaExtra = 'cesantias';
            break;

        case 23: // INTERESES CESANTÍAS
            $datos = $detallesObj->getDatosReporteCesantias($id_nomina);
            $columnas = ['DOCUMENTO', 'NOMBRE', 'NOM. CESANTIAS', 'NIT CESANTIAS', 'DIAS', 'INT. CESANTÍAS'];
            $columnaExtra = 'int_cesantias';
            break;

        case 24: // PRIMA DE SERVICIOS
            $datos = $detallesObj->getDatosReporteGeneral($id_nomina, 'val_liq_ps', 'nom_liq_prima', "AND `t`.`estado` = 1");
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'VALOR'];
            $columnaExtra = 'general';
            break;

        case 25: // PRIMA DE NAVIDAD
            $datos = $detallesObj->getDatosReporteGeneral($id_nomina, 'val_liq_pv', 'nom_liq_prima_nav', "AND `t`.`estado` = 1", 'cant_dias');
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'VALOR'];
            $columnaExtra = 'general';
            break;

        default:
            // Conceptos no mapeados - usar estructura básica
            $datos = [];
            $columnas = ['DOCUMENTO', 'NOMBRE', 'DIAS', 'VALOR'];
            $columnaExtra = 'general';
            break;
    }

// Funciones auxiliares para conceptos generales
function getColumnaPorConcepto($id)
{
    $mapeo = [
        1 => 'val_liq_dias',      // SUELDO BÁSICO
        2 => 'val_liq_auxt',       // AUXILIO DE TRANSPORTE
        3 => 'aux_alim',           // AUXILIO DE ALIMENTACIÓN
        5 => 'val_bsp',            // BSP (nom_liq_bsp)
        11 => 'g_representa',      // GASTOS DE REPRESENTACIÓN
        15 => 'aporte_solidaridad_pensional', // SOLIDARIDAD PENSIONAL
        24 => 'val_liq_ps',        // PRIMA DE SERVICIOS
        25 => 'val_liq_pv',        // PRIMA DE NAVIDAD
    ];
    return $mapeo[$id] ?? 'valor';
}

function getTablaPorConcepto($id)
{
    $mapeo = [
        1 => 'nom_liq_dlab_auxt',   // SUELDO BÁSICO
        2 => 'nom_liq_dlab_auxt',   // AUXILIO DE TRANSPORTE
        3 => 'nom_liq_dlab_auxt',   // AUXILIO DE ALIMENTACIÓN
        5 => 'nom_liq_bsp',         // BSP
        11 => 'nom_liq_dlab_auxt',  // GASTOS DE REPRESENTACIÓN
        15 => 'nom_liq_segsocial_empdo', // SOLIDARIDAD PENSIONAL
        24 => 'nom_liq_prima',      // PRIMA DE SERVICIOS
        25 => 'nom_liq_prima_nav',  // PRIMA DE NAVIDAD
    ];
    return $mapeo[$id] ?? 'nom_liq_dlab_auxt';
}

if (empty($datos)) {
    exit('No se encontraron datos para este concepto en la nómina');
}

// Calcular total
$total = 0;
$totalPendiente = 0;
$totalDevengado = 0;
$totalDeducido = 0;
$totalPatronal = 0;
foreach ($datos as $d) {
    if ($columnaExtra === 'consolidado') {
        // Devengado: sumar de todas las filas (las filas de concepto son es_grupo=false)
        $totalDevengado += floatval($d['devengado'] ?? 0);
        // Deducido y patronal: sumar sólo de cabeceras de grupo (es_grupo=true)
        if ($d['es_grupo'] ?? false) {
            $totalDeducido += floatval($d['deducido'] ?? 0);
            $totalPatronal += floatval($d['patronal'] ?? 0);
        }
    } else {
        $total += floatval($d['valor'] ?? 0);
        $totalPendiente += floatval($d['valor_pendiente'] ?? 0);
    }
}

// Función para obtener el valor de una celda según el tipo de columna extra
function getCeldaValor($d, $campo, $columnaExtra)
{
    switch ($campo) {
        case 'DOCUMENTO':
            return $d['documento'] ?? '';
        case 'MUNICIPIO':
            return $d['municipio'] ?? '';
        case 'NOMBRE':
            return $d['nombre'] ?? '';
        case 'BANCO':
            return $d['banco'] ?? '';
        case 'COD_BANCO':
            return $d['cod_banco'] ?? '';
        case 'TIPO':
            return isset($d['tipo_cta']) ? ($d['tipo_cta'] == 1 ? 'AHORROS' : 'CORRIENTE') : '';
        case 'CUENTA':
            return $d['cuenta'] ?? '';
        case 'DIAS LIQUIDADO':
        case 'DIAS':
            return $d['dias'] ?? $d['dias_liquidado'] ?? 0;
        case 'DIAS INACTIVOS':
            return $d['diasi'] ?? 0;
        case 'DIAS HABILES':
            return $d['diash'] ?? 0;
        case 'DIAS BR':
            return $d['diasbr'] ?? 2;
        case 'VALOR':
            return $d['valor'] ?? 0;
        case 'TIPO HORA':
            return $d['tipo_hora'] ?? '';
        case 'CANTIDAD':
            return $d['cantidad'] ?? 0;
        case 'BASE RETENCIÓN':
            return $d['base_retencion'] ?? 0;
        case 'JUZGADO':
            return $d['juzgado'] ?? '';
        case 'SINDICATO':
            return $d['sindicato'] ?? '';
        case 'PRIMA VAC.':
            return $d['prima_vac'] ?? 0;
        case 'BON. RECREACIÓN':
            return $d['bon_recrea'] ?? 0;
        case 'TIPO INCAPACIDAD':
            return $d['tipo_incapacidad'] ?? '';
        case 'TIPO LICENCIA':
            return $d['tipo_licencia'] ?? '';
        case 'TIPO DEVENGADO':
            return $d['tipo_devengado'] ?? '';
        case 'DESCRIPCIÓN':
            return $d['descripcion'] ?? '';
        case 'CONCEPTO':
            return $d['concepto'] ?? '';
        case 'DEVENGADO':
            return $d['devengado'] ?? 0;
        case 'DEDUCIDO':
            return $d['deducido'] ?? 0;
        case 'PATRONAL':
            return $d['patronal'] ?? 0;
        case 'PAGO EMPRESA':
            return $d['pago_empresa'] ?? 0;
        case 'PAGO EPS':
            return $d['pago_eps'] ?? 0;
        case 'PAGO ARL':
            return $d['pago_arl'] ?? 0;
        case 'NOM. EPS':
            return $d['nom_eps'] ?? $d['nom_fondo'] ?? 'N/A';
        case 'NOM. AFP':
        case 'NOM. ARL':
            return $d['nom_arl'] ?? $d['nom_fondo'] ?? 'N/A';
        case 'NOM. CESANTIAS':
            return $d['nom_fondo'] ?? 'N/A';
        case 'NIT EPS':
        case 'NIT AFP':
        case 'NIT ARL':
        case 'NIT CESANTIAS':
            return $d['nit_fondo'] ?? 'N/A';
        case 'INT. CESANTÍAS':
            return $d['valor_intereses'] ?? 0;
        case 'VALOR DESCONTADO':
            return $d['valor_descontado'] ?? $d['valor'] ?? 0;
        case 'VALOR PENDIENTE':
            return $d['valor_pendiente'] ?? 0;
        default:
            return isset($d[$campo]) ? $d[$campo] : '';
    }
}

// Función para formatear valor según el tipo de campo
function formatearCelda($valor, $campo)
{
    $camposNumericos = ['VALOR', 'VALOR DESCONTADO', 'VALOR PENDIENTE', 'BASE RETENCIÓN', 'PRIMA VAC.', 'BON. RECREACIÓN', 'DEVENGADO', 'DEDUCIDO', 'PATRONAL', 'INT. CESANTÍAS', 'TOTAL VALOR', 'PAGO EMPRESA', 'PAGO EPS', 'PAGO ARL'];
    $camposCentrados = ['DIAS LIQUIDADO', 'DIAS', 'DIAS INACTIVOS', 'DIAS HABILES', 'DIAS BR', 'CANTIDAD', 'COD_BANCO', 'TIPO'];

    if (in_array($campo, $camposNumericos) || strpos($campo, ' VALOR') !== false) {
        return '$ ' . number_format(floatval($valor), 2, ',', '.');
    }
    return $valor;
}

$numColumnas = is_countable($columnas) ? count($columnas) : 0;

// Si es tipo Excel, generar archivo Excel
if ($tipo == 'E') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreConcepto . '_Nomina_' . $id_nomina . '_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    echo "<html xmlns:x=\"urn:schemas-microsoft-com:office:excel\">";
    echo "<head>";
    echo "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=UTF-8\">";
    echo "</head>";
    echo "<body>";

    // Encabezado
    echo "<table border='1'>";
    echo "<tr><td colspan='{$numColumnas}' style='text-align: center; font-weight: bold; font-size: 14px;'>" . mb_strtoupper($empresa['nombre']) . "</td></tr>";
    echo "<tr><td colspan='{$numColumnas}' style='text-align: center; font-weight: bold;'>REPORTE DE " . mb_strtoupper($nombreConcepto) . "</td></tr>";
    echo "<tr><td colspan='{$numColumnas}' style='text-align: center;'>NÓMINA No. {$id_nomina} - MES: {$mes} - VIGENCIA: {$nomina['vigencia']}</td></tr>";
    echo "<tr><td colspan='{$numColumnas}'>&nbsp;</td></tr>";

    // Total por concepto (diferente para consolidado)
    if ($columnaExtra === 'consolidado') {
        echo "<tr style='background-color: #d0d0d0; font-weight: bold;'>";
        echo "<td style='text-align: left; padding: 5px;'>RESUMEN CONSOLIDADO</td>";
        echo "<td style='text-align: right; padding: 5px;'>$ " . number_format($totalDevengado, 0, ',', '.') . "</td>";
        echo "<td style='text-align: right; padding: 5px;'>$ " . number_format($totalDeducido, 0, ',', '.') . "</td>";
        echo "<td style='text-align: right; padding: 5px;'>$ " . number_format($totalPatronal, 0, ',', '.') . "</td>";
        echo "</tr>";
    } elseif ($columnaExtra === 'retencion' && $esRA) {
        echo "<tr style='background-color: #d0d0d0; font-weight: bold;'>";
        echo "<td colspan='" . ($numColumnas - 2) . "' style='text-align: left; padding: 5px;'>TOTALES RETENCIÓN</td>";
        echo "<td style='text-align: right; padding: 5px;'>$ " . number_format($total, 0, ',', '.') . "</td>";
        echo "<td style='text-align: right; padding: 5px; color: #721c24;'>$ " . number_format($totalPendiente, 0, ',', '.') . "</td>";
        echo "</tr>";
    } else {
        echo "<tr style='background-color: #d0d0d0; font-weight: bold;'>";
        echo "<td colspan='" . ($numColumnas - 1) . "' style='text-align: left; padding: 5px;'>TOTAL POR CONCEPTO</td>";
        echo "<td style='text-align: right; padding: 5px;'>$ " . number_format($total, 0, ',', '.') . "</td>";
        echo "</tr>";
    }

    // Encabezados de columnas
    if ($columnaExtra === 'horas_extras_horizontal') {
        echo "<tr style='background-color: #e0e0e0; font-weight: bold;'>";
        echo "<td rowspan='2' style='text-align: center; vertical-align: middle;'>DOCUMENTO</td>";
        echo "<td rowspan='2' style='text-align: center; vertical-align: middle;'>NOMBRE</td>";
        echo "<td rowspan='2' style='text-align: center; vertical-align: middle;'>DIAS</td>";
        $tipos = [];
        foreach ($columnas as $col) {
            if (strpos($col, ' CANT.') !== false) {
                $tipos[] = str_replace(' CANT.', '', $col);
            }
        }
        foreach ($tipos as $th) {
            echo "<td colspan='2' style='text-align: center;'>{$th}</td>";
        }
        echo "<td rowspan='2' style='text-align: center; vertical-align: middle;'>TOTAL VALOR</td>";
        echo "</tr>";
        echo "<tr style='background-color: #e0e0e0; font-weight: bold;'>";
        foreach ($tipos as $th) {
            echo "<td style='text-align: center;'>CANT.</td>";
            echo "<td style='text-align: right;'>VALOR</td>";
        }
        echo "</tr>";
    } else {
        echo "<tr style='background-color: #e0e0e0; font-weight: bold;'>";
        foreach ($columnas as $col) {
            $align = in_array($col, ['VALOR', 'VALOR DESCONTADO', 'VALOR PENDIENTE', 'BASE RETENCIÓN', 'PRIMA VAC.', 'BON. RECREACIÓN', 'DEVENGADO', 'DEDUCIDO', 'PATRONAL', 'TOTAL VALOR', 'PAGO EMPRESA', 'PAGO EPS', 'PAGO ARL']) ? 'right' : 'left';
            if (strpos($col, ' VALOR') !== false)
                $align = 'right';
            if (in_array($col, ['DIAS LIQUIDADO', 'DIAS', 'CANTIDAD', 'COD_BANCO', 'TIPO']) || strpos($col, ' CANT.') !== false)
                $align = 'center';
            echo "<td style='text-align: {$align};'>{$col}</td>";
        }
        echo "</tr>";
    }

    // Datos
    // Columnas que deben forzarse como texto en Excel (evitar conversión numérica)
    // Se usa x:str para indicarle a Excel que el valor es texto plano.
    // Esto preserva ceros a la izquierda y evita la notación científica en números largos.
    $columnasTextoForzado = ['COD_BANCO', 'CUENTA'];
    foreach ($datos as $d) {
        $esGrupo = $d['es_grupo'] ?? false;
        $bgColor = ($columnaExtra === 'consolidado' && $esGrupo) ? "background-color: #f0f0f0; font-weight: bold;" : "";
        echo "<tr style='{$bgColor}'>";
        foreach ($columnas as $col) {
            $valor = getCeldaValor($d, $col, $columnaExtra);
            $valorFormateado = formatearCelda($valor, $col);
            $align = in_array($col, ['VALOR', 'VALOR DESCONTADO', 'VALOR PENDIENTE', 'BASE RETENCIÓN', 'PRIMA VAC.', 'BON. RECREACIÓN', 'DEVENGADO', 'DEDUCIDO', 'PATRONAL', 'TOTAL VALOR', 'PAGO EMPRESA', 'PAGO EPS', 'PAGO ARL']) ? 'right' : 'left';
            if (strpos($col, ' VALOR') !== false)
                $align = 'right';
            if (in_array($col, ['DIAS LIQUIDADO', 'DIAS', 'CANTIDAD', 'COD_BANCO', 'TIPO']) || strpos($col, ' CANT.') !== false) {
                $align = 'center';
            }
            if (in_array($col, $columnasTextoForzado)) {
                // x:str fuerza a Excel a tratar la celda como texto (preserva ceros iniciales y números largos)
                $valorEscapado = htmlspecialchars((string) $valorFormateado, ENT_QUOTES, 'UTF-8');
                echo "<td x:str=\"{$valorEscapado}\" style='text-align: {$align}; mso-number-format:\"@\";'>{$valorEscapado}</td>";
            } else {
                echo "<td style='text-align: {$align};'>{$valorFormateado}</td>";
            }
        }
        echo "</tr>";
    }

    echo "</table>";
    echo "</body></html>";
    exit();
}

// Si es tipo PDF, generar PDF
$html = '';

// Total por concepto (diferente para consolidado)
if ($columnaExtra === 'consolidado') {
    $html .= "<table style='width: 100%; border-collapse: collapse; margin-bottom: 10px;' border='1'>";
    $html .= "<tr style='background-color: #d0d0d0;'>";
    $html .= "<th style='text-align: left; padding: 8px; font-size: 11px; font-weight: bold;'>RESUMEN CONSOLIDADO</th>";
    $html .= "<th style='text-align: right; padding: 8px; font-size: 11px; font-weight: bold;'>$ " . number_format($totalDevengado, 0, ',', '.') . "</th>";
    $html .= "<th style='text-align: right; padding: 8px; font-size: 11px; font-weight: bold;'>$ " . number_format($totalDeducido, 0, ',', '.') . "</th>";
    $html .= "<th style='text-align: right; padding: 8px; font-size: 11px; font-weight: bold;'>$ " . number_format($totalPatronal, 0, ',', '.') . "</th>";
    $html .= "</tr>";
    $html .= "</table>";
} elseif ($columnaExtra === 'retencion' && $esRA) {
    $html .= "<table style='width: 100%; border-collapse: collapse; margin-bottom: 10px;' border='1'>";
    $html .= "<tr style='background-color: #d0d0d0;'>";
    $html .= "<th style='text-align: left; padding: 8px; font-size: 11px; font-weight: bold;'>TOTALES RETENCIÓN</th>";
    $html .= "<th style='text-align: right; padding: 8px; font-size: 11px; font-weight: bold;'>DESCONTADO: $ " . number_format($total, 0, ',', '.') . " &nbsp;|&nbsp; PENDIENTE: $ " . number_format($totalPendiente, 0, ',', '.') . "</th>";
    $html .= "</tr>";
    $html .= "</table>";
} else {
    $html .= "<table style='width: 100%; border-collapse: collapse; margin-bottom: 10px;' border='1'>";
    $html .= "<tr style='background-color: #d0d0d0;'>";
    $html .= "<th style='text-align: left; padding: 8px; font-size: 11px; font-weight: bold;'>TOTAL POR CONCEPTO</th>";
    $html .= "<th style='text-align: right; padding: 8px; font-size: 11px; font-weight: bold;'>$ " . number_format($total, 0, ',', '.') . "</th>";
    $html .= "</tr>";
    $html .= "</table>";
}

// Tabla de datos
$html .= "<table style='width: 100%; border-collapse: collapse;' border='1'>";

// Encabezados
if ($columnaExtra === 'horas_extras_horizontal') {
    $html .= "<tr style='background-color: #e0e0e0;'>";
    $html .= "<th rowspan='2' style='padding: 4px; text-align: center; font-size: 7px; vertical-align: middle;'>DOCUMENTO</th>";
    $html .= "<th rowspan='2' style='padding: 4px; text-align: center; font-size: 7px; vertical-align: middle;'>NOMBRE</th>";
    $html .= "<th rowspan='2' style='padding: 4px; text-align: center; font-size: 7px; vertical-align: middle;'>DIAS</th>";
    $tipos = [];
    foreach ($columnas as $col) {
        if (strpos($col, ' CANT.') !== false) {
            $tipos[] = str_replace(' CANT.', '', $col);
        }
    }
    foreach ($tipos as $th) {
        $html .= "<th colspan='2' style='padding: 4px; text-align: center; font-size: 7px;'>{$th}</th>";
    }
    $html .= "<th rowspan='2' style='padding: 4px; text-align: center; font-size: 7px; vertical-align: middle;'>TOTAL VALOR</th>";
    $html .= "</tr>";
    $html .= "<tr style='background-color: #e0e0e0;'>";
    foreach ($tipos as $th) {
        $html .= "<th style='padding: 4px; text-align: center; font-size: 7px;'>CANT.</th>";
        $html .= "<th style='padding: 4px; text-align: right; font-size: 7px;'>VALOR</th>";
    }
    $html .= "</tr>";
} else {
    $html .= "<tr style='background-color: #e0e0e0;'>";
    foreach ($columnas as $col) {
        $align = in_array($col, ['VALOR', 'VALOR DESCONTADO', 'VALOR PENDIENTE', 'BASE RETENCIÓN', 'PRIMA VAC.', 'BON. RECREACIÓN', 'DEVENGADO', 'DEDUCIDO', 'PATRONAL', 'TOTAL VALOR', 'PAGO EMPRESA', 'PAGO EPS', 'PAGO ARL']) ? 'right' : 'left';
        if (strpos($col, ' VALOR') !== false)
            $align = 'right';
        if (in_array($col, ['DIAS LIQUIDADO', 'DIAS', 'CANTIDAD', 'COD_BANCO', 'TIPO']) || strpos($col, ' CANT.') !== false) {
            $align = 'center';
        }
        $html .= "<th style='padding: 4px; text-align: {$align}; font-size: 7px;'>{$col}</th>";
    }
    $html .= "</tr>";
}

// Datos
foreach ($datos as $d) {
    $esGrupo = $d['es_grupo'] ?? false;
    $bgColor = ($columnaExtra === 'consolidado' && $esGrupo) ? "background-color: #f0f0f0;" : "";
    $fontWeight = ($columnaExtra === 'consolidado' && $esGrupo) ? "font-weight: bold;" : "";
    $html .= "<tr style='{$bgColor}'>";
    foreach ($columnas as $col) {
        $valor = getCeldaValor($d, $col, $columnaExtra);
        $valorFormateado = formatearCelda($valor, $col);
        $align = in_array($col, ['VALOR', 'VALOR DESCONTADO', 'VALOR PENDIENTE', 'BASE RETENCIÓN', 'PRIMA VAC.', 'BON. RECREACIÓN', 'DEVENGADO', 'DEDUCIDO', 'PATRONAL', 'TOTAL VALOR', 'PAGO EMPRESA', 'PAGO EPS', 'PAGO ARL']) ? 'right' : 'left';
        if (strpos($col, ' VALOR') !== false)
            $align = 'right';
        if (in_array($col, ['DIAS LIQUIDADO', 'DIAS', 'CANTIDAD', 'COD_BANCO', 'TIPO']) || strpos($col, ' CANT.') !== false) {
            $align = 'center';
        }
        $html .= "<td style='padding: 3px; font-size: 7px; text-align: {$align}; {$fontWeight}'>{$valorFormateado}</td>";
    }
    $html .= "</tr>";
}

$html .= "</table>";

$documento = "Reporte de " . $nombreConcepto;
$otro = "NÓMINA No. {$id_nomina} - MES: {$mes} - VIGENCIA: {$nomina['vigencia']}";

$firmas = (new CReportes())->getFormFirmas(
    ['nom_tercero' => $nomina['elabora'], 'cargo' => $nomina['cargo']],
    51,
    $nomina['fecha'],
    'CNOM'
);

// Usar Landscape si hay muchas columnas
$orientacion = $numColumnas > 6 ? "L" : "P";
$Imprimir = new Imprimir($documento, "letter", $orientacion);
$Imprimir->addEncabezado($documento, $otro, 'CNOM', 51);
$Imprimir->addContenido($html);
$Imprimir->addFirmas($firmas);
$pdf = isset($_POST['pdf']) ? filter_var($_POST['pdf'], FILTER_VALIDATE_BOOLEAN) : false;
$resul = $Imprimir->render($pdf);

if ($pdf) {
    $Imprimir->getPDF($resul);
    exit();
}
