CREATE TABLE `ctt_contractual_novedades_formulario_contratacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_novedad` int unsigned NOT NULL,
  `tag` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `valor` varchar(4000) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_formulario_novedad_tag` (`id_novedad`,`tag`),
  KEY `fk_formulario_novedad_tag` (`tag`),
  KEY `fk_formulario_novedad_user_reg` (`id_user_reg`),
  KEY `fk_formulario_novedad_user_act` (`id_user_act`),
  CONSTRAINT `fk_formulario_novedad_novedad` FOREIGN KEY (`id_novedad`) REFERENCES `ctt_contractual_novedades_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_formulario_novedad_tag` FOREIGN KEY (`tag`) REFERENCES `ctt_variables_contratacion_configuracion` (`tag`) ON UPDATE CASCADE,
  CONSTRAINT `fk_formulario_novedad_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_formulario_novedad_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
