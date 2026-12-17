SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
INSERT INTO `ctt_documentos_contratacion_configuracion` (`id_fase`, `orden`, `nombre`, `responsable`, `caracter`, `descripcion`, `estado`, `id_user_reg`)
SELECT f.`id`, n.`orden`, n.`nombre`, 'Jurídica', NULL, n.`descripcion`, 1, 1
FROM `ctt_fases_contratacion_configuracion` f
    INNER JOIN (
        SELECT 10 AS `orden`, 'Minuta de Prórroga' AS `nombre`, 'Minuta de la prórroga del plazo de ejecución del contrato.' AS `descripcion`
        UNION ALL SELECT 11, 'Minuta de Adición', 'Minuta de la adición presupuestal del contrato.'
        UNION ALL SELECT 12, 'Minuta de Otrosí (Prórroga y Adición)', 'Minuta del otrosí que prorroga el plazo y adiciona el valor del contrato.'
    ) n
WHERE f.`codigo` = 'IV'
  AND NOT EXISTS (SELECT 1 FROM `ctt_documentos_contratacion_configuracion` d WHERE d.`id_fase` = f.`id` AND d.`nombre` = n.`nombre`);

INSERT INTO `ctt_contractual_tipos_novedad_contratacion` (`codigo`, `nombre`, `descripcion`, `pide_prorroga`, `pide_adicion`, `id_documento`, `orden`, `id_user_reg`)
SELECT t.`codigo`, t.`nombre`, t.`descripcion`, t.`prorroga`, t.`adicion`, d.`id`, t.`orden`, 1
FROM (
    SELECT 'TN-001' AS `codigo`, 'Prórroga de tiempo' AS `nombre`, 'Amplía el plazo de ejecución del contrato.' AS `descripcion`, 1 AS `prorroga`, 0 AS `adicion`, 'Minuta de Prórroga' AS `documento`, 1 AS `orden`
    UNION ALL SELECT 'TN-002', 'Adición presupuestal', 'Aumenta el valor del contrato.', 0, 1, 'Minuta de Adición', 2
    UNION ALL SELECT 'TN-003', 'Otrosí de prórroga y adición', 'Prorroga el plazo y adiciona el valor en una misma modificación.', 1, 1, 'Minuta de Otrosí (Prórroga y Adición)', 3
) t
    INNER JOIN `ctt_fases_contratacion_configuracion` f ON (f.`codigo` = 'IV')
    INNER JOIN `ctt_documentos_contratacion_configuracion` d ON (d.`id_fase` = f.`id` AND d.`nombre` = t.`documento`)
WHERE NOT EXISTS (SELECT 1 FROM `ctt_contractual_tipos_novedad_contratacion` x WHERE x.`nombre` = t.`nombre` OR x.`id_documento` = d.`id`);

INSERT INTO `ctt_variables_contratacion_configuracion` (`tag`, `descripcion`, `id_categoria`, `origen`, `ambito`, `estado`, `id_user_reg`)
SELECT v.`tag`, v.`descripcion`, c.`id`, 'MANUAL', 'CONTRATO', 1, 1
FROM (
    SELECT 'NUMERO_NOVEDAD' AS `tag`, 'Número consecutivo de la novedad del contrato' AS `descripcion`
    UNION ALL SELECT 'CODIGO_NOVEDAD', 'Código de la novedad (NOV-contrato-consecutivo)'
    UNION ALL SELECT 'TIPO_NOVEDAD', 'Tipo de modificación del contrato'
    UNION ALL SELECT 'PRORROGA_MESES', 'Meses de prórroga de la novedad'
    UNION ALL SELECT 'PRORROGA_MESES_LETRAS', 'Meses de prórroga en letras'
    UNION ALL SELECT 'VALOR_ADICIONAL', 'Valor adicional de la novedad en pesos'
    UNION ALL SELECT 'VALOR_ADICIONAL_LETRAS', 'Valor adicional de la novedad en letras'
    UNION ALL SELECT 'JUSTIFICACION_NOVEDAD', 'Justificación técnica de la novedad'
    UNION ALL SELECT 'FECHA_NOVEDAD', 'Fecha de radicación de la novedad, en letras'
) v
    INNER JOIN `ctt_categorias_variables_contratacion_configuracion` c ON (c.`nombre` = 'Contrato')
WHERE NOT EXISTS (SELECT 1 FROM `ctt_variables_contratacion_configuracion` x WHERE x.`tag` = v.`tag`);

INSERT INTO `ctt_contractual_tipos_novedad_contratacion` (`codigo`, `nombre`, `descripcion`, `clase`, `pide_prorroga`, `pide_adicion`, `id_documento`, `orden`, `id_user_reg`)
SELECT t.`codigo`, t.`nombre`, t.`descripcion`, t.`clase`, 0, 0, d.`id`, t.`orden`, 1
FROM (
    SELECT 'TN-004' AS `codigo`, 'Informe de Supervisión' AS `nombre`, 'Informe periódico del supervisor sobre el avance del contrato' AS `descripcion`, 'INFORME' AS `clase`, 4 AS `orden`, 'Informe de supervisión' AS `documento`
    UNION ALL SELECT 'TN-005', 'Suspensión', 'Suspende temporalmente la ejecución del contrato.', 'SUSPENSION', 5, 'Minuta de Suspensión'
    UNION ALL SELECT 'TN-006', 'Reinicio', 'Reinicia la ejecución tras una suspensión.', 'REINICIO', 6, 'Minuta de Reinicio'
    UNION ALL SELECT 'TN-007', 'Cesión', 'Cede el contrato a un tercero.', 'CESION', 7, 'Minuta de Cesión'
    UNION ALL SELECT 'TN-008', 'Terminación', 'Da por terminado el contrato.', 'TERMINACION', 8, 'Minuta de Terminación'
    UNION ALL SELECT 'TN-009', 'Liquidación', 'Liquida el contrato y cierra el balance.', 'LIQUIDACION', 9, 'Minuta de Liquidación'
) t
    INNER JOIN `ctt_documentos_contratacion_configuracion` d ON d.`nombre` = t.`documento`
WHERE NOT EXISTS (SELECT 1 FROM `ctt_contractual_tipos_novedad_contratacion` x WHERE x.`codigo` = t.`codigo`);
SET FOREIGN_KEY_CHECKS = 1;
