SET NAMES utf8mb4;

-- Da el acceso a Contratacion (5305), Ejecucion (5306) y Postcontratacion (5307) a quien ya usa el modulo.
-- Paso 1: el rol del modulo (seg_rol.id_rol). En desarrollo es 35 (CONTRATACION); cambiarlo en cada ambiente. Con 0 no asigna al rol.
-- Paso 2: a cada usuario que ya tiene 5302 se le copian sus mismos permisos de 5302 para 5305, 5306 y 5307.
-- Se puede ejecutar varias veces: no duplica.

SET @id_rol := 35;

INSERT INTO `seg_rol_permisos` (`id_rol`, `id_opcion`, `per_consultar`, `per_adicionar`, `per_modificar`, `per_eliminar`, `per_anular`, `per_imprimir`)
SELECT @id_rol, `o`.`id_opcion`, 1, 1, 1, NULL, 1, 1
FROM `seg_opciones` AS `o`
WHERE @id_rol > 0
  AND `o`.`id_opcion` IN (5305, 5306, 5307)
  AND NOT EXISTS (
    SELECT 1 FROM `seg_rol_permisos` AS `p`
    WHERE `p`.`id_rol` = @id_rol AND `p`.`id_opcion` = `o`.`id_opcion`
  );

INSERT INTO `seg_rol_usuario` (`id_usuario`, `id_opcion`, `per_consultar`, `per_adicionar`, `per_modificar`, `per_eliminar`, `per_anular`, `per_imprimir`)
SELECT `u`.`id_usuario`, `o`.`id_opcion`, `u`.`per_consultar`, `u`.`per_adicionar`, `u`.`per_modificar`, `u`.`per_eliminar`, `u`.`per_anular`, `u`.`per_imprimir`
FROM `seg_rol_usuario` AS `u`
INNER JOIN `seg_opciones` AS `o` ON `o`.`id_opcion` IN (5305, 5306, 5307)
WHERE `u`.`id_opcion` = 5302
  AND NOT EXISTS (
    SELECT 1 FROM `seg_rol_usuario` AS `x`
    WHERE `x`.`id_usuario` = `u`.`id_usuario` AND `x`.`id_opcion` = `o`.`id_opcion`
  );

-- Verificacion
-- SELECT * FROM `seg_rol_permisos` WHERE `id_rol` = @id_rol AND `id_opcion` IN (5305, 5306, 5307);
-- SELECT * FROM `seg_rol_usuario` WHERE `id_opcion` IN (5305, 5306, 5307);
