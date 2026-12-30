<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: ../../../index.php');
    exit();
}

include '../../../../config/autoloader.php';
include '../../../financiero/consultas.php';

use Config\Clases\Logs;
use Src\Common\Php\Clases\Permisos;

header('Content-Type: application/json; charset=utf-8');

$response = [
    'status' => 'error',
    'msg' => 'No fue posible procesar la liberación.',
];

$id_rol = $_SESSION['rol'];
$id_user = $_SESSION['id_user'];
$permisos = new Permisos();
$opciones = $permisos->PermisoOpciones($id_user);

if (!($permisos->PermisosUsuario($opciones, 5501, 2) || $permisos->PermisosUsuario($opciones, 5501, 3) || $permisos->PermisosUsuario($opciones, 5501, 5) || $id_rol == 1)) {
    $response['msg'] = 'No tiene permisos para realizar esta acción.';
    echo json_encode($response);
    exit();
}

$id_ctb_doc = isset($_POST['id_ctb_doc']) ? intval($_POST['id_ctb_doc']) : 0;
if ($id_ctb_doc <= 0) {
    $response['msg'] = 'Identificador de causación no válido.';
    echo json_encode($response);
    exit();
}

$date = new DateTime('now', new DateTimeZone('America/Bogota'));
$fecha_actual = $date->format('Y-m-d');
$fecha_reg = $date->format('Y-m-d H:i:s');

