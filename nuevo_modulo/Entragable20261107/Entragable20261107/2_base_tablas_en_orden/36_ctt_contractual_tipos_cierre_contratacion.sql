CREATE TABLE `ctt_contractual_tipos_cierre_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `clase` enum('TERMINACION','LIQUIDACION') COLLATE utf8mb4_general_ci NOT NULL,
  `codigo` varchar(40) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_general_ci NOT NULL,
  `orden` smallint unsigned NOT NULL DEFAULT '0',
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_cierre_codigo` (`clase`,`codigo`),
  UNIQUE KEY `uk_tipo_cierre_nombre` (`clase`,`nombre`),
  KEY `fk_tipo_cierre_user_reg` (`id_user_reg`),
  KEY `fk_tipo_cierre_user_act` (`id_user_act`),
  CONSTRAINT `fk_tipo_cierre_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_tipo_cierre_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
