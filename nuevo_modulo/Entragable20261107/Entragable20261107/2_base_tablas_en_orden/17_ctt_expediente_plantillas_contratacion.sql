CREATE TABLE `ctt_expediente_plantillas_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_expediente` int unsigned NOT NULL,
  `tipo` enum('CONTRATO','DOCUMENTO') COLLATE utf8mb4_general_ci NOT NULL,
  `id_documento` int unsigned NOT NULL DEFAULT '0',
  `plantilla_nombre` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `plantilla_archivo` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `plantilla_fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_reg` int unsigned NOT NULL,
  `id_user_act` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_expplant_expediente_doc` (`id_expediente`,`tipo`,`id_documento`),
  KEY `fk_expplant_user_reg` (`id_user_reg`),
  KEY `fk_expplant_user_act` (`id_user_act`),
  CONSTRAINT `fk_expplant_expediente` FOREIGN KEY (`id_expediente`) REFERENCES `ctt_expedientes_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_expplant_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_expplant_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
