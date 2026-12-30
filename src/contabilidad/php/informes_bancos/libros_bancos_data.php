<?php

/**
 * Resuelve la cuenta de detalle destino (coincidencia exacta o por prefijo).
 */
function resolverCuentaDestino(string $cuenta, array $cuentasIdx, array $prefijosDesc): ?string
{
    if (isset($cuentasIdx[$cuenta])) {
        return $cuenta;
    }
    foreach ($prefijosDesc as $prefijo) {
        $prefijo = (string) $prefijo;
        if ($prefijo === '' || strncmp($cuenta, $prefijo, strlen($prefijo)) === 0) {
            return $prefijo;
        }
    }
    return null;
}

/**
 * Une valores concatenados de múltiples documentos NCXP sin duplicados usando ' - '.
 *
 * @param array<int, string> $valoresPorNcxp
 */
function combinarValoresNcxp(array $ncxpIds, array $valoresPorNcxp, bool $ordenar = true): string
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
    if ($ordenar) {
        sort($lista, SORT_STRING);
    }
    return implode(' - ', $lista);
}

/**
 * Obtiene municipios (ctb_causa_costos) y cuentas débito > 0 (ctb_libaux)
 * de documentos tipo 3 con código NCXP (directos o relacionados desde pagos).
 *
 * @return array{0: array<int, string>, 1: array<int, string>}
 */
