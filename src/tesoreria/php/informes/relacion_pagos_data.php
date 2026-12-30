<?php

function calcularDVRelacionPagos($nit): string
{
    if (empty($nit)) {
        return '';
    }
    $factores = [3, 7, 13, 17, 19, 23, 29, 37, 41, 43, 47, 53, 59, 67, 71];
    $nit = preg_replace('/\D/', '', strval($nit)) ?? '';
    if ($nit === '') {
        return '';
    }
    $len = strlen($nit);
    $suma = 0;
    for ($i = 0; $i < $len && $i < count($factores); $i++) {
        $suma += intval($nit[$len - 1 - $i]) * $factores[$i];
    }
    $residuo = $suma % 11;
    return (string) (($residuo > 1) ? 11 - $residuo : $residuo);
}

function combinarValoresNcxpRP(array $ncxpIds, array $valoresPorNcxp): string
{
    if (count($ncxpIds) === 1) {
        $onlyId = reset($ncxpIds);
        return (string) ($valoresPorNcxp[$onlyId] ?? '');
    }

    $unicos = [];
    foreach ($ncxpIds as $idNcxp) {
        $raw = (string) ($valoresPorNcxp[$idNcxp] ?? '');
        if ($raw === '') {
            continue;
        }
        foreach (explode(' - ', $raw) as $item) {
            $item = trim($item);
            if ($item !== '') {
                $unicos[$item] = true;
            }
        }
    }

    if (empty($unicos)) {
        return '';
    }

    $lista = array_keys($unicos);
    sort($lista, SORT_STRING);
    return implode(' - ', $lista);
}

