<?php
session_start();
if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Sesión no iniciada']);
    exit();
}
include '../../../config/autoloader.php';
use Config\Clases\Logs;

$response = ['status' => 'error', 'msg' => ''];

// ── Parámetros ────────────────────────────────────────────────────────────────
// id_ctb_doc → documento CTCB destino
// id_arqueo  → documento arqueo individual (id_tipo_doc=9) a asignar/desasignar
// id_arqueos → arreglo/JSON de documentos arqueo para asignación masiva
$id_ctb_doc = isset($_POST['id_ctb_doc']) ? (int) $_POST['id_ctb_doc'] : 0;
$id_arqueo = isset($_POST['id_arqueo']) ? (int) $_POST['id_arqueo'] : 0;
$accion = isset($_POST['accion']) ? trim($_POST['accion']) : 'asignar';

$idsArqueos = [];
if (isset($_POST['id_arqueos'])) {
    $rawIds = is_string($_POST['id_arqueos']) ? json_decode($_POST['id_arqueos'], true) : $_POST['id_arqueos'];
    if (is_array($rawIds)) {
        foreach ($rawIds as $rawId) {
            $idVal = (int) $rawId;
            if ($idVal > 0) {
                $idsArqueos[$idVal] = $idVal;
            }
        }
        $idsArqueos = array_values($idsArqueos);
    }
} elseif ($id_arqueo > 0) {
    $idsArqueos = [$id_arqueo];
}

$esAsignacion = ($accion === 'asignar' || $accion === 'asignar_masivo');
if ($id_ctb_doc <= 0 || ($esAsignacion && empty($idsArqueos)) || (!$esAsignacion && $id_arqueo <= 0)) {
    $response['msg'] = 'Parámetros inválidos.';
    echo json_encode($response);
    exit();
}

$iduser = $_SESSION['id_user'];
$nit_emp = $_SESSION['nit_emp'] ?? '';
$date = new DateTime('now', new DateTimeZone('America/Bogota'));
$fecha2 = $date->format('Y-m-d H:i:s');