function obtenerDatosNcxpPorDocumentos(PDO $cmdSede, array $movimientos): array
{
    if (empty($movimientos)) {
        return [[], []];
    }

    $docToNcxp = [];
    $nonNcxpDocIds = [];

    foreach ($movimientos as $mov) {
        $idDoc = (int) ($mov['id_ctb_doc'] ?? 0);
        if ($idDoc <= 0) {
            continue;
        }
        $idTipoDoc = (int) ($mov['id_tipo_doc'] ?? 0);
        $codTipoDoc = strtoupper(trim((string) ($mov['cod_tipo_doc'] ?? '')));

        if ($idTipoDoc === 3 || $codTipoDoc === 'NCXP') {
            $docToNcxp[$idDoc][$idDoc] = $idDoc;
        } else {
            $nonNcxpDocIds[$idDoc] = $idDoc;
        }
    }

    if (!empty($nonNcxpDocIds)) {
        foreach (array_chunk(array_values($nonNcxpDocIds), 500) as $chunk) {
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
                            SELECT ppd.id_ctb_doc AS id_doc_mov, pcd.id_ctb_doc AS id_ncxp
                            FROM pto_pag_detalle ppd
                            INNER JOIN pto_cop_detalle pcd ON ppd.id_pto_cop_det = pcd.id_pto_cop_det
                            WHERE ppd.id_ctb_doc IN ($inList)
                              AND pcd.id_ctb_doc IS NOT NULL
                              AND pcd.id_ctb_doc > 0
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
            $rsRel = $cmdSede->query($sqlRel);
            if ($rsRel) {
                while ($row = $rsRel->fetch(PDO::FETCH_ASSOC)) {
                    $idMov = (int) $row['id_doc_mov'];
                    $idNcxp = (int) $row['id_ncxp'];
                    if ($idMov > 0 && $idNcxp > 0) {
                        $docToNcxp[$idMov][$idNcxp] = $idNcxp;
                    }
                }
                $rsRel->closeCursor();
            }
        }
    }

    $allNcxpIds = [];
    foreach ($docToNcxp as $ncxpSet) {
        foreach ($ncxpSet as $idNcxp) {
            $allNcxpIds[$idNcxp] = $idNcxp;
        }
    }

    if (empty($allNcxpIds)) {
        return [[], []];
    }

    try {
        $cmdSede->exec("SET SESSION group_concat_max_len = 65536");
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
        $rsMpio = $cmdSede->query($sqlMpio);
        if ($rsMpio) {
            while ($row = $rsMpio->fetch(PDO::FETCH_ASSOC)) {
                $municipiosNcxp[(int) $row['id_ctb_doc']] = (string) ($row['municipios'] ?? '');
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
        $rsCtas = $cmdSede->query($sqlCtas);
        if ($rsCtas) {
            while ($row = $rsCtas->fetch(PDO::FETCH_ASSOC)) {
                $cuentasNcxp[(int) $row['id_ctb_doc']] = (string) ($row['cuentas'] ?? '');
            }
            $rsCtas->closeCursor();
        }
    }

    $municipiosPorDoc = [];
    $cuentasPorDoc = [];
    foreach ($docToNcxp as $idDoc => $ncxpSet) {
        $ncxpList = array_values($ncxpSet);
        $municipiosPorDoc[$idDoc] = combinarValoresNcxp($ncxpList, $municipiosNcxp);
        $cuentasPorDoc[$idDoc] = combinarValoresNcxp($ncxpList, $cuentasNcxp);
    }

    return [$municipiosPorDoc, $cuentasPorDoc];
}

/**
 * Determina si una cuenta contable es de naturaleza débito (saldo = débito - crédito).
 */
function esCuentaNaturalezaDeudora(string $cuenta): bool
{
    $primer_caracter = substr($cuenta, 0, 1);
    $segundo_caracter = substr($cuenta, 0, 2);
    return $primer_caracter == '1'
        || $primer_caracter == '5'
        || $primer_caracter == '6'
        || $primer_caracter == '7'
        || $segundo_caracter == '81'
        || $segundo_caracter == '83'
        || $segundo_caracter == '99';
}

/**
 * Consulta movimientos y saldos iniciales consolidados de todas las sedes activas
 * para el informe de libros auxiliares.
 */
function obtenerDatosLibrosAuxBancos(PDO $cmd, array $filtros, bool $mostrarNcxpExtra = false): array
{
    $id_cuenta_ini = (int) ($filtros['id_cuenta_ini'] ?? 0);
    $id_cuenta_fin = (int) ($filtros['id_cuenta_fin'] ?? 0);
    $fec_ini = (string) ($filtros['fec_ini'] ?? '2020-01-01');
    $fec_fin = (string) ($filtros['fec_fin'] ?? '2050-12-31');
    $id_tipo_doc = (int) ($filtros['id_tipo_doc'] ?? 0);
    $id_tercero = (int) ($filtros['id_tercero'] ?? 0);

    $and_where = '';
    if ($id_tercero > 0) {
        $and_where .= " AND ctb_libaux.id_tercero_api = $id_tercero";
    }
    if ($id_tipo_doc > 0) {
        $and_where .= " AND ctb_doc.id_tipo_doc = $id_tipo_doc";
    }

    $datos_sedes = obtenerSedesActivas($cmd);
    $sedes = $datos_sedes['sedes'];
    $bd_principal = $cmd->query("SELECT DATABASE()")->fetchColumn();

    $sql_limites = "SELECT id_pgcp, cuenta FROM ctb_pgcp WHERE id_pgcp IN (:id_ini, :id_fin) AND estado = 1";
    $rs_lim = $cmd->prepare($sql_limites);
    $rs_lim->bindValue(':id_ini', $id_cuenta_ini, PDO::PARAM_INT);
    $rs_lim->bindValue(':id_fin', $id_cuenta_fin, PDO::PARAM_INT);
    $rs_lim->execute();
    $cuentas_limite = $rs_lim->fetchAll(PDO::FETCH_KEY_PAIR);
    $rs_lim->closeCursor();

    $cod_cuenta_ini = $cuentas_limite[$id_cuenta_ini] ?? '';
    $cod_cuenta_fin = $cuentas_limite[$id_cuenta_fin] ?? '';

    $where_rango = '';
    $params_rango = [];
    if ($cod_cuenta_ini !== '' && $cod_cuenta_fin !== '') {
        if (strcmp($cod_cuenta_ini, $cod_cuenta_fin) <= 0) {
            $cuenta_desde = $cod_cuenta_ini;
            $cuenta_hasta = $cod_cuenta_fin;
        } else {
            $cuenta_desde = $cod_cuenta_fin;
            $cuenta_hasta = $cod_cuenta_ini;
        }
        $where_rango = "AND (ctb_pgcp.cuenta >= :cuenta_desde AND (ctb_pgcp.cuenta <= :cuenta_hasta OR ctb_pgcp.cuenta LIKE :cuenta_hasta_like))";
        $params_rango[':cuenta_desde'] = $cuenta_desde;
        $params_rango[':cuenta_hasta'] = $cuenta_hasta;
        $params_rango[':cuenta_hasta_like'] = $cuenta_hasta . '%';
    } elseif (!empty($filtros['usar_rango_jerarquico'])) {
        [$cuenta_desde, $cuenta_hasta] = obtenerRangoCuentasJerarquico($cmd);
        if ($cuenta_desde !== '' && $cuenta_hasta !== '') {
            $where_rango = "AND (ctb_pgcp.cuenta >= :cuenta_desde AND (ctb_pgcp.cuenta <= :cuenta_hasta OR ctb_pgcp.cuenta LIKE :cuenta_hasta_like))";
            $params_rango[':cuenta_desde'] = $cuenta_desde;
            $params_rango[':cuenta_hasta'] = $cuenta_hasta;
            $params_rango[':cuenta_hasta_like'] = $cuenta_hasta . '%';
        }
    }

    $sql = "SELECT
                 ctb_pgcp.id_pgcp
                ,ctb_pgcp.cuenta
                ,ctb_pgcp.nombre
                ,ctb_pgcp.tipo_dato
            FROM ctb_pgcp
            WHERE ctb_pgcp.estado = 1 AND ctb_pgcp.tipo_dato = 'D'
            $where_rango
            ORDER BY ctb_pgcp.cuenta ASC";
    $rs = $cmd->prepare($sql);
    foreach ($params_rango as $param => $value) {
        $rs->bindValue($param, $value, PDO::PARAM_STR);
    }
    $rs->execute();
    $obj_cuentas = $rs->fetchAll(PDO::FETCH_ASSOC);
    $rs->closeCursor();
    unset($rs);

    $sql = 'SELECT razon_social_ips, nit_ips FROM tb_datos_ips LIMIT 1';
    $rs = $cmd->query($sql);
    $obj_ent = $rs ? $rs->fetch(PDO::FETCH_ASSOC) : null;
    if ($rs) {
        $rs->closeCursor();
    }
    $razhd = $obj_ent['razon_social_ips'] ?? '';
    $nithd = $obj_ent['nit_ips'] ?? '';

    $movimientosPorCuenta = [];
    $saldosPorCuenta = [];

    if (!empty($obj_cuentas)) {
        $cuentasIdx = [];
        foreach ($obj_cuentas as $obj_c) {
            $cuentasIdx[(string) $obj_c['cuenta']] = true;
        }
        $prefijosDesc = array_keys($cuentasIdx);
        usort($prefijosDesc, function ($a, $b) {
            return strlen((string) $b) <=> strlen((string) $a);
        });

        $sqlMovimientos = "SELECT
                    ctb_doc.id_ctb_doc,
                    DATE_FORMAT(ctb_doc.fecha, '%Y-%m-%d') AS fecha,
                    ctb_pgcp.cuenta,
                    ctb_libaux.id_tercero_api,
                    IFNULL(ctb_libaux.debito, 0) AS debito,
                    IFNULL(ctb_libaux.credito, 0) AS credito,
                    ctb_doc.id_tipo_doc,
                    ctb_fuente.cod AS cod_tipo_doc,
                    ctb_fuente.nombre AS nom_tipo_doc,
                    ctb_doc.id_manu,
                    CONCAT(
                        IFNULL(
                            CASE ctb_doc.tipo_movimiento
                                WHEN 1 THEN CONCAT(ff.prefijo, IFNULL(ff.num_efactura, ff.num_factura))
                                WHEN 2 THEN CONCAT(fo.prefijo, IFNULL(fo.num_efactura, fo.num_factura))
                                WHEN 3 THEN CONCAT(fv.prefijo, IFNULL(fv.num_efactura, fv.num_factura))
                                WHEN 4 THEN CONCAT(fc.prefijo, fc.num_factura)
                                ELSE NULL
                            END,
                            ''
                        ),
                        ' - ',
                        ctb_doc.detalle
                    ) AS detalle,
                    tes_forma_pago.forma_pago,
                    tb_terceros.nom_tercero,
                    tb_terceros.nit_tercero
                FROM ctb_libaux
                INNER JOIN ctb_doc ON (ctb_libaux.id_ctb_doc = ctb_doc.id_ctb_doc)
                INNER JOIN ctb_pgcp ON (ctb_libaux.id_cuenta = ctb_pgcp.id_pgcp)
                INNER JOIN ctb_fuente ON (ctb_doc.id_tipo_doc = ctb_fuente.id_doc_fuente)
                LEFT JOIN tes_detalle_pago ON (tes_detalle_pago.id_ctb_doc = ctb_doc.id_ctb_doc)
                LEFT JOIN tes_forma_pago ON (tes_detalle_pago.id_forma_pago = tes_forma_pago.id_forma_pago)
                LEFT JOIN tb_terceros ON (tb_terceros.id_tercero_api = ctb_libaux.id_tercero_api)
                LEFT JOIN fac_facturacion ff ON (ctb_doc.tipo_movimiento = 1 AND ctb_doc.id_manu = ff.id_factura)
                LEFT JOIN fac_otros fo       ON (ctb_doc.tipo_movimiento = 2 AND ctb_doc.id_manu = fo.id_factura)
                LEFT JOIN far_ventas fv      ON (ctb_doc.tipo_movimiento = 3 AND ctb_doc.id_manu = fv.id_venta)
                LEFT JOIN fac_cartera fc     ON (ctb_doc.tipo_movimiento = 4 AND ctb_doc.id_manu = fc.id_facturac)
                WHERE ctb_doc.fecha BETWEEN :fec_ini AND :fec_fin
                  AND ctb_doc.estado = 2
                  $where_rango
                  $and_where";

        $sqlSaldos = "SELECT
                    COUNT(*) AS filas,
                    ctb_pgcp.cuenta,
                    SUM(IFNULL(ctb_libaux.debito, 0)) AS debito,
                    SUM(IFNULL(ctb_libaux.credito, 0)) AS credito
                FROM ctb_libaux
                INNER JOIN ctb_doc ON (ctb_libaux.id_ctb_doc = ctb_doc.id_ctb_doc)
                INNER JOIN ctb_pgcp ON (ctb_libaux.id_cuenta = ctb_pgcp.id_pgcp)
                WHERE ctb_doc.fecha < :fec_ini
                  AND ctb_doc.estado = 2
                  $where_rango
                GROUP BY ctb_pgcp.cuenta";

        foreach ($sedes as $sede) {
            if ($sede['es_principal'] == 1) {
                $cmd_sede = $cmd;
                if (!empty($bd_principal)) {
                    $cmd_sede->exec("USE `{$bd_principal}`");
                }
            } else {
                if (empty($sede['bd_sede']) || $sede['bd_sede'] == $bd_principal) {
                    continue;
                }
                $cmd_sede = conectarSede($sede['bd_sede']);
                if ($cmd_sede === null) {
                    error_log("No se pudo conectar a la sede {$sede['nom_sede']} para el libro de bancos");
                    continue;
                }
            }

            try {
                $rs = $cmd_sede->prepare($sqlMovimientos);
                $rs->bindValue(':fec_ini', $fec_ini, PDO::PARAM_STR);
                $rs->bindValue(':fec_fin', $fec_fin, PDO::PARAM_STR);
                foreach ($params_rango as $param => $value) {
                    $rs->bindValue($param, $value, PDO::PARAM_STR);
                }
                $rs->execute();
                $sedeMovs = [];
                while ($mov = $rs->fetch(PDO::FETCH_ASSOC)) {
                    $destino = resolverCuentaDestino((string) $mov['cuenta'], $cuentasIdx, $prefijosDesc);
                    if ($destino !== null) {
                        $mov['nom_sede'] = $sede['nom_sede'];
                        $mov['_destino'] = $destino;
                        $sedeMovs[] = $mov;
                    }
                }
                $rs->closeCursor();
                unset($rs);

                $municipiosPorDoc = [];
                $cuentasPorDoc = [];
                if ($mostrarNcxpExtra) {
                    try {
                        [$municipiosPorDoc, $cuentasPorDoc] = obtenerDatosNcxpPorDocumentos($cmd_sede, $sedeMovs);
                    } catch (PDOException $e) {
                        error_log("Error consultando municipios/cuentas NCXP en sede {$sede['nom_sede']}: " . $e->getMessage());
                    }
                }

                foreach ($sedeMovs as $mov) {
                    $idDoc = (int) ($mov['id_ctb_doc'] ?? 0);
                    $mov['municipios'] = $municipiosPorDoc[$idDoc] ?? '';
                    $mov['cuentas'] = $cuentasPorDoc[$idDoc] ?? '';
                    $destino = $mov['_destino'];
                    unset($mov['_destino']);
                    $movimientosPorCuenta[$destino][] = $mov;
                }
                unset($sedeMovs, $municipiosPorDoc, $cuentasPorDoc);

                $rsSaldos = $cmd_sede->prepare($sqlSaldos);
                $rsSaldos->bindValue(':fec_ini', $fec_ini, PDO::PARAM_STR);
                foreach ($params_rango as $param => $value) {
                    $rsSaldos->bindValue($param, $value, PDO::PARAM_STR);
                }
                $rsSaldos->execute();
                while ($sal = $rsSaldos->fetch(PDO::FETCH_ASSOC)) {
                    $destino = resolverCuentaDestino((string) $sal['cuenta'], $cuentasIdx, $prefijosDesc);
                    if ($destino !== null && $sal['filas'] > 0) {
                        if (!isset($saldosPorCuenta[$destino])) {
                            $saldosPorCuenta[$destino] = [
                                'debito' => 0,
                                'credito' => 0,
                                'filas' => 0,
                                'cuenta' => $sal['cuenta'],
                            ];
                        }
                        $saldosPorCuenta[$destino]['debito'] += $sal['debito'];
                        $saldosPorCuenta[$destino]['credito'] += $sal['credito'];
                        $saldosPorCuenta[$destino]['filas'] += $sal['filas'];
                    }
                }
                $rsSaldos->closeCursor();
                unset($rsSaldos);
            } catch (PDOException $e) {
                error_log("Error consultando movimientos bancarios en sede {$sede['nom_sede']}: " . $e->getMessage());
            }

            if ($sede['es_principal'] != 1) {
                $cmd_sede = null;
            }
        }
    }

    return [
        'razhd' => $razhd,
        'nithd' => $nithd,
        'obj_cuentas' => $obj_cuentas,
        'movimientosPorCuenta' => $movimientosPorCuenta,
        'saldosPorCuenta' => $saldosPorCuenta,
    ];
}

/**
 * Ordena los movimientos de una cuenta y calcula su saldo inicial.
 * Devuelve null si la cuenta no tiene movimientos ni saldo inicial.
 */
function prepararMovimientosCuentaLibro(array $obj_c, array &$movimientosPorCuenta, array &$saldosPorCuenta): ?array
{
    $cuentaCod = (string) $obj_c['cuenta'];
    $obj_informe = $movimientosPorCuenta[$cuentaCod] ?? [];
    $saldos_iniciales = $saldosPorCuenta[$cuentaCod] ?? ['debito' => 0, 'credito' => 0, 'filas' => 0];
    unset($movimientosPorCuenta[$cuentaCod], $saldosPorCuenta[$cuentaCod]);

    usort($obj_informe, function ($a, $b) {
        $comp = strcmp((string) $a['fecha'], (string) $b['fecha']);
        if ($comp === 0) {
            if ($a['debito'] == $b['debito']) {
                return $b['credito'] <=> $a['credito'];
            }
            return $b['debito'] <=> $a['debito'];
        }
        return $comp;
    });

    if (empty($obj_informe) && (int) ($saldos_iniciales['filas'] ?? 0) === 0) {
        return null;
    }

    $saldo_inicial = 0.0;
    if ((int) ($saldos_iniciales['filas'] ?? 0) > 0) {
        if (esCuentaNaturalezaDeudora((string) $saldos_iniciales['cuenta'])) {
            $saldo_inicial = (float) $saldos_iniciales['debito'] - (float) $saldos_iniciales['credito'];
        } else {
            $saldo_inicial = (float) $saldos_iniciales['credito'] - (float) $saldos_iniciales['debito'];
        }
    }

    return [
        'cuenta' => $cuentaCod,
        'nombre' => (string) ($obj_c['nombre'] ?? ''),
        'saldo_inicial' => $saldo_inicial,
        'movimientos' => $obj_informe,
    ];
}

/**
 * Indica si la cuenta tiene al menos un valor distinto de cero en debitos o creditos.
 */
function cuentaTieneMovimientosConValor(array $movimientos): bool
{
    $sumDeb = 0.0;
    $sumCre = 0.0;
    foreach ($movimientos as $mov) {
        $sumDeb += abs((float) ($mov['debito'] ?? 0));
        $sumCre += abs((float) ($mov['credito'] ?? 0));
        if ($sumDeb >= 0.005 || $sumCre >= 0.005) {
            return true;
        }
    }
    return false;
}

/**
 * Valida si una cadena tiene formato de fecha calendario YYYY-MM-DD válido.
 */
function esFechaValidaLibro(string $fecha): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return false;
    }
    [$anio, $mes, $dia] = array_map('intval', explode('-', $fecha));
    return checkdate($mes, $dia, $anio);
}

