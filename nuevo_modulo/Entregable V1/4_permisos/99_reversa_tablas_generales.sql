-- Deshace SOLO lo nuevo del modulo: las opciones 5305, 5306 y 5307 y sus permisos.
-- No toca 5301, 5302 ni 5303: son del sistema base y otras pantallas las usan.

DELETE FROM `seg_rol_usuario` WHERE `id_opcion` IN (5305, 5306, 5307);
DELETE FROM `seg_rol_permisos` WHERE `id_opcion` IN (5305, 5306, 5307);
DELETE FROM `seg_opciones` WHERE `id_opcion` IN (5305, 5306, 5307);

-- Para quitar tambien los permisos que se dieron sobre 5301 y 5302 a un rol o usuario concreto:
-- DELETE FROM `seg_rol_permisos` WHERE `id_rol` = <id_rol> AND `id_opcion` IN (5301, 5302);
-- DELETE FROM `seg_rol_usuario` WHERE `id_usuario` = <id_usuario> AND `id_opcion` IN (5301, 5302);
