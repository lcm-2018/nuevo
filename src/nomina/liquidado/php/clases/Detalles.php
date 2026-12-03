<?php

namespace Src\Nomina\Liquidado\Php\Clases;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use PDO;
use Src\Nomina\Empleados\Php\Clases\Valores_Liquidacion;

/**
 * Clase para gestionar de nomina de los empleados Liquidado.
 *
 * Esta clase permite realizar operaciones CRUD sobre liquidacion de nomina de los empleados,
 * incluyendo la obtención de registros, adición, edición y eliminación de liquidacion de nomina.
 */
class Detalles
{
    private $conexion;

    public function __construct($conexion = null)
    {
        $this->conexion = $conexion ?: Conexion::getConexion(); // Método estático que retorna el objeto PDO
    }

    /**
     * Obtiene los datos para la DataTable.
     *
     * @param int $start Índice de inicio para la paginación
     * @param int $length Número de registros a mostrar
     * @param string $array  filtros de búsqueda
     * @param int $col Índice de la columna para ordenar
     * @param string $dir Dirección de ordenamiento (ascendente o descendente) 
     * @return array|[] Retorna un array con los datos 
     */
    public function getRegistrosDT($start, $length, $array, $col, $dir)
    {
        $limit = "";
        if ($length != -1) {
            $limit = "LIMIT $start, $length";
        }

        $where = '';

        if (isset($array['id_empleado'])) {
            $where .= " AND `e`.`id_empleado` = {$array['id_empleado']}";
        }

        if (isset($array['id_sede']) && (int) $array['id_sede'] > 0) {
            $where .= " AND `e`.`sede_emp` = " . (int) $array['id_sede'];
        }

        if (isset($array['search']) && $array['search'] != '') {
            $where .= " AND (`e`.`no_documento` LIKE '%{$array['search']}%' OR CONCAT_WS (' ',`e`.`nombre1`,`nombre2`,`apellido1`,`apellido2`) LIKE '%{$array['search']}%' OR `cargo`.`descripcion_carg` LIKE '%{$array['search']}%')";
        }

        // Soporta id_nomina como int único (callers existentes) o array (multi-nómina)
        $rawIds = isset($array['id_nomina']) ? $array['id_nomina'] : 0;
        if (!is_array($rawIds))
            $rawIds = [$rawIds];
        $ids_in = implode(',', array_map('intval', array_filter($rawIds, function ($v) {
            return intval($v) > 0;
        }))) ?: '0';

        $sql = "WITH 
                    `bsp` AS 
                        (SELECT `id_empleado`, SUM(`val_bsp`) AS `val_bsp`, MAX(`fec_corte`) AS `corte_bsp` FROM `nom_liq_bsp` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `ces` AS
                        (SELECT `id_empleado`, SUM(`val_cesantias`) AS `val_cesantias`, SUM(`val_icesantias`) AS `val_icesantias`, MAX(`corte`) AS `corte_ces`, SUM(`cant_dias`) AS `dias_ces` FROM `nom_liq_cesantias` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `com` AS
                        (SELECT `id_empleado`, SUM(`val_compensa`) AS `val_compensa` FROM `nom_liq_compesatorio` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `odev` AS
                        (SELECT
                            `nod`.`id_empleado`, SUM(`nld`.`valor`) AS `valor`
                        FROM
                            `nom_liq_devengado` AS `nld`
                            INNER JOIN `nom_otros_devengados` AS `nod`
                                ON (`nld`.`id_devengado` = `nod`.`id_devengado`)
                        WHERE (`nld`.`estado` = 1 AND `nld`.`id_nomina` = :id_nomina)
                        GROUP BY `nod`.`id_empleado`),
                    `dcto` AS 
                        (SELECT
                            `nom_otros_descuentos`.`id_empleado`, SUM(`nom_liq_descuento`.`valor`) AS `valor`
                        FROM
                            `nom_liq_descuento`
                            INNER JOIN `nom_otros_descuentos` 
                            ON (`nom_liq_descuento`.`id_dcto` = `nom_otros_descuentos`.`id_dcto`)
                        WHERE (`nom_liq_descuento`.`estado` = 1 AND `nom_liq_descuento`.`id_nomina` = :id_nomina)
                        GROUP BY `nom_otros_descuentos`.`id_empleado`),
                    `liq` AS 
                        (SELECT `id_empleado`, SUM(`dias_liq`) AS `dias_liq`, SUM(`val_liq_dias`) AS `val_liq_dias`, SUM(`val_liq_auxt`) AS `val_liq_auxt`, SUM(`aux_alim`) AS `aux_alim`, SUM(`g_representa`) AS `g_representa`, SUM(`horas_ext`) AS `horas_ext` FROM `nom_liq_dlab_auxt` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `emb` AS 
                        (SELECT
                            `nom_embargos`.`id_empleado`, SUM(`nom_liq_embargo`.`val_mes_embargo`) AS `valor`
                        FROM
                            `nom_liq_embargo`
                            INNER JOIN `nom_embargos` 
                            ON (`nom_liq_embargo`.`id_embargo` = `nom_embargos`.`id_embargo`)
                        WHERE (`nom_liq_embargo`.`id_nomina` = :id_nomina AND `nom_liq_embargo`.`estado` = 1)
                        GROUP BY `nom_embargos`.`id_empleado`),
                    `inc` AS
                        (SELECT
                            `nom_incapacidad`.`id_empleado`, SUM(`nom_liq_incap`.`pago_empresa`) AS `pago_empresa`, SUM(`nom_liq_incap`.`pago_empresa` + `nom_liq_incap`.`pago_eps` + `nom_liq_incap`.`pago_arl`) AS `valor`, SUM(`nom_liq_incap`.`dias_liq`) AS `dias`
                        FROM
                            `nom_liq_incap`
                            INNER JOIN `nom_incapacidad` 
                            ON (`nom_liq_incap`.`id_incapacidad` = `nom_incapacidad`.`id_incapacidad`)
                        WHERE (`nom_liq_incap`.`estado` = 1 AND `nom_liq_incap`.`id_nomina` = :id_nomina)
                        GROUP BY `nom_incapacidad`.`id_empleado`),
                    `lib` AS 
                        (SELECT
                            `nom_libranzas`.`id_empleado`, SUM(`nom_liq_libranza`.`val_mes_lib`) AS `valor`
                        FROM
                            `nom_liq_libranza`
                            INNER JOIN `nom_libranzas` 
                            ON (`nom_liq_libranza`.`id_libranza` = `nom_libranzas`.`id_libranza`)
                        WHERE (`nom_liq_libranza`.`id_nomina` = :id_nomina AND `nom_liq_libranza`.`estado` = 1)
                        GROUP BY `nom_libranzas`.`id_empleado`),
                    `viat` AS 
                        (SELECT
                            `nom_viaticos`.`id_empleado`, SUM(`nom_liq_viaticos`.`valor`) AS `valor`
                        FROM
                            `nom_liq_viaticos`
                            INNER JOIN `nom_viaticos` 
                            ON (`nom_liq_viaticos`.`id_viatico` = `nom_viaticos`.`id_viatico`)
                        WHERE (`nom_liq_viaticos`.`id_nomina` = :id_nomina AND `nom_liq_viaticos`.`estado` = 1)
                        GROUP BY `nom_viaticos`.`id_empleado`),
                    `rfte` AS
                        (SELECT `id_empleado`, SUM(`val_ret`) AS `val_ret`, SUM(`base`) AS `base_ret` FROM `nom_retencion_fte` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `luto` AS 
                        (SELECT
                            `nom_licencia_luto`.`id_empleado`, SUM(`nom_liq_licluto`.`val_liq`) AS `valor`, SUM(`nom_liq_licluto`.`dias_licluto`) AS `dias`
                        FROM
                            `nom_liq_licluto`
                            INNER JOIN `nom_licencia_luto` 
                            ON (`nom_liq_licluto`.`id_licluto` = `nom_licencia_luto`.`id_licluto`)
                        WHERE (`nom_liq_licluto`.`estado` = 1
                            AND `nom_liq_licluto`.`id_nomina` = :id_nomina)
                        GROUP BY `nom_licencia_luto`.`id_empleado`),
                    `lmp` AS 
                        (SELECT
                            `nom_licenciasmp`.`id_empleado`, SUM(`nom_liq_licmp`.`val_liq`) AS `val_liq`, SUM(`nom_liq_licmp`.`dias_liqs`) AS `dias_liqs`
                        FROM
                            `nom_liq_licmp`
                            INNER JOIN `nom_licenciasmp` 
                            ON (`nom_liq_licmp`.`id_licmp` = `nom_licenciasmp`.`id_licmp`)
                        WHERE (`nom_liq_licmp`.`estado` = 1
                            AND `nom_liq_licmp`.`id_nomina` = :id_nomina)
                        GROUP BY `nom_licenciasmp`.`id_empleado`),
                    `lcnr` AS
                        (SELECT
                            `nom_licenciasnr`.`id_empleado`, SUM(`nom_liq_licnr`.`dias_licnr`) AS `dias`
                        FROM
                            `nom_liq_licnr`
                            INNER JOIN `nom_licenciasnr` 
                                ON (`nom_liq_licnr`.`id_licnr` = `nom_licenciasnr`.`id_licnr`)
                        WHERE (`nom_liq_licnr`.`estado` = 1 AND `nom_liq_licnr`.`id_nomina` = :id_nomina)
                        GROUP BY `nom_licenciasnr`.`id_empleado`),
                    `pris` AS 
                        (SELECT `id_empleado`, SUM(`val_liq_ps`) AS `val_liq_ps`, SUM(`cant_dias`) AS `dias_ps`, MAX(`corte`) AS `corte_ps` FROM `nom_liq_prima` WHERE `estado` = 1 AND `id_nomina` = :id_nomina GROUP BY `id_empleado`),
                    `prin` AS
                        (SELECT `id_empleado`, SUM(`val_liq_pv`) AS `val_liq_pv`, SUM(`cant_dias`) AS `dias_pn`, MAX(`corte`) AS `corte_pn` FROM `nom_liq_prima_nav` WHERE `estado` = 1 AND `id_nomina` = :id_nomina GROUP BY `id_empleado`),
                    `segs` AS
                        (SELECT 
                            `nlsse`.`id_empleado`,
                            MAX(`tbt`.`nom_tercero`) AS `nom_eps`,
                            SUM(`nlsse`.`aporte_salud_emp`) AS `aporte_salud_emp`,
                            MAX(`tbt2`.`nom_tercero`) AS `nom_afp`,
                            SUM(`nlsse`.`aporte_pension_emp`) AS `aporte_pension_emp`, 
                            SUM(`nlsse`.`aporte_solidaridad_pensional`) AS `aporte_solidaridad_pensional`, 
                            SUM(`nlsse`.`aporte_salud_empresa`) AS `aporte_salud_empresa`, 
                            SUM(`nlsse`.`aporte_pension_empresa`) AS `aporte_pension_empresa`, 
                            MAX(`tbt3`.`nom_tercero`) AS `nom_arl`,
                            SUM(`nlsse`.`aporte_rieslab`) AS `aporte_rieslab` 
                        FROM `nom_liq_segsocial_empdo`  as `nlsse`
                            INNER JOIN `nom_terceros` as `eps`
                                ON (`nlsse`.`id_eps` = `eps`.`id_tn`)
                            INNER JOIN `nom_terceros` as `afp`
                                ON (`nlsse`.`id_afp` = `afp`.`id_tn`)
                            INNER JOIN `nom_terceros` as `arl`
                                ON (`nlsse`.`id_arl` = `arl`.`id_tn`)
                            LEFT JOIN `tb_terceros` as `tbt`
                                ON (`eps`.`id_tercero_api` = `tbt`.`id_tercero_api`)
                            LEFT JOIN `tb_terceros` as `tbt2`
                                ON (`afp`.`id_tercero_api` = `tbt2`.`id_tercero_api`)
                            LEFT JOIN `tb_terceros` as `tbt3`
                                ON (`arl`.`id_tercero_api` = `tbt3`.`id_tercero_api`)
                        WHERE `nlsse`.`id_nomina` = :id_nomina AND `nlsse`.`estado` = 1
                        GROUP BY `nlsse`.`id_empleado`),
                    `sind` AS 
                        (SELECT
                            `nom_cuota_sindical`.`id_empleado`, SUM(`nom_liq_sindicato_aportes`.`val_aporte`) AS `val_aporte`
                        FROM
                            `nom_liq_sindicato_aportes`
                            INNER JOIN `nom_cuota_sindical` 
                            ON (`nom_liq_sindicato_aportes`.`id_cuota_sindical` = `nom_cuota_sindical`.`id_cuota_sindical`)
                        WHERE (`nom_liq_sindicato_aportes`.`id_nomina` = :id_nomina AND `nom_liq_sindicato_aportes`.`estado` = 1)
                        GROUP BY `nom_cuota_sindical`.`id_empleado`),
                    `vac` AS 
                        (SELECT
                            `nom_vacaciones`.`id_empleado`, 
                            SUM(`nom_liq_vac`.`val_liq`) AS `val_liq`, 
                            SUM(`nom_liq_vac`.`val_prima_vac`) AS `val_prima_vac`, 
                            SUM(`nom_liq_vac`.`val_bon_recrea`) AS `val_bon_recrea`, 
                            SUM(`nom_vacaciones`.`dias_habiles`) AS `dias_habiles`, 
                            MAX(`nom_vacaciones`.`corte`) AS `corte_vac`, 
                            SUM(`nom_vacaciones`.`dias_inactivo`) AS `dias_inactivo`
                        FROM
                            `nom_liq_vac`
                            INNER JOIN `nom_vacaciones` 
                            ON (`nom_liq_vac`.`id_vac` = `nom_vacaciones`.`id_vac`)
                        WHERE (`nom_liq_vac`.`estado` = 1 AND `nom_liq_vac`.`id_nomina` = :id_nomina)
                        GROUP BY `nom_vacaciones`.`id_empleado`),
                    `sal` AS 
                        (SELECT `id_empleado`, MAX(`sal_base`) AS `sal_base`, MAX(`id_contrato`) AS `id_contrato`, SUM(`val_liq`) AS `val_liq`, MAX(`metodo_pago`) AS `metodo_pago` FROM `nom_liq_salario` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `cargo` AS 
                        (SELECT
                            `nom_liq_salario`.`id_empleado`
                            , MAX(`nom_cargo_empleado`.`descripcion_carg`) AS `descripcion_carg`
                            , MAX(`nom_cargo_empleado`.`tipo_cargo`) AS `tipo_cargo`
                        FROM
                            `nom_liq_salario`
                            INNER JOIN `nom_contratos_empleados` 
                                ON (`nom_liq_salario`.`id_contrato` = `nom_contratos_empleados`.`id_contrato_emp`)
                            LEFT JOIN `nom_cargo_empleado` 
                                ON (COALESCE(`nom_liq_salario`.`id_cargo`, `nom_contratos_empleados`.`id_cargo`) = `nom_cargo_empleado`.`id_cargo`)
                        WHERE (`nom_liq_salario`.`id_nomina` = :id_nomina AND `nom_liq_salario`.`estado` = 1)
                        GROUP BY `nom_liq_salario`.`id_empleado`),
                    `paraf` AS 
                        (SELECT `id_empleado`, SUM(`val_sena`) AS `val_sena`, SUM(`val_icbf`) AS `val_icbf`, SUM(`val_comfam`) AS `val_comfam` FROM `nom_liq_parafiscales` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `nom` AS
                        (SELECT `id_nomina`, `mes`, `tipo`, `estado` FROM `nom_nominas` WHERE `id_nomina` IN ($ids_in) LIMIT 1),
                    `indem` AS
                        (SELECT
                            `nom_indemniza_vac`.`id_empleado`
                            , SUM(`nom_liq_indemniza_vac`.`val_liq`) AS `val_indemniza`
                            , SUM(`nom_liq_indemniza_vac`.`dias_liq`) AS `dias_indemniza`
                        FROM
                            `nom_liq_indemniza_vac`
                            INNER JOIN `nom_indemniza_vac` 
                                ON (`nom_liq_indemniza_vac`.`id_indemnizacion` = `nom_indemniza_vac`.`id_indemniza`)
                        WHERE (`nom_liq_indemniza_vac`.`estado` = 1
                            AND `nom_liq_indemniza_vac`.`id_nomina` = :id_nomina)
                        GROUP BY `nom_indemniza_vac`.`id_empleado`),
                    `ccosto` AS
                        (SELECT `id_empleado`, GROUP_CONCAT(`id_ccosto` SEPARATOR ',') AS `id_ccosto` FROM `nom_ccosto_empleado` GROUP BY `id_empleado`)
                SELECT 
                    `e`.`id_empleado`
                    , `ts`.`nom_sede` AS `sede`
                    , `e`.`no_documento`
                    , `e`.`correo`
                    , CONCAT_WS (' ',`e`.`nombre1`,`nombre2`,`apellido1`,`apellido2`) AS `nombre`
                    , `cargo`.`descripcion_carg`
                    , `cargo`.`tipo_cargo`
                    , `sal`.`sal_base`
                    , `sal`.`metodo_pago`
                    , `sal`.`id_contrato`
                    , IFNULL(`bsp`.`val_bsp`,0) AS `val_bsp`
                    , IFNULL(`bsp`.`corte_bsp`, CURDATE()) AS `corte_bsp`
                    , IFNULL(`ces`.`val_cesantias`,0) AS `val_cesantias`
                    , IFNULL(`ces`.`corte_ces`, CURDATE()) AS `corte_ces`
                    , IFNULL(`ces`.`val_icesantias`,0) AS `val_icesantias`
                    , IFNULL(`ces`.`dias_ces`,0) AS `dias_ces`
                    , IFNULL(`com`.`val_compensa`,0) AS `val_compensa`
                    , IFNULL(`indem`.`val_indemniza`,0) AS `val_indemniza`
                    , IFNULL(CAST(`indem`.`dias_indemniza` AS UNSIGNED),0) AS `dias_indemniza`
                    , IFNULL(`dcto`.`valor`,0) AS `valor_dcto`
                    , IFNULL(CAST(`inc`.`dias` AS UNSIGNED),0) AS `dias_incapacidad`
                    , CAST(IFNULL(`lmp`.`dias_liqs`,0) + IFNULL(`luto`.`dias`,0) + IFNULL(`lcnr`.`dias`,0) AS UNSIGNED) AS `dias_licencias`
                    , (IFNULL(`prin`.`dias_pn`,0) + IFNULL(`pris`.`dias_ps`,0)) AS `dias_otros`
                    , IFNULL(CAST(`liq`.`dias_liq` AS UNSIGNED),0) AS `dias_lab`
                    , IFNULL(`liq`.`val_liq_dias`,0) AS `valor_laborado`
                    , IFNULL(`liq`.`val_liq_auxt`,0) AS `aux_tran`
                    , IFNULL(`liq`.`aux_alim`,0) AS `aux_alim`
                    , IFNULL(`liq`.`g_representa`,0) AS `g_representa`
                    , IFNULL(`liq`.`horas_ext` ,0) AS `horas_ext`
                    , IFNULL(`emb`.`valor`,0) AS `valor_embargo`
                    , IFNULL(`inc`.`valor`,0) AS `valor_incap`
                    , IFNULL(`inc`.`pago_empresa`,0) AS `pago_empresa`
                    , IFNULL(`lib`.`valor`,0) AS `valor_libranza`
                    , IFNULL(`viat`.`valor`,0) AS `valor_viatico`
                    , IFNULL(`odev`.`valor`,0) AS `valor_otros`
                    , IFNULL(`luto`.`valor`,0) AS `valor_luto`
                    , IFNULL(`lmp`.`val_liq`,0) AS  `valor_mp`
                    , IFNULL(`pris`.`val_liq_ps`,0) AS `valor_ps`
                    , IFNULL(`pris`.`dias_ps`,0) AS `dias_ps`
                    , IFNULL(`pris`.`corte_ps`, CURDATE()) AS `corte_ps`
                    , IFNULL(`prin`.`val_liq_pv`,0) AS `valor_pv`
                    , IFNULL(`prin`.`dias_pn`,0) AS `dias_pn`
                    , IFNULL(`prin`.`corte_pn`, CURDATE()) AS `corte_pn`
                    , IFNULL(`segs`.`aporte_salud_emp`,0) AS `valor_salud`
                    , IFNULL(`segs`.`aporte_pension_emp`,0) AS `valor_pension`
                    , IFNULL(`segs`.`aporte_solidaridad_pensional`,0) AS `val_psolidaria`
                    , IFNULL(`segs`.`aporte_salud_empresa`,0) AS `val_salud_empresa`
                    , IFNULL(`segs`.`aporte_pension_empresa`,0) AS `val_pension_empresa`
                    , IFNULL(`segs`.`aporte_rieslab`,0) AS `val_rieslab`
                    , IFNULL(`sind`.`val_aporte`,0) AS `valor_sind`
                    , IFNULL(`vac`.`val_liq`,0) AS `valor_vacacion`
                    , IFNULL(`vac`.`val_prima_vac`,0) AS `val_prima_vac`
                    , IFNULL(`vac`.`val_bon_recrea`,0) AS `val_bon_recrea`
                    , IFNULL(CAST(`vac`.`dias_habiles` AS UNSIGNED),0) AS `dias_vacaciones`
                    , IFNULL(`vac`.`corte_vac`, CURDATE()) AS `corte_vac`
                    , IFNULL(CAST(`vac`.`dias_inactivo` AS UNSIGNED),0) AS `dias_inactivo`
                    , IFNULL(`rfte`.`val_ret`,0) AS `val_retencion`
                    , IFNULL(`rfte`.`base_ret`,0) AS `base_retencion`
                    , IFNULL(`paraf`.`val_sena`,0) AS `val_sena`
                    , IFNULL(`paraf`.`val_icbf`,0) AS `val_icbf`
                    , IFNULL(`paraf`.`val_comfam`,0) AS `val_comfam`
                    , `nom`.`mes` AS `mes`
                    , `nom`.`tipo` AS `codigo_nomina`
                    , `nom`.`estado` AS `estado_nomina`
                    , IFNULL(`ccosto`.`id_ccosto`,21) AS `id_ccosto`
                    , `segs`.`nom_eps`
                    , `segs`.`nom_afp`
                    , `segs`.`nom_arl`
                FROM `nom_empleado` `e`
                    INNER JOIN `sal` ON (`sal`.`id_empleado` = `e`.`id_empleado`)
                    INNER JOIN `tb_sedes` `ts` ON (`ts`.`id_sede` = `e`.`sede_emp`)
                    LEFT JOIN `cargo` ON (`cargo`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `bsp` ON (`bsp`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `ces` ON (`ces`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `com` ON (`com`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `odev` ON (`odev`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `dcto` ON (`dcto`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `liq` ON (`liq`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `emb` ON (`emb`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `rfte` ON (`rfte`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `inc` ON (`inc`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `lib` ON (`lib`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `viat` ON (`viat`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `luto` ON (`luto`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `lmp` ON (`lmp`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `lcnr` ON (`lcnr`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `pris` ON (`pris`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `prin` ON (`prin`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `segs` ON (`segs`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `sind` ON (`sind`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `vac` ON (`vac`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `paraf` ON (`paraf`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `indem` ON (`indem`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `ccosto` ON (`ccosto`.`id_empleado` = `e`.`id_empleado`)
                    JOIN `nom`
                WHERE (1 = 1 $where)
                ORDER BY $col $dir $limit";
        // Reemplaza todos los = :id_nomina por IN($ids_in) (excepto nom que ya se ajustó)
        $sql = str_replace('= :id_nomina', "IN ($ids_in)", $sql);
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute();
        $datos = isset($array['id_empleado']) ? $stmt->fetch(PDO::FETCH_ASSOC) : $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    public function getAporteSocial($id_nomina)
    {
        $sql = "SELECT
                    IF(`nca`.`tipo_cargo` = 1,'admin','oper') AS `cargo`,
                    CASE `tipo_valor`.`tipo`
                    WHEN 1 THEN 'eps'
                        WHEN 2 THEN 'afp'
                        WHEN 3 THEN 'arl'
                        WHEN 4 THEN 'sena'
                        WHEN 5 THEN 'icbf'
                        WHEN 6 THEN 'caja'
                        ELSE 'otro'
                    END AS `tipo`,
                    CASE `tipo_valor`.`tipo`
                        WHEN 1 THEN `nlse`.`id_eps`
                        WHEN 2 THEN `nlse`.`id_afp`
                        WHEN 3 THEN `nlse`.`id_arl`
                        ELSE 1
                    END AS `id`,
                    SUM(CASE `tipo_valor`.`tipo`
                            WHEN 1 THEN `nlse`.`aporte_salud_empresa`
                            WHEN 2 THEN `nlse`.`aporte_pension_empresa`
                            WHEN 3 THEN `nlse`.`aporte_rieslab`
                            WHEN 4 THEN `nlp`.`val_sena`
                            WHEN 5 THEN `nlp`.`val_icbf`
                            WHEN 6 THEN `nlp`.`val_comfam`
                        END) AS `valor`,
                    SUM(CASE `tipo_valor`.`tipo`
                            WHEN 1 THEN `nlse`.`aporte_salud_emp`
                            WHEN 2 THEN `nlse`.`aporte_pension_emp` + IFNULL(`nlse`.`aporte_solidaridad_pensional`, 0)
                            ELSE 0
                        END) AS `valor_emp`
                FROM 
                    `nom_liq_salario` AS `nls`
                    INNER JOIN `nom_contratos_empleados` AS `nce`
                        ON `nce`.`id_contrato_emp` = `nls`.`id_contrato`
                    INNER JOIN `nom_cargo_empleado` AS `nca`
                        ON `nca`.`id_cargo` = COALESCE(`nls`.`id_cargo`, `nce`.`id_cargo`)
                    LEFT JOIN `nom_liq_segsocial_empdo` AS `nlse`
                        ON `nlse`.`id_empleado` = `nls`.`id_empleado` AND `nlse`.`id_nomina` = `nls`.`id_nomina` AND `nlse`.`estado` = 1
                    LEFT JOIN `nom_liq_parafiscales` AS `nlp`
                        ON `nlp`.`id_empleado` = `nls`.`id_empleado` AND `nlp`.`id_nomina` = `nls`.`id_nomina` AND `nlp`.`estado` = 1
                    CROSS JOIN (
                        SELECT 1 AS `tipo` UNION ALL SELECT 2 UNION ALL SELECT 3 
                        UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
                    ) AS `tipo_valor`
                WHERE 
                    `nls`.`id_nomina` = :id_nomina AND `nls`.`estado` = 1
                    AND ((`tipo_valor`.`tipo` IN (1, 2, 3) AND `nlse`.`id_empleado` IS NOT NULL)
                        OR (`tipo_valor`.`tipo` IN (4, 5, 6) AND `nlp`.`id_empleado` IS NOT NULL))
                GROUP BY 
                    `tipo_valor`.`tipo`, `nca`.`tipo_cargo`,
                    CASE `tipo_valor`.`tipo`
                        WHEN 1 THEN `nlse`.`id_eps`
                        WHEN 2 THEN `nlse`.`id_afp`
                        WHEN 3 THEN `nlse`.`id_arl`
                        ELSE 1
                    END
                ORDER BY `nca`.`tipo_cargo` ASC,`tipo_valor`.`tipo` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }
    /**
     * Obtiene el total de registros filtrados.
     * 
     * @param string $val_busca Valor de búsqueda
     * @return int Total de registros filtrados
     */
    public function getRegistrosFilter($array)
    {
        $where = '';
        if (isset($array['search']) && $array['search'] != '') {
            $where .= " AND (`e`.`no_documento` LIKE '%{$array['search']}%' OR CONCAT_WS (' ',`e`.`nombre1`,`nombre2`,`apellido1`,`apellido2`) LIKE '%{$array['search']}%' OR `cargo`.`descripcion_carg` LIKE '%{$array['search']}%')";
        }


        $sql = "WITH
                    `sal` AS 
                        (SELECT `id_empleado`, MAX(`sal_base`) AS `sal_base`, MAX(`id_contrato`) AS `id_contrato`, SUM(`val_liq`) AS `val_liq` FROM `nom_liq_salario` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `cargo` AS 
                        (SELECT
                            `nom_liq_salario`.`id_empleado`
                            , MAX(`nom_cargo_empleado`.`descripcion_carg`) AS `descripcion_carg`
                        FROM
                            `nom_liq_salario`
                            INNER JOIN `nom_contratos_empleados` 
                            ON (`nom_liq_salario`.`id_contrato` = `nom_contratos_empleados`.`id_contrato_emp`)
                            LEFT JOIN `nom_cargo_empleado` 
                            ON (COALESCE(`nom_liq_salario`.`id_cargo`, `nom_contratos_empleados`.`id_cargo`) = `nom_cargo_empleado`.`id_cargo`)
                        WHERE (`nom_liq_salario`.`id_nomina` = :id_nomina AND `nom_liq_salario`.`estado` = 1)
                        GROUP BY `nom_liq_salario`.`id_empleado`)
                    SELECT 
                        COUNT(*) AS `total`
                    FROM `nom_empleado` `e`
                        INNER JOIN `cargo` ON (`cargo`.`id_empleado` = `e`.`id_empleado`)
                        INNER JOIN `sal` ON (`sal`.`id_empleado` = `e`.`id_empleado`)
                    WHERE (1 = 1 $where)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $array['id_nomina'], PDO::PARAM_INT);
        $stmt->execute();
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($registro) ? ($registro['total'] ?? 0) : 0;
    }

    /**
     * Obtiene el total de registros.
     * @return int Total de registros
     */

    public function getRegistrosTotal($array)
    {

        $sql = "WITH
                    `sal` AS 
                        (SELECT `id_empleado`, MAX(`sal_base`) AS `sal_base`, MAX(`id_contrato`) AS `id_contrato`, SUM(`val_liq`) AS `val_liq` FROM `nom_liq_salario` WHERE `id_nomina` = :id_nomina AND `estado` = 1 GROUP BY `id_empleado`),
                    `cargo` AS 
                        (SELECT
                            `nom_liq_salario`.`id_empleado`
                            , MAX(`nom_cargo_empleado`.`descripcion_carg`) AS `descripcion_carg`
                        FROM
                            `nom_liq_salario`
                            INNER JOIN `nom_contratos_empleados` 
                            ON (`nom_liq_salario`.`id_contrato` = `nom_contratos_empleados`.`id_contrato_emp`)
                            LEFT JOIN `nom_cargo_empleado` 
                            ON (COALESCE(`nom_liq_salario`.`id_cargo`, `nom_contratos_empleados`.`id_cargo`) = `nom_cargo_empleado`.`id_cargo`)
                        WHERE (`nom_liq_salario`.`id_nomina` = :id_nomina AND `nom_liq_salario`.`estado` = 1)
                        GROUP BY `nom_liq_salario`.`id_empleado`)
                    SELECT 
                        COUNT(*) AS `total`
                    FROM `nom_empleado` `e`
                        INNER JOIN `cargo` ON (`cargo`.`id_empleado` = `e`.`id_empleado`)
                        INNER JOIN `sal` ON (`sal`.`id_empleado` = `e`.`id_empleado`)";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $array['id_nomina'], PDO::PARAM_INT);
        $stmt->execute();
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($registro) ? ($registro['total'] ?? 0) : 0;
    }

    public function getFormulario($id_empleado, $id_nomina, $item)
    {
        $datos = $this->getRegistrosDT(1, -1, ['id_empleado' => $id_empleado, 'id_nomina' => $id_nomina], 1, 'ASC');
        $param = (new Valores_Liquidacion($this->conexion))->getRegistro($id_nomina, $id_empleado);
        $estado = $datos['estado_nomina'];
        $codigo = $datos['codigo_nomina'] ?? '';
        // Códigos que muestran todos los items del acordeón
        $mostrarTodos = in_array($codigo, ['N', 'PS', 'RA']);

        if ($mostrarTodos) {
            $uno = $item == 1 ? 'show' : '';
            $dos = $item == 2 ? 'show' : '';
            $tres = $item == 3 ? 'show' : '';
            $cuatro = $item == 4 ? 'show' : '';
        } else {
            // Solo se muestra Prestaciones Sociales, siempre expandido
            $uno = '';
            $dos = 'show';
            $tres = '';
            $cuatro = '';
        }
        $boton1 = $estado == 1 ? '<button type="button" class="btn btn-primary btn-sm" id="btnGuardarSalarios">Guardar y Reliquidar</button>' : '';
        $boton2 = ($estado == 1 && $codigo != 'BS') ? '<button type="button" class="btn btn-primary btn-sm" id="btnGuardarPretaciones">Guardar y Reliquidar</button>' : '';
        $boton3 = $estado == 1 ? '<button type="button" class="btn btn-primary btn-sm" id="btnGuardarParafiscales">Guardar</button>' : '';
        $boton4 = $estado == 1 ? '<button type="button" class="btn btn-primary btn-sm" id="btnGuardarDctos">Guardar</button>' : '';
        $dataid = base64_encode($id_empleado . '|' . $id_nomina);
        $codigosPrestacionesParciales = ['VC', 'PV', 'PN', 'CE', 'IC'];
        $mostrarPrestacionesCompletas = !in_array($codigo, $codigosPrestacionesParciales);
        $mostrarBsp = $mostrarPrestacionesCompletas;
        $mostrarPrimaServicios = $mostrarPrestacionesCompletas || $codigo == 'PV';
        $mostrarPrimaNavidad = $mostrarPrestacionesCompletas || $codigo == 'PN';
        $mostrarCesantias = $mostrarPrestacionesCompletas || $codigo == 'CE';
        $mostrarInteresCesantias = $mostrarPrestacionesCompletas || $codigo == 'IC';
        $mostrarVacaciones = $mostrarPrestacionesCompletas || $codigo == 'VC';
        $htmlHiddenPrestaciones = '';
        $htmlFilasValoresLiquidados = '';
        $htmlTablaValoresLiquidados = '';
        $htmlVacaciones = '';

        if ($codigo == 'CE') {
            $htmlHiddenPrestaciones .= '<input type="hidden" name="val_icesantias" value="' . $datos['val_icesantias'] . '">';
        } else if ($codigo == 'IC') {
            $htmlHiddenPrestaciones .= '<input type="hidden" name="val_cesantias" value="' . $datos['val_cesantias'] . '">';
            $htmlHiddenPrestaciones .= '<input type="hidden" name="corte_ces" value="' . $datos['corte_ces'] . '">';
            $htmlHiddenPrestaciones .= '<input type="hidden" name="dias_ces" value="' . $datos['dias_ces'] . '">';
        }

        if ($mostrarBsp) {
            $htmlFilasValoresLiquidados .= <<<BSP
                                                                <tr>
                                                                    <td class="ps-4 text-start">Bonificación Servicios Prestados <strong>(Actual)</strong></td>
                                                                    <td><input type="number" min="0" class="no-focus text-end border-0 rounded pe-1 w-100" name="valor_bsp" value="{$datos['val_bsp']}"></td>
                                                                    <td title="Fecha de corte"><input type="date" class="no-focus text-end border-0 rounded pe-1 w-100" name="corte_bsp" value="{$datos['corte_bsp']}"></td>
                                                                    <td>-</td>
                                                                </tr>
BSP;
        }

        if ($mostrarPrimaServicios) {
            $htmlFilasValoresLiquidados .= <<<PRIMA_SERVICIOS
                                                                <tr>
                                                                    <td class="ps-4 text-start">Prima de Servicios <strong>(Actual)</strong></td>
                                                                    <td><input type="number" min="0" class="no-focus text-end border-0 rounded pe-1 w-100" name="valor_ps" value="{$datos['valor_ps']}"></td>
                                                                    <td title="Fecha de corte"><input type="date" class="no-focus text-end border-0 rounded pe-1 w-100" name="corte_ps" value="{$datos['corte_ps']}"></td>
                                                                    <td title="Dias liquidados"><input type="number" min="0" class="no-focus text-end border-0 rounded pe-1 w-100" name="dias_ps" value="{$datos['dias_ps']}"></td>
                                                                </tr>
PRIMA_SERVICIOS;
        }

        if ($mostrarPrimaNavidad) {
            $htmlFilasValoresLiquidados .= <<<PRIMA_NAVIDAD
                                                                <tr>
                                                                    <td class="ps-4 text-start">Prima de Navidad <strong>(Actual)</strong></td>
                                                                    <td><input type="number" min="0" class="no-focus text-end border-0 rounded pe-1 w-100" name="valor_pv" value="{$datos['valor_pv']}"></td>
                                                                    <td title="Fecha de corte"><input type="date" class="no-focus text-end border-0 rounded pe-1 w-100" name="corte_pn" value="{$datos['corte_pn']}"></td>
                                                                    <td title="Dias liquidados"><input type="number" min="0" class="no-focus text-end border-0 rounded pe-1 w-100" name="dias_pn" value="{$datos['dias_pn']}"></td>
                                                                </tr>
PRIMA_NAVIDAD;
        }

        if ($mostrarCesantias) {
            $htmlFilasValoresLiquidados .= <<<CESANTIAS
                                                                <tr>
                                                                    <td class="ps-4 text-start">Cesantas <strong>(Actual)</strong></td>
                                                                    <td><input type="number" min="0" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_cesantias" value="{$datos['val_cesantias']}"></td>
                                                                    <td title="Fecha de corte"><input type="date" class="no-focus text-end border-0 rounded pe-1 w-100" name="corte_ces" value="{$datos['corte_ces']}"></td>
                                                                    <td title="Dias liquidados"><input type="number" min="0" class="no-focus text-end border-0 rounded pe-1 w-100" name="dias_ces" value="{$datos['dias_ces']}"></td>
                                                                </tr>
CESANTIAS;
        }

        if ($mostrarInteresCesantias) {
            $htmlFilasValoresLiquidados .= <<<INTERES_CESANTIAS
                                                                <tr>
                                                                    <td class="ps-4 text-start">Interes Cesantías <strong>(Actual)</strong></td>
                                                                    <td><input type="number" min="0" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_icesantias" value="{$datos['val_icesantias']}"></td>
                                                                    <td></td>
                                                                    <td></td>
                                                                </tr>
INTERES_CESANTIAS;
        }

        if ($htmlFilasValoresLiquidados != '') {
            $htmlTablaValoresLiquidados = <<<VALORES_LIQUIDADOS
                                                        <table class="table table-striped table-bordered table-sm table-hover align-middle shadow w-100">
                                                            <thead>
                                                                <tr>
                                                                    <th class="bg-sofia">CONCEPTO</th>
                                                                    <th class="bg-sofia">VALOR</th>
                                                                    <th class="bg-sofia">CORTE</th>
                                                                    <th class="bg-sofia">DIAS</th>
                                                                </tr>
                                                                <tr>
                                                                    <th class="bg-sofia" colspan="4">Valores Liquidados</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
{$htmlFilasValoresLiquidados}
                                                            </tbody>
                                                        </table>
VALORES_LIQUIDADOS;
        }

        if ($mostrarVacaciones) {
            $htmlVacaciones = <<<VACACIONES
                                                        <table class="table table-striped table-bordered table-sm table-hover align-middle shadow w-100">
                                                            <thead>
                                                                <tr>
                                                                    <th class="bg-sofia" colspan="2">VACACIONES</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Vacaciones <strong>(Actual)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="valor_vacacion" value="{$datos['valor_vacacion']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Prima de vacaciones <strong>(Actual)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_prima_vac" value="{$datos['val_prima_vac']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Bonificación de recreación <strong>(Actual)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_bon_recrea" value="{$datos['val_bon_recrea']}"></td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
VACACIONES;
        }

        // Acordeón Item 1: Sueldos y Salarios (solo si mostrarTodos)
        $htmlSalarios = '';
        if ($mostrarTodos) {
            $htmlSalarios = <<<SALARIOS
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button sombra  bg-head-button border" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                            Sueldos y Salarios.
                                        </button>
                                    </h2>
                                    <div id="collapseOne" class="accordion-collapse collapse {$uno}" data-bs-parent="#acordeonDetallesNom">
                                        <div class="accordion-body">
                                            <form id="formSalariosLiq">
                                                <table class="table table-striped table-bordered table-sm table-hover align-middle shadow w-100">
                                                    <thead>
                                                        <tr>
                                                            <th class="bg-sofia">CONCEPTO</th>
                                                            <th class="bg-sofia">VALOR</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td class="ps-4 text-start">Compensatorio</td>
                                                            <td class="text-end pe-4">{$datos['val_compensa']}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Laborado</td>
                                                            <td class="text-end"><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="valor_laborado" value="{$datos['valor_laborado']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Auxilio de Transporte</td>
                                                            <td class="text-end"><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="aux_tran" value="{$datos['aux_tran']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Auxilio de Alimentación</td>
                                                            <td class="text-end"><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="alimentacion" value="{$datos['aux_alim']}"></td>
                                                        </tr>
                                                        
                                                        <tr>
                                                            <td class="ps-4 text-start">Gastos de Representación</td>
                                                            <td class="text-end"><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="g_representa" value="{$datos['g_representa']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Horas extras</td>
                                                            <td class="text-end pe-4">{$datos['horas_ext']}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Incapacidad</td>
                                                            <td class="text-end pe-4">{$datos['valor_incap']}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Licencia por luto</td>
                                                            <td class="text-end pe-4">{$datos['valor_luto']}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Licencia materna / paterna</td>
                                                            <td class="text-end"><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="valor_mp" value="{$datos['valor_mp']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Viáticos</td>
                                                            <td class="text-end">{$datos['valor_viatico']}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Otros devengados</td>
                                                            <td class="text-end">{$datos['valor_otros']}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </form>
                                            <div class="mt-3 text-center">
                                                {$boton1}
                                            </div>
                                        </div>
                                    </div>
                                </div>
SALARIOS;
        }

        // Acordeón Item 3: Seguridad Social y Parafiscales (solo si mostrarTodos)
        $htmlParafiscales = '';
        if ($mostrarTodos) {
            $htmlParafiscales = <<<PARAFISCALES
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button sombra bg-head-button border collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                            Seguridad Social y Parafiscales.
                                        </button>
                                    </h2>
                                    <div id="collapseThree" class="accordion-collapse collapse {$tres}" data-bs-parent="#acordeonDetallesNom">
                                        <div class="accordion-body">
                                            <form id="formParafiscalesLiq">
                                                <table class="table table-striped table-bordered table-sm table-hover align-middle shadow w-100">
                                                    <thead>
                                                        <tr>
                                                            <th class="bg-sofia">CONCEPTO</th>
                                                            <th class="bg-sofia">VALOR</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td class="ps-4 text-start">Salud empleado <strong>4%</strong></td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="valor_salud" value="{$datos['valor_salud']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Salud patronal <strong>8.5%</strong></td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_salud_empresa" value="{$datos['val_salud_empresa']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Pensión empleado <strong>4%</strong></td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="valor_pension" value="{$datos['valor_pension']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Pensión patronal <strong>12%</strong></td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_pension_empresa" value="{$datos['val_pension_empresa']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Pensión solidaria</td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_pension_solidaria" value="{$datos['val_psolidaria']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Riesgo Laboral</td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_riesgo_laboral" value="{$datos['val_rieslab']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">SENA <strong>2%</strong></td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_sena" value="{$datos['val_sena']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">ICBF <strong>3%</strong></td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_icbf" value="{$datos['val_icbf']}"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Caja Compensación <strong>4%</strong></td>
                                                            <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="val_caja_compensacion" value="{$datos['val_comfam']}"></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </form>
                                            <div class="mt-3 text-center">
                                                {$boton3}
                                            </div>
                                        </div>
                                    </div>
                                </div>
PARAFISCALES;
        }

        // Acordeón Item 4: Deducciones (solo si mostrarTodos)
        $htmlDeducciones = '';
        if ($mostrarTodos) {
            // Fetch Libranzas
            $sqlLib = "SELECT `nll`.`id_lid_lib` AS `id`, IFNULL(`tb`.`nom_tercero`, `ba`.`nom_banco`) AS `nombre`, `nll`.`val_mes_lib` AS `valor`
                       FROM `nom_liq_libranza` `nll`
                       INNER JOIN `nom_libranzas` `nl` ON (`nll`.`id_libranza` = `nl`.`id_libranza`)
                       INNER JOIN `tb_bancos` `ba` ON (`nl`.`id_banco` = `ba`.`id_banco`)
                       LEFT JOIN `tb_terceros` `tb` ON (`ba`.`id_tercero_api` = `tb`.`id_tercero_api`)
                       WHERE `nll`.`id_nomina` = :id_nomina AND `nl`.`id_empleado` = :id_empleado AND `nll`.`estado` = 1 AND `nll`.`val_mes_lib` > 0";
            $stmtLib = $this->conexion->prepare($sqlLib);
            $stmtLib->execute(['id_nomina' => $id_nomina, 'id_empleado' => $id_empleado]);
            $libranzas = $stmtLib->fetchAll(PDO::FETCH_ASSOC);
            $stmtLib->closeCursor();

            // Fetch Embargos
            $sqlEmb = "SELECT `nle`.`id_liq_embargo` AS `id`, `ne`.`tipo_embargo` AS `nombre`, `nle`.`val_mes_embargo` AS `valor`
                       FROM `nom_liq_embargo` `nle`
                       INNER JOIN `nom_embargos` `ne` ON (`nle`.`id_embargo` = `ne`.`id_embargo`)
                       WHERE `nle`.`id_nomina` = :id_nomina AND `ne`.`id_empleado` = :id_empleado AND `nle`.`estado` = 1 AND `nle`.`val_mes_embargo` > 0";
            $stmtEmb = $this->conexion->prepare($sqlEmb);
            $stmtEmb->execute(['id_nomina' => $id_nomina, 'id_empleado' => $id_empleado]);
            $embargos = $stmtEmb->fetchAll(PDO::FETCH_ASSOC);
            $stmtEmb->closeCursor();

            // Fetch Sindicatos
            $sqlSind = "SELECT `nls`.`id_aporte` AS `id`, 'Sindicato' AS `nombre`, `nls`.`val_aporte` AS `valor`
                        FROM `nom_liq_sindicato_aportes` `nls`
                        INNER JOIN `nom_cuota_sindical` `ncs` ON (`nls`.`id_cuota_sindical` = `ncs`.`id_cuota_sindical`)
                        WHERE `nls`.`id_nomina` = :id_nomina AND `ncs`.`id_empleado` = :id_empleado AND `nls`.`estado` = 1 AND `nls`.`val_aporte` > 0";
            $stmtSind = $this->conexion->prepare($sqlSind);
            $stmtSind->execute(['id_nomina' => $id_nomina, 'id_empleado' => $id_empleado]);
            $sindicatos = $stmtSind->fetchAll(PDO::FETCH_ASSOC);
            $stmtSind->closeCursor();

            // Fetch Otros Descuentos
            $sqlDcto = "SELECT `nld`.`id_liq` AS `id`, IFNULL(`ntd`.`descripcion`, `nd`.`concepto`) AS `nombre`, `nld`.`valor` AS `valor`
                        FROM `nom_liq_descuento` `nld`
                        INNER JOIN `nom_otros_descuentos` `nd` ON (`nld`.`id_dcto` = `nd`.`id_dcto`)
                        LEFT JOIN `nom_tipo_descuentos` `ntd` ON (`nd`.`id_tipo_dcto` = `ntd`.`id_tipo`)
                        WHERE `nld`.`id_nomina` = :id_nomina AND `nd`.`id_empleado` = :id_empleado AND `nld`.`estado` = 1 AND `nld`.`valor` > 0";
            $stmtDcto = $this->conexion->prepare($sqlDcto);
            $stmtDcto->execute(['id_nomina' => $id_nomina, 'id_empleado' => $id_empleado]);
            $descuentos = $stmtDcto->fetchAll(PDO::FETCH_ASSOC);
            $stmtDcto->closeCursor();

            $filasDeducciones = '';

            // Generate rows for Libranzas
            if (empty($libranzas)) {
                $filasDeducciones .= '<tr><td class="ps-4 text-start">Libranzas</td><td class="pe-4 text-end">0</td></tr>';
            } else {
                foreach ($libranzas as $lib) {
                    $filasDeducciones .= '<tr>
                        <td class="ps-4 text-start">Libranza: ' . htmlspecialchars($lib['nombre']) . '</td>
                        <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="libranza[' . $lib['id'] . ']" value="' . $lib['valor'] . '"></td>
                    </tr>';
                }
            }

            // Generate rows for Embargos
            if (empty($embargos)) {
                $filasDeducciones .= '<tr><td class="ps-4 text-start">Embargos</td><td class="pe-4 text-end">0</td></tr>';
            } else {
                foreach ($embargos as $emb) {
                    $filasDeducciones .= '<tr>
                        <td class="ps-4 text-start">Embargo: ' . htmlspecialchars($emb['nombre']) . '</td>
                        <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="embargo[' . $emb['id'] . ']" value="' . $emb['valor'] . '"></td>
                    </tr>';
                }
            }

            // Generate rows for Sindicatos
            if (empty($sindicatos)) {
                $filasDeducciones .= '<tr><td class="ps-4 text-start">Sindicato</td><td class="pe-4 text-end">0</td></tr>';
            } else {
                foreach ($sindicatos as $sind) {
                    $filasDeducciones .= '<tr>
                        <td class="ps-4 text-start">Sindicato: ' . htmlspecialchars($sind['nombre']) . '</td>
                        <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="sindicato[' . $sind['id'] . ']" value="' . $sind['valor'] . '"></td>
                    </tr>';
                }
            }

            // Generate rows for Otros Descuentos
            if (empty($descuentos)) {
                $filasDeducciones .= '<tr><td class="ps-4 text-start">Otros Descuentos</td><td class="pe-4 text-end">0</td></tr>';
            } else {
                foreach ($descuentos as $dcto) {
                    $filasDeducciones .= '<tr>
                        <td class="ps-4 text-start">Descuento: ' . htmlspecialchars($dcto['nombre']) . '</td>
                        <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="otro_dcto[' . $dcto['id'] . ']" value="' . $dcto['valor'] . '"></td>
                    </tr>';
                }
            }

            $htmlPendientesRetro = '';
            if ($codigo === 'RA') {
                $pendientesRetro = $this->getDescuentosPendientesEmpleado($id_empleado, $id_nomina);
                if (!empty($pendientesRetro)) {
                    $filasPend = '';
                    $totIni = 0;
                    $totDesc = 0;
                    $totPend = 0;
                    foreach ($pendientesRetro as $p) {
                        $nomConc = self::getNombreConceptoPendiente($p['id_concepto'], $p['nom_concepto_base']);
                        $totIni += floatval($p['valor_total']);
                        $totDesc += floatval($p['valor_descontado']);
                        $totPend += floatval($p['valor_pendiente']);
                        $vTotFmt = number_format($p['valor_total'], 0, ',', '.');
                        $vDescFmt = number_format($p['valor_descontado'], 0, ',', '.');
                        $vPendFmt = number_format($p['valor_pendiente'], 0, ',', '.');
                        $filasPend .= "<tr>
                            <td class='text-start ps-2'>{$nomConc}</td>
                            <td class='text-end pe-2'>$ {$vTotFmt}</td>
                            <td class='text-end pe-2'>$ {$vDescFmt}</td>
                            <td class='text-end pe-2 text-danger fw-bold'>$ {$vPendFmt}</td>
                        </tr>";
                    }
                    $totIniFmt = number_format($totIni, 0, ',', '.');
                    $totDescFmt = number_format($totDesc, 0, ',', '.');
                    $totPendFmt = number_format($totPend, 0, ',', '.');
                    $htmlPendientesRetro = <<<PENDIENTES_RETRO
                        <div class="alert alert-warning p-2 mt-3 mb-0" role="alert">
                            <div class="fw-bold mb-2 text-dark text-start"><i class="fas fa-exclamation-triangle text-warning me-1"></i> Descuentos y Retenciones Pendientes por Aplicar (Retroactivo)</div>
                            <table class="table table-sm table-bordered bg-white mb-1 shadow-sm">
                                <thead class="table-light">
                                    <tr class="text-center font-monospace" style="font-size: 0.8rem;">
                                        <th class="text-start">CONCEPTO</th>
                                        <th class="text-end">TOTAL A DESCONTAR</th>
                                        <th class="text-end">DESCONTADO</th>
                                        <th class="text-end text-danger">VALOR PENDIENTE</th>
                                    </tr>
                                </thead>
                                <tbody style="font-size: 0.85rem;">
                                    {$filasPend}
                                </tbody>
                                <tfoot class="table-light fw-bold" style="font-size: 0.85rem;">
                                    <tr>
                                        <td class="text-start">TOTAL PENDIENTE</td>
                                        <td class="text-end">$ {$totIniFmt}</td>
                                        <td class="text-end">$ {$totDescFmt}</td>
                                        <td class="text-end text-danger">$ {$totPendFmt}</td>
                                    </tr>
                                </tfoot>
                            </table>
                            <div class="text-start"><small class="text-muted fst-italic">* Estos valores corresponden a descuentos o retenciones que no pudieron ser aplicados en su totalidad en esta nómina para evitar un neto a pagar negativo.</small></div>
                        </div>
PENDIENTES_RETRO;
                }
            }

            $htmlDeducciones = <<<DEDUCCIONES
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button sombra bg-head-button border collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                                            Deducciones.
                                        </button>
                                    </h2>
                                    <div id="collapseFour" class="accordion-collapse collapse {$cuatro}" data-bs-parent="#acordeonDetallesNom">
                                        <div class="accordion-body">
                                            <form id="formDctosLiq">
                                                <table id="tableDctosLiq" class="table table-striped table-bordered table-sm table-hover align-middle shadow w-100">
                                                    <thead>
                                                        <tr>
                                                            <th class="bg-sofia">CONCEPTO</th>
                                                            <th class="bg-sofia">VALOR</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {$filasDeducciones}
                                                        <tr>
                                                            <td class="ps-4 text-start">Base de retención en la fuente</td>
                                                            <td>
                                                                <input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" id="base_retencion" name="base_retencion" value="{$datos['base_retencion']}">
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="ps-4 text-start">Valor retención</td>
                                                            <td>
                                                                <input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" id="valor_retencion" name="valor_retencion" value="{$datos['val_retencion']}">
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </form>
                                            {$htmlPendientesRetro}
                                            <div class="mt-3 text-center">
                                                {$boton4}
                                            </div>
                                        </div>
                                    </div>
                                </div>
DEDUCCIONES;
        }
        $html =
            <<<HTML
                <div>
                    <div class="shadow text-center rounded">
                        <div class="rounded-top py-2" style="background-color: #16a085 !important;">
                            <h5 style="color: white;" class="mb-0"><b>EMPLEADO:</b> {$datos['nombre']}</h5>
                        </div>
                        <div class="p-3">
                            <input type="hidden" id="id_empleado" name="id_empleado" value="{$id_empleado}">
                            <div class="accordion" id="acordeonDetallesNom">
                                <div class="text-end mb-2">
                                    <button type="button" class="btn btn-outline-warning btn-sm" id="btnImprimir" title="Imprimir desprendible de nómina" data-id="{$dataid}"><i class="fas fa-print"></i></button>
                                    <button type="button" class="btn btn-outline-info btn-sm" id="btnEnviarCorreo" title="Enviar desprendible por correo" data-id="{$dataid}"><i class="fas fa-envelope"></i></button>
                                </div>
                                {$htmlSalarios}
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button sombra bg-head-button border collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                            Prestaciones Sociales.
                                        </button>
                                    </h2>
                                    <div id="collapseTwo" class="accordion-collapse collapse {$dos}" data-bs-parent="#acordeonDetallesNom">
                                        <div class="accordion-body">
                                            <form id="formPrestacionesLiq">
                                                <input type="hidden" name="id_contrato" value="{$datos['id_contrato']}">
                                                <input type="hidden" name="metodo_pago" value="{$datos['metodo_pago']}">
                                                <input type="hidden" name="mes" value="{$datos['mes']}">
                                                <input type="hidden" name="dias_lab" value="{$datos['dias_lab']}">
                                                <input type="hidden" name="corte_vac" value="{$datos['corte_vac']}">

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <table class="table table-striped table-bordered table-sm table-hover align-middle shadow w-100">
                                                            <thead>
                                                                <tr>
                                                                    <th class="bg-sofia">CONCEPTO</th>
                                                                    <th class="bg-sofia">VALOR</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <th class="bg-sofia" colspan="2">Valores de liquidación</th>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Salario básico mensual</td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="salario" value="{$param['salario']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Salario Mínimo Mensual Legal Vigente <strong>(SMMLV)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="smmlv" value="{$param['smmlv']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Auxilio de Transporte</td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="aux_trans" value="{$param['aux_trans']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Auxilio de Alimentación</td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="aux_alim" value="{$param['aux_alim']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Unidad de Valor Tributario <strong>(UVT)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="uvt" value="{$param['uvt']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Base Bonificación Servicios Prestados</td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="base_bsp" value="{$param['base_bsp']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Base Auxilio de Alimentación</td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="base_alim" value="{$param['base_alim']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Gastos de Representación</td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="grep" value="{$param['grep']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Promedio de horas extras</td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="prom_horas" value="{$param['prom_horas']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Bonificación Servicios Prestados <strong>(Anterior)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="bsp_ant" value="{$param['bsp_ant']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Prima de Servicios <strong>(Anterior)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="pri_ser_ant" value="{$param['pri_ser_ant']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Prima de Vacaciones <strong>(Anterior)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="pri_vac_ant" value="{$param['pri_vac_ant']}"></td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="ps-4 text-start">Prima de Navidad <strong>(Anterior)</strong></td>
                                                                    <td><input type="number" class="no-focus text-end border-0 rounded pe-1 w-100" name="pri_nav_ant" value="{$param['pri_nav_ant']}"></td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <div class="col-md-6">
                                                        {$htmlHiddenPrestaciones}
                                                        {$htmlTablaValoresLiquidados}
                                                        {$htmlVacaciones}
                                                    </div>
                                                </div>
                                            </form>
                                            <div class="mt-3 text-center">
                                                {$boton2}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {$htmlParafiscales}
                                {$htmlDeducciones}
                            </div>
                        </div>
                        <div class="text-end pb-3 px-3">
                            <a type="button" class="btn btn-secondary  btn-sm" data-bs-dismiss="modal">Cancelar</a>
                        </div>
                    </div>
                </div>
            HTML;
        return $html;
    }

    public function getFormulario2($id_nomina)
    {
        $html =
            <<<HTML
                <div>
                    <div class="shadow text-center rounded overflow-hidden">
                        <div class="py-3" style="background-color: #16a085;">
                            <h5 style="color: white; letter-spacing:1px;" class="mb-0 fw-bold">CARGAR FORMATO / AJUSTE A PLANILLA</h5>
                        </div>
                        <div class="p-4" style="background-color: #f4f6f8;">
                            <form id="formPlanilla" enctype="multipart/form-data">
                                <input type="hidden" name="id_nomina" id="id_nomina" value="{$id_nomina}">
                                <p class="text-muted text-uppercase fw-semibold mb-2" style="font-size:0.8rem; letter-spacing:1px;">Documento</p>
                                <div class="input-group mb-4 shadow-sm">
                                    <label class="input-group-text btn btn-outline-secondary px-3" for="archivo_planilla" style="cursor:pointer; border-radius: 4px 0 0 4px;">
                                        <span class="fas fa-folder-open me-1"></span> Seleccionar archivo
                                    </label>
                                    <input type="file" class="d-none" id="archivo_planilla" name="archivo_planilla" accept=".xlsx,.xls,.csv">
                                    <input type="text" class="form-control" id="nombre_archivo_planilla" placeholder="Seleccione archivo .csv o .xlsx" readonly style="background:#fff; cursor:default;">
                                </div>
                                <div class="d-flex justify-content-center gap-2">
                                    <button type="button" class="btn btn-primary btn-sm px-4" id="btnSubirPlanilla">
                                        <span class="fas fa-upload me-1"></span> Subir
                                    </button>
                                    <button type="button" class="btn btn-warning btn-sm px-4" id="btnDescargarFormato">
                                        <span class="fas fa-download me-1"></span> Formato
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            HTML;
        return $html;
    }



    /**
     * Obtiene los datos para el reporte por concepto (Netos u otros conceptos)
     * 
     * @param int $id_nomina ID de la nómina
     * @param int $id_concepto ID del concepto (1=Netos, etc.)
     * @return array Datos de empleados con información bancaria y valores
     */
    public function getDatosReporteConcepto($id_nomina, $id_concepto)
    {
        // Concepto 1 = Netos (valor neto a pagar)
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    `m`.`nom_municipio` AS `municipio`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    `b`.`nom_banco` AS `banco`,
                    `b`.`cod_banco`,
                    `e`.`tipo_cta`,
                    `e`.`cuenta_bancaria` AS `cuenta`,
                    IFNULL(`l`.`dias_liq`, 0) AS `dias_liquidado`,
                    (
                        -- Devengados
                        IFNULL(`l`.`val_liq_dias`, 0) + 
                        IFNULL(`l`.`val_liq_auxt`, 0) + 
                        IFNULL(`l`.`aux_alim`, 0) + 
                        IFNULL(`l`.`g_representa`, 0) +
                        IFNULL(`l`.`horas_ext`, 0) +
                        IFNULL(`bsp`.`val_bsp`, 0) +
                        IFNULL(`vac`.`val_liq`, 0) +
                        IFNULL(`vac`.`val_prima_vac`, 0) +
                        IFNULL(`vac`.`val_bon_recrea`, 0) +
                        IFNULL(`indem`.`valor`, 0) +
                        IFNULL(`pris`.`val_liq_ps`, 0) +
                        IFNULL(`prin`.`val_liq_pv`, 0) +
                        IFNULL(`ces`.`val_cesantias`, 0) +
                        IFNULL(`ces`.`val_icesantias`, 0) +
                        IFNULL(`com`.`val_compensa`, 0) +
                        IFNULL(`inc`.`pago_empresa`, 0) +
                        IFNULL(`inc`.`pago_eps`, 0) +
                        IFNULL(`inc`.`pago_arl`, 0) +
                        IFNULL(`luto`.`valor`, 0) +
                        IFNULL(`lmp`.`val_liq`, 0) +
                        IFNULL(`viat`.`valor`, 0) +
                        IFNULL(`odev`.`valor`, 0)
                        -- Deducciones
                        - IFNULL(`segs`.`aporte_salud_emp`, 0) 
                        - IFNULL(`segs`.`aporte_pension_emp`, 0) 
                        - IFNULL(`segs`.`aporte_solidaridad_pensional`, 0)
                        - IFNULL(`lib`.`valor`, 0)
                        - IFNULL(`emb`.`valor`, 0)
                        - IFNULL(`sind`.`val_aporte`, 0)
                        - IFNULL(`rfte`.`val_ret`, 0)
                        - IFNULL(`dcto`.`valor`, 0)
                    ) AS `valor`
                FROM 
                    `nom_liq_salario` AS `sal`
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`sal`.`id_empleado` = `e`.`id_empleado`)
                    INNER JOIN `tb_sedes` AS `s`
                        ON (`e`.`sede_emp` = `s`.`id_sede`)
                    LEFT JOIN `tb_municipios` AS `m` 
                        ON (`s`.`id_municipio` = `m`.`id_municipio`)
                    LEFT JOIN `tb_bancos` AS `b` 
                        ON (`e`.`id_banco` = `b`.`id_banco`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                        ON (`sal`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                    LEFT JOIN (
                        SELECT `id_empleado`, `val_bsp` 
                        FROM `nom_liq_bsp` 
                        WHERE `id_nomina` = :id_nomina AND `estado` = 1
                    ) AS `bsp` ON (`sal`.`id_empleado` = `bsp`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `id_empleado`, `val_cesantias`, `val_icesantias` 
                        FROM `nom_liq_cesantias` 
                        WHERE `id_nomina` = :id_nomina AND `estado` = 1
                    ) AS `ces` ON (`sal`.`id_empleado` = `ces`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `id_empleado`, `val_compensa` 
                        FROM `nom_liq_compesatorio` 
                        WHERE `id_nomina` = :id_nomina AND `estado` = 1
                    ) AS `com` ON (`sal`.`id_empleado` = `com`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_incapacidad`.`id_empleado`, SUM(`nom_liq_incap`.`pago_empresa`) AS `pago_empresa`, SUM(`nom_liq_incap`.`pago_eps`) AS `pago_eps`, SUM(`nom_liq_incap`.`pago_arl`) AS `pago_arl`
                        FROM `nom_liq_incap`
                        INNER JOIN `nom_incapacidad` ON (`nom_liq_incap`.`id_incapacidad` = `nom_incapacidad`.`id_incapacidad`)
                        WHERE `nom_liq_incap`.`estado` = 1 AND `nom_liq_incap`.`id_nomina` = :id_nomina
                        GROUP BY `nom_incapacidad`.`id_empleado`
                    ) AS `inc` ON (`sal`.`id_empleado` = `inc`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_licencia_luto`.`id_empleado`, SUM(`nom_liq_licluto`.`val_liq`) AS `valor`
                        FROM `nom_liq_licluto`
                        INNER JOIN `nom_licencia_luto` ON (`nom_liq_licluto`.`id_licluto` = `nom_licencia_luto`.`id_licluto`)
                        WHERE `nom_liq_licluto`.`estado` = 1 AND `nom_liq_licluto`.`id_nomina` = :id_nomina
                        GROUP BY `nom_licencia_luto`.`id_empleado`
                    ) AS `luto` ON (`sal`.`id_empleado` = `luto`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_licenciasmp`.`id_empleado`, SUM(`nom_liq_licmp`.`val_liq`) AS `val_liq`
                        FROM `nom_liq_licmp`
                        INNER JOIN `nom_licenciasmp` ON (`nom_liq_licmp`.`id_licmp` = `nom_licenciasmp`.`id_licmp`)
                        WHERE `nom_liq_licmp`.`estado` = 1 AND `nom_liq_licmp`.`id_nomina` = :id_nomina
                        GROUP BY `nom_licenciasmp`.`id_empleado`
                    ) AS `lmp` ON (`sal`.`id_empleado` = `lmp`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_vacaciones`.`id_empleado`, 
                               SUM(`nom_liq_vac`.`val_liq`) AS `val_liq`, 
                               SUM(`nom_liq_vac`.`val_prima_vac`) AS `val_prima_vac`, 
                               SUM(`nom_liq_vac`.`val_bon_recrea`) AS `val_bon_recrea`
                        FROM `nom_liq_vac`
                        INNER JOIN `nom_vacaciones` ON (`nom_liq_vac`.`id_vac` = `nom_vacaciones`.`id_vac`)
                        WHERE `nom_liq_vac`.`estado` = 1 AND `nom_liq_vac`.`id_nomina` = :id_nomina
                        GROUP BY `nom_vacaciones`.`id_empleado`
                    ) AS `vac` ON (`sal`.`id_empleado` = `vac`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `iv`.`id_empleado`, SUM(`li`.`val_liq`) AS `valor`
                        FROM `nom_liq_indemniza_vac` AS `li`
                        INNER JOIN `nom_indemniza_vac` AS `iv` ON (`li`.`id_indemnizacion` = `iv`.`id_indemniza`)
                        WHERE `li`.`estado` = 1 AND `li`.`id_nomina` = :id_nomina
                        GROUP BY `iv`.`id_empleado`
                    ) AS `indem` ON (`sal`.`id_empleado` = `indem`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `id_empleado`, `val_liq_ps` FROM `nom_liq_prima` WHERE `estado` = 1 AND `id_nomina` = :id_nomina
                    ) AS `pris` ON (`sal`.`id_empleado` = `pris`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `id_empleado`, `val_liq_pv` FROM `nom_liq_prima_nav` WHERE `estado` = 1 AND `id_nomina` = :id_nomina
                    ) AS `prin` ON (`sal`.`id_empleado` = `prin`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `id_empleado`, `aporte_salud_emp`, `aporte_pension_emp`, `aporte_solidaridad_pensional`
                        FROM `nom_liq_segsocial_empdo` 
                        WHERE `id_nomina` = :id_nomina AND `estado` = 1
                    ) AS `segs` ON (`sal`.`id_empleado` = `segs`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_libranzas`.`id_empleado`, SUM(`nom_liq_libranza`.`val_mes_lib`) AS `valor`
                        FROM `nom_liq_libranza`
                        INNER JOIN `nom_libranzas` ON (`nom_liq_libranza`.`id_libranza` = `nom_libranzas`.`id_libranza`)
                        WHERE `nom_liq_libranza`.`id_nomina` = :id_nomina AND `nom_liq_libranza`.`estado` = 1
                        GROUP BY `nom_libranzas`.`id_empleado`
                    ) AS `lib` ON (`sal`.`id_empleado` = `lib`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_embargos`.`id_empleado`, SUM(`nom_liq_embargo`.`val_mes_embargo`) AS `valor`
                        FROM `nom_liq_embargo`
                        INNER JOIN `nom_embargos` ON (`nom_liq_embargo`.`id_embargo` = `nom_embargos`.`id_embargo`)
                        WHERE `nom_liq_embargo`.`id_nomina` = :id_nomina AND `nom_liq_embargo`.`estado` = 1
                        GROUP BY `nom_embargos`.`id_empleado`
                    ) AS `emb` ON (`sal`.`id_empleado` = `emb`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_cuota_sindical`.`id_empleado`, SUM(`nom_liq_sindicato_aportes`.`val_aporte`) AS `val_aporte`
                        FROM `nom_liq_sindicato_aportes`
                        INNER JOIN `nom_cuota_sindical` ON (`nom_liq_sindicato_aportes`.`id_cuota_sindical` = `nom_cuota_sindical`.`id_cuota_sindical`)
                        WHERE `nom_liq_sindicato_aportes`.`id_nomina` = :id_nomina AND `nom_liq_sindicato_aportes`.`estado` = 1
                        GROUP BY `nom_cuota_sindical`.`id_empleado`
                    ) AS `sind` ON (`sal`.`id_empleado` = `sind`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `id_empleado`, `val_ret` FROM `nom_retencion_fte` WHERE `id_nomina` = :id_nomina AND `estado` = 1
                    ) AS `rfte` ON (`sal`.`id_empleado` = `rfte`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_otros_descuentos`.`id_empleado`, SUM(`nom_liq_descuento`.`valor`) AS `valor`
                        FROM `nom_liq_descuento`
                        INNER JOIN `nom_otros_descuentos` ON (`nom_liq_descuento`.`id_dcto` = `nom_otros_descuentos`.`id_dcto`)
                        WHERE `nom_liq_descuento`.`estado` = 1 AND `nom_liq_descuento`.`id_nomina` = :id_nomina
                        GROUP BY `nom_otros_descuentos`.`id_empleado`
                    ) AS `dcto` ON (`sal`.`id_empleado` = `dcto`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nom_viaticos`.`id_empleado`, SUM(`nom_liq_viaticos`.`valor`) AS `valor`
                        FROM `nom_liq_viaticos`
                        INNER JOIN `nom_viaticos` ON (`nom_liq_viaticos`.`id_viatico` = `nom_viaticos`.`id_viatico`)
                        WHERE `nom_liq_viaticos`.`id_nomina` = :id_nomina AND `nom_liq_viaticos`.`estado` = 1
                        GROUP BY `nom_viaticos`.`id_empleado`
                    ) AS `viat` ON (`sal`.`id_empleado` = `viat`.`id_empleado`)
                    LEFT JOIN (
                        SELECT `nod`.`id_empleado`, SUM(`nld`.`valor`) AS `valor`
                        FROM `nom_liq_devengado` AS `nld`
                        INNER JOIN `nom_otros_devengados` AS `nod`
                            ON (`nld`.`id_devengado` = `nod`.`id_devengado`)
                        WHERE `nld`.`estado` = 1 AND `nld`.`id_nomina` = :id_nomina
                        GROUP BY `nod`.`id_empleado`
                    ) AS `odev` ON (`sal`.`id_empleado` = `odev`.`id_empleado`)
                WHERE 
                    `sal`.`id_nomina` = :id_nomina AND `sal`.`estado` = 1
                ORDER BY 
                    `m`.`nom_municipio` ASC, `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene el nombre del concepto por su ID
     * 
     * @param int $id_concepto ID del concepto
     * @return string Nombre del concepto
     */
    public static function getNombreConcepto($id_concepto)
    {
        $sql = "SELECT `concepto` FROM `nom_conceptos_liquidacion` WHERE `id_concepto` = ?";
        $stmt = Conexion::getConexion()->prepare($sql);
        $stmt->bindValue(1, $id_concepto, PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($data) && isset($data['concepto']) ? $data['concepto'] : 'CONCEPTO NO DEFINIDO';
    }

    /**
     * Obtiene los datos para el reporte general (DOCUMENTO, NOMBRE, DIAS, VALOR)
     * 
     * @param int $id_nomina ID de la nómina
     * @param string $campoValor Campo de valor a obtener
     * @param string $tablaOrigen Tabla de origen
     * @param string $joinExtra Condición adicional para el JOIN de la tabla origen
     * @param string|null $campoDias Campo de días en la tabla origen (si es null usa nom_liq_dlab_auxt.dias_liq)
     * @return array Datos de empleados
     */
    public function getDatosReporteGeneral($id_nomina, $campoValor, $tablaOrigen, $joinExtra = '', $campoDias = null)
    {
        $campoDiasSelect = $campoDias ? "IFNULL(`t`.`{$campoDias}`, 0)" : "IFNULL(`l`.`dias_liq`, 0)";
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    {$campoDiasSelect} AS `dias`,
                    IFNULL(`t`.`{$campoValor}`, 0) AS `valor`
                FROM 
                    `nom_liq_salario` AS `sal`
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`sal`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                        ON (`sal`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                    LEFT JOIN `{$tablaOrigen}` AS `t` 
                        ON (`sal`.`id_empleado` = `t`.`id_empleado` AND `t`.`id_nomina` = :id_nomina {$joinExtra})
                WHERE 
                    `sal`.`id_nomina` = :id_nomina AND `sal`.`estado` = 1 AND `t`.`{$campoValor}` > 0
                ORDER BY 
                    `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Horas Extras (con tipo de hora)
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con detalle por tipo de hora
     */
    public function getDatosReporteHorasExtras($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                    `th`.`desc_he` AS `tipo_hora`,
                    `het`.`cantidad_he` AS `cantidad`,
                    `lhe`.`val_liq` AS `valor`
                FROM 
                    `nom_liq_horex` AS `lhe`
                    INNER JOIN `nom_horas_ex_trab` AS `het` 
                        ON (`lhe`.`id_he_lab` = `het`.`id_he_trab`)
                    INNER JOIN `nom_tipo_horaex` AS `th` 
                        ON (`het`.`id_he` = `th`.`id_he`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`het`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                        ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                WHERE 
                    `lhe`.`id_nomina` = :id_nomina AND `lhe`.`estado` = 1
                ORDER BY 
                    `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC, `th`.`desc_he` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Retención en la Fuente (con base de retención)
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con base de retención
     */
    public function getDatosReporteRetencion($id_nomina)
    {
        // Verificar si es nómina de retroactivo
        $sqlNom = "SELECT `tipo` FROM `nom_nominas` WHERE `id_nomina` = :id_nomina";
        $stmtNom = $this->conexion->prepare($sqlNom);
        $stmtNom->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmtNom->execute();
        $tipoNom = $stmtNom->fetchColumn();
        $stmtNom->closeCursor();

        $esRA = (strtoupper(trim($tipoNom ?? '')) === 'RA');

        if ($esRA) {
            $sql = "SELECT 
                        `e`.`no_documento` AS `documento`,
                        CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                        IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                        IFNULL(`r`.`base`, 0) AS `base_retencion`,
                        IFNULL(`r`.`val_ret`, 0) AS `valor`,
                        IFNULL(`r`.`val_ret`, 0) AS `valor_descontado`,
                        IFNULL(`rd`.`valor_con_incremento`, 0) AS `valor_pendiente`
                    FROM `nom_empleado` AS `e`
                        LEFT JOIN `nom_retencion_fte` AS `r` 
                            ON (`e`.`id_empleado` = `r`.`id_empleado` AND `r`.`id_nomina` = :id_nomina AND `r`.`estado` = 1)
                        LEFT JOIN (
                            SELECT `id_empleado`, SUM(`valor_con_incremento`) AS `valor_con_incremento`
                            FROM `nom_retroctivo_detalles`
                            WHERE `id_nomina` = :id_nomina AND `id_concepto` = 19 AND `bandera` = 1
                            GROUP BY `id_empleado`
                        ) AS `rd` ON (`e`.`id_empleado` = `rd`.`id_empleado`)
                        LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                            ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                    WHERE 
                        (IFNULL(`r`.`val_ret`, 0) > 0 OR IFNULL(`rd`.`valor_con_incremento`, 0) > 0)
                    ORDER BY 
                        `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";
        } else {
            $sql = "SELECT 
                        `e`.`no_documento` AS `documento`,
                        CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                        IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                        `r`.`base` AS `base_retencion`,
                        `r`.`val_ret` AS `valor`
                    FROM 
                        `nom_retencion_fte` AS `r`
                        INNER JOIN `nom_empleado` AS `e` 
                            ON (`r`.`id_empleado` = `e`.`id_empleado`)
                        LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                            ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                    WHERE 
                        `r`.`id_nomina` = :id_nomina AND `r`.`estado` = 1 AND `r`.`val_ret` > 0
                    ORDER BY 
                        `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";
        }

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Libranzas (con banco/entidad)
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con detalle de banco
     */
    public function getDatosReporteLibranzas($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                    `t`.`nom_banco` AS `banco`,
                    `ll`.`val_mes_lib` AS `valor`
                FROM 
                    `nom_liq_libranza` AS `ll`
                    INNER JOIN `nom_libranzas` AS `lib` 
                        ON (`ll`.`id_libranza` = `lib`.`id_libranza`)
                    INNER JOIN `tb_bancos` AS `t` 
                        ON (`lib`.`id_banco` = `t`.`id_banco`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`lib`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                        ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                WHERE 
                    `ll`.`id_nomina` = :id_nomina AND `ll`.`estado` = 1
                ORDER BY 
                    `t`.`nom_banco` ASC, `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Embargos (con juzgado)
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con detalle de juzgado
     */
    public function getDatosReporteEmbargos($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                    `nt`.`nom_tercero` AS `juzgado`,
                    `le`.`val_mes_embargo` AS `valor`
                FROM 
                    `nom_liq_embargo` AS `le`
                    INNER JOIN `nom_embargos` AS `emb` 
                        ON (`le`.`id_embargo` = `emb`.`id_embargo`)
                    INNER JOIN `nom_terceros` AS `t` 
                        ON (`emb`.`id_juzgado` = `t`.`id_tn`)
                    INNER JOIN `tb_terceros` AS `nt` 
                        ON (`t`.`id_tercero_api` = `nt`.`id_tercero_api`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`emb`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                        ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                WHERE 
                    `le`.`id_nomina` = :id_nomina AND `le`.`estado` = 1
                ORDER BY 
                    `nt`.`nom_tercero` ASC, `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Seguridad Social Empleado (Salud, Pensión, ARL)
     * 
     * @param int $id_nomina ID de la nómina
     * @param string $tipo 'salud', 'pension' o 'arl'
     * @return array Datos de empleados con información del fondo
     */
    public function getDatosReporteSeguridadSocial($id_nomina, $tipo = 'salud')
    {
        // Determinar el campo de valor y el campo del fondo según el tipo
        switch ($tipo) {
            case 'pension':
                $campo = 'aporte_pension_emp';
                $campoFondo = 'id_afp';
                break;
            case 'arl':
                $campo = 'aporte_rieslab';
                $campoFondo = 'id_arl';
                break;
            default: // salud
                $campo = 'aporte_salud_emp';
                $campoFondo = 'id_eps';
                break;
        }

        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                    `ss`.`{$campo}` AS `valor`,
                    IFNULL(`tt`.`nom_tercero`, 'N/A') AS `nom_fondo`,
                    IFNULL(`tt`.`nit_tercero`, 'N/A') AS `nit_fondo`
                FROM 
                    `nom_liq_segsocial_empdo` AS `ss`
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`ss`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                        ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                    LEFT JOIN `nom_terceros` AS `nt` 
                        ON (`ss`.`{$campoFondo}` = `nt`.`id_tn`)
                    LEFT JOIN `tb_terceros` AS `tt` 
                        ON (`nt`.`id_tercero_api` = `tt`.`id_tercero_api`)
                WHERE 
                    `ss`.`id_nomina` = :id_nomina AND `ss`.`estado` = 1 AND `ss`.`{$campo}` > 0
                ORDER BY 
                    `tt`.`nom_tercero` ASC, `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Cesantías con información del fondo
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con información del fondo de cesantías
     */
    public function getDatosReporteCesantias($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    `ces`.`cant_dias` AS `dias`,
                    `ces`.`val_cesantias` AS `valor`,
                    `ces`.`val_icesantias` AS `valor_intereses`,
                    IFNULL(`tt`.`nom_tercero`, 'N/A') AS `nom_fondo`,
                    IFNULL(`tt`.`nit_tercero`, 'N/A') AS `nit_fondo`
                FROM 
                    `nom_liq_cesantias` AS `ces`
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`ces`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN (
                        SELECT 
                            `ntn`.`id_empleado`,
                            `nt`.`id_tercero_api`
                        FROM 
                            `nom_terceros_novedad` `ntn`
                            INNER JOIN `nom_terceros` `nt` ON (`ntn`.`id_tercero` = `nt`.`id_tn`)
                        WHERE 
                            `nt`.`id_tipo` = 4
                            AND `ntn`.`fec_inicia` = (
                                SELECT MAX(`ntn2`.`fec_inicia`)
                                FROM `nom_terceros_novedad` `ntn2`
                                INNER JOIN `nom_terceros` `nt2` ON (`ntn2`.`id_tercero` = `nt2`.`id_tn`)
                                WHERE `ntn2`.`id_empleado` = `ntn`.`id_empleado` AND `nt2`.`id_tipo` = 4
                            )
                    ) AS `fondo_ces` ON (`ces`.`id_empleado` = `fondo_ces`.`id_empleado`)
                    LEFT JOIN `tb_terceros` AS `tt` 
                        ON (`fondo_ces`.`id_tercero_api` = `tt`.`id_tercero_api`)
                WHERE 
                    `ces`.`id_nomina` = :id_nomina AND `ces`.`estado` = 1 AND `ces`.`val_cesantias` > 0
                ORDER BY 
                    `tt`.`nom_tercero` ASC, `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Sindicatos
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con detalle de sindicato
     */
    public function getDatosReporteSindicatos($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                    `t`.`nom_tercero` AS `sindicato`,
                    `ls`.`val_aporte` AS `valor`
                FROM 
                    `nom_liq_sindicato_aportes` AS `ls`
                    INNER JOIN `nom_cuota_sindical` AS `cs` 
                        ON (`ls`.`id_cuota_sindical` = `cs`.`id_cuota_sindical`)
                    INNER JOIN `nom_terceros` AS `nt` 
                        ON (`cs`.`id_sindicato` = `nt`.`id_tn`)
                    INNER JOIN `tb_terceros` AS `t` 
                        ON (`nt`.`id_tercero_api` = `t`.`id_tercero_api`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`cs`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                        ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                WHERE 
                    `ls`.`id_nomina` = :id_nomina AND `ls`.`estado` = 1
                ORDER BY 
                    `t`.`nom_tercero` ASC, `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Vacaciones
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con detalle de vacaciones
     */
    public function getDatosReporteVacaciones($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    `vac`.`dias_inactivo` AS `diasi`,
                    `vac`.`dias_habiles` AS `diash`,
                    2 AS `diasbr`,
                    `lv`.`val_liq` AS `valor`,
                    `lv`.`val_prima_vac` AS `prima_vac`,
                    `lv`.`val_bon_recrea` AS `bon_recrea`
                FROM 
                    `nom_liq_vac` AS `lv`
                    INNER JOIN `nom_vacaciones` AS `vac` 
                        ON (`lv`.`id_vac` = `vac`.`id_vac`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`vac`.`id_empleado` = `e`.`id_empleado`)
                WHERE 
                    `lv`.`id_nomina` = :id_nomina AND `lv`.`estado` = 1
                ORDER BY 
                    `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Incapacidades
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con detalle de incapacidades
     */
    public function getDatosReporteIncapacidades($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    `li`.`dias_liq` AS `dias`,
                    `ti`.`tipo` AS `tipo_incapacidad`,
                    `li`.`pago_empresa` AS `pago_empresa`,
                    `li`.`pago_eps` AS `pago_eps`,
                    IFNULL(`tt_eps`.`nom_tercero`, 'N/A') AS `nom_eps`,
                    `li`.`pago_arl` AS `pago_arl`,
                    IFNULL(`tt_arl`.`nom_tercero`, 'N/A') AS `nom_arl`,
                    `li`.`pago_empresa` + `li`.`pago_eps` + `li`.`pago_arl` AS `valor`
                FROM 
                    `nom_liq_incap` AS `li`
                    INNER JOIN `nom_incapacidad` AS `inc` 
                        ON (`li`.`id_incapacidad` = `inc`.`id_incapacidad`)
                    INNER JOIN `nom_tipo_incapacidad` AS `ti` 
                        ON (`inc`.`id_tipo` = `ti`.`id_tipo`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`inc`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_terceros` AS `nt_eps` 
                        ON (`li`.`id_arl` = `nt_eps`.`id_tn`)
                    LEFT JOIN `tb_terceros` AS `tt_eps` 
                        ON (`nt_eps`.`id_tercero_api` = `tt_eps`.`id_tercero_api`)
                    LEFT JOIN `nom_terceros` AS `nt_arl` 
                        ON (`li`.`id_eps` = `nt_arl`.`id_tn`)
                    LEFT JOIN `tb_terceros` AS `tt_arl` 
                        ON (`nt_arl`.`id_tercero_api` = `tt_arl`.`id_tercero_api`)
                WHERE 
                    `li`.`id_nomina` = :id_nomina AND `li`.`estado` = 1
                ORDER BY 
                    `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Otros Descuentos
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con detalle de descuentos
     */
    public function getDatosReporteOtrosDescuentos($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                    `od`.`descripcion` AS `concepto`,
                    `ld`.`valor` AS `valor`
                FROM 
                    `nom_liq_descuento` AS `ld`
                    INNER JOIN `nom_otros_descuentos` AS `od` 
                        ON (`ld`.`id_dcto` = `od`.`id_dcto`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`od`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l` 
                        ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                WHERE 
                    `ld`.`id_nomina` = :id_nomina AND `ld`.`estado` = 1
                ORDER BY 
                    `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Indemnización de Vacaciones
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con indemnización de vacaciones
     */
    public function getDatosReporteIndemnizacionVac($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    `li`.`dias_liq` AS `dias`,
                    `li`.`val_liq` AS `valor`
                FROM 
                    `nom_liq_indemniza_vac` AS `li`
                    INNER JOIN `nom_indemniza_vac` AS `iv` 
                        ON (`li`.`id_indemnizacion` = `iv`.`id_indemniza`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`iv`.`id_empleado` = `e`.`id_empleado`)
                WHERE 
                    `li`.`id_nomina` = :id_nomina AND `li`.`estado` = 1
                ORDER BY 
                    `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte de Licencias Remuneradas
     * Combina licencias de luto y licencias de maternidad/paternidad
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos de empleados con licencias remuneradas
     */
    public function getDatosReporteLicenciasRemuneradas($id_nomina)
    {
        $sql = "SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    `ll`.`dias_licluto` AS `dias`,
                    'LICENCIA DE LUTO' AS `tipo_licencia`,
                    `ll`.`val_liq` AS `pago_empresa`,
                    0 AS `pago_eps`,
                    'N/A' AS `nom_eps`,
                    `ll`.`val_liq` AS `valor`
                FROM 
                    `nom_liq_licluto` AS `ll`
                    INNER JOIN `nom_licencia_luto` AS `lic` 
                        ON (`ll`.`id_licluto` = `lic`.`id_licluto`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`lic`.`id_empleado` = `e`.`id_empleado`)
                WHERE 
                    `ll`.`id_nomina` = :id_nomina AND `ll`.`estado` = 1
                
                UNION ALL
                
                SELECT 
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    `lm`.`dias_liqs` AS `dias`,
                    CASE `lic`.`tipo`
                        WHEN 1 THEN 'LICENCIA DE MATERNIDAD'
                        WHEN 2 THEN 'LICENCIA DE PATERNIDAD'
                        ELSE 'LICENCIA REMUNERADA'
                    END AS `tipo_licencia`,
                    0 AS `pago_empresa`,
                    `lm`.`val_liq` AS `pago_eps`,
                    IFNULL(`tbt`.`nom_tercero`, 'N/A') AS `nom_eps`,
                    `lm`.`val_liq` AS `valor`
                FROM 
                    `nom_liq_licmp` AS `lm`
                    INNER JOIN `nom_licenciasmp` AS `lic` 
                        ON (`lm`.`id_licmp` = `lic`.`id_licmp`)
                    INNER JOIN `nom_empleado` AS `e` 
                        ON (`lic`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_terceros` AS `teps` 
                        ON (`lm`.`id_eps` = `teps`.`id_tn`)
                    LEFT JOIN `tb_terceros` AS `tbt` 
                        ON (`teps`.`id_tercero_api` = `tbt`.`id_tercero_api`)
                WHERE 
                    `lm`.`id_nomina` = :id_nomina AND `lm`.`estado` = 1
                
                ORDER BY 
                    `nombre` ASC, `tipo_licencia` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los datos para el reporte CONSOLIDADO de nómina
     * Agrupa todos los conceptos por tipo y tercero
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos consolidados con concepto, devengado, deducido, patronal
     */
    public function getDatosReporteConsolidado($id_nomina)
    {
        $consolidado = [];

        // 1. Obtener aportes de seguridad social y parafiscales con nombres de terceros
        $sqlSegSocial = "SELECT 
                CASE `tipo_valor`.`tipo`
                    WHEN 1 THEN 'SALUD'
                    WHEN 2 THEN 'PENSION'
                    WHEN 3 THEN 'ARL'
                    WHEN 4 THEN 'APORTE SENA'
                    WHEN 5 THEN 'APORTE ICBF'
                    WHEN 6 THEN 'APORTE CAJA DE COMPENSACION'
                    ELSE 'OTRO'
                END AS `grupo`,
                `tipo_valor`.`tipo` AS `tipo_orden`,
                COALESCE(`tbt`.`nom_tercero`, 
                    CASE `tipo_valor`.`tipo`
                        WHEN 4 THEN 'SENA'
                        WHEN 5 THEN 'ICBF'
                        WHEN 6 THEN 'CAJA DE COMPENSACION'
                        ELSE 'NO DEFINIDO'
                    END
                ) AS `concepto`,
                SUM(CASE `tipo_valor`.`tipo`
                    WHEN 1 THEN IFNULL(`nlse`.`aporte_salud_emp`, 0)
                    WHEN 2 THEN IFNULL(`nlse`.`aporte_pension_emp`, 0) + IFNULL(`nlse`.`aporte_solidaridad_pensional`, 0)
                    ELSE 0
                END) AS `deducido`,
                SUM(CASE `tipo_valor`.`tipo`
                    WHEN 1 THEN IFNULL(`nlse`.`aporte_salud_empresa`, 0)
                    WHEN 2 THEN IFNULL(`nlse`.`aporte_pension_empresa`, 0)
                    WHEN 3 THEN IFNULL(`nlse`.`aporte_rieslab`, 0)
                    WHEN 4 THEN IFNULL(`nlp`.`val_sena`, 0)
                    WHEN 5 THEN IFNULL(`nlp`.`val_icbf`, 0)
                    WHEN 6 THEN IFNULL(`nlp`.`val_comfam`, 0)
                    ELSE 0
                END) AS `patronal`,
                0 AS `devengado`,
                CASE `tipo_valor`.`tipo`
                    WHEN 1 THEN `nlse`.`id_eps`
                    WHEN 2 THEN `nlse`.`id_afp`
                    WHEN 3 THEN `nlse`.`id_arl`
                    ELSE 0
                END AS `id_tercero`
            FROM 
                `nom_liq_salario` AS `nls`
                CROSS JOIN (
                    SELECT 1 AS `tipo` UNION ALL SELECT 2 UNION ALL SELECT 3 
                    UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
                ) AS `tipo_valor`
                LEFT JOIN `nom_liq_segsocial_empdo` AS `nlse`
                    ON `nlse`.`id_empleado` = `nls`.`id_empleado` 
                    AND `nlse`.`id_nomina` = `nls`.`id_nomina` 
                    AND `nlse`.`estado` = 1
                LEFT JOIN `nom_liq_parafiscales` AS `nlp`
                    ON `nlp`.`id_empleado` = `nls`.`id_empleado` 
                    AND `nlp`.`id_nomina` = `nls`.`id_nomina` 
                    AND `nlp`.`estado` = 1
                LEFT JOIN `nom_terceros` AS `nt`
                    ON `nt`.`id_tn` = CASE `tipo_valor`.`tipo`
                        WHEN 1 THEN `nlse`.`id_eps`
                        WHEN 2 THEN `nlse`.`id_afp`
                        WHEN 3 THEN `nlse`.`id_arl`
                        ELSE NULL
                    END
                LEFT JOIN `tb_terceros` AS `tbt`
                    ON `tbt`.`id_tercero_api` = `nt`.`id_tercero_api`
            WHERE 
                `nls`.`id_nomina` = :id_nomina AND `nls`.`estado` = 1
                AND (
                    (`tipo_valor`.`tipo` IN (1, 2, 3) AND `nlse`.`id_empleado` IS NOT NULL)
                    OR (`tipo_valor`.`tipo` IN (4, 5, 6) AND `nlp`.`id_empleado` IS NOT NULL)
                )
            GROUP BY 
                `tipo_valor`.`tipo`,
                CASE `tipo_valor`.`tipo`
                    WHEN 1 THEN `nlse`.`id_eps`
                    WHEN 2 THEN `nlse`.`id_afp`
                    WHEN 3 THEN `nlse`.`id_arl`
                    ELSE 0
                END,
                `tbt`.`nom_tercero`
            ORDER BY 
                `tipo_valor`.`tipo` ASC, `tbt`.`nom_tercero` ASC";

        $stmt = $this->conexion->prepare($sqlSegSocial);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $segSocial = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        // Agrupar por tipo
        $grupos = [];
        foreach ($segSocial as $row) {
            $grupo = $row['grupo'];
            if (!isset($grupos[$grupo])) {
                $grupos[$grupo] = [
                    'orden' => $row['tipo_orden'],
                    'total_devengado' => 0,
                    'total_deducido' => 0,
                    'total_patronal' => 0,
                    'detalles' => []
                ];
            }
            $grupos[$grupo]['total_devengado'] += floatval($row['devengado']);
            $grupos[$grupo]['total_deducido'] += floatval($row['deducido']);
            $grupos[$grupo]['total_patronal'] += floatval($row['patronal']);

            // Solo agregar detalle si hay un tercero específico
            if (!empty($row['concepto']) && $row['id_tercero'] > 0) {
                $grupos[$grupo]['detalles'][] = [
                    'concepto' => $row['concepto'],
                    'devengado' => floatval($row['devengado']),
                    'deducido' => floatval($row['deducido']),
                    'patronal' => floatval($row['patronal'])
                ];
            }
        }

        // 2. Obtener Libranzas agrupadas por tercero (banco/entidad)
        $sqlLibranzas = "SELECT 
                'LIBRANZAS' AS `grupo`,
                `b`.`nom_banco` AS `concepto`,
                0 AS `devengado`,
                SUM(`ll`.`val_mes_lib`) AS `deducido`,
                0 AS `patronal`
            FROM 
                `nom_liq_libranza` AS `ll`
                INNER JOIN `nom_libranzas` AS `lib` ON (`ll`.`id_libranza` = `lib`.`id_libranza`)
                INNER JOIN `tb_bancos` AS `b` ON (`lib`.`id_banco` = `b`.`id_banco`)
            WHERE 
                `ll`.`id_nomina` = :id_nomina AND `ll`.`estado` = 1
            GROUP BY 
                `lib`.`id_banco`, `b`.`nom_banco`
            ORDER BY 
                `b`.`nom_banco` ASC";

        $stmt = $this->conexion->prepare($sqlLibranzas);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $libranzas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if (!empty($libranzas)) {
            $grupos['LIBRANZAS'] = [
                'orden' => 10,
                'total_devengado' => 0,
                'total_deducido' => 0,
                'total_patronal' => 0,
                'detalles' => []
            ];
            foreach ($libranzas as $row) {
                $grupos['LIBRANZAS']['total_deducido'] += floatval($row['deducido']);
                $grupos['LIBRANZAS']['detalles'][] = [
                    'concepto' => $row['concepto'],
                    'devengado' => 0,
                    'deducido' => floatval($row['deducido']),
                    'patronal' => 0
                ];
            }
        }

        // 3. Obtener Embargos agrupados por juzgado
        $sqlEmbargos = "SELECT 
                'EMBARGOS' AS `grupo`,
                `tbt`.`nom_tercero` AS `concepto`,
                0 AS `devengado`,
                SUM(`le`.`val_mes_embargo`) AS `deducido`,
                0 AS `patronal`
            FROM 
                `nom_liq_embargo` AS `le`
                INNER JOIN `nom_embargos` AS `emb` ON (`le`.`id_embargo` = `emb`.`id_embargo`)
                INNER JOIN `nom_terceros` AS `nt` ON (`emb`.`id_juzgado` = `nt`.`id_tn`)
                INNER JOIN `tb_terceros` AS `tbt` ON (`nt`.`id_tercero_api` = `tbt`.`id_tercero_api`)
            WHERE 
                `le`.`id_nomina` = :id_nomina AND `le`.`estado` = 1
            GROUP BY 
                `emb`.`id_juzgado`, `tbt`.`nom_tercero`
            ORDER BY 
                `tbt`.`nom_tercero` ASC";

        $stmt = $this->conexion->prepare($sqlEmbargos);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $embargos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if (!empty($embargos)) {
            $grupos['EMBARGOS'] = [
                'orden' => 11,
                'total_devengado' => 0,
                'total_deducido' => 0,
                'total_patronal' => 0,
                'detalles' => []
            ];
            foreach ($embargos as $row) {
                $grupos['EMBARGOS']['total_deducido'] += floatval($row['deducido']);
                $grupos['EMBARGOS']['detalles'][] = [
                    'concepto' => $row['concepto'],
                    'devengado' => 0,
                    'deducido' => floatval($row['deducido']),
                    'patronal' => 0
                ];
            }
        }

        // 4. Obtener Sindicatos agrupados por sindicato
        $sqlSindicatos = "SELECT 
                'SINDICATOS' AS `grupo`,
                `tbt`.`nom_tercero` AS `concepto`,
                0 AS `devengado`,
                SUM(`ls`.`val_aporte`) AS `deducido`,
                0 AS `patronal`
            FROM 
                `nom_liq_sindicato_aportes` AS `ls`
                INNER JOIN `nom_cuota_sindical` AS `cs` ON (`ls`.`id_cuota_sindical` = `cs`.`id_cuota_sindical`)
                INNER JOIN `nom_terceros` AS `nt` ON (`cs`.`id_sindicato` = `nt`.`id_tn`)
                INNER JOIN `tb_terceros` AS `tbt` ON (`nt`.`id_tercero_api` = `tbt`.`id_tercero_api`)
            WHERE 
                `ls`.`id_nomina` = :id_nomina AND `ls`.`estado` = 1
            GROUP BY 
                `cs`.`id_sindicato`, `tbt`.`nom_tercero`
            ORDER BY 
                `tbt`.`nom_tercero` ASC";

        $stmt = $this->conexion->prepare($sqlSindicatos);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $sindicatos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if (!empty($sindicatos)) {
            $grupos['SINDICATOS'] = [
                'orden' => 12,
                'total_devengado' => 0,
                'total_deducido' => 0,
                'total_patronal' => 0,
                'detalles' => []
            ];
            foreach ($sindicatos as $row) {
                $grupos['SINDICATOS']['total_deducido'] += floatval($row['deducido']);
                $grupos['SINDICATOS']['detalles'][] = [
                    'concepto' => $row['concepto'],
                    'devengado' => 0,
                    'deducido' => floatval($row['deducido']),
                    'patronal' => 0
                ];
            }
        }

        // 5. Obtener Retención en la Fuente
        $sqlRetencion = "SELECT 
                SUM(`val_ret`) AS `deducido`
            FROM 
                `nom_retencion_fte`
            WHERE 
                `id_nomina` = :id_nomina AND `estado` = 1";

        $stmt = $this->conexion->prepare($sqlRetencion);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $retencion = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        $deducidoRet = floatval($retencion['deducido'] ?? 0);
        if (!empty($retencion) && $deducidoRet > 0) {
            $grupos['RETENCION FUENTE UVT P1'] = [
                'orden' => 7,
                'total_devengado' => 0,
                'total_deducido' => $deducidoRet,
                'total_patronal' => 0,
                'detalles' => []
            ];
        }

        // 6. Obtener Otros Descuentos (Cooperativas, etc.)
        $sqlDescuentos = "SELECT 
                `od`.`concepto` AS `concepto`,
                0 AS `devengado`,
                SUM(`ld`.`valor`) AS `deducido`,
                0 AS `patronal`
            FROM 
                `nom_liq_descuento` AS `ld`
                INNER JOIN `nom_otros_descuentos` AS `od` ON (`ld`.`id_dcto` = `od`.`id_dcto`)
            WHERE 
                `ld`.`id_nomina` = :id_nomina AND `ld`.`estado` = 1
            GROUP BY 
                `od`.`id_dcto`, `od`.`concepto`
            ORDER BY 
                `od`.`concepto` ASC";

        $stmt = $this->conexion->prepare($sqlDescuentos);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $descuentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if (!empty($descuentos)) {
            $grupos['OTROS DESCUENTOS'] = [
                'orden' => 13,
                'total_devengado' => 0,
                'total_deducido' => 0,
                'total_patronal' => 0,
                'detalles' => []
            ];
            foreach ($descuentos as $row) {
                $grupos['OTROS DESCUENTOS']['total_deducido'] += floatval($row['deducido']);
                $grupos['OTROS DESCUENTOS']['detalles'][] = [
                    'concepto' => $row['concepto'],
                    'devengado' => 0,
                    'deducido' => floatval($row['deducido']),
                    'patronal' => 0
                ];
            }
        }

        // 7. Devengados por concepto individual (ordenados A-Z)
        $id = (int) $id_nomina;
        $sqlDevengados = "SELECT `concepto`, `devengado` FROM (
                SELECT 'Auxilio de alimentación'      AS `concepto`, IFNULL(SUM(`aux_alim`), 0)                                                              AS `devengado` FROM `nom_liq_dlab_auxt`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Auxilio de transporte',        IFNULL(SUM(`val_liq_auxt`), 0)                                                                        FROM `nom_liq_dlab_auxt`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Bonificación de recreación',   IFNULL(SUM(`val_bon_recrea`), 0)                                                                      FROM `nom_liq_vac`         WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Bonificación Servicios Prestados', IFNULL(SUM(`val_bsp`), 0)                                                                             FROM `nom_liq_bsp`         WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Cesantías',                    IFNULL(SUM(`val_cesantias`), 0)                                                                       FROM `nom_liq_cesantias`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Compensatorios',               IFNULL(SUM(`val_compensa`), 0)                                                                        FROM `nom_liq_compesatorio` WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Gastos de representación',     IFNULL(SUM(`g_representa`), 0)                                                                        FROM `nom_liq_dlab_auxt`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Horas extra',                  IFNULL(SUM(`horas_ext`), 0)                                                                           FROM `nom_liq_dlab_auxt`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Incapacidades',                IFNULL(SUM(`pago_empresa` + `pago_eps` + `pago_arl`), 0)                                              FROM `nom_liq_incap`       WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Indemnización de vacaciones',  IFNULL(SUM(`val_liq`), 0)                                                                             FROM `nom_liq_indemniza_vac` WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Intereses a las cesantías',    IFNULL(SUM(`val_icesantias`), 0)                                                                      FROM `nom_liq_cesantias`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Laborado',                     IFNULL(SUM(`val_liq_dias`), 0)                                                                        FROM `nom_liq_dlab_auxt`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Licencias', IFNULL((SELECT SUM(`val_liq`) FROM `nom_liq_licluto` WHERE `id_nomina` = $id AND `estado` = 1), 0)
                                  + IFNULL((SELECT SUM(`val_liq`) FROM `nom_liq_licmp`   WHERE `id_nomina` = $id AND `estado` = 1), 0)
                UNION ALL
                SELECT 'Otros devengados',            IFNULL(SUM(`valor`), 0)                                                                               FROM `nom_liq_devengado`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Prima de navidad',             IFNULL(SUM(`val_liq_pv`), 0)                                                                          FROM `nom_liq_prima_nav`   WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Prima de servicios',           IFNULL(SUM(`val_liq_ps`), 0)                                                                          FROM `nom_liq_prima`       WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Prima de vacaciones',          IFNULL(SUM(`val_prima_vac`), 0)                                                                       FROM `nom_liq_vac`         WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Vacaciones',                   IFNULL(SUM(`val_liq`), 0)                                                                             FROM `nom_liq_vac`         WHERE `id_nomina` = $id AND `estado` = 1
                UNION ALL
                SELECT 'Viáticos',                     IFNULL(SUM(`valor`), 0)                                                                               FROM `nom_liq_viaticos`    WHERE `id_nomina` = $id AND `estado` = 1
            ) AS `devengados_all`
            ORDER BY `concepto` ASC";

        $stmt = $this->conexion->prepare($sqlDevengados);
        $stmt->execute();
        $devengados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        // Construir filas de devengado (van primero en el resultado final)
        $filasDevengados = [];
        foreach ($devengados as $dev) {
            $filasDevengados[] = [
                'concepto' => $dev['concepto'],
                'devengado' => floatval($dev['devengado']),
                'deducido' => 0,
                'patronal' => 0,
                'es_grupo' => false
            ];
        }

        // Convertir grupos a array final ordenado
        uasort($grupos, function ($a, $b) {
            return $a['orden'] <=> $b['orden'];
        });

        // Construir el array de resultado final: primero devengados, luego grupos
        $consolidado = array_merge($filasDevengados, $consolidado);

        foreach ($grupos as $nombreGrupo => $grupo) {
            // Agregar fila del grupo (totales)
            $consolidado[] = [
                'concepto' => $nombreGrupo,
                'devengado' => $grupo['total_devengado'],
                'deducido' => $grupo['total_deducido'],
                'patronal' => $grupo['total_patronal'],
                'es_grupo' => true
            ];

            // Agregar detalles del grupo
            foreach ($grupo['detalles'] as $detalle) {
                $consolidado[] = [
                    'concepto' => '- ' . $detalle['concepto'],
                    'devengado' => $detalle['devengado'],
                    'deducido' => $detalle['deducido'],
                    'patronal' => $detalle['patronal'],
                    'es_grupo' => false
                ];
            }
        }

        return $consolidado;
    }

    /**
     * Obtiene el detalle discriminado de horas extras para un empleado en una nómina
     * @param int $id_empleado ID del empleado
     * @param int $id_nomina ID de la nómina
     * @return array Detalle de horas extras con tipo, cantidad y valor
     */
    public function getDetalleHorasExtras($id_empleado, $id_nomina)
    {
        $sql = "SELECT
                    `nom_tipo_horaex`.`desc_he` AS `tipo`,
                    SUM(`nom_horas_ex_trab`.`cantidad_he`) AS `cantidad`,
                    SUM(`nom_liq_horex`.`val_liq`) AS `valor`
                FROM `nom_liq_horex`
                    INNER JOIN `nom_horas_ex_trab`
                        ON (`nom_liq_horex`.`id_he_lab` = `nom_horas_ex_trab`.`id_he_trab`)
                    INNER JOIN `nom_tipo_horaex`
                        ON (`nom_horas_ex_trab`.`id_he` = `nom_tipo_horaex`.`id_he`)
                WHERE `nom_liq_horex`.`id_nomina` = :id_nomina
                    AND `nom_horas_ex_trab`.`id_empleado` = :id_empleado
                    AND `nom_liq_horex`.`estado` = 1
                GROUP BY `nom_tipo_horaex`.`id_he`, `nom_tipo_horaex`.`desc_he`
                ORDER BY `nom_tipo_horaex`.`desc_he` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->bindValue(':id_empleado', $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene el detalle discriminado de libranzas para un empleado en una nómina
     * @param int $id_empleado ID del empleado
     * @param int $id_nomina ID de la nómina
     * @return array Detalle de libranzas con entidad y valor
     */
    public function getDetalleLibranzas($id_empleado, $id_nomina)
    {
        $sql = "SELECT
                   `tb_bancos`.`nom_banco` AS `entidad`,
                    SUM(`nom_liq_libranza`.`val_mes_lib`) AS `valor`
                FROM `nom_liq_libranza`
                    INNER JOIN `nom_libranzas`
                        ON (`nom_liq_libranza`.`id_libranza` = `nom_libranzas`.`id_libranza`)
                    INNER JOIN `tb_bancos`
                        ON (`tb_bancos`.`id_banco` = `nom_libranzas`.`id_banco`)
                WHERE `nom_liq_libranza`.`id_nomina` = :id_nomina
                    AND `nom_libranzas`.`id_empleado` = :id_empleado
                    AND `nom_liq_libranza`.`estado` = 1
                GROUP BY `nom_libranzas`.`id_libranza`, `tb_bancos`.`nom_banco`
                ORDER BY `nom_libranzas`.`descripcion_lib` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->bindValue(':id_empleado', $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene el detalle discriminado de embargos para un empleado en una nómina
     * @param int $id_empleado ID del empleado
     * @param int $id_nomina ID de la nómina
     * @return array Detalle de embargos con descripción y valor
     */
    public function getDetalleEmbargos($id_empleado, $id_nomina)
    {
        $sql = "SELECT
                    `tb_terceros`.`nom_tercero` AS `descripcion`,
                    SUM(`nom_liq_embargo`.`val_mes_embargo`) AS `valor`
                FROM `nom_liq_embargo`
                    INNER JOIN `nom_embargos`
                        ON (`nom_liq_embargo`.`id_embargo` = `nom_embargos`.`id_embargo`)
                    INNER JOIN `nom_tipo_embargo`
                        ON (`nom_embargos`.`tipo_embargo` = `nom_tipo_embargo`.`id_tipo_emb`)
                    INNER JOIN `nom_terceros`
                        ON (`nom_embargos`.`id_juzgado` = `nom_terceros`.`id_tn`)
                    LEFT JOIN `tb_terceros`
                        ON (`nom_terceros`.`id_tercero_api` = `tb_terceros`.`id_tercero_api`)
                WHERE `nom_liq_embargo`.`id_nomina` = :id_nomina
                    AND `nom_embargos`.`id_empleado` = :id_empleado
                    AND `nom_liq_embargo`.`estado` = 1
                GROUP BY `nom_tipo_embargo`.`id_tipo_emb`, `nom_tipo_embargo`.`tipo`
                ORDER BY `tb_terceros`.`nom_tercero` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->bindValue(':id_empleado', $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene el detalle discriminado de aportes sindicales para un empleado en una nómina
     * @param int $id_empleado ID del empleado
     * @param int $id_nomina ID de la nómina
     * @return array Detalle de aportes sindicales con sindicato y valor
     */
    public function getDetalleSindicatos($id_empleado, $id_nomina)
    {
        $sql = "SELECT
                    `tb_terceros`.`nom_tercero` AS `sindicato`,
                    SUM(`nom_liq_sindicato_aportes`.`val_aporte`) AS `valor`
                FROM `nom_liq_sindicato_aportes`
                    INNER JOIN `nom_cuota_sindical`
                        ON (`nom_liq_sindicato_aportes`.`id_cuota_sindical` = `nom_cuota_sindical`.`id_cuota_sindical`)
                    INNER JOIN `nom_terceros`
                        ON (`nom_cuota_sindical`.`id_sindicato` = `nom_terceros`.`id_tn`)
                    LEFT JOIN `tb_terceros`
                        ON (`nom_terceros`.`id_tercero_api` = `tb_terceros`.`id_tercero_api`)
                WHERE `nom_liq_sindicato_aportes`.`id_nomina` = :id_nomina
                    AND `nom_cuota_sindical`.`id_empleado` = :id_empleado
                    AND `nom_liq_sindicato_aportes`.`estado` = 1
                GROUP BY `nom_terceros`.`id_tn`, `tb_terceros`.`nom_tercero`
                ORDER BY `tb_terceros`.`nom_tercero` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->bindValue(':id_empleado', $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene el detalle discriminado de otros descuentos para un empleado en una nómina
     * @param int $id_empleado ID del empleado
     * @param int $id_nomina ID de la nómina
     * @return array Detalle de otros descuentos con tipo y valor
     */
    public function getDetalleOtrosDescuentos($id_empleado, $id_nomina)
    {
        $sql = "SELECT
                    `nom_tipo_descuentos`.`descripcion` AS `tipo`,
                    `nom_otros_descuentos`.`concepto`,
                    SUM(`nom_liq_descuento`.`valor`) AS `valor`
                FROM `nom_liq_descuento`
                    INNER JOIN `nom_otros_descuentos`
                        ON (`nom_liq_descuento`.`id_dcto` = `nom_otros_descuentos`.`id_dcto`)
                    INNER JOIN `nom_tipo_descuentos`
                        ON (`nom_otros_descuentos`.`id_tipo_dcto` = `nom_tipo_descuentos`.`id_tipo`)
                WHERE `nom_liq_descuento`.`id_nomina` = :id_nomina
                    AND `nom_otros_descuentos`.`id_empleado` = :id_empleado
                    AND `nom_liq_descuento`.`estado` = 1
                GROUP BY `nom_otros_descuentos`.`id_dcto`, `nom_tipo_descuentos`.`descripcion`, `nom_otros_descuentos`.`concepto`
                ORDER BY `nom_tipo_descuentos`.`descripcion` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->bindValue(':id_empleado', $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }
    /**
     * Obtiene el detalle discriminado de viáticos para un empleado en una nómina
     * @param int $id_empleado ID del empleado
     * @param int $id_nomina ID de la nómina
     * @return array Detalle de viáticos con resolución, destino y valor
     */
    public function getDetalleViaticos($id_empleado, $id_nomina)
    {
        $sql = "SELECT
                    `nv`.`no_resolucion` AS `resolucion`,
                    `nv`.`destino`,
                    `nlv`.`valor`
                FROM `nom_liq_viaticos` AS `nlv`
                INNER JOIN `nom_viaticos` AS `nv` ON (`nlv`.`id_viatico` = `nv`.`id_viatico`)
                WHERE `nlv`.`id_nomina` = :id_nomina
                    AND `nlv`.`estado` = 1
                    AND `nv`.`id_empleado` = :id_empleado";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->bindValue(':id_empleado', $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }

    public function getDatosReporteOtrosDevengados($id_nomina)
    {
        $sql = "SELECT
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    IFNULL(`l`.`dias_liq`, 0) AS `dias`,
                    `ntd`.`descripcion` AS `tipo_devengado`,
                    `nod`.`concepto` AS `descripcion`,
                    `nld`.`valor` AS `valor`
                FROM `nom_liq_devengado` AS `nld`
                    INNER JOIN `nom_otros_devengados` AS `nod`
                        ON (`nld`.`id_devengado` = `nod`.`id_devengado`)
                    INNER JOIN `nom_tipo_devengado` AS `ntd`
                        ON (`nod`.`id_tipo` = `ntd`.`id_tipo`)
                    INNER JOIN `nom_empleado` AS `e`
                        ON (`nod`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `nom_liq_dlab_auxt` AS `l`
                        ON (`e`.`id_empleado` = `l`.`id_empleado` AND `l`.`id_nomina` = :id_nomina AND `l`.`estado` = 1)
                WHERE `nld`.`id_nomina` = :id_nomina
                    AND `nld`.`estado` = 1
                ORDER BY `e`.`apellido1` ASC, `e`.`apellido2` ASC, `e`.`nombre1` ASC, `ntd`.`descripcion` ASC, `nod`.`concepto` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los aportes de seguridad social y parafiscales distribuidos por los centros de costo de los empleados
     * 
     * @param int $id_nomina ID de la nómina
     * @return array
     */
    public function getAporteSocialCcosto($id_nomina)
    {
        $sql = "SELECT
                    IF(`nca`.`tipo_cargo` = 1,'admin','oper') AS `cargo`,
                    IFNULL(`cce`.`id_ccosto`, 21) AS `id_ccosto`,
                    CASE `tipo_valor`.`tipo`
                    WHEN 1 THEN 'eps'
                        WHEN 2 THEN 'afp'
                        WHEN 3 THEN 'arl'
                        WHEN 4 THEN 'sena'
                        WHEN 5 THEN 'icbf'
                        WHEN 6 THEN 'caja'
                        ELSE 'otro'
                    END AS `tipo`,
                    CASE `tipo_valor`.`tipo`
                        WHEN 1 THEN `nlse`.`id_eps`
                        WHEN 2 THEN `nlse`.`id_afp`
                        WHEN 3 THEN `nlse`.`id_arl`
                        ELSE 1
                    END AS `id`,
                    SUM((CASE `tipo_valor`.`tipo`
                            WHEN 1 THEN `nlse`.`aporte_salud_empresa`
                            WHEN 2 THEN `nlse`.`aporte_pension_empresa`
                            WHEN 3 THEN `nlse`.`aporte_rieslab`
                            WHEN 4 THEN `nlp`.`val_sena`
                            WHEN 5 THEN `nlp`.`val_icbf`
                            WHEN 6 THEN `nlp`.`val_comfam`
                        END) / IFNULL(`cce`.`cant_ccosto`, 1)) AS `valor`,
                    SUM((CASE `tipo_valor`.`tipo`
                            WHEN 1 THEN `nlse`.`aporte_salud_emp`
                            WHEN 2 THEN `nlse`.`aporte_pension_emp` + IFNULL(`nlse`.`aporte_solidaridad_pensional`, 0)
                            ELSE 0
                        END) / IFNULL(`cce`.`cant_ccosto`, 1)) AS `valor_emp`
                FROM 
                    `nom_liq_salario` AS `nls`
                    INNER JOIN `nom_contratos_empleados` AS `nce`
                        ON `nce`.`id_contrato_emp` = `nls`.`id_contrato`
                    INNER JOIN `nom_cargo_empleado` AS `nca`
                        ON `nca`.`id_cargo` = COALESCE(`nls`.`id_cargo`, `nce`.`id_cargo`)
                    LEFT JOIN (
                        SELECT t1.id_empleado, t1.id_ccosto, t2.cant_ccosto
                        FROM `nom_ccosto_empleado` t1
                        INNER JOIN (
                            SELECT id_empleado, COUNT(id_ccosto) AS cant_ccosto
                            FROM `nom_ccosto_empleado`
                            GROUP BY id_empleado
                        ) t2 ON t1.id_empleado = t2.id_empleado
                    ) AS `cce`
                        ON `cce`.`id_empleado` = `nls`.`id_empleado`
                    LEFT JOIN `nom_liq_segsocial_empdo` AS `nlse`
                        ON `nlse`.`id_empleado` = `nls`.`id_empleado` AND `nlse`.`id_nomina` = `nls`.`id_nomina` AND `nlse`.`estado` = 1
                    LEFT JOIN `nom_liq_parafiscales` AS `nlp`
                        ON `nlp`.`id_empleado` = `nls`.`id_empleado` AND `nlp`.`id_nomina` = `nls`.`id_nomina` AND `nlp`.`estado` = 1
                    CROSS JOIN (
                        SELECT 1 AS `tipo` UNION ALL SELECT 2 UNION ALL SELECT 3 
                        UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
                    ) AS `tipo_valor`
                WHERE 
                    `nls`.`id_nomina` = :id_nomina AND `nls`.`estado` = 1
                    AND ((`tipo_valor`.`tipo` IN (1, 2, 3) AND `nlse`.`id_empleado` IS NOT NULL)
                        OR (`tipo_valor`.`tipo` IN (4, 5, 6) AND `nlp`.`id_empleado` IS NOT NULL))
                GROUP BY 
                    `tipo_valor`.`tipo`, `nca`.`tipo_cargo`, IFNULL(`cce`.`id_ccosto`, 21),
                    CASE `tipo_valor`.`tipo`
                        WHEN 1 THEN `nlse`.`id_eps`
                        WHEN 2 THEN `nlse`.`id_afp`
                        WHEN 3 THEN `nlse`.`id_arl`
                        ELSE 1
                    END
                ORDER BY IFNULL(`cce`.`id_ccosto`, 21) ASC, `nca`.`tipo_cargo` ASC, `tipo_valor`.`tipo` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }

    public function getDetalleOtrosDevengados($id_empleado, $id_nomina)
    {
        $sql = "SELECT
                    `ntd`.`descripcion` AS `tipo`,
                    `nod`.`concepto`,
                    `nld`.`valor`
                FROM `nom_liq_devengado` AS `nld`
                INNER JOIN `nom_otros_devengados` AS `nod`
                    ON (`nld`.`id_devengado` = `nod`.`id_devengado`)
                INNER JOIN `nom_tipo_devengado` AS `ntd`
                    ON (`nod`.`id_tipo` = `ntd`.`id_tipo`)
                WHERE `nld`.`id_nomina` = :id_nomina
                    AND `nld`.`estado` = 1
                    AND `nod`.`id_empleado` = :id_empleado
                ORDER BY `ntd`.`descripcion` ASC, `nod`.`concepto` ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->bindValue(':id_empleado', $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);
        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los descuentos y retenciones pendientes para una nómina retroactiva (tipo 'RA')
     * 
     * @param int $id_nomina ID de la nómina
     * @return array Datos detallados por empleado y concepto
     */
    public function getDatosDescuentosPendientesRetroactivo($id_nomina)
    {
        $sql = "SELECT 
                    `r`.`id_empleado`,
                    `e`.`no_documento` AS `documento`,
                    CONCAT_WS(' ', `e`.`nombre1`, `e`.`nombre2`, `e`.`apellido1`, `e`.`apellido2`) AS `nombre`,
                    IFNULL(`s`.`nom_sede`, 'SIN SEDE') AS `sede`,
                    COALESCE(`cargo`.`descripcion_carg`, `cg_alt`.`descripcion_carg`, 'SIN CARGO') AS `cargo`,
                    `r`.`id_concepto`,
                    IFNULL(MAX(`cl`.`concepto`), '') AS `nom_concepto_base`,
                    SUM(`r`.`valor_inicial`) AS `valor_total`,
                    SUM(`r`.`valor_con_incremento`) AS `valor_pendiente`,
                    SUM(`r`.`valor_inicial` - `r`.`valor_con_incremento`) AS `valor_descontado`
                FROM `nom_retroctivo_detalles` AS `r`
                    INNER JOIN `nom_empleado` AS `e` ON (`r`.`id_empleado` = `e`.`id_empleado`)
                    LEFT JOIN `tb_sedes` AS `s` ON (`e`.`sede_emp` = `s`.`id_sede`)
                    LEFT JOIN (
                        SELECT `s2`.`id_empleado`, MAX(`cg`.`descripcion_carg`) AS `descripcion_carg`
                        FROM `nom_liq_salario` AS `s2`
                        INNER JOIN `nom_contratos_empleados` AS `ce` ON (`s2`.`id_contrato` = `ce`.`id_contrato_emp`)
                        LEFT JOIN `nom_cargo_empleado` AS `cg` ON (COALESCE(`s2`.`id_cargo`, `ce`.`id_cargo`) = `cg`.`id_cargo`)
                        WHERE `s2`.`id_nomina` = :id_nomina AND `s2`.`estado` = 1
                        GROUP BY `s2`.`id_empleado`
                    ) AS `cargo` ON (`e`.`id_empleado` = `cargo`.`id_empleado`)
                    LEFT JOIN `nom_contratos_empleados` AS `ce_alt` ON (`ce_alt`.`id_contrato_emp` = (
                        SELECT MAX(`ce2`.`id_contrato_emp`) FROM `nom_contratos_empleados` `ce2` WHERE `ce2`.`id_empleado` = `e`.`id_empleado`
                    ))
                    LEFT JOIN `nom_cargo_empleado` AS `cg_alt` ON (`ce_alt`.`id_cargo` = `cg_alt`.`id_cargo`)
                    LEFT JOIN `nom_conceptos_liquidacion` AS `cl` ON (`r`.`id_concepto` = `cl`.`id_concepto`)
                WHERE `r`.`id_nomina` = :id_nomina 
                    AND `r`.`bandera` = 1
                    AND `r`.`valor_con_incremento` > 0
                GROUP BY 
                    `r`.`id_empleado`, 
                    `e`.`no_documento`, 
                    `e`.`nombre1`, 
                    `e`.`nombre2`, 
                    `e`.`apellido1`, 
                    `e`.`apellido2`, 
                    `s`.`nom_sede`, 
                    `cargo`.`descripcion_carg`, 
                    `cg_alt`.`descripcion_carg`,
                    `r`.`id_concepto`
                ORDER BY 
                    `s`.`nom_sede` ASC, 
                    `e`.`apellido1` ASC, 
                    `e`.`apellido2` ASC, 
                    `e`.`nombre1` ASC, 
                    `r`.`id_concepto` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Retorna el nombre formateado para un concepto pendiente de retroactivo
     *
     * @param int $id_concepto
     * @param string $nom_concepto_base
     * @return string
     */
    public static function getNombreConceptoPendiente($id_concepto, $nom_concepto_base = '')
    {
        switch (intval($id_concepto)) {
            case 19:
                return 'Retención en la Fuente (Pendiente)';
            case 2:
                return 'Reintegro Auxilio de Transporte (Pendiente)';
            case 3:
                return 'Reintegro Auxilio de Alimentación (Pendiente)';
            case 5:
                return 'Reintegro Exceso BSP (Pendiente)';
            default:
                if (!empty($nom_concepto_base)) {
                    return mb_convert_case(trim($nom_concepto_base), MB_CASE_TITLE, 'UTF-8') . ' (Pendiente)';
                }
                return 'Descuento Pendiente (C-' . $id_concepto . ')';
        }
    }

    /**
     * Obtiene los descuentos pendientes de un empleado específico en una nómina retroactiva
     *
     * @param int $id_empleado
     * @param int $id_nomina
     * @return array
     */
    public function getDescuentosPendientesEmpleado($id_empleado, $id_nomina)
    {
        $sql = "SELECT 
                    `r`.`id_concepto`,
                    IFNULL(MAX(`cl`.`concepto`), '') AS `nom_concepto_base`,
                    SUM(`r`.`valor_inicial`) AS `valor_total`,
                    SUM(`r`.`valor_con_incremento`) AS `valor_pendiente`,
                    SUM(`r`.`valor_inicial` - `r`.`valor_con_incremento`) AS `valor_descontado`
                FROM `nom_retroctivo_detalles` AS `r`
                    LEFT JOIN `nom_conceptos_liquidacion` AS `cl` ON (`r`.`id_concepto` = `cl`.`id_concepto`)
                WHERE `r`.`id_nomina` = :id_nomina 
                    AND `r`.`id_empleado` = :id_empleado
                    AND `r`.`bandera` = 1
                    AND `r`.`valor_con_incremento` > 0
                GROUP BY `r`.`id_concepto`
                ORDER BY `r`.`id_concepto` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->bindValue(':id_empleado', $id_empleado, PDO::PARAM_INT);
        $stmt->execute();
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        return !empty($datos) ? $datos : [];
    }

    /**
     * Obtiene los descuentos pendientes agrupados por id_empleado para una nómina retroactiva
     *
     * @param int $id_nomina
     * @return array [ id_empleado => [ [id_concepto, nom_concepto_base, valor_total, valor_pendiente, valor_descontado], ... ] ]
     */
    public function getDescuentosPendientesAgrupadosPorNomina($id_nomina)
    {
        $sql = "SELECT 
                    `r`.`id_empleado`,
                    `r`.`id_concepto`,
                    IFNULL(MAX(`cl`.`concepto`), '') AS `nom_concepto_base`,
                    SUM(`r`.`valor_inicial`) AS `valor_total`,
                    SUM(`r`.`valor_con_incremento`) AS `valor_pendiente`,
                    SUM(`r`.`valor_inicial` - `r`.`valor_con_incremento`) AS `valor_descontado`
                FROM `nom_retroctivo_detalles` AS `r`
                    LEFT JOIN `nom_conceptos_liquidacion` AS `cl` ON (`r`.`id_concepto` = `cl`.`id_concepto`)
                WHERE `r`.`id_nomina` = :id_nomina 
                    AND `r`.`bandera` = 1
                    AND `r`.`valor_con_incremento` > 0
                GROUP BY `r`.`id_empleado`, `r`.`id_concepto`
                ORDER BY `r`.`id_empleado` ASC, `r`.`id_concepto` ASC";

        $stmt = $this->conexion->prepare($sql);
        $stmt->bindValue(':id_nomina', $id_nomina, PDO::PARAM_INT);
        $stmt->execute();
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        unset($stmt);

        $agrupados = [];
        if (!empty($filas)) {
            foreach ($filas as $f) {
                $idEmp = (int) $f['id_empleado'];
                if (!isset($agrupados[$idEmp])) {
                    $agrupados[$idEmp] = [];
                }
                $agrupados[$idEmp][] = $f;
            }
        }

        return $agrupados;
    }
}
