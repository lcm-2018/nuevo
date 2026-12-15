<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';
include_once '../../../financiero/consultas.php';
$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];

use Config\Clases\Plantilla;
use Src\Common\Php\Clases\Permisos;

$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);

// Div de acciones de la lista
$id_ctb_doc = $_POST['id_doc'];
$anulados = $_POST['anulados'];
$id_vigencia = $_SESSION['id_vigencia'];
$start = isset($_POST['start']) ? intval($_POST['start']) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;
$limit = "";
if ($length != -1) {
    $limit = "LIMIT $start, $length";
}
$col = $_POST['order'][0]['column'] + 1;
$dir = $_POST['order'][0]['dir'];

//----------- filtros--------------------------

$andwhere = " ";

if (isset($_POST['id_manu']) && $_POST['id_manu']) {
    $andwhere .= $_POST['option'] == 0 ? " AND ctb_doc.id_manu LIKE '%" . $_POST['id_manu'] . "%'" : " AND ctb_doc.id_manu = '" . $_POST['id_manu'] . "'";
}
if (isset($_POST['fec_ini']) && $_POST['fec_ini'] && isset($_POST['fec_fin']) && $_POST['fec_fin']) {
    $andwhere .= " AND ctb_doc.fecha BETWEEN '" . $_POST['fec_ini'] . "' AND '" . $_POST['fec_fin'] . "'";
}
if (isset($_POST['rp']) && $_POST['rp']) {
    $andwhere .= " AND pto_crp.id_manu LIKE '%" . $_POST['rp'] . "%'";
}
if (isset($_POST['tercero']) && $_POST['tercero']) {
    $andwhere .= " AND tb_terceros.nom_tercero LIKE '%" . $_POST['tercero'] . "%'";
}
if (isset($_POST['estado']) && strlen($_POST['estado'])) {
    if ($_POST['estado'] == "-1") {
        $andwhere .= " AND ctb_doc.estado>=" . $_POST['estado'];
    } else {
        $andwhere .= " AND ctb_doc.estado=" . $_POST['estado'];
    }
}

