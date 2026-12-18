<?php

namespace Src\Common\Php\Clases;

use Config\Clases\Logs;
use DateTime;
use DateTimeZone;
use Exception;
use PDO;

/**
 * Gestiona las validaciones y reversiones de estado del flujo
 * Nómina <-> Presupuesto <-> Contabilidad <-> Tesorería
 * apoyado en la tabla `nom_nomina_pto_ctb_tes`.
 */
class NominaFlujo
{
    /**
     * Obtiene la fecha y hora actual en zona horaria de Bogotá.
     */
    private static function ahora(): string
    {
        $date = new DateTime('now', new DateTimeZone('America/Bogota'));
        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Verifica si existe al menos un registro que cumpla la consulta.
     */
    private static function existeRegistro(PDO $cmd, string $sql, array $params): bool
    {
        $stmt = $cmd->prepare($sql);
        $stmt->execute($params);
        $existe = $stmt->fetchColumn() !== false;
        $stmt->closeCursor();
        return $existe;
    }

    /**
     * Actualiza el estado (o planilla si tipo = 'PL') de `nom_nominas`
     * solo cuando el estado actual es mayor o igual al umbral indicado.
     */
    private static function revertirEstadoNomina(
        PDO $cmd,
        int $idNomina,
        string $tipo,
        int $nuevoEstado,
        int $minEstadoActual
    ): void {
        if ($idNomina <= 0) {
            return;
        }
        $columna = ($tipo === 'PL') ? 'planilla' : 'estado';
        $sql = "UPDATE `nom_nominas`
                SET `{$columna}` = ?
                WHERE `id_nomina` = ? AND `{$columna}` >= ?";
        $stmt = $cmd->prepare($sql);
        $stmt->execute([$nuevoEstado, $idNomina, $minEstadoActual]);
        if ($stmt->rowCount() > 0) {
            Logs::guardaLog("UPDATE `nom_nominas` SET `{$columna}` = {$nuevoEstado} WHERE `id_nomina` = {$idNomina} AND `{$columna}` >= {$minEstadoActual}");
        }
        $stmt->closeCursor();
    }

    /**
     * Limpia columnas de una fila en `nom_nomina_pto_ctb_tes`.
     *
     * @param array<int, string> $columnas
     */
    private static function limpiarColumnasRelacion(PDO $cmd, int $idRelacion, array $columnas): void
    {
        if ($idRelacion <= 0 || empty($columnas)) {
            return;
        }
        $sets = [];
        foreach ($columnas as $col) {
            $sets[] = "`{$col}` = NULL";
        }
        $ahora = self::ahora();
        $sets[] = "`fec_act` = ?";
        $sql = "UPDATE `nom_nomina_pto_ctb_tes` SET " . implode(', ', $sets) . " WHERE `id` = ?";
        $stmt = $cmd->prepare($sql);
        $stmt->execute([$ahora, $idRelacion]);
        if ($stmt->rowCount() > 0) {
            $logSets = implode(', ', array_map(function ($c) {
                return "`{$c}` = NULL";
            }, $columnas)) . ", `fec_act` = '{$ahora}'";
            Logs::guardaLog("UPDATE `nom_nomina_pto_ctb_tes` SET {$logSets} WHERE `id` = {$idRelacion}");
        }
        $stmt->closeCursor();
    }

    /**
     * Elimina una fila de `nom_nomina_pto_ctb_tes`.
     */
    private static function eliminarRelacion(PDO $cmd, int $idRelacion): void
    {
        if ($idRelacion <= 0) {
            return;
        }
        $stmt = $cmd->prepare("DELETE FROM `nom_nomina_pto_ctb_tes` WHERE `id` = ?");
        $stmt->execute([$idRelacion]);
        if ($stmt->rowCount() > 0) {
            Logs::guardaLog("DELETE FROM `nom_nomina_pto_ctb_tes` WHERE `id` = {$idRelacion}");
        }
        $stmt->closeCursor();
    }

    /**
     * Obtiene las filas de `nom_nomina_pto_ctb_tes` asociadas a un documento de Tesorería (CEVA),
     * ya sea por `ceva` directo, por `pto_pag_detalle -> pto_cop_detalle -> cnom`,
     * o por `ctb_doc.id_ctb_doc_tipo3 -> cnom` (para soportar planillas con dos CEVAs o sin pto).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerRelacionesPorCeva(PDO $cmd, int $idCeva): array
    {
        if ($idCeva <= 0) {
            return [];
        }
        $sql = "SELECT DISTINCT `t`.*
                FROM `nom_nomina_pto_ctb_tes` `t`
                LEFT JOIN `pto_cop_detalle` `cd`
                    ON (`cd`.`id_ctb_doc` = `t`.`cnom`)
                LEFT JOIN `pto_pag_detalle` `pd`
                    ON (`pd`.`id_pto_cop_det` = `cd`.`id_pto_cop_det` AND `pd`.`id_ctb_doc` = ?)
                LEFT JOIN `ctb_doc` `d`
                    ON (`d`.`id_ctb_doc` = ? AND `d`.`id_tipo_doc` = 4 AND `d`.`id_ctb_doc_tipo3` = `t`.`cnom`)
                WHERE `t`.`ceva` = ?
                   OR `pd`.`id_ctb_doc` IS NOT NULL
                   OR `d`.`id_ctb_doc` IS NOT NULL
                FOR UPDATE";
        $stmt = $cmd->prepare($sql);
        $stmt->execute([$idCeva, $idCeva, $idCeva]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();
        return $rows;
    }

    /**
     * Determina si una fila de `nom_nomina_pto_ctb_tes` conserva algún CEVA activo (`estado > 0`),
     * excluyendo opcionalmente un `id_ctb_doc` que acaba de ser anulado o va a ser eliminado.
     */
    public static function tieneCevasActivos(PDO $cmd, array $relacion, int $excluirIdCtbDoc = 0): bool
    {
        $cevaRel = isset($relacion['ceva']) ? (int)$relacion['ceva'] : 0;
        if ($cevaRel > 0 && $cevaRel !== $excluirIdCtbDoc) {
            if (self::existeRegistro(
                $cmd,
                "SELECT 1 FROM `ctb_doc` WHERE `id_ctb_doc` = ? AND `estado` > 0 LIMIT 1",
                [$cevaRel]
            )) {
                return true;
            }
        }

        $cnomRel = isset($relacion['cnom']) ? (int)$relacion['cnom'] : 0;
        if ($cnomRel > 0) {
            if (self::existeRegistro(
                $cmd,
                "SELECT 1
                 FROM `pto_pag_detalle` `pd`
                 INNER JOIN `pto_cop_detalle` `cd` ON (`pd`.`id_pto_cop_det` = `cd`.`id_pto_cop_det`)
                 INNER JOIN `ctb_doc` `d` ON (`pd`.`id_ctb_doc` = `d`.`id_ctb_doc`)
                 WHERE `cd`.`id_ctb_doc` = ?
                   AND `d`.`estado` > 0
                   AND `d`.`id_ctb_doc` <> ?
                 LIMIT 1",
                [$cnomRel, $excluirIdCtbDoc]
            )) {
                return true;
            }

            if (self::existeRegistro(
                $cmd,
                "SELECT 1
                 FROM `ctb_doc`
                 WHERE `id_tipo_doc` = 4
                   AND `id_ctb_doc_tipo3` = ?
                   AND `estado` > 0
                   AND `id_ctb_doc` <> ?
                 LIMIT 1",
                [$cnomRel, $excluirIdCtbDoc]
            )) {
                return true;
            }
        }

        return false;
    }

    /**
     * Reversa la etapa de Tesorería cuando un CEVA es anulado (`estado = 0`) o eliminado.
     * En planillas patronales (`PL`) puede haber 2 CEVAs; solo revierte `planilla` a 4
     * cuando ninguno de los CEVAs asociados permanece activo.
     */
    public static function reversarTesoreria(PDO $cmd, int $idCeva): void
    {
        $relaciones = self::obtenerRelacionesPorCeva($cmd, $idCeva);
        if (empty($relaciones)) {
            return;
        }

        foreach ($relaciones as $rel) {
            $idRel = (int)$rel['id'];
            $idNomina = (int)$rel['id_nomina'];
            $tipo = (string)($rel['tipo'] ?? '');
            $tieneOtroCeva = self::tieneCevasActivos($cmd, $rel, $idCeva);

            if ((int)($rel['ceva'] ?? 0) === $idCeva || !$tieneOtroCeva) {
                self::limpiarColumnasRelacion($cmd, $idRel, ['ceva']);
            }

            if (!$tieneOtroCeva) {
                self::revertirEstadoNomina($cmd, $idNomina, $tipo, 4, 5);
            }
        }
    }

    /**
     * Valida que una causación contable (CNOM / ctb_doc) no tenga CEVAs activos en Tesorería.
     *
     * @throws Exception
     */
    public static function validarAnularOeliminarCnom(PDO $cmd, int $idCnom): void
    {
        if ($idCnom <= 0) {
            return;
        }

        $stmt = $cmd->prepare("SELECT * FROM `nom_nomina_pto_ctb_tes` WHERE `cnom` = ? FOR UPDATE");
        $stmt->execute([$idCnom]);
        $relaciones = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();

        foreach ($relaciones as $rel) {
            if (self::tieneCevasActivos($cmd, $rel)) {
                throw new Exception('No se puede anular, eliminar o abrir la causación de nómina porque tiene comprobantes de egreso activos en Tesorería.');
            }
        }

        // Respaldo genérico por pto_pag_detalle / id_ctb_doc_tipo3 si es causación presupuestal
        if (self::existeRegistro(
            $cmd,
            "SELECT 1
             FROM `pto_pag_detalle` `pd`
             INNER JOIN `pto_cop_detalle` `cd` ON (`pd`.`id_pto_cop_det` = `cd`.`id_pto_cop_det`)
             INNER JOIN `ctb_doc` `d` ON (`pd`.`id_ctb_doc` = `d`.`id_ctb_doc`)
             WHERE `cd`.`id_ctb_doc` = ? AND `d`.`estado` > 0
             LIMIT 1",
            [$idCnom]
        )) {
            throw new Exception('No se puede anular, eliminar o abrir la causación porque tiene pagos activos en Tesorería.');
        }
    }

    /**
     * Valida y reversa la etapa de Contabilidad cuando un CNOM es anulado o eliminado.
     *
     * @throws Exception
     */
    public static function reversarContabilidad(PDO $cmd, int $idCnom): void
    {
        if ($idCnom <= 0) {
            return;
        }

        self::validarAnularOeliminarCnom($cmd, $idCnom);

        $stmt = $cmd->prepare("SELECT * FROM `nom_nomina_pto_ctb_tes` WHERE `cnom` = ? FOR UPDATE");
        $stmt->execute([$idCnom]);
        $relaciones = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();

        foreach ($relaciones as $rel) {
            self::limpiarColumnasRelacion($cmd, (int)$rel['id'], ['cnom', 'ceva']);
            self::revertirEstadoNomina($cmd, (int)$rel['id_nomina'], (string)($rel['tipo'] ?? ''), 3, 4);
        }
    }

    /**
     * Valida que un RP (`pto_crp`) no tenga causación contable activa antes de anular, eliminar o abrir.
     *
     * @throws Exception
     */
    public static function validarAnularOeliminarCrp(PDO $cmd, int $idCrp): void
    {
        if ($idCrp <= 0) {
            return;
        }

        if (self::existeRegistro(
            $cmd,
            "SELECT 1
             FROM `nom_nomina_pto_ctb_tes` `t`
             INNER JOIN `ctb_doc` `d` ON (`t`.`cnom` = `d`.`id_ctb_doc`)
             WHERE `t`.`crp` = ? AND `d`.`estado` > 0
             LIMIT 1",
            [$idCrp]
        )) {
            throw new Exception('No se puede anular, eliminar o abrir el RP porque tiene una causación de nómina activa en Contabilidad.');
        }

        if (self::existeRegistro(
            $cmd,
            "SELECT 1
             FROM `pto_cop_detalle` `cop`
             INNER JOIN `pto_crp_detalle` `crp` ON (`cop`.`id_pto_crp_det` = `crp`.`id_pto_crp_det`)
             INNER JOIN `ctb_doc` `d` ON (`cop`.`id_ctb_doc` = `d`.`id_ctb_doc`)
             INNER JOIN `ctb_fuente` `f` ON (`d`.`id_tipo_doc` = `f`.`id_doc_fuente`)
             WHERE `crp`.`id_pto_crp` = ? AND `d`.`estado` > 0 AND `f`.`cod` <> 'CXPA'
             LIMIT 1",
            [$idCrp]
        )) {
            throw new Exception('No se puede anular, eliminar o abrir el RP porque tiene obligaciones contables activas.');
        }
    }

    /**
     * Valida y reversa el RP (`pto_crp`) en `nom_nomina_pto_ctb_tes`.
     * Si el CDP asociado ya no está activo (o es nulo), también devuelve la nómina a estado 2
     * y limpia la fila de relación.
     *
     * @throws Exception
     */
    public static function reversarCrp(PDO $cmd, int $idCrp): void
    {
        if ($idCrp <= 0) {
            return;
        }

        self::validarAnularOeliminarCrp($cmd, $idCrp);

        $stmt = $cmd->prepare("SELECT * FROM `nom_nomina_pto_ctb_tes` WHERE `crp` = ? FOR UPDATE");
        $stmt->execute([$idCrp]);
        $relaciones = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();

        foreach ($relaciones as $rel) {
            $idRel = (int)$rel['id'];
            $idNomina = (int)$rel['id_nomina'];
            $tipo = (string)($rel['tipo'] ?? '');
            $idCdp = isset($rel['cdp']) ? (int)$rel['cdp'] : 0;

            $cdpActivo = $idCdp > 0 && self::existeRegistro(
                $cmd,
                "SELECT 1 FROM `pto_cdp` WHERE `id_pto_cdp` = ? AND `estado` > 0 LIMIT 1",
                [$idCdp]
            );

            if ($cdpActivo) {
                self::limpiarColumnasRelacion($cmd, $idRel, ['crp', 'cnom', 'ceva']);
            } else {
                self::eliminarRelacion($cmd, $idRel);
                self::revertirEstadoNomina($cmd, $idNomina, $tipo, 2, 3);
            }
        }
    }

    /**
     * Valida que un CDP (`pto_cdp`) no tenga RPs activos antes de anular, eliminar o abrir.
     *
     * @throws Exception
     */
    public static function validarAnularOeliminarCdp(PDO $cmd, int $idCdp): void
    {
        if ($idCdp <= 0) {
            return;
        }

        if (self::existeRegistro(
            $cmd,
            "SELECT 1 FROM `pto_crp` WHERE `id_cdp` = ? AND `estado` > 0 LIMIT 1",
            [$idCdp]
        )) {
            throw new Exception('No se puede anular, eliminar o abrir el CDP porque tiene un Registro Presupuestal (RP) activo.');
        }

        if (self::existeRegistro(
            $cmd,
            "SELECT 1
             FROM `pto_crp_detalle` `crd`
             INNER JOIN `pto_cdp_detalle` `cdd` ON (`crd`.`id_pto_cdp_det` = `cdd`.`id_pto_cdp_det`)
             INNER JOIN `pto_crp` `cr` ON (`crd`.`id_pto_crp` = `cr`.`id_pto_crp`)
             WHERE `cdd`.`id_pto_cdp` = ? AND `cr`.`estado` > 0
             LIMIT 1",
            [$idCdp]
        )) {
            throw new Exception('No se puede anular, eliminar o abrir el CDP porque tiene detalles comprometidos en un RP activo.');
        }

        if (self::existeRegistro(
            $cmd,
            "SELECT 1
             FROM `nom_nomina_pto_ctb_tes` `t`
             INNER JOIN `pto_crp` `cr` ON (`t`.`crp` = `cr`.`id_pto_crp`)
             WHERE `t`.`cdp` = ? AND `cr`.`estado` > 0
             LIMIT 1",
            [$idCdp]
        )) {
            throw new Exception('No se puede anular, eliminar o abrir el CDP porque tiene un RP activo vinculado a la nómina.');
        }
    }

    /**
     * Valida y reversa el CDP (`pto_cdp`) en `nom_nomina_pto_ctb_tes`,
     * devolviendo `nom_nominas.estado` o `nom_nominas.planilla` a 2 y eliminando la relación ya cerrada.
     *
     * @throws Exception
     */
    public static function reversarCdp(PDO $cmd, int $idCdp): void
    {
        if ($idCdp <= 0) {
            return;
        }

        self::validarAnularOeliminarCdp($cmd, $idCdp);

        $stmt = $cmd->prepare("SELECT * FROM `nom_nomina_pto_ctb_tes` WHERE `cdp` = ? FOR UPDATE");
        $stmt->execute([$idCdp]);
        $relaciones = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmt->closeCursor();

        foreach ($relaciones as $rel) {
            $idRel = (int)$rel['id'];
            $idNomina = (int)$rel['id_nomina'];
            $tipo = (string)($rel['tipo'] ?? '');

            self::eliminarRelacion($cmd, $idRel);
            self::revertirEstadoNomina($cmd, $idNomina, $tipo, 2, 3);
        }
    }

    /**
     * Verifica si una nómina cumple todas las condiciones para ser reabierta a estado 1 (PENDIENTE).
     *
     * @return array{ok: bool, msg: string}
     */
    public static function puedeReabrirNomina(PDO $cmd, int $idNomina, bool $ptoActivo = true): array
    {
        if ($idNomina <= 0) {
            return ['ok' => false, 'msg' => 'ID de nómina no válido.'];
        }

        $stmt = $cmd->prepare("SELECT `id_nomina`, `estado`, `planilla` FROM `nom_nominas` WHERE `id_nomina` = ? LIMIT 1");
        $stmt->execute([$idNomina]);
        $nomina = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if (empty($nomina)) {
            return ['ok' => false, 'msg' => 'No se encontró la nómina especificada.'];
        }

        $estado = (int)$nomina['estado'];
        $planilla = (int)$nomina['planilla'];

        if ($estado === 0) {
            return ['ok' => false, 'msg' => 'No se puede abrir una nómina anulada.'];
        }
        if ($estado === 1 && $planilla === 1) {
            return ['ok' => false, 'msg' => 'La nómina ya se encuentra abierta.'];
        }

        // Validar que no existan documentos activos vinculados en nom_nomina_pto_ctb_tes
        $stmtRel = $cmd->prepare("SELECT * FROM `nom_nomina_pto_ctb_tes` WHERE `id_nomina` = ?");
        $stmtRel->execute([$idNomina]);
        $relaciones = $stmtRel->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmtRel->closeCursor();

        foreach ($relaciones as $rel) {
            $proceso = (($rel['tipo'] ?? '') === 'PL') ? 'patronal' : 'de empleados';

            if (self::tieneCevasActivos($cmd, $rel)) {
                return ['ok' => false, 'msg' => "Primero debe anular o eliminar el comprobante de egreso ({$proceso}) en Tesorería."];
            }

            $idCnom = (int)($rel['cnom'] ?? 0);
            if ($idCnom > 0 && self::existeRegistro($cmd, "SELECT 1 FROM `ctb_doc` WHERE `id_ctb_doc` = ? AND `estado` > 0 LIMIT 1", [$idCnom])) {
                return ['ok' => false, 'msg' => "Primero debe anular o eliminar la causación ({$proceso}) en Contabilidad."];
            }

            $idCrp = (int)($rel['crp'] ?? 0);
            if ($idCrp > 0 && self::existeRegistro($cmd, "SELECT 1 FROM `pto_crp` WHERE `id_pto_crp` = ? AND `estado` > 0 LIMIT 1", [$idCrp])) {
                return ['ok' => false, 'msg' => "Primero debe anular o eliminar el RP ({$proceso}) en Presupuesto."];
            }

            $idCdp = (int)($rel['cdp'] ?? 0);
            if ($idCdp > 0 && self::existeRegistro($cmd, "SELECT 1 FROM `pto_cdp` WHERE `id_pto_cdp` = ? AND `estado` > 0 LIMIT 1", [$idCdp])) {
                return ['ok' => false, 'msg' => "Primero debe anular o eliminar el CDP ({$proceso}) en Presupuesto."];
            }
        }

        $maxEstadoPermitido = $ptoActivo ? 2 : 3;
        if ($estado > $maxEstadoPermitido || $planilla > $maxEstadoPermitido) {
            return [
                'ok' => false,
                'msg' => 'No se puede abrir la nómina mientras existan procesos activos en Presupuesto, Contabilidad o Tesorería (empleados o patronales).'
            ];
        }

        return ['ok' => true, 'msg' => ''];
    }

    /**
     * Reabre una nómina a estado 1 (PENDIENTE) después de validar que no queden
     * documentos activos en Presupuesto, Contabilidad ni Tesorería.
     */
    public static function reabrirNomina(
        PDO $cmd,
        int $idNomina,
        int $idUser,
        string $hoy,
        bool $ptoActivo = true
    ): string {
        $inTxPropia = !$cmd->inTransaction();
        if ($inTxPropia) {
            $cmd->beginTransaction();
        }

        try {
            $validacion = self::puedeReabrirNomina($cmd, $idNomina, $ptoActivo);
            if (!$validacion['ok']) {
                if ($inTxPropia && $cmd->inTransaction()) {
                    $cmd->rollBack();
                }
                return $validacion['msg'];
            }

            // Limpiar filas residuales de relación sin documentos activos
            $stmtDelRel = $cmd->prepare("DELETE FROM `nom_nomina_pto_ctb_tes` WHERE `id_nomina` = ?");
            $stmtDelRel->execute([$idNomina]);
            if ($stmtDelRel->rowCount() > 0) {
                Logs::guardaLog("DELETE FROM `nom_nomina_pto_ctb_tes` WHERE `id_nomina` = {$idNomina}");
            }
            $stmtDelRel->closeCursor();

            // Limpiar solicitudes de CDP previas para obligar recálculo si se edita la nómina
            $stmtDelCdp = $cmd->prepare("DELETE FROM `nom_cdp_empleados` WHERE `id_nomina` = ?");
            $stmtDelCdp->execute([$idNomina]);
            if ($stmtDelCdp->rowCount() > 0) {
                Logs::guardaLog("DELETE FROM `nom_cdp_empleados` WHERE `id_nomina` = {$idNomina}");
            }
            $stmtDelCdp->closeCursor();

            $stmtUpd = $cmd->prepare(
                "UPDATE `nom_nominas`
                 SET `estado` = 1, `planilla` = 1, `fec_act` = ?, `id_user_act` = ?
                 WHERE `id_nomina` = ?"
            );
            $stmtUpd->execute([$hoy, $idUser, $idNomina]);
            $stmtUpd->closeCursor();

            Logs::guardaLog("UPDATE `nom_nominas` SET `estado` = 1, `planilla` = 1, `fec_act` = '{$hoy}', `id_user_act` = {$idUser} WHERE `id_nomina` = {$idNomina}");

            if ($inTxPropia) {
                $cmd->commit();
            }
            return 'si';
        } catch (\Throwable $e) {
            if ($inTxPropia && $cmd->inTransaction()) {
                $cmd->rollBack();
            }
            return 'Error SQL: ' . $e->getMessage();
        }
    }
}