try {
    $cmd = \Config\Clases\Conexion::getConexion();
    $cmd->beginTransaction();

    // ── Obtener cuentas CTCB ──────────────────────────────────────────────────
    $stmt = $cmd->prepare("SELECT
            `ctb_referencia`.`id_cuenta`,
            `ctb_referencia`.`id_cta_credito`
        FROM `ctb_referencia`
        INNER JOIN `ctb_fuente`
            ON (`ctb_referencia`.`id_ctb_fuente` = `ctb_fuente`.`id_doc_fuente`)
        WHERE `ctb_fuente`.`cod` = 'CTCB'
          AND `ctb_referencia`.`id_cuenta`      IS NOT NULL
          AND `ctb_referencia`.`id_cta_credito` IS NOT NULL
        LIMIT 1");
    $stmt->execute();
    $cuentas = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cuentas) {
        throw new Exception('No hay cuentas contables configuradas para CTCB en ctb_referencia.');
    }
    $id_cta_debito = (int) $cuentas['id_cuenta'];
    $id_cta_credito = (int) $cuentas['id_cta_credito'];

    // ── Obtener tercero de la institución (para el débito) ────────────────────
    $stmt = $cmd->prepare("SELECT `id_tercero_api` FROM `tb_terceros`
        WHERE `nit_tercero` = :nit
        LIMIT 1");
    $stmt->bindParam(':nit', $nit_emp);
    $stmt->execute();
    $rowInstitucion = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$rowInstitucion) {
        throw new Exception('No se encontró el tercero de la institución (NIT: ' . $nit_emp . ') en tb_terceros.');
    }
    $id_tercero_inst = (int) $rowInstitucion['id_tercero_api']; // tercero institución → débito

    // =========================================================================
    // ASIGNAR (individual o masivo)
    // =========================================================================
    if ($esAsignacion) {

        $stmtCheckArq = $cmd->prepare("SELECT `id_ctb_doc_tipo3` FROM `ctb_doc` WHERE `id_ctb_doc` = :id_arqueo LIMIT 1");
        $stmtDatosArq = $cmd->prepare("SELECT
                SUM(`ctb_libaux`.`debito`) AS `valor`,
                `ctb_doc`.`id_tercero`
            FROM `ctb_libaux`
            INNER JOIN `ctb_doc` ON (`ctb_libaux`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
            WHERE `ctb_libaux`.`id_ctb_doc` = :id_arqueo
            GROUP BY `ctb_doc`.`id_ctb_doc`
            LIMIT 1");
        $stmtInsCredito = $cmd->prepare("INSERT INTO `ctb_libaux`
            (`id_ctb_doc`, `id_tercero_api`, `id_cuenta`, `debito`, `credito`, `id_user_reg`, `fecha_reg`)
            VALUES (:id_ctb_doc, :id_tercero, :id_cuenta, 0, :credito, :iduser, :fecha)");
        $stmtUpdArq = $cmd->prepare("UPDATE `ctb_doc` SET `id_ctb_doc_tipo3` = :id_ctb_doc WHERE `id_ctb_doc` = :id_arqueo");

        $totalValor = 0.0;

        foreach ($idsArqueos as $idArq) {
            // Verificar que el arqueo exista y no esté ya vinculado
            $stmtCheckArq->bindValue(':id_arqueo', $idArq, PDO::PARAM_INT);
            $stmtCheckArq->execute();
            $docArq = $stmtCheckArq->fetch(PDO::FETCH_ASSOC);

            if (!$docArq) {
                throw new Exception("Documento arqueo ($idArq) no encontrado.");
            }
            if (!is_null($docArq['id_ctb_doc_tipo3'])) {
                throw new Exception("El documento arqueo ($idArq) ya está asignado a otro documento de consignación.");
            }

            // Obtener valor y tercero del arqueo
            $stmtDatosArq->bindValue(':id_arqueo', $idArq, PDO::PARAM_INT);
            $stmtDatosArq->execute();
            $datosArqueo = $stmtDatosArq->fetch(PDO::FETCH_ASSOC);

            if (!$datosArqueo || $datosArqueo['valor'] <= 0) {
                throw new Exception("El documento arqueo ($idArq) no tiene movimientos o su valor es cero.");
            }
            $valor = (float) $datosArqueo['valor'];
            $id_tercero = (int) $datosArqueo['id_tercero']; // tercero del arqueo → crédito

            // ── CRÉDITO: una fila nueva por cada arqueo ───────────────────────
            $stmtInsCredito->bindValue(':id_ctb_doc', $id_ctb_doc, PDO::PARAM_INT);
            $stmtInsCredito->bindValue(':id_tercero', $id_tercero, PDO::PARAM_INT);
            $stmtInsCredito->bindValue(':id_cuenta', $id_cta_credito, PDO::PARAM_INT);
            $stmtInsCredito->bindValue(':credito', $valor);
            $stmtInsCredito->bindValue(':iduser', $iduser, PDO::PARAM_INT);
            $stmtInsCredito->bindValue(':fecha', $fecha2);
            $stmtInsCredito->execute();
            if ($cmd->lastInsertId() > 0) {
                Logs::guardaLog("INSERT INTO `ctb_libaux` (`id_ctb_doc`, `id_tercero_api`, `id_cuenta`, `debito`, `credito`, `id_user_reg`, `fecha_reg`) VALUES ($id_ctb_doc, $id_tercero, $id_cta_credito, 0, '$valor', $iduser, '$fecha2')");
            }

            // ── Vincular el arqueo al CTCB ────────────────────────────────────
            $stmtUpdArq->bindValue(':id_ctb_doc', $id_ctb_doc, PDO::PARAM_INT);
            $stmtUpdArq->bindValue(':id_arqueo', $idArq, PDO::PARAM_INT);
            $stmtUpdArq->execute();
            if ($stmtUpdArq->rowCount() > 0) {
                Logs::guardaLog("UPDATE `ctb_doc` SET `id_ctb_doc_tipo3` = $id_ctb_doc WHERE `id_ctb_doc` = $idArq");
            }

            $totalValor += $valor;
        }

        $totalValor = round($totalValor, 2);
        $totalValorStr = number_format($totalValor, 2, '.', '');

        // ── DÉBITO: una sola fila acumulada ──────────────────────────────────
        $stmt = $cmd->prepare("SELECT `id_ctb_libaux` FROM `ctb_libaux`
            WHERE `id_ctb_doc` = :id_ctb_doc
              AND `id_cuenta`   = :id_cta_debito
              AND `debito`      > 0
            LIMIT 1");
        $stmt->bindParam(':id_ctb_doc', $id_ctb_doc, PDO::PARAM_INT);
        $stmt->bindParam(':id_cta_debito', $id_cta_debito, PDO::PARAM_INT);
        $stmt->execute();
        $filaDebito = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($filaDebito) {
            // Ya existe → sumar el nuevo valor total
            $stmt = $cmd->prepare("UPDATE `ctb_libaux`
                SET `debito` = `debito` + :valor,
                    `id_user_reg` = :iduser,
                    `fecha_reg`   = :fecha
                WHERE `id_ctb_doc` = :id_ctb_doc
                  AND `id_cuenta`  = :id_cta_debito
                  AND `debito`     > 0");
            $stmt->bindParam(':valor', $totalValorStr, PDO::PARAM_STR);
            $stmt->bindParam(':iduser', $iduser, PDO::PARAM_INT);
            $stmt->bindParam(':fecha', $fecha2);
            $stmt->bindParam(':id_ctb_doc', $id_ctb_doc, PDO::PARAM_INT);
            $stmt->bindParam(':id_cta_debito', $id_cta_debito, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
                Logs::guardaLog("UPDATE `ctb_libaux` SET `debito` = `debito` + $totalValorStr, `id_user_reg` = $iduser, `fecha_reg` = '$fecha2' WHERE `id_ctb_doc` = $id_ctb_doc AND `id_cuenta` = $id_cta_debito AND `debito` > 0");
            }
        } else {
            // Primera vez → INSERT (tercero = institución)
            $stmt = $cmd->prepare("INSERT INTO `ctb_libaux`
                (`id_ctb_doc`, `id_tercero_api`, `id_cuenta`, `debito`, `credito`, `id_user_reg`, `fecha_reg`)
                VALUES (:id_ctb_doc, :id_tercero, :id_cuenta, :debito, 0, :iduser, :fecha)");
            $stmt->bindParam(':id_ctb_doc', $id_ctb_doc, PDO::PARAM_INT);
            $stmt->bindParam(':id_tercero', $id_tercero_inst, PDO::PARAM_INT);
            $stmt->bindParam(':id_cuenta', $id_cta_debito, PDO::PARAM_INT);
            $stmt->bindParam(':debito', $totalValorStr);
            $stmt->bindParam(':iduser', $iduser, PDO::PARAM_INT);
            $stmt->bindParam(':fecha', $fecha2);
            $stmt->execute();
            if ($cmd->lastInsertId() > 0) {
                Logs::guardaLog("INSERT INTO `ctb_libaux` (`id_ctb_doc`, `id_tercero_api`, `id_cuenta`, `debito`, `credito`, `id_user_reg`, `fecha_reg`) VALUES ($id_ctb_doc, $id_tercero_inst, $id_cta_debito, '$totalValorStr', 0, $iduser, '$fecha2')");
            }
        }

        $cmd->commit();
        $totalAsignados = count($idsArqueos);
        $response['status'] = 'ok';
        $response['msg'] = $totalAsignados === 1
            ? 'Consignación asignada correctamente.'
            : $totalAsignados . ' arqueos asignados correctamente.';
        $response['valor'] = number_format($totalValor, 2, ',', '.');

        // =========================================================================
        // DESASIGNAR
        // =========================================================================
    } elseif ($accion === 'desasignar') {

        // ── Obtener valor y tercero del arqueo ────────────────────────────────
        $stmt = $cmd->prepare("SELECT
                SUM(`ctb_libaux`.`debito`) AS `valor`,
                `ctb_doc`.`id_tercero`
            FROM `ctb_libaux`
            INNER JOIN `ctb_doc` ON (`ctb_libaux`.`id_ctb_doc` = `ctb_doc`.`id_ctb_doc`)
            WHERE `ctb_libaux`.`id_ctb_doc` = :id_arqueo
            GROUP BY `ctb_doc`.`id_ctb_doc`
            LIMIT 1");
        $stmt->bindParam(':id_arqueo', $id_arqueo, PDO::PARAM_INT);
        $stmt->execute();
        $datosArqueo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$datosArqueo || $datosArqueo['valor'] <= 0) {
            throw new Exception('El documento arqueo no tiene movimientos o su valor es cero.');
        }
        $valor = (float) $datosArqueo['valor'];
        $id_tercero = (int) $datosArqueo['id_tercero']; // tercero del arqueo → crédito

        // ── DÉBITO: restar el valor del arqueo quitado ────────────────────────
        $stmt = $cmd->prepare("UPDATE `ctb_libaux`
            SET `debito` = `debito` - :valor,
                `id_user_reg` = :iduser,
                `fecha_reg`   = :fecha
            WHERE `id_ctb_doc` = :id_ctb_doc
              AND `id_cuenta`  = :id_cta_debito
              AND `debito`     > 0");
        $stmt->bindParam(':valor', $valor, PDO::PARAM_STR);
        $stmt->bindParam(':iduser', $iduser, PDO::PARAM_INT);
        $stmt->bindParam(':fecha', $fecha2);
        $stmt->bindParam(':id_ctb_doc', $id_ctb_doc, PDO::PARAM_INT);
        $stmt->bindParam(':id_cta_debito', $id_cta_debito, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            Logs::guardaLog("UPDATE `ctb_libaux` SET `debito` = `debito` - $valor, `id_user_reg` = $iduser, `fecha_reg` = '$fecha2' WHERE `id_ctb_doc` = $id_ctb_doc AND `id_cuenta` = $id_cta_debito AND `debito` > 0");
        }

        // ── CRÉDITO: eliminar la fila del arqueo (por cuenta + tercero + valor) ──
        $stmt = $cmd->prepare("DELETE FROM `ctb_libaux`
            WHERE `id_ctb_doc`    = :id_ctb_doc
              AND `id_cuenta`     = :id_cta_credito
              AND `id_tercero_api`= :id_tercero
              AND `credito`       = :credito
            LIMIT 1");
        $stmt->bindParam(':id_ctb_doc', $id_ctb_doc, PDO::PARAM_INT);
        $stmt->bindParam(':id_cta_credito', $id_cta_credito, PDO::PARAM_INT);
        $stmt->bindParam(':id_tercero', $id_tercero, PDO::PARAM_INT);
        $stmt->bindParam(':credito', $valor);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            Logs::guardaLog("DELETE FROM `ctb_libaux` WHERE `id_ctb_doc` = $id_ctb_doc AND `id_cuenta` = $id_cta_credito AND `id_tercero_api` = $id_tercero AND `credito` = $valor LIMIT 1");
        }

        // ── Liberar el arqueo ─────────────────────────────────────────────────
        $stmt = $cmd->prepare("UPDATE `ctb_doc` SET `id_ctb_doc_tipo3` = NULL WHERE `id_ctb_doc` = :id_arqueo");
        $stmt->bindParam(':id_arqueo', $id_arqueo, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            Logs::guardaLog("UPDATE `ctb_doc` SET `id_ctb_doc_tipo3` = NULL WHERE `id_ctb_doc` = $id_arqueo");
        }

        $cmd->commit();
        $response['status'] = 'ok';
        $response['msg'] = 'Documento desasignado correctamente.';

    } else {
        throw new Exception('Acción no reconocida.');
    }

} catch (Exception $e) {
    if (isset($cmd) && $cmd->inTransaction()) {
        $cmd->rollBack();
    }
    $response['msg'] = $e->getMessage();
}

echo json_encode($response);
