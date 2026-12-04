-- ksf_FA_Amortization: GL sub-account suffix mapping
-- 0_ksf_amortization_gl_suffix_map
--
-- Maps a registered account type to a suffix used in calculated sub-account codes:
--   {main_gl}.{suffix}.{instance}
--
-- Suffix is alpha (e.g. 'RRSP') when the system allows alpha account codes,
-- otherwise numeric (e.g. '2').
--
-- Sort order follows cradle-to-grave: RESP first, then RRSP/TFSA/FHSP,
-- then RDSP, then RRIF.

CREATE TABLE IF NOT EXISTS `0_ksf_amortization_gl_suffix_map` (
    `id`          INT(11) NOT NULL AUTO_INCREMENT,
    `account_type` VARCHAR(16) NOT NULL DEFAULT '' COMMENT 'Registered account type (RESP, RRSP, TFSA, FHSP, RDSP, RRIF)',
    `suffix_alpha`  VARCHAR(16) DEFAULT NULL COMMENT 'Alpha suffix (e.g. RRSP)',
    `suffix_numeric` INT(11) DEFAULT NULL COMMENT 'Numeric suffix (e.g. 2)',
    `sort_order`   INT(11) NOT NULL DEFAULT 0 COMMENT 'Cradle-to-grave order (lower = earlier in life)',
    `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_account_type` (`account_type`),
    KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed: cradle-to-grave order
INSERT IGNORE INTO `0_ksf_amortization_gl_suffix_map`
  (`account_type`, `suffix_alpha`, `suffix_numeric`, `sort_order`, `is_active`) VALUES
('RESP', 'RESP', 1, 10, 1),
('RRSP', 'RRSP', 2, 20, 1),
('TFSA', 'TFSA', 3, 30, 1),
('FHSP', 'FHSP', 4, 40, 1),
('RDSP', 'RDSP', 5, 50, 1),
('RRIF', 'RRIF', 6, 60, 1);
