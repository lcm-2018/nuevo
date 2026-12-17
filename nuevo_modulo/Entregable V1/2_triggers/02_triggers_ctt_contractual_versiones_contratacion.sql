DELIMITER $$

CREATE TRIGGER `trg_version_contractual_no_update` BEFORE UPDATE ON `ctt_contractual_versiones_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las versiones de los documentos contractuales son inmutables.';
END$$

CREATE TRIGGER `trg_version_contractual_no_delete` BEFORE DELETE ON `ctt_contractual_versiones_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las versiones de los documentos contractuales son inmutables.';
END$$

DELIMITER ;
