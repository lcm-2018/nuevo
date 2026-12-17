SET NAMES utf8mb4;

-- El sistema lee los permisos efectivos de cada usuario en seg_rol_usuario, no en seg_rol_permisos.
-- Este script copia a UN usuario los permisos de un rol para las opciones del modulo Contratacion.
-- Alternativa: volver a asignar el rol al usuario desde la pantalla de usuarios.
-- Paso 1: poner el id del usuario (seg_usuarios_sistema.id_usuario) y el id del rol de donde copiar.
-- Con 0 no hace nada. El usuario con rol administrador (1) no lo necesita: siempre tiene acceso.

SET @id_usuario := 0;
SET @id_rol := 0;

INSERT INTO `seg_rol_usuario` (`id_usuario`, `id_opcion`, `per_consultar`, `per_adicionar`, `per_modificar`, `per_eliminar`, `per_anular`, `per_imprimir`)
SELECT @id_usuario, `p`.`id_opcion`, `p`.`per_consultar`, `p`.`per_adicionar`, `p`.`per_modificar`, `p`.`per_eliminar`, `p`.`per_anular`, `p`.`per_imprimir`
FROM `seg_rol_permisos` AS `p`
WHERE @id_usuario > 0 AND @id_rol > 0
  AND `p`.`id_rol` = @id_rol
  AND `p`.`id_opcion` IN (5301, 5302, 5305, 5306, 5307)
  AND NOT EXISTS (
    SELECT 1 FROM `seg_rol_usuario` AS `u`
    WHERE `u`.`id_usuario` = @id_usuario AND `u`.`id_opcion` = `p`.`id_opcion`
  );

-- Verificacion
-- SELECT * FROM `seg_rol_usuario` WHERE `id_usuario` = @id_usuario AND `id_opcion` IN (5301, 5302, 5305, 5306, 5307);
