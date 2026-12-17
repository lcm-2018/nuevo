CREATE TABLE `ctt_contractual_versiones_contratacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_documento_contractual` int unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `origen` enum('CARGA','GENERADO') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'CARGA',
  `archivo` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre_archivo` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `nota` varchar(500) COLLATE utf8mb4_general_ci NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `usuario` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_version_documento` (`id_documento_contractual`,`version`),
  KEY `fk_version_user` (`id_user_reg`),
  CONSTRAINT `fk_version_documento` FOREIGN KEY (`id_documento_contractual`) REFERENCES `ctt_contractual_documentos_contratacion` (`id`),
  CONSTRAINT `fk_version_user` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
