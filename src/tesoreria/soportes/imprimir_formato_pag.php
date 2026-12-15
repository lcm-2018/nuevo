<?php
session_start();
date_default_timezone_set('America/Bogota');
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
$vigencia = $_SESSION['vigencia'];
$data = $_POST['id'];

function pesos($valor)
{
    return '$' . number_format((float)($valor ?? 0), 2);
}

if (!function_exists('calcularDV')) {
    function calcularDV($nit)
    {
        if (empty($nit)) return '';
        $factores = [3, 7, 13, 17, 19, 23, 29, 37, 41, 43, 47, 53, 59, 67, 71];
        $nit = strval($nit);
        $len = strlen($nit);
        $suma = 0;
        for ($i = 0; $i < $len; $i++) {
            $suma += intval($nit[$len - 1 - $i]) * $factores[$i];
        }
        $residuo = $suma % 11;
        if ($residuo > 1) {
            return 11 - $residuo;
        }
        return $residuo;
    }
}
include '../../../config/autoloader.php';


use Src\Common\Php\Clases\Permisos;
use Src\Common\Php\Clases\Valores;
use Config\Clases\Logs;

$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);
include '../../financiero/consultas.php';

$cmd = \Config\Clases\Conexion::getConexion();

$ver_saldos = false;
try {
    $ownerConfig = Valores::getOwnerConfig();
    $ver_saldos = isset($ownerConfig['ver_saldos']) && trim((string)$ownerConfig['ver_saldos']) === '1';
} catch (PDOException $e) {
    $ver_saldos = false;
}

$tipo = $_POST['tipo'];

