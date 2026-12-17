DELIMITER $$

CREATE TRIGGER `trg_generado_traza_no_update` BEFORE UPDATE ON `ctt_expediente_generados_trazabilidad_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La trazabilidad de los documentos generados es inmutable.';
END$$

CREATE TRIGGER `trg_generado_traza_no_delete` BEFORE DELETE ON `ctt_expediente_generados_trazabilidad_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La trazabilidad de los documentos generados es inmutable.';
END$$

DELIMITER ;
