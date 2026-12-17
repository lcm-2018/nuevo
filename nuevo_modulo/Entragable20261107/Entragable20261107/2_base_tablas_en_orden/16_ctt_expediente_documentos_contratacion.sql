CREATE TABLE `ctt_expediente_documentos_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_expediente` int unsigned NOT NULL,
  `id_documento` int unsigned NOT NULL,
  `aplica` tinyint(1) NOT NULL DEFAULT '0',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_expdoc_expediente_documento` (`id_expediente`,`id_documento`),
  KEY `idx_expdoc_documento` (`id_documento`),
  KEY `fk_expdoc_user_reg` (`id_user_reg`),
  KEY `fk_expdoc_user_act` (`id_user_act`),
  CONSTRAINT `fk_expdoc_documento` FOREIGN KEY (`id_documento`) REFERENCES `ctt_documentos_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_expdoc_expediente` FOREIGN KEY (`id_expediente`) REFERENCES `ctt_expedientes_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_expdoc_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_expdoc_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
