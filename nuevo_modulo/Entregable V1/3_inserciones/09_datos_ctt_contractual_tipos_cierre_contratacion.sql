SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
INSERT INTO `ctt_contractual_tipos_cierre_contratacion` (`clase`, `codigo`, `nombre`, `orden`, `id_user_reg`)
SELECT t.`clase`, t.`codigo`, t.`nombre`, t.`orden`, 1
FROM (
    SELECT 'TERMINACION' AS `clase`, 'MUTUO_ACUERDO' AS `codigo`, 'Mutuo acuerdo' AS `nombre`, 1 AS `orden`
    UNION ALL SELECT 'TERMINACION', 'UNILATERAL', 'Unilateral', 2
    UNION ALL SELECT 'TERMINACION', 'CUMPLIMIENTO', 'Cumplimiento del objeto', 3
    UNION ALL SELECT 'TERMINACION', 'INCUMPLIMIENTO', 'Incumplimiento', 4
    UNION ALL SELECT 'LIQUIDACION', 'MUTUO_ACUERDO', 'Bilateral (mutuo acuerdo)', 1
    UNION ALL SELECT 'LIQUIDACION', 'UNILATERAL', 'Unilateral', 2
) t
WHERE NOT EXISTS (SELECT 1 FROM `ctt_contractual_tipos_cierre_contratacion` x WHERE x.`clase` = t.`clase` AND x.`codigo` = t.`codigo`);
SET FOREIGN_KEY_CHECKS = 1;
