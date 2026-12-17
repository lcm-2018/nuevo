CREATE TABLE `ctt_log_eventos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nivel` enum('INFO','ADVERTENCIA','ERROR') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'INFO',
  `modulo` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `accion` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `evento` text COLLATE utf8mb4_general_ci NOT NULL,
  `id_usuario` int unsigned DEFAULT NULL,
  `usuario` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ctt_log_fecha` (`fecha`),
  KEY `idx_ctt_log_modulo_fecha` (`modulo`,`fecha`),
  KEY `idx_ctt_log_usuario` (`id_usuario`),
  KEY `idx_ctt_log_nivel` (`nivel`),
  CONSTRAINT `fk_ctt_log_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