function obtenerDatosNcxpRelacionPagos(PDO $cmd, array $datos): array
{
    $vacio = [
        'mpio_causacion' => [],
        'cta_causacion' => [],
        'mpio_egreso' => [],
        'cta_egreso' => [],
    ];
    if (empty($datos)) {
        return $vacio;
    }

    $idsCausacion = [];
    $idsEgresoSinCaus = [];

    foreach ($datos as $row) {
        $idCaus = intval($row['id_causacion'] ?? 0);
        $idEg = intval($row['id_egreso'] ?? 0);
        if ($idCaus > 0) {
            $idsCausacion[$idCaus] = $idCaus;
        } elseif ($idEg > 0) {
            $idsEgresoSinCaus[$idEg] = $idEg;
        }
    }

    $causNcxpValidas = [];
    if (!empty($idsCausacion)) {
        foreach (array_chunk(array_values($idsCausacion), 500) as $chunk) {
            $inList = implode(',', array_map('intval', $chunk));
            $sqlVal = "SELECT d.id_ctb_doc
                       FROM ctb_doc d
                       INNER JOIN ctb_fuente f ON d.id_tipo_doc = f.id_doc_fuente
                       WHERE d.id_ctb_doc IN ($inList)
                         AND (d.id_tipo_doc = 3 OR f.cod = 'NCXP')
                         AND d.estado > 0";
            $rsVal = $cmd->query($sqlVal);
            if ($rsVal) {
                while ($r = $rsVal->fetch(PDO::FETCH_ASSOC)) {
                    $idDoc = intval($r['id_ctb_doc']);
                    $causNcxpValidas[$idDoc] = $idDoc;
                }
                $rsVal->closeCursor();
            }
        }
    }

    $egresoToNcxp = [];
    if (!empty($idsEgresoSinCaus)) {
        foreach (array_chunk(array_values($idsEgresoSinCaus), 500) as $chunk) {
            $inList = implode(',', array_map('intval', $chunk));
            $sqlRel = "SELECT DISTINCT
                            rel.id_doc_mov,
                            doc_ncxp.id_ctb_doc AS id_ncxp
                       FROM (
                           SELECT d.id_ctb_doc AS id_doc_mov, d.id_ctb_doc_tipo3 AS id_ncxp
                           FROM ctb_doc d
                           WHERE d.id_ctb_doc IN ($inList)
                             AND d.id_ctb_doc_tipo3 IS NOT NULL
                             AND d.id_ctb_doc_tipo3 > 0
                           UNION
                           SELECT trpc.id_doc_pag AS id_doc_mov, trpc.id_doc_cop AS id_ncxp
                           FROM tes_rel_pag_cop trpc
                           WHERE trpc.id_doc_pag IN ($inList)
                             AND trpc.id_doc_cop IS NOT NULL
                             AND trpc.id_doc_cop > 0
                       ) AS rel
                       INNER JOIN ctb_doc AS doc_ncxp ON rel.id_ncxp = doc_ncxp.id_ctb_doc
                       INNER JOIN ctb_fuente AS f_ncxp ON doc_ncxp.id_tipo_doc = f_ncxp.id_doc_fuente
                       WHERE (doc_ncxp.id_tipo_doc = 3 OR f_ncxp.cod = 'NCXP')
                         AND doc_ncxp.estado > 0";
            $rsRel = $cmd->query($sqlRel);
            if ($rsRel) {
                while ($r = $rsRel->fetch(PDO::FETCH_ASSOC)) {
                    $idMov = intval($r['id_doc_mov']);
                    $idNcxp = intval($r['id_ncxp']);
                    if ($idMov > 0 && $idNcxp > 0) {
                        $egresoToNcxp[$idMov][$idNcxp] = $idNcxp;
                    }
                }
                $rsRel->closeCursor();
            }
        }
    }

    $allNcxpIds = $causNcxpValidas;
    foreach ($egresoToNcxp as $ncxpSet) {
        foreach ($ncxpSet as $idNcxp) {
            $allNcxpIds[$idNcxp] = $idNcxp;
        }
    }

    if (empty($allNcxpIds)) {
        return $vacio;
    }

    try {
        $cmd->exec("SET SESSION group_concat_max_len = 65536");
    } catch (PDOException $e) {
        // Ignorar si no tiene permisos para ajustar la variable de sesión
    }

    $municipiosNcxp = [];
    $cuentasNcxp = [];

    foreach (array_chunk(array_values($allNcxpIds), 500) as $chunk) {
        $inNcxp = implode(',', array_map('intval', $chunk));

        $sqlMpio = "SELECT
                        cc.id_ctb_doc,
                        GROUP_CONCAT(DISTINCT tm.nom_municipio ORDER BY tm.nom_municipio SEPARATOR ' - ') AS municipios
                    FROM ctb_causa_costos cc
                    INNER JOIN far_centrocosto_area fca ON cc.id_area_cc = fca.id_area
                    INNER JOIN tb_centrocostos tc ON tc.id_centro = fca.id_centrocosto
                    INNER JOIN tb_sedes ts ON fca.id_sede = ts.id_sede
                    INNER JOIN tb_municipios tm ON ts.id_municipio = tm.id_municipio
                    WHERE cc.id_ctb_doc IN ($inNcxp)
                    GROUP BY cc.id_ctb_doc";
        $rsMpio = $cmd->query($sqlMpio);
        if ($rsMpio) {
            while ($r = $rsMpio->fetch(PDO::FETCH_ASSOC)) {
                $municipiosNcxp[intval($r['id_ctb_doc'])] = (string) ($r['municipios'] ?? '');
            }
            $rsMpio->closeCursor();
        }

        $sqlCtas = "SELECT
                        l.id_ctb_doc,
                        GROUP_CONCAT(DISTINCT p.cuenta ORDER BY p.cuenta SEPARATOR ' - ') AS cuentas
                    FROM ctb_libaux l
                    INNER JOIN ctb_pgcp p ON l.id_cuenta = p.id_pgcp
                    WHERE l.id_ctb_doc IN ($inNcxp)
                      AND IFNULL(l.debito, 0) > 0
                    GROUP BY l.id_ctb_doc";
        $rsCtas = $cmd->query($sqlCtas);
        if ($rsCtas) {
            while ($r = $rsCtas->fetch(PDO::FETCH_ASSOC)) {
                $cuentasNcxp[intval($r['id_ctb_doc'])] = (string) ($r['cuentas'] ?? '');
            }
            $rsCtas->closeCursor();
        }
    }

    $mpioCausacion = [];
    $ctaCausacion = [];
    foreach ($causNcxpValidas as $idCaus) {
        $mpioCausacion[$idCaus] = $municipiosNcxp[$idCaus] ?? '';
        $ctaCausacion[$idCaus] = $cuentasNcxp[$idCaus] ?? '';
    }

    $mpioEgreso = [];
    $ctaEgreso = [];
    foreach ($egresoToNcxp as $idEg => $ncxpSet) {
        $ncxpList = array_values($ncxpSet);
        $mpioEgreso[$idEg] = combinarValoresNcxpRP($ncxpList, $municipiosNcxp);
        $ctaEgreso[$idEg] = combinarValoresNcxpRP($ncxpList, $cuentasNcxp);
    }

    return [
        'mpio_causacion' => $mpioCausacion,
        'cta_causacion' => $ctaCausacion,
        'mpio_egreso' => $mpioEgreso,
        'cta_egreso' => $ctaEgreso,
    ];
}