/**
 * Obtiene por jerarquia de `ctb_pgcp.cuenta` (no por id_pgcp) la primera cuenta
 * activa (`estado = 1`) y la ultima cuenta `89%` activa (con respaldo `< 9`).
 *
 * @return array{0: string, 1: string}
 */
function obtenerRangoCuentasJerarquico(PDO $cmd): array
{
    $rsPrimera = $cmd->query("SELECT cuenta FROM ctb_pgcp WHERE estado = 1 ORDER BY cuenta ASC LIMIT 1");
    $cuenta_desde = $rsPrimera ? (string) ($rsPrimera->fetchColumn() ?: '') : '';
    if ($rsPrimera) {
        $rsPrimera->closeCursor();
    }

    $rsUltima = $cmd->query("SELECT cuenta FROM ctb_pgcp WHERE estado = 1 AND cuenta LIKE '89%' ORDER BY cuenta DESC LIMIT 1");
    $cuenta_hasta = $rsUltima ? (string) ($rsUltima->fetchColumn() ?: '') : '';
    if ($rsUltima) {
        $rsUltima->closeCursor();
    }
    if ($cuenta_hasta === '') {
        $rsFallback = $cmd->query("SELECT cuenta FROM ctb_pgcp WHERE estado = 1 AND cuenta < '9' ORDER BY cuenta DESC LIMIT 1");
        $cuenta_hasta = $rsFallback ? (string) ($rsFallback->fetchColumn() ?: '') : '';
        if ($rsFallback) {
            $rsFallback->closeCursor();
        }
    }

    return [$cuenta_desde, $cuenta_hasta];
}

