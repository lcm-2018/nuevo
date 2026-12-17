SET NAMES utf8mb4;

-- Asigna a UN rol las opciones del modulo Contratacion en seg_rol_permisos.
-- Alternativa: hacerlo desde la pantalla de Roles del sistema.
-- Paso 1: poner el id del rol (tabla seg_rol). Con 0 no hace nada (0 es NINGUNO).
-- Paso 2: ajustar los permisos (1 = si, NULL = no).
--   consultar: ver la pantalla y los datos        adicionar: crear
--   modificar: editar, cargar archivos, cambiar estados   eliminar: no se usa en el modulo
--   anular: anular expedientes y cargas, liberar una reserva de edicion
--   imprimir: no se usa en el modulo
-- Opciones: 5301 configuracion, 5302 expedientes (precontratacion), 5305 contratacion,
--           5306 ejecucion y 5307 postcontratacion (esta ultima aun sin pantallas).

SET @id_rol := 0;

SET @consultar := 1;
SET @adicionar := 1;
SET @modificar := 1;
SET @eliminar := NULL;
SET @anular := 1;
SET @imprimir := 1;

INSERT INTO `seg_rol_permisos` (`id_rol`, `id_opcion`, `per_consultar`, `per_adicionar`, `per_modificar`, `per_eliminar`, `per_anular`, `per_imprimir`)
SELECT @id_rol, `o`.`id_opcion`, @consultar, @adicionar, @modificar, @eliminar, @anular, @imprimir
FROM `seg_opciones` AS `o`
WHERE @id_rol > 0
  AND `o`.`id_opcion` IN (5301, 5302, 5305, 5306, 5307)
  AND NOT EXISTS (
    SELECT 1 FROM `seg_rol_permisos` AS `p`
    WHERE `p`.`id_rol` = @id_rol AND `p`.`id_opcion` = `o`.`id_opcion`
  );

-- Verificacion
-- SELECT * FROM `seg_rol_permisos` WHERE `id_rol` = @id_rol AND `id_opcion` IN (5301, 5302, 5305, 5306, 5307);