function agruparValoresUnicosRP(array $valores): string
{
    $unicos = [];
    foreach ($valores as $valor) {
        $texto = trim((string) $valor);
        if ($texto !== '') {
            $unicos[$texto] = $texto;
        }
    }

    if (empty($unicos)) {
        return '';
    }

    $lista = array_values($unicos);
    sort($lista, SORT_NATURAL | SORT_FLAG_CASE);
    return implode(' - ', $lista);
}

function completarDatosPresupuestalesRelacionPagos(PDO $cmd, array &$datos): void
{
    if (empty($datos)) {
        return;
    }

    $idsEgresoSinCaus = [];
    foreach ($datos as $row) {
        if (($row['origen'] ?? '') === 'egr_man' || intval($row['id_causacion'] ?? 0) === 0) {
            $idEg = intval($row['id_egreso'] ?? 0);
            if ($idEg > 0) {
                $idsEgresoSinCaus[$idEg] = $idEg;
            }
        }
    }

    $cdpPorEgreso = [];
    $crpPorEgreso = [];
    $contratoPorEgreso = [];

    if (!empty($idsEgresoSinCaus)) {
        foreach (array_chunk(array_values($idsEgresoSinCaus), 500) as $chunk) {
            $inList = implode(',', array_map('intval', $chunk));
            $sqlPtoEgr = "SELECT DISTINCT
                            rel.id_egreso,
                            COALESCE(pcdp_det.id_manu, pcdp_crp.id_manu) AS no_cdp,
                            COALESCE(pcrp_det.id_manu, pcrp_cab.id_manu) AS no_crp,
                            COALESCE(NULLIF(TRIM(pcrp_det.num_contrato), ''), NULLIF(TRIM(pcrp_cab.num_contrato), '')) AS num_contrato
                        FROM (
                            SELECT d.id_ctb_doc AS id_egreso, d.id_ctb_doc_tipo3 AS id_doc_cop
                            FROM ctb_doc d
                            WHERE d.id_ctb_doc IN ($inList)
                              AND d.id_ctb_doc_tipo3 IS NOT NULL
                              AND d.id_ctb_doc_tipo3 > 0
                            UNION
                            SELECT trpc.id_doc_pag AS id_egreso, trpc.id_doc_cop AS id_doc_cop
                            FROM tes_rel_pag_cop trpc
                            WHERE trpc.id_doc_pag IN ($inList)
                              AND trpc.id_doc_cop IS NOT NULL
                              AND trpc.id_doc_cop > 0
                        ) AS rel
                        INNER JOIN ctb_doc AS doc_cop
                            ON rel.id_doc_cop = doc_cop.id_ctb_doc AND doc_cop.estado > 0
                        LEFT JOIN pto_cop_detalle AS cop
                            ON cop.id_ctb_doc = doc_cop.id_ctb_doc
                        LEFT JOIN pto_crp_detalle AS crp
                            ON cop.id_pto_crp_det = crp.id_pto_crp_det
                        LEFT JOIN pto_cdp_detalle AS cdp
                            ON crp.id_pto_cdp_det = cdp.id_pto_cdp_det
                        LEFT JOIN pto_crp AS pcrp_det
                            ON crp.id_pto_crp = pcrp_det.id_pto_crp AND pcrp_det.estado > 0
                        LEFT JOIN pto_cdp AS pcdp_det
                            ON cdp.id_pto_cdp = pcdp_det.id_pto_cdp AND pcdp_det.estado > 0
                        LEFT JOIN pto_crp AS pcrp_cab
                            ON doc_cop.id_crp = pcrp_cab.id_pto_crp AND pcrp_cab.estado > 0
                        LEFT JOIN pto_cdp AS pcdp_crp
                            ON pcrp_cab.id_cdp = pcdp_crp.id_pto_cdp AND pcdp_crp.estado > 0";
            $rsPtoEgr = $cmd->query($sqlPtoEgr);
            if ($rsPtoEgr) {
                while ($r = $rsPtoEgr->fetch(PDO::FETCH_ASSOC)) {
                    $idEg = intval($r['id_egreso'] ?? 0);
                    if ($idEg <= 0) {
                        continue;
                    }
                    $noCdp = trim((string) ($r['no_cdp'] ?? ''));
                    $noCrp = trim((string) ($r['no_crp'] ?? ''));
                    $numContrato = trim((string) ($r['num_contrato'] ?? ''));
                    if ($noCdp !== '') {
                        $cdpPorEgreso[$idEg][] = $noCdp;
                    }
                    if ($noCrp !== '') {
                        $crpPorEgreso[$idEg][] = $noCrp;
                    }
                    if ($numContrato !== '') {
                        $contratoPorEgreso[$idEg][] = $numContrato;
                    }
                }
                $rsPtoEgr->closeCursor();
            }
        }
    }

    foreach ($datos as &$row) {
        if (($row['origen'] ?? '') === 'egr_man' || intval($row['id_causacion'] ?? 0) === 0) {
            $idEg = intval($row['id_egreso'] ?? 0);
            $row['no_cdp'] = agruparValoresUnicosRP($cdpPorEgreso[$idEg] ?? []);
            $row['no_crp'] = agruparValoresUnicosRP($crpPorEgreso[$idEg] ?? []);
            $row['num_contrato'] = agruparValoresUnicosRP($contratoPorEgreso[$idEg] ?? []);
        } else {
            $row['no_cdp'] = trim((string) ($row['no_cdp'] ?? ''));
            $row['no_crp'] = trim((string) ($row['no_crp'] ?? ''));
            $row['num_contrato'] = trim((string) ($row['num_contrato'] ?? ''));
        }
    }
    unset($row);
}