try {
    $cmd = \Config\Clases\Conexion::getConexion();

    $fecha_cierre = fechaCierre($_SESSION['vigencia'], 55, $cmd);
    if ($fecha_actual <= $fecha_cierre) {
        $response['msg'] = 'El período contable actual (' . $fecha_actual . ') está cerrado (fecha cierre: ' . $fecha_cierre . ').';
        echo json_encode($response);
        exit();
    }

    // Garantizar tabla de trazabilidad de liberaciones fuera de la transacción (DDL)
    $cmd->exec("CREATE TABLE IF NOT EXISTS `ctb_cop_liberacion` (
        `id_liberacion` int NOT NULL AUTO_INCREMENT,
        `id_ctb_doc_ncon` int NOT NULL,
        `id_ctb_doc_cop` int NOT NULL,
        `id_pto_cop_det` int NOT NULL,
        `valor_liberado` decimal(12,2) NOT NULL DEFAULT 0.00,
        `id_user_reg` int DEFAULT NULL,
        `fecha_reg` datetime DEFAULT NULL,
        PRIMARY KEY (`id_liberacion`),
        KEY `idx_ncon` (`id_ctb_doc_ncon`),
        KEY `idx_cop` (`id_ctb_doc_cop`),
        KEY `idx_cop_det` (`id_pto_cop_det`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3");

    $cmd->beginTransaction();

    // 1. Bloquear y validar documento origen (solo id_tipo_doc = 3 y estado = 2)
    $stmtDoc = $cmd->prepare("SELECT `id_ctb_doc`, `id_vigencia`, `id_tipo_doc`, `id_manu`, `id_tercero`, `detalle`, `estado`
                              FROM `ctb_doc`
                              WHERE `id_ctb_doc` = ?
                              FOR UPDATE");
    $stmtDoc->execute([$id_ctb_doc]);
    $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);

    if (!$doc) {
        throw new Exception('No se encontró la causación especificada.');
    }
    if ((int)$doc['id_tipo_doc'] !== 3) {
        throw new Exception('Este proceso solo aplica para causaciones de cuentas por pagar (id_tipo_doc = 3).');
    }
    if ((int)$doc['estado'] !== 2) {
        throw new Exception('La causación debe estar en estado Cerrado para liberar saldos.');
    }

    // 2. Consultar y bloquear filas de pto_cop_detalle y calcular saldo real frente a pto_pag_detalle
    $stmtCopLock = $cmd->prepare("SELECT `id_pto_cop_det`, `valor`, `valor_liberado`
                                  FROM `pto_cop_detalle`
                                  WHERE `id_ctb_doc` = ?
                                  FOR UPDATE");
    $stmtCopLock->execute([$id_ctb_doc]);
    $copRows = $stmtCopLock->fetchAll(PDO::FETCH_ASSOC);

    if (empty($copRows)) {
        throw new Exception('La causación no tiene imputaciones presupuestales en pto_cop_detalle.');
    }

    $stmtPag = $cmd->prepare("SELECT `pd`.`id_pto_cop_det`, SUM(IFNULL(`pd`.`valor`, 0) - IFNULL(`pd`.`valor_liberado`, 0)) AS `val_pag`
                              FROM `pto_pag_detalle` AS `pd`
                              INNER JOIN `ctb_doc` AS `dp` ON (`pd`.`id_ctb_doc` = `dp`.`id_ctb_doc`)
                              INNER JOIN `pto_cop_detalle` AS `cop` ON (`pd`.`id_pto_cop_det` = `cop`.`id_pto_cop_det`)
                              WHERE `cop`.`id_ctb_doc` = ? AND `dp`.`estado` > 0
                              GROUP BY `pd`.`id_pto_cop_det`");
    $stmtPag->execute([$id_ctb_doc]);
    $pagados = $stmtPag->fetchAll(PDO::FETCH_KEY_PAIR);

    $saldosDisponibles = [];
    $totalCopBruto = 0.0;
    foreach ($copRows as $cr) {
        $idDet = (int)$cr['id_pto_cop_det'];
        $causado = round((float)$cr['valor'], 2);
        $libPrev = round((float)($cr['valor_liberado'] ?? 0), 2);
        $pagado = round((float)($pagados[$idDet] ?? 0), 2);
        $saldo = round(($causado - $libPrev) - $pagado, 2);
        if ($saldo < 0) {
            $saldo = 0.0;
        }
        $saldosDisponibles[$idDet] = $saldo;
        $totalCopBruto += $causado;
    }
    $totalCopBruto = round($totalCopBruto, 2);

    // Determinar montos a liberar por cada id_pto_cop_det
    $postLiberar = isset($_POST['valor_liberar']) && is_array($_POST['valor_liberar']) ? $_POST['valor_liberar'] : null;
    $montosLiberar = [];
    $totalLiberar = 0.0;

    foreach ($saldosDisponibles as $idDet => $saldoDisp) {
        if ($postLiberar !== null) {
            if (!array_key_exists($idDet, $postLiberar) && !array_key_exists((string)$idDet, $postLiberar)) {
                $monto = 0.0;
            } else {
                $raw = str_replace(',', '', (string)($postLiberar[$idDet] ?? $postLiberar[(string)$idDet] ?? 0));
                $monto = round((float)$raw, 2);
            }
        } else {
            $monto = $saldoDisp;
        }

        if ($monto < 0) {
            throw new Exception('El valor a liberar por rubro no puede ser negativo.');
        }
        if ($monto > $saldoDisp + 0.009) {
            throw new Exception('El valor a liberar ($' . number_format($monto, 2, ',', '.') . ') supera el saldo disponible por pagar ($' . number_format($saldoDisp, 2, ',', '.') . ').');
        }
        if ($monto > $saldoDisp) {
            $monto = $saldoDisp;
        }
        if ($monto > 0) {
            $montosLiberar[$idDet] = $monto;
            $totalLiberar += $monto;
        }
    }
    $totalLiberar = round($totalLiberar, 2);

    if ($totalLiberar <= 0) {
        throw new Exception('No hay saldo válido mayor a cero para liberar.');
    }

    // 3. Resolver documento fuente NCON y calcular consecutivo id_manu
    $ncon = $cmd->query("SELECT `id_doc_fuente`, `cod`, `nombre`
                         FROM `ctb_fuente`
                         WHERE `cod` = 'NCON' AND `estado` = 1
                         LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$ncon) {
        throw new Exception('No se encontró el documento fuente NCON activo en ctb_fuente.');
    }
    $idTipoNcon = (int)$ncon['id_doc_fuente'];
    $idVigencia = (int)$doc['id_vigencia'];

    $stmtMax = $cmd->prepare("SELECT COALESCE(MAX(`id_manu`), 0) AS `max_num`
                              FROM `ctb_doc`
                              WHERE `id_vigencia` = ? AND `id_tipo_doc` = ?
                              FOR UPDATE");
    $stmtMax->execute([$idVigencia, $idTipoNcon]);
    $nuevoIdManu = (int)$stmtMax->fetchColumn() + 1;

    $stmtExiste = $cmd->prepare("SELECT COUNT(*) FROM `ctb_doc` WHERE `id_vigencia` = ? AND `id_tipo_doc` = ? AND `id_manu` = ?");
    while (true) {
        $stmtExiste->execute([$idVigencia, $idTipoNcon, $nuevoIdManu]);
        if ((int)$stmtExiste->fetchColumn() === 0) {
            break;
        }
        $nuevoIdManu++;
    }

    // 4. Preparar concepto anteponiendo REVERSIÓN
    $conceptoPost = isset($_POST['detalle']) ? trim((string)$_POST['detalle']) : trim((string)($doc['detalle'] ?? ''));
    if ($conceptoPost === '') {
        $conceptoPost = trim((string)($doc['detalle'] ?? 'LIBERACIÓN DE CAUSACIÓN #' . $doc['id_manu']));
    }
    if (mb_stripos($conceptoPost, 'REVERSIÓN', 0, 'UTF-8') !== 0 && mb_stripos($conceptoPost, 'REVERSION', 0, 'UTF-8') !== 0) {
        $conceptoFinal = 'REVERSIÓN ' . $conceptoPost;
    } else {
        $conceptoFinal = $conceptoPost;
    }

    // 5. Insertar nuevo documento en ctb_doc como NCON (estado = 2 Cerrado)
    $estadoNcon = 2;
    $stmtInsertDoc = $cmd->prepare("INSERT INTO `ctb_doc`
        (`id_vigencia`, `id_tipo_doc`, `id_manu`, `id_tercero`, `fecha`, `detalle`, `estado`, `id_user_reg`, `fecha_reg`, `id_ctb_doc_tipo3`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtInsertDoc->execute([
        $idVigencia,
        $idTipoNcon,
        $nuevoIdManu,
        $doc['id_tercero'],
        $fecha_actual,
        $conceptoFinal,
        $estadoNcon,
        $id_user,
        $fecha_reg,
        $id_ctb_doc,
    ]);
    $idDocNcon = (int)$cmd->lastInsertId();
    if ($idDocNcon <= 0) {
        throw new Exception('Error al insertar el documento Nota Contable en ctb_doc.');
    }
    Logs::guardaLog("INSERT INTO `ctb_doc` (`id_vigencia`,`id_tipo_doc`,`id_manu`,`id_tercero`,`fecha`,`detalle`,`estado`,`id_user_reg`,`fecha_reg`,`id_ctb_doc_tipo3`) VALUES ($idVigencia, $idTipoNcon, $nuevoIdManu, {$doc['id_tercero']}, '$fecha_actual', " . $cmd->quote($conceptoFinal) . ", $estadoNcon, $id_user, '$fecha_reg', $id_ctb_doc)");

    // 6. Actualizar pto_cop_detalle.valor_liberado y registrar detalle de trazabilidad
    $stmtUpdCop = $cmd->prepare("UPDATE `pto_cop_detalle`
                                 SET `valor_liberado` = ROUND(IFNULL(`valor_liberado`, 0) + ?, 2),
                                     `id_user_act` = ?,
                                     `fecha_act` = ?
                                 WHERE `id_pto_cop_det` = ?");
    $stmtInsRel = $cmd->prepare("INSERT INTO `ctb_cop_liberacion`
                                 (`id_ctb_doc_ncon`, `id_ctb_doc_cop`, `id_pto_cop_det`, `valor_liberado`, `id_user_reg`, `fecha_reg`)
                                 VALUES (?, ?, ?, ?, ?, ?)");

    foreach ($montosLiberar as $idDet => $monto) {
        $stmtUpdCop->execute([$monto, $id_user, $fecha_reg, $idDet]);
        $stmtInsRel->execute([$idDocNcon, $id_ctb_doc, $idDet, $monto, $id_user, $fecha_reg]);
        Logs::guardaLog("UPDATE `pto_cop_detalle` SET `valor_liberado` = IFNULL(`valor_liberado`,0) + $monto, `id_user_act` = $id_user, `fecha_act` = '$fecha_reg' WHERE `id_pto_cop_det` = $idDet (NCON=$idDocNcon)");
    }

    // 7. Consultar ctb_libaux original e insertar movimiento contable invertido (Débito <-> Crédito)
    $stmtLibOrig = $cmd->prepare("SELECT `id_ctb_libaux`, `id_tercero_api`, `id_cuenta`, `debito`, `credito`, `ref`, `id_sede`
                                  FROM `ctb_libaux`
                                  WHERE `id_ctb_doc` = ?
                                  ORDER BY `id_ctb_libaux` ASC");
    $stmtLibOrig->execute([$id_ctb_doc]);
    $libOrig = $stmtLibOrig->fetchAll(PDO::FETCH_ASSOC);

    if (empty($libOrig)) {
        throw new Exception('La causación origen no tiene líneas contables en ctb_libaux.');
    }

    $postDeb = isset($_POST['libaux_debito']) && is_array($_POST['libaux_debito']) ? $_POST['libaux_debito'] : null;
    $postCred = isset($_POST['libaux_credito']) && is_array($_POST['libaux_credito']) ? $_POST['libaux_credito'] : null;

    $totalLibDebOrig = 0.0;
    foreach ($libOrig as $lo) {
        $totalLibDebOrig += (float)$lo['debito'];
    }
    $baseEscala = $totalCopBruto > 0 ? $totalCopBruto : $totalLibDebOrig;
    $ratio = ($baseEscala > 0 && abs($totalLiberar - $baseEscala) > 0.009) ? ($totalLiberar / $baseEscala) : 1.0;

    $lineasInsertar = [];
    $sumDeb = 0.0;
    $sumCred = 0.0;
    $maxDebIdx = -1;
    $maxCredIdx = -1;
    $maxDebVal = -1.0;
    $maxCredVal = -1.0;

    foreach ($libOrig as $idx => $lo) {
        $idLibOrig = (int)$lo['id_ctb_libaux'];
        $origDeb = round((float)$lo['debito'], 2);
        $origCred = round((float)$lo['credito'], 2);

        if ($postDeb !== null && $postCred !== null) {
            $revDeb = round((float)str_replace(',', '', (string)($postDeb[$idLibOrig] ?? 0)), 2);
            $revCred = round((float)str_replace(',', '', (string)($postCred[$idLibOrig] ?? 0)), 2);

            // Garantizar inversión estricta: lo que estaba en débito pasa a crédito y viceversa
            if ($origDeb > 0 && $origCred == 0 && $revDeb > 0) {
                throw new Exception('Una cuenta que estaba en débito en la causación no puede quedar en débito en la reversión.');
            }
            if ($origCred > 0 && $origDeb == 0 && $revCred > 0) {
                throw new Exception('Una cuenta que estaba en crédito en la causación no puede quedar en crédito en la reversión.');
            }
            if ($revDeb < 0 || $revCred < 0) {
                throw new Exception('Los valores contables de reversión no pueden ser negativos.');
            }
        } else {
            $revDeb = $ratio === 1.0 ? $origCred : round($origCred * $ratio, 2);
            $revCred = $ratio === 1.0 ? $origDeb : round($origDeb * $ratio, 2);
        }

        $lineasInsertar[] = [
            'id_tercero_api' => $lo['id_tercero_api'],
            'id_cuenta' => $lo['id_cuenta'],
            'debito' => $revDeb,
            'credito' => $revCred,
            'ref' => (int)($lo['ref'] ?? 0),
            'id_sede' => $lo['id_sede'],
        ];

        $sumDeb += $revDeb;
        $sumCred += $revCred;
        if ($revDeb > $maxDebVal) {
            $maxDebVal = $revDeb;
            $maxDebIdx = $idx;
        }
        if ($revCred > $maxCredVal) {
            $maxCredVal = $revCred;
            $maxCredIdx = $idx;
        }
    }

    // Si los valores se calcularon automáticamente, ajustar posible diferencia de 0.01 por redondeo
    if ($postDeb === null || $postCred === null) {
        $diff = round($sumDeb - $sumCred, 2);
        if (abs($diff) > 0 && abs($diff) <= 1.00) {
            if ($diff > 0 && $maxCredIdx >= 0) {
                $lineasInsertar[$maxCredIdx]['credito'] = round($lineasInsertar[$maxCredIdx]['credito'] + $diff, 2);
                $sumCred = round($sumCred + $diff, 2);
            } elseif ($diff < 0 && $maxDebIdx >= 0) {
                $lineasInsertar[$maxDebIdx]['debito'] = round($lineasInsertar[$maxDebIdx]['debito'] + abs($diff), 2);
                $sumDeb = round($sumDeb + abs($diff), 2);
            }
        }
    }

    $sumDeb = round($sumDeb, 2);
    $sumCred = round($sumCred, 2);
    if ($sumDeb <= 0 || abs($sumDeb - $sumCred) > 0.009) {
        throw new Exception('El asiento contable invertido no cumple partida doble (Débito: ' . number_format($sumDeb, 2) . ' vs Crédito: ' . number_format($sumCred, 2) . ').');
    }

    $stmtInsLib = $cmd->prepare("INSERT INTO `ctb_libaux`
        (`id_ctb_doc`, `id_tercero_api`, `id_cuenta`, `debito`, `credito`, `ref`, `id_sede`, `id_user_reg`, `fecha_reg`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($lineasInsertar as $linea) {
        if ($linea['debito'] == 0.0 && $linea['credito'] == 0.0) {
            continue;
        }
        $stmtInsLib->execute([
            $idDocNcon,
            $linea['id_tercero_api'],
            $linea['id_cuenta'],
            $linea['debito'],
            $linea['credito'],
            $linea['ref'],
            $linea['id_sede'],
            $id_user,
            $fecha_reg,
        ]);
    }

    $cmd->commit();

    $response['status'] = 'ok';
    $response['id_ncon'] = $idDocNcon;
    $response['id_manu'] = $nuevoIdManu;
    $response['msg'] = 'Nota Contable NCON #' . $nuevoIdManu . ' generada y saldo liberado por $' . number_format($totalLiberar, 2, ',', '.');
} catch (Throwable $e) {
    if (isset($cmd) && $cmd->inTransaction()) {
        $cmd->rollBack();
    }
    $response['msg'] = $e->getMessage();
}

echo json_encode($response);
