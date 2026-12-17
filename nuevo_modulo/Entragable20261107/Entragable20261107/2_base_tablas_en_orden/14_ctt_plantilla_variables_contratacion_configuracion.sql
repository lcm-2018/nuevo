CREATE TABLE `ctt_plantilla_variables_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_modalidad` int unsigned NOT NULL,
  `tag` varchar(60) COLLATE utf8mb4_general_ci NOT NULL,
  `texto` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL,
  `orden` smallint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `fk_plavar_ctt_conf_modalidad` (`id_modalidad`),
  KEY `fk_plavar_ctt_conf_tag` (`tag`),
  CONSTRAINT `fk_plavar_ctt_conf_modalidad` FOREIGN KEY (`id_modalidad`) REFERENCES `ctt_modalidades_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_plavar_ctt_conf_tag` FOREIGN KEY (`tag`) REFERENCES `ctt_variables_contratacion_configuracion` (`tag`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