function obtenerDatosRelacionPagos(
    PDO $cmd,
    string $fecha_inicial,
    string $fecha_corte,
    int $pto,
    int $egr_man,
    int $desc_det,
    int $id_tercero = 0,
    int $id_rubro = 0
): array {
    $fecIniQuoted = $cmd->quote($fecha_inicial);
    $fecFinQuoted = $cmd->quote($fecha_corte);

    $wherePtoExtra = '';
    $whereEgrExtra = '';
    $terceroFiltro = '';
    $rubroFiltro = '';

    if ($id_tercero > 0) {
        $wherePtoExtra .= " AND `pag`.`id_tercero_api` = $id_tercero";
        $whereEgrExtra .= " AND `doc_egreso`.`id_tercero` = $id_tercero";

        $stmtTer = $cmd->prepare("SELECT `nom_tercero`, `nit_tercero` FROM `tb_terceros` WHERE `id_tercero_api` = :id_tercero LIMIT 1");
        $stmtTer->bindValue(':id_tercero', $id_tercero, PDO::PARAM_INT);
        $stmtTer->execute();
        $terRow = $stmtTer->fetch(PDO::FETCH_ASSOC);
        $stmtTer->closeCursor();
        unset($stmtTer);
        if ($terRow) {
            $terceroFiltro = trim($terRow['nom_tercero'] . ($terRow['nit_tercero'] ? ' - ' . $terRow['nit_tercero'] : ''));
        }
    }

    if ($id_rubro > 0) {
        $stmtRubro = $cmd->prepare("SELECT `cod_pptal`, `nom_rubro`, `tipo_dato` FROM `pto_cargue` WHERE `id_cargue` = :id_rubro LIMIT 1");
        $stmtRubro->bindValue(':id_rubro', $id_rubro, PDO::PARAM_INT);
        $stmtRubro->execute();
        $rubroRow = $stmtRubro->fetch(PDO::FETCH_ASSOC);
        $stmtRubro->closeCursor();
        unset($stmtRubro);

        if ($rubroRow) {
            $rubroFiltro = trim($rubroRow['cod_pptal'] . ' - ' . $rubroRow['nom_rubro']);
            if (intval($rubroRow['tipo_dato']) === 0) {
                $codPrefixQ = $cmd->quote($rubroRow['cod_pptal'] . '%');
                $wherePtoExtra .= " AND `rubro`.`cod_pptal` LIKE $codPrefixQ";
            } else {
                $wherePtoExtra .= " AND `rubro`.`id_cargue` = $id_rubro";
            }
        } else {
            $wherePtoExtra .= " AND 1 = 0";
        }
        // Egresos manuales no tienen imputación presupuestal / rubro
        $whereEgrExtra .= " AND 1 = 0";
    }

    $sql_pto = "SELECT
        `pag`.`id_ctb_doc`                                    AS `id_egreso`
        , `cop`.`id_ctb_doc`                                  AS `id_causacion`
        , `doc_egreso`.`id_manu`                              AS `no_egreso`
        , `doc_egreso`.`detalle`
        , DATE_FORMAT(`doc_egreso`.`fecha`,'%Y-%m-%d')        AS `fecha`
        , `doc_causacion`.`id_manu`                           AS `no_causacion`
        , `tt`.`nit_tercero`
        , `tt`.`nom_tercero`
        , `ttd`.`codigo_ne`                                   AS `tipo_doc`
        , `rubro`.`cod_pptal`
        , `rubro`.`nom_rubro`
        , (IFNULL(`pag`.`valor`,0) - IFNULL(`pag`.`valor_liberado`,0)) AS `val_bruto`
        , IFNULL(`ret`.`valor_retencion`, 0)                  AS `retencion_causacion`
        , `det_pago`.`cta_bancaria`
        , `libaux`.`cod_contable`
        , `pcdp`.`id_manu`                                    AS `no_cdp`
        , `pcrp`.`id_manu`                                    AS `no_crp`
        , `pcrp`.`num_contrato`                               AS `num_contrato`
        , 'pto'                                               AS `origen`
    FROM
        `pto_pag_detalle` AS `pag`
        INNER JOIN `ctb_doc` AS `doc_egreso`
            ON (`pag`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`)
        INNER JOIN `pto_cop_detalle` AS `cop`
            ON (`pag`.`id_pto_cop_det` = `cop`.`id_pto_cop_det`)
        INNER JOIN `ctb_doc` AS `doc_causacion`
            ON (`cop`.`id_ctb_doc` = `doc_causacion`.`id_ctb_doc`)
        INNER JOIN `pto_crp_detalle` AS `crp`
            ON (`cop`.`id_pto_crp_det` = `crp`.`id_pto_crp_det`)
        INNER JOIN `pto_cdp_detalle` AS `cdp`
            ON (`crp`.`id_pto_cdp_det` = `cdp`.`id_pto_cdp_det`)
        INNER JOIN `pto_cargue` AS `rubro`
            ON (`cdp`.`id_rubro` = `rubro`.`id_cargue`)
        LEFT JOIN `pto_crp` AS `pcrp`
            ON (`crp`.`id_pto_crp` = `pcrp`.`id_pto_crp`)
        LEFT JOIN `pto_cdp` AS `pcdp`
            ON (`cdp`.`id_pto_cdp` = `pcdp`.`id_pto_cdp`)
        LEFT JOIN `tb_terceros` AS `tt`
            ON (`pag`.`id_tercero_api` = `tt`.`id_tercero_api`)
        LEFT JOIN `tb_tipos_documento` AS `ttd`
            ON (`tt`.`tipo_doc` = `ttd`.`id_tipodoc`)
        LEFT JOIN (
            SELECT `id_ctb_doc`, GROUP_CONCAT(`cta`.`numero` SEPARATOR ', ') AS `cta_bancaria`
            FROM `tes_detalle_pago` AS `dp`
            INNER JOIN `tes_cuentas` AS `cta` ON (`dp`.`id_tes_cuenta` = `cta`.`id_tes_cuenta`)
            GROUP BY `dp`.`id_ctb_doc`
        ) AS `det_pago`
            ON (`det_pago`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`)
        LEFT JOIN (
            SELECT `id_ctb_doc`, SUM(`valor_retencion`) AS `valor_retencion`
            FROM `ctb_causa_retencion`
            GROUP BY `id_ctb_doc`
        ) AS `ret`
            ON (`ret`.`id_ctb_doc` = `cop`.`id_ctb_doc`)
        LEFT JOIN (
            SELECT `la`.`id_ctb_doc`, GROUP_CONCAT(DISTINCT `pg`.`cuenta` SEPARATOR ', ') AS `cod_contable`
            FROM `ctb_libaux` AS `la`
            INNER JOIN `ctb_pgcp` AS `pg` ON (`la`.`id_cuenta` = `pg`.`id_pgcp`)
            WHERE `la`.`credito` > 0
            GROUP BY `la`.`id_ctb_doc`
        ) AS `libaux`
            ON (`libaux`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`)
    WHERE (
        `doc_egreso`.`estado` = 2
        AND `doc_causacion`.`estado` = 2
        AND DATE_FORMAT(`doc_egreso`.`fecha`,'%Y-%m-%d') BETWEEN $fecIniQuoted AND $fecFinQuoted
        $wherePtoExtra
    )";

    $sql_egr = "SELECT
        `doc_egreso`.`id_ctb_doc`                              AS `id_egreso`
        , NULL                                                 AS `id_causacion`
        , `doc_egreso`.`id_manu`                               AS `no_egreso`
        , `doc_egreso`.`detalle`
        , DATE_FORMAT(`doc_egreso`.`fecha`, '%Y-%m-%d')        AS `fecha`
        , NULL                                                 AS `no_causacion`
        , `tt`.`nit_tercero`
        , `tt`.`nom_tercero`
        , `ttd`.`codigo_ne`                                    AS `tipo_doc`
        , NULL                                                 AS `cod_pptal`
        , NULL                                                 AS `nom_rubro`
        , `libaux`.`valor`                                     AS `val_bruto`
        , 0                                                    AS `retencion_causacion`
        , `det_pago`.`cta_bancaria`
        , `libaux`.`cod_contable`
        , NULL                                                 AS `no_cdp`
        , NULL                                                 AS `no_crp`
        , NULL                                                 AS `num_contrato`
        , 'egr_man'                                            AS `origen`
    FROM
        `ctb_doc` AS `doc_egreso`
        LEFT JOIN `pto_pag_detalle` AS `pag`
            ON (`pag`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`)
        INNER JOIN (
            SELECT
                `la`.`id_ctb_doc`,
                GROUP_CONCAT(DISTINCT `pg`.`cuenta` SEPARATOR ', ') AS `cod_contable`,
                SUM(`la`.`credito`) AS `valor`
            FROM `ctb_libaux` `la`
            INNER JOIN `ctb_pgcp` `pg`
                ON (`pg`.`id_pgcp` = `la`.`id_cuenta`)
            WHERE `la`.`credito` > 0
            GROUP BY `la`.`id_ctb_doc`
        ) AS `libaux`
            ON (`libaux`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`)
        LEFT JOIN `tb_terceros` AS `tt`
            ON (`doc_egreso`.`id_tercero` = `tt`.`id_tercero_api`)
        LEFT JOIN `tb_tipos_documento` AS `ttd`
            ON (`tt`.`tipo_doc` = `ttd`.`id_tipodoc`)
        LEFT JOIN (
            SELECT `id_ctb_doc`, GROUP_CONCAT(`cta`.`numero` SEPARATOR ', ') AS `cta_bancaria`
            FROM `tes_detalle_pago` AS `dp`
            INNER JOIN `tes_cuentas` AS `cta` ON (`dp`.`id_tes_cuenta` = `cta`.`id_tes_cuenta`)
            GROUP BY `dp`.`id_ctb_doc`
        ) AS `det_pago`
            ON (`det_pago`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`)
    WHERE
        `doc_egreso`.`id_tipo_doc` = 4
        AND `doc_egreso`.`estado` = 2
        AND DATE_FORMAT(`doc_egreso`.`fecha`, '%Y-%m-%d') BETWEEN $fecIniQuoted AND $fecFinQuoted
        AND `pag`.`id_pto_pag_det` IS NULL
        $whereEgrExtra";

    if ($pto == 1 && $egr_man == 1) {
        $sql = "($sql_pto) UNION ALL ($sql_egr) ORDER BY `fecha` ASC, `no_egreso` ASC";
    } elseif ($pto == 1) {
        $sql = "$sql_pto ORDER BY `doc_egreso`.`fecha` ASC, `doc_egreso`.`id_manu` ASC";
    } elseif ($egr_man == 1) {
        $sql = "$sql_egr ORDER BY `doc_egreso`.`fecha` ASC, `doc_egreso`.`id_manu` ASC";
    } else {
        $sql = "$sql_pto ORDER BY `doc_egreso`.`fecha` ASC, `doc_egreso`.`id_manu` ASC";
    }

    $res = $cmd->query($sql);
    $datos = $res ? $res->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($res) {
        $res->closeCursor();
    }
    unset($res);

    completarDatosPresupuestalesRelacionPagos($cmd, $datos);
    $ncxp_info = obtenerDatosNcxpRelacionPagos($cmd, $datos);

    $ret_detalle = [];
    if ($desc_det == 1 && !empty($datos)) {
        $ids_causacion = array_filter(array_unique(array_column($datos, 'id_causacion')));
        if (!empty($ids_causacion)) {
            foreach (array_chunk(array_values($ids_causacion), 500) as $chunk) {
                $placeholders = implode(',', array_map('intval', $chunk));
                $sql_ret = "SELECT
                    `cr`.`id_ctb_doc`,
                    IFNULL(`rt`.`tipo`, '') AS `tipo_nombre`,
                    SUM(`cr`.`valor_retencion`) AS `valor`
                FROM `ctb_causa_retencion` AS `cr`
                LEFT JOIN `ctb_retencion_rango` AS `rng` ON (`cr`.`id_rango` = `rng`.`id_rango`)
                LEFT JOIN `ctb_retenciones`     AS `r`   ON (`rng`.`id_retencion` = `r`.`id_retencion`)
                LEFT JOIN `ctb_retencion_tipo`  AS `rt`  ON (`r`.`id_retencion_tipo` = `rt`.`id_retencion_tipo`)
                WHERE `cr`.`id_ctb_doc` IN ($placeholders)
                GROUP BY `cr`.`id_ctb_doc`, `r`.`id_retencion_tipo`";
                $res_ret = $cmd->query($sql_ret);
                if ($res_ret) {
                    while ($fr = $res_ret->fetch(PDO::FETCH_ASSOC)) {
                        $idc = $fr['id_ctb_doc'];
                        $tipo = mb_strtolower($fr['tipo_nombre']);
                        $ret_detalle[$idc][$tipo] = ($ret_detalle[$idc][$tipo] ?? 0) + floatval($fr['valor']);
                    }
                    $res_ret->closeCursor();
                }
            }
        }
    }

    $tipos_col = [
        'retención en la fuente' => 'Ret. Fuente',
        'retención de iva' => 'Ret. IVA',
        'retención de ica' => 'Ret. ICA',
        'sobretasa bomberil' => 'Sobretasa Bomberil',
        'estampillas' => 'Estampillas',
        'otras retenciones' => 'Otras Retenciones',
    ];

    $egresos_totales = [];
    $causaciones_ret = [];
    $hayFiltro = ($id_tercero > 0 || $id_rubro > 0);

    if ($hayFiltro && !empty($datos)) {
        $idsEgresoPto = [];
        foreach ($datos as $row) {
            if (($row['origen'] ?? '') === 'pto') {
                $idEg = intval($row['id_egreso']);
                if ($idEg > 0) {
                    $idsEgresoPto[$idEg] = $idEg;
                }
            }
        }

        if (!empty($idsEgresoPto)) {
            foreach (array_chunk(array_values($idsEgresoPto), 500) as $chunk) {
                $inEgresos = implode(',', array_map('intval', $chunk));
                $sqlTotalesEg = "SELECT
                    `pag`.`id_ctb_doc`                                    AS `id_egreso`,
                    `cop`.`id_ctb_doc`                                    AS `id_causacion`,
                    (IFNULL(`pag`.`valor`,0) - IFNULL(`pag`.`valor_liberado`,0)) AS `val_bruto`,
                    IFNULL(`ret`.`valor_retencion`, 0)                    AS `retencion_causacion`
                FROM `pto_pag_detalle` AS `pag`
                INNER JOIN `ctb_doc` AS `doc_egreso`
                    ON (`pag`.`id_ctb_doc` = `doc_egreso`.`id_ctb_doc`)
                INNER JOIN `pto_cop_detalle` AS `cop`
                    ON (`pag`.`id_pto_cop_det` = `cop`.`id_pto_cop_det`)
                INNER JOIN `ctb_doc` AS `doc_causacion`
                    ON (`cop`.`id_ctb_doc` = `doc_causacion`.`id_ctb_doc`)
                LEFT JOIN (
                    SELECT `id_ctb_doc`, SUM(`valor_retencion`) AS `valor_retencion`
                    FROM `ctb_causa_retencion`
                    GROUP BY `id_ctb_doc`
                ) AS `ret`
                    ON (`ret`.`id_ctb_doc` = `cop`.`id_ctb_doc`)
                WHERE `doc_egreso`.`estado` = 2
                  AND `doc_causacion`.`estado` = 2
                  AND `pag`.`id_ctb_doc` IN ($inEgresos)";
                $resTot = $cmd->query($sqlTotalesEg);
                if ($resTot) {
                    while ($tr = $resTot->fetch(PDO::FETCH_ASSOC)) {
                        $id_eg = $tr['id_egreso'];
                        $egresos_totales[$id_eg] = ($egresos_totales[$id_eg] ?? 0) + floatval($tr['val_bruto']);

                        $id_caus = $tr['id_causacion'];
                        if ($id_caus && !isset($causaciones_ret[$id_eg][$id_caus])) {
                            $causaciones_ret[$id_eg][$id_caus] = floatval($tr['retencion_causacion']);
                        }
                    }
                    $resTot->closeCursor();
                }
            }
        }
    }

    foreach ($datos as $row) {
        $id_eg = $row['id_egreso'];
        if ($hayFiltro && ($row['origen'] ?? '') === 'pto' && isset($egresos_totales[$id_eg])) {
            continue;
        }
        if (!isset($egresos_totales[$id_eg])) {
            $egresos_totales[$id_eg] = 0;
        }
        $egresos_totales[$id_eg] += floatval($row['val_bruto']);

        $id_caus = $row['id_causacion'];
        if ($id_caus && !isset($causaciones_ret[$id_eg][$id_caus])) {
            $causaciones_ret[$id_eg][$id_caus] = floatval($row['retencion_causacion']);
        }
    }

    $ret_por_egreso = [];
    foreach ($causaciones_ret as $id_eg => $causaciones) {
        $ret_por_egreso[$id_eg] = array_sum($causaciones);
    }

    return [
        'datos' => $datos,
        'ncxp_info' => $ncxp_info,
        'ret_detalle' => $ret_detalle,
        'tipos_col' => $tipos_col,
        'egresos_totales' => $egresos_totales,
        'ret_por_egreso' => $ret_por_egreso,
        'filtros' => [
            'tercero' => $terceroFiltro,
            'rubro' => $rubroFiltro,
        ],
    ];
}
