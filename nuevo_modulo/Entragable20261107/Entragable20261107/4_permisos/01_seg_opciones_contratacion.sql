SET NAMES utf8mb4;

-- Opciones de menu del modulo Contratacion (modulo 53 de seg_modulos).
-- Requiere que exista seg_modulos.id_modulo = 53 y que 5301, 5302 y 5303 ya existan (sistema base).
-- Se puede ejecutar varias veces: si la opcion existe, solo actualiza nombre, modulo y estado.

INSERT INTO `seg_opciones` (`id_opcion`, `nom_opcion`, `id_modulo`, `estado`) VALUES
  (5305, '[Contratación][Contratación]', 53, 1),
  (5306, '[Contratación][Ejecución]', 53, 1),
  (5307, '[Contratación][Postcontratación]', 53, 1)
ON DUPLICATE KEY UPDATE
  `nom_opcion` = VALUES(`nom_opcion`),
  `id_modulo` = VALUES(`id_modulo`),
  `estado` = VALUES(`estado`);

-- Verificacion (esperado: 3 filas, estado 1, modulo 53)
-- SELECT * FROM `seg_opciones` WHERE `id_opcion` IN (5305, 5306, 5307);
