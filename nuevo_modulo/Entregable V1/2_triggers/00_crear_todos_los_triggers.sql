SET NAMES utf8mb4;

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

