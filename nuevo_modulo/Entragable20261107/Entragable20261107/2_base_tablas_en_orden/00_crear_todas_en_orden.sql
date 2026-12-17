SET NAMES utf8mb4;

CREATE TABLE `ctt_zonas_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `descripcion` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_zonas_ctt_conf_codigo` (`codigo`),
  KEY `fk_zonas_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_zonas_ctt_conf_user_act` (`id_user_act`),
  CONSTRAINT `fk_zonas_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_zonas_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `ctt_documentos_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_fase` int unsigned NOT NULL,
  `orden` smallint unsigned NOT NULL,
  `nombre` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `responsable` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `caracter` enum('TRANSVERSAL','DIFERENCIADOR') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `descripcion` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_docs_ctt_conf_fase_nombre` (`id_fase`,`nombre`),
  KEY `fk_docs_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_docs_ctt_conf_user_act` (`id_user_act`),
  CONSTRAINT `fk_docs_ctt_conf_fase` FOREIGN KEY (`id_fase`) REFERENCES `ctt_fases_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_docs_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_docs_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `ctt_esquemas_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_vigencia` int NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `descripcion` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_esq_ctt_conf_vig_codigo` (`id_vigencia`,`codigo`),
  KEY `fk_esq_ctt_conf_vigencia` (`id_vigencia`),
  KEY `fk_esq_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_esq_ctt_conf_user_act` (`id_user_act`),
  CONSTRAINT `fk_esq_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_esq_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_esq_ctt_conf_vigencia` FOREIGN KEY (`id_vigencia`) REFERENCES `tb_vigencias` (`id_vigencia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_modalidades_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_esquema` int unsigned NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `aplica_limite_cuantia` tinyint(1) NOT NULL DEFAULT '0',
  `cuantia_minima` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `cuantia_maxima` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `plantilla_nombre` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `plantilla_archivo` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `plantilla_fecha` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_modal_ctt_conf_esquema_codigo` (`id_esquema`,`codigo`),
  KEY `fk_modal_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_modal_ctt_conf_user_act` (`id_user_act`),
  CONSTRAINT `fk_modal_ctt_conf_esquema` FOREIGN KEY (`id_esquema`) REFERENCES `ctt_esquemas_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_modal_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_modal_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `ctt_paquete_documentos_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_modalidad` int unsigned NOT NULL,
  `id_documento` int unsigned NOT NULL,
  `tipo` enum('OBLIGATORIO','CONDICIONAL') COLLATE utf8mb4_general_ci NOT NULL,
  `orden` smallint unsigned NOT NULL,
  `regla` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `plantilla_nombre` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `plantilla_archivo` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `plantilla_fecha` datetime DEFAULT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_paq_ctt_conf_modalidad_documento` (`id_modalidad`,`id_documento`),
  KEY `fk_paq_ctt_conf_documento` (`id_documento`),
  KEY `fk_paq_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_paq_ctt_conf_user_act` (`id_user_act`),
  CONSTRAINT `fk_paq_ctt_conf_documento` FOREIGN KEY (`id_documento`) REFERENCES `ctt_documentos_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_paq_ctt_conf_modalidad` FOREIGN KEY (`id_modalidad`) REFERENCES `ctt_modalidades_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_paq_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_paq_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_tipos_servicio_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tiposerv_codigo` (`codigo`),
  KEY `fk_tiposerv_user_reg` (`id_user_reg`),
  KEY `fk_tiposerv_user_act` (`id_user_act`),
  CONSTRAINT `fk_tiposerv_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_tiposerv_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_perfiles_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_vigencia` int NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `id_tipo_servicio` int unsigned NOT NULL,
  `objeto` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL,
  `codigo_unspsc` varchar(10) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `descripcion_unspsc` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_perf_ctt_conf_vig_codigo` (`id_vigencia`,`codigo`),
  KEY `fk_perf_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_perf_ctt_conf_user_act` (`id_user_act`),
  KEY `idx_perf_unspsc` (`codigo_unspsc`),
  KEY `idx_perf_tipo_servicio` (`id_tipo_servicio`),
  CONSTRAINT `fk_perf_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_perf_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_perf_ctt_conf_vigencia` FOREIGN KEY (`id_vigencia`) REFERENCES `tb_vigencias` (`id_vigencia`),
  CONSTRAINT `fk_perf_tipo_servicio` FOREIGN KEY (`id_tipo_servicio`) REFERENCES `ctt_tipos_servicio_contratacion_configuracion` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_variables_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tag` varchar(60) COLLATE utf8mb4_general_ci NOT NULL,
  `descripcion` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `id_categoria` int unsigned NOT NULL,
  `origen` enum('MANUAL','AUTOMATICA','CALCULADA') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'MANUAL',
  `ambito` enum('COMUN','CONTRATO') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'CONTRATO',
  `regla` varchar(40) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tag_origen` varchar(60) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `opciones` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tipo_dato` enum('TEXTO','TEXTO_LARGO','NUMERO','FECHA') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'TEXTO',
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vars_ctt_conf_tag` (`tag`),
  KEY `fk_vars_ctt_conf_user_reg` (`id_user_reg`),
  KEY `fk_vars_ctt_conf_user_act` (`id_user_act`),
  KEY `fk_vars_ctt_conf_categoria` (`id_categoria`),
  KEY `fk_vars_ctt_conf_tag_origen` (`tag_origen`),
  CONSTRAINT `fk_vars_ctt_conf_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `ctt_categorias_variables_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_vars_ctt_conf_tag_origen` FOREIGN KEY (`tag_origen`) REFERENCES `ctt_variables_contratacion_configuracion` (`tag`) ON UPDATE CASCADE,
  CONSTRAINT `fk_vars_ctt_conf_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_vars_ctt_conf_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_paquete_documento_variables_contratacion_configuracion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_paquete_documento` int unsigned NOT NULL,
  `tag` varchar(60) COLLATE utf8mb4_general_ci NOT NULL,
  `texto_ejemplo` varchar(1000) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `orden` smallint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_paqvar_ctt_conf_doc_tag` (`id_paquete_documento`,`tag`),
  KEY `fk_paqvar_ctt_conf_tag` (`tag`),
  CONSTRAINT `fk_paqvar_ctt_conf_paquete` FOREIGN KEY (`id_paquete_documento`) REFERENCES `ctt_paquete_documentos_contratacion_configuracion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_paqvar_ctt_conf_tag` FOREIGN KEY (`tag`) REFERENCES `ctt_variables_contratacion_configuracion` (`tag`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `ctt_expedientes_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(40) COLLATE utf8mb4_general_ci NOT NULL,
  `id_vigencia` int NOT NULL,
  `id_esquema` int unsigned NOT NULL,
  `consecutivo` smallint unsigned NOT NULL,
  `id_modalidad` int unsigned NOT NULL,
  `id_perfil` int unsigned NOT NULL,
  `estado` enum('BORRADOR','VALIDADO','EMITIDO','ANULADO') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'BORRADOR',
  `motivo_anulacion` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `fec_anulacion` datetime DEFAULT NULL,
  `id_user_anula` int unsigned DEFAULT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `fec_validado` datetime DEFAULT NULL,
  `id_user_validado` int unsigned DEFAULT NULL,
  `fec_emitido` datetime DEFAULT NULL,
  `id_user_emitido` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_exp_codigo` (`codigo`),
  UNIQUE KEY `uk_exp_vig_esq_consec` (`id_vigencia`,`id_esquema`,`consecutivo`),
  KEY `idx_exp_vigencia_estado` (`id_vigencia`,`estado`),
  KEY `idx_exp_modalidad` (`id_modalidad`),
  KEY `idx_exp_perfil` (`id_perfil`),
  KEY `fk_exp_user_reg` (`id_user_reg`),
  KEY `fk_exp_user_act` (`id_user_act`),
  KEY `fk_exp_user_anula` (`id_user_anula`),
  KEY `fk_exp_esquema` (`id_esquema`),
  KEY `fk_exp_user_validado` (`id_user_validado`),
  KEY `fk_exp_user_emitido` (`id_user_emitido`),
  CONSTRAINT `fk_exp_esquema` FOREIGN KEY (`id_esquema`) REFERENCES `ctt_esquemas_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_exp_modalidad` FOREIGN KEY (`id_modalidad`) REFERENCES `ctt_modalidades_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_exp_perfil` FOREIGN KEY (`id_perfil`) REFERENCES `ctt_perfiles_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_exp_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_exp_user_anula` FOREIGN KEY (`id_user_anula`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_exp_user_emitido` FOREIGN KEY (`id_user_emitido`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_exp_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_exp_user_validado` FOREIGN KEY (`id_user_validado`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_exp_vigencia` FOREIGN KEY (`id_vigencia`) REFERENCES `tb_vigencias` (`id_vigencia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `ctt_expediente_cargas_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_expediente` int unsigned NOT NULL,
  `vigente` tinyint(1) NOT NULL DEFAULT '1',
  `anulada` tinyint(1) NOT NULL DEFAULT '0',
  `motivo_anulacion` varchar(300) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_expediente_vigente` int unsigned GENERATED ALWAYS AS (if((`vigente` = 1),`id_expediente`,NULL)) VIRTUAL,
  `archivo_nombre` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `archivo` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `huella` char(40) COLLATE utf8mb4_general_ci NOT NULL,
  `comunes` json NOT NULL,
  `total_contratos` int unsigned NOT NULL DEFAULT '0',
  `vacios` int unsigned NOT NULL DEFAULT '0',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_carga_expediente_vigente` (`id_expediente_vigente`),
  KEY `idx_carga_expediente` (`id_expediente`),
  KEY `fk_carga_user_reg` (`id_user_reg`),
  KEY `fk_carga_user_act` (`id_user_act`),
  CONSTRAINT `fk_carga_expediente` FOREIGN KEY (`id_expediente`) REFERENCES `ctt_expedientes_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_carga_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_carga_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_expediente_contratos_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_carga` int unsigned NOT NULL,
  `id_expediente` int unsigned NOT NULL,
  `numero` int unsigned NOT NULL,
  `nombre` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `cc` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `correo` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `datos` json NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_contrato_carga_numero` (`id_carga`,`numero`),
  UNIQUE KEY `uk_contrato_carga_cc` (`id_carga`,`cc`),
  KEY `idx_contrato_expediente` (`id_expediente`),
  KEY `fk_contrato_user_reg` (`id_user_reg`),
  CONSTRAINT `fk_contrato_carga` FOREIGN KEY (`id_carga`) REFERENCES `ctt_expediente_cargas_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contrato_expediente` FOREIGN KEY (`id_expediente`) REFERENCES `ctt_expedientes_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contrato_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_expediente_emisiones_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_expediente` int unsigned NOT NULL,
  `numero` int unsigned NOT NULL,
  `vigente` tinyint(1) NOT NULL DEFAULT '1',
  `id_expediente_vigente` int unsigned GENERATED ALWAYS AS (if((`vigente` = 1),`id_expediente`,NULL)) VIRTUAL,
  `id_carga` int unsigned NOT NULL,
  `huella` char(40) COLLATE utf8mb4_general_ci NOT NULL,
  `snapshot` json NOT NULL,
  `total_contratos` int unsigned NOT NULL DEFAULT '0',
  `total_documentos` int unsigned NOT NULL DEFAULT '0',
  `con_faltantes` int unsigned NOT NULL DEFAULT '0',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_emision_numero` (`id_expediente`,`numero`),
  UNIQUE KEY `uk_emision_vigente` (`id_expediente_vigente`),
  KEY `idx_emision_carga` (`id_carga`),
  KEY `fk_emision_user_reg` (`id_user_reg`),
  KEY `fk_emision_user_act` (`id_user_act`),
  CONSTRAINT `fk_emision_carga` FOREIGN KEY (`id_carga`) REFERENCES `ctt_expediente_cargas_contratacion` (`id`),
  CONSTRAINT `fk_emision_expediente` FOREIGN KEY (`id_expediente`) REFERENCES `ctt_expedientes_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_emision_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_emision_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_contractual_contratos_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_expediente` int unsigned NOT NULL,
  `id_emision` int unsigned NOT NULL,
  `id_contrato` int unsigned NOT NULL,
  `fase` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'III',
  `etapa` enum('ACTIVA','DEVUELTO','FORMALIZADO') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'ACTIVA',
  `numero_contrato` varchar(60) COLLATE utf8mb4_general_ci NOT NULL,
  `fec_etapa` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_contractual_contrato_fase` (`id_contrato`,`fase`),
  KEY `idx_contractual_expediente` (`id_expediente`),
  KEY `idx_contractual_emision` (`id_emision`),
  KEY `idx_contractual_etapa` (`fase`,`etapa`),
  KEY `fk_contractual_user_reg` (`id_user_reg`),
  KEY `fk_contractual_user_act` (`id_user_act`),
  CONSTRAINT `fk_contractual_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `ctt_expediente_contratos_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contractual_emision` FOREIGN KEY (`id_emision`) REFERENCES `ctt_expediente_emisiones_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contractual_expediente` FOREIGN KEY (`id_expediente`) REFERENCES `ctt_expedientes_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contractual_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_contractual_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `ctt_contractual_estados_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `clase` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `orden` tinyint unsigned NOT NULL,
  `exige_archivo` tinyint(1) NOT NULL DEFAULT '0',
  `es_final` tinyint(1) NOT NULL DEFAULT '0',
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_contractual_estado_codigo` (`codigo`),
  KEY `fk_contractual_estado_user_reg` (`id_user_reg`),
  KEY `fk_contractual_estado_user_act` (`id_user_act`),
  CONSTRAINT `fk_contractual_estado_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_contractual_estado_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_contractual_documentos_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_contractual` int unsigned NOT NULL,
  `id_documento` int unsigned NOT NULL,
  `estado` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'PENDIENTE',
  `observacion` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `archivo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nombre_archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_contractual_doc` (`id_contractual`,`id_documento`),
  KEY `idx_contractual_doc_documento` (`id_documento`),
  KEY `fk_contractual_doc_user_reg` (`id_user_reg`),
  KEY `fk_contractual_doc_user_act` (`id_user_act`),
  KEY `fk_contractual_doc_estado` (`estado`),
  CONSTRAINT `fk_contractual_doc_contractual` FOREIGN KEY (`id_contractual`) REFERENCES `ctt_contractual_contratos_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contractual_doc_documento` FOREIGN KEY (`id_documento`) REFERENCES `ctt_documentos_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_contractual_doc_estado` FOREIGN KEY (`estado`) REFERENCES `ctt_contractual_estados_contratacion` (`codigo`),
  CONSTRAINT `fk_contractual_doc_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_contractual_doc_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_contractual_transiciones_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_estado_origen` int unsigned NOT NULL,
  `id_estado_destino` int unsigned NOT NULL,
  `exige_observacion` tinyint(1) NOT NULL DEFAULT '0',
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_contractual_transicion` (`id_estado_origen`,`id_estado_destino`),
  KEY `fk_contractual_transicion_destino` (`id_estado_destino`),
  KEY `fk_contractual_transicion_user_reg` (`id_user_reg`),
  KEY `fk_contractual_transicion_user_act` (`id_user_act`),
  CONSTRAINT `fk_contractual_transicion_destino` FOREIGN KEY (`id_estado_destino`) REFERENCES `ctt_contractual_estados_contratacion` (`id`),
  CONSTRAINT `fk_contractual_transicion_origen` FOREIGN KEY (`id_estado_origen`) REFERENCES `ctt_contractual_estados_contratacion` (`id`),
  CONSTRAINT `fk_contractual_transicion_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_contractual_transicion_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_expediente_generados_bloqueos_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_contrato` int unsigned NOT NULL,
  `tipo` enum('CONTRATO','DOCUMENTO') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_documento` int unsigned NOT NULL DEFAULT '0',
  `id_usuario` int unsigned NOT NULL,
  `usuario` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `token` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `inicio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `vence` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_generado_bloqueo` (`id_contrato`,`tipo`,`id_documento`),
  CONSTRAINT `fk_generado_bloqueo_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `ctt_expediente_contratos_contratacion` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_expediente_generados_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_emision` int unsigned NOT NULL,
  `id_expediente` int unsigned NOT NULL,
  `id_contrato` int unsigned NOT NULL,
  `tipo` enum('CONTRATO','DOCUMENTO') COLLATE utf8mb4_general_ci NOT NULL,
  `id_documento` int unsigned NOT NULL DEFAULT '0',
  `nombre` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `archivo` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `valores` json NOT NULL,
  `faltantes` json NOT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `origen` enum('EMISION','CORRECCION','EDICION') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'EMISION',
  `vigente` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_generado_version` (`id_emision`,`id_contrato`,`tipo`,`id_documento`,`version`),
  KEY `idx_generado_expediente` (`id_expediente`),
  KEY `idx_generado_contrato` (`id_contrato`),
  KEY `fk_generado_user_reg` (`id_user_reg`),
  CONSTRAINT `fk_generado_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `ctt_expediente_contratos_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_generado_emision` FOREIGN KEY (`id_emision`) REFERENCES `ctt_expediente_emisiones_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_generado_expediente` FOREIGN KEY (`id_expediente`) REFERENCES `ctt_expedientes_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_generado_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_expediente_generados_trazabilidad_contratacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_expediente` int unsigned NOT NULL,
  `id_contrato` int unsigned NOT NULL,
  `tipo` enum('CONTRATO','DOCUMENTO') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_documento` int unsigned NOT NULL DEFAULT '0',
  `id_generado` int unsigned NOT NULL,
  `id_generado_origen` int unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `accion` enum('EDICION','RESTAURACION') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nota` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `cambios` json NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `usuario` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_generado_traza_version` (`id_generado`),
  KEY `idx_generado_traza_documento` (`id_contrato`,`tipo`,`id_documento`),
  KEY `idx_generado_traza_origen` (`id_generado_origen`),
  KEY `idx_generado_traza_expediente` (`id_expediente`),
  KEY `fk_generado_traza_user` (`id_user_reg`),
  CONSTRAINT `fk_generado_traza_generado` FOREIGN KEY (`id_generado`) REFERENCES `ctt_expediente_generados_contratacion` (`id`),
  CONSTRAINT `fk_generado_traza_origen` FOREIGN KEY (`id_generado_origen`) REFERENCES `ctt_expediente_generados_contratacion` (`id`),
  CONSTRAINT `fk_generado_traza_user` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_contractual_versiones_contratacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_documento_contractual` int unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `origen` enum('CARGA','GENERADO') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'CARGA',
  `archivo` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nombre_archivo` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `nota` varchar(500) COLLATE utf8mb4_general_ci NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `usuario` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_general_ci NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_version_documento` (`id_documento_contractual`,`version`),
  KEY `fk_version_user` (`id_user_reg`),
  CONSTRAINT `fk_version_documento` FOREIGN KEY (`id_documento_contractual`) REFERENCES `ctt_contractual_documentos_contratacion` (`id`),
  CONSTRAINT `fk_version_user` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_contractual_tipos_novedad_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `descripcion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pide_prorroga` tinyint(1) NOT NULL DEFAULT '0',
  `pide_adicion` tinyint(1) NOT NULL DEFAULT '0',
  `clase` enum('GENERAL','SUSPENSION','REINICIO','CESION','TERMINACION','LIQUIDACION','INFORME') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'GENERAL',
  `id_documento` int unsigned NOT NULL,
  `orden` smallint unsigned NOT NULL DEFAULT '0',
  `estado` tinyint(1) NOT NULL DEFAULT '1',
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_novedad_codigo` (`codigo`),
  UNIQUE KEY `uk_tipo_novedad_documento` (`id_documento`),
  KEY `fk_tipo_novedad_user_reg` (`id_user_reg`),
  KEY `fk_tipo_novedad_user_act` (`id_user_act`),
  CONSTRAINT `fk_tipo_novedad_documento` FOREIGN KEY (`id_documento`) REFERENCES `ctt_documentos_contratacion_configuracion` (`id`),
  CONSTRAINT `fk_tipo_novedad_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_tipo_novedad_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_contractual_novedades_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_contractual` int unsigned NOT NULL,
  `id_tipo` int unsigned NOT NULL,
  `numero` int unsigned NOT NULL,
  `codigo` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `prorroga_meses` smallint unsigned DEFAULT NULL,
  `valor_adicional` decimal(18,2) DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `fecha_evento` date DEFAULT NULL,
  `id_novedad_ref` int unsigned DEFAULT NULL,
  `nit_cesionario` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nombre_cesionario` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tipo_cierre` varchar(40) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `valor_favor_entidad` decimal(18,2) DEFAULT NULL,
  `valor_favor_contratista` decimal(18,2) DEFAULT NULL,
  `avance` tinyint unsigned DEFAULT NULL,
  `justificacion` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `estado` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'PENDIENTE',
  `observacion` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `archivo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nombre_archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_novedad_contractual_numero` (`id_contractual`,`numero`),
  KEY `fk_novedad_tipo` (`id_tipo`),
  KEY `fk_novedad_estado` (`estado`),
  KEY `fk_novedad_user_reg` (`id_user_reg`),
  KEY `fk_novedad_user_act` (`id_user_act`),
  KEY `fk_novedad_referida` (`id_novedad_ref`),
  CONSTRAINT `fk_novedad_contractual` FOREIGN KEY (`id_contractual`) REFERENCES `ctt_contractual_contratos_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_novedad_estado` FOREIGN KEY (`estado`) REFERENCES `ctt_contractual_estados_contratacion` (`codigo`),
  CONSTRAINT `fk_novedad_referida` FOREIGN KEY (`id_novedad_ref`) REFERENCES `ctt_contractual_novedades_contratacion` (`id`),
  CONSTRAINT `fk_novedad_tipo` FOREIGN KEY (`id_tipo`) REFERENCES `ctt_contractual_tipos_novedad_contratacion` (`id`),
  CONSTRAINT `fk_novedad_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_novedad_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_contractual_novedades_versiones_contratacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_novedad` int unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `origen` enum('CARGA','GENERADO') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'GENERADO',
  `archivo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nombre_archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nota` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `usuario` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_novedad_version` (`id_novedad`,`version`),
  KEY `fk_novedad_version_user` (`id_user_reg`),
  CONSTRAINT `fk_novedad_version_novedad` FOREIGN KEY (`id_novedad`) REFERENCES `ctt_contractual_novedades_contratacion` (`id`),
  CONSTRAINT `fk_novedad_version_user` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ctt_contractual_formulario_contratacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_contractual` int unsigned NOT NULL,
  `tag` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `valor` varchar(4000) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_formulario_contractual_tag` (`id_contractual`,`tag`),
  KEY `fk_formulario_tag` (`tag`),
  KEY `fk_formulario_user_reg` (`id_user_reg`),
  KEY `fk_formulario_user_act` (`id_user_act`),
  CONSTRAINT `fk_formulario_contractual` FOREIGN KEY (`id_contractual`) REFERENCES `ctt_contractual_contratos_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_formulario_tag` FOREIGN KEY (`tag`) REFERENCES `ctt_variables_contratacion_configuracion` (`tag`) ON UPDATE CASCADE,
  CONSTRAINT `fk_formulario_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_formulario_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `ctt_contractual_ejecucion_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_contractual` int unsigned NOT NULL,
  `fecha_inicio` date NOT NULL,
  `plazo_meses` smallint unsigned NOT NULL DEFAULT '0',
  `plazo_dias` smallint unsigned NOT NULL DEFAULT '0',
  `fecha_terminacion` date NOT NULL,
  `valor_contrato` decimal(18,2) NOT NULL,
  `numero_cuotas` smallint unsigned NOT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ejecucion_contractual` (`id_contractual`),
  KEY `fk_ejecucion_user_reg` (`id_user_reg`),
  KEY `fk_ejecucion_user_act` (`id_user_act`),
  CONSTRAINT `fk_ejecucion_contractual` FOREIGN KEY (`id_contractual`) REFERENCES `ctt_contractual_contratos_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ejecucion_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_ejecucion_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `ctt_contractual_pagos_contratacion` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_contractual` int unsigned NOT NULL,
  `numero_cuota` smallint unsigned NOT NULL,
  `valor` decimal(18,2) NOT NULL,
  `fecha_prevista` date NOT NULL,
  `estado` enum('PENDIENTE','CERTIFICADA','PAGADA') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'PENDIENTE',
  `id_informe` int unsigned DEFAULT NULL,
  `fecha_certificacion` datetime DEFAULT NULL,
  `observacion` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `fecha_pago` date DEFAULT NULL,
  `valor_pagado` decimal(18,2) DEFAULT NULL,
  `referencia_pago` varchar(60) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_user_reg` int unsigned NOT NULL,
  `fec_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_user_act` int unsigned DEFAULT NULL,
  `fec_act` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pago_contractual_cuota` (`id_contractual`,`numero_cuota`),
  UNIQUE KEY `uk_pago_informe` (`id_informe`),
  KEY `fk_pago_user_reg` (`id_user_reg`),
  KEY `fk_pago_user_act` (`id_user_act`),
  CONSTRAINT `fk_pago_contractual` FOREIGN KEY (`id_contractual`) REFERENCES `ctt_contractual_contratos_contratacion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pago_informe` FOREIGN KEY (`id_informe`) REFERENCES `ctt_contractual_novedades_contratacion` (`id`),
  CONSTRAINT `fk_pago_user_act` FOREIGN KEY (`id_user_act`) REFERENCES `seg_usuarios_sistema` (`id_usuario`),
  CONSTRAINT `fk_pago_user_reg` FOREIGN KEY (`id_user_reg`) REFERENCES `seg_usuarios_sistema` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DELIMITER $$

CREATE TRIGGER `trg_generado_traza_no_update` BEFORE UPDATE ON `ctt_expediente_generados_trazabilidad_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La trazabilidad de los documentos generados es inmutable.';
END$$

CREATE TRIGGER `trg_generado_traza_no_delete` BEFORE DELETE ON `ctt_expediente_generados_trazabilidad_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La trazabilidad de los documentos generados es inmutable.';
END$$

DELIMITER ;

DELIMITER $$

CREATE TRIGGER `trg_version_contractual_no_update` BEFORE UPDATE ON `ctt_contractual_versiones_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las versiones de los documentos contractuales son inmutables.';
END$$

CREATE TRIGGER `trg_version_contractual_no_delete` BEFORE DELETE ON `ctt_contractual_versiones_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las versiones de los documentos contractuales son inmutables.';
END$$

DELIMITER ;

DELIMITER $$

CREATE TRIGGER `trg_novedad_version_no_update` BEFORE UPDATE ON `ctt_contractual_novedades_versiones_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las versiones de las minutas de novedad son inmutables.';
END$$

CREATE TRIGGER `trg_novedad_version_no_delete` BEFORE DELETE ON `ctt_contractual_novedades_versiones_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las versiones de las minutas de novedad son inmutables.';
END$$

DELIMITER ;
