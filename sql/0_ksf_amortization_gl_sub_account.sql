-- ksf_FA_Amortization: GL sub-account instance tracking
-- 0_ksf_amortization_gl_sub_account
--
-- Tracks the next instance number for each (main_gl, person_code, account_type)
-- combination so calculated sub-account codes are unique and sequential:
--   {main_gl}.{person_code}.{suffix}.{instance}

CREATE TABLE IF NOT EXISTS `0_ksf_amortization_gl_sub_account` (
    `id`             INT(11) NOT NULL AUTO_INCREMENT,
    `main_gl`        VARCHAR(64) NOT NULL DEFAULT '' COMMENT 'Main GL account code',
    `person_code`    VARCHAR(32) NOT NULL DEFAULT '' COMMENT 'Person / household member code',
    `account_type`   VARCHAR(16) NOT NULL DEFAULT '' COMMENT 'Registered account type',
    `instance_number` INT(11) NOT NULL DEFAULT 0 COMMENT 'Last allocated instance number',
    `suffix_used`    VARCHAR(16) NOT NULL DEFAULT '' COMMENT 'Suffix that was used (alpha or numeric)',
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_main_gl_person_type` (`main_gl`, `person_code`, `account_type`),
    KEY `main_gl` (`main_gl`),
    KEY `person_code` (`person_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
