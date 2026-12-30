<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
header("Content-type: text/html; charset=utf-8");
$vigencia = $_SESSION['vigencia'] ?? '';
$id_vigencia = $_SESSION['id_vigencia'] ?? 0;
$dto = intval($_POST['id'] ?? $_GET['id'] ?? 0);
if ($dto <= 0) {
    echo '<div class="alert alert-warning m-3 p-3">No se especificó un identificador de CDP válido.</div>';
    exit();
}
function pesos($valor)
{
    return '$' . number_format($valor, 2);
}
include '../../../config/autoloader.php';
include '../../financiero/consultas.php';
$cmd = \Config\Clases\Conexion::getConexion();

try {
    $sql = "SELECT
                `pto_cdp`.`objeto`
                , `pto_cdp`.`id_manu`
                , `pto_cdp`.`fecha`
                , `pto_cdp`.`num_solicitud`
                , `pto_cdp`.`fecha_reg` AS `fec_reg`
                , `pto_cdp`.`estado`
                , CONCAT_WS(' ', `seg_usuarios_sistema`.`nombre1`
                , `seg_usuarios_sistema`.`nombre2`
                , `seg_usuarios_sistema`.`apellido1`
                , `seg_usuarios_sistema`.`apellido2`) AS `usuario`
                , CONCAT_WS(' ', `seg_usuarios_sistema_1`.`nombre1`
                , `seg_usuarios_sistema_1`.`nombre2`
                , `seg_usuarios_sistema_1`.`apellido1`
                , `seg_usuarios_sistema_1`.`apellido2`) AS `usuario_act`
                , `seg_usuarios_sistema`.`descripcion` AS `cargo`
                , `seg_usuarios_sistema_1`.`descripcion` AS `cargo_act`
            FROM
                `pto_cdp`
                LEFT JOIN `seg_usuarios_sistema` 
                    ON (`pto_cdp`.`id_user_reg` = `seg_usuarios_sistema`.`id_usuario`)
                LEFT JOIN `seg_usuarios_sistema` AS `seg_usuarios_sistema_1`
                    ON (`pto_cdp`.`id_user_act` = `seg_usuarios_sistema_1`.`id_usuario`)
            WHERE (`pto_cdp`.`id_pto_cdp` = $dto)";
    $res = $cmd->query($sql);
    $cdp = $res ? $res->fetch() : null;
    if ($res) {
        $res->closeCursor();
        unset($res);
    }
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
if (empty($cdp)) {
    echo '<div class="alert alert-warning m-3 p-3">No se encontró el registro de CDP especificado (ID: ' . $dto . ').</div>';
    exit();
}
try {
    $sql = "SELECT
                `id_pto_cdp`, SUM(`valor`) AS `debito`, SUM(`valor_liberado`) AS `credito`
            FROM
                `pto_cdp_detalle`
            WHERE (`id_pto_cdp` = $dto)";
    $res = $cmd->query($sql);
    $datos = $res ? $res->fetch() : null;
    $total = (float)($datos['debito'] ?? 0);
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
$anulado = $cdp['estado'] == '0' ? 'ANULADO' : '';
try {
    $sql = "SELECT
                `pto_cdp_detalle`.`id_pto_cdp`
                , `pto_cdp_detalle`.`valor`
                , `pto_cdp_detalle`.`valor_liberado`
                , `pto_cargue`.`cod_pptal`
                , `pto_cargue`.`nom_rubro`
                , `pto_cargue`.`tipo_dato`
                , `pto_tipo`.`nombre`
            FROM
                `pto_cdp_detalle`
                INNER JOIN `pto_cargue` 
                    ON (`pto_cdp_detalle`.`id_rubro` = `pto_cargue`.`id_cargue`)
                INNER JOIN `pto_presupuestos` 
                    ON (`pto_cargue`.`id_pto` = `pto_presupuestos`.`id_pto`)
                INNER JOIN `pto_tipo` 
                    ON (`pto_presupuestos`.`id_tipo` = `pto_tipo`.`id_tipo`)
            WHERE (`pto_cdp_detalle`.`id_pto_cdp`  = $dto)";
    $res = $cmd->query($sql);
    $rubros = $res->fetchAll(PDO::FETCH_ASSOC);
    $res->closeCursor();
    unset($res);
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
$fecha = date('Y-m-d', strtotime($cdp['fecha']));
$id_modulo = 54;
$doc_fte = 'CDP';
$user = new \Src\Usuarios\Login\Php\Clases\Usuario();
$reportes = new \Src\Common\Php\Clases\Reportes($cmd);
try {
    $empresa = $user->getEmpresa();
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
$html = $reportes->getEncabezado($empresa);
$config = $reportes->getConfigDoc($id_modulo, $fecha, $doc_fte);
extract($config);
$usar_act = isset($cdp['usuario_act']) && trim($cdp['usuario_act']) != '';
$elabora = [
    'nom_tercero' => $usar_act
        ? $cdp['usuario_act']
        : (isset($cdp['usuario']) ? $cdp['usuario'] : ''),
    'cargo' => $usar_act && isset($cdp['cargo_act']) && trim($cdp['cargo_act']) != ''
        ? $cdp['cargo_act']
        : (isset($cdp['cargo']) ? $cdp['cargo'] : '')
];
$tercero_nombre = isset($tercero) ? $tercero : '';
$firmas = $reportes->getFormFirmas($elabora, $id_modulo, $fecha, $doc_fte, $tercero_nombre);
try {
    $sql = "SELECT
                `pto_cargue`.`cod_pptal`
                ,`pto_cargue`.`nom_rubro`
            FROM
                `pto_cargue`
                INNER JOIN `pto_presupuestos` 
                    ON (`pto_cargue`.`id_pto` = `pto_presupuestos`.`id_pto`)
            WHERE (`pto_presupuestos`.`id_vigencia` = $id_vigencia AND `pto_presupuestos`.`id_tipo` = 2 $where)";
    $res = $cmd->query($sql);
    $codigos = $res->fetchAll(PDO::FETCH_ASSOC);
    $res->closeCursor();
    unset($res);
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
$data = [];
foreach ($codigos as $cd) {
    $raiz = $cd['cod_pptal'];
    foreach ($rubros as $rp) {
        $codigo = $rp['cod_pptal'];
        if (substr($codigo, 0, strlen($raiz)) === $raiz) {
            $data[$raiz]['valor'] = isset($data[$raiz]['valor']) ? $data[$raiz]['valor'] + $rp['valor'] : $rp['valor'];
            $data[$raiz]['nombre'] = $cd['nom_rubro'];
        }
    }
}
//ordenar data por codigo como una  texto en el valor cod_pptal
function compareCodPptal($a, $b)
{
    if ($a['cod_pptal'] == $b['cod_pptal']) {
        return 0;
    }
    return ($a['cod_pptal'] < $b['cod_pptal']) ? -1 : 1;
}

ksort($data, SORT_NATURAL);

// consulto el nombre de la empresa de la tabla tb_datos_ips
$etiqueta = !empty($rubros) ? mb_strtolower($rubros[0]['nombre']) : '';
$etiqueta1 = 'Presupuesto de ingresos';
$etiqueta2 = 'Presupuesto de gastos';

$enletras = numeroLetras($total);

$dto = $cdp['estado'] == '0' ? 0 : $dto;
?>
<div class="text-end py-3">
    <a type="button" class="btn btn-primary btn-sm" onclick="imprSelecCdp('areaImprimir', <?php echo $dto ?>);"> Imprimir</a>
    <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"> Cerrar</a>
</div>
<div class="contenedor bg-light" id="areaImprimir">
    <div class="p-2 " style="width:90% !important;margin: 0 auto;">
        <table style="width: 100%;">
            <thead class="bg-light text-dark">
                <tr>
                    <td>
                        <?php
                        echo $html;
                        ?>
                    </td>
                </tr>

            </thead>
            <tbody>
                <tr>
                    <td>
                        <div>
                            <p style="text-align: center;"><b>CERTIFICADO DE DISPONIBILIDAD PRESUPUESTAL No: <?php echo $cdp['id_manu']; ?></b></p>
                        </div>
                        <div>
                            <p style="text-align: center;"><?= $gen_respon == 'M' ? 'EL' : 'LA'; ?> SUSCRIT<?= $gen_respon == 'M' ? 'O' : 'A'; ?> <?php echo strtoupper($cargo_respon); ?></p>
                        </div>
                        <div>
                            <br>
                            <p style="text-align: center;">CERTIFICA:</p>
                        </div>
                        <div style="text-align: justify;">
                            <p>Que, en el presupuesto de gastos de la entidad <strong><?php echo $empresa['nombre']; ?></strong>, aprobado para la vigencia fiscal <?php echo $vigencia; ?> existe saldo disponible y libre de afectación para respaldar un compromiso de conformidad con la siguiente imputación presupuestal y detalle:</p>
                            <div>
                                <div class="watermark">
                                    <h3><?php echo $anulado ?></h3>
                                </div>
                                <table style="width:100% !important; text-align: justify;" class="bordeado">
                                    <tr>
                                        <td style="width:22%">FECHA:</td>
                                        <td><?php echo $fecha; ?></td>
                                    </tr>
                                    <tr>
                                        <td>OBJETO:</td>
                                        <td><?php echo $cdp['objeto']; ?></td>
                                    </tr>
                                    <tr>
                                        <td>VALOR:</td>
                                        <td><label><?php echo $enletras . "  $" . number_format($total, 2, ",", "."); ?></label></td>
                                    </tr>
                                    <tr>
                                        <td>NO SOLICITUD:</td>
                                        <td><label><?php echo $cdp['num_solicitud']; ?></label></td>
                                    </tr>
                                </table>
                            </div>
                            <div style="padding-top: 14px;">
                                <table style="width:100% !important; text-align:center;" class="bordeado">
                                    <tr>
                                        <td>Código</td>
                                        <td>Nombre</td>
                                        <td>Valor</td>
                                    </tr>
                                    <?php
                                    foreach ($data as $key => $dt) {
                                        $rubro = $dt['nombre'];
                                        $val = $dt['valor'];
                                        echo "<tr>
                                            <td style='text-align:left'>" . $key . "</td>
                                            <td style='text-align:left'>" . $rubro . "</td>
                                            <td style='text-align:right'>" . number_format($val, 2, ",", ".")  . "</td>
                                        </tr>";
                                    }
                                    ?>
                                </table>
                            </div>
                            <?= $firmas ?>
                        </div>
                    </td>
                </tr>
            </tbody>
            <tfoot></tfoot>
        </table>
    </div>
</div>