CREATE TABLE `ctt_trazabilidad_documentos_contratacion_configuracion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ambito` enum('PLANTILLA_GENERAL','DOCUMENTO') COLLATE utf8mb4_general_ci NOT NULL,
  `id_modalidad` int unsigned NOT NULL,
  `id_documento` int unsigned DEFAULT NULL,
  `codigo_modalidad` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre_documento` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `accion` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `resumen` varchar(500) COLLATE utf8mb4_general_ci NOT NULL,
  `cambios` json DEFAULT NULL,
  `id_usuario` int unsigned DEFAULT NULL,
  `usuario` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ctt_traza_ambito` (`ambito`,`id_modalidad`,`id_documento`,`fecha`),
  KEY `idx_ctt_traza_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
