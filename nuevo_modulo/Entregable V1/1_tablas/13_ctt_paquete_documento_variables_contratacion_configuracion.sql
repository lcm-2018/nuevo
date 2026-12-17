CREATE TABLE `ctt_paquete_documento_variables_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_paquete_documento` int unsigned NOT NULL,
  `tag` varchar(60) COLLATE utf8mb4_general_ci NOT NULL,
  `texto_ejemplo` varchar(1000) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `orden` smallint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_paqvar_ctt_conf_doc_tag` (`id_paquete_documento`,`tag`),
  KEY `fk_paqvar_ctt_conf_tag` (`tag`),
  CONSTRAINT `fk_paqvar_ctt_conf_paquete` FOREIGN KEY (`id_paquete_documento`) REFERENCES `ctt_paquete_documentos_contratacion_configuracion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_paqvar_ctt_conf_tag` FOREIGN KEY (`tag`) REFERENCES `ctt_variables_contratacion_configuracion` (`tag`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
