CREATE TABLE `ctt_categorias_variables_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `descripcion` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cat_vars_ctt_conf_nombre` (`nombre`),
  KEY `fk_cat_vars_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_cat_vars_ctt_conf_user_act` (`id_user_act`),
  CONSTRAINT `fk_cat_vars_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_cat_vars_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