if ($data['id'] == 0) {
    $docIni = $data['docInicia'];
    $docFin = $data['docTermina'];
    try {
        $sql = "SELECT `id_ctb_doc`, `id_manu`
                FROM
                    `ctb_doc`
                WHERE (`id_manu` BETWEEN '$docIni' AND '$docFin' AND `id_tipo_doc` = $tipo AND `estado` > 0)";
        $res = $cmd->query($sql);
        $datos = $res->fetchAll();
        $res->closeCursor();
        unset($res);
        $ids = array_map(function ($item) {
            return intval($item['id_ctb_doc']);
        }, $datos);
        $ids = implode(',', $ids);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
} else {
    $ids = $data['id'];
}
// $id_doc = $_POST['id'];
$num_doc = '';
try {
    $sql = "SELECT
                `ctb_doc`.`id_ctb_doc`
                , `ctb_doc`.`id_tipo_doc`
                , `ctb_doc`.`id_manu`
                , `ctb_doc`.`fecha`
                , `ctb_doc`.`detalle`
                , `ctb_doc`.`id_tercero`
                , `ctb_doc`.`estado`
                , `ctb_fuente`.`cod`
                , `ctb_fuente`.`nombre`
                , `ctb_doc`.`id_tercero`
                , `tb_terceros`.`nom_tercero`
                , `tb_terceros`.`nit_tercero`
                , `tb_tipos_documento`.`descripcion` AS `tipo_doc_tercero`
                , `ctb_doc`.`fecha_reg`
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
                `ctb_doc`
                LEFT JOIN `seg_usuarios_sistema` 
                    ON (`ctb_doc`.`id_user_reg` = `seg_usuarios_sistema`.`id_usuario`)
                LEFT JOIN `seg_usuarios_sistema` AS `seg_usuarios_sistema_1`
                    ON (`ctb_doc`.`id_user_act` = `seg_usuarios_sistema_1`.`id_usuario`)
                INNER JOIN `ctb_fuente` 
                    ON (`ctb_doc`.`id_tipo_doc` = `ctb_fuente`.`id_doc_fuente`)
                LEFT JOIN `tb_terceros` 
                    ON (`ctb_doc`.`id_tercero` = `tb_terceros`.`id_tercero_api`)
                LEFT JOIN `tb_tipos_documento`
                    ON (`tb_terceros`.`tipo_doc` = `tb_tipos_documento`.`id_tipodoc`)
            WHERE (`ctb_doc`.`id_ctb_doc` IN ($ids))";
    $res = $cmd->query($sql);
    $documentos_tes = $res->fetchAll();
    $res->closeCursor();
    unset($res);
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}
?>
<div class="text-end py-3">
    <?php if ($permisos->PermisosUsuario($opciones, 5601, 6) || $id_rol == 1) {
        if ($tipo == '4') {
            if (strpos($ids, ',') === false) {
                echo '<a type="button" class="btn btn-warning btn-sm" onclick="CambiaNumResol(' . $ids . ')" title="Cambiar consecutivo de resolución"># Resolución</a>';
            }
            ?>
            <a type="button" class="btn btn-info btn-sm"
                onclick="imprSelecTes('imprimeResolucion','<?= str_replace(',', '|', $ids); ?>');"> Resolución</a>
            <a type="button" class="btn btn-success btn-sm" onclick='imprDctosTes(<?= $ids; ?>)'> Descuentos</a>
            <?php
        }
        ?>
        <a type="button" class="btn btn-primary btn-sm"
            onclick="imprSelecTes('areaImprimir','<?= str_replace(',', '|', $ids); ?>');"> Imprimir</a>
    <?php } ?>
    <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"> Cerrar</a>
</div>
<?php
$html_doc = '';
$html_res = '';
foreach ($documentos_tes as $documento) {
    $cdp = $documento;
    $id_doc = $documento['id_ctb_doc'];
    $nom_doc = $documento['nombre'];
    $cod_doc = $documento['cod'];
    $id_tercero = $documento['id_tercero'];
    $tercero = $documento['nom_tercero'];
    $num_doc = $documento['nit_tercero'];
    // Valor total del registro
    try {
        $sql = "SELECT `id_ctb_doc` , SUM(`debito`) AS `valor` FROM `ctb_libaux` WHERE (`id_ctb_doc` = $id_doc)";
        $res = $cmd->query($sql);
        $datos = $res ? $res->fetch() : null;
        $total = (float)($datos['valor'] ?? 0);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    // consultar el id del crrp para saber si es un pago presupuestal
    try {
        $sql = "SELECT
                `ctb_doc`.`id_ctb_doc`
                , `pto_crp_detalle`.`id_pto_crp`
            FROM
                `pto_pag_detalle`
                INNER JOIN `pto_cop_detalle` 
                    ON (`pto_pag_detalle`.`id_pto_cop_det` = `pto_cop_detalle`.`id_pto_cop_det`)
                INNER JOIN `ctb_doc` 
                    ON (`pto_pag_detalle`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                INNER JOIN `pto_crp_detalle` 
                    ON (`pto_cop_detalle`.`id_pto_crp_det` = `pto_crp_detalle`.`id_pto_crp_det`)
            WHERE (`ctb_doc`.`id_ctb_doc` = $id_doc) LIMIT 1 ";
        $res = $cmd->query($sql);
        $datos_crpp = $res ? $res->fetch(PDO::FETCH_ASSOC) : null;
        $id_crpp = !empty($datos_crpp) ? ($datos_crpp['id_pto_crp'] ?? 0) : 0;
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    $rubros = [];
    $saldosCausacion = [];
    if ($id_crpp > 0) {
        try {
            $sql = "SELECT
                    `ctb_doc`.`id_ctb_doc`
                    , `pto_pag_detalle`.`id_pto_cop_det`
                    , `pto_pag_detalle`.`valor`
                    , `pto_cargue`.`nom_rubro`
                    , `pto_cargue`.`cod_pptal` AS `rubro`
                    , `ctb_doc`.`id_manu`
                    , `pto_crp`.`id_manu` AS `id_rp`
                FROM
                    `pto_pag_detalle`
                    INNER JOIN `pto_cop_detalle` 
                        ON (`pto_pag_detalle`.`id_pto_cop_det` = `pto_cop_detalle`.`id_pto_cop_det`)
                    INNER JOIN `ctb_doc` 
                        ON (`pto_pag_detalle`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                    INNER JOIN `pto_crp_detalle` 
                        ON (`pto_cop_detalle`.`id_pto_crp_det` = `pto_crp_detalle`.`id_pto_crp_det`)
                    INNER JOIN `pto_crp` 
                        ON (`pto_crp_detalle`.`id_pto_crp` = `pto_crp`.`id_pto_crp`)
                    INNER JOIN `pto_cdp_detalle` 
                        ON (`pto_crp_detalle`.`id_pto_cdp_det` = `pto_cdp_detalle`.`id_pto_cdp_det`)
                    INNER JOIN `pto_cargue` 
                        ON (`pto_cdp_detalle`.`id_rubro` = `pto_cargue`.`id_cargue`)
                WHERE (`ctb_doc`.`id_ctb_doc` = $id_doc)";
            $res = $cmd->query($sql);
            $rubros = $res->fetchAll();
            $res->closeCursor();
            unset($res);
        } catch (PDOException $e) {
            echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
        }
        if ($ver_saldos && !empty($rubros)) {
            $copDetIds = array_unique(array_filter(array_map('intval', array_column($rubros, 'id_pto_cop_det'))));
            if (!empty($copDetIds)) {
                $copDetIdsSql = implode(',', $copDetIds);
                try {
                    $sqlSaldos = "SELECT
                        `cop`.`id_pto_cop_det`
                        , ROUND(
                            (IFNULL(`cop`.`valor`, 0) - IFNULL(`cop`.`valor_liberado`, 0))
                            - IFNULL(`pag_tot`.`valor_pag`, 0),
                            2
                        ) AS `saldo`
                    FROM `pto_cop_detalle` AS `cop`
                    INNER JOIN `ctb_doc` AS `doc_cop`
                        ON (`cop`.`id_ctb_doc` = `doc_cop`.`id_ctb_doc`)
                    INNER JOIN `pto_crp_detalle` AS `crpd`
                        ON (`cop`.`id_pto_crp_det` = `crpd`.`id_pto_crp_det`)
                    INNER JOIN `pto_crp` AS `crp`
                        ON (`crpd`.`id_pto_crp` = `crp`.`id_pto_crp`)
                    INNER JOIN `pto_cdp_detalle` AS `cdpd`
                        ON (`crpd`.`id_pto_cdp_det` = `cdpd`.`id_pto_cdp_det`)
                    INNER JOIN `pto_cdp` AS `cdp`
                        ON (`cdpd`.`id_pto_cdp` = `cdp`.`id_pto_cdp`)
                    LEFT JOIN (
                        SELECT
                            `pd`.`id_pto_cop_det`
                            , SUM(IFNULL(`pd`.`valor`, 0) - IFNULL(`pd`.`valor_liberado`, 0)) AS `valor_pag`
                        FROM `pto_pag_detalle` AS `pd`
                        INNER JOIN `ctb_doc` AS `cd`
                            ON (`pd`.`id_ctb_doc` = `cd`.`id_ctb_doc`)
                        WHERE (`pd`.`id_pto_cop_det` IN ($copDetIdsSql) AND `cd`.`estado` > 0)
                        GROUP BY `pd`.`id_pto_cop_det`
                    ) AS `pag_tot`
                        ON (`pag_tot`.`id_pto_cop_det` = `cop`.`id_pto_cop_det`)
                    WHERE (`cop`.`id_pto_cop_det` IN ($copDetIdsSql) AND `doc_cop`.`estado` > 0 AND `crp`.`estado` > 0 AND `cdp`.`estado` > 0)";
                    $resSaldos = $cmd->query($sqlSaldos);
                    if ($resSaldos) {
                        foreach ($resSaldos->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
                            $saldosCausacion[(int)$sRow['id_pto_cop_det']] = (float)$sRow['saldo'];
                        }
                        $resSaldos->closeCursor();
                    }
                    unset($resSaldos);
                } catch (PDOException $e) {
                    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
                }
            }
        }
        // Consulto el numero de documentos asociados al pago 
        try {
            $sql = "SELECT
                        `ctb_doc`.`id_ctb_doc`
                        , GROUP_CONCAT(`ctb_doc`.`id_manu` SEPARATOR ', ') AS `id_manu`
                        , `ctb_tipo_doc`.`tipo` AS `tipo_doc`
                        , `ctb_fuente`.`nombre` AS `tipo`
                        , GROUP_CONCAT(`ctb_factura`.`num_doc` SEPARATOR ', ') AS `num_doc`
                        , SUM(`ctb_factura`.`valor_pago`) AS `valor_pago`
                        , SUM(`ctb_factura`.`valor_iva`) AS `valor_iva`
                        , SUM(`ctb_factura`.`valor_base`) AS `valor_base`
                    FROM
                        `ctb_factura`
                        INNER JOIN `ctb_doc` 
                            ON (`ctb_factura`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                        INNER JOIN `ctb_fuente` 
                            ON (`ctb_doc`.`id_tipo_doc` = `ctb_fuente`.`id_doc_fuente`)
                        INNER JOIN `ctb_tipo_doc` 
                            ON (`ctb_factura`.`id_tipo_doc` = `ctb_tipo_doc`.`id_ctb_tipodoc`)
                    WHERE (`ctb_doc`.`id_ctb_doc` IN (SELECT
                                        `pto_cop_detalle`.`id_ctb_doc`
                                    FROM
                                        `pto_pag_detalle`
                                        INNER JOIN `pto_cop_detalle` 
                                        ON (`pto_pag_detalle`.`id_pto_cop_det` = `pto_cop_detalle`.`id_pto_cop_det`)
                                        LEFT JOIN `ctb_causa_retencion` 
                                        ON (`pto_cop_detalle`.`id_ctb_doc` = `ctb_causa_retencion`.`id_ctb_doc`)
                                    WHERE (`pto_pag_detalle`.`id_ctb_doc` = $id_doc)))";
            $rs = $cmd->query($sql);
            $data = $rs->fetch();
        } catch (PDOException $e) {
            echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
        }
    }

    $enletras = numeroLetras($total);
    // Movimiento contable
    try {
        $sql = "SELECT
                    `ctb_libaux`.`id_cuenta`
                    , `ctb_pgcp`.`cuenta`
                    , `ctb_pgcp`.`nombre`
                    , `ctb_libaux`.`debito`
                    , `ctb_libaux`.`credito`
                    , `ctb_libaux`.`id_tercero_api` AS `id_tercero`
                    , `tb_terceros`.`nom_tercero`
                    , `tb_terceros`.`nit_tercero`
                FROM
                    `ctb_libaux`
                    INNER JOIN `ctb_pgcp` 
                        ON (`ctb_libaux`.`id_cuenta` = `ctb_pgcp`.`id_pgcp`)
                    LEFT JOIN `tb_terceros` 
                        ON (`ctb_libaux`.`id_tercero_api` = `tb_terceros`.`id_tercero_api`)
                WHERE (`ctb_libaux`.`id_ctb_doc` = $id_doc)
                ORDER BY `ctb_pgcp`.`cuenta` DESC";
        $res = $cmd->query($sql);
        $movimiento = $res->fetchAll();
        $res->closeCursor();
        unset($res);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    try {
        $sql = "SELECT `ceva` FROM `nom_nomina_pto_ctb_tes` WHERE `ceva` = $id_doc LIMIT 1";
        $res = $cmd->query($sql);
        $esNomina = $res->fetch();
        $esNomina = !empty($esNomina) ? true : false;
        $res->closeCursor();
        unset($res);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    try {
        $sql = "SELECT
				    SUM(`valor_retencion`) AS `dcto`
				    , `id_ctb_doc`
				FROM
				    `ctb_causa_retencion`
				WHERE (`id_ctb_doc` IN (SELECT
							    `pto_cop_detalle`.`id_ctb_doc`
							FROM
							    `pto_pag_detalle`
							    INNER JOIN `pto_cop_detalle` 
								ON (`pto_pag_detalle`.`id_pto_cop_det` = `pto_cop_detalle`.`id_pto_cop_det`)
							    INNER JOIN `ctb_causa_retencion` 
								ON (`pto_cop_detalle`.`id_ctb_doc` = `ctb_causa_retencion`.`id_ctb_doc`)
							WHERE (`pto_pag_detalle`.`id_ctb_doc` = $id_doc)))";
        $res = $cmd->query($sql);
        $descuentos = $res->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }

    // Consulta para mostrar la forma de pago
    try {
        $sql = "SELECT
                `tes_detalle_pago`.`id_detalle_pago`
                ,`tb_bancos`.`nom_banco`
                , `tes_cuentas`.`nombre`
                , `tes_forma_pago`.`forma_pago`
                , `tes_detalle_pago`.`documento`
                , `tes_detalle_pago`.`valor`
                , `tes_detalle_pago`.`id_forma_pago`
            FROM
                `tes_detalle_pago`
                INNER JOIN `tes_forma_pago` 
                    ON (`tes_detalle_pago`.`id_forma_pago` = `tes_forma_pago`.`id_forma_pago`)
                INNER JOIN `tes_cuentas` 
                    ON (`tes_detalle_pago`.`id_tes_cuenta` = `tes_cuentas`.`id_tes_cuenta`)
                INNER JOIN `tb_bancos` 
                    ON (`tes_cuentas`.`id_banco` = `tb_bancos`.`id_banco`)
            WHERE (`tes_detalle_pago`.`id_ctb_doc` = $id_doc)";
        $rs = $cmd->query($sql);
        $formapago = $rs->fetchAll();
        $rs->closeCursor();
        unset($rs);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    // consulto el nombre de la empresa de la tabla tb_datos_ips
    try {
        $sql = "SELECT 
                `tb_datos_ips`.`razon_social_ips` AS `nombre`, `tb_datos_ips`.`nit_ips` AS `nit`, `tb_datos_ips`.`dv` AS `dig_ver`, `tb_municipios`.`nom_municipio`, `tb_terceros`.`id_tercero_api`
            FROM `tb_datos_ips`
                INNER JOIN `tb_municipios`
                    ON (`tb_datos_ips`.`idmcpio` = `tb_municipios`.`id_municipio`)
                LEFT JOIN `tb_terceros`
                    ON (`tb_datos_ips`.`nit_ips` = `tb_terceros`.`nit_tercero`)";
        $res = $cmd->query($sql);
        $ips = $res->fetch();
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    // si tipo de documento es CICP es un recibo de caja

    if ($documento['id_tipo_doc'] == '9') {
        try {
            $sql = "SELECT
                `tes_causa_arqueo`.`id_causa_arqueo`
                , `tes_causa_arqueo`.`fecha_ini`
                , `tes_causa_arqueo`.`fecha_fin`
                , `tes_causa_arqueo`.`id_tercero`
                , `tes_causa_arqueo`.`valor_arq`
                , `tes_causa_arqueo`.`valor_fac`
                , `tes_causa_arqueo`.`observaciones`
                , `tb_terceros`.`nom_tercero` AS `facturador`
                , `tb_terceros`.`nit_tercero` AS `documento`
            FROM
                `tes_causa_arqueo`
                INNER JOIN `tb_terceros` 
                    ON (`tes_causa_arqueo`.`id_tercero` = `tb_terceros`.`id_tercero_api`)
            WHERE (`tes_causa_arqueo`.`id_ctb_doc` = $id_doc)";
            $res = $cmd->query($sql);
            $facturadores = $res->fetchAll();
            $res->closeCursor();
            unset($res);
        } catch (PDOException $e) {
            echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
        }
        $ids_terceros = !empty($facturadores) ? implode(',', array_column($facturadores, 'id_tercero')) : '0';
    }
    $fecha = date('Y-m-d', strtotime($documento['fecha']));
    $hora = date('H:i:s', strtotime($documento['fecha_reg']));
    $id_modulo = 56;
    $doc_fte = $cod_doc;
    $reportes = new \Src\Common\Php\Clases\Reportes($cmd);
    $user = new \Src\Usuarios\Login\Php\Clases\Usuario();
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

    $id_vigencia = $_SESSION['id_vigencia'];
    try {
        $sql = "SELECT 	
                `t1`.`consecutivo` AS `cons_asigando`
                , `t2`.`consecutivo` AS `cons_maximo`
            FROM
                (SELECT 
                    MAX(`consecutivo`) AS `consecutivo`
                FROM `tes_resolucion_pago`
                WHERE `id_vigencia` = $id_vigencia) AS `t2`
                LEFT JOIN
                    (SELECT 
                        `consecutivo`
                    FROM `tes_resolucion_pago`
                    WHERE `id_ctb_doc` = $id_doc AND `id_vigencia` = $id_vigencia) AS `t1` 
                ON 1 = 1";
        $res = $cmd->query($sql);
        $consecutivos = $res ? $res->fetch(PDO::FETCH_ASSOC) : null;
        $id_user = $_SESSION['id_user'];
        $date = new DateTime('now', new DateTimeZone('America/Bogota'));
        $num_resolucion = $vigencia . '0001';

        $cons_asigando = $consecutivos['cons_asigando'] ?? '';
        $cons_maximo = $consecutivos['cons_maximo'] ?? 0;

        if ($cons_asigando == '' && $cons_maximo > 0) {
            $num_resolucion = $cons_maximo + 1;
        } else if ($cons_asigando > 0) {
            $num_resolucion = $cons_asigando;
        }
        if ($cons_asigando == '' && $tipo == '4') {
            try {
                $sql = "INSERT INTO `tes_resolucion_pago`
	                    (`consecutivo`,`id_ctb_doc`,`id_vigencia`,`id_user_reg`,`fec_reg`)
                    VALUES (?, ?, ?, ?, ?)";
                $cmd->prepare($sql);
                $sql = $cmd->prepare($sql);
                $sql->bindParam(1, $num_resolucion, PDO::PARAM_INT);
                $sql->bindParam(2, $id_doc, PDO::PARAM_INT);
                $sql->bindParam(3, $id_vigencia, PDO::PARAM_INT);
                $sql->bindParam(4, $id_user, PDO::PARAM_INT);
                $sql->bindValue(5, $date->format('Y-m-d H:i:s'));
                $sql->execute();
                if ($cmd->lastInsertId() > 0) {
                    Logs::guardaLog("INSERT INTO `tes_resolucion_pago` (`consecutivo`,`id_ctb_doc`,`id_vigencia`,`id_user_reg`,`fec_reg`) VALUES ($num_resolucion, $id_doc, $id_vigencia, $id_user, '" . $date->format('Y-m-d H:i:s') . "')");
                }
                if (!($cmd->lastInsertId() > 0)) {
                    echo $sql->errorInfo()[2];
                }
            } catch (PDOException $e) {
                echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
            }
        }
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    $id_forma = 0;
    $anulado = $documento['estado'] == '0' ? 'ANULADO' : '';
    $meses = [
        '01' => 'enero',
        '02' => 'febrero',
        '03' => 'marzo',
        '04' => 'abril',
        '05' => 'mayo',
        '06' => 'junio',
        '07' => 'julio',
        '08' => 'agosto',
        '09' => 'septiembre',
        '10' => 'octubre',
        '11' => 'noviembre',
        '12' => 'diciembre'
    ];
    ob_start();
    ?>
    <div class="px-2 " style="width:90% !important;margin: 0 auto;">

        </br>
        <?= $html; ?>

        </br>


        <div class="row px-2" style="text-align: center">
            <div class="col-12">
                <div class="col lead"><label><strong>
                            <?php echo $nom_doc . ' No: ' . $documento['id_manu']; ?></strong></label></div>
            </div>
        </div>
        <div class="watermark">
            <h3><?php echo $anulado ?></h3>
        </div>
        <div class="row">
            <div class="col-12">
                <div style="text-align: left">
                    <div><strong>Datos generales: </strong></div>
                </div>
            </div>
        </div>
        <table class="table-bordered bg-light" style="width:100% !important;">
            <tr>
                <td class='text-start' style="width:18%">FECHA:</td>
                <td class='text-start'><?php echo $fecha . ' ' . $hora; ?></td>
            </tr>
            <tr>
                <td class='text-start' style="width:18%">TERCERO:</td>
                <td class='text-start'><?php echo $tercero; ?></td>
            </tr>
            <tr>
                <td class='text-start' style="width:18%">CC/NIT:</td>
                <td class='text-start'><?php 
                    $nit_mostrar = is_numeric($num_doc) ? number_format((float)$num_doc, 0, '', '.') : (string)($num_doc ?? '');
                    if (isset($documento['tipo_doc_tercero']) && strtoupper(trim($documento['tipo_doc_tercero'])) == 'NIT') {
                        $nit_mostrar .= '-' . calcularDV($num_doc);
                    }
                    echo $nit_mostrar;
                ?></td>
            </tr>
            <tr>
                <td class='text-start'>OBJETO:</td>
                <td class='text-start'><?php echo $documento['detalle']; ?></td>
            </tr>
            <tr>
                <td class='text-start'>VALOR:</td>
                <td class='text-start'><label><?php echo $enletras . "  $" . number_format($total, 2, ",", "."); ?></label>
                </td>
            </tr>
        </table>
        </br>
        <?php
        if ($id_crpp > 0) {
            ?>
            <div class="row">
                <div class="col-12">
                    <div style="text-align: left">
                        <div><strong>Imputación presupuestal: </strong></div>
                    </div>
                </div>
            </div>
            <table class="table-bordered" style="width:100% !important; border-collapse: collapse; " cellspacing="2">
                <tr>
                    <td style="text-align: left;border: 1px solid black ">Número Rp</td>
                    <td style="border: 1px solid black ">Código</td>
                    <td style="border: 1px solid black ">Nombre</td>
                    <td style="border: 1px solid black;text-align:center">Valor</td>
                    <?php if ($ver_saldos) { ?>
                        <td style="border: 1px solid black;text-align:center">Saldo</td>
                    <?php } ?>
                </tr>
                <?php
                $total_pto = 0;
                $total_saldo_pto = 0;
                $saldos_contados = [];
                foreach ($rubros as $rp) {
                    if ($rp['valor'] > 0) {
                        $idCopDet = (int)$rp['id_pto_cop_det'];
                        $saldo_cop = $ver_saldos ? ($saldosCausacion[$idCopDet] ?? 0) : 0;
                        if (abs($saldo_cop) < 0.005) {
                            $saldo_cop = 0;
                        }
                        if ($ver_saldos && !isset($saldos_contados[$idCopDet])) {
                            $total_saldo_pto += $saldo_cop;
                            $saldos_contados[$idCopDet] = true;
                        }
                        ?>
                        <tr>
                            <td class='text-start' style='border: 1px solid black '><?= $rp['id_rp']; ?></td>
                            <td class='text-start' style='border: 1px solid black '><?= $rp['rubro']; ?></td>
                            <td class='text-start' style='border: 1px solid black '><?= $rp['nom_rubro']; ?></td>
                            <td class='text-end' style='border: 1px solid black; text-align: right'>
                                <?= number_format((float)($rp['valor'] ?? 0), 2, ",", "."); ?>
                            </td>
                            <?php if ($ver_saldos) { ?>
                                <td class='text-end' style='border: 1px solid black; text-align: right'>
                                    <?= number_format($saldo_cop, 2, ",", "."); ?>
                                </td>
                            <?php } ?>
                        </tr>
                        <?php
                        $total_pto += $rp['valor'];
                    }
                }
                ?>
                <tr>
                    <td colspan="3" style="text-align:left;border: 1px solid black ">Total</td>
                    <td style="text-align: right;border: 1px solid black "><?= number_format($total_pto, 2, ",", "."); ?></td>
                    <?php if ($ver_saldos) { ?>
                        <td style="text-align: right;border: 1px solid black "><?= number_format($total_saldo_pto, 2, ",", "."); ?></td>
                    <?php } ?>
                </tr>
            </table>
            </br>
            <?php
            if (!empty($data)) {
                ?>
                <div style="text-align: left; width: 100%">
                    <div><strong>Datos de la factura: </strong></div>
                </div>
                <?php

                $total_pto = 0;
                ?>

                <table style="width:100% !important; border-collapse: collapse;">
                    <tr>
                        <td style="text-align: left;border: 1px solid black">Causación</td>
                        <td style="border: 1px solid black">Documento</td>
                        <td colspan="3" style="border: 1px solid black">Número(s)</td>

                    </tr>
                    <tr>
                        <td style="border: 1px solid black"><?= $data['id_manu']; ?></td>
                        <td style="border: 1px solid black"><?php echo $data['tipo']; ?></td>
                        <td colspan="3" style="border: 1px solid black"><?php echo $data['num_doc']; ?></td>
                    </tr>
                    <tr>
                        <td style="text-align: left;border: 1px solid black">Valor factura(s)</td>
                        <td style="border: 1px solid black">Valor IVA</td>
                        <td style="border: 1px solid black">Base</td>
                        <td style="border: 1px solid black">Descuentos</td>
                        <td style="border: 1px solid black">Neto</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid black"><?php echo number_format((float)($data['valor_pago'] ?? 0), 2, ',', '.'); ?></td>
                        <td style="border: 1px solid black"><?php echo number_format((float)($data['valor_iva'] ?? 0), 2, ',', '.'); ?></td>
                        <td style="border: 1px solid black"><?php echo number_format((float)($data['valor_base'] ?? 0), 2, ',', '.'); ?></td>
                        <td style="border: 1px solid black"><?php echo number_format((float)($descuentos['dcto'] ?? 0), 2, ',', '.'); ?></td>
                        <td style="border: 1px solid black">
                            <?php echo number_format((float)($data['valor_pago'] ?? 0) - (float)($descuentos['dcto'] ?? 0), 2, ',', '.'); ?>
                        </td>
                    </tr>
                </table>
                </br>
                <?php
            }
        }
        ?>
        <?php if ($documento['id_tipo_doc'] == '9') { ?>
            <div class="row">
                <div class="col-12">
                    <div style="text-align: left">
                        <div><strong>Detalle facturadores: </strong></div>
                    </div>
                </div>
            </div>
            <table class="table-bordered bg-light" style="width:100% !important; border-collapse: collapse;">
                <tr>
                    <td style="text-align: left;border: 1px solid black">Dcocumento</td>
                    <td style='border: 1px solid black'>Nombre</td>
                    <td style='border: 1px solid black'>Valor arqueo</td>
                    <td style='border: 1px solid black'>Valor entregado</td>
                </tr>
                <?php
                $total_pago = 0;
                foreach ($facturadores as $fac) {
                    echo "<tr style='border: 1px solid black'>
                <td class='text-start' style='border: 1px solid black'>" . $fac['id_tercero'] . "</td>
                <td class='text-start' style='border: 1px solid black'>" . $fac['facturador'] . "</td>
                <td class='text-end' style='border: 1px solid black'>" . number_format((float)($fac['valor_fac'] ?? 0), 2, ',', '.') . "</td>
                <td class='text-end' style='border: 1px solid black'>" . number_format((float)($fac['valor_arq'] ?? 0), 2, ',', '.') . "</td>
                </tr>";
                }
                ?>
            </table>
        <?php }
        ?>
        </br>
        <div class="row">
            <div class="col-12">
                <div style="text-align: left">
                    <div><strong>Forma de pago: </strong></div>
                </div>
            </div>
        </div>
        <table class="table-bordered bg-light" style="width:100% !important; border-collapse: collapse;">
            <tr>
                <td style="text-align: left;border: 1px solid black">Banco</td>
                <td style='border: 1px solid black'>Cuenta</td>
                <td style='border: 1px solid black'>Forma de pago</td>
                <td style='border: 1px solid black'>Documento</td>
                <td style='border: 1px solid black'>Valor</td>
            </tr>
            <?php
            $total_pago = 0;
            foreach ($formapago as $pg) {
                echo "<tr style='border: 1px solid black'>
                <td class='text-start' style='border: 1px solid black'>" . $pg['nom_banco'] . "</td>
                <td class='text-start' style='border: 1px solid black'>" . $pg['nombre'] . "</td>
                <td class='text-start' style='border: 1px solid black'>" . $pg['forma_pago'] . "</td>
                <td class='text-start' style='border: 1px solid black'>" . $pg['documento'] . "</td>
                <td class='text-end' style='border: 1px solid black'>" . number_format((float)($pg['valor'] ?? 0), 2, ',', '.') . "</td>
                </tr>";
                if ($pg['id_forma_pago'] == 2) {
                    $id_forma = 2;
                }
            }
            ?>
        </table>
        </br>
        <div class="row">
            <div class="col-12">
                <div style="text-align: left">
                    <div><strong>Movimiento contable: </strong></div>
                </div>
            </div>
        </div>
        <table class="table-bordered bg-light" style="width:100% !important; border-collapse: collapse;">
            <?php
            if (true) {
                ?>
                <tr>
                    <td style="text-align: left;border: 1px solid black">Cuenta</td>
                    <td style='border: 1px solid black'>Nombre</td>
                    <td style='border: 1px solid black'>Ccnit</td>
                    <td style='border: 1px solid black'>Debito</td>
                    <td style='border: 1px solid black'>Crédito</td>
                </tr>
                <?php
                $tot_deb = 0;
                $tot_cre = 0;
                foreach ($movimiento as $mv) {
                    $ccnit = $mv['nit_tercero'];
                    $name = $esNomina && $mv['debito'] > 0 ? $mv['nom_tercero'] : "";
                    echo "<tr style='border: 1px solid black'>
                    <td class='text-start' style='border: 1px solid black'>" . $mv['cuenta'] . "</td>
                    <td class='text-start' style='border: 1px solid black'>" . $mv['nombre'] . " <span style='color: #808080; font-size: 70%; font-style: italic;'>" . $name . "</span></td>
                    <td class='text-start' style='border: 1px solid black'>" . $ccnit . "</td>
                    <td class='text-end' style='border: 1px solid black;text-align: right'>" . number_format((float)($mv['debito'] ?? 0), 2, ",", ".") . "</td>
                    <td class='text-end' style='border: 1px solid black;text-align: right'>" . number_format((float)($mv['credito'] ?? 0), 2, ",", ".") . "</td>
                    </tr>";
                    $tot_deb += $mv['debito'];
                    $tot_cre += $mv['credito'];
                }
                ?>
                <tr>
                    <td style="text-align: left;border: 1px solid black" colspan="3">Sumas iguales</td>
                    <td class='text-end' style='border: 1px solid black;text-align: right'>
                        <?php echo number_format($tot_deb, 2, ",", "."); ?>
                    </td>
                    <td class='text-end' style='border: 1px solid black;text-align: right'>
                        <?php echo number_format($tot_cre, 2, ",", "."); ?>
                    </td>
                </tr>
                <?php
            } else {
                ?>
                <tr>
                    <td style="text-align: left;border: 1px solid black">Cuenta</td>
                    <td style='border: 1px solid black'>Nombre</td>
                    <td style='border: 1px solid black'>Debito</td>
                    <td style='border: 1px solid black'>Crédito</td>
                </tr>
                <?php
                $tot_deb = 0;
                $tot_cre = 0;

                foreach ($movimiento as $mv) {
                    $name = $esNomina ? "" : $mv['nom_tercero'];
                    echo "<tr style='border: 1px solid black'>
                <td class='text-start' style='border: 1px solid black'>" . $mv['cuenta'] . "</td>
                <td class='text-start' style='border: 1px solid black'>" . $mv['nombre'] . " <span style='color: gray'>" . $name . "</span></td>
                <td class='text-end' style='border: 1px solid black;text-align: right'>" . number_format((float)($mv['debito'] ?? 0), 2, ",", ".") . "</td>
                <td class='text-end' style='border: 1px solid black;text-align: right'>" . number_format((float)($mv['credito'] ?? 0), 2, ",", ".") . "</td>
                </tr>";
                    $tot_deb += $mv['debito'];
                    $tot_cre += $mv['credito'];
                }
                ?>
                <tr>
                    <td style="text-align: left;border: 1px solid black" colspan="2">Sumas iguales</td>
                    <td class='text-end' style='border: 1px solid black;text-align: right'>
                        <?php echo number_format($tot_deb, 2, ",", "."); ?>
                    </td>
                    <td class='text-end' style='border: 1px solid black;text-align: right'>
                        <?php echo number_format($tot_cre, 2, ",", "."); ?>
                    </td>
                </tr>
                <?php
            }
            ?>

        </table>
        </br>
        <?= $firmas ?>
        </br> </br>
    </div>
    <div class="page-break"></div>
    <?php
    if (isset($ips['id_tercero_api']) && $id_tercero == $ips['id_tercero_api']) {
        $id_terceros = $ids_terceros ?? 0;
    } else {
        $id_terceros = $id_tercero;
    }
    try {
        $pdo = \Config\Clases\Conexion::getConexion();
        $sql = "SELECT
                    IF(`fac_facturacion`.`num_efactura` IS NULL,`fac_facturacion`.`num_factura`, CONCAT(`prefijo`, `num_efactura`)) AS `num_factura`      
                    , 'FACTURACION SERVICIOS' AS `detalle` 
                    , `fec_factura`
                    , `val_factura`
                    , `val_copago` AS `vr_arqueo_pendiente`
                    , `fac_facturacion`.`id_usr_crea`
                FROM `fac_facturacion`
                    INNER JOIN `seg_usuarios_sistema` ON (`seg_usuarios_sistema`.`id_usuario` = `fac_facturacion`.`id_usr_crea`)
                    INNER JOIN `tb_terceros` ON (`tb_terceros`.`nit_tercero` = `seg_usuarios_sistema`.`num_documento`)
                    LEFT JOIN (SELECT `fac_arqueo_detalles`.`id_factura`   
                        FROM `fac_arqueo_detalles`
                        INNER JOIN `fac_arqueo` ON (`fac_arqueo_detalles`.`id_arqueo` = `fac_arqueo`.`id_arqueo`)
                        WHERE `fac_arqueo`.`estado` >=2 AND `id_factura` IS NOT NULL ) AS `arqueo` ON `fac_facturacion`.`id_factura`=`arqueo`.`id_factura`
                WHERE `fac_facturacion`.`fec_factura` >= '2025-08-01' AND `fac_facturacion`.`estado` >=2 AND `fac_facturacion`.`val_copago` >0 AND `arqueo`.`id_factura` IS NULL AND `id_tercero_api` IN ($id_terceros)
                UNION ALL     
                SELECT
                    IF(`num_efactura` IS NULL,`num_factura`,CONCAT(`prefijo`, `num_efactura`)) AS `num_factura` 
                    , 'VENTA FARMACIA' AS `detalle`    
                    , `fec_venta`
                    , `val_factura`
                    , `val_factura`-`val_descuento` AS `vr_arqueo_pendiente`
                    , `far_ventas`.`id_usr_crea`
                FROM `far_ventas`
                INNER JOIN `seg_usuarios_sistema` ON (`seg_usuarios_sistema`.`id_usuario` = `far_ventas`.`id_usr_crea`)
                INNER JOIN `tb_terceros` ON (`tb_terceros`.`nit_tercero` = `seg_usuarios_sistema`.`num_documento`)
                    LEFT JOIN ( SELECT `fac_arqueo_detalles`.`id_venta`   
                        FROM `fac_arqueo_detalles`
                        INNER JOIN `fac_arqueo` ON (`fac_arqueo_detalles`.`id_arqueo` = `fac_arqueo`.`id_arqueo`)
                        WHERE `fac_arqueo`.`estado` >=2  AND `id_venta` IS NOT NULL   ) AS `arqueo` ON (`far_ventas`.`id_venta`=`arqueo`.`id_venta`)
                WHERE `fec_venta` >= '2025-08-01' AND `far_ventas`.`estado` = 2 AND `arqueo`.`id_venta` IS NULL AND `id_tercero_api` IN ($id_terceros)";
        $res = $cmd->query($sql);
        $pendientes = $res->fetchAll();
        $res->closeCursor();
        unset($res);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    if (!empty($pendientes) && $tipo == '9') {
        ?>
        <div class="px-2 " style="width:90% !important;margin: 0 auto;">
            <table style="width: 100%; border-collapse: collapse;" class="page_break_avoid table-bordered bg-light" border="1">
                <tr>
                    <th colspan="4">ANEXO</th>
                </tr>
                <tr style="text-align: center;">
                    <td>
                        No. FACTURA
                    </td>
                    <td>
                        DETALLE
                    </td>
                    <td>
                        FECHA
                    </td>
                    <td>
                        VAL. PENDIENTE
                    </td>
                </tr>
                <tbody style="text-align: left; padding: 2px;">
                    <?php foreach ($pendientes as $p) { ?>
                        <tr>
                            <td><?= $p['num_factura']; ?></td>
                            <td><?= $p['detalle']; ?></td>
                            <td><?= $p['fec_factura']; ?></td>
                            <td style="text-align: right;"><?= '$ ' . number_format((float)($p['vr_arqueo_pendiente'] ?? 0), 2, ',', '.'); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="page-break"></div>
        <?php
    }
    $html_doc .= ob_get_clean();
    ob_start();
    if ($tipo == '4') {
        $f_exp = explode('-', $fecha);
        $cadena = [];
        $cad_rubros = [];

        foreach ($rubros as $rp) {
            $cadena[] = $rp['rubro'] . ' - ' . $rp['nom_rubro'];
            $cad_rubros[] = $rp['rubro'] . '-' . $rp['nom_rubro'] . '; según Registro Presupuestal: ' . $rp['id_manu'];
        }
        $cadena = implode(',', $cadena);
        $cad_rubros = implode(',', $cad_rubros);
        $firmas = $reportes->getFormFirmas($elabora, $id_modulo, $fecha, 'REVA', $tercero_nombre);
        $html_reva = $reportes->getEncabezado($empresa, 'REVA', $id_modulo);
        ?>
        <div class="px-2 " style="width:90% !important;margin: 0 auto;">
            <table style="width: 100%;" class="page_break_avoid">
                <thead>
                    <tr>
                        <td>
                            <?= $html_reva; ?>
                        </td>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="text-align:justify">
                            <br>
                            <p style="text-align:center;"><b>RESOLUCIÓN No.: <?php echo $num_resolucion; ?></b></p>
                            <p style="text-align:center;"><b><?= $f_exp[2] . '-' . $meses[$f_exp[1]] . '-' . $f_exp[0] ?></b>
                            </p>
                            <p style="text-align:center;">Por medio de la cual se ordena un pago</p>
                            <p>EL(LA) <?= $aprobo_cargo; ?> DE EL(LA) <?= $ips['nombre'] ?> EN USO DE SUS FACULTADES
                                CONSTITUCIONALES, LEGALES Y ESTATUTARIAS Y CONSIDERANDO</p>
                            <p>Que, dentro del presupuesto de gastos de el(la) <?= $ips['nombre'] ?>, para la vigencia fiscal
                                del año <?= $vigencia ?>, se encuentra previsto un(os) rubro(s) radicado bajo código(s):
                                <?= $cadena ?>.
                            </p>
                            <p>Que durante la presente vigencia se generaron obligaciones por concepto de:
                                <?= mb_strtoupper($documento['detalle']); ?>, para lo cual se expidieron los respectivos actos
                                administrativos.
                            </p>
                            <p>Por lo anteriormente expuesto:</p>
                            <p style="text-align:center;"><b>RESUELVE</b></p>
                            <p>ARTICULO PRIMERO: Reconocer y ordenar el pago al TESORERO GENERAL, a favor de I<?= $tercero; ?>
                                por la suma de <?php echo $enletras . "  ($" . number_format($total, 2, ",", ".") . ')'; ?> por
                                concepto de <?= mb_strtoupper($documento['detalle']); ?>.</p>
                            <p>ARTICULO SEGUNDO: El valor reconocido en el artículo primero se imputará al (los) rubro(s)
                                <?= $cad_rubros; ?>.
                            </p>
                            <p>ARTICULO TERCERO: Entréguese copia de la presente resolución con sus respectivos anexos para su
                                correspondiente pago a la oficina de Tesorería de el(la) <?= $ips['nombre'] ?> para lo de su
                                competencia.</p>
                            <p style="text-align:center; padding-bottom:30px;"><b>COMUNÍQUESE Y CÚMPLASE.</b></p>
                            <p style="padding-bottom:30px;">Dada en <?= $ips['nom_municipio'] ?>, a los <?= $f_exp[2] ?> días
                                del mes de <?= $meses[$f_exp[1]] ?> del año <?= $f_exp[0] ?>.</p>
                            <div class="row">
                                <div class="col-12">
                                    <div style="text-align: center;">
                                        <?= $firmas ?>
                                    </div>
                                    <br>
                                </div>
                            </div>
                        </td>
                    </tr>
                </tbody>
                <tfoot style="font-size: 10px; color: #aab7b8; text-align: center;">
                    <tr>
                        <td>
                            <?php
                            if ($_SESSION['nit_emp'] == '900190473') {
                                ?>
                                <?= $ips['nombre'] ?><br>
                                Sede Administrativa calle 26 No 8-114<br>
                                Sede Asistencial carrera 1 con calle 18 esquina vía Pupiales<br>
                                Fax 773 2413 - Teléfono 773 2394 Página web: www.ipsipialesese.gov.co<br>
                                Correo electrónico: gerencia@ipsmunicipalese.gov.co<br>
                                Ipiales Nariño
                            <?php } ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php
    }
    $html_res .= ob_get_clean();
}
?>
<div class="contenedor bg-light" id="areaImprimir">
    <style>
        /* CSS para replicar la clase .row */
        .row-custom {
            display: flex;
            flex-wrap: wrap;
            margin-right: -15px;
            margin-left: -15px;
        }

        .row-custom>div {
            padding-right: 15px;
            padding-left: 15px;
        }

        /* Opcional: columnas */
        .col-6-custom {
            flex: 0 0 50%;
            /* Toma el 50% del ancho */
            max-width: 50%;
            /* Limita el ancho máximo al 50% */
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            /* Se añade rotación */
            font-size: 100px;
            color: rgba(255, 0, 0, 0.2);
            /* Cambia la opacidad para que sea tenue */
            z-index: 1000;
            pointer-events: none;
            /* Para que no interfiera con el contenido */
            white-space: nowrap;
            /* Evita que el texto se divida en varias líneas */
        }

        /* Estilos específicos para la impresión */
        @media print {

            body {
                position: relative;
            }

            .watermark {
                position: fixed;
                /* Cambiar a 'fixed' para impresión */
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%) rotate(-45deg);
                font-size: 100px;
                color: rgba(255, 0, 0, 0.2);
                /* Asegura que el color y opacidad se mantengan */
                z-index: -1;
                /* Colocar detrás del contenido impreso */
            }

            .page-break {
                page-break-after: always;
            }
        }
    </style>
    <?php
    echo $html_doc;
    ?>
</div>
<div class="contenedor bg-light" id="imprimeResolucion" style="display: none;">
    <style>
        @media print {
            body {
                margin: 0;
                padding: 0;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                page-break-inside: auto;
            }

            thead {
                display: table-header-group;
            }

            tfoot {
                display: table-footer-group;
            }

            tbody {
                display: table-row-group;
            }

            tfoot tr {
                page-break-inside: avoid;
                padding-bottom: 50px;
                width: 100%;
                text-align: center;
            }

            tr {
                page-break-inside: avoid;
            }
        }
    </style>
    <?php
    echo $html_res;
    ?>
</div>