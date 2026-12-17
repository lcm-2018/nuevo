CREATE TABLE `ctt_contractual_eventos_contratacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_contractual` int unsigned NOT NULL,
  `id_expediente` int unsigned NOT NULL,
  `accion` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `resumen` varchar(500) COLLATE utf8mb4_general_ci NOT NULL,
  `cambios` json DEFAULT NULL,
  `id_usuario` int unsigned DEFAULT NULL,
  `usuario` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_evento_contractual` (`id_contractual`,`fecha`),
  KEY `idx_evento_expediente` (`id_expediente`),
  CONSTRAINT `fk_evento_contractual` FOREIGN KEY (`id_contractual`) REFERENCES `ctt_contractual_contratos_contratacion` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
