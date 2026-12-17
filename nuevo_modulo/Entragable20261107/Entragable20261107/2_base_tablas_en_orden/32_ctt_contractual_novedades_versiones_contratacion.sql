CREATE TABLE `ctt_contractual_novedades_versiones_contratacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_novedad` int unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `origen` enum('CARGA','GENERADO') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'GENERADO',
  `archivo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nombre_archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nota` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `usuario` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_novedad_version` (`id_novedad`,`version`),
  KEY `fk_novedad_version_user` (`id_user_reg`),
  CONSTRAINT `fk_novedad_version_novedad` FOREIGN KEY (`id_novedad`) REFERENCES `ctt_contractual_novedades_contratacion` (`id`),
  CONSTRAINT `fk_novedad_version_user` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
