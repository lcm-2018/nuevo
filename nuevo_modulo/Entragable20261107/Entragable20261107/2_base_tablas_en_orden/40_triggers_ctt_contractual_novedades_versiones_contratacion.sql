DELIMITER $$

CREATE TRIGGER `trg_novedad_version_no_update` BEFORE UPDATE ON `ctt_contractual_novedades_versiones_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las versiones de las minutas de novedad son inmutables.';
END$$

CREATE TRIGGER `trg_novedad_version_no_delete` BEFORE DELETE ON `ctt_contractual_novedades_versiones_contratacion` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las versiones de las minutas de novedad son inmutables.';
END$$

DELIMITER ;
