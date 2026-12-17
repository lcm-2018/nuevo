CREATE TABLE `ctt_fases_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `orden` tinyint unsigned NOT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_fases_ctt_conf_codigo` (`codigo`),
  KEY `fk_fases_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_fases_ctt_conf_user_act` (`id_user_act`),
  CONSTRAINT `fk_fases_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_fases_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