/**
 * Consulta movimientos tabulados por cuenta (opcionalmente filtrados por rango de cuentas y/o tercero),
 * consolidando todas las sedes activas para habilitar sumatorias y tablas dinámicas.
 */
function obtenerDatosLibrosAuxTabulado(PDO $cmd, array $filtros): array
{
    $id_cuenta_ini = (int) ($filtros['id_cuenta_ini'] ?? 0);
    $id_cuenta_fin = (int) ($filtros['id_cuenta_fin'] ?? 0);
    $fec_ini = trim((string) ($filtros['fec_ini'] ?? ''));
    $fec_fin = trim((string) ($filtros['fec_fin'] ?? ''));
    $id_tipo_doc = (int) ($filtros['id_tipo_doc'] ?? 0);
    $id_tercero = (int) ($filtros['id_tercero'] ?? 0);

    $datos_sedes = obtenerSedesActivas($cmd);
    $sedes = $datos_sedes['sedes'];
    $bd_principal = $cmd->query("SELECT DATABASE()")->fetchColumn();

    $rsEnt = $cmd->query('SELECT razon_social_ips, nit_ips FROM tb_datos_ips LIMIT 1');
    $obj_ent = $rsEnt ? $rsEnt->fetch(PDO::FETCH_ASSOC) : null;
    if ($rsEnt) {
        $rsEnt->closeCursor();
    }
    $razhd = (string) ($obj_ent['razon_social_ips'] ?? '');
    $nithd = (string) ($obj_ent['nit_ips'] ?? '');

    // Resolver rango jerarquico: cuentas seleccionadas o primera activa -> ultima 89 activa
    $cuenta_desde = '';
    $cuenta_hasta = '';
    if ($id_cuenta_ini > 0 && $id_cuenta_fin > 0) {
        $rsLim = $cmd->prepare("SELECT id_pgcp, cuenta FROM ctb_pgcp WHERE id_pgcp IN (:id_ini, :id_fin) AND estado = 1");
        $rsLim->bindValue(':id_ini', $id_cuenta_ini, PDO::PARAM_INT);
        $rsLim->bindValue(':id_fin', $id_cuenta_fin, PDO::PARAM_INT);
        $rsLim->execute();
        $cuentasLim = $rsLim->fetchAll(PDO::FETCH_KEY_PAIR);
        $rsLim->closeCursor();

        $codIni = (string) ($cuentasLim[$id_cuenta_ini] ?? '');
        $codFin = (string) ($cuentasLim[$id_cuenta_fin] ?? '');
        if ($codIni !== '' && $codFin !== '') {
            if (strcmp($codIni, $codFin) <= 0) {
                $cuenta_desde = $codIni;
                $cuenta_hasta = $codFin;
            } else {
                $cuenta_desde = $codFin;
                $cuenta_hasta = $codIni;
            }
        }
    }
    if ($cuenta_desde === '' || $cuenta_hasta === '') {
        [$cuenta_desde, $cuenta_hasta] = obtenerRangoCuentasJerarquico($cmd);
    }

    // Mapa de grupos contables (primeros 2 dígitos del PUC)
    $gruposPuc = [];
    $rsGrupos = $cmd->query("SELECT cuenta, nombre FROM ctb_pgcp WHERE estado = 1 AND CHAR_LENGTH(cuenta) = 2");
    if ($rsGrupos) {
        while ($g = $rsGrupos->fetch(PDO::FETCH_ASSOC)) {
            $gruposPuc[(string) $g['cuenta']] = (string) ($g['nombre'] ?? '');
        }
        $rsGrupos->closeCursor();
    }

    // Datos del tercero seleccionado (si aplica)
    $terceroInfo = ['nom_tercero' => '', 'nit_tercero' => ''];
    if ($id_tercero > 0) {
        $rsTer = $cmd->prepare("SELECT nom_tercero, nit_tercero FROM tb_terceros WHERE id_tercero_api = :id_tercero LIMIT 1");
        $rsTer->bindValue(':id_tercero', $id_tercero, PDO::PARAM_INT);
        $rsTer->execute();
        $terRow = $rsTer->fetch(PDO::FETCH_ASSOC);
        $rsTer->closeCursor();
        if ($terRow) {
            $terceroInfo = [
                'nom_tercero' => (string) ($terRow['nom_tercero'] ?? ''),
                'nit_tercero' => (string) ($terRow['nit_tercero'] ?? ''),
            ];
        }
    }

    $whereRangoCuentas = ($cuenta_desde !== '' && $cuenta_hasta !== '')
        ? " AND ctb_pgcp.estado = 1 AND ctb_pgcp.cuenta >= :cuenta_desde AND (ctb_pgcp.cuenta <= :cuenta_hasta OR ctb_pgcp.cuenta LIKE :cuenta_hasta_like)"
        : " AND ctb_pgcp.estado = 1";
    $whereTercero = $id_tercero > 0 ? " AND ctb_libaux.id_tercero_api = :id_tercero" : "";
    $whereTipoDoc = $id_tipo_doc > 0 ? " AND ctb_doc.id_tipo_doc = :id_tipo_doc" : "";

    $sqlMovimientos = "SELECT
                ctb_doc.id_ctb_doc,
                DATE_FORMAT(ctb_doc.fecha, '%Y-%m-%d') AS fecha,
                ctb_pgcp.cuenta,
                ctb_pgcp.nombre AS nom_cuenta,
                ctb_libaux.id_tercero_api,
                IFNULL(ctb_libaux.debito, 0) AS debito,
                IFNULL(ctb_libaux.credito, 0) AS credito,
                ctb_doc.id_tipo_doc,
                ctb_fuente.cod AS cod_tipo_doc,
                ctb_fuente.nombre AS nom_tipo_doc,
                ctb_doc.id_manu,
                CONCAT(
                    IFNULL(
                        CASE ctb_doc.tipo_movimiento
                            WHEN 1 THEN CONCAT(ff.prefijo, IFNULL(ff.num_efactura, ff.num_factura))
                            WHEN 2 THEN CONCAT(fo.prefijo, IFNULL(fo.num_efactura, fo.num_factura))
                            WHEN 3 THEN CONCAT(fv.prefijo, IFNULL(fv.num_efactura, fv.num_factura))
                            WHEN 4 THEN CONCAT(fc.prefijo, fc.num_factura)
                            ELSE NULL
                        END,
                        ''
                    ),
                    ' - ',
                    ctb_doc.detalle
                ) AS detalle,
                tes_forma_pago.forma_pago,
                tb_terceros.nom_tercero,
                tb_terceros.nit_tercero
            FROM ctb_libaux
            INNER JOIN ctb_doc ON (ctb_libaux.id_ctb_doc = ctb_doc.id_ctb_doc)
            INNER JOIN ctb_pgcp ON (ctb_libaux.id_cuenta = ctb_pgcp.id_pgcp)
            INNER JOIN ctb_fuente ON (ctb_doc.id_tipo_doc = ctb_fuente.id_doc_fuente)
            LEFT JOIN tes_detalle_pago ON (tes_detalle_pago.id_ctb_doc = ctb_doc.id_ctb_doc)
            LEFT JOIN tes_forma_pago ON (tes_detalle_pago.id_forma_pago = tes_forma_pago.id_forma_pago)
            LEFT JOIN tb_terceros ON (tb_terceros.id_tercero_api = ctb_libaux.id_tercero_api)
            LEFT JOIN fac_facturacion ff ON (ctb_doc.tipo_movimiento = 1 AND ctb_doc.id_manu = ff.id_factura)
            LEFT JOIN fac_otros fo       ON (ctb_doc.tipo_movimiento = 2 AND ctb_doc.id_manu = fo.id_factura)
            LEFT JOIN far_ventas fv      ON (ctb_doc.tipo_movimiento = 3 AND ctb_doc.id_manu = fv.id_venta)
            LEFT JOIN fac_cartera fc     ON (ctb_doc.tipo_movimiento = 4 AND ctb_doc.id_manu = fc.id_facturac)
            WHERE ctb_doc.fecha BETWEEN :fec_ini AND :fec_fin
              AND ctb_doc.estado = 2
              $whereRangoCuentas
              $whereTercero
              $whereTipoDoc";

    $movimientos = [];
    foreach ($sedes as $sede) {
        if ($sede['es_principal'] == 1) {
            $cmd_sede = $cmd;
            if (!empty($bd_principal)) {
                $cmd_sede->exec("USE `{$bd_principal}`");
            }
        } else {
            if (empty($sede['bd_sede']) || $sede['bd_sede'] == $bd_principal) {
                continue;
            }
            $cmd_sede = conectarSede($sede['bd_sede']);
            if ($cmd_sede === null) {
                error_log("No se pudo conectar a la sede {$sede['nom_sede']} para el libro auxiliar tabulado");
                continue;
            }
        }

        try {
            $rs = $cmd_sede->prepare($sqlMovimientos);
            $rs->bindValue(':fec_ini', $fec_ini, PDO::PARAM_STR);
            $rs->bindValue(':fec_fin', $fec_fin, PDO::PARAM_STR);
            if ($id_tercero > 0) {
                $rs->bindValue(':id_tercero', $id_tercero, PDO::PARAM_INT);
            }
            if ($cuenta_desde !== '' && $cuenta_hasta !== '') {
                $rs->bindValue(':cuenta_desde', $cuenta_desde, PDO::PARAM_STR);
                $rs->bindValue(':cuenta_hasta', $cuenta_hasta, PDO::PARAM_STR);
                $rs->bindValue(':cuenta_hasta_like', $cuenta_hasta . '%', PDO::PARAM_STR);
            }
            if ($id_tipo_doc > 0) {
                $rs->bindValue(':id_tipo_doc', $id_tipo_doc, PDO::PARAM_INT);
            }
            $rs->execute();
            while ($mov = $rs->fetch(PDO::FETCH_ASSOC)) {
                $codGrupo = substr((string) ($mov['cuenta'] ?? ''), 0, 2);
                $nomGrupo = $gruposPuc[$codGrupo] ?? '';
                $mov['grupo_cuenta'] = $nomGrupo !== '' ? ($codGrupo . ' - ' . mb_strtoupper($nomGrupo)) : $codGrupo;
                $mov['nom_sede'] = (string) ($sede['nom_sede'] ?? '');
                $movimientos[] = $mov;
            }
            $rs->closeCursor();
            unset($rs);
        } catch (PDOException $e) {
            error_log("Error consultando libro auxiliar tabulado en sede {$sede['nom_sede']}: " . $e->getMessage());
        }

        if ($sede['es_principal'] != 1) {
            $cmd_sede = null;
        }
    }

    usort($movimientos, function ($a, $b) {
        $compCuenta = strcmp((string) $a['cuenta'], (string) $b['cuenta']);
        if ($compCuenta !== 0) {
            return $compCuenta;
        }
        $compFecha = strcmp((string) $a['fecha'], (string) $b['fecha']);
        if ($compFecha !== 0) {
            return $compFecha;
        }
        if ($a['debito'] == $b['debito']) {
            return $b['credito'] <=> $a['credito'];
        }
        return $b['debito'] <=> $a['debito'];
    });

    $resumenPorCuenta = [];
    foreach ($movimientos as $mov) {
        $cta = (string) ($mov['cuenta'] ?? '');
        $deb = (float) ($mov['debito'] ?? 0);
        $cre = (float) ($mov['credito'] ?? 0);
        if (!isset($resumenPorCuenta[$cta])) {
            $resumenPorCuenta[$cta] = [
                'grupo_cuenta' => (string) ($mov['grupo_cuenta'] ?? ''),
                'cuenta' => $cta,
                'nom_cuenta' => (string) ($mov['nom_cuenta'] ?? ''),
                'cantidad' => 0,
                'debito' => 0.0,
                'credito' => 0.0,
                'neto' => 0.0,
            ];
        }
        $resumenPorCuenta[$cta]['cantidad']++;
        $resumenPorCuenta[$cta]['debito'] += $deb;
        $resumenPorCuenta[$cta]['credito'] += $cre;
        $resumenPorCuenta[$cta]['neto'] += ($deb - $cre);
    }

    return [
        'razhd' => $razhd,
        'nithd' => $nithd,
        'cuenta_desde' => $cuenta_desde,
        'cuenta_hasta' => $cuenta_hasta,
        'tercero' => $terceroInfo,
        'movimientos' => $movimientos,
        'resumen' => array_values($resumenPorCuenta),
    ];
}