//-------------------------------------------------------------------------
// Definir la parte FROM/WHERE compartida para evitar repetir los JOINs
$fromJoins = "FROM
                `ctb_doc`
                LEFT JOIN `ctb_fuente` 
                    ON (`ctb_doc`.`id_tipo_doc` = `ctb_fuente`.`id_doc_fuente`)
                LEFT JOIN `pto_cop_detalle` 
                    ON (`pto_cop_detalle`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                LEFT JOIN `pto_crp_detalle` 
                    ON (`pto_cop_detalle`.`id_pto_crp_det` = `pto_crp_detalle`.`id_pto_crp_det`)
                LEFT JOIN `pto_crp` 
                    ON (`pto_crp_detalle`.`id_pto_crp` = `pto_crp`.`id_pto_crp`)
                LEFT JOIN `tb_terceros` 
                    ON (`ctb_doc`.`id_tercero` = `tb_terceros`.`id_tercero_api`)
                LEFT JOIN `ctb_factura` 
                    ON (`ctb_factura`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                LEFT JOIN 
                    (SELECT `id_ctb_doc` FROM (
                        SELECT
                            `pto_cop_detalle`.`id_ctb_doc`
                        FROM
                            `pto_pag_detalle`
                            INNER JOIN `pto_cop_detalle` 
                                ON (`pto_pag_detalle`.`id_pto_cop_det` = `pto_cop_detalle`.`id_pto_cop_det`)
                            INNER JOIN `ctb_doc`
                                ON (`pto_pag_detalle`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
                        WHERE `ctb_doc`.`estado` > 0
                        UNION
                        SELECT `t`.`cnom` AS `id_ctb_doc`
                        FROM `nom_nomina_pto_ctb_tes` `t`
                        INNER JOIN `ctb_doc` `d` ON (`t`.`ceva` = `d`.`id_ctb_doc`)
                        WHERE `t`.`cnom` IS NOT NULL AND `d`.`estado` > 0
                        UNION
                        SELECT `d`.`id_ctb_doc_tipo3` AS `id_ctb_doc`
                        FROM `ctb_doc` `d`
                        WHERE `d`.`id_tipo_doc` = 4 AND `d`.`estado` > 0 AND `d`.`id_ctb_doc_tipo3` IS NOT NULL
                    ) AS `pag_union`
                    GROUP BY `id_ctb_doc`) AS `pag`
                    ON (`pag`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
            WHERE (`ctb_doc`.`id_tipo_doc` = $id_ctb_doc AND `ctb_doc`.`id_vigencia` = $id_vigencia) $andwhere";

$whereBase = "WHERE (`ctb_doc`.`id_tipo_doc` = $id_ctb_doc AND `ctb_doc`.`id_vigencia` = $id_vigencia)";

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    
    // 1. Consulta principal paginada
    $sql = "SELECT
                `pto_crp`.`id_manu` AS `id_crp`
                , `ctb_doc`.`id_ctb_doc`
                , `ctb_doc`.`id_manu`
                , `ctb_factura`.`id_tipo_doc` AS `tipo`
                , `ctb_factura`.`id_cta_factura` AS `id_fac`
                , `ctb_doc`.`fecha`
                , `ctb_doc`.`detalle`
                , `ctb_doc`.`id_tercero`
                , `tb_terceros`.`nom_tercero`
                , `tb_terceros`.`nit_tercero`
                , `ctb_doc`.`estado`
                , `ctb_fuente`.`cod`
                , `ctb_fuente`.`nombre`
                , `pag`.`id_ctb_doc` AS `pag`
                , `tb_terceros`.`nom_tercero` AS `nom_tercero`
                , `tb_terceros`.`nit_tercero` AS `nit_tercero`
            $fromJoins
            GROUP BY `ctb_doc`.`id_ctb_doc`
            ORDER BY $col $dir $limit";
    $rs = $cmd->query($sql);
    $listappto = $rs ? $rs->fetchAll() : [];
    $rs->closeCursor();
    unset($rs);
    
    // 2. Conteo con filtros aplicados (recordsFiltered)
    $sql = "SELECT COUNT(DISTINCT `ctb_doc`.`id_ctb_doc`) AS `total` $fromJoins";
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecordsFilter = $total['total'] ?? 0;
    $rs->closeCursor();
    unset($rs);
    
    // 3. Conteo total sin filtros adicionales (recordsTotal) - consulta simplificada
    $sql = "SELECT COUNT(*) AS `total` FROM `ctb_doc` $whereBase";
    $rs = $cmd->query($sql);
    $total = $rs ? $rs->fetch() : null;
    $totalRecords = $total['total'] ?? 0;
    $rs->closeCursor();
    unset($rs);
    
} catch (PDOException $e) {
    echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
}

// consultar la fecha de cierre del periodo del módulo de presupuesto 
$fecha_cierre = fechaCierre($_SESSION['vigencia'], 55, $cmd);

// Extraer los IDs de los documentos de la página actual para filtrar consultas secundarias
$ids_pagina = [];
if (!empty($listappto)) {
    foreach ($listappto as $lp) {
        $ids_pagina[] = intval($lp['id_ctb_doc']);
    }
}

$diferenciasLookup = [];
$equivalenteLookup = [];
$saldosCopLookup = [];
$liberacionesActivasLookup = [];
$fecha_actual = (new DateTime('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');

if (!empty($ids_pagina)) {
    $idsIn = implode(',', $ids_pagina);
    
    // consulto la diferencia de la suma debito credito de la tabla ctb_libaux
    // SOLO para los documentos de la página actual
    try {
        $sql = "SELECT
                    `id_ctb_doc`
                    ,SUM(`debito`) AS `debito`
                    , SUM(`credito`) AS `credito`
                    , SUM(`debito` - `credito`) AS `diferencia`
                FROM
                    `ctb_libaux`
                WHERE `id_ctb_doc` IN ($idsIn)
                GROUP BY `id_ctb_doc`";
        $rs = $cmd->query($sql);
        $diferencias = $rs->fetchAll();
        $rs->closeCursor();
        unset($rs);
        // Crear lookup table indexada para búsquedas O(1)
        $diferenciasLookup = array_column($diferencias, null, 'id_ctb_doc');
        unset($diferencias);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }
    
    // Consultar equivalentes electrónicos SOLO para los documentos de la página actual
    try {
        $sql = "SELECT
                    `id_soporte`, `id_factura_no`, `shash`, `referencia`, `fecha`
                FROM
                    `seg_soporte_fno`
                WHERE `id_factura_no` IN ($idsIn)";
        $rs = $cmd->query($sql);
        $equivalente = $rs->fetchAll();
        $rs->closeCursor();
        unset($rs);
        // Crear lookup table indexada para búsquedas O(1)
        $equivalenteLookup = array_column($equivalente, null, 'id_factura_no');
        unset($equivalente);
    } catch (PDOException $e) {
        echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
    }

    // Para causaciones (id_tipo_doc = 3), consultar saldo presupuestal pto_cop_detalle vs pto_pag_detalle
    if ((int)$id_ctb_doc === 3) {
        try {
            $sql = "SELECT
                        `cop`.`id_ctb_doc`,
                        SUM(IFNULL(`cop`.`valor`, 0) - IFNULL(`cop`.`valor_liberado`, 0)) AS `val_cop`,
                        SUM(IFNULL(`pag`.`val_pag`, 0)) AS `val_pag`
                    FROM `pto_cop_detalle` AS `cop`
                    LEFT JOIN (
                        SELECT
                            `pd`.`id_pto_cop_det`,
                            SUM(IFNULL(`pd`.`valor`, 0) - IFNULL(`pd`.`valor_liberado`, 0)) AS `val_pag`
                        FROM `pto_pag_detalle` AS `pd`
                        INNER JOIN `ctb_doc` AS `dp`
                            ON (`pd`.`id_ctb_doc` = `dp`.`id_ctb_doc`)
                        WHERE `dp`.`estado` > 0
                        GROUP BY `pd`.`id_pto_cop_det`
                    ) AS `pag`
                        ON (`pag`.`id_pto_cop_det` = `cop`.`id_pto_cop_det`)
                    WHERE `cop`.`id_ctb_doc` IN ($idsIn)
                    GROUP BY `cop`.`id_ctb_doc`";
            $rs = $cmd->query($sql);
            $saldosCop = $rs->fetchAll(PDO::FETCH_ASSOC);
            $rs->closeCursor();
            unset($rs);
            $saldosCopLookup = array_column($saldosCop, null, 'id_ctb_doc');
            unset($saldosCop);
        } catch (PDOException $e) {
            echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
        }

        try {
            $sql = "SELECT DISTINCT `d`.`id_ctb_doc_tipo3`
                    FROM `ctb_doc` AS `d`
                    INNER JOIN `ctb_fuente` AS `f`
                        ON (`d`.`id_tipo_doc` = `f`.`id_doc_fuente`)
                    WHERE `f`.`cod` = 'NCON'
                        AND `d`.`estado` > 0
                        AND `d`.`id_ctb_doc_tipo3` IN ($idsIn)";
            $rs = $cmd->query($sql);
            $libDocs = $rs->fetchAll(PDO::FETCH_COLUMN);
            $rs->closeCursor();
            unset($rs);
            $liberacionesActivasLookup = array_flip($libDocs);
            unset($libDocs);
        } catch (PDOException $e) {
            echo $e->getCode() == 2002 ? 'Sin Conexión a Mysql (Error: 2002)' : 'Error: ' . $e->getCode();
        }
    }
}

$data = [];
if (!empty($listappto)) {
    foreach ($listappto as $lp) {
        $valor_debito = 0;
        $id_ctb = $lp['id_ctb_doc'];
        $id_fac = $lp['id_fac'];
        $estado = $lp['estado'];
        $tercero = $lp['nom_tercero'] != '' ? $lp['nom_tercero'] : '---';

        $editar = $detalles = $borrar = $imprimir = $enviar = $acciones = $dato = $imprimir = $anular = $cerrar = $liberar = null;
        // Búsqueda O(1) usando lookup table indexada
        if (isset($diferenciasLookup[$id_ctb])) {
            $valor_debito = $diferenciasLookup[$id_ctb]['debito'];
            $dif = $diferenciasLookup[$id_ctb]['diferencia'];
        } else {
            $valor_debito = 0;
            $dif = 0;
        }
        if ($dif != 0) {
            $valor_total = 'Error';
        } else {
            $valor_total = number_format($valor_debito, 2, ',', '.');
        }
        // Consulto el numero de registro presupuestal asociado al documento
        $id_manu_rp = $lp['id_crp'] != '' ? $lp['id_crp'] : '-';

        $fecha = date('Y-m-d', strtotime($lp['fecha']));

        $base = base64_encode($id_ctb . '|' . $id_ctb_doc);
        if ($permisos->PermisosUsuario($opciones, 5501, 1) || $id_rol == 1) {
            $detalles = '<a text ="' . $base . '" onclick="cargarListaDetalle(this)" class="btn btn-outline-warning btn-xs rounded-circle me-1 shadow"  title="Detalles"><span class="fas fa-eye "></span></a>';
        }
        if ($permisos->PermisosUsuario($opciones, 5501, 3) || $id_rol == 1) {
            //$editar = '<a class="btn btn-outline-primary btn-xs rounded-circle me-1 shadow editar" title="Editar" text="' . $id_ctb . '"><span class="fas  fa-pencil-alt "></span></a>';
        }
        if ($permisos->PermisosUsuario($opciones, 5501, 4) || $id_rol == 1) {
            $borrar = '<a value="' . $id_ctb . '" onclick="eliminarRegistroDoc(' . $id_ctb . ')" class="btn btn-outline-danger btn-xs rounded-circle me-1 shadow "  title="Eliminar"><span class="fas fa-trash-alt "></span></a>';
        }
        if ($permisos->PermisosUsuario($opciones, 5501, 5) || $id_rol == 1) {
            if ($fecha <= $fecha_cierre) {
                $anular = null;
                $cerrar = null;
                $borrar = null;
            } else if ($lp['pag'] != '' || isset($liberacionesActivasLookup[$id_ctb])) {
                $anular = null;
                $cerrar = null;
            } else {
                if ($estado == 1) {
                    $cerrar = '<a value="' . $id_ctb . '" class="btn btn-outline-info btn-xs rounded-circle me-1 shadow" onclick="CierraDocCtb(' . $id_ctb . ')" title="Cerrar"><span class="fas fa-lock "></span></a>';
                } else {
                    $cerrar = '<a value="' . $id_ctb . '" class="btn btn-outline-secondary btn-xs rounded-circle me-1 shadow" onclick="abrirDocumentoCtb(' . $id_ctb . ')" title="Abrir"><span class="fas fa-unlock "></span></a>';
                }
                $anular = '<a value="' . $id_ctb . '" class="btn btn-outline-danger btn-xs rounded-circle me-1 shadow" onclick="anularDocumentoCont(' . $id_ctb . ');" title="Anular"><span class="fas fa-ban "></span></a>';
            }
        }
        if (
            (int)$id_ctb_doc === 3
            && $estado == 2
            && $fecha_actual > $fecha_cierre
            && ($permisos->PermisosUsuario($opciones, 5501, 2) || $permisos->PermisosUsuario($opciones, 5501, 3) || $permisos->PermisosUsuario($opciones, 5501, 5) || $id_rol == 1)
        ) {
            $saldoPagar = isset($saldosCopLookup[$id_ctb])
                ? round((float)$saldosCopLookup[$id_ctb]['val_cop'] - (float)$saldosCopLookup[$id_ctb]['val_pag'], 2)
                : 0;
            if ($saldoPagar > 0) {
                $liberar = '<a value="' . $id_ctb . '" onclick="abrirLiberarCausacion(' . $id_ctb . ')" class="btn btn-outline-success btn-xs rounded-circle me-1 shadow" title="Liberar saldo ($ ' . number_format($saldoPagar, 2, ',', '.') . ')"><span class="fas fa-arrow-alt-circle-left "></span></a>';
            }
        }
        if ($permisos->PermisosUsuario($opciones, 5501, 6) || $id_rol == 1) {
            $imprimir = '<a value="' . $id_ctb . '" onclick="imprimirFormatoDoc(' . $lp['id_ctb_doc'] . ')" class="btn btn-outline-success btn-xs rounded-circle me-1 shadow " title="Detalles"><span class="fas fa-print "></span></a>';
        }

        if ($estado == 2 || $estado == 0) {
            $editar = null;
            $borrar = null;
        }
        $enviar = null;
        if ($fecha < '2023-02-16') {
            $enviar = null;
        } else {
            if ($lp['tipo'] == 3) {
                $disabled = $estado == 2 ? '' : 'disabled';
                // Búsqueda O(1) usando lookup table indexada
                $equivalenteData = $equivalenteLookup[$id_ctb] ?? null;
                $hash = $equivalenteData['shash'] ?? '';
                if ($equivalenteData !== null && $hash != '') {
                    $enviar = '<a onclick="VerSoporteElectronico(' . $equivalenteData['id_soporte'] . ')" class="btn btn-outline-danger btn-xs rounded-circle me-1 shadow" title="VER DOCUMENTO"><span class="far fa-file-pdf "></span></a>';
                } else {
                    $enviar = '<button value="' . $id_ctb . '" onclick="EnviaDocumentoSoporte(this)" class="btn btn-outline-info btn-xs rounded-circle me-1 shadow" title="REPORTAR FACTURA" ' . $disabled . '><span class="fas fa-paper-plane "></span></button>';
                }
            }
        }
        if ($estado == 0) {
            $anular = null;
            $enviar = null;
            $cerrar = null;
            $detalles = null;
            $liberar = null;
            $dato = '<span class="badge rounded-pill text-bg-secondary">Anulado</span>';
        }

        $data[] = [

            'numero' => $lp['id_manu'],
            'rp' => $id_manu_rp,
            'fecha' => $fecha,
            'tercero' => $tercero,
            'valor' => '<div class="text-end">' . $valor_total . '</div>',
            'botones' => '<div class="text-center" style="position:relative">' . $editar . $detalles . $borrar . $imprimir . $enviar . $cerrar . $anular . $liberar . $dato . '</div>',
        ];
    }
}
$cmd = null;
$datos = [
    "data" => $data,
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $totalRecordsFilter

];


echo json_encode($datos);
