CREATE TABLE `ctt_expediente_generados_bloqueos_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_contrato` int unsigned NOT NULL,
  `tipo` enum('CONTRATO','DOCUMENTO') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_documento` int unsigned NOT NULL DEFAULT '0',
  `id_usuario` int unsigned NOT NULL,
  `usuario` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `token` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `inicio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `vence` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_generado_bloqueo` (`id_contrato`,`tipo`,`id_documento`),
  CONSTRAINT `fk_generado_bloqueo_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `ctt_expediente_contratos_contratacion` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
